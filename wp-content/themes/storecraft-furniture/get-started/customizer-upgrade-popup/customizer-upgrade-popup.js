/**
 * Customizer Upgrade popup — session-scoped dismiss.
 * Close + refresh in same tab: stays hidden.
 * Close Customizer tab and reopen: shows again.
 */
( function () {
	'use strict';

	var data = window.hudaCupData || {};
	var storageKey = data.storageKey || 'huda_cup_dismissed';

	function isDismissed() {
		try {
			return window.sessionStorage.getItem( storageKey ) === '1';
		} catch ( e ) {
			return false;
		}
	}

	function setDismissed() {
		try {
			window.sessionStorage.setItem( storageKey, '1' );
		} catch ( e ) {
			// Ignore private-mode / blocked storage.
		}
	}

	function show( overlay ) {
		overlay.hidden = false;
		overlay.setAttribute( 'aria-hidden', 'false' );
		document.documentElement.classList.add( 'huda-cup-open' );
	}

	function hide( overlay ) {
		overlay.hidden = true;
		overlay.setAttribute( 'aria-hidden', 'true' );
		document.documentElement.classList.remove( 'huda-cup-open' );
		setDismissed();
	}

	function init() {
		var overlay = document.getElementById( 'huda-cup-overlay' );
		if ( ! overlay || isDismissed() ) {
			return;
		}

		var closeBtn = overlay.querySelector( '.huda-cup-close' );
		var dialog = overlay.querySelector( '.huda-cup-dialog' );

		show( overlay );

		if ( closeBtn ) {
			closeBtn.addEventListener( 'click', function () {
				hide( overlay );
			} );
		}

		overlay.addEventListener( 'click', function ( event ) {
			if ( event.target === overlay ) {
				hide( overlay );
			}
		} );

		if ( dialog ) {
			dialog.addEventListener( 'click', function ( event ) {
				event.stopPropagation();
			} );
		}

		document.addEventListener( 'keydown', function onKey( event ) {
			if ( event.key === 'Escape' && ! overlay.hidden ) {
				hide( overlay );
				document.removeEventListener( 'keydown', onKey );
			}
		} );
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
} )();
