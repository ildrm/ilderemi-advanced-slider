<?php
/**
 * Plugin Name:       Ilderemi Advanced Slider
 * Plugin URI:        https://ildrm.com/
 * Description:       A lightweight, accessible, responsive slider and carousel framework for WordPress with Elementor, Gutenberg, WooCommerce, ACF, Bricks and Beaver Builder integrations.
 * Version:           1.0.0
 * Requires at least: 6.8
 * Requires PHP:      8.1
 * Author:            Shahin Ilderemi
 * Author URI:        https://ildrm.com/
 * Text Domain:       ilderemi-advanced-slider
 * Domain Path:       /languages
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 *
 * @package IlderemiAdvancedSlider
 */

defined( 'ABSPATH' ) || exit;

define( 'IAS_VERSION', '1.0.0' );
define( 'IAS_FILE', __FILE__ );
define( 'IAS_PATH', plugin_dir_path( __FILE__ ) );
define( 'IAS_URL', plugin_dir_url( __FILE__ ) );

require_once IAS_PATH . 'includes/class-sanitizer.php';
require_once IAS_PATH . 'includes/class-sources.php';
require_once IAS_PATH . 'includes/class-renderer.php';
require_once IAS_PATH . 'includes/class-post-type.php';
require_once IAS_PATH . 'includes/class-admin.php';
require_once IAS_PATH . 'includes/integrations/class-elementor.php';
require_once IAS_PATH . 'includes/integrations/class-gutenberg.php';
require_once IAS_PATH . 'includes/integrations/class-bricks.php';
require_once IAS_PATH . 'includes/integrations/class-beaver-builder.php';
require_once IAS_PATH . 'includes/class-plugin.php';

register_activation_hook( __FILE__, array( 'Ilderemi\\AdvancedSlider\\Plugin', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'Ilderemi\\AdvancedSlider\\Plugin', 'deactivate' ) );

Ilderemi\AdvancedSlider\Plugin::instance()->boot();
