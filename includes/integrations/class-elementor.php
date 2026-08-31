<?php
/**
 * Elementor integration bootstrap.
 *
 * @package IlderemiAdvancedSlider
 */

namespace Ilderemi\AdvancedSlider\Integrations;

defined( 'ABSPATH' ) || exit;

final class Elementor {
	public function __construct( $renderer = null ) {}

	public function hooks(): void {
		add_action( 'elementor/widgets/register', array( $this, 'register_widget' ) );
		add_action( 'elementor/elements/categories_registered', array( $this, 'category' ) );
	}

	public function category( $elements_manager ): void {
		if ( method_exists( $elements_manager, 'add_category' ) ) {
			$elements_manager->add_category(
				'ilderemi',
				array(
					'title' => __( 'Ilderemi', 'ilderemi-advanced-slider' ),
					'icon'  => 'fa fa-plug',
				)
			);
		}
	}

	public function register_widget( $widgets_manager ): void {
		if ( ! class_exists( '\Elementor\Widget_Base' ) ) {
			return;
		}
		require_once IAS_PATH . 'includes/integrations/elementor/widget-advanced-slider.php';
		$widgets_manager->register( new Elementor_Advanced_Slider_Widget() );
	}
}
