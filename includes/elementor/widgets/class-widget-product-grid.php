<?php
/**
 * Elementor Widget: Product Grid / Archive.
 *
 * @package PingCommerce
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Renders the PingCommerce searchable/filterable product grid.
 */
class PingC_Widget_Product_Grid extends PingC_Elementor_Widget_Base {

	/**
	 * Widget slug.
	 *
	 * @return string
	 */
	public function get_name() {
		return 'pingc_product_grid';
	}

	/**
	 * Widget title.
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'Product Grid / Archive', 'pingcommerce-for-whatsapp' );
	}

	/**
	 * Widget icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-products';
	}

	/**
	 * Register controls.
	 *
	 * @return void
	 */
	protected function register_controls() {
		$this->start_controls_section(
			'section_query',
			array(
				'label' => __( 'Query & Filters', 'pingcommerce-for-whatsapp' ),
			)
		);

		$this->add_control(
			'limit',
			array(
				'label'   => __( 'Products Limit', 'pingcommerce-for-whatsapp' ),
				'type'    => \Elementor\Controls_Manager::NUMBER,
				'default' => 12,
				'min'     => 1,
				'max'     => 60,
			)
		);

		$cat_options = array( '' => __( 'All Categories', 'pingcommerce-for-whatsapp' ) );
		$terms       = get_terms(
			array(
				'taxonomy'   => 'pingc_category',
				'hide_empty' => false,
			)
		);
		if ( ! is_wp_error( $terms ) && ! empty( $terms ) ) {
			foreach ( $terms as $term ) {
				$cat_options[ $term->slug ] = $term->name;
			}
		}

		$this->add_control(
			'category',
			array(
				'label'   => __( 'Filter by Category', 'pingcommerce-for-whatsapp' ),
				'type'    => \Elementor\Controls_Manager::SELECT,
				'default' => '',
				'options' => $cat_options,
			)
		);

		$this->add_control(
			'auto_current_term',
			array(
				'label'        => __( 'Use Current Archive Category', 'pingcommerce-for-whatsapp' ),
				'type'         => \Elementor\Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
				'description'  => __( 'On Category Archive templates, automatically show products from the current category.', 'pingcommerce-for-whatsapp' ),
			)
		);

		$this->add_responsive_control(
			'columns',
			array(
				'label'     => __( 'Grid Columns', 'pingcommerce-for-whatsapp' ),
				'type'      => \Elementor\Controls_Manager::SELECT,
				'default'   => '',
				'options'   => array(
					''  => __( 'Default (Settings)', 'pingcommerce-for-whatsapp' ),
					'1' => '1',
					'2' => '2',
					'3' => '3',
					'4' => '4',
				),
				'selectors' => array(
					'{{WRAPPER}} .pingc-grid' => 'grid-template-columns: repeat({{VALUE}}, minmax(0, 1fr));',
				),
			)
		);

		$this->end_controls_section();

		$this->start_controls_section(
			'section_style',
			array(
				'label' => __( 'Cards & Buttons', 'pingcommerce-for-whatsapp' ),
				'tab'   => \Elementor\Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_control(
			'card_bg',
			array(
				'label'     => __( 'Card Background', 'pingcommerce-for-whatsapp' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .pingc-card' => 'background-color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'card_radius',
			array(
				'label'      => __( 'Card Border Radius', 'pingcommerce-for-whatsapp' ),
				'type'       => \Elementor\Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array(
						'min' => 0,
						'max' => 32,
					),
				),
				'selectors'  => array(
					'{{WRAPPER}} .pingc-card' => 'border-radius: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_control(
			'title_color',
			array(
				'label'     => __( 'Title Color', 'pingcommerce-for-whatsapp' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .pingc-card__title a' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'price_color',
			array(
				'label'     => __( 'Price Color', 'pingcommerce-for-whatsapp' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .pingc-card__price strong' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'btn_bg',
			array(
				'label'     => __( 'Button Background', 'pingcommerce-for-whatsapp' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .pingc-btn--primary' => 'background-color: {{VALUE}}; border-color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'btn_text_color',
			array(
				'label'     => __( 'Button Text Color', 'pingcommerce-for-whatsapp' ),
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
		$settings = $this->get_settings_for_display();

		$category = isset( $settings['category'] ) ? sanitize_title( $settings['category'] ) : '';
		if ( 'yes' === ( $settings['auto_current_term'] ?? 'yes' ) && is_tax( 'pingc_category' ) ) {
			$term = get_queried_object();
			if ( $term && ! empty( $term->slug ) ) {
				$category = $term->slug;
			}
		}

		$limit = ! empty( $settings['limit'] ) ? absint( $settings['limit'] ) : 12;

		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo PingC_Frontend::render_shortcode(
			array(
				'limit'    => $limit,
				'category' => $category,
			)
		);
	}
}
