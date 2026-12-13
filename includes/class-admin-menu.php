<?php
/**
 * Admin Menu, Asset Scoping, Settings Handler, CSV Export & Print Invoice.
 *
 * @package PingCommerce
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Manages WordPress Admin integration for PingCommerce.
 */
class PingC_Admin_Menu {

	/**
	 * Hook into WordPress admin.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'register_menus' ) );
		add_action( 'admin_head', array( __CLASS__, 'menu_icon_styles' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_assets' ) );
		add_action( 'admin_post_pingc_save_settings', array( __CLASS__, 'handle_save_settings' ) );
		add_action( 'admin_post_pingc_export_csv', array( __CLASS__, 'handle_csv_export' ) );
	}

	/**
	 * Register top-level and submenu pages.
	 *
	 * @return void
	 */
	public static function register_menus() {
		add_menu_page(
			__( 'PingCommerce', 'pingcommerce-for-whatsapp' ),
			__( 'PingCommerce', 'pingcommerce-for-whatsapp' ),
			'manage_options',
			'pingc-overview',
			array( __CLASS__, 'render_overview' ),
			PINGC_PLUGIN_URL . 'assets/images/pingcommerce-icon.svg',
			56
		);

		add_submenu_page(
			'pingc-overview',
			__( 'Overview', 'pingcommerce-for-whatsapp' ),
			__( 'Overview', 'pingcommerce-for-whatsapp' ),
			'manage_options',
			'pingc-overview',
			array( __CLASS__, 'render_overview' )
		);

		add_submenu_page(
			'pingc-overview',
			__( 'Orders', 'pingcommerce-for-whatsapp' ),
			__( 'Orders', 'pingcommerce-for-whatsapp' ),
			'manage_options',
			'pingc-orders',
			array( __CLASS__, 'render_orders' )
		);

		add_submenu_page(
			'pingc-overview',
			__( 'Products', 'pingcommerce-for-whatsapp' ),
			__( 'Products', 'pingcommerce-for-whatsapp' ),
			'manage_options',
			'edit.php?post_type=pingc_product'
		);

		add_submenu_page(
			'pingc-overview',
			__( 'Settings', 'pingcommerce-for-whatsapp' ),
			__( 'Settings', 'pingcommerce-for-whatsapp' ),
			'manage_options',
			'pingc-settings',
			array( __CLASS__, 'render_settings' )
		);

		add_submenu_page(
			null,
			__( 'Print Invoice', 'pingcommerce-for-whatsapp' ),
			__( 'Print Invoice', 'pingcommerce-for-whatsapp' ),
			'manage_options',
			'pingc-invoice',
			array( __CLASS__, 'render_invoice' )
		);
	}

	/**
	 * Keep the custom SVG sidebar icon crisp across all WP Admin screens.
	 *
	 * @return void
	 */
	public static function menu_icon_styles() {
		echo '<style>#adminmenu .toplevel_page_pingc-overview .wp-menu-image img{width:20px;height:20px;padding:7px 0;opacity:1;}</style>';
	}

	/**
	 * Enqueue admin CSS & JS strictly on PingCommerce screens.
	 *
	 * @param string $hook Current admin page hook.
	 * @return void
	 */
	public static function enqueue_assets( $hook ) {
		$is_product_screen = in_array( $hook, array( 'post.php', 'post-new.php' ), true ) && 'pingc_product' === get_post_type();
		if ( false === strpos( $hook, 'pingc' ) && ! $is_product_screen ) {
			return;
		}

		if ( $is_product_screen || false !== strpos( $hook, 'pingc-settings' ) ) {
			wp_enqueue_media();
		}

		wp_enqueue_style(
			'pingc-admin',
			PINGC_PLUGIN_URL . 'assets/css/admin.css',
			array(),
			PINGC_VERSION
		);
		wp_add_inline_style( 'pingc-admin', pingc_get_appearance_css( '.pingc-admin' ) );

		wp_enqueue_script(
			'pingc-admin',
			PINGC_PLUGIN_URL . 'assets/js/admin.js',
			array(),
			PINGC_VERSION,
			true
		);

		wp_localize_script(
			'pingc-admin',
			'pingcAdmin',
			array(
				'restUrl' => esc_url_raw( rest_url( 'pingc/v1' ) ),
				'nonce'   => wp_create_nonce( 'wp_rest' ),
				'i18n'    => array(
					'importing'   => __( 'Importing...', 'pingcommerce-for-whatsapp' ),
					'saved'       => __( 'Status updated.', 'pingcommerce-for-whatsapp' ),
					'error'       => __( 'Something went wrong.', 'pingcommerce-for-whatsapp' ),
					'invoiceBase' => admin_url( 'admin.php?page=pingc-invoice&order_id=' ),
				),
			)
		);
	}

	/**
	 * Render Overview page.
	 *
	 * @return void
	 */
	public static function render_overview() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Unauthorized access.', 'pingcommerce-for-whatsapp' ) );
		}
		$active_tab    = 'overview';
		$stats         = PingC_Order_Manager::get_dashboard_stats();
		$recent_orders = PingC_Order_Manager::get_orders( array( 'limit' => 5 ) );
		include PINGC_PLUGIN_DIR . 'templates/admin/overview.php';
	}

	/**
	 * Render Orders page.
	 *
	 * @return void
	 */
	public static function render_orders() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Unauthorized access.', 'pingcommerce-for-whatsapp' ) );
		}
		$active_tab = 'orders';
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$status_filter = isset( $_GET['status'] ) ? sanitize_key( wp_unslash( $_GET['status'] ) ) : 'all';
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$search = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '';

		$orders   = PingC_Order_Manager::get_orders(
			array(
				'status' => $status_filter,
				'search' => $search,
				'limit'  => 100,
			)
		);
		$statuses = PingC_Order_Manager::get_statuses();
		include PINGC_PLUGIN_DIR . 'templates/admin/orders.php';
	}

	/**
	 * Render Settings page.
	 *
	 * @return void
	 */
	public static function render_settings() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Unauthorized access.', 'pingcommerce-for-whatsapp' ) );
		}
		$active_tab = 'settings';
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$sub_tab  = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'general';
		$settings = pingc_get_settings();
		include PINGC_PLUGIN_DIR . 'templates/admin/settings.php';
	}

	/**
	 * Render print-ready invoice page.
	 *
	 * @return void
	 */
	public static function render_invoice() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Unauthorized access.', 'pingcommerce-for-whatsapp' ) );
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$order_id = isset( $_GET['order_id'] ) ? absint( wp_unslash( $_GET['order_id'] ) ) : 0;
		$order    = PingC_Order_Manager::get_order( $order_id );
		if ( ! $order ) {
			wp_die( esc_html__( 'Order not found.', 'pingcommerce-for-whatsapp' ) );
		}
		$settings = pingc_get_settings();
		include PINGC_PLUGIN_DIR . 'templates/admin/invoice-print.php';
	}

	/**
	 * Save plugin settings securely.
	 *
	 * @return void
	 */
	public static function handle_save_settings() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Unauthorized access.', 'pingcommerce-for-whatsapp' ) );
		}
		check_admin_referer( 'pingc_save_settings_nonce' );

		$current = pingc_get_settings();
		$tab     = isset( $_POST['pingc_tab'] ) ? sanitize_key( wp_unslash( $_POST['pingc_tab'] ) ) : 'general';

		$fields_text = array(
			'store_name',
			'currency',
			'stock_deduction_stage',
			'whatsapp_number',
			'floating_wa_label',
			'bkash_number',
			'nagad_number',
			'shop_open_time',
			'shop_close_time',
			'dashboard_brand_name',
			'grid_columns',
			'card_radius',
			'card_image_ratio',
			'card_cta_label',
		);
		foreach ( $fields_text as $key ) {
			if ( isset( $_POST[ $key ] ) ) {
				$current[ $key ] = sanitize_text_field( wp_unslash( $_POST[ $key ] ) );
			}
		}

		if ( isset( $_POST['dashboard_logo_url'] ) ) {
			$current['dashboard_logo_url'] = esc_url_raw( wp_unslash( $_POST['dashboard_logo_url'] ) );
		}
		if ( isset( $_POST['primary_color'] ) ) {
			$hex = sanitize_hex_color( wp_unslash( $_POST['primary_color'] ) );
			if ( $hex ) {
				$current['primary_color'] = $hex;
			}
		}

		$fields_textarea = array( 'whatsapp_greeting', 'bank_instructions', 'shop_closed_notice' );
		foreach ( $fields_textarea as $key ) {
			if ( isset( $_POST[ $key ] ) ) {
				$current[ $key ] = sanitize_textarea_field( wp_unslash( $_POST[ $key ] ) );
			}
		}

		$fields_float = array( 'delivery_inside_fee', 'delivery_outside_fee', 'delivery_pickup_fee' );
		foreach ( $fields_float as $key ) {
			if ( isset( $_POST[ $key ] ) ) {
				$current[ $key ] = max( 0, floatval( wp_unslash( $_POST[ $key ] ) ) );
			}
		}

		$checkbox_map = array(
			'whatsapp'   => array( 'floating_wa_enabled' ),
			'payments'   => array( 'cod_enabled', 'bkash_enabled', 'nagad_enabled', 'bank_enabled' ),
			'shop_hours' => array( 'shop_hours_enabled' ),
			'appearance' => array( 'card_show_category', 'card_show_stock', 'card_show_excerpt' ),
		);
		if ( isset( $checkbox_map[ $tab ] ) ) {
			foreach ( $checkbox_map[ $tab ] as $cb ) {
				$current[ $cb ] = isset( $_POST[ $cb ] ) ? 1 : 0;
			}
		}

		update_option( 'pingc_settings', $current );

		if ( 'general' === $tab && ! empty( $current['store_name'] ) ) {
			$shop_page = get_page_by_path( 'shop' );
			if ( $shop_page instanceof WP_Post && ( has_shortcode( $shop_page->post_content, 'pingc_grid' ) || ( function_exists( 'has_block' ) && has_block( 'pingc/product-grid', $shop_page ) ) ) ) {
				wp_update_post(
					array(
						'ID'         => $shop_page->ID,
						'post_title' => $current['store_name'],
					)
				);
			}
		}

		wp_safe_redirect(
			add_query_arg(
				array(
					'page'    => 'pingc-settings',
					'tab'     => $tab,
					'updated' => '1',
				),
				admin_url( 'admin.php' )
			)
		);
		exit;
	}

	/**
	 * Sanitize cell against CSV formula injection.
	 *
	 * @param string $value Raw cell value.
	 * @return string
	 */
	private static function escape_csv_cell( $value ) {
		$str = (string) $value;
		if ( '' !== $str && in_array( $str[0], array( '=', '+', '-', '@', "\t", "\r" ), true ) ) {
			return "'" . $str;
		}
		return $str;
	}

	/**
	 * Export orders to CSV.
	 *
	 * @return void
	 */
	public static function handle_csv_export() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Unauthorized access.', 'pingcommerce-for-whatsapp' ) );
		}
		check_admin_referer( 'pingc_export_csv_nonce' );

		$orders   = PingC_Order_Manager::get_orders( array( 'limit' => 500 ) );
		$filename = 'pingcommerce-orders-' . gmdate( 'Y-m-d' ) . '.csv';

		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename=' . $filename );

		$out = fopen( 'php://output', 'w' );
		fputcsv(
			$out,
			array( 'Order #', 'Customer', 'Phone', 'Address', 'Delivery', 'Payment', 'TrxID', 'Total', 'Status', 'Date' )
		);

		foreach ( $orders as $order ) {
			fputcsv(
				$out,
				array(
					self::escape_csv_cell( $order['order_number'] ),
					self::escape_csv_cell( $order['customer_name'] ),
					self::escape_csv_cell( $order['phone'] ),
					self::escape_csv_cell( $order['address'] ),
					self::escape_csv_cell( $order['delivery_method'] ),
					self::escape_csv_cell( $order['payment_method'] ),
					self::escape_csv_cell( $order['trxid'] ),
					self::escape_csv_cell( $order['total'] ),
					self::escape_csv_cell( $order['status'] ),
					self::escape_csv_cell( $order['created_at'] ),
				)
			);
		}
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
		fclose( $out );
		exit;
	}
}
