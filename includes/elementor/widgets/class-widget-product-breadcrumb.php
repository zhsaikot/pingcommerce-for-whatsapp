<?php
/**
 * Elementor Widget: Product Breadcrumb.
 *
 * @package PingCommerce
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Renders the PingCommerce breadcrumb navigation.
 */
class PingC_Widget_Product_Breadcrumb extends PingC_Elementor_Widget_Base {

	/**
	 * Widget slug.
	 *
	 * @return string
	 */
	public function get_name() {
		return 'pingc_product_breadcrumb';
	}

	/**
	 * Widget title.
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'Product Breadcrumb', 'pingcommerce-for-whatsapp' );
	}

	/**
	 * Widget icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-product-breadcrumbs';
	}

	/**
	 * Register controls.
	 *
	 * @return void
	 */
	protected function register_controls() {
		$this->start_controls_section(
			'section_style',
			array(
				'label' => __( 'Style', 'pingcommerce-for-whatsapp' ),
				'tab'   => \Elementor\Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_control(
			'link_color',
			array(
				'label'     => __( 'Link Color', 'pingcommerce-for-whatsapp' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .pingc-breadcrumb a' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'text_color',
			array(
				'label'     => __( 'Current Item Color', 'pingcommerce-for-whatsapp' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .pingc-breadcrumb strong' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_group_control(
			\Elementor\Group_Control_Typography::get_type(),
			array(
				'name'     => 'typography',
				'selector' => '{{WRAPPER}} .pingc-breadcrumb',
			)
		);

		$this->end_controls_section();
	}

	/**
	 * Render widget HTML.
	 *
	 * @return void
	 */
	protected function render() {
		$product_id = $this->get_product_id();
		if ( ! $product_id ) {
			return;
		}
		$this->enqueue_assets();
		$data = PingC_Elementor::get_product_data( $product_id );
		?>
		<div class="pingc-store">
			<nav class="pingc-breadcrumb" aria-label="<?php esc_attr_e( 'Breadcrumb', 'pingcommerce-for-whatsapp' ); ?>">
				<a href="<?php echo esc_url( $data['shop_url'] ); ?>"><?php esc_html_e( 'Shop', 'pingcommerce-for-whatsapp' ); ?></a>
				<span>&raquo;</span>
				<?php if ( '' !== $data['cat_name'] ) : ?>
					<span><?php echo esc_html( $data['cat_name'] ); ?></span>
					<span>&raquo;</span>
				<?php endif; ?>
				<strong><?php echo esc_html( $data['title'] ); ?></strong>
			</nav>
		</div>
		<?php
	}
}
