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

		register_post_type(
			'pingc_product',
			array(
				'labels'             => $labels,
				'public'             => true,
				'has_archive'        => true,
				'show_in_menu'       => false,
				'show_in_rest'       => true,
				'supports'           => array( 'title', 'editor', 'thumbnail', 'excerpt' ),
				'rewrite'            => array( 'slug' => 'shop-item' ),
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
				'rewrite'           => array( 'slug' => 'shop-category' ),
			)
		);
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
		?>
		<table class="form-table" role="presentation">
			<tr>
				<th><label for="pingc_price"><?php esc_html_e( 'Regular Price', 'pingcommerce-for-whatsapp' ); ?></label></th>
				<td><input type="number" step="0.01" min="0" id="pingc_price" name="pingc_price" value="<?php echo esc_attr( $price ); ?>" class="regular-text" required /></td>
			</tr>
			<tr>
				<th><label for="pingc_sale_price"><?php esc_html_e( 'Sale Price (Optional)', 'pingcommerce-for-whatsapp' ); ?></label></th>
				<td><input type="number" step="0.01" min="0" id="pingc_sale_price" name="pingc_sale_price" value="<?php echo esc_attr( $sale_price ); ?>" class="regular-text" /></td>
			</tr>
			<tr>
				<th><label for="pingc_stock"><?php esc_html_e( 'Stock Quantity', 'pingcommerce-for-whatsapp' ); ?></label></th>
				<td><input type="number" min="0" id="pingc_stock" name="pingc_stock" value="<?php echo esc_attr( $stock ); ?>" class="small-text" /></td>
			</tr>
			<tr>
				<th><label for="pingc_sku"><?php esc_html_e( 'SKU', 'pingcommerce-for-whatsapp' ); ?></label></th>
				<td><input type="text" id="pingc_sku" name="pingc_sku" value="<?php echo esc_attr( $sku ); ?>" class="regular-text" /></td>
			</tr>
			<tr>
				<th><label for="pingc_gallery"><?php esc_html_e( 'Gallery Attachment IDs', 'pingcommerce-for-whatsapp' ); ?></label></th>
				<td>
					<input type="text" id="pingc_gallery" name="pingc_gallery" value="<?php echo esc_attr( $gallery ); ?>" class="regular-text" placeholder="12,15,18" />
					<p class="description"><?php esc_html_e( 'Comma-separated media attachment IDs.', 'pingcommerce-for-whatsapp' ); ?></p>
				</td>
			</tr>
			<tr>
				<th><label for="pingc_variations"><?php esc_html_e( 'Variations (JSON)', 'pingcommerce-for-whatsapp' ); ?></label></th>
				<td>
					<textarea id="pingc_variations" name="pingc_variations" rows="4" class="large-text code" placeholder='[{"label":"500g","price":650},{"label":"1kg","price":1250}]'><?php echo esc_textarea( $variations ); ?></textarea>
					<p class="description"><?php esc_html_e( 'JSON array of {"label":"...", "price":123} for Size, Weight, or Colour.', 'pingcommerce-for-whatsapp' ); ?></p>
				</td>
			</tr>
		</table>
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
		$raw_vars   = isset( $_POST['pingc_variations'] ) ? sanitize_textarea_field( wp_unslash( $_POST['pingc_variations'] ) ) : '';

		$clean_vars = '';
		if ( '' !== $raw_vars ) {
			$decoded = json_decode( $raw_vars, true );
			if ( is_array( $decoded ) ) {
				$sanitized = array();
				foreach ( $decoded as $var ) {
					if ( ! empty( $var['label'] ) ) {
						$sanitized[] = array(
							'label' => sanitize_text_field( $var['label'] ),
							'price' => isset( $var['price'] ) ? floatval( $var['price'] ) : $price,
						);
					}
				}
				$clean_vars = wp_json_encode( $sanitized );
			}
		}

		update_post_meta( $post_id, '_pingc_price', max( 0, $price ) );
		update_post_meta( $post_id, '_pingc_sale_price', '' === $sale_price ? '' : max( 0, $sale_price ) );
		update_post_meta( $post_id, '_pingc_stock', $stock );
		update_post_meta( $post_id, '_pingc_sku', $sku );
		update_post_meta( $post_id, '_pingc_gallery', $gallery );
		update_post_meta( $post_id, '_pingc_variations', $clean_vars );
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
