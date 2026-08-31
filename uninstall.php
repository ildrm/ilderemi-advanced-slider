<?php
/**
 * Uninstall handler.
 *
 * Set IAS_DELETE_DATA_ON_UNINSTALL to true in wp-config.php to permanently
 * remove slider posts and metadata when uninstalling the plugin.
 *
 * @package IlderemiAdvancedSlider
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

if ( ! defined( 'IAS_DELETE_DATA_ON_UNINSTALL' ) || true !== IAS_DELETE_DATA_ON_UNINSTALL ) {
	return;
}

$ids = get_posts(
	array(
		'post_type'      => 'ias_slider',
		'post_status'    => 'any',
		'posts_per_page' => -1,
		'fields'         => 'ids',
		'no_found_rows'  => true,
	)
);
foreach ( $ids as $id ) {
	wp_delete_post( $id, true );
}
