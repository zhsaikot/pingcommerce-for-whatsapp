<?php
/**
 * Elementor Dynamic Tag: Product Stock.
 *
 * @package PingCommerce
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Outputs PingCommerce product stock status or numeric count (Loop & Single safe).
 */
class PingC_Tag_Product_Stock extends \Elementor\Core\DynamicTags\Tag {

	/**
	 * Tag name.
	 *
	 * @return string
	 */
	public function get_name() {
		return 'pingc-product-stock';
	}

	/**
	 * Tag title.
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'Product Stock', 'pingcommerce-for-whatsapp' );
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
	 * Register tag controls.
	 *
	 * @return void
	 */
	protected function register_controls() {
		$this->add_control(
			'format',
			array(
				'label'   => __( 'Format', 'pingcommerce-for-whatsapp' ),
				'type'    => \Elementor\Controls_Manager::SELECT,
				'default' => 'status',
				'options' => array(
					'status' => __( 'Status (In Stock / Out of Stock)', 'pingcommerce-for-whatsapp' ),
					'count'  => __( 'Stock Quantity', 'pingcommerce-for-whatsapp' ),
				),
			)
		);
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
		$stock  = (int) get_post_meta( $product_id, '_pingc_stock', true );
		$format = $this->get_settings( 'format' );

		if ( 'count' === $format ) {
			echo esc_html( (string) $stock );
			return;
		}

		echo esc_html(
			$stock > 0
				? __( 'In Stock', 'pingcommerce-for-whatsapp' )
				: __( 'Out of Stock', 'pingcommerce-for-whatsapp' )
		);
	}
}
