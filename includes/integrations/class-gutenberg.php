<?php
/**
 * Gutenberg integration.
 *
 * @package IlderemiAdvancedSlider
 */

namespace Ilderemi\AdvancedSlider\Integrations;

use Ilderemi\AdvancedSlider\Post_Type;
use Ilderemi\AdvancedSlider\Renderer;

defined( 'ABSPATH' ) || exit;

final class Gutenberg {
	private Renderer $renderer;

	public function __construct( Renderer $renderer ) {
		$this->renderer = $renderer;
	}

	public function hooks(): void {
		add_action( 'init', array( $this, 'register_block' ), 20 );
		add_action( 'enqueue_block_editor_assets', array( $this, 'editor_assets' ) );
	}

	public function register_block(): void {
		wp_register_script(
			'ilderemi-advanced-slider-block',
			IAS_URL . 'assets/js/block-editor.js',
			array( 'wp-blocks', 'wp-element', 'wp-components', 'wp-block-editor', 'wp-data', 'wp-i18n', 'wp-server-side-render' ),
			IAS_VERSION,
			true
		);
		register_block_type(
			'ilderemi/advanced-slider',
			array(
				'api_version'     => 3,
				'editor_script'   => 'ilderemi-advanced-slider-block',
				'render_callback' => array( $this, 'render' ),
				'attributes'      => array(
					'sliderId' => array( 'type' => 'integer', 'default' => 0 ),
				),
			)
		);
	}

	public function editor_assets(): void {
		wp_enqueue_style( 'ilderemi-advanced-slider' );
		wp_enqueue_script( 'ilderemi-advanced-slider' );
		$sliders = get_posts(
			array(
				'post_type'      => Post_Type::POST_TYPE,
				'post_status'    => 'publish',
				'posts_per_page' => 100,
				'orderby'        => 'title',
				'order'          => 'ASC',
			)
		);
		$data = array_map( static fn( \WP_Post $post ): array => array( 'id' => $post->ID, 'title' => $post->post_title ?: sprintf( __( 'Slider #%d', 'ilderemi-advanced-slider' ), $post->ID ) ), $sliders );
		wp_localize_script( 'ilderemi-advanced-slider-block', 'IASBlockData', array( 'sliders' => $data ) );
	}

	public function render( array $attributes ): string {
		$id = absint( $attributes['sliderId'] ?? 0 );
		return $id ? $this->renderer->render( $id ) : '';
	}
}
