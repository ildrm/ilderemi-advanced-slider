<?php
/**
 * Beaver Builder integration.
 *
 * @package IlderemiAdvancedSlider
 */

namespace Ilderemi\AdvancedSlider\Integrations;

defined( 'ABSPATH' ) || exit;

final class Beaver_Builder {
	public function __construct( $renderer = null ) {}

	public function hooks(): void {
		add_action( 'init', array( $this, 'register_module' ), 40 );
	}

	public function register_module(): void {
		if ( ! class_exists( '\FLBuilderModule' ) || ! class_exists( '\FLBuilder' ) ) {
			return;
		}
		require_once IAS_PATH . 'includes/integrations/beaver/module.php';
	}
}
