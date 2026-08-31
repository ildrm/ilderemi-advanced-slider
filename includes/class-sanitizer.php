<?php
/**
 * Centralized settings validation and sanitization.
 *
 * @package IlderemiAdvancedSlider
 */

namespace Ilderemi\AdvancedSlider;

defined( 'ABSPATH' ) || exit;

final class Sanitizer {
	public const META_KEY = '_ias_config';

	public static function defaults(): array {
		return array(
			'source'              => 'manual',
			'effect'              => 'slide',
			'direction'           => 'horizontal',
			'autoplay'            => false,
			'autoplay_delay'      => 5000,
			'pause_hover'         => true,
			'pause_focus'         => true,
			'pause_viewport'      => true,
			'loop'                => true,
			'arrows'              => true,
			'pagination'          => 'bullets',
			'keyboard'            => true,
			'mousewheel'          => false,
			'drag'                => true,
			'adaptive_height'     => false,
			'gap'                 => 24,
			'slides_desktop'      => 1,
			'slides_tablet'       => 1,
			'slides_mobile'       => 1,
			'breakpoint_tablet'   => 1024,
			'breakpoint_mobile'   => 767,
			'height'              => '',
			'aspect_ratio'        => '',
			'show_play_pause'     => true,
			'start_at'            => 0,
			'schedule_start'      => '',
			'schedule_end'        => '',
			'logged_in'           => 'all',
			'roles'               => array(),
			'post_type'           => 'post',
			'posts_per_page'      => 8,
			'orderby'             => 'date',
			'order'               => 'DESC',
			'taxonomy'            => '',
			'terms'               => array(),
			'meta_key'            => '',
			'meta_value'          => '',
			'meta_compare'        => '=',
			'woo_mode'            => 'latest',
			'gallery_ids'         => array(),
			'acf_field'           => '',
			'acf_post_id'         => 0,
			'custom_class'        => '',
			'aria_label'          => '',
			'sync_target'         => '',
			'text_color'          => '#ffffff',
			'button_bg'           => '#ffffff',
			'button_color'        => '#111111',
			'arrow_bg'            => '#ffffff',
			'arrow_color'         => '#111111',
			'pagination_color'    => '#ffffff',
			'overlay_opacity'     => 62,
			'slide_radius'        => 16,
			'arrow_size'          => 44,
			'content_align'       => 'start',
			'image_fit'           => 'cover',
			'slides'              => array(),
		);
	}

	public static function get( int $post_id ): array {
		$raw = get_post_meta( $post_id, self::META_KEY, true );
		if ( ! is_array( $raw ) ) {
			$raw = array();
		}
		return self::sanitize_config( array_merge( self::defaults(), $raw ) );
	}

	private static function allowed( mixed $value, array $allowed, mixed $default ): mixed {
		return in_array( $value, $allowed, true ) ? $value : $default;
	}

	public static function sanitize_config( array $input ): array {
		$d   = self::defaults();
		$out = $d;

		$out['source']            = self::allowed( sanitize_key( (string) ( $input['source'] ?? $d['source'] ) ), array( 'manual', 'gallery', 'posts', 'woocommerce', 'acf_gallery' ), $d['source'] );
		$out['effect']            = self::allowed( sanitize_key( (string) ( $input['effect'] ?? $d['effect'] ) ), array( 'slide', 'fade', 'scale' ), $d['effect'] );
		$out['direction']         = self::allowed( sanitize_key( (string) ( $input['direction'] ?? $d['direction'] ) ), array( 'horizontal', 'vertical' ), $d['direction'] );
		$out['pagination']        = self::allowed( sanitize_key( (string) ( $input['pagination'] ?? $d['pagination'] ) ), array( 'none', 'bullets', 'fraction', 'progress' ), $d['pagination'] );
		$out['logged_in']         = self::allowed( sanitize_key( (string) ( $input['logged_in'] ?? $d['logged_in'] ) ), array( 'all', 'logged_in', 'logged_out' ), $d['logged_in'] );
		$out['orderby']           = self::allowed( sanitize_key( (string) ( $input['orderby'] ?? $d['orderby'] ) ), array( 'date', 'modified', 'title', 'menu_order', 'rand', 'comment_count', 'meta_value', 'meta_value_num' ), $d['orderby'] );
		$out['order']             = self::allowed( strtoupper( sanitize_key( (string) ( $input['order'] ?? $d['order'] ) ) ), array( 'ASC', 'DESC' ), $d['order'] );
		$out['meta_compare']      = self::allowed( strtoupper( sanitize_text_field( (string) ( $input['meta_compare'] ?? $d['meta_compare'] ) ) ), array( '=', '!=', '>', '>=', '<', '<=', 'LIKE', 'NOT LIKE', 'IN', 'NOT IN', 'EXISTS', 'NOT EXISTS' ), $d['meta_compare'] );
		$out['woo_mode']          = self::allowed( sanitize_key( (string) ( $input['woo_mode'] ?? $d['woo_mode'] ) ), array( 'latest', 'featured', 'sale', 'best_selling', 'top_rated' ), $d['woo_mode'] );

		foreach ( array( 'autoplay', 'pause_hover', 'pause_focus', 'pause_viewport', 'loop', 'arrows', 'keyboard', 'mousewheel', 'drag', 'adaptive_height', 'show_play_pause' ) as $boolean_key ) {
			$out[ $boolean_key ] = array_key_exists( $boolean_key, $input ) ? ! empty( $input[ $boolean_key ] ) : $d[ $boolean_key ];
		}

		$out['autoplay_delay']    = min( 60000, max( 1000, absint( $input['autoplay_delay'] ?? $d['autoplay_delay'] ) ) );
		$out['gap']               = min( 160, absint( $input['gap'] ?? $d['gap'] ) );
		$out['slides_desktop']    = min( 8, max( 1, absint( $input['slides_desktop'] ?? $d['slides_desktop'] ) ) );
		$out['slides_tablet']     = min( 8, max( 1, absint( $input['slides_tablet'] ?? $d['slides_tablet'] ) ) );
		$out['slides_mobile']     = min( 8, max( 1, absint( $input['slides_mobile'] ?? $d['slides_mobile'] ) ) );
		$out['breakpoint_tablet'] = min( 2000, max( 600, absint( $input['breakpoint_tablet'] ?? $d['breakpoint_tablet'] ) ) );
		$out['breakpoint_mobile'] = min( $out['breakpoint_tablet'] - 1, max( 320, absint( $input['breakpoint_mobile'] ?? $d['breakpoint_mobile'] ) ) );
		$out['start_at']          = max( 0, absint( $input['start_at'] ?? 0 ) );
		$out['posts_per_page']    = min( 50, max( 1, absint( $input['posts_per_page'] ?? $d['posts_per_page'] ) ) );
		$out['acf_post_id']       = absint( $input['acf_post_id'] ?? 0 );
		$out['overlay_opacity']   = min( 100, max( 0, absint( $input['overlay_opacity'] ?? $d['overlay_opacity'] ) ) );
		$out['slide_radius']      = min( 80, max( 0, absint( $input['slide_radius'] ?? $d['slide_radius'] ) ) );
		$out['arrow_size']        = min( 96, max( 28, absint( $input['arrow_size'] ?? $d['arrow_size'] ) ) );

		$height_input          = trim( (string) ( $input['height'] ?? '' ) );
		$aspect_input          = trim( (string) ( $input['aspect_ratio'] ?? '' ) );
		$out['height']         = preg_match( '/^(?:auto|\d+(?:\.\d+)?(?:px|vh|vw|rem|em|%))$/', $height_input ) ? $height_input : '';
		$out['aspect_ratio']   = preg_match( '/^\d+(?:\.\d+)?\s*\/\s*\d+(?:\.\d+)?$/', $aspect_input ) ? preg_replace( '/\s+/', '', $aspect_input ) : '';
		$out['taxonomy']       = sanitize_key( (string) ( $input['taxonomy'] ?? '' ) );
		$out['meta_key']       = sanitize_key( (string) ( $input['meta_key'] ?? '' ) );
		$out['meta_value']     = sanitize_text_field( (string) ( $input['meta_value'] ?? '' ) );
		$out['acf_field']      = sanitize_key( (string) ( $input['acf_field'] ?? '' ) );
		$out['custom_class']   = implode( ' ', array_filter( array_map( 'sanitize_html_class', preg_split( '/\s+/', (string) ( $input['custom_class'] ?? '' ) ) ?: array() ) ) );
		$out['aria_label']     = sanitize_text_field( (string) ( $input['aria_label'] ?? '' ) );
		$out['sync_target']    = sanitize_html_class( (string) ( $input['sync_target'] ?? '' ) );
		$out['content_align']   = self::allowed( sanitize_key( (string) ( $input['content_align'] ?? $d['content_align'] ) ), array( 'start', 'center', 'end' ), $d['content_align'] );
		$out['image_fit']       = self::allowed( sanitize_key( (string) ( $input['image_fit'] ?? $d['image_fit'] ) ), array( 'cover', 'contain' ), $d['image_fit'] );
		foreach ( array( 'text_color', 'button_bg', 'button_color', 'arrow_bg', 'arrow_color', 'pagination_color' ) as $color_key ) {
			$out[ $color_key ] = sanitize_hex_color( (string) ( $input[ $color_key ] ?? $d[ $color_key ] ) ) ?: $d[ $color_key ];
		}
		$out['schedule_start'] = self::sanitize_datetime( (string) ( $input['schedule_start'] ?? '' ) );
		$out['schedule_end']   = self::sanitize_datetime( (string) ( $input['schedule_end'] ?? '' ) );
		if ( $out['schedule_start'] && $out['schedule_end'] && strtotime( $out['schedule_end'] ) < strtotime( $out['schedule_start'] ) ) {
			$out['schedule_end'] = '';
		}

		$roles          = wp_roles()->roles ?? array();
		$out['roles']   = array_values( array_intersect( array_map( 'sanitize_key', (array) ( $input['roles'] ?? array() ) ), array_keys( $roles ) ) );
		$out['terms']   = array_values( array_filter( array_map( 'absint', (array) ( $input['terms'] ?? array() ) ) ) );
		$out['gallery_ids'] = array_values( array_filter( array_map( 'absint', (array) ( $input['gallery_ids'] ?? array() ) ) ) );

		$post_type = sanitize_key( (string) ( $input['post_type'] ?? 'post' ) );
		$post_obj  = get_post_type_object( $post_type );
		$out['post_type'] = ( $post_obj && ! empty( $post_obj->publicly_queryable ) ) ? $post_type : 'post';

		$out['slides'] = array();
		foreach ( array_values( (array) ( $input['slides'] ?? array() ) ) as $slide ) {
			if ( ! is_array( $slide ) ) {
				continue;
			}
			$out['slides'][] = self::sanitize_slide( $slide );
		}

		return apply_filters( 'ilderemi_slider_sanitized_config', $out, $input );
	}

	public static function sanitize_slide( array $slide ): array {
		$button_url = esc_url_raw( (string) ( $slide['button_url'] ?? '' ) );
		$video_url  = esc_url_raw( (string) ( $slide['video_url'] ?? '' ) );
		$type       = self::allowed( sanitize_key( (string) ( $slide['type'] ?? 'content' ) ), array( 'content', 'image', 'video', 'elementor_template' ), 'content' );
		return array(
			'type'              => $type,
			'image_id'          => absint( $slide['image_id'] ?? 0 ),
			'eyebrow'           => sanitize_text_field( (string) ( $slide['eyebrow'] ?? '' ) ),
			'title'             => sanitize_text_field( (string) ( $slide['title'] ?? '' ) ),
			'heading_tag'       => self::allowed( sanitize_key( (string) ( $slide['heading_tag'] ?? 'h2' ) ), array( 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'div', 'p' ), 'h2' ),
			'content'           => wp_kses_post( (string) ( $slide['content'] ?? '' ) ),
			'button_text'       => sanitize_text_field( (string) ( $slide['button_text'] ?? '' ) ),
			'button_url'        => $button_url,
			'button_new_window' => ! empty( $slide['button_new_window'] ),
			'video_url'         => self::sanitize_video_url( $video_url ),
			'template_id'       => absint( $slide['template_id'] ?? 0 ),
			'custom_class'      => sanitize_html_class( (string) ( $slide['custom_class'] ?? '' ) ),
		);
	}

	private static function sanitize_datetime( string $value ): string {
		$value = trim( $value );
		if ( '' === $value ) {
			return '';
		}
		$date   = \DateTimeImmutable::createFromFormat( 'Y-m-d\TH:i', $value, wp_timezone() );
		$errors = \DateTimeImmutable::getLastErrors();
		if ( ! $date || ( is_array( $errors ) && ( $errors['warning_count'] || $errors['error_count'] ) ) ) {
			return '';
		}
		return $date->format( 'Y-m-d\TH:i' );
	}

	private static function sanitize_video_url( string $url ): string {
		if ( ! $url ) {
			return '';
		}
		$host = strtolower( (string) wp_parse_url( $url, PHP_URL_HOST ) );
		if ( preg_match( '/(^|\.)youtube\.com$/', $host ) || 'youtu.be' === $host || preg_match( '/(^|\.)vimeo\.com$/', $host ) ) {
			return $url;
		}
		$path = strtolower( (string) wp_parse_url( $url, PHP_URL_PATH ) );
		return preg_match( '/\.(mp4|webm|ogg)$/', $path ) ? $url : '';
	}
}
