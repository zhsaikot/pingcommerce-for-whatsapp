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
			'/quote',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( __CLASS__, 'quote_cart' ),
				'permission_callback' => '__return_true',
			)
		);

		register_rest_route(
			'pingc/v1',
			'/orders/(?P<id>\d+)/payment-status',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( __CLASS__, 'update_payment_status' ),
				'permission_callback' => array( __CLASS__, 'admin_permission' ),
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
		$q = substr( sanitize_text_field( (string) $request->get_param( 'q' ) ), 0, 80 );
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
			$pricing  = PingC_Pricing_Service::get_product_base_pricing( $p->ID );
			$active   = $pricing['active'];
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
	/**
	 * Authoritative server-side cart quote endpoint (P0-06).
	 *
	 * @param WP_REST_Request $request Request object.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function quote_cart( $request ) {
		$params = $request->get_json_params();
		if ( ! is_array( $params ) ) {
			$params = $request->get_params();
		}

		$items           = isset( $params['items'] ) && is_array( $params['items'] ) ? $params['items'] : array();
		$delivery_method = isset( $params['delivery_method'] ) && is_scalar( $params['delivery_method'] ) ? sanitize_key( (string) $params['delivery_method'] ) : 'inside_dhaka';
		$coupon_code     = isset( $params['coupon_code'] ) && is_scalar( $params['coupon_code'] ) ? substr( sanitize_text_field( (string) $params['coupon_code'] ), 0, 50 ) : '';

		$quote = PingC_Pricing_Service::quote_cart( $items, $delivery_method, $coupon_code );
		if ( is_wp_error( $quote ) ) {
			return $quote;
		}
		return rest_ensure_response( $quote );
	}

	/**
	 * Handle guest checkout POST with shared validation, attempt-based rate limiting, and idempotency.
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

		// 1. Resolve existing idempotency key FIRST — BEFORE availability, WhatsApp, payment, or stock checks!
		$idem_key = PingC_Order_Manager::normalize_idempotency_key( $params['idempotency_key'] ?? '' );
		if ( '' !== $idem_key ) {
			$fingerprint = PingC_Order_Manager::compute_request_fingerprint( $params );
			$replay      = PingC_Order_Manager::resolve_idempotency( $idem_key, $fingerprint );
			if ( null !== $replay ) {
				return is_wp_error( $replay ) ? $replay : rest_ensure_response( $replay );
			}
		}

		// 2. Count ALL non-replay checkout attempts with Retry-After header (P1-03).
		$ip       = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : 'unknown';
		$rate_key = 'pingc_rl_' . md5( $ip );
		$attempts = (int) get_transient( $rate_key );
		if ( $attempts >= 10 ) {
			$resp = new WP_REST_Response(
				array(
					'code'    => 'rate_limited',
					'message' => __( 'Too many checkout attempts from your connection. Please wait 15 minutes.', 'pingcommerce-for-whatsapp' ),
				),
				429
			);
			$resp->header( 'Retry-After', '900' );
			return $resp;
		}
		set_transient( $rate_key, $attempts + 1, 15 * MINUTE_IN_SECONDS );

		$validated = PingC_Order_Validator::validate( $params, array( 'is_admin' => false ) );
		if ( is_wp_error( $validated ) ) {
			return $validated;
		}

		$result = PingC_Order_Manager::create_order( $validated );
		if ( is_wp_error( $result ) ) {
			if ( 'quote_changed' === $result->get_error_code() ) {
				$err_data = $result->get_error_data();
				return new WP_REST_Response(
					array(
						'code'    => 'quote_changed',
						'message' => $result->get_error_message(),
						'quote'   => is_array( $err_data ) && isset( $err_data['quote'] ) ? $err_data['quote'] : null,
					),
					409
				);
			}
			return $result;
		}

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
		$status   = isset( $params['status'] ) ? sanitize_key( (string) $params['status'] ) : '';

		$res = PingC_Order_Manager::update_status( $order_id, $status );
		if ( is_wp_error( $res ) ) {
			return $res;
		}

		return rest_ensure_response(
			array(
				'success' => true,
				'status'  => $status,
			)
		);
	}

	/**
	 * Update order payment verification status (admin-only).
	 *
	 * @param WP_REST_Request $request Request object.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function update_payment_status( $request ) {
		$order_id       = absint( $request['id'] );
		$params         = $request->get_json_params();
		$payment_status = isset( $params['payment_status'] ) ? sanitize_key( (string) $params['payment_status'] ) : '';

		$res = PingC_Order_Manager::update_payment_status( $order_id, $payment_status );
		if ( is_wp_error( $res ) ) {
			return $res;
		}

		return rest_ensure_response(
			array(
				'success'        => true,
				'payment_status' => $payment_status,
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
		$code     = isset( $params['code'] ) && is_scalar( $params['code'] ) ? substr( sanitize_text_field( (string) $params['code'] ), 0, 50 ) : '';
		$subtotal = isset( $params['subtotal'] ) && is_numeric( $params['subtotal'] ) ? max( 0.0, floatval( $params['subtotal'] ) ) : 0.0;
		$res      = PingC_Pricing_Service::resolve_coupon( $code, $subtotal );

		return rest_ensure_response(
			array(
				'valid'        => $res['valid'],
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

		$validated = PingC_Order_Validator::validate( $params, array( 'is_admin' => true ) );
		if ( is_wp_error( $validated ) ) {
			return $validated;
		}

		$result = PingC_Order_Manager::create_order( $validated );
		if ( is_wp_error( $result ) ) {
			return $result;
		}

		$initial_status = isset( $params['status'] ) ? sanitize_key( (string) $params['status'] ) : 'new';
		if ( 'new' !== $initial_status && ! empty( $result['order_id'] ) ) {
			$st_res = PingC_Order_Manager::update_status( (int) $result['order_id'], $initial_status );
			if ( is_wp_error( $st_res ) ) {
				return $st_res;
			}
		}

		return rest_ensure_response( $result );
	}
}
