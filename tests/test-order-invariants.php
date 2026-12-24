<?php
/**
 * Integration test suite verifying ALL audit P0/P1 invariants inside real WordPress.
 *
 * Run via WordPress Playground runPHP or WP-CLI:
 * wp eval-file tests/test-order-invariants.php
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

// Configure deterministic settings for tests.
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

// Ensure schema migration is current.
PingC_Migrator::run_migrations();

// Create synthetic test product with multi-attribute variations & stock 5.
$pid = wp_insert_post(
	array(
		'post_type'   => 'pingc_product',
		'post_status' => 'publish',
		'post_title'  => 'Audit Test Item',
	)
);
update_post_meta( $pid, '_pingc_price', 100 );
update_post_meta( $pid, '_pingc_sale_price', 200 ); // Invalid: sale > regular!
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

// Simple product for sale > regular test.
$spid = wp_insert_post(
	array(
		'post_type'   => 'pingc_product',
		'post_status' => 'publish',
		'post_title'  => 'Audit Simple Item',
	)
);
update_post_meta( $spid, '_pingc_price', 100 );
update_post_meta( $spid, '_pingc_sale_price', 200 ); // Invalid: sale > regular!
update_post_meta( $spid, '_pingc_stock', 5 );

// 1. P0-06: sale 200 > base 100 MUST charge 100.
$base = PingC_Pricing_Service::get_product_base_pricing( $spid );
pingc_assert( 100.0 === $base['active'] && false === $base['has_sale'], 'P0-06 sale > regular rejected' );

// 2. P0-01: Empty / unknown / incomplete variation MUST fail.
pingc_assert( is_wp_error( PingC_Pricing_Service::resolve_selection( $pid, '' ) ), 'P0-01 empty variation rejected' );
pingc_assert( is_wp_error( PingC_Pricing_Service::resolve_selection( $pid, 'FakeOption' ) ), 'P0-01 unknown variation rejected' );
pingc_assert( is_wp_error( PingC_Pricing_Service::resolve_selection( $pid, 'Large' ) ), 'P0-01 incomplete multi-attr rejected' );

// 3. P0-01: Order-independent multi-attribute pricing (max).
$s1 = PingC_Pricing_Service::resolve_selection( $pid, 'Large / Blue' );
$s2 = PingC_Pricing_Service::resolve_selection( $pid, 'Blue / Large' );
pingc_assert( ! is_wp_error( $s1 ) && 160.0 === $s1['price'], 'P0-01 Large / Blue = 160' );
pingc_assert( ! is_wp_error( $s2 ) && 160.0 === $s2['price'], 'P0-01 Blue / Large = 160 (order-independent)' );

// 4. P0-02: Aggregated stock check (4 + 4 on stock 5 MUST fail) & NO silent qty mutation (9 on stock 5 MUST fail).
$agg = PingC_Pricing_Service::quote_cart(
	array(
		array( 'product_id' => $pid, 'variation' => 'Large / Blue', 'qty' => 4 ),
		array( 'product_id' => $pid, 'variation' => 'Medium / Blue', 'qty' => 4 ),
	),
	'inside_dhaka'
);
pingc_assert( is_wp_error( $agg ), 'P0-02 aggregated 4+4 > stock 5 rejected' );
$over = PingC_Pricing_Service::quote_cart(
	array(
		array( 'product_id' => $spid, 'variation' => '', 'qty' => 9 ),
	),
	'inside_dhaka'
);
pingc_assert( is_wp_error( $over ), 'P0-02 qty 9 > stock 5 rejected (no silent mutation)' );

// 5. P0-03: Disabled payment & unknown delivery MUST fail.
$dis_pay = PingC_Order_Validator::validate(
	array(
		'customer_name'   => 'Test',
		'phone'           => '01712345678',
		'address'         => 'Dhaka',
		'delivery_method' => 'inside_dhaka',
		'payment_method'  => 'bkash',
		'trxid'           => 'TX12345',
		'items'           => array( array( 'product_id' => $spid, 'variation' => '', 'qty' => 1 ) ),
	)
);
pingc_assert( is_wp_error( $dis_pay ), 'P0-03 disabled bkash rejected' );

$bad_del = PingC_Order_Validator::validate(
	array(
		'customer_name'   => 'Test',
		'phone'           => '01712345678',
		'address'         => 'Dhaka',
		'delivery_method' => 'teleport',
		'payment_method'  => 'cod',
		'items'           => array( array( 'product_id' => $spid, 'variation' => '', 'qty' => 1 ) ),
	)
);
pingc_assert( is_wp_error( $bad_del ), 'P0-03 unknown delivery rejected' );

// 6. P0-04: Idempotency replay returns same order_id; different payload returns 409.
$valid_req = PingC_Order_Validator::validate(
	array(
		'customer_name'   => 'Test',
		'phone'           => '01712345678',
		'address'         => 'Dhaka',
		'delivery_method' => 'inside_dhaka',
		'payment_method'  => 'cod',
		'coupon_code'     => 'SAVE10',
		'idempotency_key' => 'audit-idem-' . uniqid(),
		'items'           => array( array( 'product_id' => $spid, 'variation' => '', 'qty' => 2 ) ),
	)
);
$o1 = PingC_Order_Manager::create_order( $valid_req );
$o2 = PingC_Order_Manager::create_order( $valid_req );
pingc_assert( ! is_wp_error( $o1 ) && ! is_wp_error( $o2 ) && $o1['order_id'] === $o2['order_id'], 'P0-04 idempotent replay returns same order' );
pingc_assert( 240.0 === $o1['total'], 'P0-06 server total: 200 - 20 + 60 = 240' );

$diff_req          = $valid_req;
$diff_req['items'] = array( array( 'product_id' => $spid, 'variation' => '', 'qty' => 3 ) );
$o3                = PingC_Order_Manager::create_order( $diff_req );
pingc_assert( is_wp_error( $o3 ) && 'idempotency_conflict' === $o3->get_error_code(), 'P0-04 different payload with same key rejected (409)' );

// 7. P0-02 & P1-05: Stock deducted on confirm, restored on cancel, missing ID returns 404.
$missing = PingC_Order_Manager::update_status( 999999, 'confirmed' );
pingc_assert( is_wp_error( $missing ) && 'not_found' === $missing->get_error_code(), 'P1-05 missing order ID returns 404 WP_Error' );

$c1 = PingC_Order_Manager::update_status( $o1['order_id'], 'confirmed' );
pingc_assert( true === $c1 && 3 === (int) get_post_meta( $spid, '_pingc_stock', true ), 'P0-02 confirm deducts 2 (5 -> 3)' );

$c2 = PingC_Order_Manager::update_status( $o1['order_id'], 'cancelled' );
pingc_assert( true === $c2 && 5 === (int) get_post_meta( $spid, '_pingc_stock', true ), 'P0-02 cancel restores 2 (3 -> 5)' );

// 8. P0-02: new -> delivered MUST deduct stock (no skipped deduction!).
$o4_req                    = $valid_req;
$o4_req['idempotency_key'] = 'audit-idem-deliv-' . uniqid();
$o4                        = PingC_Order_Manager::create_order( $o4_req );
$d1                        = PingC_Order_Manager::update_status( $o4['order_id'], 'delivered' );
pingc_assert( true === $d1 && 3 === (int) get_post_meta( $spid, '_pingc_stock', true ), 'P0-02 new -> delivered deducts 2 (5 -> 3)' );

// 9. P1-01: Empty WhatsApp number blocks guest checkout.
$cur = get_option( 'pingc_settings', array() );
$cur['whatsapp_number'] = '';
update_option( 'pingc_settings', $cur );
$no_wa = PingC_Order_Validator::validate(
	array(
		'customer_name'   => 'Test',
		'phone'           => '01712345678',
		'address'         => 'Dhaka',
		'delivery_method' => 'inside_dhaka',
		'payment_method'  => 'cod',
		'items'           => array( array( 'product_id' => $spid, 'variation' => '', 'qty' => 1 ) ),
	)
);
pingc_assert( is_wp_error( $no_wa ) && 'store_not_configured' === $no_wa->get_error_code(), 'P1-01 empty WhatsApp number blocks checkout' );

// Cleanup synthetic test records & restore settings.
PingC_Order_Manager::delete_order( $o1['order_id'] );
PingC_Order_Manager::delete_order( $o4['order_id'] );
wp_delete_post( $pid, true );
wp_delete_post( $spid, true );
update_option( 'pingc_settings', $orig_settings );

echo "ALL BACKEND AUDIT INVARIANT TESTS PASSED!\n";
