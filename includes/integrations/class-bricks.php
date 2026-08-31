<?php
/**
 * Bricks Builder integration.
 *
 * @package IlderemiAdvancedSlider
 */

namespace Ilderemi\AdvancedSlider\Integrations;

defined( 'ABSPATH' ) || exit;

final class Bricks {
	public function __construct( $renderer = null ) {}

	public function hooks(): void {
		add_action( 'init', array( $this, 'register_element' ), 11 );
	}

	public function register_element(): void {
		if ( ! class_exists( '\Bricks\Element' ) || ! class_exists( '\Bricks\Elements' ) ) {
			return;
		}
		$file = IAS_PATH . 'includes/integrations/bricks/element-advanced-slider.php';
		\Bricks\Elements::register_element( $file, 'ias-advanced-slider', 'Ilderemi\\AdvancedSlider\\Integrations\\Bricks_Advanced_Slider_Element' );
	}
}
