<?php
/**
 * First-run defaults and the one-time move off this plugin's old tables.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AGMGR_Install {

	const DB_VERSION = '3';

	/**
	 * Seed settings and migrate anything left in the old tables.
	 */
	public static function activate() {
		self::seed_settings();
		self::migrate_legacy_agents();
		update_option( 'agmgr_db_version', self::DB_VERSION );
	}

	/**
	 * Same work after an update. Runs on init, once the agent post type exists.
	 * The migration guards itself, so it is attempted until it can actually run
	 * - a version bump alone must not consume the one chance to migrate.
	 */
	public static function maybe_upgrade() {
		if ( get_option( 'agmgr_db_version' ) !== self::DB_VERSION ) {
			self::seed_settings();
			update_option( 'agmgr_db_version', self::DB_VERSION );
		}

		self::migrate_legacy_agents();
	}

	/**
	 * Fill in any unset setting. The admin user comes from the site being
	 * installed on - the activating login, or that site's first administrator
	 * when there is no current user (WP-CLI, a programmatic activation).
	 */
	public static function seed_settings() {
		$settings = get_option( AGMGR_OPTION, array() );
		$settings = is_array( $settings ) ? $settings : array();

		if ( empty( $settings['admin_user_id'] ) || ! get_userdata( (int) $settings['admin_user_id'] ) ) {
			$settings['admin_user_id'] = AGMGR_Settings::default_admin_user_id();
		}

		if ( ! isset( $settings['page_id'] ) ) {
			$settings['page_id'] = 0;
		}

		update_option( AGMGR_OPTION, $settings );
	}

	/**
	 * Version 1 of this plugin kept agents in its own tables, separate from the
	 * site's agent post type. Move any rows left there into real agent records
	 * (as drafts, so nothing appears on the site unreviewed) and leave the old
	 * tables untouched for safety.
	 *
	 * @return array Report of what moved.
	 */
	public static function migrate_legacy_agents() {
		global $wpdb;

		$report = array( 'migrated' => array(), 'skipped' => array() );

		if ( get_option( 'agmgr_legacy_migrated' ) || ! AGMGR_Agents::post_type_exists() ) {
			return $report;
		}

		$table = $wpdb->prefix . 'agmgr_agents';

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) ) !== $table ) {
			update_option( 'agmgr_legacy_migrated', time() );
			return $report;
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$rows = $wpdb->get_results( "SELECT * FROM {$table} ORDER BY id ASC" );

		foreach ( (array) $rows as $row ) {
			$existing = get_posts(
				array(
					'post_type'   => AGMGR_Agents::post_type(),
					'post_status' => 'any',
					'numberposts' => 1,
					'meta_key'    => '_agmgr_legacy_id', // phpcs:ignore WordPress.DB.SlowDBQuery
					'meta_value'  => (int) $row->id,     // phpcs:ignore WordPress.DB.SlowDBQuery
				)
			);

			if ( $existing ) {
				$report['skipped'][] = $row->name;
				continue;
			}

			$id = AGMGR_Agents::create(
				array(
					'name'   => $row->name,
					'bio'    => $row->description,
					'status' => 'draft',
				)
			);

			if ( is_wp_error( $id ) ) {
				$report['skipped'][] = $row->name;
				continue;
			}

			update_post_meta( $id, '_agmgr_legacy_id', (int) $row->id );

			$report['migrated'][] = array( 'id' => $id, 'name' => $row->name );
		}

		update_option( 'agmgr_legacy_migrated', time() );

		return $report;
	}
}
