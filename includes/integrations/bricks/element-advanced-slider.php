<?php
/**
 * Bricks custom element.
 *
 * Loaded only when Bricks is active.
 *
 * @package IlderemiAdvancedSlider
 */

namespace Ilderemi\AdvancedSlider\Integrations;

use Ilderemi\AdvancedSlider\Post_Type;

defined( 'ABSPATH' ) || exit;

class Bricks_Advanced_Slider_Element extends \Bricks\Element {
	public $category = 'general';
	public $name     = 'ias-advanced-slider';
	public $icon     = 'ti-layout-slider';

	public function get_label() {
		return esc_html__( 'Advanced Slider', 'ilderemi-advanced-slider' );
	}

	public function get_keywords() {
		return array( 'slider', 'carousel', 'ilderemi' );
	}

	public function set_controls() {
		$options = array();
		foreach ( get_posts( array( 'post_type' => Post_Type::POST_TYPE, 'post_status' => 'publish', 'posts_per_page' => 100, 'orderby' => 'title', 'order' => 'ASC' ) ) as $post ) {
			$options[ (string) $post->ID ] = $post->post_title ?: '#' . $post->ID;
		}
		$this->controls['sliderId'] = array(
			'tab'         => 'content',
			'label'       => esc_html__( 'Slider', 'ilderemi-advanced-slider' ),
			'type'        => 'select',
			'options'     => $options,
			'searchable'  => true,
			'clearable'   => true,
			'placeholder' => esc_html__( 'Select a slider', 'ilderemi-advanced-slider' ),
		);
	}

	public function enqueue_scripts() {
		wp_enqueue_style( 'ilderemi-advanced-slider' );
		wp_enqueue_script( 'ilderemi-advanced-slider' );
	}

	public function render() {
		$this->set_attribute( '_root', 'class', array( 'ias-bricks-element' ) );
		$id = absint( $this->settings['sliderId'] ?? 0 );
		echo '<div ' . $this->render_attributes( '_root' ) . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Bricks renders sanitized root attributes.
		if ( $id ) {
			echo \Ilderemi\AdvancedSlider\render_slider( $id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Central renderer escapes output.
		} else {
			echo '<div class="ias-empty">' . esc_html__( 'Select an Ilderemi Advanced Slider.', 'ilderemi-advanced-slider' ) . '</div>';
		}
		echo '</div>';
	}
}
