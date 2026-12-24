<?php
/**
 * Elementor Widget: Wishlist Button (Heart Toggle or Drawer Trigger).
 *
 * @package PingCommerce
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Renders either a product heart toggle (Loop & Single safe) or a Wishlist Drawer trigger.
 */
class PingC_Widget_Wishlist_Button extends PingC_Elementor_Widget_Base {

	/**
	 * Widget slug.
	 *
	 * @return string
	 */
	public function get_name() {
		return 'pingc_wishlist_button';
	}

	/**
	 * Widget title.
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'Wishlist Button', 'pingcommerce-for-whatsapp' );
	}

	/**
	 * Widget icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-heart-o';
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
				'label' => __( 'Wishlist Settings', 'pingcommerce-for-whatsapp' ),
			)
		);

		$this->add_control(
			'mode',
			array(
				'label'   => __( 'Mode', 'pingcommerce-for-whatsapp' ),
				'type'    => \Elementor\Controls_Manager::SELECT,
				'default' => 'toggle',
				'options' => array(
					'toggle' => __( 'Product Heart Toggle (Single / Loop Card)', 'pingcommerce-for-whatsapp' ),
					'drawer' => __( 'Wishlist Drawer Trigger (Header / Toolbar)', 'pingcommerce-for-whatsapp' ),
				),
			)
		);

		$this->add_control(
			'label',
			array(
				'label'   => __( 'Label', 'pingcommerce-for-whatsapp' ),
				'type'    => \Elementor\Controls_Manager::TEXT,
				'default' => __( 'Wishlist', 'pingcommerce-for-whatsapp' ),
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
		$settings = $this->get_settings_for_display();
		$mode     = $settings['mode'] ?? 'toggle';
		$label    = ! empty( $settings['label'] ) ? $settings['label'] : __( 'Wishlist', 'pingcommerce-for-whatsapp' );

		if ( 'drawer' === $mode ) {
			?>
			<div class="pingc-store">
				<button type="button" class="pingc-btn pingc-btn--outline pingc-js-open-wishlist">
					&#9825; <?php echo esc_html( $label ); ?> (<span class="pingc-wishlist-count">0</span>)
				</button>
			</div>
			<?php
			return;
		}

		$product_id = $this->get_product_id();
		if ( ! $product_id ) {
			return;
		}
		$data = PingC_Elementor::get_product_data( $product_id );
		?>
		<div class="pingc-store">
			<button type="button"
				class="pingc-btn pingc-btn--outline pingc-wishlist-btn pingc-js-wishlist-toggle"
				data-id="<?php echo esc_attr( (string) $product_id ); ?>"
				data-title="<?php echo esc_attr( $data['title'] ); ?>"
				data-price="<?php echo esc_attr( (string) $data['active_price'] ); ?>"
				data-url="<?php echo esc_url( $data['permalink'] ); ?>"
				data-thumb="<?php echo esc_url( $data['thumb_url'] ); ?>"
				data-has-vars="<?php echo ! empty( $data['var_groups'] ) ? '1' : '0'; ?>">
				<span aria-hidden="true">&#9825;</span> <?php echo esc_html( $label ); ?>
			</button>
		</div>
		<?php
	}
}
