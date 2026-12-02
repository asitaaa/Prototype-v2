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

		register_post_meta(
			'larkline_home',
			'_larkline_tour',
			array(
				'type'              => 'array',
				'single'            => true,
				'default'           => array(),
				'show_in_rest'      => false,
				'sanitize_callback' => 'larkline_home_sanitize_tour',
				'auth_callback'     => function () {
					return current_user_can( 'edit_posts' );
				},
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

/**
 * Clean a set of virtual tour stops: an ordered list of panoramas, each with
 * the attachment it shows and the label on its button. A row without an image
 * is dropped, so an empty row never reaches the front end.
 *
 * @param mixed $rows Raw rows.
 * @return array
 */
function larkline_home_sanitize_tour( $rows ) {
	if ( ! is_array( $rows ) ) {
		return array();
	}

	$clean = array();

	foreach ( $rows as $row ) {
		if ( ! is_array( $row ) ) {
			continue;
		}

		$image = isset( $row['image'] ) ? absint( $row['image'] ) : 0;

		if ( ! $image ) {
			continue;
		}

		$clean[] = array(
			'image' => $image,
			'label' => isset( $row['label'] ) ? sanitize_text_field( $row['label'] ) : '',
		);
	}

	return array_values( $clean );
}

/**
 * The virtual tour stops of a listing, in order, ready to render.
 *
 * @param int $post_id Home post ID.
 * @return array
 */
function larkline_home_tour( $post_id ) {
	return larkline_home_sanitize_tour( get_post_meta( $post_id, '_larkline_tour', true ) );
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

	larkline_home_tour_field( $post );
}

/**
 * One row of the virtual tour repeater.
 *
 * @param int    $index Row position, or -1 for the blank template row.
 * @param int    $image Attachment ID.
 * @param string $label Button label.
 */
function larkline_home_tour_row( $index, $image = 0, $label = '' ) {
	$name  = '_larkline_tour[' . ( $index < 0 ? '__i__' : (int) $index ) . ']';
	$thumb = $image ? wp_get_attachment_image( $image, 'thumbnail' ) : '';

	?>
	<div class="larkline-repeater__row">
		<span class="larkline-handle" aria-hidden="true">
			<svg viewBox="0 0 16 16"><circle cx="5" cy="3" r="1.4"/><circle cx="11" cy="3" r="1.4"/><circle cx="5" cy="8" r="1.4"/><circle cx="11" cy="8" r="1.4"/><circle cx="5" cy="13" r="1.4"/><circle cx="11" cy="13" r="1.4"/></svg>
		</span>

		<span class="larkline-media">
			<span class="larkline-thumb" data-empty="<?php esc_attr_e( 'No image', 'larkline' ); ?>"><?php
				echo $thumb ? wp_kses_post( $thumb ) : esc_html__( 'No image', 'larkline' );
			?></span>
			<button type="button" class="larkline-icon-btn" data-media-choose data-title="<?php esc_attr_e( 'Choose a panorama', 'larkline' ); ?>" data-button="<?php esc_attr_e( 'Use image', 'larkline' ); ?>" aria-label="<?php esc_attr_e( 'Choose image', 'larkline' ); ?>">
				<svg viewBox="0 0 20 20"><path d="M3 4h14v12H3V4zm1.5 1.5v7l3-3 2.5 2.5L13 9l1.5 1.5v-5h-10zM7 7.75a1.25 1.25 0 1 1 0-2.5 1.25 1.25 0 0 1 0 2.5z"/></svg>
			</button>
			<button type="button" class="larkline-icon-btn" data-media-remove aria-label="<?php esc_attr_e( 'Remove image', 'larkline' ); ?>">
				<svg viewBox="0 0 20 20"><path d="M5.3 4.2l10.5 10.5-1.1 1.1L4.2 5.3z"/><path d="M15.8 5.3L5.3 15.8l-1.1-1.1L14.7 4.2z"/></svg>
			</button>
		</span>

		<span class="larkline-field">
			<label class="larkline-field__label" for="<?php echo esc_attr( 'larkline-tour-label-' . ( $index < 0 ? 'x' : (int) $index ) ); ?>"><?php esc_html_e( 'Label on the button', 'larkline' ); ?></label>
			<input type="text" id="<?php echo esc_attr( 'larkline-tour-label-' . ( $index < 0 ? 'x' : (int) $index ) ); ?>" data-field="label" name="<?php echo esc_attr( $name . '[label]' ); ?>" value="<?php echo esc_attr( $label ); ?>" placeholder="<?php esc_attr_e( 'Living room', 'larkline' ); ?>">
			<input type="hidden" data-field="image" name="<?php echo esc_attr( $name . '[image]' ); ?>" value="<?php echo esc_attr( $image ? (int) $image : '' ); ?>">
		</span>

		<span class="larkline-row-actions">
			<button type="button" class="larkline-icon-btn" data-move="up" aria-label="<?php esc_attr_e( 'Move up', 'larkline' ); ?>">
				<svg viewBox="0 0 20 20"><path d="M10 5l5 6h-10z"/></svg>
			</button>
			<button type="button" class="larkline-icon-btn" data-move="down" aria-label="<?php esc_attr_e( 'Move down', 'larkline' ); ?>">
				<svg viewBox="0 0 20 20"><path d="M10 15l-5-6h10z"/></svg>
			</button>
			<button type="button" class="larkline-icon-btn" data-repeater-duplicate aria-label="<?php esc_attr_e( 'Duplicate stop', 'larkline' ); ?>">
				<svg viewBox="0 0 20 20"><path d="M7 3h9v9h-2V5H7V3z"/><path d="M4 6h9v9H4V6zm1.5 1.5v6h6v-6h-6z"/></svg>
			</button>
			<button type="button" class="larkline-icon-btn" data-repeater-remove aria-label="<?php esc_attr_e( 'Delete stop', 'larkline' ); ?>">
				<svg viewBox="0 0 20 20"><path d="M8 2h4v1.5h4V5H4V3.5h4V2zM5.5 6.5h9l-.7 10.1a1 1 0 0 1-1 .9H7.2a1 1 0 0 1-1-.9L5.5 6.5z"/></svg>
			</button>
		</span>
	</div>
	<?php
}

/**
 * The virtual tour: the panoramas behind the link under the floor plan.
 *
 * @param WP_Post $post Current listing.
 */
function larkline_home_tour_field( $post ) {
	$rows = larkline_home_tour( $post->ID );
	?>
	<div class="larkline-fields">
		<section class="larkline-section">
			<h2 class="larkline-section__title"><?php esc_html_e( 'Virtual tour', 'larkline' ); ?></h2>

			<div class="larkline-repeater" data-name="_larkline_tour" data-max="12">
				<input type="hidden" name="_larkline_tour_present" value="1">
				<p class="larkline-field__help"><?php esc_html_e( 'Panoramas a visitor looks around by dragging sideways, behind the link under the floor plan. Use wide images, about three times as wide as they are tall. With no stops the link does not appear.', 'larkline' ); ?></p>

				<div class="larkline-repeater__list">
					<?php foreach ( $rows as $index => $row ) : ?>
						<?php larkline_home_tour_row( $index, $row['image'], $row['label'] ); ?>
					<?php endforeach; ?>
				</div>

				<p class="larkline-empty"<?php echo $rows ? ' hidden' : ''; ?>><?php esc_html_e( 'No stops yet. Add one to show the virtual tour link on this listing.', 'larkline' ); ?></p>

				<p class="larkline-row-actions">
					<button type="button" class="button" data-repeater-add><?php esc_html_e( 'Add stop', 'larkline' ); ?></button>
					<button type="button" class="larkline-undo" data-repeater-undo hidden><?php esc_html_e( 'Undo delete', 'larkline' ); ?></button>
				</p>

				<template data-repeater-template><?php larkline_home_tour_row( -1 ); ?></template>
			</div>
		</section>
	</div>
	<?php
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

		// The marker proves the tour box was on the screen, so an empty list
		// means the editor deleted every stop, not that the box was missing.
		if ( isset( $_POST['_larkline_tour_present'] ) ) {
			$tour = isset( $_POST['_larkline_tour'] ) ? wp_unslash( $_POST['_larkline_tour'] ) : array();
			update_post_meta( $post_id, '_larkline_tour', larkline_home_sanitize_tour( $tour ) );
		}
	}
);
