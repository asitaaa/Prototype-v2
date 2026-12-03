<?php
/**
 * Larkline Estates theme bootstrap.
 *
 * The theme owns layout, markup, CSS, JavaScript and responsive behaviour.
 * Pencilino owns the static client-facing content. WordPress owns pages,
 * menus, media and the Homes and Agents collections. Site functionality
 * (post types, form handling) lives in FluentSnippets, not here.
 *
 * @package Larkline_Estates
 */

defined( 'ABSPATH' ) || exit;

define( 'LARKLINE_VERSION', '1.9.1' );
define( 'LARKLINE_DIR', get_template_directory() );
define( 'LARKLINE_URI', get_template_directory_uri() );

require_once LARKLINE_DIR . '/inc/pencilino.php';
require_once LARKLINE_DIR . '/inc/setup.php';
require_once LARKLINE_DIR . '/inc/template-tags.php';
require_once LARKLINE_DIR . '/inc/dashboard.php';
require_once LARKLINE_DIR . '/inc/login.php';
