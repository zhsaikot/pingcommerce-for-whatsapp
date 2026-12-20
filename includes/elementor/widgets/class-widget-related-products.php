<?php
/**
 * Elementor Widget: Related Products.
 *
 * @package PingCommerce
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Renders related PingCommerce product cards.
 */
class PingC_Widget_Related_Products extends PingC_Elementor_Widget_Base {

	/**
	 * Widget slug.
	 *
	 * @return string
	 */
	public function get_name() {
		return 'pingc_related_products';
	}

	/**
	 * Widget title.
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'Related Products', 'pingcommerce-for-whatsapp' );
	}

	/**
	 * Widget icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-product-related';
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
				'label' => __( 'Related Products', 'pingcommerce-for-whatsapp' ),
			)
		);

		$this->add_control(
			'heading_text',
			array(
				'label'   => __( 'Heading', 'pingcommerce-for-whatsapp' ),
				'type'    => \Elementor\Controls_Manager::TEXT,
				'default' => __( 'You May Also Like', 'pingcommerce-for-whatsapp' ),
			)
		);

		$this->add_control(
			'count',
			array(
				'label'   => __( 'Products Count', 'pingcommerce-for-whatsapp' ),
				'type'    => \Elementor\Controls_Manager::NUMBER,
				'default' => 4,
				'min'     => 2,
				'max'     => 8,
			)
		);

		$this->add_responsive_control(
			'columns',
			array(
				'label'     => __( 'Columns', 'pingcommerce-for-whatsapp' ),
				'type'      => \Elementor\Controls_Manager::SELECT,
				'default'   => '',
				'options'   => array(
					''  => __( 'Default', 'pingcommerce-for-whatsapp' ),
					'2' => '2',
					'3' => '3',
					'4' => '4',
				),
				'selectors' => array(
					'{{WRAPPER}} .pingc-related-grid' => 'grid-template-columns: repeat({{VALUE}}, minmax(0, 1fr));',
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
		$this->enqueue_assets();
		$settings = $this->get_settings_for_display();
		$count    = ! empty( $settings['count'] ) ? absint( $settings['count'] ) : 4;

		$related = get_posts(
			array(
				'post_type'      => 'pingc_product',
				'post_status'    => 'publish',
				'posts_per_page' => $count,
				'post__not_in'   => $product_id ? array( $product_id ) : array(),
			)
		);

		if ( empty( $related ) ) {
			return;
		}
		?>
		<div class="pingc-store">
			<section class="pingc-related-sec">
				<?php if ( ! empty( $settings['heading_text'] ) ) : ?>
					<h3><?php echo esc_html( $settings['heading_text'] ); ?></h3>
				<?php endif; ?>
				<div class="pingc-related-grid">
					<?php foreach ( $related as $rel ) : ?>
						<?php
						$rdata = PingC_Elementor::get_product_data( $rel->ID );
						?>
						<article class="pingc-card">
							<a href="<?php echo esc_url( $rdata['permalink'] ); ?>" class="pingc-card__media">
								<?php if ( $rdata['thumb_url'] ) : ?>
									<img src="<?php echo esc_url( $rdata['thumb_url'] ); ?>" alt="<?php echo esc_attr( $rdata['title'] ); ?>" loading="lazy" />
								<?php else : ?>
									<div class="pingc-card__placeholder"><?php echo esc_html( mb_substr( $rdata['title'], 0, 1 ) ); ?></div>
								<?php endif; ?>
							</a>
							<div class="pingc-card__body">
								<h4 class="pingc-card__title">
									<a href="<?php echo esc_url( $rdata['permalink'] ); ?>"><?php echo esc_html( $rdata['title'] ); ?></a>
								</h4>
								<div class="pingc-card__price">
									<strong><?php echo esc_html( pingc_format_price( $rdata['active_price'] ) ); ?></strong>
								</div>
							</div>
						</article>
					<?php endforeach; ?>
				</div>
			</section>
		</div>
		<?php
	}
}
