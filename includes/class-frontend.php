<?php
/**
 * Frontend Storefront Controller: Shortcode, Block, Single Product, Cart & Checkout.
 *
 * @package PingCommerce
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Handles storefront rendering and strict asset scoping.
 */
class PingC_Frontend {

	/**
	 * Track whether storefront assets are needed on the current request.
	 *
	 * @var bool
	 */
	private static $assets_needed = false;

	/**
	 * Hook into WordPress frontend.
	 *
	 * @return void
	 */
	public static function init() {
		add_shortcode( 'pingc_grid', array( __CLASS__, 'render_shortcode' ) );
		add_shortcode( 'pingc_search', array( __CLASS__, 'render_search_shortcode' ) );
		add_shortcode( 'pingc_wishlist_button', array( __CLASS__, 'render_wishlist_button_shortcode' ) );
		add_action( 'init', array( __CLASS__, 'register_block' ) );
		add_filter( 'the_content', array( __CLASS__, 'filter_single_product_content' ) );
		add_filter( 'post_thumbnail_html', array( __CLASS__, 'hide_theme_single_thumbnail' ), 10, 2 );
		add_filter( 'template_include', array( __CLASS__, 'override_archive_template' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'maybe_enqueue_assets' ) );
		add_action( 'wp_footer', array( __CLASS__, 'render_footer_overlays' ) );
	}

	/**
	 * Register Gutenberg block with server-side render callback.
	 *
	 * @return void
	 */
	public static function register_block() {
		if ( ! function_exists( 'register_block_type' ) ) {
			return;
		}
		register_block_type(
			'pingc/product-grid',
			array(
				'render_callback' => array( __CLASS__, 'render_shortcode' ),
			)
		);
	}

	/**
	 * Enqueue frontend CSS & JS only on PingCommerce pages.
	 *
	 * @return void
	 */
	public static function maybe_enqueue_assets() {
		global $post;

		$should_load = is_singular( 'pingc_product' ) || is_post_type_archive( 'pingc_product' ) || is_tax( 'pingc_category' );
		if ( ! $should_load && $post instanceof WP_Post ) {
			if ( has_shortcode( $post->post_content, 'pingc_grid' ) || has_shortcode( $post->post_content, 'pingc_search' ) || has_shortcode( $post->post_content, 'pingc_wishlist_button' ) || ( function_exists( 'has_block' ) && has_block( 'pingc/product-grid', $post ) ) ) {
				$should_load = true;
			}
		}

		if ( $should_load ) {
			self::enqueue_storefront_assets();
		}
	}

	/**
	 * Enqueue and localize storefront CSS/JS.
	 *
	 * @return void
	 */
	public static function enqueue_storefront_assets() {
		self::$assets_needed = true;

		wp_enqueue_style(
			'pingc-frontend',
			PINGC_PLUGIN_URL . 'assets/css/frontend.css',
			array(),
			PINGC_VERSION
		);
		wp_add_inline_style( 'pingc-frontend', pingc_get_appearance_css( '.pingc-store' ) );

		wp_enqueue_script(
			'pingc-frontend',
			PINGC_PLUGIN_URL . 'assets/js/frontend.js',
			array(),
			PINGC_VERSION,
			true
		);

		$settings = pingc_get_settings();
		$symbol   = 'BDT' === $settings['currency'] ? '৳' : ( 'EUR' === $settings['currency'] ? '€' : '$' );

		wp_localize_script(
			'pingc-frontend',
			'pingcStore',
			array(
				'restUrl'        => esc_url_raw( rest_url( 'pingc/v1' ) ),
				'currencySymbol' => $symbol,
				'siteKey'        => substr( md5( home_url( '/' ) ), 0, 8 ),
				'waConfigured'   => PingC_Order_Validator::is_whatsapp_configured(),
				'enabledPays'    => array_keys( PingC_Order_Validator::get_enabled_payment_methods() ),
				'features'       => array(
					'liveSearch' => ! empty( $settings['enable_live_search'] ),
					'wishlist'   => ! empty( $settings['enable_wishlist'] ),
					'reviews'    => ! empty( $settings['enable_reviews'] ),
				),
				'deliveryFees'   => array(
					'inside_dhaka'  => (float) $settings['delivery_inside_fee'],
					'outside_dhaka' => (float) $settings['delivery_outside_fee'],
					'pickup'        => (float) $settings['delivery_pickup_fee'],
				),
				'i18n'           => array(
					'added'           => __( 'Added to cart', 'pingcommerce-for-whatsapp' ),
					'emptyCart'       => __( 'Your cart is empty.', 'pingcommerce-for-whatsapp' ),
					'copied'          => __( 'Order summary copied!', 'pingcommerce-for-whatsapp' ),
					'submitting'      => __( 'Placing order...', 'pingcommerce-for-whatsapp' ),
					'placeOrder'      => __( 'Place Order & Send on WhatsApp', 'pingcommerce-for-whatsapp' ),
					'outOfStock'      => __( 'Out of Stock', 'pingcommerce-for-whatsapp' ),
					/* translators: 1: Coupon code, 2: Formatted discount amount */
					'couponApplied'   => __( 'Coupon %1$s applied: -%2$s', 'pingcommerce-for-whatsapp' ),
					'couponInvalid'   => __( 'Invalid or expired promo code.', 'pingcommerce-for-whatsapp' ),
					/* translators: %s: Formatted savings amount */
					'youSaved'        => __( 'You saved %s!', 'pingcommerce-for-whatsapp' ),
					'deliveryInside'  => __( 'Delivery (Inside Dhaka)', 'pingcommerce-for-whatsapp' ),
					'deliveryOutside' => __( 'Delivery (Outside Dhaka)', 'pingcommerce-for-whatsapp' ),
					'deliveryPickup'  => __( 'Delivery (Store Pickup)', 'pingcommerce-for-whatsapp' ),
					'deliveryCharge'  => __( 'Delivery Charge', 'pingcommerce-for-whatsapp' ),
					/* translators: %s: Coupon code */
					'couponLabel'     => __( 'Coupon (%s)', 'pingcommerce-for-whatsapp' ),
					'bkashPrompt'     => __( 'Send Money to bKash:', 'pingcommerce-for-whatsapp' ),
					'nagadPrompt'     => __( 'Send Money to Nagad:', 'pingcommerce-for-whatsapp' ),
					'bankDefault'     => __( 'Bank transfer details', 'pingcommerce-for-whatsapp' ),
					'networkError'    => __( 'Network error. Please try again.', 'pingcommerce-for-whatsapp' ),
					'genericError'    => __( 'Error', 'pingcommerce-for-whatsapp' ),
					'emptyWishlist'   => __( 'No saved items yet.', 'pingcommerce-for-whatsapp' ),
					'moveToCart'      => __( 'Move to Cart', 'pingcommerce-for-whatsapp' ),
					'remove'          => __( 'Remove', 'pingcommerce-for-whatsapp' ),
					'searchNoResults' => __( 'No matching products found.', 'pingcommerce-for-whatsapp' ),
					'searching'       => __( 'Searching...', 'pingcommerce-for-whatsapp' ),
					'reviewSaving'    => __( 'Submitting...', 'pingcommerce-for-whatsapp' ),
					'reviewSubmit'    => __( 'Submit Review', 'pingcommerce-for-whatsapp' ),
					'selectRating'    => __( 'Please select a star rating.', 'pingcommerce-for-whatsapp' ),
				),
			)
		);
	}

	/**
	 * Check if shop is currently open based on Shop Hours setting.
	 *
	 * @return bool
	 */
	public static function is_shop_open() {
		$settings = pingc_get_settings();
		if ( empty( $settings['shop_hours_enabled'] ) ) {
			return true;
		}
		$now   = current_time( 'H:i' );
		$open  = $settings['shop_open_time'];
		$close = $settings['shop_close_time'];
		if ( $open <= $close ) {
			return ( $now >= $open && $now <= $close );
		}
		return ( $now >= $open || $now <= $close );
	}

	/**
	 * Render [pingc_search] live product search shortcode.
	 *
	 * @param array $atts Shortcode attributes.
	 * @return string
	 */
	public static function render_search_shortcode( $atts = array() ) {
		self::enqueue_storefront_assets();
		$atts = shortcode_atts(
			array(
				'placeholder' => __( 'Search products...', 'pingcommerce-for-whatsapp' ),
				'limit'       => 6,
			),
			$atts,
			'pingc_search'
		);
		ob_start();
		?>
		<div class="pingc-store pingc-search-wrap" data-limit="<?php echo esc_attr( (string) absint( $atts['limit'] ) ); ?>">
			<input type="search" class="pingc-input pingc-js-live-search" placeholder="<?php echo esc_attr( $atts['placeholder'] ); ?>" autocomplete="off" />
			<div class="pingc-search-dropdown" hidden></div>
		</div>
		<?php
		return ob_get_clean();
	}

	/**
	 * Render [pingc_wishlist_button] drawer trigger shortcode.
	 *
	 * @param array $atts Shortcode attributes.
	 * @return string
	 */
	public static function render_wishlist_button_shortcode( $atts = array() ) {
		self::enqueue_storefront_assets();
		$atts = shortcode_atts(
			array(
				'label' => __( 'Wishlist', 'pingcommerce-for-whatsapp' ),
			),
			$atts,
			'pingc_wishlist_button'
		);
		ob_start();
		?>
		<div class="pingc-store" style="display:inline-block;">
			<button type="button" class="pingc-btn pingc-btn--outline pingc-js-open-wishlist">
				&#9825; <?php echo esc_html( $atts['label'] ); ?> (<span class="pingc-wishlist-count">0</span>)
			</button>
		</div>
		<?php
		return ob_get_clean();
	}

	/**
	 * Render [pingc_grid] shortcode.
	 *
	 * @param array $atts Shortcode attributes.
	 * @return string
	 */
	public static function render_shortcode( $atts = array() ) {
		self::enqueue_storefront_assets();

		$atts = shortcode_atts(
			array(
				'limit'    => 12,
				'category' => '',
			),
			$atts,
			'pingc_grid'
		);

		$query_args = array(
			'post_type'      => 'pingc_product',
			'post_status'    => 'publish',
			'posts_per_page' => absint( $atts['limit'] ),
		);

		if ( '' !== $atts['category'] ) {
			$query_args['tax_query'] = array(
				array(
					'taxonomy' => 'pingc_category',
					'field'    => 'slug',
					'terms'    => sanitize_title( $atts['category'] ),
				),
			);
		}

		$products   = get_posts( $query_args );
		$categories = get_terms(
			array(
				'taxonomy'   => 'pingc_category',
				'hide_empty' => true,
			)
		);
		$settings   = pingc_get_settings();
		$is_open    = self::is_shop_open();

		ob_start();
		include PINGC_PLUGIN_DIR . 'templates/frontend/product-grid.php';
		return ob_get_clean();
	}

	/**
	 * Inject single product purchase UI via the_content (Block & Classic theme safe).
	 *
	 * @param string $content Post content.
	 * @return string
	 */
	public static function filter_single_product_content( $content ) {
		if ( ! is_singular( 'pingc_product' ) || ! in_the_loop() || ! is_main_query() ) {
			return $content;
		}

		$product_id = get_the_ID();

		// Let Elementor Pro Theme Builder or Elementor-edited products control their own layout.
		if ( class_exists( 'PingC_Elementor' ) && PingC_Elementor::is_elementor_single_template( $product_id ) ) {
			self::enqueue_storefront_assets();
			return $content;
		}

		// Elementor Free mode: render assigned Elementor Library Single Product template.
		if ( class_exists( 'PingC_Elementor' ) ) {
			$assigned_tpl = PingC_Elementor::get_assigned_template_id( 'single' );
			if ( $assigned_tpl > 0 ) {
				$rendered = PingC_Elementor::render_elementor_template( $assigned_tpl );
				if ( '' !== $rendered ) {
					return '<div class="pingc-store pingc-el-single-tpl">' . $rendered . '</div>';
				}
			}
		}

		self::enqueue_storefront_assets();
		$settings         = pingc_get_settings();
		$product_desc     = $content;
		$related_products = get_posts(
			array(
				'post_type'      => 'pingc_product',
				'post_status'    => 'publish',
				'posts_per_page' => 4,
				'post__not_in'   => array( $product_id ),
			)
		);

		ob_start();
		include PINGC_PLUGIN_DIR . 'templates/frontend/single-product.php';
		return ob_get_clean();
	}

	/**
	 * Use PingCommerce unified storefront template on product & category archives,
	 * while letting Elementor Pro Theme Builder Archive templates take precedence.
	 *
	 * @param string $template Resolved template path.
	 * @return string
	 */
	public static function override_archive_template( $template ) {
		if ( is_post_type_archive( 'pingc_product' ) || is_tax( 'pingc_category' ) ) {
			if ( class_exists( 'PingC_Elementor' ) && PingC_Elementor::is_elementor_archive_template() ) {
				self::enqueue_storefront_assets();
				return $template;
			}
			$custom = PINGC_PLUGIN_DIR . 'templates/frontend/archive-product.php';
			if ( file_exists( $custom ) ) {
				return $custom;
			}
		}
		return $template;
	}

	/**
	 * Prevent the active theme from rendering a duplicate featured image above our gallery.
	 *
	 * @param string $html    Thumbnail HTML.
	 * @param int    $post_id Post ID.
	 * @return string
	 */
	public static function hide_theme_single_thumbnail( $html, $post_id ) {
		if ( is_singular( 'pingc_product' ) && get_the_ID() === (int) $post_id && in_the_loop() && is_main_query() ) {
			return '';
		}
		return $html;
	}

	/**
	 * Render Cart Drawer, Checkout Modal, and Floating WhatsApp Button in footer.
	 *
	 * @return void
	 */
	public static function render_footer_overlays() {
		if ( ! self::$assets_needed ) {
			return;
		}
		$settings = pingc_get_settings();
		include PINGC_PLUGIN_DIR . 'templates/frontend/cart-drawer.php';
		if ( ! empty( $settings['enable_wishlist'] ) ) {
			include PINGC_PLUGIN_DIR . 'templates/frontend/wishlist-drawer.php';
		}
		include PINGC_PLUGIN_DIR . 'templates/frontend/checkout-form.php';

		if ( ! empty( $settings['floating_wa_enabled'] ) ) :
			$wa_link = PingC_Order_Manager::build_whatsapp_url(
				$settings['whatsapp_number'],
				__( 'Hello! I have a question about your products.', 'pingcommerce-for-whatsapp' )
			);
			?>
			<div class="pingc-store">
				<a href="<?php echo esc_url( $wa_link ); ?>" target="_blank" rel="noopener" class="pingc-float-wa" aria-label="<?php echo esc_attr( $settings['floating_wa_label'] ); ?>">
					<svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12.04 2C6.58 2 2.13 6.45 2.13 11.91c0 1.75.46 3.45 1.32 4.95L2.05 22l5.25-1.38c1.45.79 3.08 1.21 4.74 1.21 5.46 0 9.91-4.45 9.91-9.91S17.5 2 12.04 2Zm5.8 14.08c-.24.68-1.41 1.3-1.95 1.38-.5.08-1.13.11-1.82-.11-.42-.13-.96-.31-1.65-.61-2.91-1.26-4.81-4.2-4.96-4.4-.14-.19-1.18-1.57-1.18-3 0-1.43.75-2.13 1.02-2.42.27-.29.59-.36.79-.36h.57c.18 0 .43-.07.67.51.24.59.84 2.04.91 2.19.07.15.12.33.02.52-.1.19-.15.31-.29.48-.15.17-.31.38-.44.51-.15.15-.3.31-.13.6.17.29.75 1.24 1.61 2.01 1.11.99 2.04 1.3 2.33 1.44.29.15.46.12.63-.07.17-.19.73-.85.92-1.14.19-.29.39-.24.65-.15.27.1 1.7.8 1.99.95.29.15.48.22.55.34.07.12.07.7-.17 1.38Z"/></svg>
					<span><?php echo esc_html( $settings['floating_wa_label'] ); ?></span>
				</a>
			</div>
			<?php
		endif;
	}
}
