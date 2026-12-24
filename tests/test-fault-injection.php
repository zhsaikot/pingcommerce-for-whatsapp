<?php
/**
 * Isolated PHP CLI fault-injection harness for PingC_Order_Manager.
 * Tests rollback on ledger INSERT failure, stock UPDATE false/0 failure, COMMIT failure,
 * concurrent unique-key collision recovery, and serialized double-confirm/cancel gates.
 *
 * Run: php tests/test-fault-injection.php
 */

define( 'ABSPATH', __DIR__ . '/../' );
define( 'ARRAY_A', 'ARRAY_A' );
define( 'PINGC_VERSION', '1.1.0' );
define( 'PINGC_DB_VERSION', '1.1.0' );

class WP_Error {
	public $code;
	public $message;
	public $data;
	public function __construct( $code = '', $message = '', $data = array() ) {
		$this->code    = $code;
		$this->message = $message;
		$this->data    = $data;
	}
	public function get_error_code() { return $this->code; }
	public function get_error_message() { return $this->message; }
	public function get_error_data() { return $this->data; }
}

function is_wp_error( $x ) { return $x instanceof WP_Error; }
function __( $s ) { return $s; }
function absint( $v ) { return abs( (int) $v ); }
function sanitize_key( $v ) { return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $v ) ); }
function sanitize_text_field( $v ) { return trim( strip_tags( (string) $v ) ); }
function sanitize_textarea_field( $v ) { return trim( strip_tags( (string) $v ) ); }
function sanitize_hex_color( $v ) { return preg_match( '/^#[0-9a-fA-F]{6}$/', (string) $v ) ? $v : ''; }
function wp_json_encode( $v ) { return json_encode( $v ); }
function wp_generate_password() { return 'ABCDEF123456'; }
function current_time() { return '2026-12-24 12:00:00'; }
function wp_salt() { return 'test-salt'; }
function get_bloginfo() { return 'Test Store'; }
function get_the_title( $id ) { return 'Product #' . $id; }
function get_the_post_thumbnail_url() { return ''; }
function wp_cache_delete( $id, $grp ) { unset( $GLOBALS['_meta_cache'][ $id ] ); }
function get_option( $k, $def = false ) { return array_key_exists( $k, $GLOBALS['_opts'] ) ? $GLOBALS['_opts'][ $k ] : $def; }
function update_option( $k, $v ) { $GLOBALS['_opts'][ $k ] = $v; return true; }
function delete_option( $k ) { unset( $GLOBALS['_opts'][ $k ] ); return true; }
function get_post( $id ) { return $GLOBALS['_posts'][ $id ] ?? null; }
function get_post_meta( $id, $k ) {
	if ( isset( $GLOBALS['_meta_cache'][ $id ][ $k ] ) ) {
		return $GLOBALS['_meta_cache'][ $id ][ $k ];
	}
	$val = $GLOBALS['_meta'][ $id ][ $k ] ?? '';
	$GLOBALS['_meta_cache'][ $id ][ $k ] = $val;
	return $val;
}
function update_post_meta( $id, $k, $v ) { $GLOBALS['_meta'][ $id ][ $k ] = $v; unset( $GLOBALS['_meta_cache'][ $id ] ); return true; }
function pingc_get_settings() { return $GLOBALS['_opts']['pingc_settings']; }
function pingc_format_price( $amt, $cur = 'BDT' ) { return ( 'BDT' === $cur ? '৳' : '$' ) . number_format( (float) $amt, 0 ); }
define( 'DAY_IN_SECONDS', 86400 );

class FakeTxWPDB {
	public $prefix = 'wp_';
	public $postmeta = 'wp_postmeta';
	public $insert_id = 0;
	public $orders = array();
	public $items = array();
	public $ledger = array();
	public $tx_snapshot = null;
	public $next_id = 1;

	// Fault injection switches.
	public $fail_ledger_insert = false;
	public $fail_commit = false;
	public $fail_stock_update_false = false;
	public $fail_stock_update_zero = false;
	public $simulate_unique_collision_with = null;

	public function esc_like( $s ) { return addcslashes( $s, '_%\\' ); }

	public function prepare( $query, ...$args ) {
		if ( 1 === count( $args ) && is_array( $args[0] ) ) {
			$args = $args[0];
		}
		return array( 'sql' => $query, 'args' => $args );
	}

	public function query( $q ) {
		$sql = is_array( $q ) ? $q['sql'] : (string) $q;
		$args = is_array( $q ) ? $q['args'] : array();

		if ( 'START TRANSACTION' === $sql ) {
			$this->tx_snapshot = array(
				'orders' => $this->orders,
				'items'  => $this->items,
				'ledger' => $this->ledger,
				'meta'   => $GLOBALS['_meta'],
			);
			return true;
		}
		if ( 'ROLLBACK' === $sql ) {
			if ( null !== $this->tx_snapshot ) {
				$this->orders       = $this->tx_snapshot['orders'];
				$this->items        = $this->tx_snapshot['items'];
				$this->ledger       = $this->tx_snapshot['ledger'];
				$GLOBALS['_meta']   = $this->tx_snapshot['meta'];
				$GLOBALS['_meta_cache'] = array();
				$this->tx_snapshot  = null;
			}
			return true;
		}
		if ( 'COMMIT' === $sql ) {
			if ( $this->fail_commit ) {
				return false;
			}
			$this->tx_snapshot = null;
			return true;
		}

		// Conditional stock_state claim for deduct.
		if ( strpos( $sql, "SET stock_state = 'deducted'" ) !== false ) {
			$oid = (int) $args[1];
			if ( ! isset( $this->orders[ $oid ] ) ) {
				return 0;
			}
			if ( in_array( $this->orders[ $oid ]['stock_state'], array( 'none', 'restored' ), true ) ) {
				$this->orders[ $oid ]['stock_state'] = 'deducted';
				return 1;
			}
			return 0;
		}

		// Conditional stock_state claim for restore.
		if ( strpos( $sql, "SET stock_state = 'restored'" ) !== false ) {
			$oid = (int) $args[1];
			if ( ! isset( $this->orders[ $oid ] ) ) {
				return 0;
			}
			if ( 'deducted' === $this->orders[ $oid ]['stock_state'] ) {
				$this->orders[ $oid ]['stock_state'] = 'restored';
				return 1;
			}
			return 0;
		}

		// Stock decrement / increment SQL.
		if ( strpos( $sql, $this->postmeta ) !== false ) {
			if ( $this->fail_stock_update_false ) {
				return false;
			}
			if ( $this->fail_stock_update_zero ) {
				return 0;
			}
			$delta = (int) $args[0];
			$pid   = (int) $args[1];
			$cur   = (int) ( $GLOBALS['_meta'][ $pid ]['_pingc_stock'] ?? 0 );
			if ( strpos( $sql, ' - %d' ) !== false ) {
				$need = (int) $args[2];
				if ( $cur < $need ) {
					return 0;
				}
				$GLOBALS['_meta'][ $pid ]['_pingc_stock'] = $cur - $delta;
				return 1;
			}
			$GLOBALS['_meta'][ $pid ]['_pingc_stock'] = $cur + $delta;
			return 1;
		}

		return true;
	}

	public function get_row( $q ) {
		$sql  = $q['sql'];
		$args = $q['args'];
		if ( strpos( $sql, 'WHERE idempotency_key = %s' ) !== false ) {
			foreach ( $this->orders as $o ) {
				if ( $o['idempotency_key'] === $args[1] ) {
					return $o;
				}
			}
			return null;
		}
		if ( strpos( $sql, 'WHERE id = %d' ) !== false ) {
			return $this->orders[ (int) $args[1] ] ?? null;
		}
		return null;
	}

	public function get_results( $q ) {
		$sql  = $q['sql'];
		$args = $q['args'];
		if ( isset( $args[0] ) && 'wp_pingc_order_items' === $args[0] ) {
			$oid = (int) $args[1];
			return array_values( array_filter( $this->items, fn( $i ) => (int) $i['order_id'] === $oid ) );
		}
		if ( strpos( $sql, 'pingc_order_items' ) !== false ) {
			$oid = (int) $args[1];
			return array_values( array_filter( $this->items, fn( $i ) => (int) $i['order_id'] === $oid ) );
		}
		return array();
	}

	public function get_var( $q ) {
		$sql  = $q['sql'];
		$args = $q['args'];
		if ( strpos( $sql, 'COUNT(DISTINCT event_type)' ) !== false ) {
			$oid  = (int) $args[1];
			$base = rtrim( stripslashes( $args[2] ), '%' );
			$seen = array();
			foreach ( $this->ledger as $row ) {
				if ( (int) $row['order_id'] === $oid && 0 === strpos( $row['event_type'], $base ) ) {
					$seen[ $row['event_type'] ] = true;
				}
			}
			return count( $seen );
		}
		return 0;
	}

	public function insert( $table, $data ) {
		if ( 'wp_pingc_orders' === $table ) {
			if ( null !== $this->simulate_unique_collision_with ) {
				$winner = $this->simulate_unique_collision_with;
				$this->simulate_unique_collision_with = null;
				$this->orders[ $winner['id'] ] = $winner;
				// Simulate committed winner row from another DB connection surviving this connection's ROLLBACK.
				if ( null !== $this->tx_snapshot ) {
					$this->tx_snapshot['orders'][ $winner['id'] ] = $winner;
				}
				return false;
			}
			$id             = $this->next_id++;
			$data['id']     = $id;
			$this->orders[ $id ] = $data;
			$this->insert_id = $id;
			return 1;
		}
		if ( 'wp_pingc_order_items' === $table ) {
			$this->items[] = $data;
			return 1;
		}
		if ( 'wp_pingc_stock_ledger' === $table ) {
			if ( $this->fail_ledger_insert ) {
				return false;
			}
			$this->ledger[] = $data;
			return 1;
		}
		return 1;
	}

	public function update( $table, $data, $where ) {
		if ( 'wp_pingc_orders' === $table ) {
			$oid = (int) $where['id'];
			if ( ! isset( $this->orders[ $oid ] ) ) {
				return 0;
			}
			foreach ( $data as $k => $v ) {
				$this->orders[ $oid ][ $k ] = $v;
			}
			return 1;
		}
		return 0;
	}

	public function delete() { return 1; }
}

$wpdb = new FakeTxWPDB();
$GLOBALS['wpdb'] = $wpdb;
$GLOBALS['_opts'] = array(
	'pingc_settings' => array(
		'currency'              => 'BDT',
		'whatsapp_number'       => '8801712345678',
		'store_name'            => 'Test Shop',
		'stock_deduction_stage' => 'confirmed',
		'delivery_inside_fee'   => 60,
		'delivery_outside_fee'  => 120,
		'delivery_pickup_fee'   => 0,
		'cod_enabled'           => 1,
		'coupons'               => array(),
	),
);
$GLOBALS['_posts'] = array(
	10 => (object) array( 'ID' => 10, 'post_type' => 'pingc_product', 'post_status' => 'publish', 'post_title' => 'Item 10' ),
);
$GLOBALS['_meta'] = array(
	10 => array( '_pingc_price' => 100, '_pingc_sale_price' => '', '_pingc_stock' => 5, '_pingc_variations' => '' ),
);
$GLOBALS['_meta_cache'] = array();

require_once __DIR__ . '/../includes/class-pricing-service.php';
require_once __DIR__ . '/../includes/class-order-validator.php';
require_once __DIR__ . '/../includes/class-order-manager.php';

function assert_true( $cond, $msg ) {
	if ( ! $cond ) {
		echo "FAIL: {$msg}\n";
		var_dump( $GLOBALS['__last_err'] ?? null, $GLOBALS['wpdb']->orders[1] ?? null, get_post_meta( 10, '_pingc_stock', true ), count( $GLOBALS['wpdb']->ledger ) );
		exit( 1 );
	}
	echo "PASS: {$msg}\n";
}

// Create baseline order #1.
$q   = PingC_Pricing_Service::quote_cart( array( array( 'product_id' => 10, 'variation' => '', 'qty' => 2 ) ), 'inside_dhaka' );
$req = PingC_Order_Validator::validate( array(
	'customer_name'   => 'Buyer',
	'phone'           => '01712345678',
	'address'         => 'Dhaka',
	'delivery_method' => 'inside_dhaka',
	'payment_method'  => 'cod',
	'idempotency_key' => 'fi-key-1',
	'quote_hash'      => $q['quote_hash'],
	'items'           => array( array( 'product_id' => 10, 'variation' => '', 'qty' => 2 ) ),
) );
$o1 = PingC_Order_Manager::create_order( $req );
assert_true( ! is_wp_error( $o1 ) && 1 === $o1['order_id'], 'Baseline order #1 created' );

// FAULT 1: Stock UPDATE returns false -> rolls back status & stock_state, returns WP_Error.
$wpdb->fail_stock_update_false = true;
$r1 = PingC_Order_Manager::update_status( 1, 'confirmed' );
$wpdb->fail_stock_update_false = false;
assert_true( is_wp_error( $r1 ) && 'new' === $wpdb->orders[1]['status'] && 'none' === $wpdb->orders[1]['stock_state'] && 5 === (int) get_post_meta( 10, '_pingc_stock', true ) && 0 === count( $wpdb->ledger ), 'Fault 1: Stock UPDATE false rolls back cleanly' );

// FAULT 2: Stock UPDATE returns 0 affected rows -> NEVER returns true, rolls back.
$wpdb->fail_stock_update_zero = true;
$r2 = PingC_Order_Manager::update_status( 1, 'confirmed' );
$wpdb->fail_stock_update_zero = false;
assert_true( is_wp_error( $r2 ) && 'new' === $wpdb->orders[1]['status'] && 'none' === $wpdb->orders[1]['stock_state'] && 5 === (int) get_post_meta( 10, '_pingc_stock', true ), 'Fault 2: Stock UPDATE 0 rows fails loudly & rolls back' );

// FAULT 3: Ledger INSERT fails -> rolls back stock, stock_state, status, 0 ledger rows!
$wpdb->fail_ledger_insert = true;
$r3 = PingC_Order_Manager::update_status( 1, 'confirmed' );
$wpdb->fail_ledger_insert = false;
assert_true( is_wp_error( $r3 ) && 'new' === $wpdb->orders[1]['status'] && 'none' === $wpdb->orders[1]['stock_state'] && 5 === (int) get_post_meta( 10, '_pingc_stock', true ) && 0 === count( $wpdb->ledger ), 'Fault 3: Ledger INSERT failure rolls back stock, status & state' );

// FAULT 4: COMMIT fails -> returns WP_Error('db_commit_error') and rolls back!
$wpdb->fail_commit = true;
$r4 = PingC_Order_Manager::update_status( 1, 'confirmed' );
$wpdb->fail_commit = false;
$GLOBALS['__last_err'] = $r4;
assert_true( is_wp_error( $r4 ) && 'db_commit_error' === $r4->get_error_code() && 'new' === $wpdb->orders[1]['status'] && 'none' === $wpdb->orders[1]['stock_state'] && 5 === (int) get_post_meta( 10, '_pingc_stock', true ) && 0 === count( $wpdb->ledger ), 'Fault 4: COMMIT failure returns db_commit_error & rolls back' );

// FAULT 5: Concurrent unique-key collision on create_order recovers winner order!
$fp = PingC_Order_Manager::compute_request_fingerprint( $req );
$winner_row = $wpdb->orders[1];
$winner_row['id'] = 99;
$winner_row['order_number'] = 'TS-1099';
$winner_row['idempotency_key'] = 'fi-race-key';
$winner_row['payload_hash'] = $fp;
$wpdb->simulate_unique_collision_with = $winner_row;

$race_req = $req;
$race_req['idempotency_key'] = 'fi-race-key';
$r5 = PingC_Order_Manager::create_order( $race_req );
assert_true( ! is_wp_error( $r5 ) && true === $r5['idempotent_replay'] && 99 === $r5['order_id'], 'Fault 5: Concurrent unique-key collision recovers winner order' );

// FAULT 6: Successful confirm -> duplicate deduct no-op -> cancel -> duplicate restore no-op.
$ok_conf = PingC_Order_Manager::update_status( 1, 'confirmed' );
assert_true( true === $ok_conf && 3 === (int) get_post_meta( 10, '_pingc_stock', true ) && 1 === count( $wpdb->ledger ), 'Fault 6a: Confirm deducts 2 & writes 1 ledger event' );
$dup_conf = PingC_Order_Manager::deduct_stock_for_order( 1 );
assert_true( true === $dup_conf && 3 === (int) get_post_meta( 10, '_pingc_stock', true ) && 1 === count( $wpdb->ledger ), 'Fault 6b: Duplicate deduct is safe no-op (still 1 ledger row)' );
$ok_canc = PingC_Order_Manager::update_status( 1, 'cancelled' );
assert_true( true === $ok_canc && 5 === (int) get_post_meta( 10, '_pingc_stock', true ) && 2 === count( $wpdb->ledger ), 'Fault 6c: Cancel restores 2 & writes 1 restore event' );
$dup_rest = PingC_Order_Manager::restore_stock_for_order( 1 );
assert_true( false === $dup_rest && 5 === (int) get_post_meta( 10, '_pingc_stock', true ) && 2 === count( $wpdb->ledger ), 'Fault 6d: Duplicate restore is safe no-op (still 2 ledger rows)' );

echo "ALL 6 FAULT-INJECTION TESTS PASSED!\n";
