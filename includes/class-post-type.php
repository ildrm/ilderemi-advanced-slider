<?php
/**
 * Slider post type.
 *
 * @package IlderemiAdvancedSlider
 */

namespace Ilderemi\AdvancedSlider;

defined( 'ABSPATH' ) || exit;

final class Post_Type {
	public const POST_TYPE = 'ias_slider';

	public static function register(): void {
		$labels = array(
			'name'               => __( 'Sliders', 'ilderemi-advanced-slider' ),
			'singular_name'      => __( 'Slider', 'ilderemi-advanced-slider' ),
			'add_new'            => __( 'Add New', 'ilderemi-advanced-slider' ),
			'add_new_item'       => __( 'Add New Slider', 'ilderemi-advanced-slider' ),
			'edit_item'          => __( 'Edit Slider', 'ilderemi-advanced-slider' ),
			'new_item'           => __( 'New Slider', 'ilderemi-advanced-slider' ),
			'view_item'          => __( 'View Slider', 'ilderemi-advanced-slider' ),
			'search_items'       => __( 'Search Sliders', 'ilderemi-advanced-slider' ),
			'not_found'          => __( 'No sliders found.', 'ilderemi-advanced-slider' ),
			'not_found_in_trash' => __( 'No sliders found in Trash.', 'ilderemi-advanced-slider' ),
			'menu_name'          => __( 'Sliders', 'ilderemi-advanced-slider' ),
		);

		register_post_type(
			self::POST_TYPE,
			array(
				'labels'              => $labels,
				'public'              => false,
				'publicly_queryable'  => false,
				'show_ui'             => true,
				'show_in_menu'        => true,
				'show_in_rest'        => false,
				'menu_icon'           => 'dashicons-images-alt2',
				'supports'            => array( 'title', 'revisions' ),
				'capability_type'     => 'post',
				'map_meta_cap'        => true,
				'exclude_from_search' => true,
				'rewrite'             => false,
				'query_var'           => false,
			)
		);

		register_post_meta(
			self::POST_TYPE,
			Sanitizer::META_KEY,
			array(
				'type'              => 'array',
				'single'            => true,
				'show_in_rest'      => false,
				'revisions_enabled' => true,
				'sanitize_callback' => static function ( $value ): array {
					return is_array( $value ) ? Sanitizer::sanitize_config( $value ) : Sanitizer::defaults();
				},
				'auth_callback'     => static function ( $allowed, $meta_key, $post_id ): bool {
					return current_user_can( 'edit_post', (int) $post_id );
				},
			)
		);
	}
}
