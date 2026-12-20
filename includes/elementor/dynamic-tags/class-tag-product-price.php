<?php
/**
 * Elementor Dynamic Tag: Product Price.
 *
 * @package PingCommerce
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Outputs formatted PingCommerce product price (Loop & Single safe).
 */
class PingC_Tag_Product_Price extends \Elementor\Core\DynamicTags\Tag {

	/**
	 * Tag name.
	 *
	 * @return string
	 */
	public function get_name() {
		return 'pingc-product-price';
	}

	/**
	 * Tag title.
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'Product Price', 'pingcommerce-for-whatsapp' );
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
			'price_type',
			array(
				'label'   => __( 'Price Type', 'pingcommerce-for-whatsapp' ),
				'type'    => \Elementor\Controls_Manager::SELECT,
				'default' => 'active',
				'options' => array(
					'active'  => __( 'Active Price (Sale or Regular)', 'pingcommerce-for-whatsapp' ),
					'regular' => __( 'Regular Price', 'pingcommerce-for-whatsapp' ),
					'sale'    => __( 'Sale Price', 'pingcommerce-for-whatsapp' ),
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
		$data = PingC_Elementor::get_product_data( $product_id );
		$type = $this->get_settings( 'price_type' );

		if ( 'regular' === $type ) {
			$val = $data['price'];
		} elseif ( 'sale' === $type ) {
			$val = $data['sale_price'];
		} else {
			$val = $data['active_price'];
		}

		echo esc_html( pingc_format_price( $val ) );
	}
}
