<?php
/**
 * Elementor Widget: Product Meta (Category, Stock & SKU).
 *
 * @package PingCommerce
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Renders category badge, stock status badge, and SKU (Loop & Single safe).
 */
class PingC_Widget_Product_Meta extends PingC_Elementor_Widget_Base {

	/**
	 * Widget slug.
	 *
	 * @return string
	 */
	public function get_name() {
		return 'pingc_product_meta';
	}

	/**
	 * Widget title.
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'Product Meta (Stock / SKU)', 'pingcommerce-for-whatsapp' );
	}

	/**
	 * Widget icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-product-meta';
	}

	/**
	 * Register controls.
	 *
	 * @return void
	 */
	protected function register_controls() {
		$this->start_controls_section(
			'section_content',
			array(
				'label' => __( 'Meta Items', 'pingcommerce-for-whatsapp' ),
			)
		);

		$this->add_control(
			'show_category',
			array(
				'label'        => __( 'Show Category Badge', 'pingcommerce-for-whatsapp' ),
				'type'         => \Elementor\Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);

		$this->add_control(
			'show_stock',
			array(
				'label'        => __( 'Show Stock Status', 'pingcommerce-for-whatsapp' ),
				'type'         => \Elementor\Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);

		$this->add_control(
			'show_sku',
			array(
				'label'        => __( 'Show SKU', 'pingcommerce-for-whatsapp' ),
				'type'         => \Elementor\Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);

		$this->end_controls_section();

		$this->start_controls_section(
			'section_style',
			array(
				'label' => __( 'Style', 'pingcommerce-for-whatsapp' ),
				'tab'   => \Elementor\Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_group_control(
			\Elementor\Group_Control_Typography::get_type(),
			array(
				'name'     => 'typography',
				'selector' => '{{WRAPPER}} .pingc-single-badges',
			)
		);

		$this->add_control(
			'gap',
			array(
				'label'      => __( 'Gap', 'pingcommerce-for-whatsapp' ),
				'type'       => \Elementor\Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array(
						'min' => 0,
						'max' => 28,
					),
				),
				'selectors'  => array(
					'{{WRAPPER}} .pingc-single-badges' => 'gap: {{SIZE}}{{UNIT}};',
				),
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
		$data     = PingC_Elementor::get_product_data( $product_id );
		$settings = $this->get_settings_for_display();
		?>
		<div class="pingc-store">
			<div class="pingc-single-badges">
				<?php if ( 'yes' === ( $settings['show_category'] ?? 'yes' ) && '' !== $data['cat_name'] ) : ?>
					<span class="pingc-card__cat"><?php echo esc_html( $data['cat_name'] ); ?></span>
				<?php endif; ?>
				<?php if ( 'yes' === ( $settings['show_stock'] ?? 'yes' ) ) : ?>
					<?php if ( $data['stock'] > 0 ) : ?>
						<span class="pingc-single-stock is-in"><?php esc_html_e( 'In Stock', 'pingcommerce-for-whatsapp' ); ?></span>
					<?php else : ?>
						<span class="pingc-single-stock is-out"><?php esc_html_e( 'Out of Stock', 'pingcommerce-for-whatsapp' ); ?></span>
					<?php endif; ?>
				<?php endif; ?>
				<?php if ( 'yes' === ( $settings['show_sku'] ?? 'yes' ) && '' !== $data['sku'] ) : ?>
					<span class="pingc-muted"><?php esc_html_e( 'SKU:', 'pingcommerce-for-whatsapp' ); ?> <?php echo esc_html( $data['sku'] ); ?></span>
				<?php endif; ?>
			</div>
		</div>
		<?php
	}
}
