<?php
/**
 * wp-admin: one settings screen, filed under the site's existing Agents menu.
 *
 * The agent list and editor in wp-admin are the post type's own screens, so this
 * plugin deliberately adds no second Agents menu.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AGMGR_Admin {

	const SETTINGS_SLUG = 'agent-manager-settings';

	/**
	 * Hook suffix of the settings screen, for enqueueing on it only.
	 *
	 * @var string
	 */
	private static $hook = '';

	/**
	 * Hook the menu up.
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( AGMGR_FILE ), array( __CLASS__, 'action_links' ) );
	}

	/**
	 * Register the settings screen under the agent post type, falling back to
	 * Settings when the site has no agent post type.
	 */
	public static function menu() {
		$title = __( 'Agent Manager', 'agent-manager' );

		if ( AGMGR_Agents::post_type_exists() ) {
			self::$hook = add_submenu_page(
				'edit.php?post_type=' . AGMGR_Agents::post_type(),
				$title,
				$title,
				'read',
				self::SETTINGS_SLUG,
				array( __CLASS__, 'render_settings' )
			);

			return;
		}

		self::$hook = add_options_page( $title, $title, 'manage_options', self::SETTINGS_SLUG, array( __CLASS__, 'render_settings' ) );
	}

	/**
	 * Styles for the settings screen, in the head where they belong.
	 *
	 * @param string $hook Current admin page.
	 */
	public static function enqueue( $hook ) {
		if ( self::$hook && $hook === self::$hook ) {
			AGMGR_UI::enqueue_styles();
		}
	}

	/**
	 * Where the settings screen lives.
	 *
	 * @return string
	 */
	public static function settings_url() {
		if ( AGMGR_Agents::post_type_exists() ) {
			return admin_url( 'edit.php?post_type=' . AGMGR_Agents::post_type() . '&page=' . self::SETTINGS_SLUG );
		}

		return admin_url( 'options-general.php?page=' . self::SETTINGS_SLUG );
	}

	/**
	 * Add a Settings link on the plugins list.
	 *
	 * @param array $links Existing links.
	 * @return array
	 */
	public static function action_links( $links ) {
		$links[] = sprintf(
			'<a href="%s">%s</a>',
			esc_url( self::settings_url() ),
			esc_html__( 'Settings', 'agent-manager' )
		);

		return $links;
	}

	/**
	 * Settings screen.
	 */
	public static function render_settings() {
		AGMGR_UI::settings_screen();
	}
}
