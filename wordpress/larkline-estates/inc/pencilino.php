<?php
/**
 * Safe wrappers around the Pencilino helpers.
 *
 * Every wrapper calls the plugin only when the plugin is there. With Pencilino
 * switched off the site keeps rendering the client's saved values, read
 * straight from the pencil_values option, and falls back to the theme default
 * only when nothing was ever saved. Editing stops; the website does not.
 *
 * @package Larkline_Estates
 */

defined( 'ABSPATH' ) || exit;

/**
 * Build the storage key for a field, mirroring how Pencilino stores it.
 *
 * @param string $id    Field ID.
 * @param array  $args  Helper arguments; 'scope' => 'page' stores per page.
 * @return string
 */
function larkline_field_key( $id, $args = array() ) {
	if ( isset( $args['scope'] ) && 'page' === $args['scope'] ) {
		return 'page-' . get_queried_object_id() . '.' . $id;
	}

	return $id;
}

/**
 * Read a client's saved Pencilino value, or the theme default.
 *
 * @param string $id      Field ID.
 * @param mixed  $default Theme default.
 * @param array  $args    Helper arguments.
 * @return mixed
 */
function larkline_saved_value( $id, $default = '', $args = array() ) {
	$values = get_option( 'pencil_values', array() );
	$key    = larkline_field_key( $id, $args );

	if ( is_array( $values ) && array_key_exists( $key, $values ) ) {
		return $values[ $key ];
	}

	return $default;
}

/**
 * One line of plain text. Returns the string instead of printing it, for use
 * in attributes such as alt and aria-label.
 *
 * @param string $id      Field ID.
 * @param string $default Theme default.
 * @param array  $args    Helper arguments.
 * @return string
 */
function larkline_get_text( $id, $default = '', $args = array() ) {
	$value = larkline_saved_value( $id, $default, $args );

	return is_string( $value ) ? $value : $default;
}

/**
 * One line of plain text: headings, labels, numbers.
 *
 * @param string $id   Field ID.
 * @param array  $args label, default, max_length, scope.
 */
function larkline_text( $id, $args = array() ) {
	if ( function_exists( 'pencilino_text' ) ) {
		pencilino_text( $id, $args );
		return;
	}

	$default = isset( $args['default'] ) ? $args['default'] : '';
	echo esc_html( larkline_saved_value( $id, $default, $args ) );
}

/**
 * Paragraphs with bold, italic, links and lists.
 *
 * @param string $id   Field ID.
 * @param array  $args label, default, class, max_length, scope.
 */
function larkline_richtext( $id, $args = array() ) {
	if ( function_exists( 'pencilino_richtext' ) ) {
		pencilino_richtext( $id, $args );
		return;
	}

	$default = isset( $args['default'] ) ? $args['default'] : '';
	$value   = larkline_saved_value( $id, $default, $args );
	$class   = 'pencil-richtext';

	if ( ! empty( $args['class'] ) ) {
		$class .= ' ' . $args['class'];
	}

	if ( false === strpos( (string) $value, '<' ) ) {
		$value = wpautop( $value );
	}

	printf( '<div class="%s">%s</div>', esc_attr( $class ), wp_kses_post( $value ) );
}

/**
 * A complete link button whose text and URL are both editable.
 *
 * @param string $id   Field ID.
 * @param array  $args label, default (text, url), class, before, after, target, scope.
 */
function larkline_button( $id, $args = array() ) {
	if ( function_exists( 'pencilino_button' ) ) {
		pencilino_button( $id, $args );
		return;
	}

	$default = isset( $args['default'] ) ? $args['default'] : array();
	$value   = larkline_saved_value( $id, $default, $args );

	if ( ! is_array( $value ) ) {
		$value = $default;
	}

	$text = isset( $value['text'] ) ? $value['text'] : '';
	$url  = isset( $value['url'] ) ? $value['url'] : '';

	if ( '' === $text ) {
		return;
	}

	$before = isset( $args['before'] ) ? $args['before'] : '';
	$after  = isset( $args['after'] ) ? $args['after'] : '';
	$inner  = esc_html( $text );

	if ( '' !== $before || '' !== $after ) {
		$inner = '<span class="pencil-button__text">' . $inner . '</span>';
	}

	printf(
		'<a class="%1$s" href="%2$s"%3$s>%4$s%5$s%6$s</a>',
		esc_attr( isset( $args['class'] ) ? $args['class'] : '' ),
		esc_url( $url ),
		! empty( $args['target'] ) ? ' target="' . esc_attr( $args['target'] ) . '" rel="noopener"' : '',
		wp_kses_post( $before ),
		$inner, // Already escaped above.
		wp_kses_post( $after )
	);
}

/**
 * A Media Library image, rendered inside the frame the theme controls.
 *
 * @param string $id   Field ID.
 * @param array  $args label, default (attachment ID), size, class, loading,
 *                     fetchpriority, aspect_ratio, object_fit, object_position, scope.
 */
function larkline_image( $id, $args = array() ) {
	if ( function_exists( 'pencilino_image' ) ) {
		pencilino_image( $id, $args );
		return;
	}

	$default       = isset( $args['default'] ) ? $args['default'] : 0;
	$attachment_id = (int) larkline_saved_value( $id, $default, $args );

	if ( ! $attachment_id ) {
		return;
	}

	$style = array();

	if ( ! empty( $args['aspect_ratio'] ) ) {
		$style[] = 'aspect-ratio:' . $args['aspect_ratio'];
		$style[] = 'object-fit:' . ( ! empty( $args['object_fit'] ) ? $args['object_fit'] : 'cover' );
	} elseif ( ! empty( $args['object_fit'] ) ) {
		$style[] = 'object-fit:' . $args['object_fit'];
	}

	if ( ! empty( $args['object_position'] ) ) {
		$style[] = 'object-position:' . $args['object_position'];
	}

	$attr = array();

	if ( ! empty( $args['class'] ) ) {
		$attr['class'] = $args['class'];
	}
	if ( ! empty( $args['loading'] ) ) {
		$attr['loading'] = $args['loading'];
	}
	if ( ! empty( $args['fetchpriority'] ) ) {
		$attr['fetchpriority'] = $args['fetchpriority'];
	}
	if ( $style ) {
		$attr['style'] = implode( ';', $style );
	}

	echo wp_get_attachment_image(
		$attachment_id,
		! empty( $args['size'] ) ? $args['size'] : 'full',
		false,
		$attr
	);
}

/**
 * Open a managed region: the value belongs to another system, and this tells
 * Pencilino where the client should go to edit it.
 *
 * @param string $provider Provider key, such as wordpress or acf.
 * @param string $edit_url Screen that edits this value.
 * @param string $field    Which field the region shows, such as title or acf:subtitle.
 * @param string $label    Human label for the region.
 */
function larkline_region_open( $provider, $edit_url, $field = '', $label = '' ) {
	if ( ! function_exists( 'pencilino_managed_region_open' ) ) {
		return;
	}

	pencilino_managed_region_open(
		array(
			'provider' => $provider,
			'edit_url' => $edit_url,
			'field'    => $field,
			'label'    => '' !== $label ? $label : __( 'Editable in WordPress', 'larkline-estates' ),
		)
	);
}

/**
 * Close a managed region.
 */
function larkline_region_close() {
	if ( function_exists( 'pencilino_managed_region_close' ) ) {
		pencilino_managed_region_close();
	}
}
