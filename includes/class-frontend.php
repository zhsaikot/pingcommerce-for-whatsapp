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
		add_action( 'init', array( __CLASS__, 'register_block' ) );
		add_filter( 'the_content', array( __CLASS__, 'filter_single_product_content' ) );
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
			if ( has_shortcode( $post->post_content, 'pingc_grid' ) || ( function_exists( 'has_block' ) && has_block( 'pingc/product-grid', $post ) ) ) {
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
				'deliveryFees'   => array(
					'inside_dhaka'  => (float) $settings['delivery_inside_fee'],
					'outside_dhaka' => (float) $settings['delivery_outside_fee'],
					'pickup'        => (float) $settings['delivery_pickup_fee'],
				),
				'i18n'           => array(
					'added'       => __( 'Added to cart', 'pingcommerce-for-whatsapp' ),
					'emptyCart'   => __( 'Your cart is empty.', 'pingcommerce-for-whatsapp' ),
					'copied'      => __( 'Order summary copied!', 'pingcommerce-for-whatsapp' ),
					'submitting'  => __( 'Placing order...', 'pingcommerce-for-whatsapp' ),
					'placeOrder'  => __( 'Place Order & Send on WhatsApp', 'pingcommerce-for-whatsapp' ),
					'outOfStock'  => __( 'Out of Stock', 'pingcommerce-for-whatsapp' ),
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

		self::enqueue_storefront_assets();
		$product_id       = get_the_ID();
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
		include PINGC_PLUGIN_DIR . 'templates/frontend/checkout-form.php';

		if ( ! empty( $settings['floating_wa_enabled'] ) ) :
			$wa_link = PingC_Order_Manager::build_whatsapp_url(
				$settings['whatsapp_number'],
				__( 'Hello! I have a question about your products.', 'pingcommerce-for-whatsapp' )
			);
			?>
			<div class="pingc-store">
				<a href="<?php echo esc_url( $wa_link ); ?>" target="_blank" rel="noopener" class="pingc-float-wa" aria-label="<?php echo esc_attr( $settings['floating_wa_label'] ); ?>">
					<span><?php echo esc_html( $settings['floating_wa_label'] ); ?></span>
				</a>
			</div>
			<?php
		endif;
	}
}
