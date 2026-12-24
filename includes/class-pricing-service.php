<?php
/**
 * Canonical Pricing, Variation Validation & Server-Side Cart Quote Service.
 *
 * Single source of truth used by frontend templates, Elementor widgets,
 * REST /quote, REST /orders, and admin manual order entry.
 *
 * @package PingCommerce
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Resolves authoritative product pricing, variation selections, and live cart quotes.
 */
class PingC_Pricing_Service {

	/**
	 * Compute base and active sale pricing for a product.
	 * Sale price applies ONLY when 0 < sale_price < regular_price.
	 *
	 * @param int $product_id Product post ID.
	 * @return array{regular:float,sale:float,has_sale:bool,active:float,save_pct:int}
	 */
	public static function get_product_base_pricing( $product_id ) {
		$product_id = absint( $product_id );
		$regular    = max( 0.0, round( (float) get_post_meta( $product_id, '_pingc_price', true ), 2 ) );
		$sale_raw   = get_post_meta( $product_id, '_pingc_sale_price', true );
		$sale_val   = '' !== $sale_raw ? round( (float) $sale_raw, 2 ) : 0.0;
		$has_sale   = ( $sale_val > 0.0 && $regular > 0.0 && $sale_val < $regular );
		$active     = $has_sale ? $sale_val : $regular;
		$save_pct   = $has_sale ? (int) round( ( ( $regular - $active ) / $regular ) * 100 ) : 0;

		return array(
			'regular'  => $regular,
			'sale'     => $has_sale ? $sale_val : 0.0,
			'has_sale' => $has_sale,
			'active'   => $active,
			'save_pct' => $save_pct,
		);
	}

	/**
	 * Decode and normalize stored _pingc_variations JSON into deterministic attribute groups.
	 *
	 * @param int $product_id Product post ID.
	 * @return array<string,array<int,array{label:string,price:float,type:string,color:string}>>
	 */
	public static function get_variation_groups( $product_id ) {
		$raw = get_post_meta( absint( $product_id ), '_pingc_variations', true );
		if ( empty( $raw ) ) {
			return array();
		}
		$decoded = is_array( $raw ) ? $raw : json_decode( (string) $raw, true );
		if ( ! is_array( $decoded ) ) {
			return array();
		}

		$groups = array();
		foreach ( $decoded as $entry ) {
			if ( ! is_array( $entry ) || ! isset( $entry['label'] ) ) {
				continue;
			}
			$label = trim( sanitize_text_field( (string) $entry['label'] ) );
			if ( '' === $label ) {
				continue;
			}
			$raw_type = isset( $entry['type'] ) ? trim( sanitize_text_field( (string) $entry['type'] ) ) : '';
			$gname    = ( '' !== $raw_type && 'Option' !== $raw_type ) ? $raw_type : __( 'Select Option', 'pingcommerce-for-whatsapp' );
			$price    = isset( $entry['price'] ) && is_numeric( $entry['price'] ) ? max( 0.0, round( (float) $entry['price'], 2 ) ) : 0.0;
			$color    = isset( $entry['color'] ) ? sanitize_hex_color( (string) $entry['color'] ) : '';

			if ( ! isset( $groups[ $gname ] ) ) {
				$groups[ $gname ] = array();
			}
			$groups[ $gname ][] = array(
				'label' => $label,
				'price' => $price,
				'type'  => $gname,
				'color' => $color ? $color : '',
			);
		}

		return $groups;
	}

	/**
	 * Determine whether a product requires variation selection.
	 *
	 * @param int $product_id Product post ID.
	 * @return bool
	 */
	public static function has_variations( $product_id ) {
		return ! empty( self::get_variation_groups( $product_id ) );
	}

	/**
	 * Compute canonical initial selection and price for display.
	 * Rule (multi-attribute): highest price among selected group options (order-independent).
	 *
	 * @param int $product_id Product post ID.
	 * @return array{label:string,price:float,groups:array}
	 */
	public static function get_default_selection( $product_id ) {
		$base   = self::get_product_base_pricing( $product_id );
		$groups = self::get_variation_groups( $product_id );
		if ( empty( $groups ) ) {
			return array(
				'label'  => '',
				'price'  => $base['active'],
				'groups' => array(),
			);
		}

		$labels = array();
		$prices = array();
		foreach ( $groups as $items ) {
			if ( ! empty( $items[0] ) ) {
				$labels[] = $items[0]['label'];
				$prices[] = (float) $items[0]['price'];
			}
		}

		return array(
			'label'  => implode( ' / ', $labels ),
			'price'  => ! empty( $prices ) ? max( $prices ) : $base['active'],
			'groups' => $groups,
		);
	}

	/**
	 * Strictly validate and resolve a customer-submitted variation string for a product.
	 *
	 * Rules:
	 * - Non-configurable product: empty variation accepted; non-empty rejected.
	 * - Configurable product: empty variation rejected; every attribute group must have
	 *   exactly one valid stored option; unknown options rejected.
	 * - Price rule: max() among selected group option prices (deterministic & order-independent).
	 *
	 * @param int    $product_id Product post ID.
	 * @param string $variation  Submitted variation label (e.g., "Large / Blue" or "500g").
	 * @return array{variation:string,price:float}|WP_Error
	 */
	public static function resolve_selection( $product_id, $variation = '' ) {
		$product_id = absint( $product_id );
		$post       = get_post( $product_id );
		if ( ! $post || 'pingc_product' !== $post->post_type || 'publish' !== $post->post_status ) {
			return new WP_Error(
				'invalid_product',
				__( 'One or more products are no longer available.', 'pingcommerce-for-whatsapp' ),
				array( 'status' => 400 )
			);
		}

		$base      = self::get_product_base_pricing( $product_id );
		$groups    = self::get_variation_groups( $product_id );
		$variation = trim( sanitize_text_field( (string) $variation ) );

		// Simple product (no variations configured).
		if ( empty( $groups ) ) {
			if ( '' !== $variation ) {
				return new WP_Error(
					'invalid_variation',
					/* translators: %s: Product title */
					sprintf( __( 'Selected option is not valid for %s.', 'pingcommerce-for-whatsapp' ), $post->post_title ),
					array( 'status' => 400 )
				);
			}
			return array(
				'variation' => '',
				'price'     => $base['active'],
			);
		}

		// Configurable product: variation selection is strictly required.
		if ( '' === $variation ) {
			return new WP_Error(
				'variation_required',
				/* translators: %s: Product title */
				sprintf( __( 'Please select all required options for %s.', 'pingcommerce-for-whatsapp' ), $post->post_title ),
				array( 'status' => 400 )
			);
		}

		// Exact single-group match shortcut (preserves labels that might contain "/").
		if ( 1 === count( $groups ) ) {
			$only_items = reset( $groups );
			foreach ( $only_items as $opt ) {
				if ( $opt['label'] === $variation ) {
					return array(
						'variation' => $opt['label'],
						'price'     => max( 0.0, (float) $opt['price'] ),
					);
				}
			}
			return new WP_Error(
				'invalid_variation',
				/* translators: %s: Product title */
				sprintf( __( 'Selected option is not valid for %s.', 'pingcommerce-for-whatsapp' ), $post->post_title ),
				array( 'status' => 400 )
			);
		}

		// Multi-group product: split on "/" and match each token to a distinct group.
		$tokens          = array_values( array_filter( array_map( 'trim', explode( '/', $variation ) ), 'strlen' ) );
		$group_names     = array_keys( $groups );
		$matched_groups  = array();
		$canonical_parts = array();
		$selected_prices = array();

		foreach ( $tokens as $token ) {
			$token_matched = false;
			foreach ( $group_names as $gname ) {
				if ( isset( $matched_groups[ $gname ] ) ) {
					continue;
				}
				foreach ( $groups[ $gname ] as $opt ) {
					if ( $opt['label'] === $token ) {
						$matched_groups[ $gname ] = $opt;
						$token_matched            = true;
						break 2;
					}
				}
			}
			if ( ! $token_matched ) {
				return new WP_Error(
					'invalid_variation',
					/* translators: %s: Product title */
					sprintf( __( 'Selected option is not valid for %s.', 'pingcommerce-for-whatsapp' ), $post->post_title ),
					array( 'status' => 400 )
				);
			}
		}

		// Every attribute group must be selected.
		if ( count( $matched_groups ) !== count( $group_names ) ) {
			return new WP_Error(
				'incomplete_variation',
				/* translators: %s: Product title */
				sprintf( __( 'Please select all required options for %s.', 'pingcommerce-for-whatsapp' ), $post->post_title ),
				array( 'status' => 400 )
			);
		}

		// Build canonical label order from stored group order and pick max() price.
		foreach ( $group_names as $gname ) {
			$chosen            = $matched_groups[ $gname ];
			$canonical_parts[] = $chosen['label'];
			$selected_prices[] = max( 0.0, (float) $chosen['price'] );
		}

		return array(
			'variation' => implode( ' / ', $canonical_parts ),
			'price'     => ! empty( $selected_prices ) ? round( max( $selected_prices ), 2 ) : $base['active'],
		);
	}

	/**
	 * Resolve delivery fee strictly for allowed delivery zone keys.
	 *
	 * @param string $method Delivery method key.
	 * @return float|WP_Error
	 */
	public static function resolve_delivery_fee( $method ) {
		$allowed = array( 'inside_dhaka', 'outside_dhaka', 'pickup' );
		if ( ! in_array( $method, $allowed, true ) ) {
			return new WP_Error(
				'invalid_delivery_method',
				__( 'Please select a valid delivery method.', 'pingcommerce-for-whatsapp' ),
				array( 'status' => 400 )
			);
		}
		$settings = pingc_get_settings();
		if ( 'outside_dhaka' === $method ) {
			return max( 0.0, round( (float) $settings['delivery_outside_fee'], 2 ) );
		}
		if ( 'pickup' === $method ) {
			return max( 0.0, round( (float) $settings['delivery_pickup_fee'], 2 ) );
		}
		return max( 0.0, round( (float) $settings['delivery_inside_fee'], 2 ) );
	}

	/**
	 * Resolve coupon discount server-side against an authoritative subtotal.
	 *
	 * @param string $code     Promo code.
	 * @param float  $subtotal Cart subtotal.
	 * @return array{valid:bool,discount:float,code:string,label:string}
	 */
	public static function resolve_coupon( $code, $subtotal ) {
		$clean = strtoupper( trim( sanitize_text_field( (string) $code ) ) );
		if ( strlen( $clean ) > 50 ) {
			$clean = substr( $clean, 0, 50 );
		}
		if ( '' === $clean || $subtotal <= 0 ) {
			return array(
				'valid'    => false,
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
			if ( strtoupper( trim( (string) $c['code'] ) ) === $clean ) {
				$amt  = isset( $c['amount'] ) ? max( 0.0, (float) $c['amount'] ) : 0.0;
				$type = ( isset( $c['type'] ) && 'percent' === $c['type'] ) ? 'percent' : 'fixed';
				$disc = ( 'percent' === $type ) ? round( $subtotal * ( min( 100.0, $amt ) / 100.0 ), 2 ) : round( $amt, 2 );
				$disc = min( $subtotal, $disc );
				return array(
					'valid'    => $disc > 0.0,
					'discount' => $disc,
					'code'     => $clean,
					'label'    => ( 'percent' === $type ) ? ( $amt . '%' ) : pingc_format_price( $amt ),
				);
			}
		}

		return array(
			'valid'    => false,
			'discount' => 0.0,
			'code'     => '',
			'label'    => '',
		);
	}

	/**
	 * Strictly validate and quote a cart payload (items aggregated per product for stock check).
	 * NEVER mutates quantities silently — rejects invalid or over-stock requests with 400.
	 *
	 * @param array  $raw_items       Cart line items.
	 * @param string $delivery_method Delivery zone key.
	 * @param string $coupon_code     Optional coupon code.
	 * @return array|WP_Error
	 */
	public static function quote_cart( $raw_items, $delivery_method = 'inside_dhaka', $coupon_code = '' ) {
		if ( ! is_array( $raw_items ) || empty( $raw_items ) ) {
			return new WP_Error(
				'empty_cart',
				__( 'Your cart is empty.', 'pingcommerce-for-whatsapp' ),
				array( 'status' => 400 )
			);
		}
		if ( count( $raw_items ) > 50 ) {
			return new WP_Error(
				'too_many_items',
				__( 'Too many items in cart (maximum 50 lines).', 'pingcommerce-for-whatsapp' ),
				array( 'status' => 400 )
			);
		}

		$delivery_method = sanitize_key( (string) $delivery_method );
		$delivery_fee    = self::resolve_delivery_fee( $delivery_method );
		if ( is_wp_error( $delivery_fee ) ) {
			return $delivery_fee;
		}

		$resolved_items = array();
		$qty_by_product = array();
		$subtotal       = 0.0;

		foreach ( $raw_items as $line ) {
			if ( ! is_array( $line ) ) {
				return new WP_Error( 'invalid_item', __( 'Invalid cart item.', 'pingcommerce-for-whatsapp' ), array( 'status' => 400 ) );
			}

			$raw_pid = isset( $line['product_id'] ) ? $line['product_id'] : 0;
			$raw_qty = isset( $line['qty'] ) ? $line['qty'] : null;

			if ( ! is_numeric( $raw_pid ) || (int) $raw_pid <= 0 ) {
				return new WP_Error( 'invalid_product', __( 'Invalid product in cart.', 'pingcommerce-for-whatsapp' ), array( 'status' => 400 ) );
			}
			// Reject non-numeric, zero, negative, fractional, or extreme quantities.
			if ( null === $raw_qty || ! is_numeric( $raw_qty ) || (float) $raw_qty <= 0 || floor( (float) $raw_qty ) !== (float) $raw_qty || (int) $raw_qty > 999 ) {
				return new WP_Error( 'invalid_qty', __( 'Quantity must be a positive whole number (1–999).', 'pingcommerce-for-whatsapp' ), array( 'status' => 400 ) );
			}

			$product_id = (int) $raw_pid;
			$qty        = (int) $raw_qty;
			$variation  = isset( $line['variation'] ) && is_scalar( $line['variation'] ) ? (string) $line['variation'] : '';

			$sel = self::resolve_selection( $product_id, $variation );
			if ( is_wp_error( $sel ) ) {
				return $sel;
			}

			if ( ! isset( $qty_by_product[ $product_id ] ) ) {
				$qty_by_product[ $product_id ] = 0;
			}
			$qty_by_product[ $product_id ] += $qty;

			$line_total       = round( $sel['price'] * $qty, 2 );
			$subtotal        += $line_total;
			$resolved_items[] = array(
				'product_id'     => $product_id,
				'product_name'   => (string) get_the_title( $product_id ),
				'variation'      => $sel['variation'],
				'qty'            => $qty,
				'unit_price'     => $sel['price'],
				'unit_price_fmt' => pingc_format_price( $sel['price'] ),
				'line_total'     => $line_total,
				'line_total_fmt' => pingc_format_price( $line_total ),
				'thumb'          => (string) get_the_post_thumbnail_url( $product_id, 'thumbnail' ),
			);
		}

		// Aggregate stock validation across ALL lines sharing the same product_id.
		foreach ( $qty_by_product as $pid => $requested_qty ) {
			$stock = (int) get_post_meta( $pid, '_pingc_stock', true );
			$title = (string) get_the_title( $pid );
			if ( $stock <= 0 ) {
				return new WP_Error(
					'out_of_stock',
					/* translators: %s: Product title */
					sprintf( __( '%s is currently out of stock.', 'pingcommerce-for-whatsapp' ), $title ),
					array( 'status' => 400 )
				);
			}
			if ( $requested_qty > $stock ) {
				return new WP_Error(
					'insufficient_stock',
					/* translators: 1: Product title, 2: Available stock count */
					sprintf( __( 'Only %2$d left in stock for %1$s. Please adjust your quantity.', 'pingcommerce-for-whatsapp' ), $title, $stock ),
					array( 'status' => 400 )
				);
			}
		}

		$subtotal   = round( $subtotal, 2 );
		$coupon_raw = trim( sanitize_text_field( (string) $coupon_code ) );
		$coupon_res = self::resolve_coupon( $coupon_raw, $subtotal );
		$discount   = $coupon_res['discount'];
		$total      = max( 0.0, round( $subtotal + $delivery_fee - $discount, 2 ) );
		$settings   = pingc_get_settings();
		$currency   = ! empty( $settings['currency'] ) ? (string) $settings['currency'] : 'BDT';

		$fingerprint_src = wp_json_encode(
			array(
				'items'    => array_map(
					function ( $i ) {
						return array(
							'id'    => $i['product_id'],
							'var'   => $i['variation'],
							'qty'   => $i['qty'],
							'price' => $i['unit_price'],
						);
					},
					$resolved_items
				),
				'delivery' => $delivery_method,
				'coupon'   => $coupon_res['code'],
				'total'    => $total,
				'currency' => $currency,
			)
		);

		return array(
			'items'            => $resolved_items,
			'qty_by_product'   => $qty_by_product,
			'delivery_method'  => $delivery_method,
			'delivery_fee'     => $delivery_fee,
			'delivery_fee_fmt' => pingc_format_price( $delivery_fee, $currency ),
			'coupon_entered'   => '' !== $coupon_raw,
			'coupon_valid'     => $coupon_res['valid'],
			'coupon_code'      => $coupon_res['code'],
			'discount'         => $discount,
			'discount_fmt'     => pingc_format_price( $discount, $currency ),
			'subtotal'         => $subtotal,
			'subtotal_fmt'     => pingc_format_price( $subtotal, $currency ),
			'total'            => $total,
			'total_fmt'        => pingc_format_price( $total, $currency ),
			'currency'         => $currency,
			'quote_hash'       => hash( 'sha256', (string) $fingerprint_src ),
		);
	}
}
