<?php
/**
 * Larkline agents.
 *
 * The team collection: the Agents post type, its fields, and the box that
 * edits them. Agents are filed under the same service areas as the homes.
 *
 * The relation between an agent and a property is stored once, on the
 * property, as _larkline_agent_id. This file reads it from the other side so
 * the agent screen can show the listings that point at them.
 */

if ( ! defined( 'ABSPATH' ) ) {
	return;
}

add_action(
	'init',
	function () {
		register_post_type(
			'larkline_agent',
			array(
				'labels'        => array(
					'name'               => 'Agents',
					'singular_name'      => 'Agent',
					'menu_name'          => 'Agents',
					'add_new_item'       => 'Add an agent',
					'edit_item'          => 'Edit agent',
					'new_item'           => 'New agent',
					'view_item'          => 'View agent',
					'search_items'       => 'Search agents',
					'not_found'          => 'No agents yet',
					'not_found_in_trash' => 'No agents in the trash',
				),
				'public'        => true,
				'has_archive'   => false,
				'menu_icon'     => 'dashicons-groups',
				'menu_position' => 21,
				'supports'      => array( 'title', 'editor', 'thumbnail', 'page-attributes', 'revisions' ),
				'rewrite'       => array( 'slug' => 'agents' ),
				'show_in_rest'  => true,
			)
		);

		foreach ( larkline_agent_field_list() as $key => $field ) {
			register_post_meta(
				'larkline_agent',
				'_larkline_' . $key,
				array(
					'type'              => 'string',
					'single'            => true,
					'default'           => '',
					'show_in_rest'      => false,
					'sanitize_callback' => larkline_agent_sanitizer( $field['input'] ),
					'auth_callback'     => function () {
						return current_user_can( 'edit_posts' );
					},
				)
			);
		}
	},
	6
);

/**
 * Which sanitiser cleans a value of this kind.
 *
 * @param string $input Input kind.
 * @return string Callable name.
 */
function larkline_agent_sanitizer( $input ) {
	$map = array(
		'multiline' => 'sanitize_textarea_field',
		'url'       => 'esc_url_raw',
		'email'     => 'sanitize_email',
	);

	return isset( $map[ $input ] ) ? $map[ $input ] : 'sanitize_text_field';
}

/**
 * The fields an agent has. One flat list, used for registering and saving.
 *
 * Keys are never renamed: the five original fields (role, phone, whatsapp,
 * email, area_note) keep the meta keys they have always had, so no saved
 * value is orphaned, and the theme's managed regions keep pointing at the
 * same name attributes.
 */
function larkline_agent_field_list() {
	return array(
		'role'        => array(
			'label' => 'Role',
			'input' => 'text',
			'help'  => 'Shows under their name on the site.',
		),
		'license'     => array(
			'label' => 'DRE licence number',
			'input' => 'text',
			'help'  => 'California requires it beside an agent\'s name.',
		),
		'since'       => array(
			'label' => 'Working these streets since',
			'input' => 'number',
			'help'  => 'A year, such as 2011.',
			'min'   => 1950,
			'max'   => 2100,
		),
		'languages'   => array(
			'label' => 'Languages',
			'input' => 'text',
			'help'  => 'Separated by commas, for example English, Spanish.',
		),
		'specialties' => array(
			'label' => 'Known for (one per line)',
			'input' => 'multiline',
			'help'  => 'First-time buyers, probate sales, waterfront. One per line.',
		),
		'phone'       => array(
			'label' => 'Phone',
			'input' => 'tel',
		),
		'whatsapp'    => array(
			'label' => 'WhatsApp number',
			'input' => 'tel',
			'help'  => 'With country code, digits only.',
		),
		'email'       => array(
			'label' => 'Email',
			'input' => 'email',
		),
		'instagram'   => array(
			'label' => 'Instagram',
			'input' => 'url',
			'help'  => 'The full address, including https://.',
		),
		'linkedin'    => array(
			'label' => 'LinkedIn',
			'input' => 'url',
			'help'  => 'The full address, including https://.',
		),
		'area_note'   => array(
			'label' => 'About these streets',
			'input' => 'multiline',
			'help'  => 'In their own words. Shows on their page and beside their listings.',
		),
	);
}

/**
 * How the agent screen is laid out: sections, then rows, then the fields in
 * each row. The number of columns comes from what the row holds, so short
 * values sit in narrow columns and long ones get the width they need.
 */
function larkline_agent_field_groups() {
	return array(
		array(
			'title' => 'Who they are',
			'rows'  => array(
				array(
					'cols'   => 3,
					'fields' => array( 'role', 'license', 'since' ),
				),
				array(
					'cols'   => 2,
					'fields' => array( 'languages', 'specialties' ),
				),
			),
		),
		array(
			'title' => 'How to reach them',
			'rows'  => array(
				array(
					'cols'   => 3,
					'fields' => array( 'phone', 'whatsapp', 'email' ),
				),
				array(
					'cols'   => 2,
					'fields' => array( 'instagram', 'linkedin' ),
				),
			),
		),
		array(
			'title' => 'These streets',
			'rows'  => array(
				array(
					'cols'   => 1,
					'fields' => array( 'area_note' ),
				),
			),
		),
	);
}

/**
 * The properties that point at this agent.
 *
 * The relation lives on the property, so this is the reverse read. Used by
 * the agent edit screen and, through the theme, by the agent's own page.
 *
 * @param int   $agent_id Agent post ID.
 * @param array $args     limit, exclude, status.
 * @return WP_Post[]
 */
function larkline_agent_homes( $agent_id, $args = array() ) {
	$agent_id = (int) $agent_id;

	if ( ! $agent_id || ! post_type_exists( 'larkline_home' ) ) {
		return array();
	}

	$args = wp_parse_args(
		$args,
		array(
			'limit'   => -1,
			'exclude' => array(),
			'status'  => 'publish',
		)
	);

	return get_posts(
		array(
			'post_type'        => 'larkline_home',
			'post_status'      => $args['status'],
			'posts_per_page'   => (int) $args['limit'],
			'post__not_in'     => array_map( 'absint', (array) $args['exclude'] ),
			'orderby'          => array(
				'menu_order' => 'ASC',
				'date'       => 'DESC',
			),
			'suppress_filters' => false,
			'meta_query'       => array(
				array(
					'key'   => '_larkline_agent_id',
					'value' => $agent_id,
				),
			),
		)
	);
}

add_action(
	'add_meta_boxes',
	function () {
		add_meta_box(
			'larkline-agent-details',
			'Agent details',
			'larkline_agent_meta_box',
			'larkline_agent',
			'normal',
			'high'
		);

		add_meta_box(
			'larkline-agent-listings',
			'Their listings',
			'larkline_agent_listings_box',
			'larkline_agent',
			'normal',
			'high'
		);
	},
	1
);

/**
 * Keep the two agent boxes directly under the content editor, above the boxes
 * of any other plugin, even when a user has dragged them somewhere else.
 */
add_filter(
	'get_user_option_meta-box-order_larkline_agent',
	function ( $order ) {
		$mine = array( 'larkline-agent-details', 'larkline-agent-listings' );

		if ( ! is_array( $order ) ) {
			return $order;
		}

		$normal = isset( $order['normal'] ) ? array_filter( explode( ',', $order['normal'] ) ) : array();
		$normal = array_values( array_diff( $normal, $mine ) );

		$order['normal'] = implode( ',', array_merge( $mine, $normal ) );

		return $order;
	}
);

/**
 * One field on the agent screen.
 *
 * @param int    $post_id Agent post ID.
 * @param string $key     Field key.
 * @param array  $field   Field definition.
 */
function larkline_agent_field( $post_id, $key, $field ) {
	$name  = '_larkline_' . $key;
	$value = get_post_meta( $post_id, $name, true );
	$help  = isset( $field['help'] ) ? $field['help'] : '';
	$block = 'multiline' === $field['input'];

	printf(
		'<span class="larkline-field%s">',
		$block ? ' larkline-field--block' : ''
	);

	printf(
		'<label class="larkline-field__label" for="%1$s">%2$s</label>',
		esc_attr( $name ),
		esc_html( $field['label'] )
	);

	if ( '' !== $help ) {
		printf( '<span class="larkline-field__help">%s</span>', esc_html( $help ) );
	}

	if ( $block ) {
		printf(
			'<textarea id="%1$s" name="%1$s" rows="4">%2$s</textarea>',
			esc_attr( $name ),
			esc_textarea( $value )
		);
	} elseif ( 'number' === $field['input'] ) {
		printf(
			'<input type="number" id="%1$s" name="%1$s" value="%2$s" min="%3$s" max="%4$s" step="1" inputmode="numeric">',
			esc_attr( $name ),
			esc_attr( $value ),
			esc_attr( isset( $field['min'] ) ? $field['min'] : '' ),
			esc_attr( isset( $field['max'] ) ? $field['max'] : '' )
		);
	} else {
		$types = array(
			'url'   => 'url',
			'email' => 'email',
			'tel'   => 'tel',
		);
		$type  = isset( $types[ $field['input'] ] ) ? $types[ $field['input'] ] : 'text';

		printf(
			'<input type="%1$s" id="%2$s" name="%2$s" value="%3$s">',
			esc_attr( $type ),
			esc_attr( $name ),
			esc_attr( $value )
		);
	}

	echo '</span>';
}

/**
 * The box that edits an agent's fields.
 *
 * @param WP_Post $post Current agent.
 */
function larkline_agent_meta_box( $post ) {
	wp_nonce_field( 'larkline_agent_save', 'larkline_agent_nonce' );

	$fields = larkline_agent_field_list();

	echo '<div class="larkline-fields">';

	foreach ( larkline_agent_field_groups() as $group ) {
		echo '<section class="larkline-section">';
		printf( '<h2 class="larkline-section__title">%s</h2>', esc_html( $group['title'] ) );

		foreach ( $group['rows'] as $row ) {
			printf( '<div class="larkline-row" style="--larkline-cols:%d">', (int) $row['cols'] );

			foreach ( $row['fields'] as $key ) {
				if ( isset( $fields[ $key ] ) ) {
					larkline_agent_field( $post->ID, $key, $fields[ $key ] );
				}
			}

			echo '</div>';
		}

		echo '</section>';
	}

	echo '</div>';
}

/**
 * The listings that point at this agent, read-only.
 *
 * The relation is set on the property, because that is where an editor thinks
 * about it, so this side shows it and links to the property rather than
 * offering a second place to change it.
 *
 * @param WP_Post $post Current agent.
 */
function larkline_agent_listings_box( $post ) {
	if ( ! post_type_exists( 'larkline_home' ) ) {
		echo '<div class="larkline-fields"><p class="larkline-empty">The Homes collection is switched off, so there are no listings to show.</p></div>';
		return;
	}

	$homes    = larkline_agent_homes( $post->ID, array( 'status' => array( 'publish', 'draft', 'pending', 'future', 'private' ) ) );
	$statuses = array(
		'for-sale'       => 'For sale',
		'under-contract' => 'Under contract',
		'sold'           => 'Sold',
	);

	echo '<div class="larkline-fields"><section class="larkline-section">';
	echo '<p class="larkline-field__help">Set on the property itself, under Listing agent. This list follows it.</p>';

	if ( ! $homes ) {
		echo '<p class="larkline-empty">No property points at this agent yet. Open a property and choose them as its listing agent.</p>';
		echo '</section></div>';
		return;
	}

	echo '<ul class="larkline-related">';

	foreach ( $homes as $home ) {
		$status = (string) get_post_meta( $home->ID, '_larkline_status', true );
		$price  = (string) get_post_meta( $home->ID, '_larkline_price', true );

		$meta = array();

		if ( isset( $statuses[ $status ] ) ) {
			$meta[] = $statuses[ $status ];
		}

		if ( '' !== $price ) {
			$meta[] = '$' . number_format_i18n( (float) $price );
		}

		if ( 'publish' !== $home->post_status ) {
			$meta[] = ucfirst( $home->post_status );
		}

		printf(
			'<li class="larkline-related__row"><a class="larkline-related__title" href="%1$s">%2$s</a><span class="larkline-related__meta">%3$s</span><a class="larkline-related__view" href="%4$s">View</a></li>',
			esc_url( (string) get_edit_post_link( $home->ID, 'raw' ) ),
			esc_html( get_the_title( $home->ID ) ),
			esc_html( implode( ' · ', $meta ) ),
			esc_url( (string) get_permalink( $home->ID ) )
		);
	}

	echo '</ul>';
	echo '</section></div>';
}

add_action(
	'save_post_larkline_agent',
	function ( $post_id ) {
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}

		if ( wp_is_post_revision( $post_id ) ) {
			return;
		}

		if ( ! isset( $_POST['larkline_agent_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['larkline_agent_nonce'] ), 'larkline_agent_save' ) ) {
			return;
		}

		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		foreach ( larkline_agent_field_list() as $key => $field ) {
			$name = '_larkline_' . $key;

			// A field that was not on the screen keeps its saved value.
			if ( ! isset( $_POST[ $name ] ) ) {
				continue;
			}

			$clean = call_user_func( larkline_agent_sanitizer( $field['input'] ), wp_unslash( $_POST[ $name ] ) );

			update_post_meta( $post_id, $name, $clean );
		}
	}
);
