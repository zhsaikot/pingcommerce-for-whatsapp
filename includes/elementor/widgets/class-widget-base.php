<?php
/**
 * Shared Base Class for PingCommerce Elementor Widgets.
 *
 * @package PingCommerce
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Abstract base widget providing PingCommerce category, asset dependencies,
 * and loop/editor-safe product ID resolution.
 */
abstract class PingC_Elementor_Widget_Base extends \Elementor\Widget_Base {

	/**
	 * Assign all widgets to the PingCommerce category.
	 *
	 * @return array
	 */
	public function get_categories() {
		return array( 'pingcommerce' );
	}

	/**
	 * Declare stylesheet dependency.
	 *
	 * @return array
	 */
	public function get_style_depends() {
		return array( 'pingc-frontend' );
	}

	/**
	 * Declare script dependency.
	 *
	 * @return array
	 */
	public function get_script_depends() {
		return array( 'pingc-frontend' );
	}

	/**
	 * Resolve current product ID (Loop Grid, Single Product, or Editor Preview).
	 *
	 * @return int
	 */
	protected function get_product_id() {
		return PingC_Elementor::get_preview_product_id();
	}

	/**
	 * Ensure PingCommerce storefront assets & footer overlays are queued.
	 *
	 * @return void
	 */
	protected function enqueue_assets() {
		PingC_Frontend::enqueue_storefront_assets();
	}
}
