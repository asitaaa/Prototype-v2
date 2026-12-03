<?php
/**
 * The sign-in screen.
 *
 * wp-login.php belongs to WordPress, not to a theme template, but how it
 * looks is design, so it lives here with the rest of the design system. The
 * logo is the same Media Library image the site header uses, read through
 * Pencilino so a client who replaces the logo replaces it here too.
 *
 * @package Larkline_Estates
 */

defined( 'ABSPATH' ) || exit;

/**
 * The attachment the site uses as its logo on a light background.
 *
 * @return int
 */
function larkline_login_logo_id() {
	// The same field the header renders; 32 is the theme's initial value.
	return (int) larkline_saved_value( 'global.header.logo_dark', 32 );
}

/**
 * The stylesheet and the logo itself.
 */
function larkline_login_styles() {
	wp_enqueue_style(
		'larkline-login',
		LARKLINE_URI . '/assets/css/login.css',
		array( 'login' ),
		LARKLINE_VERSION
	);

	$logo = wp_get_attachment_image_url( larkline_login_logo_id(), 'medium' );

	if ( $logo ) {
		wp_add_inline_style(
			'larkline-login',
			'.login h1 a { background-image: url(' . esc_url( $logo ) . '); }'
		);
	}
}
add_action( 'login_enqueue_scripts', 'larkline_login_styles' );

/**
 * The logo links to the site, not to wordpress.org.
 *
 * @return string
 */
function larkline_login_logo_url() {
	return home_url( '/' );
}
add_filter( 'login_headerurl', 'larkline_login_logo_url' );

/**
 * And its title says whose site this is.
 *
 * @return string
 */
function larkline_login_logo_text() {
	return get_bloginfo( 'name' );
}
add_filter( 'login_headertext', 'larkline_login_logo_text' );

/**
 * A line under the logo saying what this screen is for.
 *
 * login_message prints above the form, under the logo. Only on the sign-in
 * screen itself: the lost-password and register screens are about something
 * else, and this sentence would be wrong on them.
 *
 * @param string $message Whatever WordPress is already showing.
 * @return string
 */
function larkline_login_note( $message ) {
	$action = isset( $_REQUEST['action'] ) ? sanitize_key( $_REQUEST['action'] ) : 'login';

	if ( 'login' !== $action ) {
		return $message;
	}

	$note = larkline_get_text(
		'global.login.note',
		__( 'Sign in to manage your properties.', 'larkline-estates' )
	);

	if ( '' === trim( (string) $note ) ) {
		return $message;
	}

	return $message . sprintf(
		'<p id="larkline-login-note">%s</p>',
		esc_html( $note )
	);
}
add_filter( 'login_message', 'larkline_login_note' );
