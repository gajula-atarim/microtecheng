/**
 * Microtec Engineering — Metres box on product listings (products sold by the metre).
 *
 * functions.php puts a number box before the listing's Add to cart button. This adds the
 * − / + buttons and keeps the button's quantity in step with the box, for both WooCommerce's
 * no-reload add to cart (data-quantity) and the plain link fallback (?add-to-cart=…&quantity=…).
 */
( function () {
	'use strict';

	function init( box ) {
		var input = box.querySelector( 'input.qty' );
		var btn = box.querySelector( '.add_to_cart_button' );
		var pill = box.querySelector( '.mt-qty' );
		if ( ! input || ! btn || box.getAttribute( 'data-mt-ready' ) ) return;
		box.setAttribute( 'data-mt-ready', '1' );

		var min = parseInt( input.min, 10 ) || 1;
		var max = parseInt( input.max, 10 ) || Infinity;

		function value() {
			var v = parseInt( input.value, 10 );
			return isNaN( v ) ? min : Math.min( max, Math.max( min, v ) );
		}
		function sync() {
			var v = value();
			btn.setAttribute( 'data-quantity', v );
			if ( window.jQuery ) window.jQuery( btn ).data( 'quantity', v ); // WooCommerce reads jQuery's cached copy
			var href = btn.getAttribute( 'href' );
			if ( href && /[?&]add-to-cart=/.test( href ) ) {
				btn.setAttribute( 'href', href.replace( /([?&])quantity=\d+&?/, '$1' ).replace( /[?&]$/, '' ) + '&quantity=' + v );
			}
			btn.setAttribute( 'aria-label', 'Add ' + v + ' m to your cart' );
		}

		[ [ -1, '−', 'Fewer metres' ], [ 1, '+', 'More metres' ] ].forEach( function ( b ) {
			var el = document.createElement( 'button' );
			el.type = 'button';
			el.className = 'mt-qty-btn ' + ( b[ 0 ] < 0 ? 'mt-qty-minus' : 'mt-qty-plus' );
			el.textContent = b[ 1 ];
			el.setAttribute( 'aria-label', b[ 2 ] );
			el.addEventListener( 'click', function () {
				input.value = Math.min( max, Math.max( min, value() + b[ 0 ] ) );
				sync();
			} );
			if ( b[ 0 ] < 0 ) pill.insertBefore( el, input ); else pill.appendChild( el );
		} );

		input.addEventListener( 'input', sync );
		input.addEventListener( 'change', function () { input.value = value(); sync(); } );
		input.addEventListener( 'keydown', function ( e ) {
			if ( 'Enter' === e.key ) { e.preventDefault(); input.value = value(); sync(); btn.click(); }
		} );
		sync();
	}

	function run() {
		[].forEach.call( document.querySelectorAll( '.mt-loop-buy' ), init );
	}
	if ( document.readyState === 'loading' ) document.addEventListener( 'DOMContentLoaded', run ); else run();
} )();
