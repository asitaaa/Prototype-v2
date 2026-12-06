<?php
/**
 * Stored settings accessors.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AGMGR_Settings {

	/**
	 * All settings, with defaults applied.
	 *
	 * @return array
	 */
	public static function all() {
		$settings = get_option( AGMGR_OPTION, array() );

		return wp_parse_args(
			is_array( $settings ) ? $settings : array(),
			array(
				'admin_user_id' => 0,
				'page_id'       => 0,
			)
		);
	}

	/**
	 * The designated admin user id, falling back to this site's default so the
	 * settings screen shows something sensible before anything is saved.
	 *
	 * @return int
	 */
	public static function admin_user_id() {
		$settings = self::all();
		$user_id  = (int) $settings['admin_user_id'];

		if ( $user_id && get_userdata( $user_id ) ) {
			return $user_id;
		}

		return self::default_admin_user_id();
	}

	/**
	 * Who the admin user should default to on this site: the current login when
	 * there is one (a browser activation), otherwise the site's own first
	 * administrator (a WP-CLI or programmatic activation has no current user).
	 *
	 * @return int
	 */
	public static function default_admin_user_id() {
		$current = get_current_user_id();

		if ( $current && user_can( $current, 'manage_options' ) ) {
			return $current;
		}

		$admins = get_users(
			array(
				'role'    => 'administrator',
				'fields'  => 'ID',
				'orderby' => 'ID',
				'order'   => 'ASC',
				'number'  => 1,
			)
		);

		if ( $admins ) {
			return (int) $admins[0];
		}

		return $current;
	}

	/**
	 * Whether an admin user has actually been saved.
	 *
	 * @return bool
	 */
	public static function is_configured() {
		$settings = self::all();

		return (bool) ( (int) $settings['admin_user_id'] && get_userdata( (int) $settings['admin_user_id'] ) );
	}

	/**
	 * Id of the generated management page, or 0.
	 *
	 * @return int
	 */
	public static function page_id() {
		$settings = self::all();
		$page_id  = (int) $settings['page_id'];
		$page     = $page_id ? get_post( $page_id ) : null;

		if ( ! $page || 'page' !== $page->post_type || 'trash' === $page->post_status ) {
			return 0;
		}

		return $page_id;
	}

	/**
	 * Persist one or more settings.
	 *
	 * @param array $values Settings to merge in.
	 */
	public static function update( array $values ) {
		update_option( AGMGR_OPTION, array_merge( self::all(), $values ) );
	}
}
