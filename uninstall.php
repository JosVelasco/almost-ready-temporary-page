<?php
/**
 * Uninstall handler.
 *
 * Runs when the plugin is deleted from the WordPress admin. Only removes
 * plugin data if the user has opted in via the settings page. The temporary
 * page itself is never deleted. On multisite, each site's own choice applies.
 *
 * @package AlmostReadyTemporaryPage
 */

// If this file is called directly, abort.
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	die;
}

/**
 * Remove the plugin's data from the current site, if its admin opted in.
 */
function artp_uninstall_site() {
	if ( get_option( 'artp_delete_on_uninstall' ) ) {
		delete_option( 'artp_page_id' );
		delete_option( 'artp_active' );
		delete_post_meta_by_key( '_artp_published_by_plugin' );
		delete_option( 'artp_delete_on_uninstall' );
	}
}

if ( is_multisite() ) {
	delete_site_option( 'artp_network_activated' );

	// The plugin files are shared by every site, so check them all.
	foreach ( get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	) as $artp_site_id ) {
		switch_to_blog( $artp_site_id );
		artp_uninstall_site();
		restore_current_blog();
	}
} else {
	artp_uninstall_site();
}
