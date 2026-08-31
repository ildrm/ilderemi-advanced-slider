<?php
/**
 * Content source providers.
 *
 * @package IlderemiAdvancedSlider
 */

namespace Ilderemi\AdvancedSlider;

defined( 'ABSPATH' ) || exit;

final class Sources {
	private array $request_cache = array();

	public function resolve( int $slider_id, array $config ): array {
		$cache_key = $slider_id . ':' . md5( wp_json_encode( $config ) ?: serialize( $config ) );
		if ( array_key_exists( $cache_key, $this->request_cache ) ) {
			return $this->request_cache[ $cache_key ];
		}
		$source = $config['source'] ?? 'manual';
		$slides = match ( $source ) {
			'gallery'      => $this->gallery( $config ),
			'posts'        => $this->posts( $config ),
			'woocommerce'  => $this->woocommerce( $config ),
			'acf_gallery'   => $this->acf_gallery( $slider_id, $config ),
			default         => $config['slides'] ?? array(),
		};
		$slides = apply_filters( 'ilderemi_slider_source_slides', $slides, $source, $slider_id, $config );
		$this->request_cache[ $cache_key ] = is_array( $slides ) ? $slides : array();
		return $this->request_cache[ $cache_key ];
	}

	private function gallery( array $config ): array {
		$out = array();
		foreach ( $config['gallery_ids'] as $image_id ) {
			if ( 'attachment' !== get_post_type( $image_id ) || ! wp_attachment_is_image( $image_id ) ) {
				continue;
			}
			$out[] = array(
				'type'      => 'image',
				'image_id'  => $image_id,
				'title'     => get_the_title( $image_id ),
				'content'   => wp_get_attachment_caption( $image_id ),
				'heading_tag' => 'h2',
			);
		}
		return $out;
	}

	private function posts( array $config ): array {
		$args = array(
			'post_type'           => $config['post_type'],
			'post_status'         => 'publish',
			'has_password'        => false,
			'posts_per_page'      => $config['posts_per_page'],
			'orderby'             => $config['orderby'],
			'order'               => $config['order'],
			'ignore_sticky_posts' => true,
			'no_found_rows'       => true,
		);

		if ( ! empty( $config['meta_key'] ) ) {
			$clause = array(
				'key'     => $config['meta_key'],
				'compare' => $config['meta_compare'],
			);
			if ( ! in_array( $config['meta_compare'], array( 'EXISTS', 'NOT EXISTS' ), true ) ) {
				$value = $config['meta_value'];
				if ( in_array( $config['meta_compare'], array( 'IN', 'NOT IN' ), true ) ) {
					$value = array_values( array_filter( array_map( 'trim', explode( ',', $value ) ), 'strlen' ) );
				}
				$clause['value'] = $value;
			}
			$args['meta_query'] = array( $clause ); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Explicit dynamic slider feature.
			if ( in_array( $config['orderby'], array( 'meta_value', 'meta_value_num' ), true ) ) {
				$args['meta_key'] = $config['meta_key']; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Required to order by the selected meta key.
			}
		}

		if ( $config['taxonomy'] && taxonomy_exists( $config['taxonomy'] ) && ! empty( $config['terms'] ) ) {
			$args['tax_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- Explicit dynamic slider feature.
				array(
					'taxonomy' => $config['taxonomy'],
					'field'    => 'term_id',
					'terms'    => $config['terms'],
				),
			);
		}
		$args = apply_filters( 'ilderemi_slider_query_args', $args, $config );
		$query = new \WP_Query( $args );
		$out   = array();
		foreach ( $query->posts as $post ) {
			$out[] = array(
				'type'        => 'content',
				'image_id'    => get_post_thumbnail_id( $post ),
				'eyebrow'     => get_the_date( '', $post ),
				'title'       => get_the_title( $post ),
				'heading_tag' => 'h2',
				'content'     => get_the_excerpt( $post ),
				'button_text' => __( 'Read more', 'ilderemi-advanced-slider' ),
				'button_url'  => get_permalink( $post ),
			);
		}
		return $out;
	}

	private function woocommerce( array $config ): array {
		if ( ! class_exists( '\WooCommerce' ) || ! function_exists( 'wc_get_products' ) ) {
			return array();
		}
		$args = array(
			'status'  => 'publish',
			'limit'   => $config['posts_per_page'],
			'return'  => 'objects',
			'orderby' => 'date',
			'order'   => 'DESC',
		);
		switch ( $config['woo_mode'] ) {
			case 'featured':
				$args['featured'] = true;
				break;
			case 'sale':
				$sale_ids = wc_get_product_ids_on_sale();
				if ( empty( $sale_ids ) ) {
					return array();
				}
				$args['include'] = $sale_ids;
				break;
			case 'best_selling':
				$args['orderby'] = 'popularity';
				break;
			case 'top_rated':
				$args['orderby'] = 'rating';
				break;
		}
		$products = wc_get_products( apply_filters( 'ilderemi_slider_woocommerce_query_args', $args, $config ) );
		$out      = array();
		foreach ( $products as $product ) {
			if ( ! $product instanceof \WC_Product || ! $product->is_visible() ) {
				continue;
			}
			$out[] = array(
				'type'        => 'content',
				'image_id'    => $product->get_image_id(),
				'eyebrow'     => wp_strip_all_tags( $product->get_price_html() ),
				'title'       => $product->get_name(),
				'heading_tag' => 'h2',
				'content'     => wp_strip_all_tags( $product->get_short_description() ),
				'button_text' => __( 'View product', 'ilderemi-advanced-slider' ),
				'button_url'  => $product->get_permalink(),
			);
		}
		return $out;
	}

	private function acf_gallery( int $slider_id, array $config ): array {
		if ( ! function_exists( 'get_field' ) || empty( $config['acf_field'] ) ) {
			return array();
		}
		$context = $config['acf_post_id'] ?: $slider_id;
		if ( $config['acf_post_id'] ) {
			$source_post = get_post( $context );
			if ( ! $source_post instanceof \WP_Post || ( 'publish' !== $source_post->post_status && ! current_user_can( 'read_post', $context ) ) ) {
				return array();
			}
		}
		$value = get_field( $config['acf_field'], $context, false );
		$ids     = array();
		foreach ( (array) $value as $item ) {
			$ids[] = is_array( $item ) ? absint( $item['ID'] ?? 0 ) : absint( $item );
		}
		$config['gallery_ids'] = array_filter( $ids );
		return $this->gallery( $config );
	}
}
