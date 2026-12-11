/**
 * Microtec Engineering — My account dropdown on the header account icon.
 *
 * functions.php prints the menu (#mt-acct-dd) in the footer; this moves it under the account
 * icon widget (.mt-header-icon) and opens it on hover / keyboard focus, or on tap on touch
 * screens (the first tap opens the menu instead of following the icon link). Without this
 * script the icon is a plain link to My account, as before.
 */
( function () {
	'use strict';

	var dd = document.getElementById( 'mt-acct-dd' );
	if ( ! dd || document.body.classList.contains( 'elementor-editor-active' ) ) return;

	var icons = Array.prototype.filter.call( document.querySelectorAll( '.mt-header-icon' ), function ( el ) {
		return el.querySelector( 'a[href*="my-account"]' );
	} );
	if ( ! icons.length ) return;

	var widget = icons[ 0 ];
	var link = widget.querySelector( 'a' );
	var touch = window.matchMedia && window.matchMedia( '(hover: none)' ).matches;
	var timer;

	widget.classList.add( 'mt-has-dd' );
	widget.appendChild( dd );
	dd.hidden = false;
	link.setAttribute( 'aria-haspopup', 'true' );
	link.setAttribute( 'aria-expanded', 'false' );

	// Point the little arrow at the icon, wherever the panel sits (centred on desktop, full width
	// on phones).
	function placeArrow() {
		var panel = dd.firstElementChild;
		var i = link.getBoundingClientRect();
		var p = panel.getBoundingClientRect();
		panel.style.setProperty( '--mt-dd-arrow', Math.round( i.left + i.width / 2 - p.left ) + 'px' );
	}
	function open() {
		clearTimeout( timer );
		if ( widget.classList.contains( 'is-open' ) ) return;
		widget.classList.add( 'is-open' );
		link.setAttribute( 'aria-expanded', 'true' );
		placeArrow();
	}
	function close() {
		clearTimeout( timer );
		widget.classList.remove( 'is-open' );
		link.setAttribute( 'aria-expanded', 'false' );
	}

	if ( ! touch ) {
		widget.addEventListener( 'mouseenter', open );
		widget.addEventListener( 'mouseleave', function () { timer = setTimeout( close, 180 ); } );
		// Keyboard. (Not on touch screens: a tap focuses the link just before its click.)
		widget.addEventListener( 'focusin', open );
	}
	widget.addEventListener( 'focusout', function ( e ) {
		if ( ! widget.contains( e.relatedTarget ) ) close();
	} );
	link.addEventListener( 'click', function ( e ) {
		if ( touch && ! widget.classList.contains( 'is-open' ) ) {
			e.preventDefault();
			open();
		} else if ( touch ) {
			e.preventDefault();
			close();
		}
	} );
	document.addEventListener( 'click', function ( e ) {
		if ( ! widget.contains( e.target ) ) close();
	} );
	document.addEventListener( 'keydown', function ( e ) {
		if ( 'Escape' === e.key && widget.classList.contains( 'is-open' ) ) {
			close();
			link.focus();
		}
	} );
	window.addEventListener( 'resize', function () {
		if ( widget.classList.contains( 'is-open' ) ) placeArrow();
	} );
}() );

/**
 * Account features: claim form (show the chosen order's items), quote print button and
 * confirm-before-decline, and the cart's "Request a quote" box moved under the checkout button.
 */
( function () {
	'use strict';

	// Resolution Centre: only the chosen order's items are shown and sent.
	var sel = document.getElementById( 'mtc-order' );
	if ( sel ) {
		var groups = document.querySelectorAll( '.mtf-items' );
		var sync = function () {
			Array.prototype.forEach.call( groups, function ( g ) {
				var on = g.getAttribute( 'data-order' ) === sel.value;
				g.hidden = ! on;
				Array.prototype.forEach.call( g.querySelectorAll( 'input' ), function ( i ) { i.disabled = ! on; } );
			} );
		};
		sel.addEventListener( 'change', sync );
		sync();
	}

	document.addEventListener( 'click', function ( e ) {
		if ( e.target.closest && e.target.closest( '.mtf-print' ) ) window.print();
	} );
	document.addEventListener( 'submit', function ( e ) {
		var f = e.target;
		if ( f.classList && f.classList.contains( 'mtf-confirm' ) && ! window.confirm( f.getAttribute( 'data-confirm' ) || 'Are you sure?' ) ) e.preventDefault();
	} );

	// Cart: the block renders after page load; put the quote box under "Proceed to checkout",
	// and hide it if the cart is emptied.
	var box = document.getElementById( 'mtf-quote-box' );
	if ( box ) {
		var place = function () {
			var submit = document.querySelector( '.wc-block-cart__submit-container' );
			var empty = document.querySelector( '.wp-block-woocommerce-empty-cart-block' );
			if ( empty && empty.offsetParent !== null ) { box.hidden = true; return false; }
			box.hidden = false;
			if ( submit && submit.parentNode && box.previousElementSibling !== submit ) {
				submit.parentNode.insertBefore( box, submit.nextSibling );
			} else if ( ! submit && ! document.body.contains( box ) ) {
				document.querySelector( '.wp-block-woocommerce-cart' ).insertAdjacentElement( 'afterend', box );
			}
		};
		place();
		// The cart re-renders when quantities change; keep the box in place.
		if ( window.MutationObserver ) {
			var queued = false;
			new MutationObserver( function () {
				if ( queued ) return;
				queued = true;
				window.requestAnimationFrame( function () { queued = false; place(); } );
			} ).observe( document.body, { childList: true, subtree: true } );
		}
	}
}() );
