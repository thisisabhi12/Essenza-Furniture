( function () {
	'use strict';

	function initCarousel( root ) {
		if ( ! root ) {
			return;
		}

		var track = root.querySelector( '[class*="__track"]' );
		var prev = root.querySelector( '[class*="__arrow--prev"]' );
		var next = root.querySelector( '[class*="__arrow--next"]' );

		if ( ! track || ! prev || ! next ) {
			return;
		}

		var index = 0;

		function getSlides() {
			return track.children;
		}

		function getStep() {
			var slide = getSlides()[0];
			if ( ! slide ) {
				return root.clientWidth;
			}

			var styles = window.getComputedStyle( track );
			var gap = parseFloat( styles.columnGap || styles.gap || '0' ) || 0;

			return slide.getBoundingClientRect().width + gap;
		}

		function getMaxIndex() {
			var viewport = track.parentElement;
			if ( ! viewport ) {
				return 0;
			}

			var slideCount = getSlides().length;
			if ( slideCount <= 1 ) {
				return 0;
			}

			var visible = viewport.clientWidth;
			var total = track.scrollWidth;
			var max = Math.ceil( ( total - visible ) / getStep() );

			return Math.max( 0, max );
		}

		function update() {
			var maxIndex = getMaxIndex();
			index = Math.min( index, maxIndex );
			track.style.transform = 'translateX(' + ( -index * getStep() ) + 'px)';
			prev.disabled = index <= 0;
			next.disabled = index >= maxIndex;
		}

		prev.addEventListener( 'click', function () {
			index = Math.max( 0, index - 1 );
			update();
		} );

		next.addEventListener( 'click', function () {
			index = Math.min( getMaxIndex(), index + 1 );
			update();
		} );

		window.addEventListener( 'resize', update );

		if ( 'ResizeObserver' in window && track.parentElement ) {
			var observer = new ResizeObserver( update );
			observer.observe( track.parentElement );
		}

		update();
	}

	document.addEventListener( 'DOMContentLoaded', function () {
		document.querySelectorAll( '[data-hbs-carousel]' ).forEach( initCarousel );
	} );
} )();
