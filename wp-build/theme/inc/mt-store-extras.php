<?php
/**
 * Microtec Engineering — store features carried over from the old site.
 *
 * - Track order: guests look up an order by its number and billing email on the Track order
 *   page (WooCommerce's own [woocommerce_order_tracking] form), styled like the account pages.
 *   The page id is kept in the option mt_track_page.
 * - Wishlist in the account: for logged-in customers the wishlist is saved to their account
 *   (user meta _mt_wishlist), so it follows them to any device. mt-product.js merges what is
 *   in the browser with the account list and saves changes through ?wc-ajax=mt_wishlist_save.
 * - Notify me when back in stock: out-of-stock products take an email address (product meta
 *   _mt_stock_notify, email => time). When the product comes back in stock each address gets
 *   one email, sent in batches by the Action Scheduler, and the list is cleared.
 *
 * Needs mt-account-features.php (mtf_mail, mtf_button, mtf_back), loaded before this file.
 */

defined( 'ABSPATH' ) || exit;

/* =========================================================================================
 * Track order
 * ========================================================================================= */

function mt_track_page_id() {
	$id = (int) get_option( 'mt_track_page' );
	return ( $id && 'publish' === get_post_status( $id ) ) ? $id : 0;
}

function mt_track_url() {
	$id = mt_track_page_id();
	return $id ? get_permalink( $id ) : wc_get_account_endpoint_url( 'orders' );
}

function mt_is_track_page() {
	$id = mt_track_page_id();
	return $id && is_page( $id );
}

// Same look as the account pages: grey band, cards, form fields.
add_filter( 'body_class', function ( $classes ) {
	if ( mt_is_track_page() ) {
		$classes[] = 'woocommerce-account';
		$classes[] = 'mt-track';
	}
	return $classes;
} );

add_filter( 'hello_elementor_page_title', function ( $show ) {
	return mt_is_track_page() ? false : $show;
} );

// Breadcrumb, heading and a short intro above the form.
add_filter( 'the_content', function ( $content ) {
	if ( ! mt_is_track_page() || ! in_the_loop() || ! is_main_query() ) {
		return $content;
	}
	$head = '<div class="mt-acct-head"><nav class="mt-acct-crumbs" aria-label="Breadcrumb"><a href="' . esc_url( home_url( '/' ) ) . '">Home</a> / <b>Track order</b></nav>'
		. '<h1 class="mt-acct-title">Track order</h1></div>';
	if ( is_user_logged_in() ) {
		$head .= '<p class="mt-track-alt">You&rsquo;re logged in: all your orders are under <a href="' . esc_url( wc_get_account_endpoint_url( 'orders' ) ) . '">My account &rsaquo; Orders</a>.</p>';
	} else {
		$head .= '<p class="mt-track-alt">Have an account? <a href="' . esc_url( wc_get_page_permalink( 'myaccount' ) ) . '">Log in</a> to see all your orders.</p>';
	}
	return $head . $content;
}, 20 );

// WooCommerce's intro line, in the site's words.
add_filter( 'gettext', function ( $text, $original, $domain ) {
	if ( 'woocommerce' === $domain && 0 === strpos( $original, 'To track your order please enter your Order ID' ) ) {
		return 'Enter your order number and the email address you used at checkout. Your order number is in your order confirmation email.';
	}
	return $text;
}, 10, 3 );

// Log in page: a way in for customers who checked out without an account.
add_action( 'woocommerce_login_form_end', function () {
	if ( is_account_page() && mt_track_page_id() ) {
		echo '<p class="mt-acct-sub mt-track-link">Ordered without an account? <a href="' . esc_url( mt_track_url() ) . '">Track your order</a></p>';
	}
} );

/* =========================================================================================
 * Wishlist saved to the account
 * ========================================================================================= */

function mtw_get( $user_id ) {
	$list = get_user_meta( $user_id, '_mt_wishlist', true );
	return is_array( $list ) ? array_values( array_unique( array_filter( array_map( 'absint', $list ) ) ) ) : [];
}

// Hand the account's list to mt-product.js (product pages and the wishlist page).
add_action( 'wp_enqueue_scripts', function () {
	if ( ! wp_script_is( 'microtec-product', 'enqueued' ) ) {
		return;
	}
	$acct = is_user_logged_in()
		? [
			'saved' => mtw_get( get_current_user_id() ),
			'save'  => WC_AJAX::get_endpoint( 'mt_wishlist_save' ),
			'nonce' => wp_create_nonce( 'mt_wishlist' ),
		]
		: false;
	wp_add_inline_script( 'microtec-product', 'window.mtProduct = window.mtProduct || {}; window.mtProduct.account = ' . wp_json_encode( $acct ) . ';', 'before' );
}, 31 );

add_action( 'wc_ajax_mt_wishlist_save', function () {
	if ( ! is_user_logged_in() || ! check_ajax_referer( 'mt_wishlist', 'nonce', false ) ) {
		wp_send_json_error( null, 403 );
	}
	$raw = isset( $_POST['ids'] ) ? sanitize_text_field( wp_unslash( $_POST['ids'] ) ) : '';
	$ids = array_slice( array_values( array_unique( array_filter( array_map( 'absint', explode( ',', $raw ) ) ) ) ), 0, 200 );
	$ids = array_values( array_filter( $ids, function ( $id ) {
		return 'product' === get_post_type( $id );
	} ) );
	update_user_meta( get_current_user_id(), '_mt_wishlist', $ids );
	wp_send_json_success( [ 'ids' => $ids ] );
} );

/* =========================================================================================
 * Notify me when back in stock
 * ========================================================================================= */

function mtn_list( $product_id ) {
	$list = get_post_meta( $product_id, '_mt_stock_notify', true );
	return is_array( $list ) ? $list : [];
}

// Out-of-stock products only. "Call for price" products already offer a quote instead.
function mtn_applies( $product ) {
	return $product && ! $product->is_in_stock() && ( '' !== $product->get_price() || $product->is_type( 'variable' ) );
}

add_action( 'woocommerce_single_product_summary', function () {
	global $product;
	if ( ! mtn_applies( $product ) ) {
		return;
	}
	$email = is_user_logged_in() ? wp_get_current_user()->user_email : '';
	$on    = $email && isset( mtn_list( $product->get_id() )[ strtolower( $email ) ] );
	echo '<div class="mtn-box" id="mt-notify"><h3 class="mtf-quote-title">Notify me when back in stock</h3>';
	if ( $on ) {
		echo '<p class="mtn-on">We&rsquo;ll email <b>' . esc_html( $email ) . '</b> as soon as it&rsquo;s back in stock.</p>';
	} else {
		echo '<form method="post" class="mtf-quote-form mtn-form" action="' . esc_url( get_permalink( $product->get_id() ) ) . '#mt-notify">';
		wp_nonce_field( 'mtn_' . $product->get_id(), 'mtn_nonce' );
		echo '<input type="hidden" name="mtn_action" value="notify"><input type="hidden" name="product_id" value="' . (int) $product->get_id() . '">';
		echo '<span class="mtn-hp" aria-hidden="true"><label for="mtn-website">Leave this empty</label><input type="text" id="mtn-website" name="mtn_website" value="" tabindex="-1" autocomplete="off"></span>';
		echo '<label class="screen-reader-text" for="mtn-email">Email address</label><input type="email" id="mtn-email" class="mtn-email" name="mtn_email" required autocomplete="email" placeholder="Your email address" value="' . esc_attr( $email ) . '">';
		echo '<button type="submit" class="mtf-btn">Notify me</button></form>';
		echo '<p class="mtf-help">We&rsquo;ll send one email when it&rsquo;s back, and won&rsquo;t use your address for anything else. Need it sooner? Call 03 9792 2243.</p>';
	}
	echo '</div>';
}, 31 );

add_action( 'wp_loaded', function () {
	if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) || 'notify' !== ( $_POST['mtn_action'] ?? '' ) || ! function_exists( 'wc_get_product' ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
		return;
	}
	$pid     = absint( $_POST['product_id'] ?? 0 ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
	$product = $pid ? wc_get_product( $pid ) : null;
	if ( ! $product || $product->get_parent_id() || 'publish' !== get_post_status( $pid ) ) {
		return;
	}
	$back = get_permalink( $pid ) . '#mt-notify';
	if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['mtn_nonce'] ?? '' ) ), 'mtn_' . $pid ) ) {
		mtf_back( $back, 'That form has expired. Please try again.', 'error' );
	}
	$email = strtolower( sanitize_email( wp_unslash( $_POST['mtn_email'] ?? '' ) ) );
	// Bots fill the hidden field: thank them and store nothing.
	if ( '' !== trim( (string) wp_unslash( $_POST['mtn_website'] ?? '' ) ) ) {
		mtf_back( $back, 'Thanks. We&rsquo;ll email you when it&rsquo;s back in stock.' );
	}
	if ( ! is_email( $email ) ) {
		mtf_back( $back, 'Please enter a valid email address.', 'error' );
	}
	if ( $product->is_in_stock() ) {
		mtf_back( $back, 'Good news: this product is in stock now.' );
	}
	// At most 10 requests an hour from one visitor address (also behind a proxy or CDN).
	$addr = class_exists( 'WC_Geolocation' ) ? WC_Geolocation::get_ip_address() : (string) ( $_SERVER['REMOTE_ADDR'] ?? '' );
	$ip   = 'mtn_' . md5( (string) $addr );
	$hit  = (int) get_transient( $ip );
	if ( $hit >= 10 ) {
		mtf_back( $back, 'Too many requests. Please try again later, or call 03 9792 2243.', 'error' );
	}
	set_transient( $ip, $hit + 1, HOUR_IN_SECONDS );
	$list = mtn_list( $pid );
	if ( ! isset( $list[ $email ] ) ) {
		if ( count( $list ) >= 500 ) {
			mtf_back( $back, 'Sorry, we couldn&rsquo;t add you to the list. Please call 03 9792 2243.', 'error' );
		}
		$list[ $email ] = time();
		update_post_meta( $pid, '_mt_stock_notify', $list );
	}
	mtf_back( $back, 'Thanks. We&rsquo;ll email ' . esc_html( $email ) . ' when ' . esc_html( $product->get_name() ) . ' is back in stock.' );
}, 20 );

// Back in stock: queue the emails, once per product.
function mtn_queue( $product_id ) {
	$product_id = (int) $product_id;
	if ( ! $product_id || ! mtn_list( $product_id ) ) {
		return;
	}
	if ( function_exists( 'as_enqueue_async_action' ) ) {
		if ( ! function_exists( 'as_has_scheduled_action' ) || ! as_has_scheduled_action( 'mtn_send', [ $product_id ], 'microtec' ) ) {
			as_enqueue_async_action( 'mtn_send', [ $product_id ], 'microtec' );
		}
	} else {
		do_action( 'mtn_send', $product_id );
	}
}
add_action( 'woocommerce_product_set_stock_status', function ( $product_id, $status ) {
	if ( 'instock' === $status ) {
		mtn_queue( $product_id );
	}
}, 10, 2 );
// An option of a variable product coming back: the list is kept on the parent product.
add_action( 'woocommerce_variation_set_stock_status', function ( $variation_id, $status, $variation = null ) {
	if ( 'instock' !== $status ) {
		return;
	}
	$parent = $variation instanceof WC_Product ? $variation->get_parent_id() : wp_get_post_parent_id( $variation_id );
	if ( $parent ) {
		mtn_queue( $parent );
	}
}, 10, 3 );

// Sends up to 40 emails a run; queues another run for the rest.
add_action( 'mtn_send', function ( $product_id ) {
	$product = wc_get_product( $product_id );
	$list    = mtn_list( $product_id );
	if ( ! $product || ! $list ) {
		return;
	}
	// A variable product's own status can lag behind its options, so look at the options too.
	$back = $product->is_in_stock();
	if ( ! $back && $product->is_type( 'variable' ) ) {
		foreach ( $product->get_children() as $child_id ) {
			$child = wc_get_product( $child_id );
			if ( $child && $child->is_in_stock() ) {
				$back = true;
				break;
			}
		}
	}
	if ( ! $back ) {
		return;
	}
	$batch = array_slice( $list, 0, 40, true );
	$url   = get_permalink( $product_id );
	foreach ( array_keys( $batch ) as $email ) {
		mtf_mail(
			$email,
			$product->get_name() . ' is back in stock',
			'Back in stock',
			'<p>Good news: <strong>' . esc_html( $product->get_name() ) . '</strong> is back in stock at Microtec Engineering.</p>'
			. mtf_button( $url, 'View the product' )
			. '<p>You asked us to let you know. This is the only email we&rsquo;ll send about it.</p>'
		);
		unset( $list[ $email ] );
	}
	if ( $list ) {
		update_post_meta( $product_id, '_mt_stock_notify', $list );
		if ( function_exists( 'as_enqueue_async_action' ) ) {
			as_enqueue_async_action( 'mtn_send', [ (int) $product_id ], 'microtec' );
		}
	} else {
		delete_post_meta( $product_id, '_mt_stock_notify' );
	}
	$sent = array_filter( (array) get_post_meta( $product_id, '_mt_stock_notify_sent', true ) );
	$sent = array_slice( array_merge( $sent, [ time() . ':' . count( $batch ) ] ), -20 );
	update_post_meta( $product_id, '_mt_stock_notify_sent', $sent );
} );

// Product screen: who is waiting for this product.
add_action( 'add_meta_boxes_product', function () {
	add_meta_box( 'mtn_requests', 'Back-in-stock requests', function ( $post ) {
		$list = mtn_list( $post->ID );
		if ( ! $list ) {
			echo '<p>No one is waiting for this product. When it is out of stock, customers can leave their email on the product page.</p>';
			return;
		}
		echo '<p><strong>' . count( $list ) . '</strong> waiting. They are emailed automatically when the product is back in stock.</p><ul style="max-height:180px;overflow:auto;margin:0">';
		foreach ( $list as $email => $t ) {
			echo '<li>' . esc_html( $email ) . ' <span style="color:#646970">' . esc_html( wp_date( 'j M Y', (int) $t ) ) . '</span></li>';
		}
		echo '</ul>';
	}, 'product', 'side', 'default' );
} );

// PDF invoices (PDF Invoices & Packing Slips plugin): Australian GST law needs the words "Tax Invoice" on the document.
add_filter( 'wpo_wcpdf_document_title', function ( $title, $document = null ) {
	if ( is_object( $document ) && is_callable( [ $document, 'get_type' ] ) && 'invoice' === $document->get_type() ) {
		return 'Tax Invoice';
	}
	return $title;
}, 10, 2 );

// Australian store: call the tax GST everywhere WooCommerce names it ("includes $x GST", "(incl. GST)"), including PDF invoices and emails.
add_filter( 'woocommerce_countries_tax_or_vat', function () {
	return 'GST';
} );
add_filter( 'woocommerce_countries_inc_tax_or_vat', function () {
	return '(incl. GST)';
} );
add_filter( 'woocommerce_countries_ex_tax_or_vat', function () {
	return '(ex. GST)';
} );
