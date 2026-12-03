/**
 * The rooms list on the property editor.
 *
 * Add, duplicate-free delete with one undo, reorder with the keyboard, and
 * the WordPress Media Library for each room photo. Plain JavaScript; the
 * media modal is the one WordPress already ships.
 */
( function () {
	'use strict';

	var repeater = document.querySelector( '[data-room-repeater]' );

	if ( ! repeater ) {
		return;
	}

	var rows     = repeater.querySelector( '[data-room-rows]' );
	var empty    = repeater.querySelector( '[data-room-empty]' );
	var undoBtn  = repeater.querySelector( '[data-room-undo]' );
	var template = repeater.querySelector( '[data-room-template]' );
	var base     = repeater.getAttribute( 'data-name' );
	var max      = parseInt( repeater.getAttribute( 'data-max' ), 10 ) || 20;
	var lastGone = null;

	/* Keep the name attributes a clean 0..n list, whatever happened to the rows. */
	function renumber() {
		var all = rows.querySelectorAll( '.room-row' );

		Array.prototype.forEach.call( all, function ( row, index ) {
			Array.prototype.forEach.call( row.querySelectorAll( '[data-room-field]' ), function ( input ) {
				input.name = base + '[' + index + '][' + input.getAttribute( 'data-room-field' ) + ']';
			} );

			var up   = row.querySelector( '[data-room-move="up"]' );
			var down = row.querySelector( '[data-room-move="down"]' );

			if ( up ) {
				up.disabled = index === 0;
			}

			if ( down ) {
				down.disabled = index === all.length - 1;
			}
		} );

		if ( empty ) {
			empty.hidden = all.length > 0;
		}

		var add = repeater.querySelector( '[data-room-add]' );

		if ( add ) {
			add.disabled = all.length >= max;
		}
	}

	function setPhoto( row, id, url ) {
		var input = row.querySelector( '[data-room-field="image"]' );
		var thumb = row.querySelector( '[data-room-thumb]' );

		if ( input ) {
			input.value = id ? id : '';
		}

		if ( ! thumb ) {
			return;
		}

		if ( url ) {
			thumb.innerHTML = '';
			var img = document.createElement( 'img' );
			img.src = url;
			img.alt = '';
			thumb.appendChild( img );
		} else {
			thumb.textContent = thumb.getAttribute( 'data-empty' ) || 'No photo';
		}
	}

	repeater.addEventListener( 'click', function ( event ) {
		var target = event.target.closest( 'button' );

		if ( ! target || ! repeater.contains( target ) ) {
			return;
		}

		var row = target.closest( '.room-row' );

		if ( target.hasAttribute( 'data-room-add' ) ) {
			event.preventDefault();

			if ( rows.querySelectorAll( '.room-row' ).length >= max ) {
				return;
			}

			var blank = template.content.querySelector( '.room-row' );

			if ( ! blank ) {
				return;
			}

			/* renumber() writes every name from its row position, so the
			   placeholder index in the template never has to be patched. */
			var fresh = blank.cloneNode( true );
			rows.appendChild( fresh );
			renumber();

			var first = fresh.querySelector( 'input[type="text"]' );

			if ( first ) {
				first.focus();
			}

			return;
		}

		if ( target.hasAttribute( 'data-room-undo' ) ) {
			event.preventDefault();

			if ( lastGone ) {
				if ( lastGone.next && lastGone.next.parentNode === rows ) {
					rows.insertBefore( lastGone.row, lastGone.next );
				} else {
					rows.appendChild( lastGone.row );
				}

				lastGone = null;
				undoBtn.hidden = true;
				renumber();
			}

			return;
		}

		if ( ! row ) {
			return;
		}

		if ( target.hasAttribute( 'data-room-remove' ) ) {
			event.preventDefault();
			lastGone = { row: row, next: row.nextElementSibling };
			row.remove();

			if ( undoBtn ) {
				undoBtn.hidden = false;
			}

			renumber();
			return;
		}

		if ( target.hasAttribute( 'data-room-move' ) ) {
			event.preventDefault();
			var up      = 'up' === target.getAttribute( 'data-room-move' );
			var sibling = up ? row.previousElementSibling : row.nextElementSibling;

			if ( ! sibling ) {
				return;
			}

			rows.insertBefore( up ? row : sibling, up ? sibling : row );
			renumber();
			target.focus();
			return;
		}

		if ( target.hasAttribute( 'data-room-clear' ) ) {
			event.preventDefault();
			setPhoto( row, '', '' );
			return;
		}

		if ( target.hasAttribute( 'data-room-choose' ) ) {
			event.preventDefault();

			if ( ! window.wp || ! window.wp.media ) {
				return;
			}

			var frame = window.wp.media( {
				title: ( window.larklineEditor && window.larklineEditor.chooseTitle ) || 'Choose a room photo',
				button: { text: ( window.larklineEditor && window.larklineEditor.chooseButton ) || 'Use photo' },
				library: { type: 'image' },
				multiple: false
			} );

			frame.on( 'select', function () {
				var image = frame.state().get( 'selection' ).first().toJSON();
				var sizes = image.sizes || {};
				var small = sizes.thumbnail || sizes.medium || image;
				setPhoto( row, image.id, small.url );
			} );

			frame.open();
		}
	} );

	renumber();
} )();
