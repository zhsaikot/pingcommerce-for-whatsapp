<?php
/**
 * Elementor Widget: Variations, Qty, Add to Cart & Buy on WhatsApp.
 *
 * Supports both Single Product mode (variation pills, swatches, qty stepper,
 * Add to Cart + Buy Now on WhatsApp) and Compact Loop Card mode for Elementor
 * Loop Grid / Loop Carousel items.
 *
 * @package PingCommerce
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Renders product purchase controls (Single Product & Loop Card safe).
 */
class PingC_Widget_Product_Add_To_Cart extends PingC_Elementor_Widget_Base {

	/**
	 * Widget slug.
	 *
	 * @return string
	 */
	public function get_name() {
		return 'pingc_product_add_to_cart';
	}

	/**
	 * Widget title.
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'Add to Cart / Buy on WhatsApp', 'pingcommerce-for-whatsapp' );
	}

	/**
	 * Widget icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-product-add-to-cart';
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
				'label' => __( 'Layout & Options', 'pingcommerce-for-whatsapp' ),
			)
		);

		$this->add_control(
			'layout_mode',
			array(
				'label'   => __( 'Layout Mode', 'pingcommerce-for-whatsapp' ),
				'type'    => \Elementor\Controls_Manager::SELECT,
				'default' => 'single',
				'options' => array(
					'single' => __( 'Single Product (Full Controls)', 'pingcommerce-for-whatsapp' ),
					'loop'   => __( 'Compact Loop Card (Grid Item)', 'pingcommerce-for-whatsapp' ),
				),
			)
		);

		$this->add_control(
			'show_variations',
			array(
				'label'        => __( 'Show Variations', 'pingcommerce-for-whatsapp' ),
				'type'         => \Elementor\Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);

		$this->add_control(
			'show_qty',
			array(
				'label'        => __( 'Show Quantity Selector', 'pingcommerce-for-whatsapp' ),
				'type'         => \Elementor\Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
				'condition'    => array( 'layout_mode' => 'single' ),
			)
		);

		$this->add_control(
			'show_cart_counter',
			array(
				'label'        => __( 'Show Cart Counter Pill', 'pingcommerce-for-whatsapp' ),
				'type'         => \Elementor\Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
				'condition'    => array( 'layout_mode' => 'single' ),
			)
		);

		$this->add_control(
			'show_add_btn',
			array(
				'label'        => __( 'Show Add to Cart Button', 'pingcommerce-for-whatsapp' ),
				'type'         => \Elementor\Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);

		$this->add_control(
			'show_buy_btn',
			array(
				'label'        => __( 'Show Buy Now on WhatsApp Button', 'pingcommerce-for-whatsapp' ),
				'type'         => \Elementor\Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
				'condition'    => array( 'layout_mode' => 'single' ),
			)
		);

		$this->add_control(
			'add_label',
			array(
				'label'   => __( 'Add to Cart Label', 'pingcommerce-for-whatsapp' ),
				'type'    => \Elementor\Controls_Manager::TEXT,
				'default' => __( 'Add to Cart', 'pingcommerce-for-whatsapp' ),
			)
		);

		$this->add_control(
			'buy_label',
			array(
				'label'     => __( 'WhatsApp Buy Label', 'pingcommerce-for-whatsapp' ),
				'type'      => \Elementor\Controls_Manager::TEXT,
				'default'   => __( 'Buy Now on WhatsApp', 'pingcommerce-for-whatsapp' ),
				'condition' => array( 'layout_mode' => 'single' ),
			)
		);

		$this->end_controls_section();

		$this->start_controls_section(
			'section_style',
			array(
				'label' => __( 'Buttons & Pills', 'pingcommerce-for-whatsapp' ),
				'tab'   => \Elementor\Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_control(
			'primary_bg',
			array(
				'label'     => __( 'Primary Button Background', 'pingcommerce-for-whatsapp' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .pingc-btn--primary' => 'background-color: {{VALUE}}; border-color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'primary_text',
			array(
				'label'     => __( 'Primary Button Text', 'pingcommerce-for-whatsapp' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .pingc-btn--primary' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'outline_color',
			array(
				'label'     => __( 'Outline Button Color', 'pingcommerce-for-whatsapp' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .pingc-btn--outline' => 'color: {{VALUE}}; border-color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'btn_radius',
			array(
				'label'      => __( 'Button Border Radius', 'pingcommerce-for-whatsapp' ),
				'type'       => \Elementor\Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array(
						'min' => 0,
						'max' => 40,
					),
				),
				'selectors'  => array(
					'{{WRAPPER}} .pingc-btn' => 'border-radius: {{SIZE}}{{UNIT}};',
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
		$mode     = $settings['layout_mode'] ?? 'single';
		$add_lbl  = ! empty( $settings['add_label'] ) ? $settings['add_label'] : __( 'Add to Cart', 'pingcommerce-for-whatsapp' );
		$buy_lbl  = ! empty( $settings['buy_label'] ) ? $settings['buy_label'] : __( 'Buy Now on WhatsApp', 'pingcommerce-for-whatsapp' );
		?>
		<div class="pingc-store pingc-js-product-scope" data-product-id="<?php echo esc_attr( (string) $product_id ); ?>">
			<?php if ( 'loop' === $mode ) : ?>
				<div class="pingc-loop-cta">
					<?php if ( 'yes' === ( $settings['show_variations'] ?? 'yes' ) && ! empty( $data['vars'] ) ) : ?>
						<select class="pingc-input pingc-var-select" aria-label="<?php esc_attr_e( 'Select variation', 'pingcommerce-for-whatsapp' ); ?>">
							<?php foreach ( $data['vars'] as $v ) : ?>
								<?php if ( empty( $v['label'] ) ) { continue; } ?>
								<option value="<?php echo esc_attr( $v['label'] ); ?>" data-price="<?php echo esc_attr( (string) ( $v['price'] ?? $data['active_price'] ) ); ?>">
									<?php echo esc_html( $v['label'] . ' — ' . pingc_format_price( $v['price'] ?? $data['active_price'] ) ); ?>
								</option>
							<?php endforeach; ?>
						</select>
					<?php endif; ?>

					<?php if ( 'yes' === ( $settings['show_add_btn'] ?? 'yes' ) ) : ?>
						<?php if ( $data['stock'] > 0 ) : ?>
							<button type="button"
								class="pingc-btn pingc-btn--primary pingc-add-to-cart"
								style="width:100%;"
								data-id="<?php echo esc_attr( (string) $product_id ); ?>"
								data-title="<?php echo esc_attr( $data['title'] ); ?>"
								data-price="<?php echo esc_attr( (string) $data['init_price'] ); ?>"
								data-var="<?php echo esc_attr( $data['init_var'] ); ?>"
								data-thumb="<?php echo esc_url( $data['main_img'] ); ?>">
								<?php echo esc_html( $add_lbl ); ?>
							</button>
						<?php else : ?>
							<button type="button" class="pingc-btn pingc-btn--disabled" style="width:100%;" disabled>
								<?php esc_html_e( 'Out of Stock', 'pingcommerce-for-whatsapp' ); ?>
							</button>
						<?php endif; ?>
					<?php endif; ?>
				</div>
			<?php else : ?>
				<?php if ( 'yes' === ( $settings['show_variations'] ?? 'yes' ) && ! empty( $data['var_groups'] ) ) : ?>
					<?php foreach ( $data['var_groups'] as $gname => $gitems ) : ?>
						<?php $is_color = ( 'Color' === $gname ); ?>
						<div class="pingc-field pingc-attr-group">
							<label class="pingc-attr-label">
								<span><?php echo esc_html( $gname ); ?></span>
								<?php if ( $is_color && ! empty( $gitems[0]['label'] ) ) : ?>
									<strong class="pingc-selected-val"><?php echo esc_html( $gitems[0]['label'] ); ?></strong>
								<?php endif; ?>
							</label>
							<div class="pingc-var-pills">
								<?php foreach ( $gitems as $vidx => $v ) : ?>
									<?php if ( $is_color && ! empty( $v['color'] ) ) : ?>
										<button type="button"
											class="pingc-var-pill pingc-color-swatch <?php echo 0 === $vidx ? 'is-active' : ''; ?>"
											data-label="<?php echo esc_attr( $v['label'] ); ?>"
											data-price="<?php echo esc_attr( (string) ( $v['price'] ?? $data['active_price'] ) ); ?>"
											title="<?php echo esc_attr( $v['label'] ); ?>"
											aria-label="<?php echo esc_attr( $v['label'] ); ?>">
											<span class="pingc-color-circle" style="background-color:<?php echo esc_attr( $v['color'] ); ?>;"></span>
										</button>
									<?php else : ?>
										<button type="button"
											class="pingc-var-pill pingc-size-pill <?php echo 0 === $vidx ? 'is-active' : ''; ?>"
											data-label="<?php echo esc_attr( $v['label'] ); ?>"
											data-price="<?php echo esc_attr( (string) ( $v['price'] ?? $data['active_price'] ) ); ?>">
											<?php echo esc_html( $v['label'] ); ?>
										</button>
									<?php endif; ?>
								<?php endforeach; ?>
							</div>
						</div>
					<?php endforeach; ?>
				<?php endif; ?>

				<?php if ( 'yes' === ( $settings['show_qty'] ?? 'yes' ) || 'yes' === ( $settings['show_cart_counter'] ?? 'yes' ) ) : ?>
					<div class="pingc-single-qty-row">
						<?php if ( 'yes' === ( $settings['show_qty'] ?? 'yes' ) ) : ?>
							<span class="pingc-qty-label"><?php esc_html_e( 'Qty', 'pingcommerce-for-whatsapp' ); ?></span>
							<div class="pingc-single-qty">
								<button type="button" class="pingc-js-qty-minus" aria-label="<?php esc_attr_e( 'Decrease quantity', 'pingcommerce-for-whatsapp' ); ?>">-</button>
								<input type="number" class="pingc-js-qty-val" value="1" min="1" max="<?php echo esc_attr( (string) max( 1, $data['stock'] ) ); ?>" readonly />
								<button type="button" class="pingc-js-qty-plus" aria-label="<?php esc_attr_e( 'Increase quantity', 'pingcommerce-for-whatsapp' ); ?>">+</button>
							</div>
						<?php endif; ?>
						<?php if ( 'yes' === ( $settings['show_cart_counter'] ?? 'yes' ) ) : ?>
							<button type="button" class="pingc-btn pingc-btn--outline pingc-cart-pill-btn pingc-js-open-cart">
								<?php esc_html_e( 'Cart', 'pingcommerce-for-whatsapp' ); ?> (<span class="pingc-cart-count">0</span>)
							</button>
						<?php endif; ?>
					</div>
				<?php endif; ?>

				<div class="pingc-single-cta-row">
					<?php if ( $data['stock'] > 0 ) : ?>
						<?php if ( 'yes' === ( $settings['show_add_btn'] ?? 'yes' ) ) : ?>
							<button type="button"
								class="pingc-btn pingc-btn--outline pingc-single-add"
								data-id="<?php echo esc_attr( (string) $product_id ); ?>"
								data-title="<?php echo esc_attr( $data['title'] ); ?>"
								data-price="<?php echo esc_attr( (string) $data['init_price'] ); ?>"
								data-var="<?php echo esc_attr( $data['init_var'] ); ?>"
								data-thumb="<?php echo esc_url( $data['main_img'] ); ?>">
								<?php echo esc_html( $add_lbl ); ?>
							</button>
						<?php endif; ?>
						<?php if ( 'yes' === ( $settings['show_buy_btn'] ?? 'yes' ) ) : ?>
							<button type="button"
								class="pingc-btn pingc-btn--primary pingc-single-buy"
								data-id="<?php echo esc_attr( (string) $product_id ); ?>"
								data-title="<?php echo esc_attr( $data['title'] ); ?>"
								data-price="<?php echo esc_attr( (string) $data['init_price'] ); ?>"
								data-var="<?php echo esc_attr( $data['init_var'] ); ?>"
								data-thumb="<?php echo esc_url( $data['main_img'] ); ?>">
								<?php echo esc_html( $buy_lbl ); ?>
							</button>
						<?php endif; ?>
					<?php else : ?>
						<button type="button" class="pingc-btn pingc-btn--disabled pingc-btn--full" disabled>
							<?php esc_html_e( 'Out of Stock', 'pingcommerce-for-whatsapp' ); ?>
						</button>
					<?php endif; ?>
				</div>
			<?php endif; ?>
		</div>
		<?php
	}
}
