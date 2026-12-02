<?php
/**
 * Larkline agents.
 *
 * The team collection: the Agents post type, its fields, and the box that
 * edits them. Agents are filed under the same service areas as the homes.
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
					'name'          => 'Agents',
					'singular_name' => 'Agent',
					'menu_name'     => 'Agents',
					'add_new_item'  => 'Add an agent',
					'edit_item'     => 'Edit agent',
					'search_items'  => 'Search agents',
					'not_found'     => 'No agents yet',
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
 * The fields an agent has.
 */
function larkline_agent_field_list() {
	return array(
		'role'      => array( 'label' => 'Role', 'input' => 'text' ),
		'phone'     => array( 'label' => 'Phone', 'input' => 'text' ),
		'whatsapp'  => array( 'label' => 'WhatsApp number', 'input' => 'text' ),
		'email'     => array( 'label' => 'Email', 'input' => 'text' ),
		'area_note' => array( 'label' => 'About these streets', 'input' => 'multiline' ),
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
	}
);

/**
 * The box that edits an agent's fields.
 *
 * @param WP_Post $post Current agent.
 */
function larkline_agent_meta_box( $post ) {
	wp_nonce_field( 'larkline_agent_save', 'larkline_agent_nonce' );

	echo '<table class="form-table"><tbody>';

	foreach ( larkline_agent_field_list() as $key => $field ) {
		$name  = '_larkline_' . $key;
		$value = get_post_meta( $post->ID, $name, true );

		echo '<tr><th scope="row"><label for="' . esc_attr( $name ) . '">' . esc_html( $field['label'] ) . '</label></th><td>';

		if ( 'multiline' === $field['input'] ) {
			printf(
				'<textarea id="%1$s" name="%1$s" rows="4" class="large-text">%2$s</textarea>',
				esc_attr( $name ),
				esc_textarea( $value )
			);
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
	'save_post_larkline_agent',
	function ( $post_id ) {
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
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
