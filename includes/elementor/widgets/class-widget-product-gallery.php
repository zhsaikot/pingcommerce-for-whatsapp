<?php
/**
 * Elementor Widget: Product Image / Gallery.
 *
 * @package PingCommerce
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Renders the featured product image with clickable gallery thumbnails (Loop safe).
 */
class PingC_Widget_Product_Gallery extends PingC_Elementor_Widget_Base {

	/**
	 * Widget slug.
	 *
	 * @return string
	 */
	public function get_name() {
		return 'pingc_product_gallery';
	}

	/**
	 * Widget title.
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'Product Image / Gallery', 'pingcommerce-for-whatsapp' );
	}

	/**
	 * Widget icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-product-images';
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
				'label' => __( 'Gallery', 'pingcommerce-for-whatsapp' ),
			)
		);

		$this->add_control(
			'show_thumbs',
			array(
				'label'        => __( 'Show Gallery Thumbnails', 'pingcommerce-for-whatsapp' ),
				'type'         => \Elementor\Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);

		$this->add_control(
			'link_to_product',
			array(
				'label'        => __( 'Link Image to Product', 'pingcommerce-for-whatsapp' ),
				'type'         => \Elementor\Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => '',
			)
		);

		$this->add_control(
			'image_radius',
			array(
				'label'      => __( 'Image Border Radius', 'pingcommerce-for-whatsapp' ),
				'type'       => \Elementor\Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array(
						'min' => 0,
						'max' => 36,
					),
				),
				'selectors'  => array(
					'{{WRAPPER}} .pingc-single-stage' => 'border-radius: {{SIZE}}{{UNIT}}; overflow: hidden;',
				),
			)
		);

		$this->add_control(
			'thumb_gap',
			array(
				'label'      => __( 'Thumbnail Gap', 'pingcommerce-for-whatsapp' ),
				'type'       => \Elementor\Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array(
						'min' => 0,
						'max' => 24,
					),
				),
				'selectors'  => array(
					'{{WRAPPER}} .pingc-single-thumbs' => 'gap: {{SIZE}}{{UNIT}};',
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
		$data        = PingC_Elementor::get_product_data( $product_id );
		$settings    = $this->get_settings_for_display();
		$show_thumbs = 'yes' === ( $settings['show_thumbs'] ?? 'yes' );
		$link        = 'yes' === ( $settings['link_to_product'] ?? '' );
		?>
		<div class="pingc-store">
			<div class="pingc-single-media pingc-js-gallery">
				<div class="pingc-single-stage">
					<?php if ( $link ) : ?>
						<a href="<?php echo esc_url( $data['permalink'] ); ?>">
					<?php endif; ?>
					<?php if ( $data['main_img'] ) : ?>
						<img class="pingc-js-main-img" src="<?php echo esc_url( $data['main_img'] ); ?>" alt="<?php echo esc_attr( $data['title'] ); ?>" />
					<?php else : ?>
						<div class="pingc-card__placeholder"><?php echo esc_html( mb_substr( $data['title'], 0, 1 ) ); ?></div>
					<?php endif; ?>
					<?php if ( $link ) : ?>
						</a>
					<?php endif; ?>
				</div>
				<?php if ( $show_thumbs && count( $data['gallery_urls'] ) > 1 ) : ?>
					<div class="pingc-single-thumbs">
						<?php foreach ( $data['gallery_urls'] as $idx => $url ) : ?>
							<button type="button" class="pingc-single-thumb <?php echo 0 === $idx ? 'is-active' : ''; ?>" data-src="<?php echo esc_url( $url ); ?>">
								<img src="<?php echo esc_url( $url ); ?>" alt="" />
							</button>
						<?php endforeach; ?>
					</div>
				<?php endif; ?>
			</div>
		</div>
		<?php
	}
}
