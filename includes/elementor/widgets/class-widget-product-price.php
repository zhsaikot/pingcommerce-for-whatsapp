<?php
/**
 * Elementor Widget: Product Price.
 *
 * @package PingCommerce
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Renders the PingCommerce product price with optional strikethrough & save badge.
 */
class PingC_Widget_Product_Price extends PingC_Elementor_Widget_Base {

	/**
	 * Widget slug.
	 *
	 * @return string
	 */
	public function get_name() {
		return 'pingc_product_price';
	}

	/**
	 * Widget title.
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'Product Price', 'pingcommerce-for-whatsapp' );
	}

	/**
	 * Widget icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-product-price';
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
				'label' => __( 'Price Display', 'pingcommerce-for-whatsapp' ),
			)
		);

		$this->add_control(
			'show_save_badge',
			array(
				'label'        => __( 'Show Discount Badge', 'pingcommerce-for-whatsapp' ),
				'type'         => \Elementor\Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);

		$this->add_responsive_control(
			'align',
			array(
				'label'     => __( 'Alignment', 'pingcommerce-for-whatsapp' ),
				'type'      => \Elementor\Controls_Manager::CHOOSE,
				'options'   => array(
					'flex-start' => array(
						'title' => __( 'Left', 'pingcommerce-for-whatsapp' ),
						'icon'  => 'eicon-text-align-left',
					),
					'center'     => array(
						'title' => __( 'Center', 'pingcommerce-for-whatsapp' ),
						'icon'  => 'eicon-text-align-center',
					),
					'flex-end'   => array(
						'title' => __( 'Right', 'pingcommerce-for-whatsapp' ),
						'icon'  => 'eicon-text-align-right',
					),
				),
				'selectors' => array(
					'{{WRAPPER}} .pingc-el-price' => 'justify-content: {{VALUE}};',
				),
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

		$this->add_control(
			'price_color',
			array(
				'label'     => __( 'Active Price Color', 'pingcommerce-for-whatsapp' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .pingc-el-price strong' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_group_control(
			\Elementor\Group_Control_Typography::get_type(),
			array(
				'name'     => 'price_typography',
				'selector' => '{{WRAPPER}} .pingc-el-price strong',
			)
		);

		$this->add_control(
			'sale_old_color',
			array(
				'label'     => __( 'Regular Price (Strikethrough) Color', 'pingcommerce-for-whatsapp' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .pingc-el-price del' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'badge_bg',
			array(
				'label'     => __( 'Save Badge Background', 'pingcommerce-for-whatsapp' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .pingc-save-badge' => 'background-color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'badge_color',
			array(
				'label'     => __( 'Save Badge Text Color', 'pingcommerce-for-whatsapp' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .pingc-save-badge' => 'color: {{VALUE}};',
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
			<div class="pingc-card__price pingc-card__price--lg pingc-el-price" data-product-id="<?php echo esc_attr( (string) $product_id ); ?>">
				<strong class="pingc-js-price"><?php echo esc_html( pingc_format_price( $data['init_price'] ) ); ?></strong>
				<?php if ( $data['has_sale'] ) : ?>
					<del><?php echo esc_html( pingc_format_price( $data['price'] ) ); ?></del>
					<?php if ( 'yes' === ( $settings['show_save_badge'] ?? 'yes' ) ) : ?>
						<span class="pingc-save-badge">
							<?php
							/* translators: %d: Discount percentage */
							echo esc_html( sprintf( __( 'Save %d%%', 'pingcommerce-for-whatsapp' ), $data['save_pct'] ) );
							?>
						</span>
					<?php endif; ?>
				<?php endif; ?>
			</div>
		</div>
		<?php
	}
}
