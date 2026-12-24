<?php
/**
 * Settings Page Class
 *
 * Registers and renders the plugin settings page.
 *
 * @package AlmostReadyTemporaryPage
 */

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
	die;
}

/**
 * Class ARTP_Settings_Page
 */
class ARTP_Settings_Page {

	/**
	 * Initialize the settings page.
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'add_settings_page' ) );
		add_action( 'admin_post_artp_save_settings', array( __CLASS__, 'save_settings' ) );
		add_filter( 'display_post_states', array( __CLASS__, 'add_post_state' ), 10, 2 );
	}

	/**
	 * Label the temporary page in the Pages list, like core's "Front Page".
	 *
	 * @param string[] $post_states Post state labels.
	 * @param WP_Post  $post        The post being listed.
	 * @return string[] Modified post state labels.
	 */
	public static function add_post_state( $post_states, $post ) {
		if ( 'page' === $post->post_type && ARTP_Page_Creator::get_temporary_page_id() === $post->ID ) {
			$post_states['artp_temporary_page'] = __( 'Temporary Page', 'almost-ready-temporary-page' );
		}

		return $post_states;
	}

	/**
	 * Register the settings page under Settings.
	 */
	public static function add_settings_page() {
		add_options_page(
			__( 'Almost Ready Settings', 'almost-ready-temporary-page' ),
			__( 'Almost Ready', 'almost-ready-temporary-page' ),
			'manage_options',
			'almost-ready-settings',
			array( __CLASS__, 'render_settings_page' )
		);
	}

	/**
	 * Get the URL to the settings page.
	 *
	 * @return string Settings page URL.
	 */
	public static function get_settings_url(): string {
		return admin_url( 'options-general.php?page=almost-ready-settings' );
	}

	/**
	 * Render the settings page.
	 */
	public static function render_settings_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$temporary_page   = ARTP_Page_Creator::get_temporary_page();
		$is_active        = ARTP_Page_Creator::is_active();
		$current_page_id  = ARTP_Page_Creator::get_temporary_page_id();

		/**
		 * Filters how many pages the page selector lists.
		 *
		 * Sites with more pages get a field to enter a page ID instead.
		 *
		 * @since 1.3.0
		 *
		 * @param int $limit Number of pages. Default 500.
		 */
		$limit = max( 1, (int) apply_filters( 'artp_settings_page_limit', 500 ) );

		// Published and draft pages for the selector, without loading their meta or terms.
		$query = new WP_Query(
			array(
				'post_type'              => 'page',
				'post_status'            => array( 'publish', 'draft' ),
				'posts_per_page'         => $limit,
				'orderby'                => 'title',
				'order'                  => 'ASC',
				'update_post_meta_cache' => false,
				'update_post_term_cache' => false,
			)
		);
		$pages     = $query->posts;
		$truncated = $query->found_posts > count( $pages );

		// Always list the current page, even past the limit.
		if ( $temporary_page && ! in_array( $temporary_page->ID, wp_list_pluck( $pages, 'ID' ), true ) ) {
			array_unshift( $pages, $temporary_page );
		}

		$saved     = isset( $_GET['saved'] ) ? (int) $_GET['saved'] : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$activated = isset( $_GET['activated'] ) ? (int) $_GET['activated'] : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$invalid   = isset( $_GET['invalid_page'] ) ? (int) $_GET['invalid_page'] : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Almost Ready Settings', 'almost-ready-temporary-page' ); ?></h1>

			<?php if ( $saved ) : ?>
				<div class="notice notice-success is-dismissible">
					<p>
						<?php if ( $activated && $temporary_page ) : ?>
							<?php
							echo wp_kses(
								sprintf(
									/* translators: %s: URL to edit the temporary page */
									__( 'Settings saved. <a href="%s">Edit temporary page</a>', 'almost-ready-temporary-page' ),
									esc_url( get_edit_post_link( $temporary_page->ID ) )
								),
								array( 'a' => array( 'href' => array() ) )
							);
							?>
						<?php else : ?>
							<?php esc_html_e( 'Settings saved.', 'almost-ready-temporary-page' ); ?>
						<?php endif; ?>
					</p>
				</div>
			<?php endif; ?>

			<?php if ( $invalid ) : ?>
				<div class="notice notice-error is-dismissible">
					<p><?php esc_html_e( 'That page ID is not a published or draft page, so the page was not changed.', 'almost-ready-temporary-page' ); ?></p>
				</div>
			<?php endif; ?>

			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<?php wp_nonce_field( 'artp_save_settings', 'artp_settings_nonce' ); ?>
				<input type="hidden" name="action" value="artp_save_settings">

				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><?php esc_html_e( 'Temporary Page', 'almost-ready-temporary-page' ); ?></th>
						<td>
							<label>
								<input type="checkbox" name="artp_active" value="1" <?php checked( $is_active ); ?>>
								<?php esc_html_e( 'Activate — show the temporary page to all visitors', 'almost-ready-temporary-page' ); ?>
							</label>
						</td>
					</tr>
					<tr>
						<th scope="row">
							<label for="artp_page_id"><?php esc_html_e( 'Page', 'almost-ready-temporary-page' ); ?></label>
						</th>
						<td>
							<select name="artp_page_id" id="artp_page_id">
								<option value=""><?php esc_html_e( '— Select a page —', 'almost-ready-temporary-page' ); ?></option>
								<?php foreach ( $pages as $page ) : ?>
									<option value="<?php echo esc_attr( $page->ID ); ?>" <?php selected( $current_page_id, $page->ID ); ?>>
										<?php echo esc_html( $page->post_title ); ?>
										<?php if ( 'draft' === $page->post_status ) : ?>
											&mdash; <?php esc_html_e( 'Draft', 'almost-ready-temporary-page' ); ?>
										<?php endif; ?>
									</option>
								<?php endforeach; ?>
							</select>
							<?php if ( $truncated ) : ?>
								<p>
									<label for="artp_page_id_other">
										<?php
										/* translators: %d: number of pages listed */
										echo esc_html( sprintf( __( 'Only the first %d pages are listed. To use another page, enter its ID:', 'almost-ready-temporary-page' ), count( $query->posts ) ) );
										?>
									</label>
									<input type="number" min="1" class="small-text" name="artp_page_id_other" id="artp_page_id_other">
								</p>
							<?php endif; ?>
							<p class="description">
								<?php esc_html_e( 'Choose which page visitors will see. A draft page is published when activated. The default Almost Ready page goes back to draft when it is not in use; a page you choose keeps its status, unless it was a draft the plugin published.', 'almost-ready-temporary-page' ); ?>
							</p>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Uninstall', 'almost-ready-temporary-page' ); ?></th>
						<td>
							<label>
								<input type="checkbox" name="artp_delete_on_uninstall" value="1" <?php checked( get_option( 'artp_delete_on_uninstall' ) ); ?>>
								<?php esc_html_e( 'Delete plugin data when uninstalling', 'almost-ready-temporary-page' ); ?>
							</label>
							<p class="description">
								<?php esc_html_e( 'The temporary page itself will not be deleted.', 'almost-ready-temporary-page' ); ?>
							</p>
						</td>
					</tr>
				</table>

				<?php submit_button( __( 'Save Settings', 'almost-ready-temporary-page' ) ); ?>
			</form>
		</div>
		<?php
	}

	/**
	 * Handle the settings form submission.
	 */
	public static function save_settings() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to perform this action.', 'almost-ready-temporary-page' ) );
		}

		check_admin_referer( 'artp_save_settings', 'artp_settings_nonce' );

		$activate             = isset( $_POST['artp_active'] ) && '1' === $_POST['artp_active'];
		$page_id              = isset( $_POST['artp_page_id'] ) ? (int) $_POST['artp_page_id'] : 0;
		if ( ! empty( $_POST['artp_page_id_other'] ) ) {
			$page_id = (int) $_POST['artp_page_id_other'];
		}
		$invalid_page = $page_id && ! ARTP_Page_Creator::is_usable_page( $page_id );
		if ( $invalid_page ) {
			$page_id = 0;
		}
		$delete_on_uninstall  = isset( $_POST['artp_delete_on_uninstall'] ) && '1' === $_POST['artp_delete_on_uninstall'];
		$old_page_id          = ARTP_Page_Creator::get_temporary_page_id();
		$page_changed         = $page_id && $page_id !== $old_page_id;

		update_option( 'artp_delete_on_uninstall', $delete_on_uninstall ? '1' : '' );

		ARTP_Page_Creator::track(
			function () use ( $page_changed, $page_id, $activate ) {
				if ( $page_changed ) {
					// A page the user chose keeps its status, since it may hold real content.
					ARTP_Page_Creator::use_page( $page_id );
				}

				if ( $activate ) {
					ARTP_Page_Creator::activate_temporary_page();
				} else {
					// Only pages the plugin made public go back to draft; others keep their status.
					ARTP_Page_Creator::deactivate_temporary_page();
				}
			}
		);

		$redirect_args = array( 'saved' => '1' );
		if ( $invalid_page ) {
			$redirect_args['invalid_page'] = '1';
		}
		if ( $activate ) {
			$redirect_args['activated'] = '1';
		}

		wp_safe_redirect( add_query_arg( $redirect_args, self::get_settings_url() ) );
		exit;
	}
}
