<?php
/**
 * Order Manager: Transactional CRUD, Idempotency, Atomic Stock Ledger & WhatsApp URL builder.
 *
 * @package PingCommerce
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Handles order persistence, stock transitions, payment status, and WhatsApp summaries.
 */
class PingC_Order_Manager {

	/**
	 * Allowed order statuses.
	 *
	 * @return array<string,string>
	 */
	public static function get_statuses() {
		return array(
			'new'       => __( 'New', 'pingcommerce-for-whatsapp' ),
			'confirmed' => __( 'Confirmed', 'pingcommerce-for-whatsapp' ),
			'preparing' => __( 'Preparing', 'pingcommerce-for-whatsapp' ),
			'delivered' => __( 'Delivered', 'pingcommerce-for-whatsapp' ),
			'cancelled' => __( 'Cancelled', 'pingcommerce-for-whatsapp' ),
		);
	}

	/**
	 * Allowed payment verification statuses.
	 *
	 * @return array<string,string>
	 */
	public static function get_payment_statuses() {
		return array(
			'unpaid'                => __( 'Unpaid', 'pingcommerce-for-whatsapp' ),
			'awaiting_verification' => __( 'Awaiting Verification', 'pingcommerce-for-whatsapp' ),
			'verified'              => __( 'Verified', 'pingcommerce-for-whatsapp' ),
			'failed'                => __( 'Failed', 'pingcommerce-for-whatsapp' ),
			'refunded'              => __( 'Refunded', 'pingcommerce-for-whatsapp' ),
		);
	}

	/**
	 * Resolve authoritative unit price (thin wrapper around PingC_Pricing_Service).
	 *
	 * @param int    $product_id Product ID.
	 * @param string $variation  Variation label.
	 * @return float|WP_Error
	 */
	public static function resolve_product_price( $product_id, $variation = '' ) {
		$res = PingC_Pricing_Service::resolve_selection( $product_id, $variation );
		if ( is_wp_error( $res ) ) {
			return $res;
		}
		return $res['price'];
	}

	/**
	 * Resolve delivery fee strictly (thin wrapper around PingC_Pricing_Service).
	 *
	 * @param string $method Delivery method key.
	 * @return float|WP_Error
	 */
	public static function resolve_delivery_fee( $method ) {
		return PingC_Pricing_Service::resolve_delivery_fee( $method );
	}

	/**
	 * Human-readable delivery label.
	 *
	 * @param string $method Delivery method key.
	 * @return string
	 */
	public static function get_delivery_label( $method ) {
		$labels = array(
			'inside_dhaka'  => __( 'Inside Dhaka', 'pingcommerce-for-whatsapp' ),
			'outside_dhaka' => __( 'Outside Dhaka', 'pingcommerce-for-whatsapp' ),
			'pickup'        => __( 'Store Pickup', 'pingcommerce-for-whatsapp' ),
		);
		return isset( $labels[ $method ] ) ? $labels[ $method ] : (string) $method;
	}

	/**
	 * Derive a clean uppercase order prefix from Store Name or Dashboard Brand Name.
	 *
	 * @return string
	 */
	public static function get_order_prefix() {
		$settings   = pingc_get_settings();
		$site_title = (string) get_bloginfo( 'name' );
		$source     = 'PingCommerce';

		if ( ! empty( $settings['store_name'] ) && $settings['store_name'] !== $site_title ) {
			$source = $settings['store_name'];
		} elseif ( ! empty( $settings['dashboard_brand_name'] ) ) {
			$source = $settings['dashboard_brand_name'];
		} elseif ( ! empty( $settings['store_name'] ) ) {
			$source = $settings['store_name'];
		}

		$parts  = preg_split( '/[\s\-_]+|(?<=[a-z])(?=[A-Z])/', trim( $source ), -1, PREG_SPLIT_NO_EMPTY );
		$prefix = '';
		if ( is_array( $parts ) ) {
			foreach ( $parts as $part ) {
				$clean = preg_replace( '/[^A-Za-z0-9]/', '', $part );
				if ( '' !== $clean ) {
					$prefix .= strtoupper( substr( $clean, 0, 1 ) );
				}
				if ( strlen( $prefix ) >= 4 ) {
					break;
				}
			}
			if ( 1 === strlen( $prefix ) && isset( $parts[0] ) ) {
				$clean = preg_replace( '/[^A-Za-z0-9]/', '', $parts[0] );
				if ( strlen( $clean ) >= 2 ) {
					$prefix = strtoupper( substr( $clean, 0, 2 ) );
				}
			}
		}

		return '' !== $prefix ? $prefix : 'PC';
	}

	/**
	 * Resolve server-side coupon discount (thin wrapper around PingC_Pricing_Service).
	 *
	 * @param string $code     Promo code.
	 * @param float  $subtotal Cart subtotal.
	 * @return array{valid:bool,discount:float,code:string,label:string}
	 */
	public static function resolve_coupon_discount( $code, $subtotal ) {
		return PingC_Pricing_Service::resolve_coupon( $code, $subtotal );
	}

	/**
	 * Build a signed, time-limited guest receipt token (prevents public ID enumeration).
	 *
	 * @param array $order Order row.
	 * @return string
	 */
	public static function build_receipt_token( $order ) {
		$salt   = function_exists( 'wp_salt' ) ? wp_salt( 'auth' ) : ( defined( 'AUTH_KEY' ) ? AUTH_KEY : 'pingc-salt' );
		$expiry = time() + DAY_IN_SECONDS;
		$data   = $order['id'] . '|' . $order['order_number'] . '|' . $expiry;
		$sig    = hash_hmac( 'sha256', $data, $salt );
		return $expiry . '.' . $sig;
	}

	/**
	 * Build canonical API response payload for a created or replayed order.
	 *
	 * @param array $order            Order array with items.
	 * @param bool  $idempotent_replay Whether this came from an idempotency replay.
	 * @return array
	 */
	private static function format_order_response( $order, $idempotent_replay = false ) {
		$settings = pingc_get_settings();
		$currency = ! empty( $order['currency'] ) ? $order['currency'] : $settings['currency'];
		$summary  = self::build_order_message( $order );
		$wa_url   = self::build_whatsapp_url( $settings['whatsapp_number'], $summary );

		return array(
			'order_id'          => (int) $order['id'],
			'order_number'      => (string) $order['order_number'],
			'currency'          => (string) $currency,
			'subtotal'          => (float) $order['subtotal'],
			'delivery_fee'      => (float) $order['delivery_fee'],
			'discount'          => (float) $order['discount'],
			'total'             => (float) $order['total'],
			'total_formatted'   => pingc_format_price( (float) $order['total'], $currency ),
			'payment_status'    => (string) ( $order['payment_status'] ?? 'unpaid' ),
			'wa_url'            => $wa_url,
			'summary_text'      => $summary,
			'receipt_token'     => self::build_receipt_token( $order ),
			'idempotent_replay' => $idempotent_replay,
		);
	}

	/**
	 * Check whether the active $wpdb driver is native MySQL/MariaDB (supports GET_LOCK & FOR UPDATE).
	 *
	 * @return bool
	 */
	private static function is_mysql_driver() {
		global $wpdb;
		if ( ! isset( $wpdb->dbh ) ) {
			return false;
		}
		if ( defined( 'DB_ENGINE' ) && 'sqlite' === DB_ENGINE ) {
			return false;
		}
		if ( class_exists( 'WP_SQLite_DB' ) && $wpdb instanceof WP_SQLite_DB ) {
			return false;
		}
		return ( $wpdb->dbh instanceof mysqli );
	}

	/**
	 * Acquire a per-order MySQL advisory lock when on MySQL/MariaDB to serialize concurrent transitions.
	 *
	 * @param int      $order_id Order ID.
	 * @param callable $callback Critical section callback.
	 * @return mixed
	 */
	private static function with_order_lock( $order_id, $callback ) {
		global $wpdb;
		if ( ! self::is_mysql_driver() ) {
			return call_user_func( $callback );
		}
		$lock_name = 'pingc_ord_' . md5( $wpdb->prefix . ':' . absint( $order_id ) );
		$acquired  = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT GET_LOCK(%s, 10)', $lock_name ) );
		if ( 1 !== $acquired ) {
			return new WP_Error(
				'order_locked',
				__( 'Another update is currently in progress for this order. Please retry.', 'pingcommerce-for-whatsapp' ),
				array( 'status' => 409 )
			);
		}
		try {
			return call_user_func( $callback );
		} finally {
			$wpdb->get_var( $wpdb->prepare( 'SELECT RELEASE_LOCK(%s)', $lock_name ) );
		}
	}

	/**
	 * Begin a database transaction and fail loudly if the DB rejects it.
	 *
	 * @return true|WP_Error
	 */
	private static function begin_tx() {
		global $wpdb;
		$res = $wpdb->query( 'START TRANSACTION' );
		if ( false === $res ) {
			return new WP_Error( 'db_tx_error', __( 'Could not start database transaction.', 'pingcommerce-for-whatsapp' ), array( 'status' => 500 ) );
		}
		return true;
	}

	/**
	 * Commit a database transaction and rollback + fail loudly on COMMIT error.
	 *
	 * @return true|WP_Error
	 */
	private static function commit_tx() {
		global $wpdb;
		$res = $wpdb->query( 'COMMIT' );
		if ( false === $res ) {
			$wpdb->query( 'ROLLBACK' );
			return new WP_Error( 'db_commit_error', __( 'Could not commit database transaction.', 'pingcommerce-for-whatsapp' ), array( 'status' => 500 ) );
		}
		return true;
	}

	/**
	 * Roll back the current database transaction.
	 *
	 * @return void
	 */
	private static function rollback_tx() {
		global $wpdb;
		$wpdb->query( 'ROLLBACK' );
	}

	/**
	 * Compute canonical request fingerprint INDEPENDENT of mutable product state
	 * (price, stock, title, sale, coupon discount).
	 *
	 * @param array $data Raw or validated request data.
	 * @return string SHA-256 hex digest.
	 */
	public static function compute_request_fingerprint( $data ) {
		$name     = isset( $data['customer_name'] ) && is_scalar( $data['customer_name'] ) ? trim( (string) $data['customer_name'] ) : '';
		$phone    = isset( $data['phone'] ) && is_scalar( $data['phone'] ) ? preg_replace( '/[^0-9]/', '', (string) $data['phone'] ) : '';
		$address  = isset( $data['address'] ) && is_scalar( $data['address'] ) ? trim( (string) $data['address'] ) : '';
		$district = isset( $data['district'] ) && is_scalar( $data['district'] ) ? trim( (string) $data['district'] ) : '';
		$delivery = isset( $data['delivery_method'] ) && is_scalar( $data['delivery_method'] ) ? sanitize_key( (string) $data['delivery_method'] ) : '';
		$payment  = isset( $data['payment_method'] ) && is_scalar( $data['payment_method'] ) ? sanitize_key( (string) $data['payment_method'] ) : '';
		$trxid    = isset( $data['trxid'] ) && is_scalar( $data['trxid'] ) ? strtoupper( trim( (string) $data['trxid'] ) ) : '';
		$note     = isset( $data['order_note'] ) && is_scalar( $data['order_note'] ) ? trim( (string) $data['order_note'] ) : '';
		$coupon   = isset( $data['coupon_code'] ) && is_scalar( $data['coupon_code'] ) ? strtoupper( trim( (string) $data['coupon_code'] ) ) : '';

		$norm_items = array();
		if ( ! empty( $data['items'] ) && is_array( $data['items'] ) ) {
			foreach ( $data['items'] as $it ) {
				if ( ! is_array( $it ) ) {
					continue;
				}
				$norm_items[] = array(
					'id'  => isset( $it['product_id'] ) && is_numeric( $it['product_id'] ) ? (int) $it['product_id'] : 0,
					'var' => isset( $it['variation'] ) && is_scalar( $it['variation'] ) ? trim( (string) $it['variation'] ) : '',
					'qty' => isset( $it['qty'] ) && is_numeric( $it['qty'] ) ? (int) $it['qty'] : 0,
				);
			}
			usort(
				$norm_items,
				function ( $a, $b ) {
					if ( $a['id'] !== $b['id'] ) {
						return $a['id'] <=> $b['id'];
					}
					$vcmp = strcmp( $a['var'], $b['var'] );
					if ( 0 !== $vcmp ) {
						return $vcmp;
					}
					return $a['qty'] <=> $b['qty'];
				}
			);
		}

		$canonical = wp_json_encode(
			array(
				'name'     => $name,
				'phone'    => $phone,
				'address'  => $address,
				'district' => $district,
				'delivery' => $delivery,
				'payment'  => $payment,
				'trxid'    => $trxid,
				'note'     => $note,
				'coupon'   => $coupon,
				'items'    => $norm_items,
			)
		);
		return hash( 'sha256', (string) $canonical );
	}

	/**
	 * Normalize an idempotency key string safely.
	 *
	 * @param mixed $raw Raw key input.
	 * @return string
	 */
	public static function normalize_idempotency_key( $raw ) {
		if ( ! is_scalar( $raw ) ) {
			return '';
		}
		$clean = preg_replace( '/[^A-Za-z0-9\-_]/', '', trim( (string) $raw ) );
		return substr( (string) $clean, 0, 64 );
	}

	/**
	 * Resolve an existing idempotency key BEFORE stock/quote/availability checks.
	 * Returns null if not yet recorded, formatted original order on identical retry,
	 * or WP_Error(409) when reused with a different request fingerprint.
	 *
	 * @param string $idem_key    Normalized idempotency key.
	 * @param string $fingerprint Canonical request fingerprint.
	 * @return array|WP_Error|null
	 */
	public static function resolve_idempotency( $idem_key, $fingerprint ) {
		global $wpdb;

		if ( '' === $idem_key ) {
			return null;
		}
		$orders_table = $wpdb->prefix . 'pingc_orders';
		$existing     = $wpdb->get_row(
			$wpdb->prepare( 'SELECT * FROM %i WHERE idempotency_key = %s', $orders_table, $idem_key ),
			ARRAY_A
		);
		if ( ! $existing ) {
			return null;
		}
		if ( isset( $existing['payload_hash'] ) && '' !== (string) $existing['payload_hash'] && ! hash_equals( (string) $existing['payload_hash'], $fingerprint ) ) {
			return new WP_Error(
				'idempotency_conflict',
				__( 'This checkout key was already used for a different order.', 'pingcommerce-for-whatsapp' ),
				array( 'status' => 409 )
			);
		}
		$full = self::get_order( (int) $existing['id'] );
		return self::format_order_response( $full ? $full : $existing, true );
	}

	/**
	 * Create a new order atomically with pre-quote idempotency, quote_hash validation,
	 * concurrent unique-key collision recovery, and strict checked DB writes.
	 *
	 * @param array $data Validated request data.
	 * @return array|WP_Error
	 */
	public static function create_order( $data ) {
		global $wpdb;

		$orders_table = $wpdb->prefix . 'pingc_orders';
		$items_table  = $wpdb->prefix . 'pingc_order_items';

		$idem_key     = self::normalize_idempotency_key( $data['idempotency_key'] ?? '' );
		$payload_hash = self::compute_request_fingerprint( $data );

		// 1. Resolve idempotency key FIRST — BEFORE stock, pricing, or availability checks!
		$replay = self::resolve_idempotency( $idem_key, $payload_hash );
		if ( null !== $replay ) {
			return $replay;
		}

		$delivery_method = isset( $data['delivery_method'] ) ? sanitize_key( (string) $data['delivery_method'] ) : '';
		$coupon_code     = isset( $data['coupon_code'] ) ? (string) $data['coupon_code'] : '';
		$raw_items       = isset( $data['items'] ) && is_array( $data['items'] ) ? $data['items'] : array();

		// 2. Authoritative fresh server-side quote (aggregates stock, validates variations, rejects invalid qty).
		$quote = PingC_Pricing_Service::quote_cart( $raw_items, $delivery_method, $coupon_code );
		if ( is_wp_error( $quote ) ) {
			return $quote;
		}

		// 3. Validate customer's displayed quote_hash against fresh authoritative quote (Blocker 3).
		$expected_hash = isset( $data['quote_hash'] ) ? strtolower( trim( (string) $data['quote_hash'] ) ) : '';
		$require_quote = ! empty( $data['require_quote'] );
		if ( ( $require_quote && '' === $expected_hash ) || ( '' !== $expected_hash && ! hash_equals( $quote['quote_hash'], $expected_hash ) ) ) {
			return new WP_Error(
				'quote_changed',
				__( 'Your order total or availability has changed. Please review the updated summary and confirm again.', 'pingcommerce-for-whatsapp' ),
				array(
					'status' => 409,
					'quote'  => $quote,
				)
			);
		}

		$settings       = pingc_get_settings();
		$payment_method = sanitize_key( (string) $data['payment_method'] );
		$payment_status = ! empty( $data['payment_status'] ) ? sanitize_key( (string) $data['payment_status'] ) : 'unpaid';
		$prefix         = self::get_order_prefix();
		$temp_ref       = $prefix . '-TMP-' . wp_generate_password( 12, false, false );

		// 4. Begin transaction and fail loudly if transaction cannot start.
		$tx = self::begin_tx();
		if ( is_wp_error( $tx ) ) {
			return $tx;
		}

		$insert_data = array(
			'order_number'    => $temp_ref,
			'customer_name'   => sanitize_text_field( (string) $data['customer_name'] ),
			'phone'           => sanitize_text_field( (string) $data['phone'] ),
			'address'         => sanitize_textarea_field( (string) ( $data['address'] ?? '' ) ),
			'district'        => isset( $data['district'] ) ? sanitize_text_field( (string) $data['district'] ) : '',
			'delivery_method' => $quote['delivery_method'],
			'currency'        => $quote['currency'],
			'coupon_code'     => $quote['coupon_code'],
			'subtotal'        => $quote['subtotal'],
			'delivery_fee'    => $quote['delivery_fee'],
			'discount'        => $quote['discount'],
			'total'           => $quote['total'],
			'payment_method'  => $payment_method,
			'payment_status'  => $payment_status,
			'trxid'           => isset( $data['trxid'] ) ? sanitize_text_field( (string) $data['trxid'] ) : '',
			'order_note'      => isset( $data['order_note'] ) ? sanitize_textarea_field( (string) $data['order_note'] ) : '',
			'status'          => 'new',
			'stock_state'     => 'none',
			'idempotency_key' => '' !== $idem_key ? $idem_key : null,
			'payload_hash'    => $payload_hash,
			'created_at'      => current_time( 'mysql' ),
		);

		$insert_fmt = array( '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%f', '%f', '%f', '%f', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s' );
		$inserted   = $wpdb->insert( $orders_table, $insert_data, $insert_fmt );

		if ( false === $inserted || empty( $wpdb->insert_id ) ) {
			self::rollback_tx();
			// Handle concurrent unique-key collision cleanly by resolving the winner's order!
			if ( '' !== $idem_key ) {
				$winner = self::resolve_idempotency( $idem_key, $payload_hash );
				if ( null !== $winner ) {
					return $winner;
				}
			}
			return new WP_Error( 'db_error', __( 'Could not save order. Please try again.', 'pingcommerce-for-whatsapp' ), array( 'status' => 500 ) );
		}

		$order_id     = (int) $wpdb->insert_id;
		$order_number = $prefix . '-' . ( 1000 + $order_id );

		// Assign collision-free immutable order_number derived from AUTO_INCREMENT id.
		$num_updated = $wpdb->update(
			$orders_table,
			array( 'order_number' => $order_number ),
			array( 'id' => $order_id ),
			array( '%s' ),
			array( '%d' )
		);
		if ( false === $num_updated || 0 === $num_updated ) {
			self::rollback_tx();
			return new WP_Error( 'db_error', __( 'Could not finalize order reference.', 'pingcommerce-for-whatsapp' ), array( 'status' => 500 ) );
		}

		// Insert EVERY line item and strictly verify each write succeeds.
		foreach ( $quote['items'] as $ri ) {
			$item_ok = $wpdb->insert(
				$items_table,
				array(
					'order_id'     => $order_id,
					'product_id'   => $ri['product_id'],
					'product_name' => $ri['product_name'],
					'variation'    => $ri['variation'],
					'qty'          => $ri['qty'],
					'unit_price'   => $ri['unit_price'],
					'line_total'   => $ri['line_total'],
				),
				array( '%d', '%d', '%s', '%s', '%d', '%f', '%f' )
			);

			if ( false === $item_ok || 0 === $item_ok ) {
				self::rollback_tx();
				return new WP_Error( 'db_item_error', __( 'Could not save order items. Please try again.', 'pingcommerce-for-whatsapp' ), array( 'status' => 500 ) );
			}
		}

		// If configured to deduct stock on 'new', run atomic conditional deduction INSIDE this transaction.
		if ( 'new' === ( $settings['stock_deduction_stage'] ?? 'confirmed' ) ) {
			$stock_res = self::deduct_stock_for_order( $order_id, false );
			if ( is_wp_error( $stock_res ) ) {
				self::rollback_tx();
				return $stock_res;
			}
		}

		$committed = self::commit_tx();
		if ( is_wp_error( $committed ) ) {
			return $committed;
		}

		$order = self::get_order( $order_id );
		return self::format_order_response( $order, false );
	}

	/**
	 * Fetch a single order row inside the current transaction (FOR UPDATE on MySQL/MariaDB).
	 *
	 * @param int $order_id Order ID.
	 * @return array|null
	 */
	private static function get_order_for_update( $order_id ) {
		global $wpdb;
		$orders_table = $wpdb->prefix . 'pingc_orders';
		$items_table  = $wpdb->prefix . 'pingc_order_items';

		$sql   = self::is_mysql_driver()
			? 'SELECT * FROM %i WHERE id = %d FOR UPDATE'
			: 'SELECT * FROM %i WHERE id = %d';
		$order = $wpdb->get_row( $wpdb->prepare( $sql, $orders_table, absint( $order_id ) ), ARRAY_A );
		if ( ! $order ) {
			return null;
		}
		$order['items'] = $wpdb->get_results(
			$wpdb->prepare( 'SELECT * FROM %i WHERE order_id = %d ORDER BY id ASC', $items_table, absint( $order_id ) ),
			ARRAY_A
		);
		return $order;
	}

	/**
	 * Compute the next unique ledger event type for an order cycle ('deduct', 'deduct_2', etc.).
	 *
	 * @param int    $order_id Order ID.
	 * @param string $base     Base event name ('deduct' or 'restore').
	 * @return string
	 */
	private static function next_ledger_event( $order_id, $base ) {
		global $wpdb;
		$ledger_table = $wpdb->prefix . 'pingc_stock_ledger';
		$like         = $wpdb->esc_like( $base ) . '%';
		$existing     = (int) $wpdb->get_var(
			$wpdb->prepare(
				'SELECT COUNT(DISTINCT event_type) FROM %i WHERE order_id = %d AND event_type LIKE %s',
				$ledger_table,
				absint( $order_id ),
				$like
			)
		);
		return 0 === $existing ? $base : ( $base . '_' . ( $existing + 1 ) );
	}

	/**
	 * Atomically deduct aggregated stock for an order exactly once per cycle.
	 * Strictly checks ALL stock UPDATE, ledger INSERT, stock_state UPDATE, and COMMIT results.
	 * NEVER returns true on false/zero affected rows!
	 *
	 * @param int  $order_id        Order ID.
	 * @param bool $use_transaction Whether to acquire order lock & manage transaction.
	 * @return true|WP_Error
	 */
	public static function deduct_stock_for_order( $order_id, $use_transaction = true ) {
		$order_id = absint( $order_id );
		$runner   = function () use ( $order_id, $use_transaction ) {
			global $wpdb;

			$orders_table = $wpdb->prefix . 'pingc_orders';
			$ledger_table = $wpdb->prefix . 'pingc_stock_ledger';

			if ( $use_transaction ) {
				$tx = self::begin_tx();
				if ( is_wp_error( $tx ) ) {
					return $tx;
				}
			}

			$order = self::get_order_for_update( $order_id );
			if ( ! $order ) {
				if ( $use_transaction ) {
					self::rollback_tx();
				}
				return new WP_Error( 'not_found', __( 'Order not found.', 'pingcommerce-for-whatsapp' ), array( 'status' => 404 ) );
			}

			$cur_state = (string) ( $order['stock_state'] ?? 'none' );
			if ( 'deducted' === $cur_state ) {
				if ( $use_transaction ) {
					$c = self::commit_tx();
					if ( is_wp_error( $c ) ) {
						return $c;
					}
				}
				return true;
			}
			if ( empty( $order['items'] ) ) {
				if ( $use_transaction ) {
					self::rollback_tx();
				}
				return new WP_Error( 'empty_order', __( 'Cannot deduct stock for an order with no items.', 'pingcommerce-for-whatsapp' ), array( 'status' => 400 ) );
			}

			// Claim the stock_state transition atomically BEFORE mutating inventory (prevents concurrent double-deduction!).
			$claimed = $wpdb->query(
				$wpdb->prepare(
					"UPDATE %i SET stock_state = 'deducted' WHERE id = %d AND stock_state IN ('none', 'restored')",
					$orders_table,
					$order_id
				)
			);
			if ( false === $claimed ) {
				if ( $use_transaction ) {
					self::rollback_tx();
				}
				return new WP_Error( 'db_error', __( 'Could not claim order stock transition.', 'pingcommerce-for-whatsapp' ), array( 'status' => 500 ) );
			}
			if ( 0 === (int) $claimed ) {
				// Another worker already claimed/deducted this order.
				if ( $use_transaction ) {
					self::rollback_tx();
				}
				return new WP_Error( 'stock_state_conflict', __( 'Order stock was already updated by another request.', 'pingcommerce-for-whatsapp' ), array( 'status' => 409 ) );
			}

			// Aggregate requested qty per product_id.
			$qty_by_product = array();
			foreach ( $order['items'] as $item ) {
				$pid = (int) $item['product_id'];
				$qty = (int) $item['qty'];
				if ( $qty <= 0 ) {
					continue;
				}
				if ( ! isset( $qty_by_product[ $pid ] ) ) {
					$qty_by_product[ $pid ] = 0;
				}
				$qty_by_product[ $pid ] += $qty;
			}
			// Consistent ascending product_id lock order prevents deadlocks across concurrent multi-item orders!
			ksort( $qty_by_product, SORT_NUMERIC );

			$event_type = self::next_ledger_event( $order_id, 'deduct' );
			$touched    = array();

			foreach ( $qty_by_product as $pid => $needed ) {
				// Conditional atomic SQL decrement.
				$affected = $wpdb->query(
					$wpdb->prepare(
						"UPDATE {$wpdb->postmeta} SET meta_value = CAST(meta_value AS SIGNED) - %d WHERE post_id = %d AND meta_key = '_pingc_stock' AND CAST(meta_value AS SIGNED) >= %d",
						$needed,
						$pid,
						$needed
					)
				);

				if ( function_exists( 'wp_cache_delete' ) ) {
					wp_cache_delete( $pid, 'post_meta' );
				}

				if ( false === $affected ) {
					if ( $use_transaction ) {
						self::rollback_tx();
					}
					return new WP_Error( 'db_stock_error', __( 'Database error while deducting stock.', 'pingcommerce-for-whatsapp' ), array( 'status' => 500 ) );
				}
				if ( (int) $affected <= 0 ) {
					if ( $use_transaction ) {
						self::rollback_tx();
					}
					return new WP_Error(
						'insufficient_stock',
						/* translators: %s: Product title */
						sprintf( __( 'Insufficient stock for %s. Cannot complete transition.', 'pingcommerce-for-whatsapp' ), get_the_title( $pid ) ),
						array( 'status' => 409 )
					);
				}

				$ledger_ok = $wpdb->insert(
					$ledger_table,
					array(
						'order_id'   => $order_id,
						'product_id' => $pid,
						'event_type' => $event_type,
						'qty_delta'  => -$needed,
						'created_at' => current_time( 'mysql' ),
					),
					array( '%d', '%d', '%s', '%d', '%s' )
				);
				if ( false === $ledger_ok || 0 === $ledger_ok ) {
					if ( $use_transaction ) {
						self::rollback_tx();
					}
					return new WP_Error( 'db_ledger_error', __( 'Could not record stock ledger entry.', 'pingcommerce-for-whatsapp' ), array( 'status' => 500 ) );
				}

				$touched[] = $pid;
			}

			if ( $use_transaction ) {
				$committed = self::commit_tx();
				if ( is_wp_error( $committed ) ) {
					foreach ( $touched as $tpid ) {
						if ( function_exists( 'wp_cache_delete' ) ) {
							wp_cache_delete( $tpid, 'post_meta' );
						}
					}
					return $committed;
				}
				update_option( 'pingc_stock_deducted_' . $order_id, 1, false );
			}

			return true;
		};

		return $use_transaction ? self::with_order_lock( $order_id, $runner ) : call_user_func( $runner );
	}

	/**
	 * Restore deducted stock atomically and strictly once per deduction cycle.
	 * Checks ALL stock UPDATE, ledger INSERT, stock_state UPDATE, and COMMIT results.
	 *
	 * @param int  $order_id        Order ID.
	 * @param bool $use_transaction Whether to acquire order lock & manage transaction.
	 * @return bool|WP_Error True if restored, false if not currently deducted, WP_Error on any DB failure.
	 */
	public static function restore_stock_for_order( $order_id, $use_transaction = true ) {
		$order_id = absint( $order_id );
		$runner   = function () use ( $order_id, $use_transaction ) {
			global $wpdb;

			$orders_table = $wpdb->prefix . 'pingc_orders';
			$ledger_table = $wpdb->prefix . 'pingc_stock_ledger';

			if ( $use_transaction ) {
				$tx = self::begin_tx();
				if ( is_wp_error( $tx ) ) {
					return $tx;
				}
			}

			$order = self::get_order_for_update( $order_id );
			if ( ! $order ) {
				if ( $use_transaction ) {
					self::rollback_tx();
				}
				return new WP_Error( 'not_found', __( 'Order not found.', 'pingcommerce-for-whatsapp' ), array( 'status' => 404 ) );
			}

			if ( 'deducted' !== ( $order['stock_state'] ?? 'none' ) ) {
				if ( $use_transaction ) {
					$c = self::commit_tx();
					if ( is_wp_error( $c ) ) {
						return $c;
					}
				}
				return false;
			}

			// Claim 'restored' atomically FIRST so concurrent cancels can NEVER restore twice!
			$claimed = $wpdb->query(
				$wpdb->prepare(
					"UPDATE %i SET stock_state = 'restored' WHERE id = %d AND stock_state = 'deducted'",
					$orders_table,
					$order_id
				)
			);
			if ( false === $claimed ) {
				if ( $use_transaction ) {
					self::rollback_tx();
				}
				return new WP_Error( 'db_error', __( 'Could not claim order stock restore.', 'pingcommerce-for-whatsapp' ), array( 'status' => 500 ) );
			}
			if ( 0 === (int) $claimed ) {
				if ( $use_transaction ) {
					self::rollback_tx();
				}
				return false;
			}

			$qty_by_product = array();
			foreach ( $order['items'] as $item ) {
				$pid = (int) $item['product_id'];
				$qty = (int) $item['qty'];
				if ( $qty <= 0 ) {
					continue;
				}
				if ( ! isset( $qty_by_product[ $pid ] ) ) {
					$qty_by_product[ $pid ] = 0;
				}
				$qty_by_product[ $pid ] += $qty;
			}
			ksort( $qty_by_product, SORT_NUMERIC );

			$event_type = self::next_ledger_event( $order_id, 'restore' );
			$touched    = array();

			foreach ( $qty_by_product as $pid => $restore_qty ) {
				$affected = $wpdb->query(
					$wpdb->prepare(
						"UPDATE {$wpdb->postmeta} SET meta_value = CAST(meta_value AS SIGNED) + %d WHERE post_id = %d AND meta_key = '_pingc_stock'",
						$restore_qty,
						$pid
					)
				);
				if ( function_exists( 'wp_cache_delete' ) ) {
					wp_cache_delete( $pid, 'post_meta' );
				}
				if ( false === $affected || (int) $affected <= 0 ) {
					if ( $use_transaction ) {
						self::rollback_tx();
					}
					return new WP_Error( 'db_stock_error', __( 'Could not restore product stock.', 'pingcommerce-for-whatsapp' ), array( 'status' => 500 ) );
				}

				$ledger_ok = $wpdb->insert(
					$ledger_table,
					array(
						'order_id'   => $order_id,
						'product_id' => $pid,
						'event_type' => $event_type,
						'qty_delta'  => $restore_qty,
						'created_at' => current_time( 'mysql' ),
					),
					array( '%d', '%d', '%s', '%d', '%s' )
				);
				if ( false === $ledger_ok || 0 === $ledger_ok ) {
					if ( $use_transaction ) {
						self::rollback_tx();
					}
					return new WP_Error( 'db_ledger_error', __( 'Could not record stock restore ledger entry.', 'pingcommerce-for-whatsapp' ), array( 'status' => 500 ) );
				}

				$touched[] = $pid;
			}

			if ( $use_transaction ) {
				$committed = self::commit_tx();
				if ( is_wp_error( $committed ) ) {
					foreach ( $touched as $tpid ) {
						if ( function_exists( 'wp_cache_delete' ) ) {
							wp_cache_delete( $tpid, 'post_meta' );
						}
					}
					return $committed;
				}
				delete_option( 'pingc_stock_deducted_' . $order_id );
			}

			return true;
		};

		return $use_transaction ? self::with_order_lock( $order_id, $runner ) : call_user_func( $runner );
	}

	/**
	 * Get a single order with its items.
	 *
	 * @param int $order_id Order ID.
	 * @return array|null
	 */
	public static function get_order( $order_id ) {
		global $wpdb;

		$orders_table = $wpdb->prefix . 'pingc_orders';
		$items_table  = $wpdb->prefix . 'pingc_order_items';

		$order = $wpdb->get_row(
			$wpdb->prepare( 'SELECT * FROM %i WHERE id = %d', $orders_table, $order_id ),
			ARRAY_A
		);

		if ( ! $order ) {
			return null;
		}

		$order['items'] = $wpdb->get_results(
			$wpdb->prepare( 'SELECT * FROM %i WHERE order_id = %d ORDER BY id ASC', $items_table, $order_id ),
			ARRAY_A
		);

		return $order;
	}

	/**
	 * Query orders with optional status filter, search, and pagination.
	 *
	 * @param array $args Query arguments.
	 * @return array
	 */
	public static function get_orders( $args = array() ) {
		global $wpdb;

		$orders_table = $wpdb->prefix . 'pingc_orders';
		$status       = isset( $args['status'] ) ? sanitize_key( $args['status'] ) : '';
		$search       = isset( $args['search'] ) ? sanitize_text_field( $args['search'] ) : '';
		$limit        = isset( $args['limit'] ) ? max( 1, absint( $args['limit'] ) ) : 50;
		$offset       = isset( $args['offset'] ) ? absint( $args['offset'] ) : 0;

		$where  = array( '1=1' );
		$params = array( $orders_table );

		if ( '' !== $status && 'all' !== $status ) {
			$where[]  = 'status = %s';
			$params[] = $status;
		}

		if ( '' !== $search ) {
			$like     = '%' . $wpdb->esc_like( $search ) . '%';
			$where[]  = '(order_number LIKE %s OR phone LIKE %s OR customer_name LIKE %s)';
			$params[] = $like;
			$params[] = $like;
			$params[] = $like;
		}

		$params[] = $limit;
		$params[] = $offset;
		$sql      = 'SELECT * FROM %i WHERE ' . implode( ' AND ', $where ) . ' ORDER BY id DESC LIMIT %d OFFSET %d';
		$orders   = $wpdb->get_results( $wpdb->prepare( $sql, $params ), ARRAY_A );

		if ( empty( $orders ) ) {
			return array();
		}

		$order_ids   = array_map( 'absint', wp_list_pluck( $orders, 'id' ) );
		$items_table = $wpdb->prefix . 'pingc_order_items';
		$ph          = implode( ',', array_fill( 0, count( $order_ids ), '%d' ) );
		$item_params = array_merge( array( $items_table ), $order_ids );
		$all_items   = $wpdb->get_results(
			$wpdb->prepare( "SELECT order_id, product_id, product_name, variation, qty FROM %i WHERE order_id IN ({$ph}) ORDER BY id ASC", $item_params ),
			ARRAY_A
		);

		$by_order = array();
		foreach ( $all_items as $it ) {
			$oid = (int) $it['order_id'];
			if ( ! isset( $by_order[ $oid ] ) ) {
				$by_order[ $oid ] = array(
					'product_id'   => (int) $it['product_id'],
					'product_name' => (string) $it['product_name'],
					'count'        => 0,
					'extra_items'  => array(),
				);
			} else {
				$pid                             = (int) $it['product_id'];
				$by_order[ $oid ]['extra_items'][] = array(
					'name'      => (string) $it['product_name'],
					'variation' => (string) $it['variation'],
					'qty'       => (int) $it['qty'],
					'thumb_url' => $pid ? (string) get_the_post_thumbnail_url( $pid, 'thumbnail' ) : '',
				);
			}
			++$by_order[ $oid ]['count'];
		}

		foreach ( $orders as &$ord ) {
			$oid                 = (int) $ord['id'];
			$meta                = isset( $by_order[ $oid ] ) ? $by_order[ $oid ] : null;
			$pid                 = $meta ? $meta['product_id'] : 0;
			$ord['primary_item'] = $meta ? $meta['product_name'] : '';
			$ord['item_count']   = $meta ? $meta['count'] : 0;
			$ord['extra_items']  = $meta ? $meta['extra_items'] : array();
			$ord['thumb_url']    = $pid ? (string) get_the_post_thumbnail_url( $pid, 'thumbnail' ) : '';
		}

		return $orders;
	}

	/**
	 * Update order status inside a single serialized transaction covering stock deduction/restore & status update.
	 *
	 * @param int    $order_id Order ID.
	 * @param string $status   New status.
	 * @return true|WP_Error
	 */
	public static function update_status( $order_id, $status ) {
		$order_id = absint( $order_id );
		$status   = sanitize_key( (string) $status );
		$allowed  = array_keys( self::get_statuses() );
		if ( ! in_array( $status, $allowed, true ) ) {
			return new WP_Error( 'invalid_status', __( 'Invalid order status.', 'pingcommerce-for-whatsapp' ), array( 'status' => 400 ) );
		}

		return self::with_order_lock(
			$order_id,
			function () use ( $order_id, $status ) {
				global $wpdb;

				$tx = self::begin_tx();
				if ( is_wp_error( $tx ) ) {
					return $tx;
				}

				$order = self::get_order_for_update( $order_id );
				if ( ! $order ) {
					self::rollback_tx();
					return new WP_Error( 'not_found', __( 'Order not found.', 'pingcommerce-for-whatsapp' ), array( 'status' => 404 ) );
				}

				$old_status = (string) $order['status'];
				if ( $old_status === $status ) {
					$c = self::commit_tx();
					return is_wp_error( $c ) ? $c : true;
				}

				// Deduct stock atomically inside the SAME transaction when moving into confirmed/preparing/delivered.
				if ( in_array( $status, array( 'confirmed', 'preparing', 'delivered' ), true ) ) {
					$stock_res = self::deduct_stock_for_order( $order_id, false );
					if ( is_wp_error( $stock_res ) ) {
						self::rollback_tx();
						return $stock_res;
					}
				}

				// Restore deducted stock atomically inside the SAME transaction on cancellation.
				if ( 'cancelled' === $status ) {
					$restore_res = self::restore_stock_for_order( $order_id, false );
					if ( is_wp_error( $restore_res ) ) {
						self::rollback_tx();
						return $restore_res;
					}
				}

				$orders_table = $wpdb->prefix . 'pingc_orders';
				$updated      = $wpdb->update(
					$orders_table,
					array( 'status' => $status ),
					array( 'id' => $order_id ),
					array( '%s' ),
					array( '%d' )
				);

				if ( false === $updated || 0 === $updated ) {
					self::rollback_tx();
					return new WP_Error( 'db_error', __( 'Could not update order status.', 'pingcommerce-for-whatsapp' ), array( 'status' => 500 ) );
				}

				$committed = self::commit_tx();
				if ( is_wp_error( $committed ) ) {
					return $committed;
				}

				if ( in_array( $status, array( 'confirmed', 'preparing', 'delivered' ), true ) ) {
					update_option( 'pingc_stock_deducted_' . $order_id, 1, false );
				} elseif ( 'cancelled' === $status ) {
					delete_option( 'pingc_stock_deducted_' . $order_id );
				}

				return true;
			}
		);
	}

	/**
	 * Update order payment verification status (P0-03).
	 *
	 * @param int    $order_id       Order ID.
	 * @param string $payment_status New payment status.
	 * @return true|WP_Error
	 */
	public static function update_payment_status( $order_id, $payment_status ) {
		global $wpdb;

		$order_id       = absint( $order_id );
		$payment_status = sanitize_key( (string) $payment_status );
		$allowed        = array_keys( self::get_payment_statuses() );
		if ( ! in_array( $payment_status, $allowed, true ) ) {
			return new WP_Error( 'invalid_payment_status', __( 'Invalid payment status.', 'pingcommerce-for-whatsapp' ), array( 'status' => 400 ) );
		}

		$order = self::get_order( $order_id );
		if ( ! $order ) {
			return new WP_Error( 'not_found', __( 'Order not found.', 'pingcommerce-for-whatsapp' ), array( 'status' => 404 ) );
		}

		$data = array( 'payment_status' => $payment_status );
		$fmt  = array( '%s' );
		if ( 'verified' === $payment_status && empty( $order['paid_at'] ) ) {
			$data['paid_at'] = current_time( 'mysql' );
			$fmt[]           = '%s';
		}

		$orders_table = $wpdb->prefix . 'pingc_orders';
		$updated      = $wpdb->update( $orders_table, $data, array( 'id' => $order_id ), $fmt, array( '%d' ) );
		if ( false === $updated ) {
			return new WP_Error( 'db_error', __( 'Could not update payment status.', 'pingcommerce-for-whatsapp' ), array( 'status' => 500 ) );
		}
		return true;
	}

	/**
	 * Permanently delete an order and its line items.
	 * Restores stock ONLY if stock was deducted AND the order was NOT already delivered.
	 *
	 * @param int $order_id Order ID.
	 * @return bool
	 */
	public static function delete_order( $order_id ) {
		global $wpdb;

		$oid   = absint( $order_id );
		$order = self::get_order( $oid );
		if ( ! $order ) {
			return false;
		}

		if ( 'deducted' === ( $order['stock_state'] ?? '' ) && 'delivered' !== ( $order['status'] ?? '' ) ) {
			self::restore_stock_for_order( $oid );
		}

		$orders_table = $wpdb->prefix . 'pingc_orders';
		$items_table  = $wpdb->prefix . 'pingc_order_items';
		$ledger_table = $wpdb->prefix . 'pingc_stock_ledger';

		$wpdb->delete( $ledger_table, array( 'order_id' => $oid ), array( '%d' ) );
		$wpdb->delete( $items_table, array( 'order_id' => $oid ), array( '%d' ) );
		$deleted = $wpdb->delete( $orders_table, array( 'id' => $oid ), array( '%d' ) );
		delete_option( 'pingc_stock_deducted_' . $oid );

		return false !== $deleted && $deleted > 0;
	}

	/**
	 * Get KPI summary and 7-day chart stats using WordPress site timezone (P1-06).
	 *
	 * @return array
	 */
	public static function get_dashboard_stats() {
		global $wpdb;

		$orders_table = $wpdb->prefix . 'pingc_orders';
		$today        = current_time( 'Y-m-d' );
		$week_ago     = gmdate( 'Y-m-d', strtotime( $today . ' -6 days' ) );

		$total_orders     = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i', $orders_table ) );
		$pending          = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM %i WHERE status IN ('new','confirmed','preparing')", $orders_table ) );
		$order_value      = (float) $wpdb->get_var( $wpdb->prepare( "SELECT COALESCE(SUM(total),0) FROM %i WHERE status != 'cancelled'", $orders_table ) );
		$verified_revenue = (float) $wpdb->get_var( $wpdb->prepare( "SELECT COALESCE(SUM(total),0) FROM %i WHERE status != 'cancelled' AND (payment_status = 'verified' OR status = 'delivered')", $orders_table ) );

		$daily = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT DATE(created_at) AS day, COALESCE(SUM(total),0) AS rev FROM %i WHERE status != 'cancelled' AND DATE(created_at) >= %s GROUP BY DATE(created_at) ORDER BY day ASC",
				$orders_table,
				$week_ago
			),
			ARRAY_A
		);

		return array(
			'total_orders'     => $total_orders,
			'pending'          => $pending,
			'revenue'          => $order_value,
			'verified_revenue' => $verified_revenue,
			'daily'            => $daily,
		);
	}

	/**
	 * Get summary metrics and alerts for the WordPress Main Dashboard widget (WP timezone).
	 *
	 * @return array
	 */
	public static function get_wp_dashboard_summary() {
		global $wpdb;

		$orders_table    = $wpdb->prefix . 'pingc_orders';
		$today           = current_time( 'Y-m-d' );
		$new_count       = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM %i WHERE status = 'new'", $orders_table ) );
		$preparing_count = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM %i WHERE status IN ('confirmed','preparing')", $orders_table ) );
		$today_revenue   = (float) $wpdb->get_var( $wpdb->prepare( "SELECT COALESCE(SUM(total),0) FROM %i WHERE status != 'cancelled' AND DATE(created_at) = %s", $orders_table, $today ) );
		$total_revenue   = (float) $wpdb->get_var( $wpdb->prepare( "SELECT COALESCE(SUM(total),0) FROM %i WHERE status != 'cancelled'", $orders_table ) );

		$low_stock_posts = get_posts(
			array(
				'post_type'      => 'pingc_product',
				'post_status'    => 'publish',
				'posts_per_page' => 10,
				'meta_query'     => array(
					array(
						'key'     => '_pingc_stock',
						'value'   => 3,
						'compare' => '<=',
						'type'    => 'NUMERIC',
					),
				),
			)
		);

		$low_stock_items = array();
		foreach ( $low_stock_posts as $lsp ) {
			$low_stock_items[] = array(
				'id'    => $lsp->ID,
				'title' => $lsp->post_title,
				'stock' => (int) get_post_meta( $lsp->ID, '_pingc_stock', true ),
				'url'   => get_edit_post_link( $lsp->ID ),
			);
		}

		return array(
			'new_count'       => $new_count,
			'preparing_count' => $preparing_count,
			'today_revenue'   => $today_revenue,
			'total_revenue'   => $total_revenue,
			'low_stock'       => $low_stock_items,
			'recent_orders'   => self::get_orders( array( 'limit' => 4 ) ),
		);
	}

	/**
	 * Build plain-text WhatsApp order message using the order's currency snapshot.
	 *
	 * @param array $order Order array with items.
	 * @return string
	 */
	public static function build_order_message( $order ) {
		$settings   = pingc_get_settings();
		$currency   = ! empty( $order['currency'] ) ? (string) $order['currency'] : (string) $settings['currency'];
		$store_name = ! empty( $settings['store_name'] ) ? $settings['store_name'] : get_bloginfo( 'name' );
		$greeting   = ! empty( $settings['whatsapp_greeting'] ) ? $settings['whatsapp_greeting'] : __( 'Hello! I would like to place an order:', 'pingcommerce-for-whatsapp' );

		$lines   = array();
		$lines[] = $greeting;
		$lines[] = '';
		$lines[] = '*' . $store_name . ' — ' . __( 'Order', 'pingcommerce-for-whatsapp' ) . ': #' . $order['order_number'] . '*';

		if ( ! empty( $order['items'] ) ) {
			foreach ( $order['items'] as $item ) {
				$var_txt = '' !== $item['variation'] ? ' (' . $item['variation'] . ')' : '';
				$lines[] = sprintf(
					'- %1$dx %2$s%3$s — %4$s',
					(int) $item['qty'],
					$item['product_name'],
					$var_txt,
					pingc_format_price( $item['line_total'], $currency )
				);
			}
		}

		$lines[] = '';
		$lines[] = __( 'Subtotal:', 'pingcommerce-for-whatsapp' ) . ' ' . pingc_format_price( $order['subtotal'], $currency );
		if ( (float) $order['discount'] > 0 ) {
			$lines[] = __( 'Discount:', 'pingcommerce-for-whatsapp' ) . ' -' . pingc_format_price( $order['discount'], $currency );
		}
		$lines[] = __( 'Delivery:', 'pingcommerce-for-whatsapp' ) . ' ' . self::get_delivery_label( $order['delivery_method'] ) . ' (' . pingc_format_price( $order['delivery_fee'], $currency ) . ')';
		$lines[] = '*' . __( 'Total:', 'pingcommerce-for-whatsapp' ) . ' ' . pingc_format_price( $order['total'], $currency ) . '*';
		$lines[] = '';
		$lines[] = __( 'Payment:', 'pingcommerce-for-whatsapp' ) . ' ' . strtoupper( $order['payment_method'] ) . ( '' !== $order['trxid'] ? ' (TrxID: ' . $order['trxid'] . ')' : '' );
		$lines[] = __( 'Name:', 'pingcommerce-for-whatsapp' ) . ' ' . $order['customer_name'];
		$lines[] = __( 'Phone:', 'pingcommerce-for-whatsapp' ) . ' ' . $order['phone'];
		if ( '' !== (string) $order['address'] ) {
			$lines[] = __( 'Address:', 'pingcommerce-for-whatsapp' ) . ' ' . $order['address'];
		}

		if ( '' !== $order['order_note'] ) {
			$lines[] = __( 'Note:', 'pingcommerce-for-whatsapp' ) . ' ' . $order['order_note'];
		}

		return implode( "\n", $lines );
	}

	/**
	 * Build wa.me URL safely.
	 *
	 * @param string $phone   Target WhatsApp number.
	 * @param string $message Message text.
	 * @return string
	 */
	public static function build_whatsapp_url( $phone, $message ) {
		$clean_phone = preg_replace( '/[^0-9]/', '', (string) $phone );
		if ( 11 === strlen( $clean_phone ) && '0' === substr( $clean_phone, 0, 1 ) ) {
			$clean_phone = '88' . $clean_phone;
		}
		$encoded = rawurlencode( $message );
		if ( '' === $clean_phone ) {
			return 'https://wa.me/?text=' . $encoded;
		}
		return 'https://wa.me/' . $clean_phone . '?text=' . $encoded;
	}
}
