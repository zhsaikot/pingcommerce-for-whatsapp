<?php
/**
 * Elementor Widget: Product Description.
 *
 * @package PingCommerce
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Renders full product description or short excerpt (Loop & Single safe).
 */
class PingC_Widget_Product_Description extends PingC_Elementor_Widget_Base {

	/**
	 * Widget slug.
	 *
	 * @return string
	 */
	public function get_name() {
		return 'pingc_product_description';
	}

	/**
	 * Widget title.
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'Product Description', 'pingcommerce-for-whatsapp' );
	}

	/**
	 * Widget icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-product-description';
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
				'label' => __( 'Description', 'pingcommerce-for-whatsapp' ),
			)
		);

		$this->add_control(
			'source',
			array(
				'label'   => __( 'Content Source', 'pingcommerce-for-whatsapp' ),
				'type'    => \Elementor\Controls_Manager::SELECT,
				'default' => 'content',
				'options' => array(
					'content' => __( 'Full Description', 'pingcommerce-for-whatsapp' ),
					'excerpt' => __( 'Short Excerpt', 'pingcommerce-for-whatsapp' ),
				),
			)
		);

		$this->add_control(
			'show_heading',
			array(
				'label'        => __( 'Show Heading', 'pingcommerce-for-whatsapp' ),
				'type'         => \Elementor\Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);

		$this->add_control(
			'heading_text',
			array(
				'label'     => __( 'Heading Text', 'pingcommerce-for-whatsapp' ),
				'type'      => \Elementor\Controls_Manager::TEXT,
				'default'   => __( 'Product Description', 'pingcommerce-for-whatsapp' ),
				'condition' => array( 'show_heading' => 'yes' ),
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
			'text_color',
			array(
				'label'     => __( 'Text Color', 'pingcommerce-for-whatsapp' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .pingc-single-desc-body' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_group_control(
			\Elementor\Group_Control_Typography::get_type(),
			array(
				'name'     => 'typography',
				'selector' => '{{WRAPPER}} .pingc-single-desc-body',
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
		$post = get_post( $product_id );
		if ( ! $post ) {
			return;
		}
		$settings = $this->get_settings_for_display();
		$source   = $settings['source'] ?? 'content';
		$body     = 'excerpt' === $source
			? wp_kses_post( wpautop( $post->post_excerpt ? $post->post_excerpt : wp_trim_words( wp_strip_all_tags( $post->post_content ), 24 ) ) )
			: wp_kses_post( wpautop( $post->post_content ) );
		?>
		<div class="pingc-store">
			<section class="pingc-single-desc-card">
				<?php if ( 'yes' === ( $settings['show_heading'] ?? 'yes' ) && ! empty( $settings['heading_text'] ) ) : ?>
					<h3><?php echo esc_html( $settings['heading_text'] ); ?></h3>
				<?php endif; ?>
				<div class="pingc-single-desc-body"><?php echo $body; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
			</section>
		</div>
		<?php
	}
}
