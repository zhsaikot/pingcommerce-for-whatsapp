<?php
/**
 * Shared Order Request Validator for Guest Checkout & Manual Admin Orders.
 *
 * @package PingCommerce
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Validates customer fields, phone numbers, delivery zones, and enabled payment methods.
 */
class PingC_Order_Validator {

	/**
	 * Return list of currently enabled AND properly configured payment methods.
	 *
	 * @return array<string,bool>
	 */
	public static function get_enabled_payment_methods() {
		$settings = pingc_get_settings();
		$enabled  = array();

		if ( ! empty( $settings['cod_enabled'] ) ) {
			$enabled['cod'] = true;
		}
		if ( ! empty( $settings['bkash_enabled'] ) && '' !== trim( (string) $settings['bkash_number'] ) ) {
			$enabled['bkash'] = true;
		}
		if ( ! empty( $settings['nagad_enabled'] ) && '' !== trim( (string) $settings['nagad_number'] ) ) {
			$enabled['nagad'] = true;
		}
		if ( ! empty( $settings['bank_enabled'] ) && '' !== trim( (string) $settings['bank_instructions'] ) ) {
			$enabled['bank'] = true;
		}

		return $enabled;
	}

	/**
	 * Check whether merchant WhatsApp number is configured and valid (at least 7 digits).
	 *
	 * @return bool
	 */
	public static function is_whatsapp_configured() {
		$settings = pingc_get_settings();
		$digits   = preg_replace( '/[^0-9]/', '', (string) ( $settings['whatsapp_number'] ?? '' ) );
		return strlen( $digits ) >= 7;
	}

	/**
	 * Validate and sanitize an incoming order payload.
	 *
	 * @param array $params  Raw input parameters.
	 * @param array $options Optional flags: is_admin (bool).
	 * @return array|WP_Error Normalized validated payload.
	 */
	public static function validate( $params, $options = array() ) {
		$is_admin = ! empty( $options['is_admin'] );
		$settings = pingc_get_settings();

		if ( ! is_array( $params ) ) {
			return new WP_Error( 'invalid_payload', __( 'Invalid request body.', 'pingcommerce-for-whatsapp' ), array( 'status' => 400 ) );
		}

		// Require valid merchant WhatsApp number for guest storefront checkout (P1-01).
		if ( ! $is_admin && ! self::is_whatsapp_configured() ) {
			return new WP_Error(
				'store_not_configured',
				__( 'This store is not yet ready to receive WhatsApp orders. Please contact the site administrator.', 'pingcommerce-for-whatsapp' ),
				array( 'status' => 503 )
			);
		}

		$name     = isset( $params['customer_name'] ) && is_scalar( $params['customer_name'] ) ? trim( sanitize_text_field( (string) $params['customer_name'] ) ) : '';
		$phone    = isset( $params['phone'] ) && is_scalar( $params['phone'] ) ? trim( sanitize_text_field( (string) $params['phone'] ) ) : '';
		$address  = isset( $params['address'] ) && is_scalar( $params['address'] ) ? trim( sanitize_textarea_field( (string) $params['address'] ) ) : '';
		$district = isset( $params['district'] ) && is_scalar( $params['district'] ) ? trim( sanitize_text_field( (string) $params['district'] ) ) : '';
		$note     = isset( $params['order_note'] ) && is_scalar( $params['order_note'] ) ? trim( sanitize_textarea_field( (string) $params['order_note'] ) ) : '';
		$coupon   = isset( $params['coupon_code'] ) && is_scalar( $params['coupon_code'] ) ? trim( sanitize_text_field( (string) $params['coupon_code'] ) ) : '';
		$trxid    = isset( $params['trxid'] ) && is_scalar( $params['trxid'] ) ? strtoupper( trim( sanitize_text_field( (string) $params['trxid'] ) ) ) : '';
		$idem_key   = isset( $params['idempotency_key'] ) && is_scalar( $params['idempotency_key'] ) ? trim( sanitize_text_field( (string) $params['idempotency_key'] ) ) : '';
		$quote_hash = isset( $params['quote_hash'] ) && is_scalar( $params['quote_hash'] ) ? strtolower( trim( sanitize_text_field( (string) $params['quote_hash'] ) ) ) : '';

		// Enforce bounded field lengths.
		if ( strlen( $name ) > 150 || strlen( $phone ) > 30 || strlen( $address ) > 1000 || strlen( $district ) > 100 || strlen( $note ) > 500 || strlen( $trxid ) > 100 || strlen( $coupon ) > 50 ) {
			return new WP_Error( 'field_too_long', __( 'One or more fields exceed the allowed length.', 'pingcommerce-for-whatsapp' ), array( 'status' => 400 ) );
		}

		// Delivery method allowlist (NO silent fallback).
		$allowed_delivery = array( 'inside_dhaka', 'outside_dhaka', 'pickup' );
		$delivery_method  = isset( $params['delivery_method'] ) && is_scalar( $params['delivery_method'] ) ? sanitize_key( (string) $params['delivery_method'] ) : '';
		if ( ! in_array( $delivery_method, $allowed_delivery, true ) ) {
			return new WP_Error( 'invalid_delivery_method', __( 'Please select a valid delivery method.', 'pingcommerce-for-whatsapp' ), array( 'status' => 400 ) );
		}

		// Conditional address requirement: required for delivery, optional for Store Pickup.
		if ( '' === $name || '' === $phone || ( 'pickup' !== $delivery_method && '' === $address ) ) {
			return new WP_Error(
				'missing_fields',
				'pickup' === $delivery_method
					? __( 'Please fill in your name and phone number.', 'pingcommerce-for-whatsapp' )
					: __( 'Please fill in your name, phone number, and delivery address.', 'pingcommerce-for-whatsapp' ),
				array( 'status' => 400 )
			);
		}

		// Phone validation (BD format when BDT currency active).
		$digits = preg_replace( '/[^0-9]/', '', $phone );
		if ( 'BDT' === $settings['currency'] ) {
			if ( ! preg_match( '/^(?:88)?01[3-9]\d{8}$/', $digits ) ) {
				return new WP_Error(
					'invalid_phone',
					__( 'Please enter a valid Bangladesh mobile number (e.g., 017XXXXXXXX).', 'pingcommerce-for-whatsapp' ),
					array( 'status' => 400 )
				);
			}
		} elseif ( strlen( $digits ) < 7 || strlen( $digits ) > 15 ) {
			return new WP_Error( 'invalid_phone', __( 'Please enter a valid phone number.', 'pingcommerce-for-whatsapp' ), array( 'status' => 400 ) );
		}

		// Payment method allowlist + enabled/configured check.
		$all_payments   = array( 'cod', 'bkash', 'nagad', 'bank' );
		$payment_method = isset( $params['payment_method'] ) && is_scalar( $params['payment_method'] ) ? sanitize_key( (string) $params['payment_method'] ) : '';
		if ( ! in_array( $payment_method, $all_payments, true ) ) {
			return new WP_Error( 'invalid_payment_method', __( 'Please select a valid payment method.', 'pingcommerce-for-whatsapp' ), array( 'status' => 400 ) );
		}

		$enabled_payments = self::get_enabled_payment_methods();
		if ( ! $is_admin ) {
			if ( empty( $enabled_payments ) ) {
				return new WP_Error(
					'no_payment_methods',
					__( 'No payment methods are currently enabled for this store.', 'pingcommerce-for-whatsapp' ),
					array( 'status' => 503 )
				);
			}
			if ( empty( $enabled_payments[ $payment_method ] ) ) {
				return new WP_Error(
					'payment_method_disabled',
					__( 'The selected payment method is not currently available.', 'pingcommerce-for-whatsapp' ),
					array( 'status' => 400 )
				);
			}
		}

		// Mobile payment TrxID check.
		if ( in_array( $payment_method, array( 'bkash', 'nagad' ), true ) && ! $is_admin ) {
			if ( '' === $trxid || strlen( $trxid ) < 4 || ! preg_match( '/^[A-Z0-9\-_]+$/', $trxid ) ) {
				return new WP_Error(
					'missing_trxid',
					__( 'Please enter a valid Transaction ID (TrxID).', 'pingcommerce-for-whatsapp' ),
					array( 'status' => 400 )
				);
			}
		}

		// Normalize idempotency key (only printable safe token chars).
		if ( '' !== $idem_key ) {
			$idem_key = preg_replace( '/[^A-Za-z0-9\-_]/', '', $idem_key );
			if ( strlen( $idem_key ) > 64 ) {
				$idem_key = substr( $idem_key, 0, 64 );
			}
		}

		$items = isset( $params['items'] ) && is_array( $params['items'] ) ? $params['items'] : array();
		if ( empty( $items ) ) {
			return new WP_Error( 'empty_cart', __( 'Your cart is empty.', 'pingcommerce-for-whatsapp' ), array( 'status' => 400 ) );
		}

		if ( '' !== $quote_hash && ! preg_match( '/^[a-f0-9]{64}$/', $quote_hash ) ) {
			return new WP_Error( 'invalid_quote_hash', __( 'Invalid quote reference. Please refresh your cart summary.', 'pingcommerce-for-whatsapp' ), array( 'status' => 400 ) );
		}

		$payment_status = in_array( $payment_method, array( 'bkash', 'nagad', 'bank' ), true ) && '' !== $trxid
			? 'awaiting_verification'
			: 'unpaid';

		return array(
			'customer_name'   => $name,
			'phone'           => $phone,
			'address'         => $address,
			'district'        => $district,
			'delivery_method' => $delivery_method,
			'payment_method'  => $payment_method,
			'payment_status'  => $payment_status,
			'trxid'           => $trxid,
			'order_note'      => $note,
			'coupon_code'     => $coupon,
			'idempotency_key' => $idem_key,
			'quote_hash'      => $quote_hash,
			'require_quote'   => ! $is_admin,
			'items'           => $items,
		);
	}
}
