<?php
/**
 * Plugin Name:       PingCommerce – Lightweight Store for WhatsApp
 * Plugin URI:        https://github.com/zhsaikot/pingcommerce-for-whatsapp
 * Description:       Lightweight, zero-server-cost WordPress e-commerce store with WhatsApp checkout, Bangladesh delivery zones, bKash/Nagad support, and order management — no WooCommerce required.
 * Version:           1.1.0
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

define( 'PINGC_VERSION', '1.1.0' );
define( 'PINGC_DB_VERSION', '1.1.0' );
define( 'PINGC_REWRITE_VERSION', '1.1.0' );
define( 'PINGC_PLUGIN_FILE', __FILE__ );
define( 'PINGC_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'PINGC_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'PINGC_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );

require_once PINGC_PLUGIN_DIR . 'includes/class-activator.php';
require_once PINGC_PLUGIN_DIR . 'includes/class-migrator.php';
require_once PINGC_PLUGIN_DIR . 'includes/class-pricing-service.php';
require_once PINGC_PLUGIN_DIR . 'includes/class-order-validator.php';
require_once PINGC_PLUGIN_DIR . 'includes/class-cpt.php';
require_once PINGC_PLUGIN_DIR . 'includes/class-order-manager.php';
require_once PINGC_PLUGIN_DIR . 'includes/class-demo-importer.php';
require_once PINGC_PLUGIN_DIR . 'includes/class-rest-api.php';
require_once PINGC_PLUGIN_DIR . 'includes/class-reviews.php';
require_once PINGC_PLUGIN_DIR . 'includes/class-admin-menu.php';
require_once PINGC_PLUGIN_DIR . 'includes/class-frontend.php';

register_activation_hook( __FILE__, array( 'PingC_Activator', 'activate' ) );

/**
 * Initialize PingCommerce plugin components.
 *
 * @return void
 */
function pingc_init_plugin() {
	PingC_Migrator::maybe_migrate();
	PingC_CPT::init();
	PingC_REST_API::init();
	PingC_Reviews::init();
	PingC_Admin_Menu::init();
	PingC_Frontend::init();

	if ( did_action( 'elementor/loaded' ) ) {
		require_once PINGC_PLUGIN_DIR . 'includes/elementor/class-elementor-integration.php';
		PingC_Elementor::init();
	} else {
		add_action(
			'elementor/loaded',
			function () {
				require_once PINGC_PLUGIN_DIR . 'includes/elementor/class-elementor-integration.php';
				PingC_Elementor::init();
			}
		);
	}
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
 * Format a price according to the given or configured currency.
 *
 * @param float  $amount            Monetary amount.
 * @param string $currency_override Optional currency code snapshot (BDT/USD/EUR).
 * @return string
 */
function pingc_format_price( $amount, $currency_override = '' ) {
	$settings = pingc_get_settings();
	$currency = '' !== $currency_override ? strtoupper( (string) $currency_override ) : ( isset( $settings['currency'] ) ? $settings['currency'] : 'BDT' );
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
 * Check if Elementor is installed and active.
 *
 * @return bool
 */
function pingc_is_elementor_active() {
	return did_action( 'elementor/loaded' ) || class_exists( '\Elementor\Plugin' );
}

/**
 * Darken or lighten a hex color by a factor (-1.0 to 1.0).
 *
 * @param string $hex    Hex color.
 * @param float  $factor Negative to darken, positive to lighten.
 * @return string
 */
function pingc_adjust_hex( $hex, $factor ) {
	$r = hexdec( substr( $hex, 1, 2 ) );
	$g = hexdec( substr( $hex, 3, 2 ) );
	$b = hexdec( substr( $hex, 5, 2 ) );

	if ( $factor < 0 ) {
		$scale = 1 + $factor;
		$r     = max( 0, (int) round( $r * $scale ) );
		$g     = max( 0, (int) round( $g * $scale ) );
		$b     = max( 0, (int) round( $b * $scale ) );
	} else {
		$r = min( 255, (int) round( $r + ( 255 - $r ) * $factor ) );
		$g = min( 255, (int) round( $g + ( 255 - $g ) * $factor ) );
		$b = min( 255, (int) round( $b + ( 255 - $b ) * $factor ) );
	}
	return sprintf( '#%02x%02x%02x', $r, $g, $b );
}

/**
 * Resolve colors from the active WordPress theme (theme.json, theme_mods, or Hello Elementor).
 *
 * @return array
 */
function pingc_resolve_theme_colors() {
	$resolved = array(
		'primary' => '',
		'ink'     => '#172033',
		'surface' => '#ffffff',
		'canvas'  => '#f5f7fb',
	);

	// 1. WordPress 6.2+ theme.json global palette.
	if ( function_exists( 'wp_get_global_settings' ) ) {
		$palette = wp_get_global_settings( array( 'color', 'palette', 'theme' ) );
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
				if ( in_array( $slug, array( 'primary', 'accent', 'vivid-green-cyan' ), true ) && '' === $resolved['primary'] ) {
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

	// 2. Classic theme Customizer theme_mods.
	if ( '' === $resolved['primary'] ) {
		foreach ( array( 'accent_color', 'primary_color', 'link_color', 'theme_color' ) as $mod_key ) {
			$mod_val = get_theme_mod( $mod_key, '' );
			$hex     = $mod_val ? sanitize_hex_color( $mod_val ) : '';
			if ( $hex ) {
				$resolved['primary'] = $hex;
				break;
			}
		}
	}

	// 3. Hello Elementor classic theme default accent (#cc3366).
	if ( '' === $resolved['primary'] ) {
		$stylesheet = get_stylesheet();
		$template   = get_template();
		if ( 'hello-elementor' === $stylesheet || 'hello-elementor' === $template ) {
			$resolved['primary'] = '#cc3366';
		} else {
			$resolved['primary'] = '#16a36a';
		}
	}

	$resolved['hover']    = pingc_adjust_hex( $resolved['primary'], -0.22 );
	$resolved['btn_text'] = '#ffffff';
	$resolved['pill']     = $resolved['primary'];

	return $resolved;
}

/**
 * Resolve colors from Elementor Global Colors (active Kit).
 *
 * @return array
 */
function pingc_resolve_elementor_colors() {
	$resolved = array(
		'primary'  => '#16a36a',
		'hover'    => '#087d50',
		'btn_text' => '#ffffff',
		'pill'     => '#16a36a',
		'ink'      => '#172033',
		'surface'  => '#ffffff',
		'canvas'   => '#f5f7fb',
	);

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
					$resolved['pill']    = $hex;
				} elseif ( 'accent' === $sc['_id'] ) {
					$resolved['hover'] = $hex;
				} elseif ( 'text' === $sc['_id'] ) {
					$resolved['ink'] = $hex;
				}
			}
		}
	}

	if ( $resolved['hover'] === '#087d50' && $resolved['primary'] !== '#16a36a' ) {
		$resolved['hover'] = pingc_adjust_hex( $resolved['primary'], -0.22 );
	}

	return $resolved;
}

/**
 * Get the active resolved palette based on color_mode.
 *
 * @return array
 */
function pingc_get_active_palette() {
	$settings = pingc_get_settings();
	$mode     = isset( $settings['color_mode'] ) ? $settings['color_mode'] : 'custom';

	if ( 'theme' === $mode ) {
		return pingc_resolve_theme_colors();
	}
	if ( 'elementor' === $mode && pingc_is_elementor_active() ) {
		return pingc_resolve_elementor_colors();
	}

	$primary = sanitize_hex_color( $settings['primary_color'] ) ?: '#16a36a';
	return array(
		'primary'  => $primary,
		'hover'    => sanitize_hex_color( $settings['button_hover_color'] ) ?: pingc_adjust_hex( $primary, -0.22 ),
		'btn_text' => sanitize_hex_color( $settings['button_text_color'] ) ?: '#ffffff',
		'pill'     => sanitize_hex_color( $settings['pill_active_color'] ) ?: $primary,
		'ink'      => sanitize_hex_color( $settings['ink_color'] ) ?: '#172033',
		'surface'  => sanitize_hex_color( $settings['surface_color'] ) ?: '#ffffff',
		'canvas'   => sanitize_hex_color( $settings['canvas_color'] ) ?: '#f5f7fb',
	);
}

/**
 * Build scoped CSS custom properties from Appearance settings.
 *
 * @param string $scope CSS selector scope ('.pingc-admin' or '.pingc-store').
 * @return string
 */
function pingc_get_appearance_css( $scope = '.pingc-store' ) {
	$settings = pingc_get_settings();
	$pal      = pingc_get_active_palette();
	$soft_hex = pingc_adjust_hex( $pal['primary'], 0.88 );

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
		'%1$s{--pc-green:%2$s;--pc-green-hover:%3$s;--pc-green-soft:%4$s;--pc-btn-text:%5$s;--pc-pill-active:%6$s;--pc-ink:%7$s;--pc-surface:%8$s;--pc-bg:%9$s;--pc-card-radius:%10$dpx;--pc-card-ratio:%11$s;--pc-grid-cols:%12$s;}',
		$scope,
		$pal['primary'],
		$pal['hover'],
		$soft_hex,
		$pal['btn_text'],
		$pal['pill'],
		$pal['ink'],
		$pal['surface'],
		$pal['canvas'],
		$radius,
		$ratio,
		$grid_cols
	);
}
