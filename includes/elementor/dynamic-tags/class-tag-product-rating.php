<?php
/**
 * Elementor Dynamic Tag: Product Rating.
 *
 * @package PingCommerce
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Outputs formatted PingCommerce average star rating and review count.
 */
class PingC_Tag_Product_Rating extends \Elementor\Core\DynamicTags\Tag {

	/**
	 * Tag name.
	 *
	 * @return string
	 */
	public function get_name() {
		return 'pingc-product-rating';
	}

	/**
	 * Tag title.
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'Product Rating', 'pingcommerce-for-whatsapp' );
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
		if ( ! $product_id || ! class_exists( 'PingC_Reviews' ) ) {
			return;
		}
		$sum = PingC_Reviews::get_rating_summary( $product_id );
		if ( $sum['count'] > 0 ) {
			echo esc_html( number_format( $sum['avg'], 1 ) . ' (' . $sum['count'] . ')' );
		}
	}
}
