<?php
/**
 * Elementor Free & Pro Theme Builder / Loop Builder Integration.
 *
 * @package PingCommerce
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Central bootstrap for PingCommerce Elementor widgets, Dynamic Tags,
 * Theme Builder compatibility, Loop Grid support, and Free template routing.
 */
class PingC_Elementor {

	/**
	 * Track whether Elementor hooks have been registered.
	 *
	 * @var bool
	 */
	private static $initialized = false;

	/**
	 * Hook into Elementor lifecycle.
	 *
	 * @return void
	 */
	public static function init() {
		if ( self::$initialized ) {
			return;
		}
		self::$initialized = true;

		add_action( 'elementor/elements/categories_registered', array( __CLASS__, 'register_category' ) );
		add_action( 'elementor/widgets/register', array( __CLASS__, 'register_widgets' ) );
		add_action( 'elementor/dynamic_tags/register', array( __CLASS__, 'register_dynamic_tags' ) );
		add_action( 'elementor/frontend/after_enqueue_styles', array( __CLASS__, 'maybe_enqueue_in_editor' ) );
		add_action( 'elementor/frontend/after_enqueue_scripts', array( __CLASS__, 'maybe_enqueue_in_editor' ) );
		add_action( 'elementor/preview/enqueue_styles', array( 'PingC_Frontend', 'enqueue_storefront_assets' ) );
	}

	/**
	 * Ensure storefront assets load in Elementor Editor / Preview for PingCommerce templates.
	 *
	 * @return void
	 */
	public static function maybe_enqueue_in_editor() {
		if ( class_exists( '\Elementor\Plugin' ) && ( \Elementor\Plugin::$instance->editor->is_edit_mode() || \Elementor\Plugin::$instance->preview->is_preview_mode() ) ) {
			PingC_Frontend::enqueue_storefront_assets();
		}
	}

	/**
	 * Register PingCommerce widget category inside Elementor panel.
	 *
	 * @param \Elementor\Elements_Manager $elements_manager Elementor elements manager.
	 * @return void
	 */
	public static function register_category( $elements_manager ) {
		$elements_manager->add_category(
			'pingcommerce',
			array(
				'title' => __( 'PingCommerce', 'pingcommerce-for-whatsapp' ),
				'icon'  => 'eicon-cart-medium',
			)
		);
	}

	/**
	 * Register all 10 modular PingCommerce Elementor widgets.
	 *
	 * @param \Elementor\Widgets_Manager $widgets_manager Elementor widgets manager.
	 * @return void
	 */
	public static function register_widgets( $widgets_manager ) {
		$dir = PINGC_PLUGIN_DIR . 'includes/elementor/widgets/';

		require_once $dir . 'class-widget-base.php';

		$widget_files = array(
			'class-widget-product-grid.php'        => 'PingC_Widget_Product_Grid',
			'class-widget-product-title.php'       => 'PingC_Widget_Product_Title',
			'class-widget-product-price.php'       => 'PingC_Widget_Product_Price',
			'class-widget-product-gallery.php'     => 'PingC_Widget_Product_Gallery',
			'class-widget-product-meta.php'        => 'PingC_Widget_Product_Meta',
			'class-widget-product-add-to-cart.php' => 'PingC_Widget_Product_Add_To_Cart',
			'class-widget-product-description.php' => 'PingC_Widget_Product_Description',
			'class-widget-product-breadcrumb.php'  => 'PingC_Widget_Product_Breadcrumb',
			'class-widget-related-products.php'    => 'PingC_Widget_Related_Products',
			'class-widget-cart-button.php'         => 'PingC_Widget_Cart_Button',
			'class-widget-live-search.php'         => 'PingC_Widget_Live_Search',
			'class-widget-wishlist-button.php'     => 'PingC_Widget_Wishlist_Button',
			'class-widget-product-reviews.php'     => 'PingC_Widget_Product_Reviews',
		);

		foreach ( $widget_files as $file => $class_name ) {
			$path = $dir . $file;
			if ( file_exists( $path ) ) {
				require_once $path;
				if ( class_exists( $class_name ) ) {
					$widgets_manager->register( new $class_name() );
				}
			}
		}
	}

	/**
	 * Register PingCommerce Dynamic Tags group and 5 Dynamic Tags.
	 *
	 * @param \Elementor\Core\DynamicTags\Manager $dynamic_tags_manager Dynamic tags manager.
	 * @return void
	 */
	public static function register_dynamic_tags( $dynamic_tags_manager ) {
		$dir = PINGC_PLUGIN_DIR . 'includes/elementor/dynamic-tags/';

		$dynamic_tags_manager->register_group(
			'pingcommerce',
			array(
				'title' => __( 'PingCommerce', 'pingcommerce-for-whatsapp' ),
			)
		);

		$tag_files = array(
			'class-tag-product-price.php'    => 'PingC_Tag_Product_Price',
			'class-tag-product-sku.php'      => 'PingC_Tag_Product_SKU',
			'class-tag-product-stock.php'    => 'PingC_Tag_Product_Stock',
			'class-tag-whatsapp-url.php'     => 'PingC_Tag_WhatsApp_URL',
			'class-tag-product-category.php' => 'PingC_Tag_Product_Category',
			'class-tag-product-rating.php'   => 'PingC_Tag_Product_Rating',
		);

		foreach ( $tag_files as $file => $class_name ) {
			$path = $dir . $file;
			if ( file_exists( $path ) ) {
				require_once $path;
				if ( class_exists( $class_name ) ) {
					$dynamic_tags_manager->register( new $class_name() );
				}
			}
		}
	}

	/**
	 * Resolve the current product ID for frontend, Loop Grid/Carousel iterations,
	 * and Elementor Editor/Template Library previews.
	 *
	 * @return int Product post ID, or 0 if none found.
	 */
	public static function get_preview_product_id() {
		// 1. Inside a Loop Grid / Loop Carousel item or single product loop iteration.
		$post_id = get_the_ID();
		if ( $post_id && 'pingc_product' === get_post_type( $post_id ) ) {
			return (int) $post_id;
		}

		// 2. Queried single product object outside the standard loop.
		$queried_id = get_queried_object_id();
		if ( $queried_id && 'pingc_product' === get_post_type( $queried_id ) ) {
			return (int) $queried_id;
		}

		// 3. Fallback to latest published product when editing/previewing templates.
		$is_editor = false;
		if ( class_exists( '\Elementor\Plugin' ) ) {
			$is_editor = \Elementor\Plugin::$instance->editor->is_edit_mode()
				|| \Elementor\Plugin::$instance->preview->is_preview_mode()
				|| is_singular( 'elementor_library' );
		}

		if ( $is_editor ) {
			$latest = get_posts(
				array(
					'post_type'      => 'pingc_product',
					'post_status'    => 'publish',
					'posts_per_page' => 1,
					'fields'         => 'ids',
				)
			);
			if ( ! empty( $latest ) ) {
				return (int) $latest[0];
			}
		}

		return 0;
	}

	/**
	 * Return normalized product metadata used by Elementor widgets and Dynamic Tags.
	 *
	 * @param int $product_id Product post ID.
	 * @return array
	 */
	public static function get_product_data( $product_id ) {
		$product_id = (int) $product_id;
		$price      = (float) get_post_meta( $product_id, '_pingc_price', true );
		$sale_raw   = get_post_meta( $product_id, '_pingc_sale_price', true );
		$has_sale   = ( '' !== $sale_raw && (float) $sale_raw > 0 && $price > (float) $sale_raw );
		$active_prc = $has_sale ? (float) $sale_raw : $price;
		$save_pct   = $has_sale ? (int) round( ( ( $price - $active_prc ) / $price ) * 100 ) : 0;
		$stock      = (int) get_post_meta( $product_id, '_pingc_stock', true );
		$sku        = (string) get_post_meta( $product_id, '_pingc_sku', true );
		$raw_vars   = get_post_meta( $product_id, '_pingc_variations', true );
		$vars       = $raw_vars ? json_decode( (string) $raw_vars, true ) : array();
		if ( ! is_array( $vars ) ) {
			$vars = array();
		}

		$terms     = wp_get_post_terms( $product_id, 'pingc_category', array( 'fields' => 'all' ) );
		$cat_name  = ( ! is_wp_error( $terms ) && ! empty( $terms ) ) ? $terms[0]->name : '';
		$cat_slugs = ( ! is_wp_error( $terms ) && ! empty( $terms ) ) ? implode( ',', wp_list_pluck( $terms, 'slug' ) ) : '';

		$thumb_url = get_the_post_thumbnail_url( $product_id, 'large' );
		$gal_raw   = get_post_meta( $product_id, '_pingc_gallery', true );
		$gal_ids   = array_filter( array_map( 'absint', explode( ',', (string) $gal_raw ) ) );
		$gal_urls  = array();
		if ( $thumb_url ) {
			$gal_urls[] = $thumb_url;
		}
		foreach ( $gal_ids as $gid ) {
			$gurl = wp_get_attachment_image_url( $gid, 'large' );
			if ( $gurl && ! in_array( $gurl, $gal_urls, true ) ) {
				$gal_urls[] = $gurl;
			}
		}

		$var_groups = array();
		$init_price = $active_prc;
		$init_var   = '';
		if ( ! empty( $vars ) ) {
			foreach ( $vars as $v ) {
				if ( empty( $v['label'] ) ) {
					continue;
				}
				$gtype                  = ( ! empty( $v['type'] ) && 'Option' !== $v['type'] ) ? (string) $v['type'] : __( 'Select Option', 'pingcommerce-for-whatsapp' );
				$var_groups[ $gtype ][] = $v;
			}
			$init_labels = array();
			foreach ( $var_groups as $gitems ) {
				if ( ! empty( $gitems[0]['label'] ) ) {
					$init_labels[] = (string) $gitems[0]['label'];
					if ( isset( $gitems[0]['price'] ) ) {
						$init_price = (float) $gitems[0]['price'];
					}
				}
			}
			$init_var = implode( ' / ', $init_labels );
		}

		return array(
			'id'           => $product_id,
			'title'        => get_the_title( $product_id ),
			'permalink'    => get_permalink( $product_id ),
			'price'        => $price,
			'sale_price'   => ( '' !== $sale_raw ? (float) $sale_raw : 0.0 ),
			'has_sale'     => $has_sale,
			'active_price' => $active_prc,
			'save_pct'     => $save_pct,
			'stock'        => $stock,
			'sku'          => $sku,
			'vars'         => $vars,
			'var_groups'   => $var_groups,
			'init_price'   => $init_price,
			'init_var'     => $init_var,
			'cat_name'     => $cat_name,
			'cat_slugs'    => $cat_slugs,
			'thumb_url'    => $thumb_url ? $thumb_url : '',
			'gallery_urls' => $gal_urls,
			'main_img'     => ! empty( $gal_urls ) ? $gal_urls[0] : '',
			'shop_url'     => get_post_type_archive_link( 'pingc_product' ),
		);
	}

	/**
	 * Check whether the current single product is rendered by Elementor Pro Theme Builder
	 * or edited directly with Elementor.
	 *
	 * @param int $product_id Product post ID.
	 * @return bool
	 */
	public static function is_elementor_single_template( $product_id ) {
		if ( ! pingc_is_elementor_active() ) {
			return false;
		}

		// Built directly with Elementor editor.
		if ( 'builder' === get_post_meta( (int) $product_id, '_elementor_edit_mode', true ) ) {
			return true;
		}

		// Elementor Pro Theme Builder active single location.
		if ( class_exists( '\ElementorPro\Modules\ThemeBuilder\Module' ) ) {
			$manager   = \ElementorPro\Modules\ThemeBuilder\Module::instance()->get_conditions_manager();
			$documents = $manager->get_documents_for_location( 'single' );
			if ( ! empty( $documents ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Check whether Elementor Pro Theme Builder has an active archive template
	 * matching the current request.
	 *
	 * @return bool
	 */
	public static function is_elementor_archive_template() {
		if ( ! pingc_is_elementor_active() ) {
			return false;
		}

		if ( class_exists( '\ElementorPro\Modules\ThemeBuilder\Module' ) ) {
			$manager   = \ElementorPro\Modules\ThemeBuilder\Module::instance()->get_conditions_manager();
			$documents = $manager->get_documents_for_location( 'archive' );
			if ( ! empty( $documents ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Get Free-mode assigned Elementor Library template ID from settings.
	 *
	 * @param string $type Template type: 'single' or 'archive'.
	 * @return int Template post ID or 0.
	 */
	public static function get_assigned_template_id( $type ) {
		if ( ! pingc_is_elementor_active() ) {
			return 0;
		}
		$settings = pingc_get_settings();
		$key      = 'archive' === $type ? 'elementor_archive_template_id' : 'elementor_single_template_id';
		$tpl_id   = isset( $settings[ $key ] ) ? absint( $settings[ $key ] ) : 0;
		if ( $tpl_id > 0 && 'publish' === get_post_status( $tpl_id ) && 'elementor_library' === get_post_type( $tpl_id ) ) {
			return $tpl_id;
		}
		return 0;
	}

	/**
	 * Render a saved Elementor Library template safely and enqueue storefront assets.
	 *
	 * @param int $template_id Elementor library post ID.
	 * @return string Rendered HTML.
	 */
	public static function render_elementor_template( $template_id ) {
		$template_id = absint( $template_id );
		if ( ! $template_id || ! class_exists( '\Elementor\Plugin' ) ) {
			return '';
		}

		PingC_Frontend::enqueue_storefront_assets();
		return \Elementor\Plugin::instance()->frontend->get_builder_content_for_display( $template_id, true );
	}

	/**
	 * Fetch published Elementor Library templates for the Settings dropdown.
	 *
	 * @return array<int, string> Map of template ID => title.
	 */
	public static function get_elementor_templates() {
		$posts = get_posts(
			array(
				'post_type'      => 'elementor_library',
				'post_status'    => 'publish',
				'posts_per_page' => 100,
				'orderby'        => 'title',
				'order'          => 'ASC',
			)
		);

		$options = array();
		foreach ( $posts as $tpl ) {
			$options[ $tpl->ID ] = $tpl->post_title ? $tpl->post_title : sprintf(
				/* translators: %d: Template post ID */
				__( 'Template #%d', 'pingcommerce-for-whatsapp' ),
				$tpl->ID
			);
		}
		return $options;
	}
}
