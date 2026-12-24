<?php
/**
 * Admin Notice Class
 *
 * Displays admin notice when temporary page mode is active.
 *
 * @package AlmostReadyTemporaryPage
 */

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
	die;
}

/**
 * Class ARTP_Admin_Notice
 */
class ARTP_Admin_Notice {

	/**
	 * Initialize the admin notice functionality.
	 */
	public static function init() {
		add_action( 'admin_notices', array( __CLASS__, 'show_temporary_page_notice' ) );
		add_action( 'network_admin_notices', array( __CLASS__, 'show_network_activation_notice' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_admin_scripts' ) );
		add_action( 'wp_ajax_artp_deactivate_temporary_page', array( __CLASS__, 'ajax_deactivate_temporary_page' ) );
		add_action( 'admin_notices', array( __CLASS__, 'show_missing_page_notice' ) );
		add_action( 'admin_post_artp_keep_site_public', array( __CLASS__, 'keep_site_public' ) );
	}

	/**
	 * Warn when the temporary page was trashed or unpublished while the mode is on.
	 *
	 * Visitors then see the site, which is easy to miss.
	 */
	public static function show_missing_page_notice() {
		if ( ! current_user_can( 'manage_options' ) || ! ARTP_Page_Creator::is_page_missing() ) {
			return;
		}

		$page = get_post( ARTP_Page_Creator::get_temporary_page_id() );

		if ( ! $page ) {
			$problem = __( 'The temporary page was deleted.', 'almost-ready-temporary-page' );
		} elseif ( 'trash' === $page->post_status ) {
			/* translators: %s: page title */
			$problem = sprintf( __( 'The temporary page “%s” is in the trash.', 'almost-ready-temporary-page' ), get_the_title( $page ) );
		} else {
			/* translators: %s: page title */
			$problem = sprintf( __( 'The temporary page “%s” is not published.', 'almost-ready-temporary-page' ), get_the_title( $page ) );
		}

		$keep_public_url = wp_nonce_url( admin_url( 'admin-post.php?action=artp_keep_site_public' ), 'artp_keep_site_public' );
		?>
		<div class="notice notice-error artp-missing-page-notice">
			<p>
				<strong><?php esc_html_e( 'Your site is public.', 'almost-ready-temporary-page' ); ?></strong>
				<?php echo esc_html( $problem ); ?>
				<?php esc_html_e( 'Visitors see the site instead of the temporary page.', 'almost-ready-temporary-page' ); ?>
			</p>
			<p>
				<a href="<?php echo esc_url( ARTP_Settings_Page::get_settings_url() ); ?>" class="button button-primary"><?php esc_html_e( 'Show a temporary page again', 'almost-ready-temporary-page' ); ?></a>
				<a href="<?php echo esc_url( $keep_public_url ); ?>" class="button"><?php esc_html_e( 'Keep the site public', 'almost-ready-temporary-page' ); ?></a>
			</p>
		</div>
		<?php
	}

	/**
	 * Turn the mode off after the temporary page went missing, so the warning goes away.
	 */
	public static function keep_site_public() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to perform this action.', 'almost-ready-temporary-page' ) );
		}
		check_admin_referer( 'artp_keep_site_public' );

		ARTP_Page_Creator::deactivate_temporary_page();

		wp_safe_redirect( wp_get_referer() ? wp_get_referer() : admin_url() );
		exit;
	}

	/**
	 * Show temporary page mode active notice.
	 */
	public static function show_temporary_page_notice() {
		// Only show on admin pages.
		if ( ! is_admin() ) {
			return;
		}

		// Don't show on the plugin's own settings page.
		$current_screen = get_current_screen();
		if ( $current_screen && 'settings_page_almost-ready-settings' === $current_screen->id ) {
			return;
		}

		$temporary_page = ARTP_Page_Creator::get_temporary_page();

		if ( ! $temporary_page || ! ARTP_Page_Creator::is_active() ) {
			return;
		}

		$edit_url = get_edit_post_link( $temporary_page->ID );

		?>
		<div class="notice notice-warning is-dismissible artp-temporary-page-notice">
			<p>
				<strong><?php esc_html_e( '✨ Almost Ready Mode is Active.', 'almost-ready-temporary-page' ); ?></strong>
				<?php esc_html_e( 'Visitors see the temporary page. Only logged-in users can access the site.', 'almost-ready-temporary-page' ); ?>
			</p>
			<p>
				<button type="button" class="button button-primary artp-dropdown-toggle">
					<?php esc_html_e( 'Page Options', 'almost-ready-temporary-page' ); ?>
					<span class="dashicons dashicons-arrow-down-alt2" style="margin-left: 5px; margin-top: 3px;"></span>
				</button>
				<div class="artp-dropdown-menu" style="display: none;">
					<a href="<?php echo esc_url( $edit_url ); ?>" class="artp-dropdown-item">
						<span class="dashicons dashicons-edit"></span>
						<?php esc_html_e( 'Edit Temporary Page', 'almost-ready-temporary-page' ); ?>
					</a>
					<a href="#" class="artp-dropdown-item artp-deactivate-link">
						<span class="dashicons dashicons-hidden"></span>
						<?php esc_html_e( 'Deactivate Temporary Page', 'almost-ready-temporary-page' ); ?>
					</a>
					<a href="<?php echo esc_url( ARTP_Settings_Page::get_settings_url() ); ?>" class="artp-dropdown-item">
						<span class="dashicons dashicons-admin-generic"></span>
						<?php esc_html_e( 'Settings', 'almost-ready-temporary-page' ); ?>
					</a>
				</div>
			</p>
		</div>
		<?php
	}

	/**
	 * Explain, once, what network activation turned on.
	 *
	 * Network activation turns the temporary page on for the main site only;
	 * the other sites keep their own setting.
	 */
	public static function show_network_activation_notice() {
		if ( ! get_site_option( 'artp_network_activated' ) || ! current_user_can( 'manage_network_plugins' ) ) {
			return;
		}

		delete_site_option( 'artp_network_activated' );

		$main_site_id = get_main_site_id();
		?>
		<div class="notice notice-warning is-dismissible">
			<p>
				<strong><?php esc_html_e( '✨ Almost Ready is on for the main site.', 'almost-ready-temporary-page' ); ?></strong>
				<?php
				echo wp_kses(
					sprintf(
						/* translators: 1: main site name, 2: URL of the main site's Almost Ready settings */
						__( 'Visitors to %1$s now see the temporary page. Other sites are not affected: each site turns it on or off under Settings &gt; Almost Ready. <a href="%2$s">Open the main site\'s settings</a>', 'almost-ready-temporary-page' ),
						esc_html( get_blog_option( $main_site_id, 'blogname' ) ),
						esc_url( get_admin_url( $main_site_id, 'options-general.php?page=almost-ready-settings' ) )
					),
					array( 'a' => array( 'href' => array() ) )
				);
				?>
			</p>
		</div>
		<?php
	}

	/**
	 * Enqueue admin scripts and styles.
	 */
	public static function enqueue_admin_scripts() {
		// Only enqueue on admin pages where the notice is shown.
		if ( ! is_admin() ) {
			return;
		}

		$temporary_page = ARTP_Page_Creator::get_temporary_page();
		if ( ! $temporary_page || ! ARTP_Page_Creator::is_active() ) {
			return;
		}

		// Register and enqueue the inline style.
		wp_register_style( 'artp-admin-style', false, array(), ARTP_VERSION );
		wp_enqueue_style( 'artp-admin-style' );
		wp_add_inline_style(
			'artp-admin-style',
			'.artp-dropdown-menu {
				position: absolute;
				background: #fff;
				border: 1px solid #c3c4c7;
				border-radius: 4px;
				box-shadow: 0 2px 8px rgba(0, 0, 0, 0.15);
				margin-top: 8px;
				z-index: 1000;
				min-width: 250px;
			}
			.artp-dropdown-item {
				display: block;
				padding: 10px 15px;
				color: #2271b1;
				text-decoration: none;
				border-bottom: 1px solid #f0f0f1;
			}
			.artp-dropdown-item:last-child {
				border-bottom: none;
			}
			.artp-dropdown-item:hover {
				background: #f6f7f7;
				color: #135e96;
			}
			.artp-dropdown-item .dashicons {
				margin-right: 8px;
				color: #50575e;
			}
			.artp-dropdown-toggle {
				position: relative;
			}'
		);

		// Prepare localized script data.
		$script_data = array(
			'nonce'          => wp_create_nonce( 'artp_deactivate_temporary_page' ),
			'confirmMessage' => __( 'Are you sure you want to deactivate the temporary page? Visitors will be able to access your site.', 'almost-ready-temporary-page' ),
			'errorMessage'   => __( 'Error deactivating temporary page. Please try again.', 'almost-ready-temporary-page' ),
		);

		// Register and enqueue the inline script.
		wp_register_script( 'artp-admin-script', false, array( 'jquery' ), ARTP_VERSION, true );
		wp_enqueue_script( 'artp-admin-script' );
		wp_add_inline_script(
			'artp-admin-script',
			'jQuery(document).ready(function($) {
				var artpData = ' . wp_json_encode( $script_data ) . ';

				// Toggle dropdown
				$(".artp-dropdown-toggle").on("click", function(e) {
					e.preventDefault();
					e.stopPropagation();
					$(".artp-dropdown-menu").slideToggle(200);
				});

				// Close dropdown when clicking outside
				$(document).on("click", function(e) {
					if (!$(e.target).closest(".artp-dropdown-toggle, .artp-dropdown-menu").length) {
						$(".artp-dropdown-menu").slideUp(200);
					}
				});

				// Handle deactivate link
				$(".artp-deactivate-link").on("click", function(e) {
					e.preventDefault();

					if (!confirm(artpData.confirmMessage)) {
						return;
					}

					$.ajax({
						url: ajaxurl,
						type: "POST",
						data: {
							action: "artp_deactivate_temporary_page",
							nonce: artpData.nonce
						},
						success: function(response) {
							if (response.success) {
								location.reload();
							} else {
								alert(artpData.errorMessage);
							}
						},
						error: function() {
							alert(artpData.errorMessage);
						}
					});
				});
			});'
		);
	}

	/**
	 * AJAX handler to deactivate temporary page mode.
	 */
	public static function ajax_deactivate_temporary_page() {
		// Check nonce.
		check_ajax_referer( 'artp_deactivate_temporary_page', 'nonce' );

		// Check user capabilities.
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'You do not have permission to perform this action.', 'almost-ready-temporary-page' ) ) );
		}

		// Deactivate temporary page mode.
		ARTP_Page_Creator::deactivate_temporary_page();

		wp_send_json_success( array( 'message' => __( 'Temporary page deactivated.', 'almost-ready-temporary-page' ) ) );
	}
}
