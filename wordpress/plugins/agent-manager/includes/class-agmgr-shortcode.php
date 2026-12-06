<?php
/**
 * The [agent_manager] shortcode used by the generated page.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AGMGR_Shortcode {

	/**
	 * Register the shortcode.
	 */
	public static function init() {
		add_shortcode( AGMGR_SHORTCODE, array( __CLASS__, 'render' ) );
	}

	/**
	 * Render the agent manager for admins only.
	 *
	 * @return string
	 */
	public static function render() {
		if ( ! AGMGR_Access::is_admin_user() ) {
			return '<p>' . esc_html__( 'You do not have permission to manage agents.', 'agent-manager' ) . '</p>';
		}

		AGMGR_UI::enqueue_styles();

		$base_url = get_permalink();
		$base_url = $base_url ? $base_url : home_url( add_query_arg( array() ) );

		ob_start();
		AGMGR_UI::manager_screen( remove_query_arg( 'agmgr_agent', $base_url ) );

		return ob_get_clean();
	}
}
