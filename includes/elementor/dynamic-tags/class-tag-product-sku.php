<?php
/**
 * Elementor Dynamic Tag: Product SKU.
 *
 * @package PingCommerce
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Outputs PingCommerce product SKU (Loop & Single safe).
 */
class PingC_Tag_Product_SKU extends \Elementor\Core\DynamicTags\Tag {

	/**
	 * Tag name.
	 *
	 * @return string
	 */
	public function get_name() {
		return 'pingc-product-sku';
	}

	/**
	 * Tag title.
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'Product SKU', 'pingcommerce-for-whatsapp' );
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
		return array( \Elementor\Modules\DynamicTags\Module::TEXT_CATEGORY );
	}

	/**
	 * Render tag value.
	 *
	 * @return void
	 */
	public function render() {
		$product_id = PingC_Elementor::get_preview_product_id();
		if ( ! $product_id ) {
			return;
		}
		echo esc_html( (string) get_post_meta( $product_id, '_pingc_sku', true ) );
	}
}
