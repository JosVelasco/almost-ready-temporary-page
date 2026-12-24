<?php
/**
 * Page Creator Class
 *
 * Handles creation and management of the temporary page.
 *
 * @package AlmostReadyTemporaryPage
 */

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
	die;
}

/**
 * Class ARTP_Page_Creator
 */
class ARTP_Page_Creator {

	/**
	 * The default page slug for the temporary page.
	 *
	 * @var string
	 */
	const PAGE_SLUG = 'almost-ready-temporary';

	/**
	 * The option name used to store the temporary page ID.
	 *
	 * @var string
	 */
	const OPTION_PAGE_ID = 'artp_page_id';

	/**
	 * Meta key that marks the page the plugin created.
	 *
	 * @var string
	 */
	const META_PLUGIN_PAGE = '_artp_temporary_page';

	/**
	 * Option that stores whether the mode is on ('1') or off ('0').
	 *
	 * @var string
	 */
	const OPTION_ACTIVE = 'artp_active';

	/**
	 * Meta key that marks a user's draft page the plugin published on activation.
	 *
	 * @var string
	 */
	const META_PUBLISHED_BY_PLUGIN = '_artp_published_by_plugin';

	/**
	 * True while the plugin itself changes the mode, so the post status hook
	 * doesn't announce the same change twice.
	 *
	 * @var bool
	 */
	private static bool $changing = false;

	/**
	 * Hook into page status changes made outside the plugin.
	 */
	public static function init() {
		self::maybe_migrate();
		add_action( 'transition_post_status', array( __CLASS__, 'on_page_status_change' ), 10, 3 );
	}

	/**
	 * Run a change and announce it if visitors now see something else.
	 *
	 * Wrap several steps in one call so a page switch followed by turning the
	 * mode on is announced once, not as off-then-on.
	 *
	 * @param callable $change The change.
	 */
	public static function track( callable $change ): void {
		if ( self::$changing ) {
			$change();
			return;
		}

		$was_active     = self::is_active();
		self::$changing = true;
		try {
			$change();
		} finally {
			self::$changing = false;
		}
		self::announce( $was_active );
	}

	/**
	 * Fire artp_activated or artp_deactivated if the mode changed.
	 *
	 * @param bool $was_active Whether visitors saw the temporary page before.
	 */
	private static function announce( bool $was_active ): void {
		$is_active = self::is_active();
		if ( $is_active === $was_active ) {
			return;
		}

		$page_id = self::get_temporary_page_id();
		if ( $is_active ) {
			/**
			 * Fires when visitors start seeing the temporary page instead of the site.
			 *
			 * @since 1.3.0
			 *
			 * @param int $page_id ID of the temporary page.
			 */
			do_action( 'artp_activated', $page_id );
		} else {
			/**
			 * Fires when the site becomes public again, for example to purge a page cache.
			 *
			 * This includes the temporary page being trashed or unpublished while the
			 * mode is on, which also makes the site public.
			 *
			 * @since 1.3.0
			 *
			 * @param int $page_id ID of the page that was the temporary page.
			 */
			do_action( 'artp_deactivated', $page_id );
		}
	}

	/**
	 * Announce mode changes caused by trashing, unpublishing or republishing the temporary page.
	 *
	 * @param string  $new_status New post status.
	 * @param string  $old_status Old post status.
	 * @param WP_Post $post       Post.
	 */
	public static function on_page_status_change( $new_status, $old_status, $post ) {
		if ( self::$changing || $new_status === $old_status || (int) $post->ID !== self::get_temporary_page_id() ) {
			return;
		}
		if ( ! self::is_switched_on() ) {
			return;
		}

		self::announce( 'publish' === $old_status );
	}

	/**
	 * Whether a page is the one the plugin created (not a page the user chose).
	 *
	 * @param int $page_id Page ID.
	 * @return bool
	 */
	public static function is_plugin_page( int $page_id ): bool {
		return $page_id && '1' === get_post_meta( $page_id, self::META_PLUGIN_PAGE, true );
	}

	/**
	 * Get the stored temporary page ID.
	 *
	 * @return int Page ID, or 0 if not set.
	 */
	public static function get_temporary_page_id(): int {
		return (int) get_option( self::OPTION_PAGE_ID, 0 );
	}

	/**
	 * Store the temporary page ID in the database.
	 *
	 * @param int $page_id The page ID to store.
	 */
	public static function set_temporary_page_id( int $page_id ): void {
		update_option( self::OPTION_PAGE_ID, $page_id );
	}

	/**
	 * Get the temporary page post object.
	 *
	 * Only reads: installs that predate the stored ID are migrated once by
	 * maybe_migrate().
	 *
	 * @return WP_Post|null The temporary page post object or null.
	 */
	public static function get_temporary_page(): ?WP_Post {
		$page_id = self::get_temporary_page_id();

		if ( $page_id ) {
			$page = get_post( $page_id );
			if ( $page && 'page' === $page->post_type && 'trash' !== $page->post_status ) {
				return $page;
			}

			// The stored page was trashed or deleted. Don't switch to another page
			// behind the user's back; the admin notice tells them instead.
		}

		return null;
	}

	/**
	 * Store the page ID for installs from before 1.1.0, which found the page by its slug.
	 *
	 * Runs once: afterwards the option exists, even if it is 0. A site with no
	 * page yet starts with the mode off, e.g. a site in a network where the
	 * plugin was network activated, so choosing a page doesn't turn it on.
	 */
	public static function maybe_migrate(): void {
		if ( false !== get_option( self::OPTION_PAGE_ID ) ) {
			return;
		}

		$page = get_page_by_path( self::PAGE_SLUG );
		add_option( self::OPTION_PAGE_ID, $page ? $page->ID : 0 );
		if ( ! $page ) {
			add_option( self::OPTION_ACTIVE, '0' );
		}
	}

	/**
	 * Whether a page can be used as the temporary page.
	 *
	 * @param int $page_id Page ID.
	 * @return bool
	 */
	public static function is_usable_page( int $page_id ): bool {
		$page = $page_id ? get_post( $page_id ) : null;

		return $page && 'page' === $page->post_type && in_array( $page->post_status, array( 'publish', 'draft' ), true );
	}

	/**
	 * Create the temporary page on plugin activation.
	 */
	public static function create_temporary_page() {
		// Re-use an already tracked page if possible.
		$existing_id = self::get_temporary_page_id();
		if ( $existing_id ) {
			$page = get_post( $existing_id );
			if ( $page && 'page' === $page->post_type && 'trash' !== $page->post_status ) {
				// activate_temporary_page() publishes it and remembers doing so.
				return $existing_id;
			}
		}

		// Migration: check by slug for installs that pre-date ID storage.
		$existing_page = get_page_by_path( self::PAGE_SLUG );
		if ( $existing_page ) {
			if ( in_array( $existing_page->post_status, array( 'draft', 'trash' ), true ) ) {
				wp_update_post(
					array(
						'ID'          => $existing_page->ID,
						'post_status' => 'publish',
					)
				);
			}
			update_option( self::OPTION_PAGE_ID, $existing_page->ID );
			return $existing_page->ID;
		}

		// Create a fresh page.
		$page_id = wp_insert_post(
			array(
				'post_title'   => __( 'Almost Ready', 'almost-ready-temporary-page' ),
				'post_name'    => self::PAGE_SLUG,
				'post_content' => self::get_default_content(),
				'post_status'  => 'publish',
				'post_type'    => 'page',
				'post_author'  => get_current_user_id(),
				'meta_input'   => array(
					self::META_PLUGIN_PAGE => '1',
					'_wp_page_template'    => 'blank',
				),
			)
		);

		if ( $page_id && ! is_wp_error( $page_id ) ) {
			update_option( self::OPTION_PAGE_ID, $page_id );
		}

		return $page_id;
	}

	/**
	 * Whether visitors are currently sent to the temporary page.
	 *
	 * @return bool
	 */
	public static function is_active(): bool {
		$page = self::get_temporary_page();
		if ( ! $page || 'publish' !== $page->post_status ) {
			return false;
		}

		// Installs from before 1.2.0 have no flag; the page status decides.
		return self::is_switched_on();
	}

	/**
	 * Publish the temporary page and turn the mode on.
	 */
	public static function activate_temporary_page(): void {
		self::track( array( __CLASS__, 'do_activate' ) );
	}

	/**
	 * Publish the temporary page and turn the mode on, without announcing it.
	 */
	private static function do_activate(): void {
		// A site that never had a page gets the default one, e.g. a site in a
		// network where the plugin was network activated. A stored page that
		// went missing is not replaced; the admin notice reports it.
		if ( ! self::get_temporary_page_id() ) {
			self::create_temporary_page();
		}

		$page = self::get_temporary_page();
		if ( $page && 'publish' !== $page->post_status ) {
			wp_update_post(
				array(
					'ID'          => $page->ID,
					'post_status' => 'publish',
				)
			);
			// Remember that we published it, so turning the mode off can undo it.
			update_post_meta( $page->ID, self::META_PUBLISHED_BY_PLUGIN, '1' );
		}
		update_option( self::OPTION_ACTIVE, '1' );
	}

	/**
	 * Turn the mode off.
	 *
	 * The plugin's own page goes back to draft. A page the user chose stays
	 * as it is, since it may hold real content.
	 */
	public static function deactivate_temporary_page(): void {
		self::track(
			function () {
				update_option( self::OPTION_ACTIVE, '0' );
				self::retire_page( self::get_temporary_page_id() );
			}
		);
	}

	/**
	 * Use another page as the temporary page.
	 *
	 * The previous page goes back to draft if the plugin made it public, so it
	 * doesn't stay public and untracked. Turning the mode on or off is up to
	 * the caller.
	 *
	 * @param int $page_id Page ID.
	 */
	public static function use_page( int $page_id ): void {
		$old_page_id = self::get_temporary_page_id();
		if ( ! $page_id || $page_id === $old_page_id ) {
			return;
		}

		self::track(
			function () use ( $old_page_id, $page_id ) {
				self::retire_page( $old_page_id );
				self::set_temporary_page_id( $page_id );
			}
		);
	}

	/**
	 * Turn the mode off on every site of the current network that used the plugin.
	 *
	 * Used when the plugin is network deactivated, which only runs the
	 * deactivation hook on the main site.
	 */
	public static function deactivate_on_all_sites(): void {
		$site_ids = get_sites(
			array(
				'fields'     => 'ids',
				'number'     => 0,
				'network_id' => get_current_network_id(),
			)
		);

		foreach ( $site_ids as $site_id ) {
			switch_to_blog( $site_id );
			if ( self::get_temporary_page_id() || false !== get_option( self::OPTION_ACTIVE ) ) {
				self::deactivate_temporary_page();
			}
			restore_current_blog();
		}
	}

	/**
	 * Whether the mode is on but visitors see the site, because the temporary
	 * page was trashed, unpublished or deleted.
	 *
	 * @return bool
	 */
	public static function is_page_missing(): bool {
		return self::is_switched_on() && self::get_temporary_page_id() && ! self::is_active();
	}

	/**
	 * Whether the mode is switched on, even if no page is published yet.
	 *
	 * @return bool
	 */
	public static function is_switched_on(): bool {
		return '0' !== get_option( self::OPTION_ACTIVE, '1' );
	}

	/**
	 * Set a page to draft if the plugin made it public.
	 *
	 * That is the plugin's own page, or a draft page the plugin published
	 * when it was activated. Pages that were already published are left alone.
	 *
	 * @param int $page_id Page ID.
	 */
	public static function retire_page( int $page_id ): void {
		if ( ! $page_id || 'publish' !== get_post_status( $page_id ) ) {
			return;
		}

		$published_by_plugin = '1' === get_post_meta( $page_id, self::META_PUBLISHED_BY_PLUGIN, true );
		if ( ! self::is_plugin_page( $page_id ) && ! $published_by_plugin ) {
			return;
		}

		delete_post_meta( $page_id, self::META_PUBLISHED_BY_PLUGIN );
		wp_update_post(
			array(
				'ID'          => $page_id,
				'post_status' => 'draft',
			)
		);
	}

	/**
	 * Get the default block content for the temporary page.
	 *
	 * @return string Block content.
	 */
	private static function get_default_content(): string {
		$content = '<!-- wp:cover {"isUserOverlayColor":true,"minHeight":100,"minHeightUnit":"vh","customGradient":"linear-gradient(135deg,rgb(74,29,150) 0%,rgb(139,92,246) 100%)","align":"full","style":{"spacing":{"padding":{"top":"var:preset|spacing|50","bottom":"var:preset|spacing|50","left":"var:preset|spacing|50","right":"var:preset|spacing|50"}}}} -->
<div class="wp-block-cover alignfull" style="padding-top:var(--wp--preset--spacing--50);padding-right:var(--wp--preset--spacing--50);padding-bottom:var(--wp--preset--spacing--50);padding-left:var(--wp--preset--spacing--50);min-height:100vh"><span aria-hidden="true" class="wp-block-cover__background has-background-dim-100 has-background-dim has-background-gradient" style="background:linear-gradient(135deg,rgb(74,29,150) 0%,rgb(139,92,246) 100%)"></span><div class="wp-block-cover__inner-container"><!-- wp:group {"layout":{"type":"constrained","contentSize":"600px"}} -->
<div class="wp-block-group"><!-- wp:heading {"level":1,"style":{"typography":{"textAlign":"center"},"elements":{"link":{"color":{"text":"var:preset|color|white"}}}},"textColor":"white","fontSize":"x-large"} -->
<h1 class="wp-block-heading has-text-align-center has-white-color has-text-color has-link-color has-x-large-font-size"><strong>✨ Almost Ready!</strong></h1>
<!-- /wp:heading -->
<!-- wp:paragraph {"style":{"typography":{"textAlign":"center"}},"fontSize":"medium"} -->
<p class="has-text-align-center has-medium-font-size">We\'re putting the finishing touches on something great. Check back soon!</p>
<!-- /wp:paragraph -->
<!-- wp:spacer {"height":"30px"} -->
<div style="height:30px" aria-hidden="true" class="wp-block-spacer"></div>
<!-- /wp:spacer -->
<!-- wp:paragraph {"style":{"typography":{"textAlign":"center"}},"fontSize":"small"} -->
<p class="has-text-align-center has-small-font-size">In the meantime, feel free to reach out if you have any questions.</p>
<!-- /wp:paragraph -->
<!-- wp:social-links {"size":"has-normal-icon-size","align":"center","layout":{"type":"flex","justifyContent":"center"}} -->
<ul class="wp-block-social-links aligncenter has-normal-icon-size"><!-- wp:social-link {"url":"","service":"instagram"} /-->
<!-- wp:social-link {"service":"linkedin"} /-->
<!-- wp:social-link {"service":"mail"} /--></ul>
<!-- /wp:social-links --></div>
<!-- /wp:group --></div></div>
<!-- /wp:cover -->';

		return $content;
	}
}
