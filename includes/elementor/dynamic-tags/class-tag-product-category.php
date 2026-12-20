<?php
/**
 * Elementor Dynamic Tag: Product Category.
 *
 * @package PingCommerce
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Outputs the primary pingc_category name for the current product (Loop & Single safe).
 */
class PingC_Tag_Product_Category extends \Elementor\Core\DynamicTags\Tag {

	/**
	 * Tag name.
	 *
	 * @return string
	 */
	public function get_name() {
		return 'pingc-product-category';
	}

	/**
	 * Tag title.
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'Product Category', 'pingcommerce-for-whatsapp' );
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
		$terms = wp_get_post_terms( $product_id, 'pingc_category', array( 'fields' => 'names' ) );
		if ( ! is_wp_error( $terms ) && ! empty( $terms ) ) {
			echo esc_html( $terms[0] );
		}
	}
}
