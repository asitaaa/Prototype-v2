<?php
/**
 * Removes this plugin's own data: its settings and the legacy tables from
 * version 1. Agent records themselves belong to the site's agent post type and
 * are deliberately left alone.
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

global $wpdb;

// phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}agmgr_agent_user" );
$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}agmgr_agents" );
// phpcs:enable

delete_option( 'agmgr_settings' );
delete_option( 'agmgr_db_version' );
delete_option( 'agmgr_legacy_migrated' );
