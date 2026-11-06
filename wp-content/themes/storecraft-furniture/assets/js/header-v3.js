( function () {
	'use strict';

	document.addEventListener( 'DOMContentLoaded', function () {
		document.querySelectorAll( '.hbs-h3-help' ).forEach( function ( help ) {
			var toggle = help.querySelector( '.hbs-h3-help__toggle' );
			var menu = help.querySelector( '.hbs-h3-help__dropdown' );

			if ( ! toggle || ! menu ) {
				return;
			}

			toggle.addEventListener( 'click', function () {
				var isOpen = toggle.getAttribute( 'aria-expanded' ) === 'true';
				toggle.setAttribute( 'aria-expanded', isOpen ? 'false' : 'true' );
				menu.hidden = isOpen;
			} );

			document.addEventListener( 'click', function ( event ) {
				if ( ! help.contains( event.target ) ) {
					toggle.setAttribute( 'aria-expanded', 'false' );
					menu.hidden = true;
				}
			} );
		} );
	} );
} )();
