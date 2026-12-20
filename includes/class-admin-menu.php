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
		add_filter( 'parent_file', array( __CLASS__, 'highlight_parent_menu' ) );
		add_filter( 'submenu_file', array( __CLASS__, 'highlight_submenu' ) );
		add_action( 'admin_head', array( __CLASS__, 'menu_icon_styles' ) );
		add_action( 'wp_dashboard_setup', array( __CLASS__, 'register_dashboard_widget' ) );
		add_action( 'admin_notices', array( __CLASS__, 'render_dashboard_notices' ) );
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
		global $wpdb;
		$orders_table = $wpdb->prefix . 'pingc_orders';
		$new_count    = 0;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
		if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $orders_table ) ) === $orders_table ) {
			$new_count = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM %i WHERE status = 'new'", $orders_table ) );
		}

		$badge_html = '';
		if ( $new_count > 0 ) {
			$badge_html = sprintf(
				' <span class="awaiting-mod count-%1$d"><span class="pending-count">%2$s</span></span>',
				$new_count,
				esc_html( number_format_i18n( $new_count ) )
			);
		}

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
			__( 'Orders', 'pingcommerce-for-whatsapp' ) . $badge_html,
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
			__( 'Categories', 'pingcommerce-for-whatsapp' ),
			__( 'Categories', 'pingcommerce-for-whatsapp' ),
			'manage_options',
			'edit-tags.php?taxonomy=pingc_category&post_type=pingc_product'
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
	 * Keep the PingCommerce top-level menu active on Products and Categories screens.
	 *
	 * @param string $parent_file Current parent menu file.
	 * @return string
	 */
	public static function highlight_parent_menu( $parent_file ) {
		global $current_screen;
		if ( $current_screen && ( 'pingc_product' === $current_screen->post_type || 'pingc_category' === $current_screen->taxonomy ) ) {
			return 'pingc-overview';
		}
		return $parent_file;
	}

	/**
	 * Highlight Categories or Products submenu accurately.
	 *
	 * @param string|null $submenu_file Current submenu file.
	 * @return string|null
	 */
	public static function highlight_submenu( $submenu_file ) {
		global $current_screen;
		if ( $current_screen && 'pingc_category' === $current_screen->taxonomy ) {
			return 'edit-tags.php?taxonomy=pingc_category&post_type=pingc_product';
		}
		if ( $current_screen && 'pingc_product' === $current_screen->post_type ) {
			return 'edit.php?post_type=pingc_product';
		}
		return $submenu_file;
	}

	/**
	 * Keep the custom SVG sidebar icon crisp across all WP Admin screens.
	 *
	 * @return void
	 */
	public static function menu_icon_styles() {
		echo '<style>'
			. '#adminmenu .toplevel_page_pingc-overview .wp-menu-image img{width:20px;height:20px;padding:7px 0;opacity:1;}'
			. '#adminmenu .toplevel_page_pingc-overview .wp-submenu .awaiting-mod{display:inline-flex;align-items:center;justify-content:center;min-width:18px;height:18px;padding:0 6px;border-radius:999px;background:#d63638;color:#fff;font-size:11px;font-weight:700;line-height:1;margin:0 0 0 6px;vertical-align:middle;}'
			. '</style>';
	}

	/**
	 * Register PingCommerce Store Snapshot widget on WordPress Dashboard.
	 *
	 * @return void
	 */
	public static function register_dashboard_widget() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		wp_add_dashboard_widget(
			'pingc_dashboard_widget',
			__( 'PingCommerce — Store Snapshot & Notifications', 'pingcommerce-for-whatsapp' ),
			array( __CLASS__, 'render_dashboard_widget' )
		);
	}

	/**
	 * Render WordPress Dashboard widget template.
	 *
	 * @return void
	 */
	public static function render_dashboard_widget() {
		include PINGC_PLUGIN_DIR . 'templates/admin/wp-dashboard-widget.php';
	}

	/**
	 * Show actionable store notifications on the WordPress Dashboard Home screen.
	 *
	 * @return void
	 */
	public static function render_dashboard_notices() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || 'dashboard' !== $screen->id ) {
			return;
		}

		$summary  = PingC_Order_Manager::get_wp_dashboard_summary();
		$settings = pingc_get_settings();

		if ( $summary['new_count'] > 0 ) {
			$orders_url = admin_url( 'admin.php?page=pingc-orders&status=new' );
			echo '<div class="notice notice-info is-dismissible"><p>';
			echo esc_html(
				sprintf(
					/* translators: %d: Number of new orders */
					_n( 'PingCommerce: You have %d new order awaiting confirmation.', 'PingCommerce: You have %d new orders awaiting confirmation.', $summary['new_count'], 'pingcommerce-for-whatsapp' ),
					$summary['new_count']
				)
			);
			echo ' <a href="' . esc_url( $orders_url ) . '"><strong>' . esc_html__( 'Review Orders', 'pingcommerce-for-whatsapp' ) . ' &rarr;</strong></a>';
			echo '</p></div>';
		}

		if ( empty( $settings['whatsapp_number'] ) ) {
			$wa_url = admin_url( 'admin.php?page=pingc-settings&tab=whatsapp' );
			echo '<div class="notice notice-warning is-dismissible"><p>';
			esc_html_e( 'PingCommerce: Set your WhatsApp number so customers can send orders directly to your WhatsApp.', 'pingcommerce-for-whatsapp' );
			echo ' <a href="' . esc_url( $wa_url ) . '"><strong>' . esc_html__( 'Configure WhatsApp', 'pingcommerce-for-whatsapp' ) . ' &rarr;</strong></a>';
			echo '</p></div>';
		}
	}

	/**
	 * Enqueue admin CSS & JS strictly on PingCommerce screens (plus Dashboard widget CSS).
	 *
	 * @param string $hook Current admin page hook.
	 * @return void
	 */
	public static function enqueue_assets( $hook ) {
		$is_dashboard      = ( 'index.php' === $hook );
		$is_product_screen = in_array( $hook, array( 'post.php', 'post-new.php' ), true ) && 'pingc_product' === get_post_type();
		if ( false === strpos( $hook, 'pingc' ) && ! $is_product_screen && ! $is_dashboard ) {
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
		wp_add_inline_style( 'pingc-admin', pingc_get_appearance_css( '.pingc-admin' ) . pingc_get_appearance_css( '.pingc-wp-widget' ) );

		if ( $is_dashboard ) {
			return;
		}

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
					'importing'          => __( 'Importing...', 'pingcommerce-for-whatsapp' ),
					'saved'              => __( 'Status updated.', 'pingcommerce-for-whatsapp' ),
					'error'              => __( 'Something went wrong.', 'pingcommerce-for-whatsapp' ),
					'loading'            => __( 'Loading...', 'pingcommerce-for-whatsapp' ),
					'confirmDeleteOrder' => __( 'Delete this order permanently?', 'pingcommerce-for-whatsapp' ),
					'selectProduct'      => __( 'Please select at least one product.', 'pingcommerce-for-whatsapp' ),
					'mediaTitle'         => __( 'Select Product Gallery Images', 'pingcommerce-for-whatsapp' ),
					'mediaBtn'           => __( 'Add to Gallery', 'pingcommerce-for-whatsapp' ),
					'logoTitle'          => __( 'Select Dashboard Logo', 'pingcommerce-for-whatsapp' ),
					'logoBtn'            => __( 'Use Logo', 'pingcommerce-for-whatsapp' ),
					'invoiceBase'        => admin_url( 'admin.php?page=pingc-invoice&order_id=' ),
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
			'color_mode',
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

		if ( isset( $_POST['color_mode'] ) && 'elementor' === $_POST['color_mode'] && ! pingc_is_elementor_active() ) {
			$current['color_mode'] = 'custom';
		}

		if ( isset( $_POST['dashboard_logo_url'] ) ) {
			$current['dashboard_logo_url'] = esc_url_raw( wp_unslash( $_POST['dashboard_logo_url'] ) );
		}
		foreach ( array( 'primary_color', 'button_hover_color', 'button_text_color', 'pill_active_color', 'ink_color', 'surface_color', 'canvas_color' ) as $ckey ) {
			if ( isset( $_POST[ $ckey ] ) ) {
				$hex = sanitize_hex_color( wp_unslash( $_POST[ $ckey ] ) );
				if ( $hex ) {
					$current[ $ckey ] = $hex;
				}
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
			'general'    => array( 'delete_data_on_uninstall' ),
			'whatsapp'   => array( 'floating_wa_enabled' ),
			'payments'   => array( 'cod_enabled', 'bkash_enabled', 'nagad_enabled', 'bank_enabled' ),
			'shop_hours' => array( 'shop_hours_enabled' ),
			'appearance' => array( 'card_show_category', 'card_show_stock', 'card_show_excerpt', 'enable_live_search', 'enable_wishlist', 'enable_reviews' ),
		);
		if ( isset( $checkbox_map[ $tab ] ) ) {
			foreach ( $checkbox_map[ $tab ] as $cb ) {
				$current[ $cb ] = isset( $_POST[ $cb ] ) ? 1 : 0;
			}
		}

		if ( 'coupons' === $tab ) {
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
			$c_codes   = isset( $_POST['pingc_coupon_code'] ) && is_array( $_POST['pingc_coupon_code'] ) ? wp_unslash( $_POST['pingc_coupon_code'] ) : array();
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
			$c_types   = isset( $_POST['pingc_coupon_type'] ) && is_array( $_POST['pingc_coupon_type'] ) ? wp_unslash( $_POST['pingc_coupon_type'] ) : array();
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
			$c_amounts = isset( $_POST['pingc_coupon_amount'] ) && is_array( $_POST['pingc_coupon_amount'] ) ? wp_unslash( $_POST['pingc_coupon_amount'] ) : array();
			$coupons   = array();
			foreach ( $c_codes as $idx => $raw_code ) {
				$code = strtoupper( sanitize_text_field( (string) $raw_code ) );
				if ( '' === trim( $code ) ) {
					continue;
				}
				$type      = ( isset( $c_types[ $idx ] ) && 'percent' === $c_types[ $idx ] ) ? 'percent' : 'fixed';
				$amt       = isset( $c_amounts[ $idx ] ) ? max( 0.0, floatval( $c_amounts[ $idx ] ) ) : 0.0;
				$coupons[] = array(
					'code'   => $code,
					'type'   => $type,
					'amount' => $amt,
				);
			}
			$current['coupons'] = $coupons;
		}

		if ( isset( $_POST['shop_slug'] ) ) {
			$slug                 = sanitize_title( wp_unslash( $_POST['shop_slug'] ) );
			$current['shop_slug'] = '' !== $slug ? $slug : 'product';
		}
		if ( isset( $_POST['product_slug'] ) ) {
			$pslug                   = sanitize_title( wp_unslash( $_POST['product_slug'] ) );
			$current['product_slug'] = '' !== $pslug ? $pslug : 'product';
		}

		if ( 'elementor' === $tab ) {
			$current['elementor_single_template_id']  = isset( $_POST['elementor_single_template_id'] ) ? absint( wp_unslash( $_POST['elementor_single_template_id'] ) ) : 0;
			$current['elementor_archive_template_id'] = isset( $_POST['elementor_archive_template_id'] ) ? absint( wp_unslash( $_POST['elementor_archive_template_id'] ) ) : 0;
		}

		update_option( 'pingc_settings', $current );

		if ( 'general' === $tab ) {
			PingC_CPT::register_post_type();
			flush_rewrite_rules( false );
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
