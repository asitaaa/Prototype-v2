<?php
/**
 * Fields admin scripts.
 *
 * The shared behaviour of every hand-built field group on this site: the
 * repeater (drag, keyboard reorder, add, duplicate, delete with undo) and the
 * Media Library picker. One script so every field group behaves the same.
 *
 * Loads on post edit screens only, on top of the sortable script WordPress
 * already ships. No library is added.
 */

if ( ! defined( 'ABSPATH' ) ) {
	return;
}

add_action(
	'admin_enqueue_scripts',
	function ( $hook ) {
		if ( 'post.php' !== $hook && 'post-new.php' !== $hook ) {
			return;
		}

		wp_enqueue_media();

		wp_register_script( 'larkline-fields', '', array( 'jquery', 'jquery-ui-sortable' ), '1.0.0', true );
		wp_enqueue_script( 'larkline-fields' );
		wp_add_inline_script( 'larkline-fields', larkline_fields_admin_js() );
	}
);

/**
 * The script itself.
 *
 * @return string
 */
function larkline_fields_admin_js() {
	return <<<'JS'
( function ( $ ) {
	"use strict";

	/* Renumber every row so the name attributes stay a clean 0..n list. */
	function renumber( repeater ) {
		var base = repeater.getAttribute( "data-name" );
		var rows = repeater.querySelectorAll( ".larkline-repeater__row" );

		Array.prototype.forEach.call( rows, function ( row, index ) {
			Array.prototype.forEach.call( row.querySelectorAll( "[data-field]" ), function ( input ) {
				input.name = base + "[" + index + "][" + input.getAttribute( "data-field" ) + "]";
			} );

			var up = row.querySelector( "[data-move='up']" );
			var down = row.querySelector( "[data-move='down']" );
			if ( up ) { up.disabled = index === 0; }
			if ( down ) { down.disabled = index === rows.length - 1; }
		} );

		var empty = repeater.querySelector( ".larkline-empty" );
		if ( empty ) { empty.hidden = rows.length > 0; }

		var max = parseInt( repeater.getAttribute( "data-max" ) || "0", 10 );
		var add = repeater.querySelector( "[data-repeater-add]" );
		if ( add && max ) { add.disabled = rows.length >= max; }
	}

	function newRow( repeater ) {
		var template = repeater.querySelector( "[data-repeater-template]" );
		var holder = document.createElement( "div" );
		holder.innerHTML = template.innerHTML;
		return holder.firstElementChild;
	}

	function setThumb( row, attachmentId, url ) {
		var input = row.querySelector( "[data-field='image']" );
		var thumb = row.querySelector( ".larkline-thumb" );
		if ( input ) { input.value = attachmentId || ""; }
		if ( ! thumb ) { return; }
		thumb.innerHTML = "";
		if ( url ) {
			var img = document.createElement( "img" );
			img.src = url;
			img.alt = "";
			thumb.appendChild( img );
		} else {
			thumb.textContent = thumb.getAttribute( "data-empty" ) || "";
		}
	}

	$( document ).on( "click", "[data-repeater-add]", function ( e ) {
		e.preventDefault();
		var repeater = this.closest( ".larkline-repeater" );
		var list = repeater.querySelector( ".larkline-repeater__list" );
		list.appendChild( newRow( repeater ) );
		renumber( repeater );
	} );

	$( document ).on( "click", "[data-repeater-duplicate]", function ( e ) {
		e.preventDefault();
		var row = this.closest( ".larkline-repeater__row" );
		var repeater = this.closest( ".larkline-repeater" );
		var copy = row.cloneNode( true );
		row.parentNode.insertBefore( copy, row.nextSibling );
		renumber( repeater );
	} );

	/* Deleting is undoable, so a mis-click never costs a row. */
	$( document ).on( "click", "[data-repeater-remove]", function ( e ) {
		e.preventDefault();
		var row = this.closest( ".larkline-repeater__row" );
		var repeater = this.closest( ".larkline-repeater" );
		var list = row.parentNode;
		var next = row.nextSibling;
		var undo = repeater.querySelector( "[data-repeater-undo]" );

		list.removeChild( row );
		renumber( repeater );

		if ( ! undo ) { return; }
		undo.hidden = false;
		undo.onclick = function ( event ) {
			event.preventDefault();
			list.insertBefore( row, next );
			renumber( repeater );
			undo.hidden = true;
		};
		window.clearTimeout( undo.timer );
		undo.timer = window.setTimeout( function () { undo.hidden = true; }, 10000 );
	} );

	$( document ).on( "click", "[data-move]", function ( e ) {
		e.preventDefault();
		var row = this.closest( ".larkline-repeater__row" );
		var repeater = this.closest( ".larkline-repeater" );
		var up = this.getAttribute( "data-move" ) === "up";
		var sibling = up ? row.previousElementSibling : row.nextElementSibling;
		if ( ! sibling ) { return; }
		row.parentNode.insertBefore( up ? row : sibling, up ? sibling : row );
		renumber( repeater );
		this.focus();
	} );

	/* One Media Library picker for every image field on the screen. */
	$( document ).on( "click", "[data-media-choose]", function ( e ) {
		e.preventDefault();
		var row = this.closest( ".larkline-repeater__row" ) || this.closest( ".larkline-field" );
		var frame = wp.media( {
			title: this.getAttribute( "data-title" ) || "Choose image",
			button: { text: this.getAttribute( "data-button" ) || "Use image" },
			library: { type: "image" },
			multiple: false
		} );

		frame.on( "select", function () {
			var image = frame.state().get( "selection" ).first().toJSON();
			var sizes = image.sizes || {};
			var preview = ( sizes.thumbnail || sizes.medium || image );
			setThumb( row, image.id, preview.url );
		} );

		frame.open();
	} );

	$( document ).on( "click", "[data-media-remove]", function ( e ) {
		e.preventDefault();
		var row = this.closest( ".larkline-repeater__row" ) || this.closest( ".larkline-field" );
		setThumb( row, "", "" );
	} );

	$( function () {
		Array.prototype.forEach.call( document.querySelectorAll( ".larkline-repeater" ), function ( repeater ) {
			$( repeater ).find( ".larkline-repeater__list" ).sortable( {
				handle: ".larkline-handle",
				placeholder: "larkline-repeater__placeholder",
				forcePlaceholderSize: true,
				start: function ( e, ui ) { ui.item.addClass( "larkline-is-dragging" ); },
				stop: function ( e, ui ) {
					ui.item.removeClass( "larkline-is-dragging" );
					renumber( repeater );
				}
			} );

			renumber( repeater );
		} );
	} );
} )( jQuery );
JS;
}
