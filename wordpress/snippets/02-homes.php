<?php
/**
 * Larkline homes.
 *
 * The listings collection: the Homes post type, its fields, and the box that
 * edits them. The theme reads these through its own helpers and checks that
 * this snippet is active first, so switching it off never breaks the site.
 */

if ( ! defined( 'ABSPATH' ) ) {
	return;
}

add_action(
	'init',
	function () {
		register_post_type(
			'larkline_home',
			array(
				'labels'        => array(
					'name'               => 'Homes',
					'singular_name'      => 'Home',
					'menu_name'          => 'Homes',
					'add_new_item'       => 'Add a home',
					'edit_item'          => 'Edit home',
					'new_item'           => 'New home',
					'view_item'          => 'View home',
					'search_items'       => 'Search homes',
					'not_found'          => 'No homes yet',
					'not_found_in_trash' => 'No homes in the trash',
				),
				'public'        => true,
				'has_archive'   => true,
				'menu_icon'     => 'dashicons-admin-home',
				'menu_position' => 20,
				'supports'      => array( 'title', 'editor', 'thumbnail', 'excerpt', 'page-attributes', 'revisions' ),
				'rewrite'       => array( 'slug' => 'homes' ),
				'show_in_rest'  => true,
			)
		);

		foreach ( larkline_home_field_list() as $key => $field ) {
			register_post_meta(
				'larkline_home',
				'_larkline_' . $key,
				array(
					'type'              => 'string',
					'single'            => true,
					'default'           => '',
					'show_in_rest'      => false,
					'sanitize_callback' => 'multiline' === $field['input'] ? 'sanitize_textarea_field' : 'sanitize_text_field',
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
 * The fields a listing has. One list, used by the box and by the saving.
 */
function larkline_home_field_list() {
	return array(
		'price'           => array( 'label' => 'Asking price (numbers only)', 'input' => 'text' ),
		'status'          => array( 'label' => 'Status', 'input' => 'select', 'options' => array( 'for-sale' => 'For sale', 'under-contract' => 'Under contract', 'sold' => 'Sold' ) ),
		'kind'            => array( 'label' => 'Type of home', 'input' => 'text' ),
		'cross_streets'   => array( 'label' => 'Nearest cross streets', 'input' => 'text' ),
		'zip'             => array( 'label' => 'ZIP code', 'input' => 'text' ),
		'beds'            => array( 'label' => 'Bedrooms', 'input' => 'text' ),
		'baths'           => array( 'label' => 'Bathrooms', 'input' => 'text' ),
		'sqft'            => array( 'label' => 'Square feet (numbers only)', 'input' => 'text' ),
		'style'           => array( 'label' => 'Style of home', 'input' => 'text' ),
		'features'        => array( 'label' => 'Inside and out (one per line)', 'input' => 'multiline' ),
		'around'          => array( 'label' => 'Around the house (one per line)', 'input' => 'multiline' ),
		'agent_note'      => array( 'label' => 'What the agent says about this street', 'input' => 'multiline' ),
		'agent_id'        => array( 'label' => 'Listing agent', 'input' => 'agent' ),
		'gallery'         => array( 'label' => 'Gallery: attachment IDs, separated by commas', 'input' => 'text' ),
		'floor_plan'      => array( 'label' => 'Floor plan: attachment ID', 'input' => 'text' ),
		'floor_plan_note' => array( 'label' => 'Floor plan note', 'input' => 'text' ),
	);
}

add_action(
	'add_meta_boxes',
	function () {
		add_meta_box(
			'larkline-home-details',
			'Listing details',
			'larkline_home_meta_box',
			'larkline_home',
			'normal',
			'high'
		);
	}
);

/**
 * The box that edits a listing's fields.
 *
 * @param WP_Post $post Current listing.
 */
function larkline_home_meta_box( $post ) {
	wp_nonce_field( 'larkline_home_save', 'larkline_home_nonce' );

	$agents = post_type_exists( 'larkline_agent' )
		? get_posts(
			array(
				'post_type'      => 'larkline_agent',
				'posts_per_page' => 50,
				'orderby'        => 'title',
				'order'          => 'ASC',
			)
		)
		: array();

	echo '<table class="form-table"><tbody>';

	foreach ( larkline_home_field_list() as $key => $field ) {
		$name  = '_larkline_' . $key;
		$value = get_post_meta( $post->ID, $name, true );

		echo '<tr><th scope="row"><label for="' . esc_attr( $name ) . '">' . esc_html( $field['label'] ) . '</label></th><td>';

		if ( 'multiline' === $field['input'] ) {
			printf(
				'<textarea id="%1$s" name="%1$s" rows="5" class="large-text">%2$s</textarea>',
				esc_attr( $name ),
				esc_textarea( $value )
			);
		} elseif ( 'select' === $field['input'] ) {
			printf( '<select id="%1$s" name="%1$s">', esc_attr( $name ) );
			foreach ( $field['options'] as $option_value => $option_label ) {
				printf(
					'<option value="%1$s"%2$s>%3$s</option>',
					esc_attr( $option_value ),
					selected( $value, $option_value, false ),
					esc_html( $option_label )
				);
			}
			echo '</select>';
		} elseif ( 'agent' === $field['input'] ) {
			printf( '<select id="%1$s" name="%1$s">', esc_attr( $name ) );
			echo '<option value="">No agent yet</option>';
			foreach ( $agents as $agent ) {
				printf(
					'<option value="%1$d"%2$s>%3$s</option>',
					(int) $agent->ID,
					selected( (int) $value, (int) $agent->ID, false ),
					esc_html( $agent->post_title )
				);
			}
			echo '</select>';
		} else {
			printf(
				'<input type="text" id="%1$s" name="%1$s" value="%2$s" class="regular-text">',
				esc_attr( $name ),
				esc_attr( $value )
			);
		}

		echo '</td></tr>';
	}

	echo '</tbody></table>';
}

add_action(
	'save_post_larkline_home',
	function ( $post_id ) {
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}

		if ( ! isset( $_POST['larkline_home_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['larkline_home_nonce'] ), 'larkline_home_save' ) ) {
			return;
		}

		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		foreach ( larkline_home_field_list() as $key => $field ) {
			$name = '_larkline_' . $key;

			if ( ! isset( $_POST[ $name ] ) ) {
				continue;
			}

			$value = 'multiline' === $field['input']
				? sanitize_textarea_field( wp_unslash( $_POST[ $name ] ) )
				: sanitize_text_field( wp_unslash( $_POST[ $name ] ) );

			update_post_meta( $post_id, $name, $value );
		}
	}
);
