<?php
/**
 * REST API Endpoints under /wp-json/pingc/v1/.
 *
 * @package PingCommerce
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers PingCommerce REST routes.
 */
class PingC_REST_API {

	/**
	 * Hook REST API init.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'rest_api_init', array( __CLASS__, 'register_routes' ) );
	}

	/**
	 * Register endpoints.
	 *
	 * @return void
	 */
	public static function register_routes() {
		register_rest_route(
			'pingc/v1',
			'/orders',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( __CLASS__, 'create_order' ),
				'permission_callback' => '__return_true',
			)
		);

		register_rest_route(
			'pingc/v1',
			'/orders/(?P<id>\d+)',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( __CLASS__, 'get_order' ),
					'permission_callback' => array( __CLASS__, 'admin_permission' ),
				),
				array(
					'methods'             => WP_REST_Server::DELETABLE,
					'callback'            => array( __CLASS__, 'delete_order' ),
					'permission_callback' => array( __CLASS__, 'admin_permission' ),
				),
			)
		);

		register_rest_route(
			'pingc/v1',
			'/coupon-check',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( __CLASS__, 'check_coupon' ),
				'permission_callback' => '__return_true',
			)
		);

		register_rest_route(
			'pingc/v1',
			'/orders/(?P<id>\d+)/status',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( __CLASS__, 'update_order_status' ),
				'permission_callback' => array( __CLASS__, 'admin_permission' ),
			)
		);

		register_rest_route(
			'pingc/v1',
			'/demo-import',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( __CLASS__, 'import_demo' ),
				'permission_callback' => array( __CLASS__, 'admin_permission' ),
			)
		);

		register_rest_route(
			'pingc/v1',
			'/admin/orders',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( __CLASS__, 'create_manual_order' ),
				'permission_callback' => array( __CLASS__, 'admin_permission' ),
			)
		);

		register_rest_route(
			'pingc/v1',
			'/search',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( __CLASS__, 'live_search' ),
				'permission_callback' => '__return_true',
			)
		);

		register_rest_route(
			'pingc/v1',
			'/reviews',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( 'PingC_Reviews', 'submit_review' ),
				'permission_callback' => '__return_true',
			)
		);
	}

	/**
	 * Live product search endpoint for instant autocomplete dropdown.
	 *
	 * @param WP_REST_Request $request Request object.
	 * @return WP_REST_Response
	 */
	public static function live_search( $request ) {
		$q     = sanitize_text_field( (string) $request->get_param( 'q' ) );
		$limit = absint( $request->get_param( 'limit' ) );
		if ( $limit < 1 || $limit > 10 ) {
			$limit = 6;
		}
		if ( strlen( $q ) < 1 ) {
			return rest_ensure_response( array() );
		}

		$query = new WP_Query(
			array(
				'post_type'      => 'pingc_product',
				'post_status'    => 'publish',
				's'              => $q,
				'posts_per_page' => $limit,
				'no_found_rows'  => true,
			)
		);

		$results = array();
		foreach ( $query->posts as $p ) {
			$price    = (float) get_post_meta( $p->ID, '_pingc_price', true );
			$sale     = get_post_meta( $p->ID, '_pingc_sale_price', true );
			$active   = ( '' !== $sale && (float) $sale > 0 && $price > (float) $sale ) ? (float) $sale : $price;
			$stock    = (int) get_post_meta( $p->ID, '_pingc_stock', true );
			$terms    = wp_get_post_terms( $p->ID, 'pingc_category', array( 'fields' => 'names' ) );
			$cat_name = ( ! is_wp_error( $terms ) && ! empty( $terms ) ) ? $terms[0] : '';
			$thumb    = get_the_post_thumbnail_url( $p->ID, 'thumbnail' );

			$results[] = array(
				'id'        => (int) $p->ID,
				'title'     => (string) $p->post_title,
				'url'       => esc_url_raw( get_permalink( $p->ID ) ),
				'thumb'     => $thumb ? esc_url_raw( $thumb ) : '',
				'price'     => $active,
				'price_fmt' => pingc_format_price( $active ),
				'category'  => (string) $cat_name,
				'in_stock'  => ( $stock > 0 ),
			);
		}

		return rest_ensure_response( $results );
	}

	/**
	 * Admin permission check.
	 *
	 * @return bool
	 */
	public static function admin_permission() {
		return current_user_can( 'manage_options' );
	}

	/**
	 * Handle guest checkout POST.
	 *
	 * @param WP_REST_Request $request Request object.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function create_order( $request ) {
		$params = $request->get_json_params();
		if ( ! is_array( $params ) ) {
			$params = $request->get_params();
		}

		// Honeypot check.
		if ( ! empty( $params['pingc_hp_website'] ) ) {
			return new WP_Error( 'spam_detected', __( 'Invalid submission.', 'pingcommerce-for-whatsapp' ), array( 'status' => 400 ) );
		}

		// IP rate limit: max 5 orders per 15 minutes.
		$ip        = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : 'unknown';
		$rate_key  = 'pingc_rl_' . md5( $ip );
		$attempts  = (int) get_transient( $rate_key );
		if ( $attempts >= 5 ) {
			return new WP_Error( 'rate_limited', __( 'Too many orders from your connection. Please wait 15 minutes.', 'pingcommerce-for-whatsapp' ), array( 'status' => 429 ) );
		}

		$name    = isset( $params['customer_name'] ) ? sanitize_text_field( $params['customer_name'] ) : '';
		$phone   = isset( $params['phone'] ) ? sanitize_text_field( $params['phone'] ) : '';
		$address = isset( $params['address'] ) ? sanitize_textarea_field( $params['address'] ) : '';

		if ( '' === $name || '' === $phone || '' === $address ) {
			return new WP_Error( 'missing_fields', __( 'Please fill in your name, phone number, and delivery address.', 'pingcommerce-for-whatsapp' ), array( 'status' => 400 ) );
		}

		// Phone validation (BD format 01XXXXXXXXX when BDT currency is active).
		$settings = pingc_get_settings();
		$digits   = preg_replace( '/[^0-9]/', '', $phone );
		if ( 'BDT' === $settings['currency'] ) {
			if ( ! preg_match( '/^(?:88)?01[3-9]\d{8}$/', $digits ) ) {
				return new WP_Error( 'invalid_phone', __( 'Please enter a valid Bangladesh mobile number (e.g., 017XXXXXXXX).', 'pingcommerce-for-whatsapp' ), array( 'status' => 400 ) );
			}
		} elseif ( strlen( $digits ) < 7 || strlen( $digits ) > 15 ) {
			return new WP_Error( 'invalid_phone', __( 'Please enter a valid phone number.', 'pingcommerce-for-whatsapp' ), array( 'status' => 400 ) );
		}

		$payment_method = isset( $params['payment_method'] ) ? sanitize_key( $params['payment_method'] ) : 'cod';
		$trxid          = isset( $params['trxid'] ) ? sanitize_text_field( $params['trxid'] ) : '';
		if ( in_array( $payment_method, array( 'bkash', 'nagad' ), true ) && '' === $trxid ) {
			return new WP_Error( 'missing_trxid', __( 'Please enter your Transaction ID (TrxID).', 'pingcommerce-for-whatsapp' ), array( 'status' => 400 ) );
		}

		$result = PingC_Order_Manager::create_order(
			array(
				'customer_name'   => $name,
				'phone'           => $phone,
				'address'         => $address,
				'district'        => isset( $params['district'] ) ? sanitize_text_field( $params['district'] ) : '',
				'delivery_method' => isset( $params['delivery_method'] ) ? sanitize_key( $params['delivery_method'] ) : 'inside_dhaka',
				'payment_method'  => $payment_method,
				'trxid'           => $trxid,
				'order_note'      => isset( $params['order_note'] ) ? sanitize_textarea_field( $params['order_note'] ) : '',
				'coupon_code'     => isset( $params['coupon_code'] ) ? sanitize_text_field( $params['coupon_code'] ) : '',
				'items'           => isset( $params['items'] ) && is_array( $params['items'] ) ? $params['items'] : array(),
			)
		);

		if ( is_wp_error( $result ) ) {
			return $result;
		}

		set_transient( $rate_key, $attempts + 1, 15 * MINUTE_IN_SECONDS );

		return rest_ensure_response( $result );
	}

	/**
	 * Fetch order details for admin modal.
	 *
	 * @param WP_REST_Request $request Request object.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function get_order( $request ) {
		$order_id = absint( $request['id'] );
		$order    = PingC_Order_Manager::get_order( $order_id );
		if ( ! $order ) {
			return new WP_Error( 'not_found', __( 'Order not found.', 'pingcommerce-for-whatsapp' ), array( 'status' => 404 ) );
		}

		$settings   = pingc_get_settings();
		$store_name = ! empty( $settings['store_name'] ) ? $settings['store_name'] : __( 'our store', 'pingcommerce-for-whatsapp' );
		/* translators: 1: Store name, 2: Order number */
		$reply_msg               = sprintf( __( 'Hello! Regarding your %1$s order #%2$s:', 'pingcommerce-for-whatsapp' ), $store_name, $order['order_number'] );
		$order['reply_wa_url']   = PingC_Order_Manager::build_whatsapp_url( $order['phone'], $reply_msg );
		$order['total_fmt']      = pingc_format_price( $order['total'] );
		$order['subtotal_fmt']   = pingc_format_price( $order['subtotal'] );
		$order['delivery_fmt']   = pingc_format_price( $order['delivery_fee'] );
		$order['delivery_label'] = PingC_Order_Manager::get_delivery_label( $order['delivery_method'] );

		if ( ! empty( $order['items'] ) ) {
			foreach ( $order['items'] as &$item ) {
				$item['unit_price_fmt'] = pingc_format_price( $item['unit_price'] );
				$item['line_total_fmt'] = pingc_format_price( $item['line_total'] );
				$item['thumb_url']      = ! empty( $item['product_id'] ) ? (string) get_the_post_thumbnail_url( (int) $item['product_id'], 'thumbnail' ) : '';
			}
		}

		return rest_ensure_response( $order );
	}

	/**
	 * Update order status.
	 *
	 * @param WP_REST_Request $request Request object.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function update_order_status( $request ) {
		$order_id = absint( $request['id'] );
		$params   = $request->get_json_params();
		$status   = isset( $params['status'] ) ? sanitize_key( $params['status'] ) : '';

		if ( ! PingC_Order_Manager::update_status( $order_id, $status ) ) {
			return new WP_Error( 'update_failed', __( 'Invalid status or order ID.', 'pingcommerce-for-whatsapp' ), array( 'status' => 400 ) );
		}

		return rest_ensure_response(
			array(
				'success' => true,
				'status'  => $status,
			)
		);
	}

	/**
	 * Delete an order from WP Admin.
	 *
	 * @param WP_REST_Request $request Request object.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function delete_order( $request ) {
		$order_id = absint( $request['id'] );
		if ( ! PingC_Order_Manager::delete_order( $order_id ) ) {
			return new WP_Error( 'delete_failed', __( 'Could not delete order.', 'pingcommerce-for-whatsapp' ), array( 'status' => 404 ) );
		}
		return rest_ensure_response( array( 'deleted' => true ) );
	}

	/**
	 * Validate a promo coupon code against a subtotal.
	 *
	 * @param WP_REST_Request $request Request object.
	 * @return WP_REST_Response
	 */
	public static function check_coupon( $request ) {
		$params   = $request->get_json_params();
		$code     = isset( $params['code'] ) ? sanitize_text_field( $params['code'] ) : '';
		$subtotal = isset( $params['subtotal'] ) ? max( 0.0, floatval( $params['subtotal'] ) ) : 0.0;
		$res      = PingC_Order_Manager::resolve_coupon_discount( $code, $subtotal );

		return rest_ensure_response(
			array(
				'valid'        => $res['discount'] > 0,
				'code'         => $res['code'],
				'discount'     => $res['discount'],
				'discount_fmt' => pingc_format_price( $res['discount'] ),
			)
		);
	}

	/**
	 * Trigger 1-click demo product import.
	 *
	 * @return WP_REST_Response
	 */
	public static function import_demo() {
		return rest_ensure_response( PingC_Demo_Importer::import() );
	}

	/**
	 * Create a manual order from WP Admin.
	 *
	 * @param WP_REST_Request $request Request object.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function create_manual_order( $request ) {
		$params = $request->get_json_params();
		if ( ! is_array( $params ) ) {
			$params = $request->get_params();
		}

		$name    = isset( $params['customer_name'] ) ? sanitize_text_field( $params['customer_name'] ) : '';
		$phone   = isset( $params['phone'] ) ? sanitize_text_field( $params['phone'] ) : '';
		$address = isset( $params['address'] ) ? sanitize_textarea_field( $params['address'] ) : '';

		if ( '' === $name || '' === $phone || '' === $address ) {
			return new WP_Error( 'missing_fields', __( 'Please fill in customer name, phone number, and address.', 'pingcommerce-for-whatsapp' ), array( 'status' => 400 ) );
		}

		$result = PingC_Order_Manager::create_order(
			array(
				'customer_name'   => $name,
				'phone'           => $phone,
				'address'         => $address,
				'district'        => isset( $params['district'] ) ? sanitize_text_field( $params['district'] ) : '',
				'delivery_method' => isset( $params['delivery_method'] ) ? sanitize_key( $params['delivery_method'] ) : 'inside_dhaka',
				'payment_method'  => isset( $params['payment_method'] ) ? sanitize_key( $params['payment_method'] ) : 'cod',
				'trxid'           => isset( $params['trxid'] ) ? sanitize_text_field( $params['trxid'] ) : '',
				'order_note'      => isset( $params['order_note'] ) ? sanitize_textarea_field( $params['order_note'] ) : '',
				'items'           => isset( $params['items'] ) && is_array( $params['items'] ) ? $params['items'] : array(),
			)
		);

		if ( is_wp_error( $result ) ) {
			return $result;
		}

		$initial_status = isset( $params['status'] ) ? sanitize_key( $params['status'] ) : 'new';
		if ( 'new' !== $initial_status && ! empty( $result['order_id'] ) ) {
			PingC_Order_Manager::update_status( (int) $result['order_id'], $initial_status );
		}

		return rest_ensure_response( $result );
	}
}
