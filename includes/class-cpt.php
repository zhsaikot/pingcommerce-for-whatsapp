<?php
/**
 * Custom Post Type, Taxonomy, and Product Meta Boxes.
 *
 * @package PingCommerce
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers pingc_product CPT, pingc_category taxonomy, and product meta fields.
 */
class PingC_CPT {

	/**
	 * Hook into WordPress.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'register_post_type' ) );
		add_filter( 'use_block_editor_for_post_type', array( __CLASS__, 'disable_gutenberg_for_product' ), 10, 2 );
		add_action( 'add_meta_boxes', array( __CLASS__, 'add_meta_boxes' ) );
		add_action( 'save_post_pingc_product', array( __CLASS__, 'save_product_meta' ) );
		add_filter( 'manage_pingc_product_posts_columns', array( __CLASS__, 'product_columns' ) );
		add_action( 'manage_pingc_product_posts_custom_column', array( __CLASS__, 'render_product_column' ), 10, 2 );
	}

	/**
	 * Register Custom Post Type and Category Taxonomy.
	 *
	 * @return void
	 */
	public static function register_post_type() {
		$labels = array(
			'name'               => __( 'Products', 'pingcommerce-for-whatsapp' ),
			'singular_name'      => __( 'Product', 'pingcommerce-for-whatsapp' ),
			'menu_name'          => __( 'PingCommerce Products', 'pingcommerce-for-whatsapp' ),
			'add_new'            => __( 'Add New Product', 'pingcommerce-for-whatsapp' ),
			'add_new_item'       => __( 'Add New Product', 'pingcommerce-for-whatsapp' ),
			'edit_item'          => __( 'Edit Product', 'pingcommerce-for-whatsapp' ),
			'new_item'           => __( 'New Product', 'pingcommerce-for-whatsapp' ),
			'view_item'          => __( 'View Product', 'pingcommerce-for-whatsapp' ),
			'search_items'       => __( 'Search Products', 'pingcommerce-for-whatsapp' ),
			'not_found'          => __( 'No products found.', 'pingcommerce-for-whatsapp' ),
			'not_found_in_trash' => __( 'No products found in Trash.', 'pingcommerce-for-whatsapp' ),
		);

		$settings     = pingc_get_settings();
		$shop_slug    = ! empty( $settings['shop_slug'] ) ? sanitize_title( $settings['shop_slug'] ) : 'product';
		$product_slug = ! empty( $settings['product_slug'] ) ? sanitize_title( $settings['product_slug'] ) : 'product';

		register_post_type(
			'pingc_product',
			array(
				'labels'             => $labels,
				'public'             => true,
				'has_archive'        => $shop_slug,
				'show_in_menu'       => false,
				'show_in_rest'       => true,
				'supports'           => array( 'title', 'editor', 'thumbnail', 'excerpt' ),
				'rewrite'            => array(
					'slug'       => $product_slug,
					'with_front' => false,
				),
				'menu_icon'          => 'dashicons-cart',
			)
		);

		$tax_labels = array(
			'name'          => __( 'Product Categories', 'pingcommerce-for-whatsapp' ),
			'singular_name' => __( 'Product Category', 'pingcommerce-for-whatsapp' ),
			'search_items'  => __( 'Search Categories', 'pingcommerce-for-whatsapp' ),
			'all_items'     => __( 'All Categories', 'pingcommerce-for-whatsapp' ),
			'edit_item'     => __( 'Edit Category', 'pingcommerce-for-whatsapp' ),
			'update_item'   => __( 'Update Category', 'pingcommerce-for-whatsapp' ),
			'add_new_item'  => __( 'Add New Category', 'pingcommerce-for-whatsapp' ),
			'new_item_name' => __( 'New Category Name', 'pingcommerce-for-whatsapp' ),
			'menu_name'     => __( 'Categories', 'pingcommerce-for-whatsapp' ),
		);

		register_taxonomy(
			'pingc_category',
			array( 'pingc_product' ),
			array(
				'hierarchical'      => true,
				'labels'            => $tax_labels,
				'show_ui'           => true,
				'show_admin_column' => true,
				'show_in_rest'      => true,
				'rewrite'           => array(
					'slug'       => 'product-category',
					'with_front' => false,
				),
			)
		);

		$rewrite_ver = defined( 'PINGC_REWRITE_VERSION' ) ? PINGC_REWRITE_VERSION : '1.1.0';
		if ( $rewrite_ver !== get_option( 'pingc_rewrite_version' ) ) {
			flush_rewrite_rules( false );
			update_option( 'pingc_rewrite_version', $rewrite_ver );
		}
	}

	/**
	 * Disable Gutenberg Block Editor for pingc_product so meta fields appear directly below description.
	 *
	 * @param bool   $use_block_editor Whether to use block editor.
	 * @param string $post_type        Current post type.
	 * @return bool
	 */
	public static function disable_gutenberg_for_product( $use_block_editor, $post_type ) {
		if ( 'pingc_product' === $post_type ) {
			return false;
		}
		return $use_block_editor;
	}

	/**
	 * Register product details meta box.
	 *
	 * @return void
	 */
	public static function add_meta_boxes() {
		add_meta_box(
			'pingc_product_details',
			__( 'PingCommerce Product Data', 'pingcommerce-for-whatsapp' ),
			array( __CLASS__, 'render_meta_box' ),
			'pingc_product',
			'normal',
			'high'
		);
	}

	/**
	 * Render product meta box UI.
	 *
	 * @param WP_Post $post Current post object.
	 * @return void
	 */
	public static function render_meta_box( $post ) {
		wp_nonce_field( 'pingc_save_product_meta', 'pingc_product_meta_nonce' );

		$price      = get_post_meta( $post->ID, '_pingc_price', true );
		$sale_price = get_post_meta( $post->ID, '_pingc_sale_price', true );
		$stock      = get_post_meta( $post->ID, '_pingc_stock', true );
		$sku        = get_post_meta( $post->ID, '_pingc_sku', true );
		$gallery    = get_post_meta( $post->ID, '_pingc_gallery', true );
		$variations = get_post_meta( $post->ID, '_pingc_variations', true );

		if ( '' === $stock ) {
			$stock = 10;
		}
		$gallery_ids = array_filter( array_map( 'absint', explode( ',', (string) $gallery ) ) );
		?>
		<div class="pingc-meta-grid">
			<div class="pingc-meta-field">
				<label for="pingc_price"><?php esc_html_e( 'Regular Price', 'pingcommerce-for-whatsapp' ); ?></label>
				<input type="number" step="0.01" min="0" id="pingc_price" name="pingc_price" value="<?php echo esc_attr( $price ); ?>" class="pingc-input" required />
			</div>
			<div class="pingc-meta-field">
				<label for="pingc_sale_price"><?php esc_html_e( 'Sale Price (Optional)', 'pingcommerce-for-whatsapp' ); ?></label>
				<input type="number" step="0.01" min="0" id="pingc_sale_price" name="pingc_sale_price" value="<?php echo esc_attr( $sale_price ); ?>" class="pingc-input" />
			</div>
			<div class="pingc-meta-field">
				<label for="pingc_stock"><?php esc_html_e( 'Stock Quantity', 'pingcommerce-for-whatsapp' ); ?></label>
				<input type="number" min="0" id="pingc_stock" name="pingc_stock" value="<?php echo esc_attr( $stock ); ?>" class="pingc-input" />
			</div>
			<div class="pingc-meta-field">
				<label for="pingc_sku"><?php esc_html_e( 'SKU', 'pingcommerce-for-whatsapp' ); ?></label>
				<input type="text" id="pingc_sku" name="pingc_sku" value="<?php echo esc_attr( $sku ); ?>" class="pingc-input" />
			</div>

			<div class="pingc-meta-field pingc-meta-field--full">
				<label><?php esc_html_e( 'Product Gallery', 'pingcommerce-for-whatsapp' ); ?></label>
				<input type="hidden" id="pingc_gallery" name="pingc_gallery" value="<?php echo esc_attr( implode( ',', $gallery_ids ) ); ?>" />
				<div id="pingc-gallery-thumbs" class="pingc-gallery-thumbs">
					<?php foreach ( $gallery_ids as $pingc_aid ) : ?>
						<?php $pingc_thumb_url = wp_get_attachment_image_url( $pingc_aid, 'thumbnail' ); ?>
						<?php if ( $pingc_thumb_url ) : ?>
							<div class="pingc-gallery-item" data-id="<?php echo esc_attr( (string) $pingc_aid ); ?>">
								<img src="<?php echo esc_url( $pingc_thumb_url ); ?>" alt="" />
								<button type="button" class="pingc-gallery-remove" aria-label="<?php esc_attr_e( 'Remove image', 'pingcommerce-for-whatsapp' ); ?>">&times;</button>
							</div>
						<?php endif; ?>
					<?php endforeach; ?>
				</div>
				<div>
					<button type="button" id="pingc-gallery-upload" class="button button-secondary">
						<?php esc_html_e( 'Add Gallery Images', 'pingcommerce-for-whatsapp' ); ?>
					</button>
				</div>
			</div>

			<div class="pingc-meta-field pingc-meta-field--full" id="pingc-variations-wrap">
				<label><?php esc_html_e( 'Variations (Size, Color, Weight, Flavor, etc.)', 'pingcommerce-for-whatsapp' ); ?></label>
				<?php
				$decoded_vars = $variations ? json_decode( (string) $variations, true ) : array();
				if ( ! is_array( $decoded_vars ) ) {
					$decoded_vars = array();
				}
				$var_types = array(
					'Size'     => __( 'Size', 'pingcommerce-for-whatsapp' ),
					'Color'    => __( 'Color', 'pingcommerce-for-whatsapp' ),
					'Weight'   => __( 'Weight', 'pingcommerce-for-whatsapp' ),
					'Flavor'   => __( 'Flavor', 'pingcommerce-for-whatsapp' ),
					'Capacity' => __( 'Capacity', 'pingcommerce-for-whatsapp' ),
					'Material' => __( 'Material', 'pingcommerce-for-whatsapp' ),
					'Pack'     => __( 'Pack', 'pingcommerce-for-whatsapp' ),
					'Option'   => __( 'Custom Option', 'pingcommerce-for-whatsapp' ),
				);
				?>
				<p id="pingc-var-empty" class="pingc-var-empty" <?php echo ! empty( $decoded_vars ) ? 'hidden' : ''; ?>>
					<?php esc_html_e( "No variations added. Click '+ Add Variation' to add Size, Color, Weight, or Flavor options.", 'pingcommerce-for-whatsapp' ); ?>
				</p>
				<div id="pingc-var-rows" class="pingc-var-rows">
					<?php foreach ( $decoded_vars as $pingc_var ) : ?>
						<?php
						$pingc_v_type  = isset( $pingc_var['type'] ) && '' !== $pingc_var['type'] ? (string) $pingc_var['type'] : 'Option';
						$pingc_v_label = isset( $pingc_var['label'] ) ? (string) $pingc_var['label'] : '';
						$pingc_v_color = isset( $pingc_var['color'] ) && '' !== $pingc_var['color'] ? (string) $pingc_var['color'] : '#16a36a';
						$pingc_v_price = isset( $pingc_var['price'] ) ? (string) $pingc_var['price'] : '';
						?>
						<div class="pingc-var-row">
							<select name="pingc_var_type[]" class="pingc-input pingc-var-type" aria-label="<?php esc_attr_e( 'Variation type', 'pingcommerce-for-whatsapp' ); ?>">
								<?php foreach ( $var_types as $pingc_vt_key => $pingc_vt_lbl ) : ?>
									<option value="<?php echo esc_attr( $pingc_vt_key ); ?>" <?php selected( $pingc_v_type, $pingc_vt_key ); ?>>
										<?php echo esc_html( $pingc_vt_lbl ); ?>
									</option>
								<?php endforeach; ?>
							</select>
							<input type="text" name="pingc_var_label[]" value="<?php echo esc_attr( $pingc_v_label ); ?>" class="pingc-input pingc-var-label" placeholder="<?php esc_attr_e( 'Value (e.g. XL, Red, 1kg)', 'pingcommerce-for-whatsapp' ); ?>" />
							<input type="color" name="pingc_var_color[]" value="<?php echo esc_attr( $pingc_v_color ); ?>" class="pingc-var-color" <?php echo 'Color' !== $pingc_v_type ? 'hidden' : ''; ?> aria-label="<?php esc_attr_e( 'Color swatch', 'pingcommerce-for-whatsapp' ); ?>" />
							<input type="number" step="0.01" min="0" name="pingc_var_price[]" value="<?php echo esc_attr( $pingc_v_price ); ?>" class="pingc-input pingc-var-price" placeholder="<?php esc_attr_e( 'Price (e.g. 650)', 'pingcommerce-for-whatsapp' ); ?>" />
							<button type="button" class="pingc-var-remove" aria-label="<?php esc_attr_e( 'Remove variation', 'pingcommerce-for-whatsapp' ); ?>">&times;</button>
						</div>
					<?php endforeach; ?>
				</div>
				<div>
					<button type="button" id="pingc-add-variation" class="button button-secondary">
						<?php esc_html_e( '+ Add Variation', 'pingcommerce-for-whatsapp' ); ?>
					</button>
				</div>
				<template id="pingc-variation-row-tpl">
					<div class="pingc-var-row">
						<select name="pingc_var_type[]" class="pingc-input pingc-var-type" aria-label="<?php esc_attr_e( 'Variation type', 'pingcommerce-for-whatsapp' ); ?>">
							<?php foreach ( $var_types as $pingc_vt_key => $pingc_vt_lbl ) : ?>
								<option value="<?php echo esc_attr( $pingc_vt_key ); ?>"><?php echo esc_html( $pingc_vt_lbl ); ?></option>
							<?php endforeach; ?>
						</select>
						<input type="text" name="pingc_var_label[]" value="" class="pingc-input pingc-var-label" placeholder="<?php esc_attr_e( 'Value (e.g. XL, Red, 1kg)', 'pingcommerce-for-whatsapp' ); ?>" />
						<input type="color" name="pingc_var_color[]" value="#16a36a" class="pingc-var-color" hidden aria-label="<?php esc_attr_e( 'Color swatch', 'pingcommerce-for-whatsapp' ); ?>" />
						<input type="number" step="0.01" min="0" name="pingc_var_price[]" value="" class="pingc-input pingc-var-price" placeholder="<?php esc_attr_e( 'Price (e.g. 650)', 'pingcommerce-for-whatsapp' ); ?>" />
						<button type="button" class="pingc-var-remove" aria-label="<?php esc_attr_e( 'Remove variation', 'pingcommerce-for-whatsapp' ); ?>">&times;</button>
					</div>
				</template>
			</div>
		</div>
		<?php
	}

	/**
	 * Save product meta safely.
	 *
	 * @param int $post_id Post ID.
	 * @return void
	 */
	public static function save_product_meta( $post_id ) {
		if ( ! isset( $_POST['pingc_product_meta_nonce'] ) ) {
			return;
		}
		$nonce = sanitize_text_field( wp_unslash( $_POST['pingc_product_meta_nonce'] ) );
		if ( ! wp_verify_nonce( $nonce, 'pingc_save_product_meta' ) ) {
			return;
		}
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		$price      = isset( $_POST['pingc_price'] ) ? floatval( wp_unslash( $_POST['pingc_price'] ) ) : 0;
		$sale_price = isset( $_POST['pingc_sale_price'] ) && '' !== $_POST['pingc_sale_price'] ? floatval( wp_unslash( $_POST['pingc_sale_price'] ) ) : '';
		$stock      = isset( $_POST['pingc_stock'] ) ? absint( wp_unslash( $_POST['pingc_stock'] ) ) : 0;
		$sku        = isset( $_POST['pingc_sku'] ) ? sanitize_text_field( wp_unslash( $_POST['pingc_sku'] ) ) : '';
		$gallery    = isset( $_POST['pingc_gallery'] ) ? sanitize_text_field( wp_unslash( $_POST['pingc_gallery'] ) ) : '';

		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$raw_types  = isset( $_POST['pingc_var_type'] ) && is_array( $_POST['pingc_var_type'] ) ? wp_unslash( $_POST['pingc_var_type'] ) : array();
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$raw_labels = isset( $_POST['pingc_var_label'] ) && is_array( $_POST['pingc_var_label'] ) ? wp_unslash( $_POST['pingc_var_label'] ) : array();
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$raw_colors = isset( $_POST['pingc_var_color'] ) && is_array( $_POST['pingc_var_color'] ) ? wp_unslash( $_POST['pingc_var_color'] ) : array();
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$raw_prices = isset( $_POST['pingc_var_price'] ) && is_array( $_POST['pingc_var_price'] ) ? wp_unslash( $_POST['pingc_var_price'] ) : array();

		$active_base    = ( '' !== $sale_price && (float) $sale_price > 0 ) ? max( 0, $sale_price ) : max( 0, $price );
		$sanitized_vars = array();
		foreach ( $raw_labels as $idx => $raw_label ) {
			$label = sanitize_text_field( (string) $raw_label );
			if ( '' === trim( $label ) ) {
				continue;
			}
			$vtype  = isset( $raw_types[ $idx ] ) ? sanitize_text_field( (string) $raw_types[ $idx ] ) : 'Option';
			$vcolor = '';
			if ( 'Color' === $vtype && isset( $raw_colors[ $idx ] ) ) {
				$hex = sanitize_hex_color( (string) $raw_colors[ $idx ] );
				if ( $hex ) {
					$vcolor = $hex;
				}
			}
			$var_price        = isset( $raw_prices[ $idx ] ) && '' !== $raw_prices[ $idx ] ? max( 0, floatval( $raw_prices[ $idx ] ) ) : $active_base;
			$sanitized_vars[] = array(
				'type'  => $vtype,
				'label' => $label,
				'color' => $vcolor,
				'price' => $var_price,
			);
		}

		update_post_meta( $post_id, '_pingc_price', max( 0, $price ) );
		update_post_meta( $post_id, '_pingc_sale_price', '' === $sale_price ? '' : max( 0, $sale_price ) );
		update_post_meta( $post_id, '_pingc_stock', $stock );
		update_post_meta( $post_id, '_pingc_sku', $sku );
		update_post_meta( $post_id, '_pingc_gallery', $gallery );
		if ( ! empty( $sanitized_vars ) ) {
			update_post_meta( $post_id, '_pingc_variations', wp_json_encode( $sanitized_vars ) );
		} else {
			delete_post_meta( $post_id, '_pingc_variations' );
		}
	}

	/**
	 * Customize admin list table columns.
	 *
	 * @param array $columns Existing columns.
	 * @return array
	 */
	public static function product_columns( $columns ) {
		$new = array();
		foreach ( $columns as $key => $label ) {
			$new[ $key ] = $label;
			if ( 'title' === $key ) {
				$new['pingc_price'] = __( 'Price', 'pingcommerce-for-whatsapp' );
				$new['pingc_stock'] = __( 'Stock', 'pingcommerce-for-whatsapp' );
			}
		}
		return $new;
	}

	/**
	 * Render custom column values.
	 *
	 * @param string $column  Column key.
	 * @param int    $post_id Product post ID.
	 * @return void
	 */
	public static function render_product_column( $column, $post_id ) {
		if ( 'pingc_price' === $column ) {
			$price = get_post_meta( $post_id, '_pingc_price', true );
			$sale  = get_post_meta( $post_id, '_pingc_sale_price', true );
			$show  = ( '' !== $sale && (float) $sale > 0 ) ? (float) $sale : (float) $price;
			echo esc_html( pingc_format_price( $show ) );
		} elseif ( 'pingc_stock' === $column ) {
			$stock = (int) get_post_meta( $post_id, '_pingc_stock', true );
			echo esc_html( (string) $stock );
		}
	}
}
