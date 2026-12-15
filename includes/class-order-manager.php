<?php
/**
 * Order Manager: Server-side calculations, CRUD, stock deduction, and WhatsApp URL builder.
 *
 * @package PingCommerce
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Handles order persistence and business logic.
 */
class PingC_Order_Manager {

	/**
	 * Allowed order statuses.
	 *
	 * @return array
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
	 * Resolve authoritative unit price for a product & optional variation on the server.
	 *
	 * @param int    $product_id Product ID.
	 * @param string $variation  Variation label.
	 * @return float|WP_Error
	 */
	public static function resolve_product_price( $product_id, $variation = '' ) {
		$post = get_post( $product_id );
		if ( ! $post || 'pingc_product' !== $post->post_type || 'publish' !== $post->post_status ) {
			return new WP_Error( 'invalid_product', __( 'One or more products are no longer available.', 'pingcommerce-for-whatsapp' ), array( 'status' => 400 ) );
		}

		$base_price = (float) get_post_meta( $product_id, '_pingc_price', true );
		$sale_price = get_post_meta( $product_id, '_pingc_sale_price', true );
		$unit_price = ( '' !== $sale_price && (float) $sale_price > 0 ) ? (float) $sale_price : $base_price;

		if ( '' !== $variation ) {
			$raw_vars = get_post_meta( $product_id, '_pingc_variations', true );
			$decoded  = $raw_vars ? json_decode( $raw_vars, true ) : array();
			if ( is_array( $decoded ) ) {
				$matched = false;
				foreach ( $decoded as $var ) {
					if ( isset( $var['label'] ) && $var['label'] === $variation && isset( $var['price'] ) ) {
						$unit_price = (float) $var['price'];
						$matched    = true;
						break;
					}
				}
				if ( ! $matched && false !== strpos( $variation, '/' ) ) {
					$parts = array_map( 'trim', explode( '/', $variation ) );
					foreach ( $decoded as $var ) {
						if ( isset( $var['label'], $var['price'] ) && in_array( $var['label'], $parts, true ) ) {
							$unit_price = (float) $var['price'];
						}
					}
				}
			}
		}

		return max( 0.0, $unit_price );
	}

	/**
	 * Resolve delivery fee from settings.
	 *
	 * @param string $method Delivery method key.
	 * @return float
	 */
	public static function resolve_delivery_fee( $method ) {
		$settings = pingc_get_settings();
		switch ( $method ) {
			case 'outside_dhaka':
				return (float) $settings['delivery_outside_fee'];
			case 'pickup':
				return (float) $settings['delivery_pickup_fee'];
			case 'inside_dhaka':
			default:
				return (float) $settings['delivery_inside_fee'];
		}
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
		return isset( $labels[ $method ] ) ? $labels[ $method ] : $labels['inside_dhaka'];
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
	 * Resolve server-side coupon discount for a given code and subtotal.
	 *
	 * @param string $code     Promo code.
	 * @param float  $subtotal Cart subtotal.
	 * @return array{discount:float,code:string,label:string}
	 */
	public static function resolve_coupon_discount( $code, $subtotal ) {
		$clean = strtoupper( sanitize_text_field( (string) $code ) );
		if ( '' === $clean || $subtotal <= 0 ) {
			return array(
				'discount' => 0.0,
				'code'     => '',
				'label'    => '',
			);
		}
		$settings = pingc_get_settings();
		$coupons  = isset( $settings['coupons'] ) && is_array( $settings['coupons'] ) ? $settings['coupons'] : array();
		foreach ( $coupons as $c ) {
			if ( empty( $c['code'] ) ) {
				continue;
			}
			if ( strtoupper( (string) $c['code'] ) === $clean ) {
				$amt  = isset( $c['amount'] ) ? max( 0.0, (float) $c['amount'] ) : 0.0;
				$type = isset( $c['type'] ) ? $c['type'] : 'fixed';
				$disc = ( 'percent' === $type ) ? round( $subtotal * ( min( 100.0, $amt ) / 100.0 ), 2 ) : $amt;
				$disc = min( $subtotal, $disc );
				return array(
					'discount' => $disc,
					'code'     => $clean,
					'label'    => ( 'percent' === $type ) ? ( $amt . '%' ) : pingc_format_price( $amt ),
				);
			}
		}
		return array(
			'discount' => 0.0,
			'code'     => '',
			'label'    => '',
		);
	}

	/**
	 * Create a new order with server-calculated totals.
	 *
	 * @param array $data Sanitized request data.
	 * @return array|WP_Error
	 */
	public static function create_order( $data ) {
		global $wpdb;

		if ( empty( $data['items'] ) || ! is_array( $data['items'] ) ) {
			return new WP_Error( 'empty_cart', __( 'Your cart is empty.', 'pingcommerce-for-whatsapp' ), array( 'status' => 400 ) );
		}

		$resolved_items = array();
		$subtotal       = 0.0;

		foreach ( $data['items'] as $item ) {
			$product_id = isset( $item['product_id'] ) ? absint( $item['product_id'] ) : 0;
			$qty        = isset( $item['qty'] ) ? max( 1, absint( $item['qty'] ) ) : 1;
			$variation  = isset( $item['variation'] ) ? sanitize_text_field( $item['variation'] ) : '';

			$unit_price = self::resolve_product_price( $product_id, $variation );
			if ( is_wp_error( $unit_price ) ) {
				return $unit_price;
			}

			$stock = (int) get_post_meta( $product_id, '_pingc_stock', true );
			if ( $stock <= 0 ) {
				/* translators: %s: Product title */
				return new WP_Error( 'out_of_stock', sprintf( __( '%s is currently out of stock.', 'pingcommerce-for-whatsapp' ), get_the_title( $product_id ) ), array( 'status' => 400 ) );
			}
			if ( $qty > $stock ) {
				$qty = $stock;
			}

			$line_total       = round( $unit_price * $qty, 2 );
			$subtotal        += $line_total;
			$resolved_items[] = array(
				'product_id'   => $product_id,
				'product_name' => get_the_title( $product_id ),
				'variation'    => $variation,
				'qty'          => $qty,
				'unit_price'   => $unit_price,
				'line_total'   => $line_total,
			);
		}

		$delivery_method = isset( $data['delivery_method'] ) ? sanitize_key( $data['delivery_method'] ) : 'inside_dhaka';
		$delivery_fee    = self::resolve_delivery_fee( $delivery_method );
		$coupon_res      = self::resolve_coupon_discount( isset( $data['coupon_code'] ) ? $data['coupon_code'] : '', $subtotal );
		$discount        = $coupon_res['discount'];
		$total           = max( 0.0, round( $subtotal + $delivery_fee - $discount, 2 ) );

		$orders_table = $wpdb->prefix . 'pingc_orders';
		$items_table  = $wpdb->prefix . 'pingc_order_items';

		$seq          = (int) get_option( 'pingc_order_seq', 1000 ) + 1;
		update_option( 'pingc_order_seq', $seq );
		$order_number = self::get_order_prefix() . '-' . $seq;

		$inserted = $wpdb->insert(
			$orders_table,
			array(
				'order_number'    => $order_number,
				'customer_name'   => sanitize_text_field( $data['customer_name'] ),
				'phone'           => sanitize_text_field( $data['phone'] ),
				'address'         => sanitize_textarea_field( $data['address'] ),
				'district'        => isset( $data['district'] ) ? sanitize_text_field( $data['district'] ) : '',
				'delivery_method' => $delivery_method,
				'subtotal'        => $subtotal,
				'delivery_fee'    => $delivery_fee,
				'discount'        => $discount,
				'total'           => $total,
				'payment_method'  => sanitize_key( $data['payment_method'] ),
				'trxid'           => isset( $data['trxid'] ) ? sanitize_text_field( $data['trxid'] ) : '',
				'order_note'      => isset( $data['order_note'] ) ? sanitize_textarea_field( $data['order_note'] ) : '',
				'status'          => 'new',
				'created_at'      => current_time( 'mysql' ),
			),
			array( '%s', '%s', '%s', '%s', '%s', '%s', '%f', '%f', '%f', '%f', '%s', '%s', '%s', '%s', '%s' )
		);

		if ( false === $inserted ) {
			return new WP_Error( 'db_error', __( 'Could not save order. Please try again.', 'pingcommerce-for-whatsapp' ), array( 'status' => 500 ) );
		}

		$order_id = (int) $wpdb->insert_id;

		foreach ( $resolved_items as $ri ) {
			$wpdb->insert(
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
		}

		$settings = pingc_get_settings();
		if ( 'new' === $settings['stock_deduction_stage'] ) {
			self::deduct_stock_for_order( $order_id );
		}

		$order   = self::get_order( $order_id );
		$summary = self::build_order_message( $order );
		$wa_url  = self::build_whatsapp_url( $settings['whatsapp_number'], $summary );

		return array(
			'order_id'        => $order_id,
			'order_number'    => $order_number,
			'total'           => $total,
			'total_formatted' => pingc_format_price( $total ),
			'wa_url'          => $wa_url,
			'summary_text'    => $summary,
		);
	}

	/**
	 * Deduct stock once per order.
	 *
	 * @param int $order_id Order ID.
	 * @return void
	 */
	public static function deduct_stock_for_order( $order_id ) {
		$deducted = get_option( 'pingc_stock_deducted_' . $order_id, false );
		if ( $deducted ) {
			return;
		}
		$order = self::get_order( $order_id );
		if ( ! $order || empty( $order['items'] ) ) {
			return;
		}
		foreach ( $order['items'] as $item ) {
			$pid   = (int) $item['product_id'];
			$stock = (int) get_post_meta( $pid, '_pingc_stock', true );
			$new   = max( 0, $stock - (int) $item['qty'] );
			update_post_meta( $pid, '_pingc_stock', $new );
		}
		update_option( 'pingc_stock_deducted_' . $order_id, 1, false );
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
	 * Query orders with optional status filter and search.
	 *
	 * @param array $args Query arguments.
	 * @return array
	 */
	public static function get_orders( $args = array() ) {
		global $wpdb;

		$orders_table = $wpdb->prefix . 'pingc_orders';
		$status       = isset( $args['status'] ) ? sanitize_key( $args['status'] ) : '';
		$search       = isset( $args['search'] ) ? sanitize_text_field( $args['search'] ) : '';
		$limit        = isset( $args['limit'] ) ? absint( $args['limit'] ) : 50;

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
		$sql      = 'SELECT * FROM %i WHERE ' . implode( ' AND ', $where ) . ' ORDER BY id DESC LIMIT %d';
		$orders   = $wpdb->get_results( $wpdb->prepare( $sql, $params ), ARRAY_A );

		if ( empty( $orders ) ) {
			return $orders;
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
			$by_order[ $oid ]['count']++;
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
	 * Update order status.
	 *
	 * @param int    $order_id Order ID.
	 * @param string $status   New status.
	 * @return bool
	 */
	public static function update_status( $order_id, $status ) {
		global $wpdb;

		$allowed = array_keys( self::get_statuses() );
		if ( ! in_array( $status, $allowed, true ) ) {
			return false;
		}

		$orders_table = $wpdb->prefix . 'pingc_orders';
		$updated      = $wpdb->update(
			$orders_table,
			array( 'status' => $status ),
			array( 'id' => absint( $order_id ) ),
			array( '%s' ),
			array( '%d' )
		);

		$settings = pingc_get_settings();
		if ( 'confirmed' === $status && 'confirmed' === $settings['stock_deduction_stage'] ) {
			self::deduct_stock_for_order( $order_id );
		}

		return false !== $updated;
	}

	/**
	 * Permanently delete an order and its line items.
	 *
	 * @param int $order_id Order ID.
	 * @return bool
	 */
	public static function delete_order( $order_id ) {
		global $wpdb;

		$oid          = absint( $order_id );
		$orders_table = $wpdb->prefix . 'pingc_orders';
		$items_table  = $wpdb->prefix . 'pingc_order_items';

		$wpdb->delete( $items_table, array( 'order_id' => $oid ), array( '%d' ) );
		$deleted = $wpdb->delete( $orders_table, array( 'id' => $oid ), array( '%d' ) );
		delete_option( 'pingc_stock_deducted_' . $oid );

		return false !== $deleted && $deleted > 0;
	}

	/**
	 * Get KPI summary and 7-day chart stats.
	 *
	 * @return array
	 */
	public static function get_dashboard_stats() {
		global $wpdb;

		$orders_table = $wpdb->prefix . 'pingc_orders';

		$total_orders = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i', $orders_table ) );
		$pending      = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM %i WHERE status IN ('new','confirmed','preparing')", $orders_table ) );
		$revenue      = (float) $wpdb->get_var( $wpdb->prepare( "SELECT COALESCE(SUM(total),0) FROM %i WHERE status != 'cancelled'", $orders_table ) );

		$daily = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT DATE(created_at) AS day, COALESCE(SUM(total),0) AS rev FROM %i WHERE status != 'cancelled' AND created_at >= DATE_SUB(CURDATE(), INTERVAL 6 DAY) GROUP BY DATE(created_at) ORDER BY day ASC",
				$orders_table
			),
			ARRAY_A
		);

		return array(
			'total_orders' => $total_orders,
			'pending'      => $pending,
			'revenue'      => $revenue,
			'daily'        => $daily,
		);
	}

	/**
	 * Get summary metrics and alerts for the WordPress Main Dashboard widget.
	 *
	 * @return array
	 */
	public static function get_wp_dashboard_summary() {
		global $wpdb;

		$orders_table    = $wpdb->prefix . 'pingc_orders';
		$new_count       = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM %i WHERE status = 'new'", $orders_table ) );
		$preparing_count = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM %i WHERE status IN ('confirmed','preparing')", $orders_table ) );
		$today_revenue   = (float) $wpdb->get_var( $wpdb->prepare( "SELECT COALESCE(SUM(total),0) FROM %i WHERE status != 'cancelled' AND DATE(created_at) = CURDATE()", $orders_table ) );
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
	 * Build plain-text WhatsApp order message.
	 *
	 * @param array $order Order array with items.
	 * @return string
	 */
	public static function build_order_message( $order ) {
		$settings   = pingc_get_settings();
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
					pingc_format_price( $item['line_total'] )
				);
			}
		}

		$lines[] = '';
		$lines[] = __( 'Subtotal:', 'pingcommerce-for-whatsapp' ) . ' ' . pingc_format_price( $order['subtotal'] );
		if ( (float) $order['discount'] > 0 ) {
			$lines[] = __( 'Discount:', 'pingcommerce-for-whatsapp' ) . ' -' . pingc_format_price( $order['discount'] );
		}
		$lines[] = __( 'Delivery:', 'pingcommerce-for-whatsapp' ) . ' ' . self::get_delivery_label( $order['delivery_method'] ) . ' (' . pingc_format_price( $order['delivery_fee'] ) . ')';
		$lines[] = '*' . __( 'Total:', 'pingcommerce-for-whatsapp' ) . ' ' . pingc_format_price( $order['total'] ) . '*';
		$lines[] = '';
		$lines[] = __( 'Payment:', 'pingcommerce-for-whatsapp' ) . ' ' . strtoupper( $order['payment_method'] ) . ( '' !== $order['trxid'] ? ' (TrxID: ' . $order['trxid'] . ')' : '' );
		$lines[] = __( 'Name:', 'pingcommerce-for-whatsapp' ) . ' ' . $order['customer_name'];
		$lines[] = __( 'Phone:', 'pingcommerce-for-whatsapp' ) . ' ' . $order['phone'];
		$lines[] = __( 'Address:', 'pingcommerce-for-whatsapp' ) . ' ' . $order['address'];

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
