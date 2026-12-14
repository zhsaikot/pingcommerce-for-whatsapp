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

/**
 * Resolve colors from the active WordPress theme (theme.json or Elementor kit).
 *
 * @return array
 */
function pingc_resolve_theme_colors() {
	$resolved = array(
		'primary' => '#16a36a',
		'ink'     => '#172033',
		'surface' => '#ffffff',
		'canvas'  => '#f5f7fb',
	);

	// 1. WordPress 6.2+ theme.json global palette.
	if ( function_exists( 'wp_get_global_settings' ) ) {
		$palette = wp_get_global_settings( array( 'color', 'palette', 'theme' ) );
		if ( ! is_array( $palette ) || empty( $palette ) ) {
			$palette = wp_get_global_settings( array( 'color', 'palette', 'default' ) );
		}
		if ( is_array( $palette ) ) {
			foreach ( $palette as $entry ) {
				if ( empty( $entry['slug'] ) || empty( $entry['color'] ) ) {
					continue;
				}
				$hex = sanitize_hex_color( $entry['color'] );
				if ( ! $hex ) {
					continue;
				}
				$slug = strtolower( (string) $entry['slug'] );
				if ( in_array( $slug, array( 'primary', 'accent', 'vivid-green-cyan' ), true ) ) {
					$resolved['primary'] = $hex;
				} elseif ( in_array( $slug, array( 'contrast', 'foreground', 'heading' ), true ) ) {
					$resolved['ink'] = $hex;
				} elseif ( in_array( $slug, array( 'base', 'background' ), true ) ) {
					$resolved['surface'] = $hex;
				} elseif ( in_array( $slug, array( 'secondary', 'tertiary', 'subtle' ), true ) ) {
					$resolved['canvas'] = $hex;
				}
			}
		}
	}

	// 2. Elementor active kit global colors (when Elementor is active).
	$kit_id = (int) get_option( 'elementor_active_kit', 0 );
	if ( $kit_id > 0 ) {
		$kit_settings = get_post_meta( $kit_id, '_elementor_page_settings', true );
		if ( is_array( $kit_settings ) && ! empty( $kit_settings['system_colors'] ) && is_array( $kit_settings['system_colors'] ) ) {
			foreach ( $kit_settings['system_colors'] as $sc ) {
				if ( empty( $sc['_id'] ) || empty( $sc['color'] ) ) {
					continue;
				}
				$hex = sanitize_hex_color( $sc['color'] );
				if ( ! $hex ) {
					continue;
				}
				if ( 'primary' === $sc['_id'] ) {
					$resolved['primary'] = $hex;
				} elseif ( 'text' === $sc['_id'] ) {
					$resolved['ink'] = $hex;
				}
			}
		}
	}

	return $resolved;
}

/**
 * Build scoped CSS custom properties from Appearance settings.
 *
 * @param string $scope CSS selector scope ('.pingc-admin' or '.pingc-store').
 * @return string
 */
function pingc_get_appearance_css( $scope = '.pingc-store' ) {
	$settings = pingc_get_settings();
	$use_theme = ( isset( $settings['color_mode'] ) && 'theme' === $settings['color_mode'] );
	$theme_pal = $use_theme ? pingc_resolve_theme_colors() : array();

	$hex     = $use_theme ? $theme_pal['primary'] : ( sanitize_hex_color( $settings['primary_color'] ) ?: '#16a36a' );
	$ink     = $use_theme ? $theme_pal['ink'] : ( sanitize_hex_color( $settings['ink_color'] ) ?: '#172033' );
	$surface = $use_theme ? $theme_pal['surface'] : ( sanitize_hex_color( $settings['surface_color'] ) ?: '#ffffff' );
	$canvas  = $use_theme ? $theme_pal['canvas'] : ( sanitize_hex_color( $settings['canvas_color'] ) ?: '#f5f7fb' );

	$r = hexdec( substr( $hex, 1, 2 ) );
	$g = hexdec( substr( $hex, 3, 2 ) );
	$b = hexdec( substr( $hex, 5, 2 ) );

	$hover_hex = sprintf( '#%02x%02x%02x', max( 0, (int) round( $r * 0.78 ) ), max( 0, (int) round( $g * 0.78 ) ), max( 0, (int) round( $b * 0.78 ) ) );
	$soft_hex  = sprintf( '#%02x%02x%02x', min( 255, (int) round( $r + ( 255 - $r ) * 0.88 ) ), min( 255, (int) round( $g + ( 255 - $g ) * 0.88 ) ), min( 255, (int) round( $b + ( 255 - $b ) * 0.88 ) ) );

	$radius = absint( $settings['card_radius'] );
	if ( ! in_array( $radius, array( 8, 14, 20 ), true ) ) {
		$radius = 14;
	}
	$allowed_ratios = array( '4/3', '1/1', '4/5' );
	$ratio          = in_array( $settings['card_image_ratio'], $allowed_ratios, true ) ? $settings['card_image_ratio'] : '4/3';
	$cols_setting   = $settings['grid_columns'];
	$grid_cols      = in_array( $cols_setting, array( '3', '4' ), true )
		? 'repeat(' . $cols_setting . ', minmax(0, 1fr))'
		: 'repeat(auto-fill, minmax(235px, 1fr))';

	return sprintf(
		'%1$s{--pc-green:%2$s;--pc-green-hover:%3$s;--pc-green-soft:%4$s;--pc-ink:%5$s;--pc-surface:%6$s;--pc-bg:%7$s;--pc-card-radius:%8$dpx;--pc-card-ratio:%9$s;--pc-grid-cols:%10$s;}',
		$scope,
		$hex,
		$hover_hex,
		$soft_hex,
		$ink,
		$surface,
		$canvas,
		$radius,
		$ratio,
		$grid_cols
	);
}
