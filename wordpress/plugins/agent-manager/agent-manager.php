<?php
/**
 * Plugin Name:       Agent Manager
 * Description:       Admin-only page for managing the site's own agent records and the WordPress user each agent belongs to. Set the admin user in Settings, then generate the management page.
 * Version:           2.6.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            Asit Aithal
 * License:           GPL-2.0-or-later
 * Text Domain:       agent-manager
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'AGMGR_VERSION', '2.6.0' );
define( 'AGMGR_FILE', __FILE__ );
define( 'AGMGR_DIR', plugin_dir_path( __FILE__ ) );
define( 'AGMGR_OPTION', 'agmgr_settings' );
define( 'AGMGR_SHORTCODE', 'agent_manager' );

require_once AGMGR_DIR . 'includes/class-agmgr-install.php';
require_once AGMGR_DIR . 'includes/class-agmgr-settings.php';
require_once AGMGR_DIR . 'includes/class-agmgr-access.php';
require_once AGMGR_DIR . 'includes/class-agmgr-agents.php';
require_once AGMGR_DIR . 'includes/class-agmgr-users.php';
require_once AGMGR_DIR . 'includes/class-agmgr-ui.php';
require_once AGMGR_DIR . 'includes/class-agmgr-controller.php';
require_once AGMGR_DIR . 'includes/class-agmgr-admin.php';
require_once AGMGR_DIR . 'includes/class-agmgr-shortcode.php';

register_activation_hook( __FILE__, array( 'AGMGR_Install', 'activate' ) );

add_action( 'plugins_loaded', 'agmgr_bootstrap' );

// Late on init, so the agent post type the theme registers already exists.
add_action( 'init', array( 'AGMGR_Install', 'maybe_upgrade' ), 20 );

/**
 * Wire up the plugin.
 */
function agmgr_bootstrap() {
	AGMGR_Controller::init();
	AGMGR_Admin::init();
	AGMGR_Shortcode::init();
}
