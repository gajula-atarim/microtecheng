<?php
/**
 * Microtec Engineering — account features carried over from the old Neto site:
 *
 * - Quotes: "Request a quote" from the cart (or on "Call for price" products) creates a
 *   WooCommerce order with the status "Quote requested". Staff price it in the normal order
 *   screen and set it to "Quote sent"; the customer is emailed and can accept and pay
 *   (the order becomes "Pending payment" and goes to WooCommerce's pay page) or decline it.
 * - Pay invoices: the customer's unpaid orders / invoices (Pending payment or Failed), each
 *   with a Pay button. Staff can set an "Invoice due date" on the order.
 * - Resolution Centre: returns and warranty claims against an order, saved as "mt_claim"
 *   posts (WooCommerce > Resolution Centre in the admin), with status and a reply to the
 *   customer; staff and customer are emailed.
 *
 * Styles in assets/css/mt-account.css, small behaviours in assets/js/mt-account.js.
 */

defined( 'ABSPATH' ) || exit;

/* =========================================================================================
 * Shared helpers
 * ========================================================================================= */

// The shop's address for notifications: WooCommerce's "New order" recipient.
function mtf_staff_email() {
	$emails = function_exists( 'WC' ) ? WC()->mailer()->get_emails() : [];
	$to     = isset( $emails['WC_Email_New_Order'] ) ? $emails['WC_Email_New_Order']->get_recipient() : '';
	return $to ? $to : get_option( 'admin_email' );
}

// A WooCommerce-styled email.
function mtf_mail( $to, $subject, $heading, $html ) {
	if ( ! $to || ! function_exists( 'WC' ) ) {
		return false;
	}
	$mailer = WC()->mailer();
	return $mailer->send( $to, $subject, $mailer->wrap_message( $heading, $html ) );
}

function mtf_button( $url, $label ) {
	return '<p style="margin:20px 0"><a href="' . esc_url( $url ) . '" style="display:inline-block;padding:12px 22px;border-radius:999px;background:#3B479C;color:#ffffff;text-decoration:none;font-weight:600">' . esc_html( $label ) . '</a></p>';
}

// Items of an order as a simple table (emails and quote pages).
function mtf_items_table( $order, $for_email = false ) {
	$cell = $for_email ? ' style="padding:8px;border-bottom:1px solid #E1E5EC;text-align:left"' : '';
	$num  = $for_email ? ' style="padding:8px;border-bottom:1px solid #E1E5EC;text-align:right"' : ' class="mtf-r"';
	$out  = '<table class="mtf-tbl"' . ( $for_email ? ' style="width:100%;border-collapse:collapse" cellspacing="0"' : '' ) . '><thead><tr><th' . $cell . '>Product</th><th' . $num . '>Qty</th><th' . $num . '>Price</th><th' . $num . '>Total</th></tr></thead><tbody>';
	$priced = $order->has_status( 'mt-quote-req' ) ? false : true;
	foreach ( $order->get_items() as $item ) {
		$qty   = (float) $item->get_quantity();
		$total = (float) $item->get_total() + (float) $item->get_total_tax();
		$out  .= '<tr><td' . $cell . '>' . esc_html( $item->get_name() ) . '</td><td' . $num . '>' . esc_html( wc_stock_amount( $qty ) ) . '</td><td' . $num . '>'
			. ( $priced ? wp_kses_post( wc_price( $qty ? $total / $qty : 0, [ 'currency' => $order->get_currency() ] ) ) : '&mdash;' ) . '</td><td' . $num . '>'
			. ( $priced ? wp_kses_post( wc_price( $total, [ 'currency' => $order->get_currency() ] ) ) : '&mdash;' ) . '</td></tr>';
	}
	if ( $priced ) {
		foreach ( $order->get_fees() as $fee ) {
			$out .= '<tr><td' . $cell . '>' . esc_html( $fee->get_name() ) . '</td><td' . $num . '></td><td' . $num . '></td><td' . $num . '>' . wp_kses_post( wc_price( (float) $fee->get_total() + (float) $fee->get_total_tax(), [ 'currency' => $order->get_currency() ] ) ) . '</td></tr>';
		}
		if ( (float) $order->get_shipping_total() > 0 || $order->get_shipping_methods() ) {
			$out .= '<tr><td' . $cell . '>Shipping' . ( $order->get_shipping_method() ? ' &middot; ' . esc_html( $order->get_shipping_method() ) : '' ) . '</td><td' . $num . '></td><td' . $num . '></td><td' . $num . '>' . wp_kses_post( wc_price( (float) $order->get_shipping_total() + (float) $order->get_shipping_tax(), [ 'currency' => $order->get_currency() ] ) ) . '</td></tr>';
		}
		$out .= '<tr class="mtf-tot"><td' . $cell . '><strong>Total incl. GST</strong></td><td' . $num . '></td><td' . $num . '></td><td' . $num . '><strong>' . wp_kses_post( $order->get_formatted_order_total() ) . '</strong></td></tr>';
	}
	return $out . '</tbody></table>';
}

function mtf_badge( $class, $label ) {
	return '<span class="mtf-st mtf-st--' . esc_attr( $class ) . '">' . esc_html( $label ) . '</span>';
}

function mtf_date( $ts ) {
	return $ts ? date_i18n( 'j M Y', $ts ) : '';
}

// Redirect back with a notice.
function mtf_back( $url, $msg, $type = 'success' ) {
	if ( $msg ) {
		wc_add_notice( $msg, $type );
	}
	wp_safe_redirect( $url );
	exit;
}

/* =========================================================================================
 * Account pages (endpoints), menu and titles
 * ========================================================================================= */

add_filter( 'woocommerce_get_query_vars', function ( $vars ) {
	$vars['quotes']            = 'quotes';
	$vars['pay-invoices']      = 'pay-invoices';
	$vars['resolution-centre'] = 'resolution-centre';
	return $vars;
} );

// After a deploy, rebuild the address rules once so the new account pages resolve.
add_action( 'init', function () {
	if ( get_option( 'mtf_flush_rewrite' ) ) {
		delete_option( 'mtf_flush_rewrite' );
		flush_rewrite_rules( false );
	}
}, 99 );

add_filter( 'woocommerce_endpoint_quotes_title', function ( $title ) {
	$id    = absint( get_query_var( 'quotes' ) );
	$order = $id ? wc_get_order( $id ) : false;
	return ( $order && mtq_owned( $order ) ) ? 'Quote #Q' . $order->get_order_number() : 'Quotes';
} );
add_filter( 'woocommerce_endpoint_pay-invoices_title', function () {
	return 'Pay invoices';
} );
add_filter( 'woocommerce_endpoint_resolution-centre_title', function () {
	$id = absint( get_query_var( 'resolution-centre' ) );
	return ( $id && mtc_owned( $id ) ) ? 'Claim #R' . $id : 'Resolution Centre';
} );

/* =========================================================================================
 * Quotes
 * ========================================================================================= */

add_action( 'init', function () {
	register_post_status( 'wc-mt-quote-req', [
		'label'                     => 'Quote requested',
		'public'                    => false,
		'exclude_from_search'       => false,
		'show_in_admin_all_list'    => true,
		'show_in_admin_status_list' => true,
		/* translators: %s: count */
		'label_count'               => _n_noop( 'Quote requested <span class="count">(%s)</span>', 'Quote requested <span class="count">(%s)</span>' ),
	] );
	register_post_status( 'wc-mt-quote', [
		'label'                     => 'Quote sent',
		'public'                    => false,
		'exclude_from_search'       => false,
		'show_in_admin_all_list'    => true,
		'show_in_admin_status_list' => true,
		/* translators: %s: count */
		'label_count'               => _n_noop( 'Quote sent <span class="count">(%s)</span>', 'Quote sent <span class="count">(%s)</span>' ),
	] );
} );

add_filter( 'wc_order_statuses', function ( $statuses ) {
	$out = [];
	foreach ( $statuses as $key => $label ) {
		$out[ $key ] = $label;
		if ( 'wc-pending' === $key ) {
			$out['wc-mt-quote-req'] = 'Quote requested';
			$out['wc-mt-quote']     = 'Quote sent';
		}
	}
	return $out + [ 'wc-mt-quote-req' => 'Quote requested', 'wc-mt-quote' => 'Quote sent' ];
} );

// Staff can change items and prices while it is a quote.
add_filter( 'wc_order_is_editable', function ( $editable, $order ) {
	return $editable || $order->has_status( [ 'mt-quote-req', 'mt-quote' ] );
}, 10, 2 );

// Quotes stay out of the Orders list until accepted.
add_filter( 'woocommerce_my_account_my_orders_query', function ( $args ) {
	$all            = isset( $args['status'] ) ? (array) $args['status'] : array_keys( wc_get_order_statuses() );
	$args['status'] = array_values( array_diff( $all, [ 'wc-mt-quote-req', 'wc-mt-quote', 'mt-quote-req', 'mt-quote' ] ) );
	return $args;
} );

function mtq_owned( $order ) {
	return $order && is_user_logged_in() && (int) $order->get_customer_id() === get_current_user_id() && 'mt-quote' === $order->get_created_via();
}
function mtq_expired( $order ) {
	$e = (int) $order->get_meta( '_mt_quote_expires' );
	return $order->has_status( 'mt-quote' ) && $e && $e < time();
}
function mtq_state( $order ) {
	if ( $order->has_status( 'mt-quote-req' ) ) {
		return [ 'wait', 'Waiting for prices' ];
	}
	if ( $order->has_status( 'mt-quote' ) ) {
		return mtq_expired( $order ) ? [ 'done', 'Expired' ] : [ 'ready', 'Ready to accept' ];
	}
	if ( $order->has_status( 'cancelled' ) ) {
		return [ 'done', $order->get_meta( '_mt_quote_declined' ) ? 'Declined' : 'Cancelled' ];
	}
	if ( $order->has_status( [ 'pending', 'failed' ] ) ) {
		return [ 'wait', 'Accepted · awaiting payment' ];
	}
	return [ 'done', 'Accepted · order #' . $order->get_order_number() ];
}
function mtq_url( $order = null ) {
	return wc_get_account_endpoint_url( 'quotes' ) . ( $order ? $order->get_id() . '/' : '' );
}

// Create a quote from items: [ [ product_id, variation_id, qty, variation ], ... ].
function mtq_create( $items, $note ) {
	$uid   = get_current_user_id();
	$order = wc_create_order( [ 'customer_id' => $uid, 'created_via' => 'mt-quote' ] );
	if ( is_wp_error( $order ) ) {
		return $order;
	}
	foreach ( $items as $it ) {
		$product = wc_get_product( $it['variation_id'] ? $it['variation_id'] : $it['product_id'] );
		if ( $product ) {
			$order->add_product( $product, $it['qty'], $it['variation'] ? [ 'variation' => $it['variation'] ] : [] );
		}
	}
	$customer = new WC_Customer( $uid );
	foreach ( [ 'billing', 'shipping' ] as $type ) {
		foreach ( (array) call_user_func( [ $customer, 'get_' . $type ] ) as $key => $value ) {
			$setter = 'set_' . $type . '_' . $key;
			if ( is_callable( [ $order, $setter ] ) ) {
				$order->$setter( $value );
			}
		}
	}
	if ( ! $order->get_billing_email() ) {
		$order->set_billing_email( wp_get_current_user()->user_email );
	}
	$order->set_customer_note( $note );
	$order->calculate_totals();
	$order->set_status( 'mt-quote-req', 'Quote requested by the customer.' );
	$order->save();

	mtf_mail(
		mtf_staff_email(),
		'New quote request #Q' . $order->get_order_number(),
		'New quote request',
		'<p>' . esc_html( $order->get_formatted_billing_full_name() ? $order->get_formatted_billing_full_name() : $order->get_billing_email() ) . ' (' . esc_html( $order->get_billing_email() ) . ') asked for a quote.</p>'
			. mtf_items_table( $order, true )
			. ( $note ? '<p><strong>Notes:</strong> ' . nl2br( esc_html( $note ) ) . '</p>' : '' )
			. '<p>Open the order, add prices and shipping, then set the status to <strong>Quote sent</strong>. The customer is emailed and can accept and pay online.</p>'
			. mtf_button( $order->get_edit_order_url(), 'Price this quote' )
	);
	return $order;
}

// Sent to the customer when staff set "Quote sent": valid 30 days unless staff set a date.
add_action( 'woocommerce_order_status_mt-quote', function ( $order_id, $order ) {
	if ( ! $order ) {
		$order = wc_get_order( $order_id );
	}
	if ( ! (int) $order->get_meta( '_mt_quote_expires' ) || mtq_expired( $order ) ) {
		$order->update_meta_data( '_mt_quote_expires', time() + 30 * DAY_IN_SECONDS );
		$order->save_meta_data();
	}
	mtf_mail(
		$order->get_billing_email(),
		'Your quote #Q' . $order->get_order_number() . ' from Microtec Engineering',
		'Your quote is ready',
		'<p>Hi ' . esc_html( $order->get_billing_first_name() ) . ',</p><p>Thanks for your request. Your quote is below and is valid until ' . esc_html( mtf_date( (int) $order->get_meta( '_mt_quote_expires' ) ) ) . '.</p>'
			. mtf_items_table( $order, true )
			. mtf_button( mtq_url( $order ), 'View and accept your quote' )
			. '<p>Questions? Call 03 9792 2243 or reply to this email.</p>'
	);
}, 10, 2 );

// Quote request button on "Call for price" products (they can't go in the cart).
add_action( 'woocommerce_single_product_summary', function () {
	global $product;
	if ( ! $product || '' !== $product->get_price() || $product->is_type( [ 'variable', 'grouped', 'external' ] ) ) {
		return;
	}
	echo '<div class="mtf-quote-product">';
	if ( is_user_logged_in() ) {
		echo '<form method="post" class="mtf-quote-form">';
		wp_nonce_field( 'mtq_product_' . $product->get_id(), 'mtq_nonce' );
		echo '<input type="hidden" name="mtf_action" value="quote_product"><input type="hidden" name="product_id" value="' . (int) $product->get_id() . '">';
		echo '<label class="screen-reader-text" for="mtq-qty">Quantity</label><input id="mtq-qty" class="mtf-qty" type="number" name="qty" min="1" step="1" value="1" inputmode="numeric">';
		echo '<button type="submit" class="mtf-btn">Request a quote</button></form>';
	} else {
		echo '<a class="mtf-btn" href="' . esc_url( add_query_arg( 'mt_back', rawurlencode( get_permalink( $product->get_id() ) ), wc_get_page_permalink( 'myaccount' ) ) ) . '">Log in to request a quote</a>';
	}
	echo '<p class="mtf-help">We&rsquo;ll price it and email you, usually within 1 business day.</p></div>';
}, 31 );

// Cart: "Request a quote instead" under the cart (mt-account.js moves it under the checkout
// button once the cart block has loaded).
add_filter( 'render_block', function ( $html, $block ) {
	if ( 'woocommerce/cart' !== ( $block['blockName'] ?? '' ) || ! function_exists( 'WC' ) || ! WC()->cart || WC()->cart->is_empty() ) {
		return $html;
	}
	ob_start();
	echo '<div class="mtf-quote-box" id="mtf-quote-box"><h3 class="mtf-quote-title">Need a quote instead?</h3>';
	if ( is_user_logged_in() ) {
		echo '<form method="post">';
		wp_nonce_field( 'mtq_cart', 'mtq_nonce' );
		echo '<input type="hidden" name="mtf_action" value="quote_cart">';
		echo '<label class="screen-reader-text" for="mtq-note">Notes for the quote</label><textarea id="mtq-note" name="mtq_note" rows="2" maxlength="2000" placeholder="Notes for the quote (optional)"></textarea>';
		echo '<button type="submit" class="mtf-btn mtf-btn--o">Request a quote instead</button></form>';
	} else {
		echo '<a class="mtf-btn mtf-btn--o" href="' . esc_url( add_query_arg( 'mt_back', rawurlencode( wc_get_cart_url() ), wc_get_page_permalink( 'myaccount' ) ) ) . '">Log in to request a quote</a>';
	}
	echo '<p class="mtf-help">Bulk quantities or freight to price? Send the cart as a quote. We&rsquo;ll price it and email you, usually within 1 business day.</p></div>';
	return $html . ob_get_clean();
}, 10, 2 );

// After logging in from a "Log in to request a quote" link, go back to that page.
add_action( 'woocommerce_login_form_end', function () {
	if ( ! empty( $_GET['mt_back'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		echo '<input type="hidden" name="redirect" value="' . esc_url( wp_validate_redirect( esc_url_raw( wp_unslash( $_GET['mt_back'] ) ), wc_get_page_permalink( 'myaccount' ) ) ) . '">'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	}
} );

function mtq_render_list() {
	$orders = wc_get_orders( [
		'customer_id' => get_current_user_id(),
		'created_via' => 'mt-quote',
		'limit'       => 50,
		'orderby'     => 'date',
		'order'       => 'DESC',
	] );
	echo '<h2 class="mtf-h">Your quotes</h2><p class="mtf-sub">Ask for a quote from your cart, or on a &ldquo;Call for price&rdquo; product. We&rsquo;ll price it and you can accept and pay here.</p>';
	if ( ! $orders ) {
		echo '<div class="mtf-empty"><p>You haven&rsquo;t requested any quotes yet.</p><a class="mtf-btn" href="' . esc_url( wc_get_page_permalink( 'shop' ) ) . '">Browse products</a></div>';
		return;
	}
	echo '<table class="mtf-tbl mtf-list"><thead><tr><th>Quote</th><th>Requested</th><th>Status</th><th class="mtf-r">Total</th><th></th></tr></thead><tbody>';
	foreach ( $orders as $order ) {
		list( $cls, $label ) = mtq_state( $order );
		$n       = $order->get_item_count();
		$actions = '<a class="mtf-btn mtf-btn--o mtf-btn--s" href="' . esc_url( mtq_url( $order ) ) . '">View</a>';
		if ( 'ready' === $cls ) {
			$actions .= mtq_action_form( $order, 'accept', 'Accept &amp; pay', 'mtf-btn mtf-btn--s' );
		} elseif ( $order->has_status( [ 'pending', 'failed' ] ) && $order->needs_payment() ) {
			$actions .= '<a class="mtf-btn mtf-btn--s" href="' . esc_url( $order->get_checkout_payment_url() ) . '">Pay</a>';
		}
		echo '<tr><td data-title="Quote"><b>#Q' . esc_html( $order->get_order_number() ) . '</b><small>' . esc_html( $n . ( 1 === $n ? ' item' : ' items' ) ) . '</small></td>'
			. '<td data-title="Requested">' . esc_html( mtf_date( $order->get_date_created() ? $order->get_date_created()->getTimestamp() : 0 ) ) . '</td>'
			. '<td data-title="Status">' . mtf_badge( $cls, $label ) . '</td>' // phpcs:ignore WordPress.Security.EscapeOutput
			. '<td data-title="Total" class="mtf-r">' . ( $order->has_status( 'mt-quote-req' ) ? '&mdash;' : wp_kses_post( $order->get_formatted_order_total() ) ) . '</td>'
			. '<td class="mtf-acts">' . $actions . '</td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput
	}
	echo '</tbody></table>';
}

function mtq_action_form( $order, $action, $label, $class ) {
	return '<form method="post" class="mtf-inline' . ( 'decline' === $action ? ' mtf-confirm' : '' ) . '" data-confirm="Decline this quote?">'
		. wp_nonce_field( 'mtq_' . $action . '_' . $order->get_id(), 'mtq_nonce', true, false )
		. '<input type="hidden" name="mtf_action" value="quote_' . esc_attr( $action ) . '"><input type="hidden" name="order_id" value="' . (int) $order->get_id() . '">'
		. '<button type="submit" class="' . esc_attr( $class ) . '">' . $label . '</button></form>';
}

function mtq_render_detail( $id ) {
	$order = wc_get_order( $id );
	if ( ! mtq_owned( $order ) ) {
		echo '<p>Quote not found. <a href="' . esc_url( mtq_url() ) . '">Back to your quotes</a></p>';
		return;
	}
	list( $cls, $label ) = mtq_state( $order );
	$exp = (int) $order->get_meta( '_mt_quote_expires' );
	echo '<h2 class="mtf-h">Quote #Q' . esc_html( $order->get_order_number() ) . '</h2><div class="mtf-meta">'
		. '<span>Requested<b>' . esc_html( mtf_date( $order->get_date_created() ? $order->get_date_created()->getTimestamp() : 0 ) ) . '</b></span>'
		. ( $exp && $order->has_status( 'mt-quote' ) ? '<span>Valid until<b>' . esc_html( mtf_date( $exp ) ) . '</b></span>' : '' )
		. '<span>Status<b>' . mtf_badge( $cls, $label ) . '</b></span></div>'; // phpcs:ignore WordPress.Security.EscapeOutput
	echo mtf_items_table( $order ); // phpcs:ignore WordPress.Security.EscapeOutput
	if ( $order->get_customer_note() ) {
		echo '<div class="mtf-note"><b>Your notes:</b> ' . nl2br( esc_html( $order->get_customer_note() ) ) . '</div>';
	}
	$staff = $order->get_meta( '_mt_quote_message' );
	if ( $staff ) {
		echo '<div class="mtf-note"><b>Note from Microtec:</b> ' . nl2br( esc_html( $staff ) ) . '</div>';
	}
	if ( $order->has_status( 'mt-quote-req' ) ) {
		echo '<p class="mtf-sub">We&rsquo;re pricing this now and will email you when it&rsquo;s ready.</p>';
	}
	echo '<div class="mtf-acts mtf-acts--start">';
	if ( 'ready' === $cls ) {
		echo mtq_action_form( $order, 'accept', 'Accept &amp; pay', 'mtf-btn' ); // phpcs:ignore WordPress.Security.EscapeOutput
	} elseif ( $order->has_status( [ 'pending', 'failed' ] ) && $order->needs_payment() ) {
		echo '<a class="mtf-btn" href="' . esc_url( $order->get_checkout_payment_url() ) . '">Pay now</a>';
	}
	echo '<button type="button" class="mtf-btn mtf-btn--o mtf-print">Print / save as PDF</button>';
	if ( $order->has_status( [ 'mt-quote', 'mt-quote-req' ] ) && 'Expired' !== $label ) {
		echo mtq_action_form( $order, 'decline', 'Decline', 'mtf-btn mtf-btn--o' ); // phpcs:ignore WordPress.Security.EscapeOutput
	}
	if ( 'Expired' === $label || $order->has_status( 'cancelled' ) ) {
		echo mtq_action_form( $order, 'again', 'Request again', 'mtf-btn mtf-btn--o' ); // phpcs:ignore WordPress.Security.EscapeOutput
	}
	echo '</div><p class="mtf-back"><a href="' . esc_url( mtq_url() ) . '">&larr; All quotes</a></p>';
}

add_action( 'woocommerce_account_quotes_endpoint', function ( $value ) {
	if ( absint( $value ) ) {
		mtq_render_detail( absint( $value ) );
	} else {
		mtq_render_list();
	}
} );

/* =========================================================================================
 * Pay invoices
 * ========================================================================================= */

add_action( 'woocommerce_account_pay-invoices_endpoint', function () {
	$orders = array_filter(
		wc_get_orders( [ 'customer_id' => get_current_user_id(), 'status' => [ 'pending', 'failed' ], 'limit' => 50, 'orderby' => 'date', 'order' => 'DESC' ] ),
		function ( $o ) {
			return $o->needs_payment();
		}
	);
	echo '<h2 class="mtf-h">Pay invoices</h2><p class="mtf-sub">Invoices and orders on your account that are still to be paid.</p>';
	if ( ! $orders ) {
		echo '<div class="mtf-empty"><p>You have no unpaid invoices.</p><p class="mtf-sub">Paid invoices are listed under <a href="' . esc_url( wc_get_account_endpoint_url( 'orders' ) ) . '">Orders</a>.</p></div>';
		return;
	}
	$total = 0;
	foreach ( $orders as $o ) {
		$total += (float) $o->get_total();
	}
	echo '<div class="mtf-sum"><span>Total outstanding</span><b>' . wp_kses_post( wc_price( $total ) ) . '</b></div>';
	echo '<table class="mtf-tbl mtf-list"><thead><tr><th>Invoice</th><th>Issued</th><th>Due</th><th>Status</th><th class="mtf-r">Amount</th><th></th></tr></thead><tbody>';
	foreach ( $orders as $o ) {
		$due     = $o->get_meta( '_mt_invoice_due' );
		$due_ts  = $due ? strtotime( $due . ' 23:59:59' ) : 0;
		$overdue = $due_ts && $due_ts < time();
		echo '<tr><td data-title="Invoice"><b>#' . esc_html( $o->get_order_number() ) . '</b></td>'
			. '<td data-title="Issued">' . esc_html( mtf_date( $o->get_date_created() ? $o->get_date_created()->getTimestamp() : 0 ) ) . '</td>'
			. '<td data-title="Due">' . esc_html( $due_ts ? mtf_date( $due_ts ) : 'On receipt' ) . '</td>'
			. '<td data-title="Status">' . mtf_badge( $overdue ? 'due' : 'wait', $overdue ? 'Overdue' : ( $o->has_status( 'failed' ) ? 'Payment failed' : 'Unpaid' ) ) . '</td>' // phpcs:ignore WordPress.Security.EscapeOutput
			. '<td data-title="Amount" class="mtf-r"><b>' . wp_kses_post( $o->get_formatted_order_total() ) . '</b></td>'
			. '<td class="mtf-acts"><a class="mtf-btn mtf-btn--o mtf-btn--s" href="' . esc_url( $o->get_view_order_url() ) . '">View</a><a class="mtf-btn mtf-btn--s" href="' . esc_url( $o->get_checkout_payment_url() ) . '">Pay</a></td></tr>';
	}
	echo '</tbody></table><p class="mtf-sub mtf-foot">Paid invoices are listed under <a href="' . esc_url( wc_get_account_endpoint_url( 'orders' ) ) . '">Orders</a>. Questions about an invoice? Call 03 9792 2243.</p>';
} );

// Order screen (admin): invoice due date, and quote validity / message for quotes.
add_action( 'woocommerce_admin_order_data_after_order_details', function ( $order ) {
	echo '<p class="form-field form-field-wide"><label for="mt_invoice_due">Invoice due date (shown to the customer in Pay invoices):</label><input type="date" id="mt_invoice_due" name="mt_invoice_due" value="' . esc_attr( $order->get_meta( '_mt_invoice_due' ) ) . '"></p>';
	if ( 'mt-quote' === $order->get_created_via() ) {
		$exp = (int) $order->get_meta( '_mt_quote_expires' );
		echo '<p class="form-field form-field-wide"><label for="mt_quote_expires">Quote valid until (blank = 30 days from when it is sent):</label><input type="date" id="mt_quote_expires" name="mt_quote_expires" value="' . esc_attr( $exp ? wp_date( 'Y-m-d', $exp ) : '' ) . '"></p>';
		echo '<p class="form-field form-field-wide"><label for="mt_quote_message">Note to the customer on the quote:</label><textarea id="mt_quote_message" name="mt_quote_message" rows="3" style="width:100%">' . esc_textarea( $order->get_meta( '_mt_quote_message' ) ) . '</textarea></p>';
	}
} );
add_action( 'woocommerce_process_shop_order_meta', function ( $order_id ) {
	// WooCommerce has checked its nonce and the user's rights before this runs. Priority 30:
	// before WooCommerce saves the status (40), so the "quote ready" email uses these values.
	$order = wc_get_order( $order_id );
	if ( ! $order ) {
		return;
	}
	// phpcs:disable WordPress.Security.NonceVerification.Missing
	if ( isset( $_POST['mt_invoice_due'] ) ) {
		$v = sanitize_text_field( wp_unslash( $_POST['mt_invoice_due'] ) );
		$order->update_meta_data( '_mt_invoice_due', preg_match( '/^\d{4}-\d{2}-\d{2}$/', $v ) ? $v : '' );
	}
	if ( ! empty( $_POST['mt_quote_expires'] ) ) {
		$v = sanitize_text_field( wp_unslash( $_POST['mt_quote_expires'] ) );
		if ( preg_match( '/^\d{4}-\d{2}-\d{2}$/', $v ) ) {
			$order->update_meta_data( '_mt_quote_expires', (int) strtotime( $v . ' 23:59:59 ' . wp_timezone_string() ) );
		}
	}
	if ( isset( $_POST['mt_quote_message'] ) ) {
		$order->update_meta_data( '_mt_quote_message', sanitize_textarea_field( wp_unslash( $_POST['mt_quote_message'] ) ) );
	}
	// phpcs:enable
	$order->save_meta_data();
}, 30 );

/* =========================================================================================
 * Resolution Centre
 * ========================================================================================= */

function mtc_types() {
	return [ 'return' => 'Return', 'warranty' => 'Warranty', 'damaged' => 'Damaged / wrong item', 'other' => 'Other' ];
}
function mtc_outcomes() {
	return [ 'refund' => 'Refund', 'repair' => 'Repair', 'replacement' => 'Replacement' ];
}
function mtc_statuses() {
	return [ 'received' => [ 'open', 'Received' ], 'review' => [ 'open', 'In review' ], 'resolved' => [ 'ready', 'Resolved' ], 'closed' => [ 'done', 'Closed' ] ];
}
function mtc_owned( $id ) {
	$post = get_post( $id );
	return $post && 'mt_claim' === $post->post_type && is_user_logged_in() && (int) $post->post_author === get_current_user_id();
}
function mtc_url( $id = 0 ) {
	return wc_get_account_endpoint_url( 'resolution-centre' ) . ( $id ? $id . '/' : '' );
}
function mtc_status( $id ) {
	$s   = get_post_meta( $id, '_mt_status', true );
	$all = mtc_statuses();
	return isset( $all[ $s ] ) ? $all[ $s ] : $all['received'];
}

add_action( 'init', function () {
	register_post_type( 'mt_claim', [
		'labels'          => [
			'name'          => 'Resolution claims',
			'singular_name' => 'Claim',
			'menu_name'     => 'Resolution Centre',
			'all_items'     => 'Resolution Centre',
			'edit_item'     => 'Claim',
			'search_items'  => 'Search claims',
			'not_found'     => 'No claims yet.',
		],
		'public'          => false,
		'show_ui'         => true,
		'show_in_menu'    => 'woocommerce',
		'supports'        => [ 'title' ],
		'capability_type' => 'shop_order',
		'map_meta_cap'    => true,
		'capabilities'    => [ 'create_posts' => 'do_not_allow' ],
	] );
} );

// Orders a claim can be made against: the customer's paid / completed orders.
function mtc_orders() {
	return wc_get_orders( [
		'customer_id'  => get_current_user_id(),
		'status'       => [ 'completed', 'processing', 'on-hold', 'refunded' ],
		'limit'        => 50,
		'orderby'      => 'date',
		'order'        => 'DESC',
		'date_created' => '>' . ( time() - 3 * YEAR_IN_SECONDS ),
	] );
}

add_action( 'woocommerce_account_resolution-centre_endpoint', function ( $value ) {
	if ( absint( $value ) ) {
		mtc_render_detail( absint( $value ) );
		return;
	}
	echo '<h2 class="mtf-h">Resolution Centre</h2><p class="mtf-sub">Returns, warranty claims and problems with an order. We reply within 1 business day.</p>';
	$claims = get_posts( [ 'post_type' => 'mt_claim', 'author' => get_current_user_id(), 'numberposts' => 50, 'post_status' => 'any' ] );
	if ( $claims ) {
		echo '<table class="mtf-tbl mtf-list"><thead><tr><th>Claim</th><th>Order</th><th>Type</th><th>Status</th><th></th></tr></thead><tbody>';
		foreach ( $claims as $c ) {
			$types              = mtc_types();
			list( $cls, $label ) = mtc_status( $c->ID );
			$order              = wc_get_order( (int) get_post_meta( $c->ID, '_mt_order', true ) );
			$type               = get_post_meta( $c->ID, '_mt_type', true );
			echo '<tr><td data-title="Claim"><b>#R' . (int) $c->ID . '</b><small>Opened ' . esc_html( mtf_date( strtotime( $c->post_date_gmt . ' UTC' ) ) ) . '</small></td>'
				. '<td data-title="Order">' . ( $order ? '#' . esc_html( $order->get_order_number() ) : '&mdash;' ) . '</td>'
				. '<td data-title="Type">' . esc_html( $types[ $type ] ?? '' ) . '</td>'
				. '<td data-title="Status">' . mtf_badge( $cls, $label ) . '</td>' // phpcs:ignore WordPress.Security.EscapeOutput
				. '<td class="mtf-acts"><a class="mtf-btn mtf-btn--o mtf-btn--s" href="' . esc_url( mtc_url( $c->ID ) ) . '">View</a></td></tr>';
		}
		echo '</tbody></table>';
	}
	$orders = mtc_orders();
	echo '<h3 class="mtf-h mtf-h--s" id="new-claim">Start a new claim</h3>';
	if ( ! $orders ) {
		echo '<p class="mtf-sub">Claims are made against an order on your account, and you don&rsquo;t have one yet. For anything else, call 03 9792 2243 or <a href="' . esc_url( get_permalink( 52 ) ) . '">contact us</a>.</p>';
		return;
	}
	echo '<form method="post" enctype="multipart/form-data" class="mtf-claim">';
	wp_nonce_field( 'mtc_new', 'mtc_nonce' );
	echo '<input type="hidden" name="mtf_action" value="claim_new">';
	echo '<div class="mtf-grid2"><div class="mtf-fld"><label for="mtc-order">Order <i>*</i></label><select id="mtc-order" name="order_id" required>';
	foreach ( $orders as $o ) {
		echo '<option value="' . (int) $o->get_id() . '">#' . esc_html( $o->get_order_number() . ' · ' . mtf_date( $o->get_date_created() ? $o->get_date_created()->getTimestamp() : 0 ) . ' · ' . html_entity_decode( wp_strip_all_tags( $o->get_formatted_order_total() ) ) ) . '</option>';
	}
	echo '</select></div><fieldset class="mtf-fld"><legend>What happened? <i>*</i></legend><div class="mtf-chips">';
	foreach ( mtc_types() as $k => $l ) {
		echo '<label class="mtf-chip"><input type="radio" name="type" value="' . esc_attr( $k ) . '" required' . ( 'warranty' === $k ? ' checked' : '' ) . '><span>' . esc_html( $l ) . '</span></label>';
	}
	echo '</div></fieldset></div>';
	echo '<fieldset class="mtf-fld"><legend>Items <i>*</i></legend>';
	foreach ( $orders as $i => $o ) {
		echo '<div class="mtf-items" data-order="' . (int) $o->get_id() . '"' . ( $i ? ' hidden' : '' ) . '>';
		foreach ( $o->get_items() as $item_id => $item ) {
			$q = (int) $item->get_quantity();
			echo '<div class="mtf-item"><label><input type="checkbox" name="items[' . (int) $o->get_id() . '][' . (int) $item_id . '][on]" value="1"> ' . esc_html( $item->get_name() ) . '</label>'
				. '<label class="mtf-item-q"><span class="screen-reader-text">Quantity</span><input type="number" name="items[' . (int) $o->get_id() . '][' . (int) $item_id . '][qty]" min="1" max="' . max( 1, $q ) . '" value="' . max( 1, $q ) . '" inputmode="numeric"> <small>of ' . (int) $q . '</small></label></div>';
		}
		echo '</div>';
	}
	echo '</fieldset>';
	echo '<div class="mtf-fld"><label for="mtc-desc">Describe the problem <i>*</i></label><textarea id="mtc-desc" name="description" rows="5" maxlength="5000" required></textarea></div>';
	echo '<div class="mtf-grid2"><div class="mtf-fld"><label for="mtc-files">Photos or a PDF (optional, up to 5 files, 8 MB each)</label><input id="mtc-files" class="mtf-file" type="file" name="photos[]" multiple accept="image/jpeg,image/png,image/webp,application/pdf"></div>';
	echo '<fieldset class="mtf-fld"><legend>What would you like?</legend><div class="mtf-chips">';
	foreach ( mtc_outcomes() as $k => $l ) {
		echo '<label class="mtf-chip"><input type="radio" name="outcome" value="' . esc_attr( $k ) . '"><span>' . esc_html( $l ) . '</span></label>';
	}
	echo '</div></fieldset></div><button type="submit" class="mtf-btn">Submit claim</button></form>';
} );

function mtc_render_detail( $id ) {
	if ( ! mtc_owned( $id ) ) {
		echo '<p>Claim not found. <a href="' . esc_url( mtc_url() ) . '">Back to the Resolution Centre</a></p>';
		return;
	}
	$post                = get_post( $id );
	list( $cls, $label ) = mtc_status( $id );
	$types               = mtc_types();
	$outs                = mtc_outcomes();
	$order               = wc_get_order( (int) get_post_meta( $id, '_mt_order', true ) );
	echo '<h2 class="mtf-h">Claim #R' . (int) $id . '</h2><div class="mtf-meta">'
		. '<span>Opened<b>' . esc_html( mtf_date( strtotime( $post->post_date_gmt . ' UTC' ) ) ) . '</b></span>'
		. '<span>Order<b>' . ( $order ? '<a href="' . esc_url( $order->get_view_order_url() ) . '">#' . esc_html( $order->get_order_number() ) . '</a>' : '&mdash;' ) . '</b></span>'
		. '<span>Type<b>' . esc_html( $types[ get_post_meta( $id, '_mt_type', true ) ] ?? '' ) . '</b></span>'
		. '<span>You asked for<b>' . esc_html( $outs[ get_post_meta( $id, '_mt_outcome', true ) ] ?? 'Not specified' ) . '</b></span>'
		. '<span>Status<b>' . mtf_badge( $cls, $label ) . '</b></span></div>'; // phpcs:ignore WordPress.Security.EscapeOutput
	$items = (array) get_post_meta( $id, '_mt_items', true );
	if ( $items ) {
		echo '<table class="mtf-tbl"><thead><tr><th>Item</th><th class="mtf-r">Qty</th></tr></thead><tbody>';
		foreach ( $items as $it ) {
			echo '<tr><td>' . esc_html( $it['name'] ?? '' ) . '</td><td class="mtf-r">' . (int) ( $it['qty'] ?? 0 ) . '</td></tr>';
		}
		echo '</tbody></table>';
	}
	echo '<div class="mtf-note"><b>Your description:</b><br>' . nl2br( esc_html( get_post_meta( $id, '_mt_desc', true ) ) ) . '</div>';
	$files = get_children( [ 'post_parent' => $id, 'post_type' => 'attachment' ] );
	if ( $files ) {
		echo '<div class="mtf-files">';
		foreach ( $files as $f ) {
			$thumb = wp_attachment_is_image( $f->ID ) ? wp_get_attachment_image( $f->ID, 'thumbnail' ) : '<span class="mtf-pdf">PDF</span>';
			echo '<a href="' . esc_url( wp_get_attachment_url( $f->ID ) ) . '" target="_blank" rel="noopener">' . $thumb . '<small>' . esc_html( get_the_title( $f->ID ) ) . '</small></a>'; // phpcs:ignore WordPress.Security.EscapeOutput
		}
		echo '</div>';
	}
	$msg = get_post_meta( $id, '_mt_reply', true );
	echo $msg ? '<div class="mtf-note mtf-note--staff"><b>Reply from Microtec:</b><br>' . nl2br( esc_html( $msg ) ) . '</div>' : '<p class="mtf-sub">We&rsquo;ve received your claim and will reply within 1 business day.</p>';
	echo '<p class="mtf-back"><a href="' . esc_url( mtc_url() ) . '">&larr; Resolution Centre</a></p>';
}

// Admin: claim details, status and reply to the customer.
add_action( 'add_meta_boxes_mt_claim', function () {
	add_meta_box( 'mtc_details', 'Claim details', function ( $post ) {
		$order = wc_get_order( (int) get_post_meta( $post->ID, '_mt_order', true ) );
		$user  = get_userdata( (int) $post->post_author );
		$types = mtc_types();
		$outs  = mtc_outcomes();
		echo '<p><strong>Customer:</strong> ' . esc_html( $user ? $user->display_name . ' <' . $user->user_email . '>' : '' ) . '<br><strong>Order:</strong> ' . ( $order ? '<a href="' . esc_url( $order->get_edit_order_url() ) . '">#' . esc_html( $order->get_order_number() ) . '</a>' : '&mdash;' )
			. '<br><strong>Type:</strong> ' . esc_html( $types[ get_post_meta( $post->ID, '_mt_type', true ) ] ?? '' ) . '<br><strong>Customer would like:</strong> ' . esc_html( $outs[ get_post_meta( $post->ID, '_mt_outcome', true ) ] ?? 'Not specified' ) . '</p>';
		echo '<p><strong>Items:</strong></p><ul>';
		foreach ( (array) get_post_meta( $post->ID, '_mt_items', true ) as $it ) {
			echo '<li>' . esc_html( ( $it['name'] ?? '' ) . ' × ' . ( $it['qty'] ?? '' ) ) . '</li>';
		}
		echo '</ul><p><strong>Description:</strong><br>' . nl2br( esc_html( get_post_meta( $post->ID, '_mt_desc', true ) ) ) . '</p>';
		foreach ( get_children( [ 'post_parent' => $post->ID, 'post_type' => 'attachment' ] ) as $f ) {
			echo '<p><a href="' . esc_url( wp_get_attachment_url( $f->ID ) ) . '" target="_blank" rel="noopener">' . esc_html( get_the_title( $f->ID ) ) . '</a></p>';
		}
	}, 'mt_claim', 'normal', 'high' );
	add_meta_box( 'mtc_status', 'Status and reply', function ( $post ) {
		wp_nonce_field( 'mtc_admin_' . $post->ID, 'mtc_admin_nonce' );
		$cur = get_post_meta( $post->ID, '_mt_status', true );
		echo '<p><label for="mtc_status"><strong>Status</strong></label><br><select id="mtc_status" name="mtc_status">';
		foreach ( mtc_statuses() as $k => $v ) {
			echo '<option value="' . esc_attr( $k ) . '"' . selected( $cur ? $cur : 'received', $k, false ) . '>' . esc_html( $v[1] ) . '</option>';
		}
		echo '</select></p><p><label for="mtc_reply"><strong>Reply to the customer</strong> (shown in their account; they are emailed when the status or reply changes)</label><textarea id="mtc_reply" name="mtc_reply" rows="5" style="width:100%">' . esc_textarea( get_post_meta( $post->ID, '_mt_reply', true ) ) . '</textarea></p>';
	}, 'mt_claim', 'side', 'high' );
} );
add_action( 'save_post_mt_claim', function ( $post_id ) {
	if ( ! isset( $_POST['mtc_admin_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['mtc_admin_nonce'] ) ), 'mtc_admin_' . $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}
	$old_s = get_post_meta( $post_id, '_mt_status', true );
	$old_r = get_post_meta( $post_id, '_mt_reply', true );
	$new_s = isset( $_POST['mtc_status'] ) ? sanitize_key( wp_unslash( $_POST['mtc_status'] ) ) : $old_s;
	$new_r = isset( $_POST['mtc_reply'] ) ? sanitize_textarea_field( wp_unslash( $_POST['mtc_reply'] ) ) : $old_r;
	if ( ! isset( mtc_statuses()[ $new_s ] ) ) {
		$new_s = $old_s;
	}
	update_post_meta( $post_id, '_mt_status', $new_s );
	update_post_meta( $post_id, '_mt_reply', $new_r );
	if ( $new_s !== $old_s || $new_r !== $old_r ) {
		$user = get_userdata( (int) get_post_field( 'post_author', $post_id ) );
		$st   = mtc_statuses()[ $new_s ][1];
		if ( $user ) {
			mtf_mail( $user->user_email, 'Update on your claim #R' . $post_id, 'Claim #R' . $post_id . ': ' . $st,
				'<p>Hi ' . esc_html( $user->first_name ? $user->first_name : $user->display_name ) . ',</p><p>Your claim is now <strong>' . esc_html( $st ) . '</strong>.</p>'
				. ( $new_r ? '<p>' . nl2br( esc_html( $new_r ) ) . '</p>' : '' ) . mtf_button( mtc_url( $post_id ), 'View your claim' ) );
		}
	}
} );
add_filter( 'manage_mt_claim_posts_columns', function () {
	return [ 'cb' => '<input type="checkbox">', 'title' => 'Claim', 'mtc_order' => 'Order', 'mtc_type' => 'Type', 'mtc_status' => 'Status', 'date' => 'Opened' ];
} );
add_action( 'manage_mt_claim_posts_custom_column', function ( $col, $id ) {
	if ( 'mtc_order' === $col ) {
		$o = wc_get_order( (int) get_post_meta( $id, '_mt_order', true ) );
		echo $o ? '<a href="' . esc_url( $o->get_edit_order_url() ) . '">#' . esc_html( $o->get_order_number() ) . '</a>' : '&mdash;';
	} elseif ( 'mtc_type' === $col ) {
		echo esc_html( mtc_types()[ get_post_meta( $id, '_mt_type', true ) ] ?? '' );
	} elseif ( 'mtc_status' === $col ) {
		echo esc_html( mtc_status( $id )[1] );
	}
}, 10, 2 );

/* =========================================================================================
 * Form handling (quotes and claims)
 * ========================================================================================= */

add_action( 'wp_loaded', function () {
	if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) || empty( $_POST['mtf_action'] ) || ! function_exists( 'WC' ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
		return;
	}
	$action = sanitize_key( wp_unslash( $_POST['mtf_action'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
	$acct   = wc_get_page_permalink( 'myaccount' );
	if ( ! is_user_logged_in() ) {
		mtf_back( $acct, 'Please log in to continue.', 'error' );
	}
	$nonce = sanitize_text_field( wp_unslash( $_POST['mtq_nonce'] ?? ( $_POST['mtc_nonce'] ?? '' ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing

	if ( 'quote_cart' === $action ) {
		if ( ! wp_verify_nonce( $nonce, 'mtq_cart' ) ) {
			mtf_back( wc_get_cart_url(), 'That form has expired. Please try again.', 'error' );
		}
		if ( WC()->cart->is_empty() ) {
			mtf_back( wc_get_cart_url(), 'Your cart is empty.', 'error' );
		}
		$items = [];
		foreach ( WC()->cart->get_cart() as $line ) {
			$items[] = [ 'product_id' => (int) $line['product_id'], 'variation_id' => (int) $line['variation_id'], 'qty' => (float) $line['quantity'], 'variation' => (array) ( $line['variation'] ?? [] ) ];
		}
		$order = mtq_create( $items, sanitize_textarea_field( wp_unslash( $_POST['mtq_note'] ?? '' ) ) );
		if ( is_wp_error( $order ) ) {
			mtf_back( wc_get_cart_url(), 'Sorry, the quote couldn&rsquo;t be sent. Please call 03 9792 2243.', 'error' );
		}
		WC()->cart->empty_cart();
		mtf_back( mtq_url( $order ), 'Thanks, your quote request #Q' . $order->get_order_number() . ' has been sent. We&rsquo;ll email you when it&rsquo;s priced.' );
	}

	if ( 'quote_product' === $action ) {
		$pid     = absint( $_POST['product_id'] ?? 0 );
		$product = wc_get_product( $pid );
		if ( ! $product || ! wp_verify_nonce( $nonce, 'mtq_product_' . $pid ) ) {
			mtf_back( $product ? get_permalink( $pid ) : $acct, 'That form has expired. Please try again.', 'error' );
		}
		$qty   = max( 1, min( 9999, absint( $_POST['qty'] ?? 1 ) ) );
		$order = mtq_create( [ [ 'product_id' => $pid, 'variation_id' => 0, 'qty' => $qty, 'variation' => [] ] ], '' );
		if ( is_wp_error( $order ) ) {
			mtf_back( get_permalink( $pid ), 'Sorry, the quote couldn&rsquo;t be sent. Please call 03 9792 2243.', 'error' );
		}
		mtf_back( mtq_url( $order ), 'Thanks, your quote request #Q' . $order->get_order_number() . ' has been sent. We&rsquo;ll email you when it&rsquo;s priced.' );
	}

	if ( in_array( $action, [ 'quote_accept', 'quote_decline', 'quote_again' ], true ) ) {
		$order = wc_get_order( absint( $_POST['order_id'] ?? 0 ) );
		$what  = substr( $action, 6 );
		if ( ! mtq_owned( $order ) || ! wp_verify_nonce( $nonce, 'mtq_' . $what . '_' . $order->get_id() ) ) {
			mtf_back( mtq_url(), 'That quote couldn&rsquo;t be found or the form has expired.', 'error' );
		}
		if ( 'accept' === $what ) {
			if ( ! $order->has_status( 'mt-quote' ) || mtq_expired( $order ) ) {
				mtf_back( mtq_url( $order ), 'This quote can no longer be accepted. Please request it again.', 'error' );
			}
			$order->update_meta_data( '_mt_quote_accepted', time() );
			$order->update_status( 'pending', 'Quote accepted by the customer.' );
			mtf_mail( mtf_staff_email(), 'Quote #Q' . $order->get_order_number() . ' accepted', 'Quote accepted', '<p>The customer accepted quote #Q' . esc_html( $order->get_order_number() ) . ' (' . wp_kses_post( $order->get_formatted_order_total() ) . '). It is now awaiting payment.</p>' . mtf_button( $order->get_edit_order_url(), 'Open the order' ) );
			if ( $order->needs_payment() ) {
				wp_safe_redirect( $order->get_checkout_payment_url() );
				exit;
			}
			mtf_back( mtq_url( $order ), 'Thanks, your quote has been accepted.' );
		}
		if ( 'decline' === $what ) {
			if ( ! $order->has_status( [ 'mt-quote', 'mt-quote-req' ] ) ) {
				mtf_back( mtq_url( $order ), '' );
			}
			$order->update_meta_data( '_mt_quote_declined', time() );
			$order->update_status( 'cancelled', 'Quote declined by the customer.' );
			mtf_back( mtq_url( $order ), 'The quote has been declined.' );
		}
		// Request again: a new quote request with the same items.
		$items = [];
		foreach ( $order->get_items() as $item ) {
			$items[] = [ 'product_id' => $item->get_product_id(), 'variation_id' => $item->get_variation_id(), 'qty' => (float) $item->get_quantity(), 'variation' => [] ];
		}
		$new = mtq_create( $items, 'Requested again from quote #Q' . $order->get_order_number() . '.' );
		mtf_back( is_wp_error( $new ) ? mtq_url( $order ) : mtq_url( $new ), is_wp_error( $new ) ? 'Sorry, that didn&rsquo;t work. Please call 03 9792 2243.' : 'Thanks, we&rsquo;ve asked for an updated quote (#Q' . $new->get_order_number() . ').', is_wp_error( $new ) ? 'error' : 'success' );
	}

	if ( 'claim_new' === $action ) {
		$back = mtc_url() . '#new-claim';
		if ( ! wp_verify_nonce( $nonce, 'mtc_new' ) ) {
			mtf_back( $back, 'That form has expired. Please try again.', 'error' );
		}
		$order = wc_get_order( absint( $_POST['order_id'] ?? 0 ) );
		if ( ! $order || (int) $order->get_customer_id() !== get_current_user_id() ) {
			mtf_back( $back, 'Please choose one of your orders.', 'error' );
		}
		$type    = sanitize_key( wp_unslash( $_POST['type'] ?? '' ) );
		$outcome = sanitize_key( wp_unslash( $_POST['outcome'] ?? '' ) );
		$desc    = trim( sanitize_textarea_field( wp_unslash( $_POST['description'] ?? '' ) ) );
		$posted  = isset( $_POST['items'][ $order->get_id() ] ) && is_array( $_POST['items'][ $order->get_id() ] ) ? wp_unslash( $_POST['items'][ $order->get_id() ] ) : []; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$items   = [];
		foreach ( $order->get_items() as $item_id => $item ) {
			if ( ! empty( $posted[ $item_id ]['on'] ) ) {
				$max     = max( 1, (int) $item->get_quantity() );
				$items[] = [ 'item_id' => (int) $item_id, 'name' => $item->get_name(), 'qty' => max( 1, min( $max, absint( $posted[ $item_id ]['qty'] ?? 1 ) ) ) ];
			}
		}
		if ( ! isset( mtc_types()[ $type ] ) || ! $items || '' === $desc ) {
			mtf_back( $back, 'Please choose what happened, tick at least one item and describe the problem.', 'error' );
		}
		if ( ! isset( mtc_outcomes()[ $outcome ] ) ) {
			$outcome = '';
		}
		// Files: up to 5, 8 MB each, images or PDF.
		$files = [];
		if ( ! empty( $_FILES['photos']['name'] ) && is_array( $_FILES['photos']['name'] ) ) {
			$count = count( array_filter( $_FILES['photos']['name'] ) );
			if ( $count > 5 ) {
				mtf_back( $back, 'Please attach up to 5 files.', 'error' );
			}
			foreach ( array_keys( $_FILES['photos']['name'] ) as $i ) {
				if ( empty( $_FILES['photos']['name'][ $i ] ) || UPLOAD_ERR_NO_FILE === $_FILES['photos']['error'][ $i ] ) {
					continue;
				}
				$f = [
					'name'     => sanitize_file_name( wp_unslash( $_FILES['photos']['name'][ $i ] ) ),
					'type'     => sanitize_mime_type( $_FILES['photos']['type'][ $i ] ),
					'tmp_name' => $_FILES['photos']['tmp_name'][ $i ], // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
					'error'    => (int) $_FILES['photos']['error'][ $i ],
					'size'     => (int) $_FILES['photos']['size'][ $i ],
				];
				$check = wp_check_filetype_and_ext( $f['tmp_name'], $f['name'], [ 'jpg|jpeg|jpe' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp', 'pdf' => 'application/pdf' ] );
				if ( UPLOAD_ERR_OK !== $f['error'] || $f['size'] > 8 * MB_IN_BYTES || ! $check['type'] ) {
					mtf_back( $back, 'Each file must be a JPG, PNG, WebP or PDF of up to 8 MB.', 'error' );
				}
				$files[] = $f;
			}
		}
		$user  = wp_get_current_user();
		$claim = wp_insert_post( [
			'post_type'   => 'mt_claim',
			'post_status' => 'publish',
			'post_author' => $user->ID,
			'post_title'  => 'Order #' . $order->get_order_number() . ' · ' . mtc_types()[ $type ] . ' · ' . $user->display_name,
		], true );
		if ( is_wp_error( $claim ) ) {
			mtf_back( $back, 'Sorry, the claim couldn&rsquo;t be saved. Please call 03 9792 2243.', 'error' );
		}
		update_post_meta( $claim, '_mt_order', $order->get_id() );
		update_post_meta( $claim, '_mt_type', $type );
		update_post_meta( $claim, '_mt_outcome', $outcome );
		update_post_meta( $claim, '_mt_items', $items );
		update_post_meta( $claim, '_mt_desc', $desc );
		update_post_meta( $claim, '_mt_status', 'received' );
		if ( $files ) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
			require_once ABSPATH . 'wp-admin/includes/media.php';
			require_once ABSPATH . 'wp-admin/includes/image.php';
			foreach ( $files as $f ) {
				media_handle_sideload( $f, $claim, 'Claim #R' . $claim . ' · ' . $f['name'] );
			}
		}
		$order->add_order_note( 'Resolution Centre claim #R' . $claim . ' opened by the customer (' . mtc_types()[ $type ] . ').' );
		$list = '<ul>';
		foreach ( $items as $it ) {
			$list .= '<li>' . esc_html( $it['name'] . ' × ' . $it['qty'] ) . '</li>';
		}
		$list .= '</ul>';
		mtf_mail( mtf_staff_email(), 'New claim #R' . $claim . ' (' . mtc_types()[ $type ] . ') on order #' . $order->get_order_number(), 'New Resolution Centre claim',
			'<p>' . esc_html( $user->display_name . ' (' . $user->user_email . ')' ) . ' opened a claim on order #' . esc_html( $order->get_order_number() ) . '.</p><p><strong>Type:</strong> ' . esc_html( mtc_types()[ $type ] ) . '<br><strong>Would like:</strong> ' . esc_html( $outcome ? mtc_outcomes()[ $outcome ] : 'Not specified' ) . '</p>' . $list . '<p>' . nl2br( esc_html( $desc ) ) . '</p>'
			. mtf_button( admin_url( 'post.php?post=' . $claim . '&action=edit' ), 'Open the claim' ) );
		mtf_mail( $user->user_email, 'We received your claim #R' . $claim, 'Claim received',
			'<p>Hi ' . esc_html( $user->first_name ? $user->first_name : $user->display_name ) . ',</p><p>Thanks, we&rsquo;ve received your claim on order #' . esc_html( $order->get_order_number() ) . ' and will reply within 1 business day.</p>' . $list . mtf_button( mtc_url( $claim ), 'View your claim' ) );
		mtf_back( mtc_url( $claim ), 'Thanks, your claim #R' . $claim . ' has been sent. We&rsquo;ll reply within 1 business day.' );
	}
}, 30 );
