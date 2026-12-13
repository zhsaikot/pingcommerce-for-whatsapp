<?php
/**
 * Plugin Name:       PingCommerce – Lightweight Store for WhatsApp
 * Plugin URI:        https://github.com/zhsaikot/pingcommerce-for-whatsapp
 * Description:       Lightweight, zero-server-cost WordPress e-commerce store with WhatsApp checkout, Bangladesh delivery zones, bKash/Nagad support, and order management — no WooCommerce required.
 * Version:           1.0.0
 * Requires at least: 6.2
 * Tested up to:      7.2
 * Requires PHP:      7.4
 * Author:            MD. Ziaul Hasan
 * Author URI:        https://mdziaulhasan.com/
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       pingcommerce-for-whatsapp
 *
 * @package PingCommerce
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'PINGC_VERSION', '1.0.0' );
define( 'PINGC_PLUGIN_FILE', __FILE__ );
define( 'PINGC_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'PINGC_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'PINGC_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );

require_once PINGC_PLUGIN_DIR . 'includes/class-activator.php';
require_once PINGC_PLUGIN_DIR . 'includes/class-cpt.php';
require_once PINGC_PLUGIN_DIR . 'includes/class-order-manager.php';
require_once PINGC_PLUGIN_DIR . 'includes/class-demo-importer.php';
require_once PINGC_PLUGIN_DIR . 'includes/class-rest-api.php';
require_once PINGC_PLUGIN_DIR . 'includes/class-admin-menu.php';
require_once PINGC_PLUGIN_DIR . 'includes/class-frontend.php';

register_activation_hook( __FILE__, array( 'PingC_Activator', 'activate' ) );

/**
 * Initialize PingCommerce plugin components.
 *
 * @return void
 */
function pingc_init_plugin() {
	PingC_CPT::init();
	PingC_REST_API::init();
	PingC_Admin_Menu::init();
	PingC_Frontend::init();
}
add_action( 'plugins_loaded', 'pingc_init_plugin' );

/**
 * Get plugin settings merged with defaults.
 *
 * @return array
 */
function pingc_get_settings() {
	$defaults = PingC_Activator::get_default_settings();
	$saved    = get_option( 'pingc_settings', array() );
	if ( ! is_array( $saved ) ) {
		$saved = array();
	}
	return wp_parse_args( $saved, $defaults );
}

/**
 * Format a price according to the configured currency.
 *
 * @param float $amount Monetary amount.
 * @return string
 */
function pingc_format_price( $amount ) {
	$settings = pingc_get_settings();
	$currency = isset( $settings['currency'] ) ? $settings['currency'] : 'BDT';
	$symbols  = array(
		'BDT' => '৳',
		'USD' => '$',
		'EUR' => '€',
	);
	$symbol   = isset( $symbols[ $currency ] ) ? $symbols[ $currency ] : '৳';
	$num      = number_format( (float) $amount, 0, '.', ',' );
	if ( 'BDT' !== $currency && fmod( (float) $amount, 1.0 ) !== 0.0 ) {
		$num = number_format( (float) $amount, 2, '.', ',' );
	}
	return $symbol . $num;
}
