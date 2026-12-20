<?php
/**
 * Elementor Widget: Live Product Search.
 *
 * @package PingCommerce
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Renders the PingCommerce debounced live product search input + dropdown.
 */
class PingC_Widget_Live_Search extends PingC_Elementor_Widget_Base {

	/**
	 * Widget slug.
	 *
	 * @return string
	 */
	public function get_name() {
		return 'pingc_live_search';
	}

	/**
	 * Widget title.
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'Live Product Search', 'pingcommerce-for-whatsapp' );
	}

	/**
	 * Widget icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-search';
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
				'label' => __( 'Search Settings', 'pingcommerce-for-whatsapp' ),
			)
		);

		$this->add_control(
			'placeholder',
			array(
				'label'   => __( 'Placeholder', 'pingcommerce-for-whatsapp' ),
				'type'    => \Elementor\Controls_Manager::TEXT,
				'default' => __( 'Search products...', 'pingcommerce-for-whatsapp' ),
			)
		);

		$this->add_control(
			'limit',
			array(
				'label'   => __( 'Max Results', 'pingcommerce-for-whatsapp' ),
				'type'    => \Elementor\Controls_Manager::NUMBER,
				'default' => 6,
				'min'     => 2,
				'max'     => 10,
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
		$ph       = ! empty( $settings['placeholder'] ) ? $settings['placeholder'] : __( 'Search products...', 'pingcommerce-for-whatsapp' );
		$limit    = ! empty( $settings['limit'] ) ? absint( $settings['limit'] ) : 6;
		?>
		<div class="pingc-store pingc-search-wrap" data-limit="<?php echo esc_attr( (string) $limit ); ?>">
			<input type="search" class="pingc-input pingc-js-live-search" placeholder="<?php echo esc_attr( $ph ); ?>" autocomplete="off" />
			<div class="pingc-search-dropdown" hidden></div>
		</div>
		<?php
	}
}
