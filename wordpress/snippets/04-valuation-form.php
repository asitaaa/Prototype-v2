<?php
/**
 * Larkline valuation form handling.
 *
 * Takes the home page valuation request, mails it to the site admin, and keeps
 * a copy in WordPress so nothing is lost when mail fails. The form's markup
 * and styling belong to the theme; only the handling is here.
 *
 * Spam is kept out by four layers and no captcha: a honeypot field, a minimum
 * time between loading the token and sending, a per-address rate limit, and
 * server-side checks on every value. The security token is handed out by its
 * own route, so a cached page can never serve an expired one.
 */

if ( ! defined( 'ABSPATH' ) ) {
	return;
}

define( 'LARKLINE_LEAD_TYPE', 'larkline_lead' );

add_action(
	'init',
	function () {
		register_post_type(
			LARKLINE_LEAD_TYPE,
			array(
				'labels'          => array(
					'name'          => 'Valuation requests',
					'singular_name' => 'Valuation request',
					'menu_name'     => 'Valuation requests',
					'not_found'     => 'No requests yet',
				),
				'public'          => false,
				'show_ui'         => true,
				'show_in_menu'    => true,
				'menu_icon'       => 'dashicons-email-alt',
				'menu_position'   => 22,
				'capability_type' => 'post',
				'capabilities'    => array( 'create_posts' => 'do_not_allow' ),
				'map_meta_cap'    => true,
				'supports'        => array( 'title' ),
			)
		);
	},
	7
);

add_action(
	'rest_api_init',
	function () {
		register_rest_route(
			'larkline/v1',
			'/form-token',
			array(
				'methods'             => 'GET',
				'permission_callback' => '__return_true',
				'callback'            => 'larkline_form_token',
			)
		);

		register_rest_route(
			'larkline/v1',
			'/valuation',
			array(
				'methods'             => 'POST',
				'permission_callback' => '__return_true',
				'callback'            => 'larkline_valuation_submit',
			)
		);
	}
);

/**
 * Hand out a fresh token. Never cached, so the page can be.
 *
 * @return WP_REST_Response
 */
function larkline_form_token() {
	$issued = time();
	$token  = $issued . '.' . wp_hash( $issued . '|larkline-valuation' );

	$response = new WP_REST_Response( array( 'token' => $token ) );
	$response->header( 'Cache-Control', 'no-store, max-age=0' );

	return $response;
}

/**
 * Is this token ours, recent enough, and not instant?
 *
 * @param string $token Token from the browser.
 * @return true|WP_Error
 */
function larkline_check_token( $token ) {
	$parts = explode( '.', (string) $token );

	if ( 2 !== count( $parts ) ) {
		return new WP_Error( 'larkline_token', 'No token.', array( 'status' => 400 ) );
	}

	list( $issued, $hash ) = $parts;
	$issued                = (int) $issued;

	if ( ! hash_equals( wp_hash( $issued . '|larkline-valuation' ), $hash ) ) {
		return new WP_Error( 'larkline_token', 'Token does not match.', array( 'status' => 400 ) );
	}

	$age = time() - $issued;

	// Under three seconds is a robot filling the form the moment it loads.
	if ( $age < 3 ) {
		return new WP_Error( 'larkline_too_fast', 'Sent too quickly.', array( 'status' => 400 ) );
	}

	if ( $age > 2 * HOUR_IN_SECONDS ) {
		return new WP_Error( 'larkline_token', 'Token has expired.', array( 'status' => 400 ) );
	}

	return true;
}

/**
 * Allow only a few requests per address per hour.
 *
 * @return true|WP_Error
 */
function larkline_check_rate() {
	$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';

	if ( '' === $ip ) {
		return true;
	}

	$key   = 'larkline_rate_' . md5( $ip );
	$count = (int) get_transient( $key );

	if ( $count >= 5 ) {
		return new WP_Error( 'larkline_rate', 'Too many requests.', array( 'status' => 429 ) );
	}

	set_transient( $key, $count + 1, HOUR_IN_SECONDS );

	return true;
}

/**
 * Take one valuation request.
 *
 * @param WP_REST_Request $request Request.
 * @return WP_REST_Response|WP_Error
 */
function larkline_valuation_submit( WP_REST_Request $request ) {
	// Honeypot: a visitor never sees this field, so anything in it is a robot.
	if ( '' !== trim( (string) $request->get_param( 'website' ) ) ) {
		return new WP_REST_Response( array( 'ok' => true ) );
	}

	$token = larkline_check_token( $request->get_param( 'token' ) );

	if ( is_wp_error( $token ) ) {
		return $token;
	}

	$rate = larkline_check_rate();

	if ( is_wp_error( $rate ) ) {
		return $rate;
	}

	$fields = array(
		'street' => 'Street address',
		'city'   => 'City',
		'zip'    => 'ZIP code',
		'type'   => 'Type of home',
		'beds'   => 'Bedrooms',
		'when'   => 'When they want to sell',
		'name'   => 'Name',
		'phone'  => 'Phone',
		'email'  => 'Email',
	);

	$values = array();

	foreach ( $fields as $key => $label ) {
		$value = sanitize_text_field( (string) $request->get_param( $key ) );

		if ( mb_strlen( $value ) > 200 ) {
			return new WP_Error( 'larkline_too_long', 'That is too long.', array( 'status' => 400 ) );
		}

		$values[ $key ] = $value;
	}

	foreach ( array( 'street', 'city', 'name', 'phone', 'email' ) as $needed ) {
		if ( '' === $values[ $needed ] ) {
			return new WP_Error( 'larkline_missing', 'Something is missing.', array( 'status' => 400 ) );
		}
	}

	if ( ! is_email( $values['email'] ) ) {
		return new WP_Error( 'larkline_email', 'That email address does not look right.', array( 'status' => 400 ) );
	}

	// Many links in a short form is the oldest spam tell there is.
	$joined = implode( ' ', $values );

	if ( preg_match_all( '#https?://#i', $joined ) > 1 ) {
		return new WP_Error( 'larkline_links', 'Too many links.', array( 'status' => 400 ) );
	}

	$lead_id = wp_insert_post(
		array(
			'post_type'   => LARKLINE_LEAD_TYPE,
			'post_status' => 'private',
			'post_title'  => sprintf( '%s, %s (%s)', $values['street'], $values['city'], $values['name'] ),
		),
		true
	);

	if ( ! is_wp_error( $lead_id ) ) {
		foreach ( $values as $key => $value ) {
			update_post_meta( $lead_id, '_larkline_' . $key, $value );
		}

		update_post_meta( $lead_id, '_larkline_received', current_time( 'mysql' ) );
	}

	$lines = array( 'A new valuation request came in through the website.', '' );

	foreach ( $fields as $key => $label ) {
		$lines[] = $label . ': ' . ( '' !== $values[ $key ] ? $values[ $key ] : '-' );
	}

	$lines[] = '';
	$lines[] = 'Sent from ' . home_url( '/' );

	wp_mail(
		get_option( 'admin_email' ),
		sprintf( 'Valuation request: %s, %s', $values['street'], $values['city'] ),
		implode( "\n", $lines ),
		array( 'Reply-To: ' . $values['name'] . ' <' . $values['email'] . '>' )
	);

	return new WP_REST_Response( array( 'ok' => true ) );
}

/**
 * Show the request's details on its own screen, so the office can read it
 * without opening the database.
 */
add_action(
	'add_meta_boxes',
	function () {
		add_meta_box(
			'larkline-lead-details',
			'What they sent',
			function ( $post ) {
				$keys = array(
					'street'   => 'Street address',
					'city'     => 'City',
					'zip'      => 'ZIP code',
					'type'     => 'Type of home',
					'beds'     => 'Bedrooms',
					'when'     => 'When they want to sell',
					'name'     => 'Name',
					'phone'    => 'Phone',
					'email'    => 'Email',
					'received' => 'Received',
				);

				echo '<table class="form-table"><tbody>';

				foreach ( $keys as $key => $label ) {
					printf(
						'<tr><th scope="row">%s</th><td>%s</td></tr>',
						esc_html( $label ),
						esc_html( (string) get_post_meta( $post->ID, '_larkline_' . $key, true ) )
					);
				}

				echo '</tbody></table>';
			},
			LARKLINE_LEAD_TYPE,
			'normal',
			'high'
		);
	}
);
