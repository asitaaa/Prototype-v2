/* Agent Manager: the create-user dialog beside the linked-user dropdown. */
( function () {
	'use strict';

	var settings = window.agmgrSettings || {};

	function ready( fn ) {
		if ( 'loading' === document.readyState ) {
			document.addEventListener( 'DOMContentLoaded', fn );
		} else {
			fn();
		}
	}

	ready( function () {
		var dialog = document.getElementById( 'agmgr-user-dialog' );
		var open = document.getElementById( 'agmgr-new-user' );
		var select = document.getElementById( 'agmgr-user-id' );
		var form = document.getElementById( 'agmgr-link-form' );

		if ( ! dialog || ! open || ! select || ! form ) {
			return;
		}

		var submit = dialog.querySelector( '[data-agmgr-create]' );
		var error = dialog.querySelector( '[data-agmgr-error]' );

		function show() {
			if ( error ) {
				error.textContent = '';
				error.hidden = true;
			}
			if ( dialog.showModal ) {
				dialog.showModal();
			} else {
				dialog.setAttribute( 'open', 'open' );
			}
		}

		function hide() {
			if ( dialog.close ) {
				dialog.close();
			} else {
				dialog.removeAttribute( 'open' );
			}
		}

		function fail( message ) {
			if ( ! error ) {
				window.alert( message );
				return;
			}
			error.textContent = message;
			error.hidden = false;
		}

		open.addEventListener( 'click', function ( event ) {
			event.preventDefault();
			show();
		} );

		dialog.addEventListener( 'click', function ( event ) {
			if ( event.target.hasAttribute( 'data-agmgr-close' ) ) {
				event.preventDefault();
				hide();
			}
		} );

		submit.addEventListener( 'click', function ( event ) {
			event.preventDefault();

			var body = new window.FormData();
			body.append( 'action', 'agmgr_create_user' );
			body.append( 'nonce', settings.nonce || '' );
			body.append( 'login', dialog.querySelector( '#agmgr-new-login' ).value );
			body.append( 'email', dialog.querySelector( '#agmgr-new-email' ).value );
			body.append( 'password', dialog.querySelector( '#agmgr-new-password' ).value );
			body.append( 'display_name', settings.agentName || '' );
			body.append( 'agent_id', settings.agentId || 0 );

			var force = dialog.querySelector( '#agmgr-new-force' );
			body.append( 'force_reset', force && force.checked ? '1' : '0' );

			submit.disabled = true;

			window.fetch( settings.ajaxUrl, {
				method: 'POST',
				credentials: 'same-origin',
				body: body
			} ).then( function ( response ) {
				return response.json();
			} ).then( function ( result ) {
				submit.disabled = false;

				if ( ! result || ! result.success ) {
					fail( ( result && result.data && result.data.message ) || settings.genericError );
					return;
				}

				// Put the new user in the dropdown, select it, and link it.
				var option = document.createElement( 'option' );
				option.value = result.data.id;
				option.textContent = result.data.label;
				select.appendChild( option );
				select.value = String( result.data.id );

				hide();
				form.submit();
			} ).catch( function () {
				submit.disabled = false;
				fail( settings.genericError );
			} );
		} );
	} );
}() );
