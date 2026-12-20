<?php
/**
 * Elementor Widget: Cart Button (Slide-out Drawer Trigger).
 *
 * @package PingCommerce
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Renders a standalone Cart button synchronized with localStorage cart count.
 */
class PingC_Widget_Cart_Button extends PingC_Elementor_Widget_Base {

	/**
	 * Widget slug.
	 *
	 * @return string
	 */
	public function get_name() {
		return 'pingc_cart_button';
	}

	/**
	 * Widget title.
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'Cart Button (Drawer)', 'pingcommerce-for-whatsapp' );
	}

	/**
	 * Widget icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-cart';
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
				'label' => __( 'Cart Button', 'pingcommerce-for-whatsapp' ),
			)
		);

		$this->add_control(
			'label',
			array(
				'label'   => __( 'Label', 'pingcommerce-for-whatsapp' ),
				'type'    => \Elementor\Controls_Manager::TEXT,
				'default' => __( 'Cart', 'pingcommerce-for-whatsapp' ),
			)
		);

		$this->add_control(
			'show_count',
			array(
				'label'        => __( 'Show Item Count', 'pingcommerce-for-whatsapp' ),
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
					'left'   => array(
						'title' => __( 'Left', 'pingcommerce-for-whatsapp' ),
						'icon'  => 'eicon-text-align-left',
					),
					'center' => array(
						'title' => __( 'Center', 'pingcommerce-for-whatsapp' ),
						'icon'  => 'eicon-text-align-center',
					),
					'right'  => array(
						'title' => __( 'Right', 'pingcommerce-for-whatsapp' ),
						'icon'  => 'eicon-text-align-right',
					),
				),
				'selectors' => array(
					'{{WRAPPER}} .pingc-el-cart-wrap' => 'text-align: {{VALUE}};',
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
			'btn_bg',
			array(
				'label'     => __( 'Background Color', 'pingcommerce-for-whatsapp' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .pingc-btn--primary' => 'background-color: {{VALUE}}; border-color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'btn_color',
			array(
				'label'     => __( 'Text Color', 'pingcommerce-for-whatsapp' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .pingc-btn--primary' => 'color: {{VALUE}};',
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
		$this->enqueue_assets();
		$settings   = $this->get_settings_for_display();
		$label      = isset( $settings['label'] ) ? $settings['label'] : __( 'Cart', 'pingcommerce-for-whatsapp' );
		$show_count = 'yes' === ( $settings['show_count'] ?? 'yes' );
		?>
		<div class="pingc-store pingc-el-cart-wrap">
			<button type="button" class="pingc-btn pingc-btn--primary pingc-js-open-cart">
				<?php echo esc_html( $label ); ?>
				<?php if ( $show_count ) : ?>
					(<span class="pingc-cart-count">0</span>)
				<?php endif; ?>
			</button>
		</div>
		<?php
	}
}
