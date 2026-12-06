<?php
/**
 * Access control for every Agent Manager screen.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AGMGR_Access {

	/**
	 * Who may see and change agents: any site administrator, plus the user
	 * designated in the plugin settings.
	 *
	 * @param int $user_id Optional user to test. Defaults to the current user.
	 * @return bool
	 */
	public static function is_admin_user( $user_id = 0 ) {
		$user_id = $user_id ? (int) $user_id : get_current_user_id();

		if ( ! $user_id ) {
			return false;
		}

		if ( user_can( $user_id, 'manage_options' ) ) {
			return true;
		}

		$settings = AGMGR_Settings::all();

		return (int) $settings['admin_user_id'] === $user_id;
	}

	/**
	 * Stop the request unless the current user is allowed.
	 */
	public static function require_admin_user() {
		if ( ! self::is_admin_user() ) {
			wp_die(
				esc_html__( 'You do not have permission to manage agents.', 'agent-manager' ),
				esc_html__( 'Forbidden', 'agent-manager' ),
				array( 'response' => 403 )
			);
		}
	}
}
