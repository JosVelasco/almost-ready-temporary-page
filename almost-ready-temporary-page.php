<?php
/**
 * Plugin Name: Almost Ready Temporary Page
 * Plugin URI: https://github.com/JosVelasco/almost-ready-temporary-page
 * Description: A simple plugin that displays a customizable temporary page to visitors while allowing logged-in users to work on the site. Fully editable using native WordPress blocks.
 * Version: 1.4.0
 * Requires at least: 6.4
 * Requires PHP: 7.4
 * Author: Jos Velasco
 * Author URI: https://josvelasco.com
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: almost-ready-temporary-page
 *
 * @package AlmostReadyTemporaryPage
 */

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
	die;
}

/**
 * Current plugin version.
 */
define( 'ARTP_VERSION', '1.4.0' );
define( 'ARTP_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'ARTP_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

/**
 * Include required files.
 */
require_once ARTP_PLUGIN_DIR . 'includes/class-page-creator.php';
require_once ARTP_PLUGIN_DIR . 'includes/class-settings-page.php';
require_once ARTP_PLUGIN_DIR . 'includes/class-maintenance-mode.php';
require_once ARTP_PLUGIN_DIR . 'includes/class-admin-notice.php';
require_once ARTP_PLUGIN_DIR . 'includes/class-abilities.php';

/**
 * Activation hook - Create the temporary page and turn the mode on.
 *
 * Network activation turns it on for the main site only, since turning it on
 * everywhere would hide every site in the network at once. Each other site's
 * admin turns it on in Settings, which creates the page on that site.
 *
 * @param bool $network_wide Whether the plugin is being network activated.
 */
function artp_activate_plugin( $network_wide = false ) {
	if ( $network_wide ) {
		// Tell the super admin which site is now hidden. See ARTP_Admin_Notice.
		update_site_option( 'artp_network_activated', '1' );
	}

	ARTP_Page_Creator::create_temporary_page();
	ARTP_Page_Creator::activate_temporary_page();
	flush_rewrite_rules();
}
register_activation_hook( __FILE__, 'artp_activate_plugin' );

/**
 * Deactivation hook - Turn the mode off and set the plugin's page to draft.
 *
 * @param bool $network_wide Whether the plugin is being network deactivated.
 */
function artp_deactivate_plugin( $network_wide = false ) {
	if ( $network_wide ) {
		ARTP_Page_Creator::deactivate_on_all_sites();
		return;
	}

	ARTP_Page_Creator::deactivate_temporary_page();
	flush_rewrite_rules();
}
register_deactivation_hook( __FILE__, 'artp_deactivate_plugin' );

/**
 * Initialize the temporary page functionality.
 */
function artp_init() {
	ARTP_Page_Creator::init();
	ARTP_Maintenance_Mode::init();
	ARTP_Admin_Notice::init();
	ARTP_Settings_Page::init();
	ARTP_Abilities::init();
}
add_action( 'plugins_loaded', 'artp_init' );

/**
 * Add plugin action links.
 *
 * Shows "Edit Page" when the temporary page is active (published), and
 * "Settings" when it is inactive so there is always a clear path to re-enable.
 *
 * @param array $links Plugin action links.
 * @return array Modified plugin action links.
 */
function artp_add_action_links( $links ) {
	$page = ARTP_Page_Creator::get_temporary_page();

	if ( $page && ARTP_Page_Creator::is_active() ) {
		$primary_link = sprintf(
			'<a href="%s">%s</a>',
			esc_url( get_edit_post_link( $page->ID ) ),
			esc_html__( 'Edit Page', 'almost-ready-temporary-page' )
		);
	} else {
		$primary_link = sprintf(
			'<a href="%s">%s</a>',
			esc_url( ARTP_Settings_Page::get_settings_url() ),
			esc_html__( 'Settings', 'almost-ready-temporary-page' )
		);
	}

	array_unshift( $links, $primary_link );

	return $links;
}
add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), 'artp_add_action_links' );
