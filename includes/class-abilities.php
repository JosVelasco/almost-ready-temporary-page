<?php
/**
 * Abilities: let AI assistants and other tools manage the temporary page.
 *
 * Registers the plugin's actions with the WordPress Abilities API (WordPress 6.9+),
 * so they are available through the REST API and, with the MCP Adapter plugin,
 * to AI agents. On older WordPress versions this class does nothing.
 *
 * @package AlmostReadyTemporaryPage
 */

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
	die;
}

/**
 * Class ARTP_Abilities
 */
class ARTP_Abilities {

	/**
	 * Ability category slug.
	 *
	 * @var string
	 */
	const CATEGORY = 'almost-ready';

	/**
	 * Hook into the Abilities API when it is available.
	 */
	public static function init() {
		if ( ! function_exists( 'wp_register_ability' ) || ! function_exists( 'wp_register_ability_category' ) ) {
			return;
		}

		add_action( 'wp_abilities_api_categories_init', array( __CLASS__, 'register_category' ) );
		add_action( 'wp_abilities_api_init', array( __CLASS__, 'register_abilities' ) );
	}

	/**
	 * Register the plugin's ability category.
	 */
	public static function register_category() {
		wp_register_ability_category(
			self::CATEGORY,
			array(
				'label'       => __( 'Almost Ready Temporary Page', 'almost-ready-temporary-page' ),
				'description' => __( 'Show visitors a temporary page while you work on the site, and launch it when you are ready.', 'almost-ready-temporary-page' ),
			)
		);
	}

	/**
	 * Register the abilities.
	 */
	public static function register_abilities() {
		$status_schema = self::status_schema();

		wp_register_ability(
			'almost-ready/get-status',
			array(
				'label'               => __( 'Get temporary page status', 'almost-ready-temporary-page' ),
				'description'         => __( 'Tells whether visitors currently see the temporary page instead of the site, and which page that is. Logged-in users always see the normal site.', 'almost-ready-temporary-page' ),
				'category'            => self::CATEGORY,
				'output_schema'       => $status_schema,
				'execute_callback'    => array( __CLASS__, 'get_status' ),
				'permission_callback' => array( __CLASS__, 'can_manage' ),
				'meta'                => self::meta( true, false, true ),
			)
		);

		wp_register_ability(
			'almost-ready/list-pages',
			array(
				'label'               => __( 'List pages for the temporary page', 'almost-ready-temporary-page' ),
				'description'         => __( 'Lists the published and draft pages that can be shown to visitors as the temporary page, marking the current one. Use it to find the ID for almost-ready/set-page.', 'almost-ready-temporary-page' ),
				'category'            => self::CATEGORY,
				'input_schema'        => array(
					'type'                 => 'object',
					'default'              => array(),
					'properties'           => array(
						'search' => array(
							'type'        => 'string',
							'description' => __( 'Only pages whose title or content contains this text.', 'almost-ready-temporary-page' ),
						),
					),
					'additionalProperties' => false,
				),
				'output_schema'       => array(
					'type'  => 'array',
					'items' => array(
						'type'       => 'object',
						'properties' => array(
							'id'         => array( 'type' => 'integer' ),
							'title'      => array( 'type' => 'string' ),
							'status'     => array( 'type' => 'string' ),
							'is_current' => array( 'type' => 'boolean' ),
						),
					),
				),
				'execute_callback'    => array( __CLASS__, 'list_pages' ),
				'permission_callback' => array( __CLASS__, 'can_manage' ),
				'meta'                => self::meta( true, false, true ),
			)
		);

		wp_register_ability(
			'almost-ready/activate',
			array(
				'label'               => __( 'Turn on the temporary page', 'almost-ready-temporary-page' ),
				'description'         => __( 'Shows the temporary page to all visitors instead of the site. Logged-in users keep seeing the normal site. Use dry_run to see what would change without changing anything.', 'almost-ready-temporary-page' ),
				'category'            => self::CATEGORY,
				'input_schema'        => self::dry_run_schema(),
				'output_schema'       => self::change_schema( $status_schema ),
				'execute_callback'    => array( __CLASS__, 'activate' ),
				'permission_callback' => array( __CLASS__, 'can_manage' ),
				'meta'                => self::meta( false, false, true ),
			)
		);

		wp_register_ability(
			'almost-ready/deactivate',
			array(
				'label'               => __( 'Turn off the temporary page (launch the site)', 'almost-ready-temporary-page' ),
				'description'         => __( 'Makes the site public: visitors see the normal site again. The temporary page created by the plugin goes back to draft; a page the user chose keeps its status. Use dry_run to see what would change without changing anything.', 'almost-ready-temporary-page' ),
				'category'            => self::CATEGORY,
				'input_schema'        => self::dry_run_schema(),
				'output_schema'       => self::change_schema( $status_schema ),
				'execute_callback'    => array( __CLASS__, 'deactivate' ),
				'permission_callback' => array( __CLASS__, 'can_manage' ),
				'meta'                => self::meta( false, false, true ),
			)
		);

		wp_register_ability(
			'almost-ready/set-page',
			array(
				'label'               => __( 'Choose the temporary page', 'almost-ready-temporary-page' ),
				'description'         => __( 'Chooses which page visitors see while the temporary page is on. Any published or draft page works; find IDs with almost-ready/list-pages. If the temporary page is on, a draft page is published. Does not turn the temporary page on or off.', 'almost-ready-temporary-page' ),
				'category'            => self::CATEGORY,
				'input_schema'        => array(
					'type'                 => 'object',
					'properties'           => array(
						'page_id' => array(
							'type'        => 'integer',
							'description' => __( 'ID of the page to show visitors.', 'almost-ready-temporary-page' ),
							'minimum'     => 1,
						),
					),
					'required'             => array( 'page_id' ),
					'additionalProperties' => false,
				),
				'output_schema'       => $status_schema,
				'execute_callback'    => array( __CLASS__, 'set_page' ),
				'permission_callback' => array( __CLASS__, 'can_manage' ),
				'meta'                => self::meta( false, false, true ),
			)
		);
	}

	/**
	 * Whether the current user may manage the temporary page.
	 *
	 * @return bool
	 */
	public static function can_manage() {
		return current_user_can( 'manage_options' );
	}

	/**
	 * Current state of the temporary page.
	 *
	 * @return array
	 */
	public static function get_status() {
		$page = ARTP_Page_Creator::get_temporary_page();

		return array(
			'active'       => ARTP_Page_Creator::is_active(),
			'page'         => $page ? self::page_data( $page ) : null,
			'settings_url' => ARTP_Settings_Page::get_settings_url(),
		);
	}

	/**
	 * Pages that can be used as the temporary page.
	 *
	 * @param array|null $input Ability input.
	 * @return array
	 */
	public static function list_pages( $input = null ) {
		$args = array(
			'post_type'      => 'page',
			'post_status'    => array( 'publish', 'draft' ),
			'posts_per_page' => 100,
			'orderby'        => 'title',
			'order'          => 'ASC',
		);
		if ( ! empty( $input['search'] ) ) {
			$args['s'] = $input['search'];
		}

		$current_id = ARTP_Page_Creator::get_temporary_page_id();
		$pages      = array();
		foreach ( get_posts( $args ) as $page ) {
			$pages[] = array(
				'id'         => $page->ID,
				'title'      => get_the_title( $page ),
				'status'     => $page->post_status,
				'is_current' => $page->ID === $current_id,
			);
		}

		return $pages;
	}

	/**
	 * Turn the temporary page on.
	 *
	 * @param array|null $input Ability input.
	 * @return array|WP_Error
	 */
	public static function activate( $input = null ) {
		$page = ARTP_Page_Creator::get_temporary_page();
		if ( ! $page ) {
			return new WP_Error( 'artp_no_page', __( 'There is no temporary page. Choose one with almost-ready/set-page first.', 'almost-ready-temporary-page' ) );
		}

		$was_active = ARTP_Page_Creator::is_active();
		if ( ! $was_active && empty( $input['dry_run'] ) ) {
			ARTP_Page_Creator::activate_temporary_page();
		}

		return self::change_result( $was_active, true, $input );
	}

	/**
	 * Turn the temporary page off, which makes the site public.
	 *
	 * @param array|null $input Ability input.
	 * @return array
	 */
	public static function deactivate( $input = null ) {
		$was_active = ARTP_Page_Creator::is_active();
		if ( $was_active && empty( $input['dry_run'] ) ) {
			ARTP_Page_Creator::deactivate_temporary_page();
		}

		return self::change_result( $was_active, false, $input );
	}

	/**
	 * Choose which page visitors see.
	 *
	 * @param array $input Ability input.
	 * @return array|WP_Error
	 */
	public static function set_page( $input ) {
		$page_id = isset( $input['page_id'] ) ? (int) $input['page_id'] : 0;

		if ( ! ARTP_Page_Creator::is_usable_page( $page_id ) ) {
			return new WP_Error( 'artp_invalid_page', __( 'That is not a published or draft page.', 'almost-ready-temporary-page' ) );
		}

		ARTP_Page_Creator::track(
			function () use ( $page_id ) {
				ARTP_Page_Creator::use_page( $page_id );
				if ( ARTP_Page_Creator::is_switched_on() ) {
					// Publish the new page so visitors see it right away.
					ARTP_Page_Creator::activate_temporary_page();
				}
			}
		);

		return self::get_status();
	}

	/**
	 * Result of activate or deactivate.
	 *
	 * @param bool       $was_active Whether the temporary page was on before.
	 * @param bool       $want       Whether the call turns it on.
	 * @param array|null $input      Ability input.
	 * @return array
	 */
	private static function change_result( bool $was_active, bool $want, ?array $input ): array {
		$dry_run = ! empty( $input['dry_run'] );
		$changed = $was_active !== $want;

		return array(
			'dry_run' => $dry_run,
			'changed' => $changed,
			'message' => self::change_message( $want, $changed, $dry_run ),
			'status'  => self::get_status(),
		);
	}

	/**
	 * Plain-language summary of an activate or deactivate call.
	 *
	 * @param bool $want    Whether the call turns the temporary page on.
	 * @param bool $changed Whether the state changes.
	 * @param bool $dry_run Whether nothing was actually changed.
	 * @return string
	 */
	private static function change_message( bool $want, bool $changed, bool $dry_run ): string {
		if ( ! $changed ) {
			return $want
				? __( 'The temporary page was already on. Nothing changed.', 'almost-ready-temporary-page' )
				: __( 'The temporary page was already off. Nothing changed.', 'almost-ready-temporary-page' );
		}
		if ( $dry_run ) {
			return $want
				? __( 'Dry run: visitors would see the temporary page instead of the site. Nothing changed.', 'almost-ready-temporary-page' )
				: __( 'Dry run: the site would become public and visitors would see it. Nothing changed.', 'almost-ready-temporary-page' );
		}
		return $want
			? __( 'The temporary page is on. Visitors see it instead of the site.', 'almost-ready-temporary-page' )
			: __( 'The temporary page is off. The site is public.', 'almost-ready-temporary-page' );
	}

	/**
	 * Page details shared by the abilities.
	 *
	 * @param WP_Post $page Page.
	 * @return array
	 */
	private static function page_data( WP_Post $page ): array {
		return array(
			'id'                => $page->ID,
			'title'             => get_the_title( $page ),
			'status'            => $page->post_status,
			'created_by_plugin' => ARTP_Page_Creator::is_plugin_page( $page->ID ),
			'edit_url'          => get_edit_post_link( $page->ID, 'raw' ),
			'view_url'          => get_permalink( $page ),
		);
	}

	/**
	 * Ability meta: annotations and where the ability is exposed.
	 *
	 * @param bool $readonly    Whether the ability changes nothing.
	 * @param bool $destructive Whether the ability can delete or overwrite data. None of these do:
	 *                          turning the mode on or off is undone by calling the opposite ability.
	 * @param bool $idempotent  Whether repeating the call changes nothing more.
	 * @return array
	 */
	private static function meta( bool $readonly, bool $destructive, bool $idempotent ): array {
		return array(
			'annotations'  => array(
				'readonly'    => $readonly,
				'destructive' => $destructive,
				'idempotent'  => $idempotent,
			),
			'public'       => true,
			'show_in_rest' => true,
			'mcp'          => array( 'public' => true ),
		);
	}

	/**
	 * Input schema with an optional dry_run flag.
	 *
	 * @return array
	 */
	private static function dry_run_schema(): array {
		return array(
			'type'                 => 'object',
			'default'              => array(),
			'properties'           => array(
				'dry_run' => array(
					'type'        => 'boolean',
					'description' => __( 'Report what would change without changing anything.', 'almost-ready-temporary-page' ),
					'default'     => false,
				),
			),
			'additionalProperties' => false,
		);
	}

	/**
	 * Output schema of get-status and set-page.
	 *
	 * @return array
	 */
	private static function status_schema(): array {
		return array(
			'type'       => 'object',
			'properties' => array(
				'active'       => array(
					'type'        => 'boolean',
					'description' => __( 'Whether visitors see the temporary page instead of the site.', 'almost-ready-temporary-page' ),
				),
				'page'         => array(
					'type'       => array( 'object', 'null' ),
					'properties' => array(
						'id'                => array( 'type' => 'integer' ),
						'title'             => array( 'type' => 'string' ),
						'status'            => array( 'type' => 'string' ),
						'created_by_plugin' => array( 'type' => 'boolean' ),
						'edit_url'          => array( 'type' => array( 'string', 'null' ) ),
						'view_url'          => array( 'type' => array( 'string', 'boolean' ) ),
					),
				),
				'settings_url' => array( 'type' => 'string' ),
			),
		);
	}

	/**
	 * Output schema of activate and deactivate.
	 *
	 * @param array $status_schema Status schema.
	 * @return array
	 */
	private static function change_schema( array $status_schema ): array {
		return array(
			'type'       => 'object',
			'properties' => array(
				'dry_run' => array( 'type' => 'boolean' ),
				'changed' => array( 'type' => 'boolean' ),
				'message' => array( 'type' => 'string' ),
				'status'  => $status_schema,
			),
		);
	}
}
