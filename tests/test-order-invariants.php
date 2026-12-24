<?php
/**
 * Integration regression test suite verifying ALL v1.1.0 audit & re-audit blockers
 * inside real WordPress (PHP CLI / WordPress Playground / isolated MySQL/MariaDB staging).
 *
 * Run via WP-CLI: wp eval-file tests/test-order-invariants.php
 *
 * @package PingCommerce
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function pingc_assert( $cond, $label ) {
	if ( ! $cond ) {
		throw new RuntimeException( 'FAIL: ' . $label );
	}
	echo "PASS: {$label}\n";
}

function pingc_rest_post( $route, $body ) {
	$req = new WP_REST_Request( 'POST', $route );
	$req->set_header( 'Content-Type', 'application/json' );
	$req->set_body( wp_json_encode( $body ) );
	return rest_do_request( $req );
}

global $wpdb;
$orig_settings = get_option( 'pingc_settings', array() );

update_option(
	'pingc_settings',
	array_merge(
		PingC_Activator::get_default_settings(),
		array(
			'currency'              => 'BDT',
			'whatsapp_number'       => '8801712345678',
			'stock_deduction_stage' => 'confirmed',
			'delivery_inside_fee'   => 60,
			'delivery_outside_fee'  => 120,
			'delivery_pickup_fee'   => 0,
			'cod_enabled'           => 1,
			'bkash_enabled'         => 0,
			'bkash_number'          => '',
			'coupons'               => array(
				array(
					'code'   => 'SAVE10',
					'type'   => 'percent',
					'amount' => 10,
				),
			),
		)
	)
);

PingC_Migrator::run_migrations();

$created_orders = array();
$created_posts  = array();

// Create synthetic multi-attribute product & simple product.
$pid = wp_insert_post(
	array(
		'post_type'   => 'pingc_product',
		'post_status' => 'publish',
		'post_title'  => 'Audit Var Item',
	)
);
$created_posts[] = $pid;
update_post_meta( $pid, '_pingc_price', 100 );
update_post_meta( $pid, '_pingc_sale_price', 200 );
update_post_meta( $pid, '_pingc_stock', 5 );
update_post_meta(
	$pid,
	'_pingc_variations',
	wp_json_encode(
		array(
			array( 'type' => 'Size', 'label' => 'Large', 'price' => 160 ),
			array( 'type' => 'Size', 'label' => 'Medium', 'price' => 140 ),
			array( 'type' => 'Color', 'label' => 'Blue', 'price' => 120 ),
		)
	)
);

$spid = wp_insert_post(
	array(
		'post_type'   => 'pingc_product',
		'post_status' => 'publish',
		'post_title'  => 'Audit Simple Item',
	)
);
$created_posts[] = $spid;
update_post_meta( $spid, '_pingc_price', 100 );
update_post_meta( $spid, '_pingc_sale_price', 200 );
update_post_meta( $spid, '_pingc_stock', 5 );

// --- Original P0 checks ---
$base = PingC_Pricing_Service::get_product_base_pricing( $spid );
pingc_assert( 100.0 === $base['active'] && false === $base['has_sale'], 'P0-06 sale > regular rejected' );
pingc_assert( is_wp_error( PingC_Pricing_Service::resolve_selection( $pid, '' ) ), 'P0-01 empty variation rejected' );
pingc_assert( is_wp_error( PingC_Pricing_Service::resolve_selection( $pid, 'FakeOption' ) ), 'P0-01 unknown variation rejected' );
pingc_assert( is_wp_error( PingC_Pricing_Service::resolve_selection( $pid, 'Large' ) ), 'P0-01 incomplete multi-attr rejected' );
$s1 = PingC_Pricing_Service::resolve_selection( $pid, 'Large / Blue' );
$s2 = PingC_Pricing_Service::resolve_selection( $pid, 'Blue / Large' );
pingc_assert( ! is_wp_error( $s1 ) && 160.0 === $s1['price'] && 160.0 === $s2['price'], 'P0-01 order-independent max price' );
pingc_assert( is_wp_error( PingC_Pricing_Service::quote_cart( array( array( 'product_id' => $pid, 'variation' => 'Large / Blue', 'qty' => 4 ), array( 'product_id' => $pid, 'variation' => 'Medium / Blue', 'qty' => 4 ) ), 'inside_dhaka' ) ), 'P0-02 aggregated 4+4 > 5 rejected' );
pingc_assert( is_wp_error( PingC_Pricing_Service::quote_cart( array( array( 'product_id' => $spid, 'variation' => '', 'qty' => 9 ) ), 'inside_dhaka' ) ), 'P0-02 qty 9 > 5 rejected' );
pingc_assert( is_wp_error( PingC_Order_Validator::validate( array( 'customer_name' => 'T', 'phone' => '01712345678', 'address' => 'D', 'delivery_method' => 'inside_dhaka', 'payment_method' => 'bkash', 'trxid' => 'TX1234', 'items' => array( array( 'product_id' => $spid, 'variation' => '', 'qty' => 1 ) ) ) ) ), 'P0-03 disabled bkash rejected' );
pingc_assert( is_wp_error( PingC_Order_Validator::validate( array( 'customer_name' => 'T', 'phone' => '01712345678', 'address' => 'D', 'delivery_method' => 'teleport', 'payment_method' => 'cod', 'items' => array( array( 'product_id' => $spid, 'variation' => '', 'qty' => 1 ) ) ) ) ), 'P0-03 unknown delivery rejected' );

// --- RE-AUDIT BLOCKER 3: quote_hash enforcement ---
$q1 = PingC_Pricing_Service::quote_cart( array( array( 'product_id' => $spid, 'variation' => '', 'qty' => 2 ) ), 'inside_dhaka', 'SAVE10' );
pingc_assert( ! is_wp_error( $q1 ) && ! empty( $q1['quote_hash'] ), 'Blocker 3 quote_hash generated' );

$raw_no_hash = PingC_Order_Validator::validate(
	array(
		'customer_name'   => 'Test Buyer',
		'phone'           => '01712345678',
		'address'         => 'Dhaka',
		'delivery_method' => 'inside_dhaka',
		'payment_method'  => 'cod',
		'coupon_code'     => 'SAVE10',
		'idempotency_key' => 'bl3-nohash-' . uniqid(),
		'items'           => array( array( 'product_id' => $spid, 'variation' => '', 'qty' => 2 ) ),
	)
);
$no_hash_res = PingC_Order_Manager::create_order( $raw_no_hash );
pingc_assert( is_wp_error( $no_hash_res ) && 'quote_changed' === $no_hash_res->get_error_code(), 'Blocker 3 missing quote_hash returns 409 quote_changed' );

// Change price from 100 -> 150 while customer holds stale quote_hash!
update_post_meta( $spid, '_pingc_price', 150 );
$stale_req               = $raw_no_hash;
$stale_req['quote_hash'] = $q1['quote_hash'];
$stale_res               = PingC_Order_Manager::create_order( $stale_req );
$stale_data              = is_wp_error( $stale_res ) ? $stale_res->get_error_data() : array();
pingc_assert( is_wp_error( $stale_res ) && 'quote_changed' === $stale_res->get_error_code() && isset( $stale_data['quote']['subtotal'] ) && 300.0 === (float) $stale_data['quote']['subtotal'], 'Blocker 3 stale quote_hash returns 409 with fresh 300 quote' );

// Restore price 100 and submit with valid quote_hash.
update_post_meta( $spid, '_pingc_price', 100 );
$idem_key = 'bl1-idem-' . uniqid();
$ok_req   = array(
	'customer_name'   => 'Test Buyer',
	'phone'           => '01712345678',
	'address'         => 'Dhaka',
	'delivery_method' => 'inside_dhaka',
	'payment_method'  => 'cod',
	'coupon_code'     => 'SAVE10',
	'idempotency_key' => $idem_key,
	'quote_hash'      => $q1['quote_hash'],
	'items'           => array( array( 'product_id' => $spid, 'variation' => '', 'qty' => 2 ) ),
);
$o1 = PingC_Order_Manager::create_order( PingC_Order_Validator::validate( $ok_req ) );
pingc_assert( ! is_wp_error( $o1 ) && 240.0 === (float) $o1['total'], 'Blocker 3 matching quote_hash creates order (total 240)' );
$created_orders[] = $o1['order_id'];

// --- RE-AUDIT BLOCKER 1: Idempotency replay AFTER stock depletion, price mutation, AND disabled WhatsApp/payment! ---
update_post_meta( $spid, '_pingc_stock', 0 );
update_post_meta( $spid, '_pingc_price', 999 );
$cur_s                    = get_option( 'pingc_settings', array() );
$cur_s['whatsapp_number'] = '';
$cur_s['cod_enabled']     = 0;
update_option( 'pingc_settings', $cur_s );

$replay_direct = PingC_Order_Manager::create_order( $ok_req );
pingc_assert( ! is_wp_error( $replay_direct ) && true === $replay_direct['idempotent_replay'] && $o1['order_id'] === $replay_direct['order_id'] && 240.0 === (float) $replay_direct['total'], 'Blocker 1 direct replay succeeds after stock=0 & price=999 & disabled store' );

// Verify REST endpoint ALSO replays BEFORE WhatsApp/payment availability checks!
if ( function_exists( 'rest_do_request' ) ) {
	if ( ! did_action( 'rest_api_init' ) ) {
		do_action( 'rest_api_init' );
	}
	PingC_REST_API::register_routes();
	$rest_replay = pingc_rest_post( '/pingc/v1/orders', $ok_req );
	$rest_data   = $rest_replay->get_data();
	pingc_assert( 200 === $rest_replay->get_status() && ! empty( $rest_data['idempotent_replay'] ) && (int) $rest_data['order_id'] === (int) $o1['order_id'], 'Blocker 1 REST replay bypasses disabled WhatsApp/payment/stock checks (status=' . $rest_replay->get_status() . ', body=' . wp_json_encode( $rest_data ) . ')' );
}

// Different payload with same key MUST return 409 idempotency_conflict (even after stock=0!).
$conflict_req          = $ok_req;
$conflict_req['items'] = array( array( 'product_id' => $spid, 'variation' => '', 'qty' => 3 ) );
$conflict_res          = PingC_Order_Manager::create_order( $conflict_req );
pingc_assert( is_wp_error( $conflict_res ) && 'idempotency_conflict' === $conflict_res->get_error_code(), 'Blocker 1 different payload with same key returns 409 conflict' );

// Restore settings & stock for Blocker 2 tests.
$cur_s['whatsapp_number'] = '8801712345678';
$cur_s['cod_enabled']     = 1;
update_option( 'pingc_settings', $cur_s );
update_post_meta( $spid, '_pingc_price', 100 );
update_post_meta( $spid, '_pingc_stock', 5 );

// --- RE-AUDIT BLOCKER 2: Strict transactional stock & status lifecycle ---
pingc_assert( is_wp_error( PingC_Order_Manager::update_status( 999999, 'confirmed' ) ), 'P1-05 missing order ID returns 404 WP_Error' );

// Confirm (5 -> 3), double-deduct idempotent no-op, cancel (3 -> 5), double-restore no-op, re-confirm (5 -> 3)!
$c1 = PingC_Order_Manager::update_status( $o1['order_id'], 'confirmed' );
pingc_assert( true === $c1 && 3 === (int) get_post_meta( $spid, '_pingc_stock', true ), 'Blocker 2 confirm deducts 2 (5 -> 3)' );
$d_dup = PingC_Order_Manager::deduct_stock_for_order( $o1['order_id'] );
pingc_assert( true === $d_dup && 3 === (int) get_post_meta( $spid, '_pingc_stock', true ), 'Blocker 2 duplicate deduct is safe no-op (stays 3)' );
$c2 = PingC_Order_Manager::update_status( $o1['order_id'], 'cancelled' );
pingc_assert( true === $c2 && 5 === (int) get_post_meta( $spid, '_pingc_stock', true ), 'Blocker 2 cancel restores 2 (3 -> 5)' );
$r_dup = PingC_Order_Manager::restore_stock_for_order( $o1['order_id'] );
pingc_assert( false === $r_dup && 5 === (int) get_post_meta( $spid, '_pingc_stock', true ), 'Blocker 2 duplicate restore is safe no-op (stays 5)' );
$c3 = PingC_Order_Manager::update_status( $o1['order_id'], 'confirmed' );
pingc_assert( true === $c3 && 3 === (int) get_post_meta( $spid, '_pingc_stock', true ), 'Blocker 2 re-confirm cancelled order deducts 2 (5 -> 3) with unique ledger event' );

$ledger_table = $wpdb->prefix . 'pingc_stock_ledger';
$ledger_rows  = $wpdb->get_results( $wpdb->prepare( 'SELECT event_type, qty_delta FROM %i WHERE order_id = %d ORDER BY id ASC', $ledger_table, $o1['order_id'] ), ARRAY_A );
pingc_assert( 3 === count( $ledger_rows ), 'Blocker 2 exact 3 ledger events (deduct, restore, deduct_2)' );

// New -> Delivered enforces deduction!
$q2 = PingC_Pricing_Service::quote_cart( array( array( 'product_id' => $spid, 'variation' => '', 'qty' => 2 ) ), 'inside_dhaka' );
$o2 = PingC_Order_Manager::create_order(
	array(
		'customer_name'   => 'Test Two',
		'phone'           => '01712345678',
		'address'         => 'Dhaka',
		'delivery_method' => 'inside_dhaka',
		'payment_method'  => 'cod',
		'idempotency_key' => 'bl2-deliv-' . uniqid(),
		'quote_hash'      => $q2['quote_hash'],
		'require_quote'   => true,
		'items'           => array( array( 'product_id' => $spid, 'variation' => '', 'qty' => 2 ) ),
	)
);
$created_orders[] = $o2['order_id'];
$deliv_res        = PingC_Order_Manager::update_status( $o2['order_id'], 'delivered' );
pingc_assert( true === $deliv_res && 1 === (int) get_post_meta( $spid, '_pingc_stock', true ), 'Blocker 2 new -> delivered deducts 2 (3 -> 1)' );

// Insufficient stock on confirm MUST fail cleanly (1 available, need 2)!
$q3_fail_order = PingC_Order_Manager::create_order(
	array(
		'customer_name'   => 'Test Short',
		'phone'           => '01712345678',
		'address'         => 'Dhaka',
		'delivery_method' => 'inside_dhaka',
		'payment_method'  => 'cod',
		'idempotency_key' => 'bl2-short-' . uniqid(),
		'quote_hash'      => PingC_Pricing_Service::quote_cart( array( array( 'product_id' => $spid, 'variation' => '', 'qty' => 1 ) ), 'inside_dhaka' )['quote_hash'],
		'require_quote'   => true,
		'items'           => array( array( 'product_id' => $spid, 'variation' => '', 'qty' => 1 ) ),
	)
);
$created_orders[] = $q3_fail_order['order_id'];
update_post_meta( $spid, '_pingc_stock', 0 );
$short_res = PingC_Order_Manager::update_status( $q3_fail_order['order_id'], 'confirmed' );
$short_ord = PingC_Order_Manager::get_order( $q3_fail_order['order_id'] );
pingc_assert( is_wp_error( $short_res ) && 'new' === $short_ord['status'] && 'none' === $short_ord['stock_state'], 'Blocker 2 insufficient stock rolls back status & stock_state cleanly' );

// Missing _pingc_stock meta row (0 affected rows on UPDATE) MUST fail loudly (never silently return true)!
delete_post_meta( $spid, '_pingc_stock' );
$zero_aff = PingC_Order_Manager::update_status( $q3_fail_order['order_id'], 'confirmed' );
pingc_assert( is_wp_error( $zero_aff ), 'Blocker 2 missing stock row (0 affected rows) fails loudly' );

// Cleanup synthetic records & restore settings.
foreach ( $created_orders as $coid ) {
	PingC_Order_Manager::delete_order( $coid );
}
foreach ( $created_posts as $cpid ) {
	wp_delete_post( $cpid, true );
}
update_option( 'pingc_settings', $orig_settings );

echo "ALL BACKEND RE-AUDIT REGRESSION TESTS PASSED!\n";
