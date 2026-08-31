<?php
/**
 * Admin UI and secure actions.
 *
 * @package IlderemiAdvancedSlider
 */

namespace Ilderemi\AdvancedSlider;

defined( 'ABSPATH' ) || exit;

final class Admin {
	private Renderer $renderer;

	public function __construct( Renderer $renderer ) {
		$this->renderer = $renderer;
	}

	public function hooks(): void {
		add_action( 'add_meta_boxes_' . Post_Type::POST_TYPE, array( $this, 'meta_boxes' ) );
		add_action( 'save_post_' . Post_Type::POST_TYPE, array( $this, 'save' ), 10, 2 );
		add_filter( 'manage_' . Post_Type::POST_TYPE . '_posts_columns', array( $this, 'columns' ) );
		add_action( 'manage_' . Post_Type::POST_TYPE . '_posts_custom_column', array( $this, 'column' ), 10, 2 );
		add_filter( 'post_row_actions', array( $this, 'row_actions' ), 10, 2 );
		add_action( 'admin_post_ias_duplicate_slider', array( $this, 'duplicate' ) );
		add_action( 'admin_post_ias_export_slider', array( $this, 'export' ) );
		add_action( 'admin_post_ias_import_slider', array( $this, 'import' ) );
		add_action( 'admin_notices', array( $this, 'notices' ) );
	}

	public function meta_boxes(): void {
		add_meta_box( 'ias_builder', __( 'Slider Builder', 'ilderemi-advanced-slider' ), array( $this, 'builder_box' ), Post_Type::POST_TYPE, 'normal', 'high' );
		add_meta_box( 'ias_embed', __( 'Embed', 'ilderemi-advanced-slider' ), array( $this, 'embed_box' ), Post_Type::POST_TYPE, 'side', 'high' );
		add_meta_box( 'ias_tools', __( 'Tools', 'ilderemi-advanced-slider' ), array( $this, 'tools_box' ), Post_Type::POST_TYPE, 'side', 'default' );
	}

	public function builder_box( \WP_Post $post ): void {
		$config = Sanitizer::get( $post->ID );
		wp_nonce_field( 'ias_save_slider_' . $post->ID, 'ias_nonce' );
		$roles = wp_roles()->roles;
		?>
		<div class="ias-admin" data-ias-admin>
			<nav class="ias-tabs" role="tablist">
				<button type="button" class="ias-tab is-active" id="ias-tab-content" role="tab" aria-selected="true" aria-controls="ias-panel-content" data-tab="content"><?php esc_html_e( 'Content', 'ilderemi-advanced-slider' ); ?></button>
				<button type="button" class="ias-tab" id="ias-tab-behavior" role="tab" aria-selected="false" aria-controls="ias-panel-behavior" data-tab="behavior"><?php esc_html_e( 'Behavior', 'ilderemi-advanced-slider' ); ?></button>
				<button type="button" class="ias-tab" id="ias-tab-responsive" role="tab" aria-selected="false" aria-controls="ias-panel-responsive" data-tab="responsive"><?php esc_html_e( 'Responsive', 'ilderemi-advanced-slider' ); ?></button>
				<button type="button" class="ias-tab" id="ias-tab-appearance" role="tab" aria-selected="false" aria-controls="ias-panel-appearance" data-tab="appearance"><?php esc_html_e( 'Appearance', 'ilderemi-advanced-slider' ); ?></button>
				<button type="button" class="ias-tab" id="ias-tab-visibility" role="tab" aria-selected="false" aria-controls="ias-panel-visibility" data-tab="visibility"><?php esc_html_e( 'Visibility', 'ilderemi-advanced-slider' ); ?></button>
			</nav>

			<section class="ias-panel is-active" id="ias-panel-content" role="tabpanel" aria-labelledby="ias-tab-content" data-panel="content">
				<div class="ias-grid ias-grid-3">
					<?php $this->select( 'source', __( 'Content source', 'ilderemi-advanced-slider' ), $config['source'], array( 'manual' => __( 'Manual slides', 'ilderemi-advanced-slider' ), 'gallery' => __( 'Media gallery', 'ilderemi-advanced-slider' ), 'posts' => __( 'Posts / CPT', 'ilderemi-advanced-slider' ), 'woocommerce' => __( 'WooCommerce products', 'ilderemi-advanced-slider' ), 'acf_gallery' => __( 'ACF gallery', 'ilderemi-advanced-slider' ) ) ); ?>
					<?php $this->select( 'effect', __( 'Transition', 'ilderemi-advanced-slider' ), $config['effect'], array( 'slide' => __( 'Slide', 'ilderemi-advanced-slider' ), 'fade' => __( 'Fade', 'ilderemi-advanced-slider' ), 'scale' => __( 'Scale', 'ilderemi-advanced-slider' ) ) ); ?>
					<?php $this->select( 'direction', __( 'Direction', 'ilderemi-advanced-slider' ), $config['direction'], array( 'horizontal' => __( 'Horizontal', 'ilderemi-advanced-slider' ), 'vertical' => __( 'Vertical', 'ilderemi-advanced-slider' ) ) ); ?>
					<?php $this->number( 'posts_per_page', __( 'Dynamic items limit', 'ilderemi-advanced-slider' ), $config['posts_per_page'], 1, 50 ); ?>
				</div>

				<div class="ias-source-panel" data-source-panel="manual">
					<div class="ias-section-heading"><h3><?php esc_html_e( 'Slides', 'ilderemi-advanced-slider' ); ?></h3><button type="button" class="button button-primary" data-add-slide><?php esc_html_e( 'Add slide', 'ilderemi-advanced-slider' ); ?></button></div>
					<div class="ias-slides" data-slides>
						<?php foreach ( $config['slides'] as $index => $slide ) : $this->slide_card( $index, $slide ); endforeach; ?>
					</div>
				</div>

				<div class="ias-source-panel" data-source-panel="gallery">
					<label class="ias-field"><span><?php esc_html_e( 'Gallery images', 'ilderemi-advanced-slider' ); ?></span><input type="hidden" name="ias[gallery_ids_csv]" data-gallery-ids value="<?php echo esc_attr( implode( ',', $config['gallery_ids'] ) ); ?>"><button type="button" class="button" data-choose-gallery><?php esc_html_e( 'Choose images', 'ilderemi-advanced-slider' ); ?></button><small data-gallery-summary><?php echo esc_html( sprintf( _n( '%d image selected', '%d images selected', count( $config['gallery_ids'] ), 'ilderemi-advanced-slider' ), count( $config['gallery_ids'] ) ) ); ?></small></label>
				</div>

				<div class="ias-source-panel" data-source-panel="posts">
					<div class="ias-grid ias-grid-3">
						<label class="ias-field"><span><?php esc_html_e( 'Post type', 'ilderemi-advanced-slider' ); ?></span><select name="ias[post_type]"><?php foreach ( get_post_types( array( 'publicly_queryable' => true ), 'objects' ) as $pt ) : ?><option value="<?php echo esc_attr( $pt->name ); ?>" <?php selected( $config['post_type'], $pt->name ); ?>><?php echo esc_html( $pt->labels->singular_name ); ?></option><?php endforeach; ?></select></label>
						<?php $this->select( 'orderby', __( 'Order by', 'ilderemi-advanced-slider' ), $config['orderby'], array( 'date' => __( 'Date', 'ilderemi-advanced-slider' ), 'modified' => __( 'Modified', 'ilderemi-advanced-slider' ), 'title' => __( 'Title', 'ilderemi-advanced-slider' ), 'menu_order' => __( 'Menu order', 'ilderemi-advanced-slider' ), 'rand' => __( 'Random', 'ilderemi-advanced-slider' ), 'comment_count' => __( 'Comment count', 'ilderemi-advanced-slider' ), 'meta_value' => __( 'Meta value', 'ilderemi-advanced-slider' ), 'meta_value_num' => __( 'Numeric meta value', 'ilderemi-advanced-slider' ) ) ); ?>
						<?php $this->select( 'order', __( 'Direction', 'ilderemi-advanced-slider' ), $config['order'], array( 'DESC' => 'DESC', 'ASC' => 'ASC' ) ); ?>
						<?php $this->text( 'taxonomy', __( 'Taxonomy slug', 'ilderemi-advanced-slider' ), $config['taxonomy'], 'category' ); ?>
						<?php $this->text( 'terms_csv', __( 'Term IDs (comma separated)', 'ilderemi-advanced-slider' ), implode( ',', $config['terms'] ), '12,18' ); ?>
						<?php $this->text( 'meta_key', __( 'Meta key', 'ilderemi-advanced-slider' ), $config['meta_key'], '_featured' ); ?>
						<?php $this->text( 'meta_value', __( 'Meta value', 'ilderemi-advanced-slider' ), $config['meta_value'], '1' ); ?>
						<?php $this->select( 'meta_compare', __( 'Meta compare', 'ilderemi-advanced-slider' ), $config['meta_compare'], array_combine( array( '=', '!=', '>', '>=', '<', '<=', 'LIKE', 'NOT LIKE', 'IN', 'NOT IN', 'EXISTS', 'NOT EXISTS' ), array( '=', '!=', '>', '>=', '<', '<=', 'LIKE', 'NOT LIKE', 'IN', 'NOT IN', 'EXISTS', 'NOT EXISTS' ) ) ); ?>
					</div>
				</div>

				<div class="ias-source-panel" data-source-panel="woocommerce">
					<div class="ias-grid ias-grid-2">
						<?php $this->select( 'woo_mode', __( 'Product query', 'ilderemi-advanced-slider' ), $config['woo_mode'], array( 'latest' => __( 'Latest', 'ilderemi-advanced-slider' ), 'featured' => __( 'Featured', 'ilderemi-advanced-slider' ), 'sale' => __( 'On sale', 'ilderemi-advanced-slider' ), 'best_selling' => __( 'Best selling', 'ilderemi-advanced-slider' ), 'top_rated' => __( 'Top rated', 'ilderemi-advanced-slider' ) ) ); ?>
					</div>
				</div>

				<div class="ias-source-panel" data-source-panel="acf_gallery">
					<div class="ias-grid ias-grid-2">
						<?php $this->text( 'acf_field', __( 'ACF gallery field name', 'ilderemi-advanced-slider' ), $config['acf_field'], 'hero_gallery' ); ?>
						<?php $this->number( 'acf_post_id', __( 'Source post ID (optional)', 'ilderemi-advanced-slider' ), $config['acf_post_id'], 0, PHP_INT_MAX ); ?>
					</div>
				</div>
			</section>

			<section class="ias-panel" id="ias-panel-behavior" role="tabpanel" aria-labelledby="ias-tab-behavior" data-panel="behavior" hidden>
				<div class="ias-grid ias-grid-3">
					<?php $this->checkbox( 'autoplay', __( 'Autoplay', 'ilderemi-advanced-slider' ), $config['autoplay'] ); ?>
					<?php $this->number( 'autoplay_delay', __( 'Autoplay delay (ms)', 'ilderemi-advanced-slider' ), $config['autoplay_delay'], 1000, 60000 ); ?>
					<?php $this->checkbox( 'loop', __( 'Loop / rewind', 'ilderemi-advanced-slider' ), $config['loop'] ); ?>
					<?php $this->checkbox( 'arrows', __( 'Navigation arrows', 'ilderemi-advanced-slider' ), $config['arrows'] ); ?>
					<?php $this->select( 'pagination', __( 'Pagination', 'ilderemi-advanced-slider' ), $config['pagination'], array( 'bullets' => __( 'Bullets', 'ilderemi-advanced-slider' ), 'fraction' => __( 'Fraction', 'ilderemi-advanced-slider' ), 'progress' => __( 'Progress', 'ilderemi-advanced-slider' ), 'none' => __( 'None', 'ilderemi-advanced-slider' ) ) ); ?>
					<?php $this->checkbox( 'show_play_pause', __( 'Autoplay pause button', 'ilderemi-advanced-slider' ), $config['show_play_pause'] ); ?>
					<?php $this->checkbox( 'pause_hover', __( 'Pause on hover', 'ilderemi-advanced-slider' ), $config['pause_hover'] ); ?>
					<?php $this->checkbox( 'pause_focus', __( 'Pause on focus', 'ilderemi-advanced-slider' ), $config['pause_focus'] ); ?>
					<?php $this->checkbox( 'pause_viewport', __( 'Pause outside viewport', 'ilderemi-advanced-slider' ), $config['pause_viewport'] ); ?>
					<?php $this->checkbox( 'keyboard', __( 'Keyboard navigation', 'ilderemi-advanced-slider' ), $config['keyboard'] ); ?>
					<?php $this->checkbox( 'mousewheel', __( 'Mouse wheel navigation', 'ilderemi-advanced-slider' ), $config['mousewheel'] ); ?>
					<?php $this->checkbox( 'drag', __( 'Touch / pointer drag', 'ilderemi-advanced-slider' ), $config['drag'] ); ?>
					<?php $this->checkbox( 'adaptive_height', __( 'Adaptive height', 'ilderemi-advanced-slider' ), $config['adaptive_height'] ); ?>
					<?php $this->number( 'gap', __( 'Gap (px)', 'ilderemi-advanced-slider' ), $config['gap'], 0, 160 ); ?>
					<?php $this->number( 'start_at', __( 'Start at slide (zero-based)', 'ilderemi-advanced-slider' ), $config['start_at'], 0, 999 ); ?>
				</div>
			</section>

			<section class="ias-panel" id="ias-panel-responsive" role="tabpanel" aria-labelledby="ias-tab-responsive" data-panel="responsive" hidden>
				<div class="ias-grid ias-grid-3">
					<?php $this->number( 'slides_desktop', __( 'Slides / desktop', 'ilderemi-advanced-slider' ), $config['slides_desktop'], 1, 8 ); ?>
					<?php $this->number( 'slides_tablet', __( 'Slides / tablet', 'ilderemi-advanced-slider' ), $config['slides_tablet'], 1, 8 ); ?>
					<?php $this->number( 'slides_mobile', __( 'Slides / mobile', 'ilderemi-advanced-slider' ), $config['slides_mobile'], 1, 8 ); ?>
					<?php $this->number( 'breakpoint_tablet', __( 'Tablet breakpoint', 'ilderemi-advanced-slider' ), $config['breakpoint_tablet'], 600, 2000 ); ?>
					<?php $this->number( 'breakpoint_mobile', __( 'Mobile breakpoint', 'ilderemi-advanced-slider' ), $config['breakpoint_mobile'], 320, 1999 ); ?>
					<?php $this->text( 'height', __( 'Height', 'ilderemi-advanced-slider' ), $config['height'], '520px / 70vh / auto' ); ?>
					<?php $this->text( 'aspect_ratio', __( 'Aspect ratio', 'ilderemi-advanced-slider' ), $config['aspect_ratio'], '16/9' ); ?>
					<?php $this->text( 'custom_class', __( 'Custom CSS classes', 'ilderemi-advanced-slider' ), $config['custom_class'], 'my-slider' ); ?>
					<?php $this->text( 'sync_target', __( 'Sync group', 'ilderemi-advanced-slider' ), $config['sync_target'], 'gallery-a' ); ?>
				</div>
			</section>

			<section class="ias-panel" id="ias-panel-appearance" role="tabpanel" aria-labelledby="ias-tab-appearance" data-panel="appearance" hidden>
				<div class="ias-grid ias-grid-3">
					<?php $this->color( 'text_color', __( 'Text color', 'ilderemi-advanced-slider' ), $config['text_color'] ); ?>
					<?php $this->color( 'button_bg', __( 'Button background', 'ilderemi-advanced-slider' ), $config['button_bg'] ); ?>
					<?php $this->color( 'button_color', __( 'Button text', 'ilderemi-advanced-slider' ), $config['button_color'] ); ?>
					<?php $this->color( 'arrow_bg', __( 'Arrow background', 'ilderemi-advanced-slider' ), $config['arrow_bg'] ); ?>
					<?php $this->color( 'arrow_color', __( 'Arrow color', 'ilderemi-advanced-slider' ), $config['arrow_color'] ); ?>
					<?php $this->color( 'pagination_color', __( 'Pagination color', 'ilderemi-advanced-slider' ), $config['pagination_color'] ); ?>
					<?php $this->number( 'overlay_opacity', __( 'Image overlay opacity (%)', 'ilderemi-advanced-slider' ), $config['overlay_opacity'], 0, 100 ); ?>
					<?php $this->number( 'slide_radius', __( 'Slide radius (px)', 'ilderemi-advanced-slider' ), $config['slide_radius'], 0, 80 ); ?>
					<?php $this->number( 'arrow_size', __( 'Arrow size (px)', 'ilderemi-advanced-slider' ), $config['arrow_size'], 28, 96 ); ?>
					<?php $this->select( 'content_align', __( 'Content alignment', 'ilderemi-advanced-slider' ), $config['content_align'], array( 'start' => __( 'Start', 'ilderemi-advanced-slider' ), 'center' => __( 'Center', 'ilderemi-advanced-slider' ), 'end' => __( 'End', 'ilderemi-advanced-slider' ) ) ); ?>
					<?php $this->select( 'image_fit', __( 'Image fit', 'ilderemi-advanced-slider' ), $config['image_fit'], array( 'cover' => __( 'Cover', 'ilderemi-advanced-slider' ), 'contain' => __( 'Contain', 'ilderemi-advanced-slider' ) ) ); ?>
				</div>
			</section>

			<section class="ias-panel" id="ias-panel-visibility" role="tabpanel" aria-labelledby="ias-tab-visibility" data-panel="visibility" hidden>
				<div class="ias-grid ias-grid-2">
					<?php $this->select( 'logged_in', __( 'Authentication visibility', 'ilderemi-advanced-slider' ), $config['logged_in'], array( 'all' => __( 'Everyone', 'ilderemi-advanced-slider' ), 'logged_in' => __( 'Logged-in users', 'ilderemi-advanced-slider' ), 'logged_out' => __( 'Logged-out visitors', 'ilderemi-advanced-slider' ) ) ); ?>
					<?php $this->text( 'aria_label', __( 'Accessible slider label', 'ilderemi-advanced-slider' ), $config['aria_label'], __( 'Featured content', 'ilderemi-advanced-slider' ) ); ?>
					<label class="ias-field"><span><?php esc_html_e( 'Start date/time', 'ilderemi-advanced-slider' ); ?></span><input type="datetime-local" name="ias[schedule_start]" value="<?php echo esc_attr( $config['schedule_start'] ); ?>"></label>
					<label class="ias-field"><span><?php esc_html_e( 'End date/time', 'ilderemi-advanced-slider' ); ?></span><input type="datetime-local" name="ias[schedule_end]" value="<?php echo esc_attr( $config['schedule_end'] ); ?>"></label>
				</div>
				<fieldset class="ias-field"><legend><?php esc_html_e( 'Allowed roles (empty = all applicable users)', 'ilderemi-advanced-slider' ); ?></legend><div class="ias-check-grid"><?php foreach ( $roles as $role_key => $role ) : ?><label><input type="checkbox" name="ias[roles][]" value="<?php echo esc_attr( $role_key ); ?>" <?php checked( in_array( $role_key, $config['roles'], true ) ); ?>> <?php echo esc_html( translate_user_role( $role['name'] ) ); ?></label><?php endforeach; ?></div></fieldset>
			</section>
		</div>

		<script type="text/template" id="ias-slide-template"><?php $this->slide_card( '__INDEX__', array() ); ?></script>
		<?php
	}

	public function embed_box( \WP_Post $post ): void {
		if ( ! $post->ID ) {
			return;
		}
		?>
		<p><strong><?php esc_html_e( 'Shortcode', 'ilderemi-advanced-slider' ); ?></strong></p>
		<input class="widefat" type="text" readonly value="[ilderemi_slider id=&quot;<?php echo esc_attr( (string) $post->ID ); ?>&quot;]" onclick="this.select();">
		<p><strong><?php esc_html_e( 'PHP', 'ilderemi-advanced-slider' ); ?></strong></p>
		<code>echo \Ilderemi\AdvancedSlider\render_slider(<?php echo esc_html( (string) $post->ID ); ?>);</code>
		<?php
	}

	public function tools_box( \WP_Post $post ): void {
		if ( ! $post->ID ) {
			return;
		}
		$export_url = wp_nonce_url( admin_url( 'admin-post.php?action=ias_export_slider&slider_id=' . $post->ID ), 'ias_export_' . $post->ID );
		?>
		<p><a class="button" href="<?php echo esc_url( $export_url ); ?>"><?php esc_html_e( 'Export JSON', 'ilderemi-advanced-slider' ); ?></a></p>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" enctype="multipart/form-data">
			<input type="hidden" name="action" value="ias_import_slider">
			<input type="hidden" name="slider_id" value="<?php echo esc_attr( (string) $post->ID ); ?>">
			<?php wp_nonce_field( 'ias_import_' . $post->ID ); ?>
			<label><strong><?php esc_html_e( 'Import JSON into this slider', 'ilderemi-advanced-slider' ); ?></strong><input style="margin-top:8px" type="file" name="ias_import" accept="application/json,.json" required></label>
			<p><button class="button" type="submit"><?php esc_html_e( 'Import', 'ilderemi-advanced-slider' ); ?></button></p>
		</form>
		<?php
	}

	public function save( int $post_id, \WP_Post $post ): void {
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}
		if ( ! isset( $_POST['ias_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['ias_nonce'] ) ), 'ias_save_slider_' . $post_id ) ) {
			return;
		}
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		$raw = isset( $_POST['ias'] ) && is_array( $_POST['ias'] ) ? wp_unslash( $_POST['ias'] ) : array();
		$raw['gallery_ids'] = $this->csv_ids( $raw['gallery_ids_csv'] ?? '' );
		$raw['terms']       = $this->csv_ids( $raw['terms_csv'] ?? '' );
		unset( $raw['gallery_ids_csv'], $raw['terms_csv'] );
		$config = Sanitizer::sanitize_config( $raw );
		update_post_meta( $post_id, Sanitizer::META_KEY, $config );
	}

	public function columns( array $columns ): array {
		$columns['ias_shortcode'] = __( 'Shortcode', 'ilderemi-advanced-slider' );
		$columns['ias_source']    = __( 'Source', 'ilderemi-advanced-slider' );
		return $columns;
	}

	public function column( string $column, int $post_id ): void {
		if ( 'ias_shortcode' === $column ) {
			echo '<code>[ilderemi_slider id=&quot;' . esc_html( (string) $post_id ) . '&quot;]</code>';
		}
		if ( 'ias_source' === $column ) {
			$config = Sanitizer::get( $post_id );
			echo esc_html( ucwords( str_replace( '_', ' ', $config['source'] ) ) );
		}
	}

	public function row_actions( array $actions, \WP_Post $post ): array {
		if ( Post_Type::POST_TYPE !== $post->post_type || ! current_user_can( 'edit_post', $post->ID ) ) {
			return $actions;
		}
		$url = wp_nonce_url( admin_url( 'admin-post.php?action=ias_duplicate_slider&slider_id=' . $post->ID ), 'ias_duplicate_' . $post->ID );
		$actions['ias_duplicate'] = '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Duplicate', 'ilderemi-advanced-slider' ) . '</a>';
		return $actions;
	}

	public function duplicate(): void {
		$id = isset( $_GET['slider_id'] ) ? absint( wp_unslash( $_GET['slider_id'] ) ) : 0;
		check_admin_referer( 'ias_duplicate_' . $id );
		if ( ! $id || ! current_user_can( 'edit_post', $id ) ) {
			wp_die( esc_html__( 'You are not allowed to duplicate this slider.', 'ilderemi-advanced-slider' ), '', array( 'response' => 403 ) );
		}
		$post = get_post( $id );
		if ( ! $post instanceof \WP_Post || Post_Type::POST_TYPE !== $post->post_type ) {
			wp_die( esc_html__( 'Slider not found.', 'ilderemi-advanced-slider' ), '', array( 'response' => 404 ) );
		}
		$new_id = wp_insert_post(
			array(
				'post_type'   => Post_Type::POST_TYPE,
				'post_status' => 'draft',
				'post_title'  => sprintf( __( '%s — Copy', 'ilderemi-advanced-slider' ), $post->post_title ),
			),
			true
		);
		if ( is_wp_error( $new_id ) ) {
			wp_die( esc_html( $new_id->get_error_message() ), '', array( 'response' => 500 ) );
		}
		update_post_meta( $new_id, Sanitizer::META_KEY, Sanitizer::get( $id ) );
		wp_safe_redirect( admin_url( 'post.php?action=edit&post=' . $new_id . '&ias_notice=duplicated' ) );
		exit;
	}

	public function export(): void {
		$id = isset( $_GET['slider_id'] ) ? absint( wp_unslash( $_GET['slider_id'] ) ) : 0;
		check_admin_referer( 'ias_export_' . $id );
		if ( ! $id || ! current_user_can( 'edit_post', $id ) ) {
			wp_die( esc_html__( 'You are not allowed to export this slider.', 'ilderemi-advanced-slider' ), '', array( 'response' => 403 ) );
		}
		$title    = get_the_title( $id ) ?: 'slider-' . $id;
		$filename = sanitize_file_name( $title ) ?: 'slider-' . $id;
		$payload  = array(
			'format'  => 'ilderemi-advanced-slider/1',
			'title'   => $title,
			'config'  => Sanitizer::get( $id ),
		);
		nocache_headers();
		header( 'Content-Type: application/json; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="' . $filename . '.json"' );
		echo wp_json_encode( $payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON download response.
		exit;
	}

	public function import(): void {
		$id = isset( $_POST['slider_id'] ) ? absint( wp_unslash( $_POST['slider_id'] ) ) : 0;
		check_admin_referer( 'ias_import_' . $id );
		if ( ! $id || ! current_user_can( 'edit_post', $id ) ) {
			wp_die( esc_html__( 'You are not allowed to import into this slider.', 'ilderemi-advanced-slider' ), '', array( 'response' => 403 ) );
		}
		if ( empty( $_FILES['ias_import']['tmp_name'] ) || UPLOAD_ERR_OK !== (int) ( $_FILES['ias_import']['error'] ?? UPLOAD_ERR_NO_FILE ) ) {
			wp_die( esc_html__( 'The import file could not be uploaded.', 'ilderemi-advanced-slider' ), '', array( 'response' => 400 ) );
		}
		if ( (int) ( $_FILES['ias_import']['size'] ?? 0 ) > 2 * MB_IN_BYTES ) {
			wp_die( esc_html__( 'The import file is too large.', 'ilderemi-advanced-slider' ), '', array( 'response' => 400 ) );
		}
		$tmp_name = sanitize_text_field( (string) $_FILES['ias_import']['tmp_name'] );
		$name     = sanitize_file_name( (string) ( $_FILES['ias_import']['name'] ?? '' ) );
		if ( ! is_uploaded_file( $tmp_name ) || 'json' !== strtolower( pathinfo( $name, PATHINFO_EXTENSION ) ) ) {
			wp_die( esc_html__( 'Invalid import upload.', 'ilderemi-advanced-slider' ), '', array( 'response' => 400 ) );
		}
		$contents = file_get_contents( $tmp_name ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Verified local temporary upload.
		$data     = json_decode( (string) $contents, true );
		if ( ! is_array( $data ) || 'ilderemi-advanced-slider/1' !== ( $data['format'] ?? '' ) || ! is_array( $data['config'] ?? null ) ) {
			wp_die( esc_html__( 'Invalid slider export file.', 'ilderemi-advanced-slider' ), '', array( 'response' => 400 ) );
		}
		$config = $data['config'];
		// Site-local IDs must not be silently re-used after cross-site import.
		$config['gallery_ids'] = array();
		$config['acf_post_id'] = 0;
		foreach ( (array) ( $config['slides'] ?? array() ) as &$slide ) {
			$slide['image_id']    = 0;
			$slide['template_id'] = 0;
		}
		unset( $slide );
		update_post_meta( $id, Sanitizer::META_KEY, Sanitizer::sanitize_config( $config ) );
		if ( ! empty( $data['title'] ) ) {
			wp_update_post( array( 'ID' => $id, 'post_title' => sanitize_text_field( $data['title'] ) ) );
		}
		wp_safe_redirect( admin_url( 'post.php?action=edit&post=' . $id . '&ias_notice=imported' ) );
		exit;
	}

	public function notices(): void {
		if ( ! isset( $_GET['ias_notice'] ) || '' === $_GET['ias_notice'] ) {
			return;
		}
		$notice = sanitize_key( wp_unslash( $_GET['ias_notice'] ) );
		$message = match ( $notice ) {
			'duplicated' => __( 'Slider duplicated successfully.', 'ilderemi-advanced-slider' ),
			'imported'   => __( 'Slider imported successfully. Site-local media/template IDs were cleared for safety.', 'ilderemi-advanced-slider' ),
			default      => '',
		};
		if ( $message ) {
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html( $message ) . '</p></div>';
		}
	}

	private function slide_card( int|string $index, array $slide ): void {
		$slide = Sanitizer::sanitize_slide( $slide );
		$name  = 'ias[slides][' . $index . ']';
		?>
		<article class="ias-slide-card" data-slide-card>
			<header><strong><?php esc_html_e( 'Slide', 'ilderemi-advanced-slider' ); ?> <span data-slide-number><?php echo esc_html( is_numeric( $index ) ? (string) ( (int) $index + 1 ) : '#' ); ?></span></strong><div><button type="button" class="button-link" data-move-up aria-label="<?php esc_attr_e( 'Move slide up', 'ilderemi-advanced-slider' ); ?>">↑</button> · <button type="button" class="button-link" data-move-down aria-label="<?php esc_attr_e( 'Move slide down', 'ilderemi-advanced-slider' ); ?>">↓</button> · <button type="button" class="button-link" data-duplicate-slide><?php esc_html_e( 'Duplicate', 'ilderemi-advanced-slider' ); ?></button> · <button type="button" class="button-link-delete" data-remove-slide><?php esc_html_e( 'Remove', 'ilderemi-advanced-slider' ); ?></button></div></header>
			<div class="ias-grid ias-grid-3">
				<label class="ias-field"><span><?php esc_html_e( 'Slide type', 'ilderemi-advanced-slider' ); ?></span><select name="<?php echo esc_attr( $name . '[type]' ); ?>"><option value="content" <?php selected( $slide['type'], 'content' ); ?>><?php esc_html_e( 'Content', 'ilderemi-advanced-slider' ); ?></option><option value="image" <?php selected( $slide['type'], 'image' ); ?>><?php esc_html_e( 'Image', 'ilderemi-advanced-slider' ); ?></option><option value="video" <?php selected( $slide['type'], 'video' ); ?>><?php esc_html_e( 'Video', 'ilderemi-advanced-slider' ); ?></option><option value="elementor_template" <?php selected( $slide['type'], 'elementor_template' ); ?>><?php esc_html_e( 'Elementor template', 'ilderemi-advanced-slider' ); ?></option></select></label>
				<label class="ias-field"><span><?php esc_html_e( 'Image attachment ID', 'ilderemi-advanced-slider' ); ?></span><div class="ias-inline"><input type="number" min="0" name="<?php echo esc_attr( $name . '[image_id]' ); ?>" value="<?php echo esc_attr( (string) $slide['image_id'] ); ?>"><button type="button" class="button" data-choose-image><?php esc_html_e( 'Choose', 'ilderemi-advanced-slider' ); ?></button></div></label>
				<label class="ias-field"><span><?php esc_html_e( 'Elementor template ID', 'ilderemi-advanced-slider' ); ?></span><input type="number" min="0" name="<?php echo esc_attr( $name . '[template_id]' ); ?>" value="<?php echo esc_attr( (string) $slide['template_id'] ); ?>"></label>
				<label class="ias-field"><span><?php esc_html_e( 'Eyebrow', 'ilderemi-advanced-slider' ); ?></span><input type="text" name="<?php echo esc_attr( $name . '[eyebrow]' ); ?>" value="<?php echo esc_attr( $slide['eyebrow'] ); ?>"></label>
				<label class="ias-field"><span><?php esc_html_e( 'Title', 'ilderemi-advanced-slider' ); ?></span><input type="text" name="<?php echo esc_attr( $name . '[title]' ); ?>" value="<?php echo esc_attr( $slide['title'] ); ?>"></label>
				<label class="ias-field"><span><?php esc_html_e( 'Heading tag', 'ilderemi-advanced-slider' ); ?></span><select name="<?php echo esc_attr( $name . '[heading_tag]' ); ?>"><?php foreach ( array( 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'div', 'p' ) as $tag ) : ?><option value="<?php echo esc_attr( $tag ); ?>" <?php selected( $slide['heading_tag'], $tag ); ?>><?php echo esc_html( strtoupper( $tag ) ); ?></option><?php endforeach; ?></select></label>
			</div>
			<label class="ias-field"><span><?php esc_html_e( 'Description', 'ilderemi-advanced-slider' ); ?></span><textarea rows="4" name="<?php echo esc_attr( $name . '[content]' ); ?>"><?php echo esc_textarea( $slide['content'] ); ?></textarea></label>
			<div class="ias-grid ias-grid-3">
				<label class="ias-field"><span><?php esc_html_e( 'Button text', 'ilderemi-advanced-slider' ); ?></span><input type="text" name="<?php echo esc_attr( $name . '[button_text]' ); ?>" value="<?php echo esc_attr( $slide['button_text'] ); ?>"></label>
				<label class="ias-field"><span><?php esc_html_e( 'Button URL', 'ilderemi-advanced-slider' ); ?></span><input type="url" name="<?php echo esc_attr( $name . '[button_url]' ); ?>" value="<?php echo esc_attr( $slide['button_url'] ); ?>"></label>
				<label class="ias-field ias-checkbox"><input type="checkbox" name="<?php echo esc_attr( $name . '[button_new_window]' ); ?>" value="1" <?php checked( $slide['button_new_window'] ); ?>> <span><?php esc_html_e( 'Open button in new tab', 'ilderemi-advanced-slider' ); ?></span></label>
				<label class="ias-field"><span><?php esc_html_e( 'Video URL', 'ilderemi-advanced-slider' ); ?></span><input type="url" name="<?php echo esc_attr( $name . '[video_url]' ); ?>" value="<?php echo esc_attr( $slide['video_url'] ); ?>" placeholder="YouTube, Vimeo, MP4/WebM/Ogg"></label>
				<label class="ias-field"><span><?php esc_html_e( 'Slide CSS class', 'ilderemi-advanced-slider' ); ?></span><input type="text" name="<?php echo esc_attr( $name . '[custom_class]' ); ?>" value="<?php echo esc_attr( $slide['custom_class'] ); ?>"></label>
			</div>
		</article>
		<?php
	}

	private function text( string $key, string $label, string $value, string $placeholder = '' ): void {
		echo '<label class="ias-field"><span>' . esc_html( $label ) . '</span><input type="text" name="ias[' . esc_attr( $key ) . ']" value="' . esc_attr( $value ) . '" placeholder="' . esc_attr( $placeholder ) . '"></label>';
	}

	private function number( string $key, string $label, int $value, int $min, int $max, string $scope = '' ): void {
		$attr = $scope ? ' data-field-scope="' . esc_attr( $scope ) . '"' : '';
		echo '<label class="ias-field"' . $attr . '><span>' . esc_html( $label ) . '</span><input type="number" min="' . esc_attr( (string) $min ) . '" max="' . esc_attr( (string) $max ) . '" name="ias[' . esc_attr( $key ) . ']" value="' . esc_attr( (string) $value ) . '"></label>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $attr escaped above.
	}

	private function select( string $key, string $label, string $value, array $options ): void {
		echo '<label class="ias-field"><span>' . esc_html( $label ) . '</span><select name="ias[' . esc_attr( $key ) . ']">';
		foreach ( $options as $option_value => $option_label ) {
			echo '<option value="' . esc_attr( (string) $option_value ) . '" ' . selected( $value, (string) $option_value, false ) . '>' . esc_html( (string) $option_label ) . '</option>';
		}
		echo '</select></label>';
	}

	private function color( string $key, string $label, string $value ): void {
		echo '<label class="ias-field"><span>' . esc_html( $label ) . '</span><input type="color" name="ias[' . esc_attr( $key ) . ']" value="' . esc_attr( $value ) . '"></label>';
	}

	private function checkbox( string $key, string $label, bool $value ): void {
		echo '<label class="ias-field ias-checkbox"><input type="checkbox" name="ias[' . esc_attr( $key ) . ']" value="1" ' . checked( $value, true, false ) . '> <span>' . esc_html( $label ) . '</span></label>';
	}

	private function csv_ids( mixed $value ): array {
		return array_values( array_filter( array_map( 'absint', preg_split( '/\s*,\s*/', sanitize_text_field( (string) $value ) ) ?: array() ) ) );
	}
}
