<?php
/**
 * Maintenance Mode Class
 *
 * Handles displaying the temporary page to visitors.
 *
 * @package AlmostReadyTemporaryPage
 */

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
	die;
}

/**
 * Class ARTP_Maintenance_Mode
 */
class ARTP_Maintenance_Mode {

	/**
	 * Initialize the maintenance mode functionality.
	 */
	public static function init() {
		add_action( 'template_redirect', array( __CLASS__, 'show_temporary_page' ) );
		add_filter( 'request', array( __CLASS__, 'disable_random_redirect' ) );
		add_filter( 'rest_authentication_errors', array( __CLASS__, 'restrict_rest_api' ), 99 );
		add_filter( 'wp_robots', array( __CLASS__, 'add_noindex_robots' ) );
		add_action( 'wp', array( __CLASS__, 'remove_header_footer' ) );
	}

	/**
	 * Whether the current user sees the site instead of the temporary page.
	 *
	 * On multisite, a login works across the network, so being logged in is
	 * not enough: the user must belong to this site, or be a super admin.
	 *
	 * @return bool
	 */
	public static function can_view_site(): bool {
		if ( ! is_user_logged_in() ) {
			return false;
		}

		return ! is_multisite() || is_user_member_of_blog() || is_super_admin();
	}

	/**
	 * Stop random content redirects (WordPress 7.2+) for visitors.
	 *
	 * Random content redirects (e.g. /random/) are sent before template_redirect,
	 * which would reveal post URLs to visitors who should only see the temporary page.
	 * Removing the query var lets the request reach show_temporary_page() instead.
	 *
	 * @param array $query_vars Parsed query variables.
	 * @return array Modified query variables.
	 */
	public static function disable_random_redirect( $query_vars ) {
		if ( ! isset( $query_vars['random'] ) || self::can_view_site() ) {
			return $query_vars;
		}

		if ( ARTP_Page_Creator::is_active() ) {
			unset( $query_vars['random'] );
		}

		return $query_vars;
	}

	/**
	 * Block the REST API for visitors while the temporary page is active.
	 *
	 * Without this, visitors could read posts and pages through /wp-json/
	 * even though the rest of the site shows the temporary page. Logged-in
	 * users of this site and requests authenticated another way (e.g.
	 * application passwords) are not affected.
	 *
	 * Routes can be opened for visitors with the `artp_rest_allowed_routes`
	 * filter, e.g. a form plugin's namespace such as '/contact-form-7/v1'.
	 *
	 * @param WP_Error|null|true $result Authentication result from earlier callbacks.
	 * @return WP_Error|null|true Modified authentication result.
	 */
	public static function restrict_rest_api( $result ) {
		// Respect a result another authentication method already returned.
		if ( null !== $result || self::can_view_site() ) {
			return $result;
		}

		if ( ! ARTP_Page_Creator::is_active() ) {
			return $result;
		}

		$route = isset( $GLOBALS['wp']->query_vars['rest_route'] ) ? (string) $GLOBALS['wp']->query_vars['rest_route'] : '';

		/**
		 * Filters the REST API routes visitors can still use while the temporary page is active.
		 *
		 * Each entry is a route prefix, e.g. '/contact-form-7/v1' or '/wc/store'.
		 *
		 * @since 1.2.0
		 *
		 * @param string[] $allowed_routes Route prefixes. Default empty.
		 * @param string   $route          The requested route.
		 */
		$allowed_routes = (array) apply_filters( 'artp_rest_allowed_routes', array(), $route );

		foreach ( $allowed_routes as $allowed_route ) {
			$allowed_route = '/' . trim( (string) $allowed_route, '/' );
			if ( $route === $allowed_route || str_starts_with( $route, trailingslashit( $allowed_route ) ) ) {
				return $result;
			}
		}

		return new WP_Error(
			'artp_rest_unavailable',
			__( 'The REST API is unavailable while the site is in Almost Ready mode.', 'almost-ready-temporary-page' ),
			array( 'status' => rest_authorization_required_code() )
		);
	}

	/**
	 * Show the temporary page to non-logged-in users.
	 */
	public static function show_temporary_page() {
		// Don't show to logged-in users of this site.
		if ( self::can_view_site() ) {
			return;
		}

		// Don't show on the temporary page itself to avoid loops.
		$page_id = ARTP_Page_Creator::get_temporary_page_id();
		if ( $page_id && is_page( $page_id ) ) {
			return;
		}

		// Don't show in admin or login pages.
		if ( is_admin() || ( isset( $GLOBALS['pagenow'] ) && 'wp-login.php' === $GLOBALS['pagenow'] ) ) {
			return;
		}

		// Redirect common admin/login URL shortcuts (e.g. /login, /admin) to wp-login.php.
		// Checked unconditionally because with an index.php permalink prefix WordPress may
		// resolve these paths as a front-page query rather than a 404.
		$request_uri     = isset( $_SERVER['REQUEST_URI'] ) ? sanitize_url( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';
		$request_path    = untrailingslashit( strtok( $request_uri, '?' ) );
		$admin_shortcuts = array(
			home_url( 'login', 'relative' ),
			home_url( 'admin', 'relative' ),
			home_url( 'wp-login.php', 'relative' ),
			home_url( 'wp-admin', 'relative' ),
			site_url( 'wp-login.php', 'relative' ),
		);
		if ( in_array( $request_path, $admin_shortcuts, true ) ) {
			wp_safe_redirect( wp_login_url() );
			exit;
		}

		// Get the temporary page.
		$temporary_page = ARTP_Page_Creator::get_temporary_page();

		if ( ! $temporary_page || ! ARTP_Page_Creator::is_active() ) {
			return;
		}

		// Redirect to the temporary page. Keep browsers and proxies from caching
		// the redirect, so visitors reach the real site once it is turned off.
		nocache_headers();
		wp_safe_redirect( get_permalink( $temporary_page->ID ), 302 );
		exit;
	}

	/**
	 * Whether the current request shows the temporary page as a temporary page.
	 *
	 * True while the mode is on. While it is off, only the plugin's own page
	 * keeps the blank layout (e.g. for previews); a page the user chose is
	 * back to being a normal page with the theme's header, footer and indexing.
	 *
	 * @return bool
	 */
	private static function is_temporary_page_view(): bool {
		$page_id = ARTP_Page_Creator::get_temporary_page_id();
		if ( ! $page_id || ! is_page( $page_id ) ) {
			return false;
		}

		return ARTP_Page_Creator::is_active() || ARTP_Page_Creator::is_plugin_page( $page_id );
	}

	/**
	 * Remove header and footer from the temporary page.
	 */
	public static function remove_header_footer() {
		// Only apply to the temporary page.
		if ( ! self::is_temporary_page_view() ) {
			return;
		}

		// The temporary page is short-lived; don't let browsers or proxies keep it.
		nocache_headers();

		// Remove theme support for various features to prevent header/footer rendering.
		add_filter( 'show_admin_bar', '__return_false' );

		// Remove header and footer hooks for classic themes.
		add_filter( 'get_header', array( __CLASS__, 'blank_header' ) );
		add_filter( 'get_footer', array( __CLASS__, 'blank_footer' ) );

		// For block themes, remove template parts.
		add_filter( 'render_block', array( __CLASS__, 'remove_template_parts' ), 10, 2 );

		// Use a custom template.
		add_filter( 'template_include', array( __CLASS__, 'custom_template' ) );
	}

	/**
	 * Blank header function.
	 */
	public static function blank_header() {
		return true;
	}

	/**
	 * Blank footer function.
	 */
	public static function blank_footer() {
		return true;
	}

	/**
	 * Remove template parts (header/footer) from block themes.
	 *
	 * @param string $block_content The block content.
	 * @param array  $block The block array.
	 * @return string Modified block content.
	 */
	public static function remove_template_parts( $block_content, $block ) {
		// Remove header and footer template parts.
		if ( isset( $block['blockName'] ) && 'core/template-part' === $block['blockName'] ) {
			if ( isset( $block['attrs']['slug'] ) ) {
				$slug = $block['attrs']['slug'];
				// Remove header and footer template parts.
				if ( in_array( $slug, array( 'header', 'footer' ), true ) ) {
					return '';
				}
			}
		}
		return $block_content;
	}

	/**
	 * Use a custom blank template for the temporary page.
	 *
	 * @param string $template The path of the template to include.
	 * @return string Modified template path.
	 */
	public static function custom_template( $template ) {
		if ( self::is_temporary_page_view() ) {
			$custom_template = ARTP_PLUGIN_DIR . 'templates/temporary-page-template.php';
			if ( file_exists( $custom_template ) ) {
				return $custom_template;
			}
		}
		return $template;
	}

	/**
	 * Add noindex robots meta tag to temporary page.
	 *
	 * @param array $robots Current robots directives.
	 * @return array Modified robots directives.
	 */
	public static function add_noindex_robots( $robots ) {
		if ( self::is_temporary_page_view() ) {
			$robots['noindex']  = true;
			$robots['nofollow'] = true;
		}

		return $robots;
	}
}
