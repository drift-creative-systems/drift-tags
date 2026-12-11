<?php
/**
 * Removes everything the plugin saved when it's deleted, including the raw code option left by 1.x.
 *
 * @package Drift_Tags
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

/**
 * Removes this site's options and scheduled ping.
 *
 * @return void
 */
function drift_tags_uninstall_site() {
	delete_option( 'drift_tags_ids' );
	delete_option( 'drift_tags_code' );
	delete_option( 'drift_tags_indexnow_key' );
	delete_option( 'drift_tags_indexnow_queue' );
	delete_option( 'drift_tags_indexnow_status' );
	wp_clear_scheduled_hook( 'drift_tags_indexnow_send' );
}

if ( is_multisite() ) {
	$drift_tags_site_ids = get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	);

	foreach ( $drift_tags_site_ids as $drift_tags_site_id ) {
		switch_to_blog( $drift_tags_site_id );
		drift_tags_uninstall_site();
		restore_current_blog();
	}
} else {
	drift_tags_uninstall_site();
}
