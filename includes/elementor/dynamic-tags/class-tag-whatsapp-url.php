<?php
/**
 * Elementor Dynamic Tag: WhatsApp Order URL.
 *
 * @package PingCommerce
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Outputs a pre-filled WhatsApp wa.me inquiry/order URL for the current product.
 */
class PingC_Tag_WhatsApp_URL extends \Elementor\Core\DynamicTags\Data_Tag {

	/**
	 * Tag name.
	 *
	 * @return string
	 */
	public function get_name() {
		return 'pingc-whatsapp-url';
	}

	/**
	 * Tag title.
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'WhatsApp Order URL', 'pingcommerce-for-whatsapp' );
	}

	/**
	 * Tag group.
	 *
	 * @return string
	 */
	public function get_group() {
		return 'pingcommerce';
	}

	/**
	 * Supported categories.
	 *
	 * @return array
	 */
	public function get_categories() {
		return array( \Elementor\Modules\DynamicTags\Module::URL_CATEGORY );
	}

	/**
	 * Return computed URL value.
	 *
	 * @param array $options Tag options.
	 * @return string
	 */
	public function get_value( array $options = array() ) {
		$product_id = PingC_Elementor::get_preview_product_id();
		$settings   = pingc_get_settings();
		if ( ! $product_id ) {
			return '';
		}
		$data = PingC_Elementor::get_product_data( $product_id );
		/* translators: 1: Product title, 2: Formatted price, 3: Product URL */
		$msg = sprintf(
			__( 'Hello! I want to order: %1$s (%2$s) - %3$s', 'pingcommerce-for-whatsapp' ),
			$data['title'],
			pingc_format_price( $data['active_price'] ),
			$data['permalink']
		);
		return esc_url_raw( PingC_Order_Manager::build_whatsapp_url( $settings['whatsapp_number'], $msg ) );
	}
}
