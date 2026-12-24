<?php
/**
 * Plugin Activator: database tables and default options.
 *
 * @package PingCommerce
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Handles plugin activation tasks without output or external HTTP calls.
 */
class PingC_Activator {

	/**
	 * Run on plugin activation.
	 *
	 * @return void
	 */
	public static function activate() {
		self::create_tables();
		self::seed_default_settings();
		PingC_CPT::register_post_type();
		flush_rewrite_rules();
	}

	/**
	 * Create custom database tables using dbDelta.
	 *
	 * @return void
	 */
	public static function create_tables() {
		global $wpdb;

		$charset_collate  = $wpdb->get_charset_collate();
		$orders_table    = $wpdb->prefix . 'pingc_orders';
		$order_items_tbl = $wpdb->prefix . 'pingc_order_items';
		$ledger_table    = $wpdb->prefix . 'pingc_stock_ledger';

		$sql_orders = "CREATE TABLE {$orders_table} (
			id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
			order_number VARCHAR(32) NOT NULL,
			customer_name VARCHAR(150) NOT NULL,
			phone VARCHAR(30) NOT NULL,
			address TEXT NOT NULL,
			district VARCHAR(100) NOT NULL,
			delivery_method VARCHAR(50) NOT NULL,
			currency VARCHAR(10) NOT NULL DEFAULT 'BDT',
			coupon_code VARCHAR(50) NOT NULL DEFAULT '',
			subtotal DECIMAL(12,2) NOT NULL DEFAULT 0.00,
			delivery_fee DECIMAL(12,2) NOT NULL DEFAULT 0.00,
			discount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
			total DECIMAL(12,2) NOT NULL DEFAULT 0.00,
			payment_method VARCHAR(50) NOT NULL,
			payment_status VARCHAR(30) NOT NULL DEFAULT 'unpaid',
			trxid VARCHAR(100) NOT NULL DEFAULT '',
			order_note TEXT NOT NULL,
			status VARCHAR(20) NOT NULL DEFAULT 'new',
			stock_state VARCHAR(20) NOT NULL DEFAULT 'none',
			idempotency_key VARCHAR(64) DEFAULT NULL,
			payload_hash VARCHAR(64) DEFAULT NULL,
			paid_at DATETIME DEFAULT NULL,
			created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
			PRIMARY KEY  (id),
			UNIQUE KEY order_number (order_number),
			UNIQUE KEY idempotency_key (idempotency_key),
			KEY status (status),
			KEY payment_status (payment_status),
			KEY phone (phone),
			KEY created_at (created_at)
		) {$charset_collate};";

		$sql_items = "CREATE TABLE {$order_items_tbl} (
			id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
			order_id BIGINT(20) UNSIGNED NOT NULL,
			product_id BIGINT(20) UNSIGNED NOT NULL,
			product_name VARCHAR(255) NOT NULL,
			variation VARCHAR(150) NOT NULL DEFAULT '',
			qty INT(11) NOT NULL DEFAULT 1,
			unit_price DECIMAL(12,2) NOT NULL DEFAULT 0.00,
			line_total DECIMAL(12,2) NOT NULL DEFAULT 0.00,
			PRIMARY KEY  (id),
			KEY order_id (order_id)
		) {$charset_collate};";

		$sql_ledger = "CREATE TABLE {$ledger_table} (
			id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
			order_id BIGINT(20) UNSIGNED NOT NULL,
			product_id BIGINT(20) UNSIGNED NOT NULL,
			event_type VARCHAR(20) NOT NULL,
			qty_delta INT(11) NOT NULL DEFAULT 0,
			created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
			PRIMARY KEY  (id),
			UNIQUE KEY order_product_event (order_id, product_id, event_type),
			KEY order_id (order_id)
		) {$charset_collate};";

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		dbDelta( $sql_orders );
		dbDelta( $sql_items );
		dbDelta( $sql_ledger );

		update_option( 'pingc_db_version', defined( 'PINGC_DB_VERSION' ) ? PINGC_DB_VERSION : PINGC_VERSION );
	}

	/**
	 * Default plugin settings.
	 *
	 * @return array
	 */
	public static function get_default_settings() {
		return array(
			'store_name'            => get_bloginfo( 'name' ),
			'currency'              => 'BDT',
			'stock_deduction_stage' => 'confirmed',
			'shop_slug'             => 'product',
			'product_slug'          => 'product',
			'whatsapp_number'       => '',
			'whatsapp_greeting'     => 'Hello! I would like to place an order:',
			'floating_wa_enabled'   => 1,
			'floating_wa_label'     => 'Chat on WhatsApp',
			'delivery_inside_fee'   => 60,
			'delivery_outside_fee'  => 120,
			'delivery_pickup_fee'   => 0,
			'cod_enabled'           => 1,
			'bkash_enabled'         => 1,
			'bkash_number'          => '',
			'nagad_enabled'         => 1,
			'nagad_number'          => '',
			'bank_enabled'          => 0,
			'bank_instructions'     => '',
			'shop_hours_enabled'    => 0,
			'shop_open_time'        => '09:00',
			'shop_close_time'       => '22:00',
			'shop_closed_notice'    => 'Currently closed. Orders placed now will be processed when we open.',
			'dashboard_brand_name'  => 'PingCommerce',
			'dashboard_logo_url'    => '',
			'color_mode'            => 'custom',
			'primary_color'         => '#16a36a',
			'button_hover_color'    => '#087d50',
			'button_text_color'     => '#ffffff',
			'pill_active_color'     => '#16a36a',
			'ink_color'             => '#172033',
			'surface_color'         => '#ffffff',
			'canvas_color'          => '#f5f7fb',
			'grid_columns'          => '4',
			'card_radius'           => '14',
			'card_image_ratio'      => '4/3',
			'card_cta_label'        => 'Add to Cart',
			'card_show_category'       => 1,
			'card_show_stock'          => 1,
			'card_show_excerpt'        => 0,
			'coupons'                       => array(),
			'elementor_single_template_id'  => 0,
			'elementor_archive_template_id' => 0,
			'enable_live_search'            => 1,
			'enable_wishlist'               => 1,
			'enable_reviews'                => 1,
			'delete_data_on_uninstall'      => 0,
		);
	}

	/**
	 * Seed default options if not already present.
	 *
	 * @return void
	 */
	public static function seed_default_settings() {
		if ( false === get_option( 'pingc_settings' ) ) {
			add_option( 'pingc_settings', self::get_default_settings() );
		}
	}
}
