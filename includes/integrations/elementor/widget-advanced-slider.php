<?php
/**
 * Elementor Advanced Slider widget.
 *
 * Loaded only when Elementor is active.
 *
 * @package IlderemiAdvancedSlider
 */

namespace Ilderemi\AdvancedSlider\Integrations;

use Ilderemi\AdvancedSlider\Post_Type;

defined( 'ABSPATH' ) || exit;

final class Elementor_Advanced_Slider_Widget extends \Elementor\Widget_Base {
	public function get_name(): string {
		return 'ilderemi-advanced-slider';
	}

	public function get_title(): string {
		return __( 'Advanced Slider', 'ilderemi-advanced-slider' );
	}

	public function get_icon(): string {
		return 'eicon-slider-push';
	}

	public function get_categories(): array {
		return array( 'ilderemi' );
	}

	public function get_keywords(): array {
		return array( 'slider', 'carousel', 'hero', 'gallery', 'woocommerce' );
	}

	public function get_style_depends(): array {
		return array( 'ilderemi-advanced-slider' );
	}

	public function get_script_depends(): array {
		return array( 'ilderemi-advanced-slider' );
	}

	protected function register_controls(): void {
		$this->start_controls_section( 'ias_content', array( 'label' => __( 'Slider', 'ilderemi-advanced-slider' ) ) );
		$options = array( 0 => __( 'Select a slider', 'ilderemi-advanced-slider' ) );
		foreach ( get_posts( array( 'post_type' => Post_Type::POST_TYPE, 'post_status' => 'publish', 'posts_per_page' => 100, 'orderby' => 'title', 'order' => 'ASC' ) ) as $post ) {
			$options[ $post->ID ] = $post->post_title ?: '#' . $post->ID;
		}
		$this->add_control(
			'slider_id',
			array(
				'label'   => __( 'Slider', 'ilderemi-advanced-slider' ),
				'type'    => \Elementor\Controls_Manager::SELECT,
				'options' => $options,
				'default' => 0,
			)
		);
		$this->end_controls_section();

		$this->start_controls_section(
			'ias_style',
			array(
				'label' => __( 'Slider Overrides', 'ilderemi-advanced-slider' ),
				'tab'   => \Elementor\Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_control( 'text_color', array( 'label' => __( 'Text color', 'ilderemi-advanced-slider' ), 'type' => \Elementor\Controls_Manager::COLOR, 'selectors' => array( '{{WRAPPER}} .ias-slider' => '--ias-text-color: {{VALUE}};' ) ) );
		$this->add_control( 'button_bg', array( 'label' => __( 'Button background', 'ilderemi-advanced-slider' ), 'type' => \Elementor\Controls_Manager::COLOR, 'selectors' => array( '{{WRAPPER}} .ias-slider' => '--ias-button-bg: {{VALUE}};' ) ) );
		$this->add_control( 'button_color', array( 'label' => __( 'Button text', 'ilderemi-advanced-slider' ), 'type' => \Elementor\Controls_Manager::COLOR, 'selectors' => array( '{{WRAPPER}} .ias-slider' => '--ias-button-color: {{VALUE}};' ) ) );
		$this->add_control( 'arrow_bg', array( 'label' => __( 'Arrow background', 'ilderemi-advanced-slider' ), 'type' => \Elementor\Controls_Manager::COLOR, 'selectors' => array( '{{WRAPPER}} .ias-slider' => '--ias-arrow-bg: {{VALUE}};' ) ) );
		$this->add_control( 'arrow_color', array( 'label' => __( 'Arrow color', 'ilderemi-advanced-slider' ), 'type' => \Elementor\Controls_Manager::COLOR, 'selectors' => array( '{{WRAPPER}} .ias-slider' => '--ias-arrow-color: {{VALUE}};' ) ) );
		$this->add_responsive_control(
			'gap',
			array(
				'label'      => __( 'Gap', 'ilderemi-advanced-slider' ),
				'type'       => \Elementor\Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 160 ) ),
				'selectors'  => array( '{{WRAPPER}} .ias-slider' => '--ias-gap: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_control(
			'radius',
			array(
				'label'      => __( 'Slide radius', 'ilderemi-advanced-slider' ),
				'type'       => \Elementor\Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 80 ) ),
				'selectors'  => array( '{{WRAPPER}} .ias-slider' => '--ias-radius: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->end_controls_section();
	}

	protected function render(): void {
		$settings = $this->get_settings_for_display();
		$id       = absint( $settings['slider_id'] ?? 0 );
		if ( $id ) {
			echo \Ilderemi\AdvancedSlider\render_slider( $id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Central renderer escapes output.
		} elseif ( \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
			echo '<div class="elementor-alert elementor-alert-info">' . esc_html__( 'Select an Ilderemi Advanced Slider.', 'ilderemi-advanced-slider' ) . '</div>';
		}
	}
}
