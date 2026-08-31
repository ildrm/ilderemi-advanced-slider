<?php
/**
 * Main plugin bootstrap.
 *
 * @package IlderemiAdvancedSlider
 */

namespace Ilderemi\AdvancedSlider;

defined( 'ABSPATH' ) || exit;

final class Plugin {
	private static ?Plugin $instance = null;
	private Renderer $renderer;
	private Sources $sources;

	public static function instance(): Plugin {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		$this->sources  = new Sources();
		$this->renderer = new Renderer( $this->sources );
	}

	public function boot(): void {
		add_action( 'init', array( Post_Type::class, 'register' ) );
		add_action( 'plugins_loaded', array( $this, 'load_textdomain' ) );
		add_action( 'init', array( $this, 'register_frontend_assets' ), 5 );
		add_action( 'admin_enqueue_scripts', array( $this, 'register_admin_assets' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_detected_assets' ), 20 );

		( new Admin( $this->renderer ) )->hooks();
		( new Integrations\Gutenberg( $this->renderer ) )->hooks();
		( new Integrations\Elementor( $this->renderer ) )->hooks();
		( new Integrations\Bricks( $this->renderer ) )->hooks();
		( new Integrations\Beaver_Builder( $this->renderer ) )->hooks();

		add_shortcode( 'ilderemi_slider', array( $this, 'shortcode' ) );
		add_shortcode( 'advanced_slider', array( $this, 'shortcode' ) );

		add_action( 'wp_head', array( $this, 'maybe_preload_lcp_image' ), 2 );
	}

	public function load_textdomain(): void {
		load_plugin_textdomain( 'ilderemi-advanced-slider', false, dirname( plugin_basename( IAS_FILE ) ) . '/languages' );
	}

	public function register_frontend_assets(): void {
		wp_register_style(
			'ilderemi-advanced-slider',
			IAS_URL . 'assets/css/frontend.css',
			array(),
			IAS_VERSION
		);
		wp_register_script(
			'ilderemi-advanced-slider',
			IAS_URL . 'assets/js/frontend.js',
			array(),
			IAS_VERSION,
			array( 'in_footer' => true, 'strategy' => 'defer' )
		);
		wp_localize_script(
			'ilderemi-advanced-slider',
			'IASL10n',
			array(
				'previous'   => __( 'Previous slide', 'ilderemi-advanced-slider' ),
				'next'       => __( 'Next slide', 'ilderemi-advanced-slider' ),
				'pause'      => __( 'Pause autoplay', 'ilderemi-advanced-slider' ),
				'play'       => __( 'Start autoplay', 'ilderemi-advanced-slider' ),
				'slideLabel' => __( 'Slide %1$d of %2$d', 'ilderemi-advanced-slider' ),
			)
		);
	}


	public function enqueue_detected_assets(): void {
		if ( is_admin() || ! is_singular() ) {
			return;
		}
		$post = get_post();
		if ( ! $post instanceof \WP_Post ) {
			return;
		}
		$content = (string) $post->post_content;
		if ( has_shortcode( $content, 'ilderemi_slider' ) || has_shortcode( $content, 'advanced_slider' ) || has_block( 'ilderemi/advanced-slider', $post ) ) {
			wp_enqueue_style( 'ilderemi-advanced-slider' );
			wp_enqueue_script( 'ilderemi-advanced-slider' );
		}
	}

	public function register_admin_assets( string $hook ): void {
		if ( ! in_array( $hook, array( 'post.php', 'post-new.php', 'edit.php' ), true ) ) {
			return;
		}
		$screen = get_current_screen();
		if ( ! $screen || Post_Type::POST_TYPE !== $screen->post_type ) {
			return;
		}
		wp_enqueue_media();
		wp_enqueue_style( 'ilderemi-advanced-slider-admin', IAS_URL . 'assets/css/admin.css', array(), IAS_VERSION );
		wp_enqueue_script( 'ilderemi-advanced-slider-admin', IAS_URL . 'assets/js/admin.js', array(), IAS_VERSION, true );
		wp_localize_script(
			'ilderemi-advanced-slider-admin',
			'IASAdmin',
			array(
				'chooseImages' => __( 'Choose images', 'ilderemi-advanced-slider' ),
				'useImages'    => __( 'Use selected images', 'ilderemi-advanced-slider' ),
				'confirm'      => __( 'Are you sure?', 'ilderemi-advanced-slider' ),
			)
		);
	}

	public function shortcode( array $atts = array() ): string {
		$atts = shortcode_atts(
			array(
				'id'    => 0,
				'class' => '',
			),
			$atts,
			'ilderemi_slider'
		);

		$id = absint( $atts['id'] );
		if ( ! $id ) {
			return '';
		}
		return $this->renderer->render( $id, array( 'extra_class' => sanitize_html_class( (string) $atts['class'] ) ) );
	}

	public function renderer(): Renderer {
		return $this->renderer;
	}

	public static function activate(): void {
		Post_Type::register();
		flush_rewrite_rules();
	}

	public static function deactivate(): void {
		flush_rewrite_rules();
	}

	public function maybe_preload_lcp_image(): void {
		if ( is_admin() || ! is_singular() ) {
			return;
		}
		$post = get_post();
		if ( ! $post instanceof \WP_Post ) {
			return;
		}
		if ( ! preg_match( '/\[(?:ilderemi_slider|advanced_slider)[^\]]*id=["\']?(\d+)/i', $post->post_content, $match ) ) {
			return;
		}
		$slider_id = absint( $match[1] ?? 0 );
		$image_id  = $this->renderer->first_image_id( $slider_id );
		if ( ! $image_id ) {
			return;
		}
		$url = wp_get_attachment_image_url( $image_id, 'full' );
		if ( $url ) {
			echo '<link rel="preload" as="image" href="' . esc_url( $url ) . '">' . "\n";
		}
	}
}

/**
 * Render a reusable slider from theme/plugin PHP.
 *
 * @param int   $slider_id Slider post ID.
 * @param array $args      Optional renderer overrides.
 * @return string
 */
function render_slider( int $slider_id, array $args = array() ): string {
	return Plugin::instance()->renderer()->render( $slider_id, $args );
}
