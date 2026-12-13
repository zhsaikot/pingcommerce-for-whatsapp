<?php
/**
 * 1-Click Demo Product Importer.
 *
 * @package PingCommerce
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Seeds 8 realistic sample products for quick testing.
 */
class PingC_Demo_Importer {

	/**
	 * Import 8 sample products if not already imported.
	 *
	 * @return array
	 */
	public static function import() {
		$samples = array(
			array(
				'title'      => 'Chocolate Truffle Cake',
				'category'   => 'Cakes & Bakery',
				'price'      => 1450,
				'sale_price' => 1250,
				'stock'      => 15,
				'sku'        => 'PC-CAKE-01',
				'desc'       => 'Rich Belgian dark chocolate ganache layered over moist sponge.',
				'vars'       => array(
					array( 'label' => '500g', 'price' => 750 ),
					array( 'label' => '1kg', 'price' => 1250 ),
					array( 'label' => '2kg', 'price' => 2350 ),
				),
			),
			array(
				'title'      => 'Dhakai Jamdani Saree',
				'category'   => 'Jamdani & Crafts',
				'price'      => 4500,
				'sale_price' => '',
				'stock'      => 8,
				'sku'        => 'PC-JMD-01',
				'desc'       => 'Handwoven 84-count cotton Jamdani saree crafted by Narayanganj weavers.',
				'vars'       => array(
					array( 'label' => 'Emerald Green', 'price' => 4500 ),
					array( 'label' => 'Crimson Red', 'price' => 4800 ),
				),
			),
			array(
				'title'      => 'Butter Croissant Box (6 pcs)',
				'category'   => 'Cakes & Bakery',
				'price'      => 480,
				'sale_price' => '',
				'stock'      => 24,
				'sku'        => 'PC-BKR-02',
				'desc'       => 'Flaky, golden French-butter croissants baked fresh every morning.',
				'vars'       => array(),
			),
			array(
				'title'      => 'Red Velvet Jar Cake',
				'category'   => 'Cakes & Bakery',
				'price'      => 350,
				'sale_price' => '',
				'stock'      => 20,
				'sku'        => 'PC-CAKE-03',
				'desc'       => 'Velvety cocoa sponge with whipped cream cheese frosting.',
				'vars'       => array(),
			),
			array(
				'title'      => 'Tangail Cotton Panjabi',
				'category'   => 'Jamdani & Crafts',
				'price'      => 1650,
				'sale_price' => 1490,
				'stock'      => 12,
				'sku'        => 'PC-PNJ-01',
				'desc'       => 'Breathable handloom Tangail cotton panjabi with minimalist collar embroidery.',
				'vars'       => array(
					array( 'label' => 'Size M', 'price' => 1490 ),
					array( 'label' => 'Size L', 'price' => 1490 ),
					array( 'label' => 'Size XL', 'price' => 1490 ),
				),
			),
			array(
				'title'      => 'Handmade Nakshi Kantha Throw',
				'category'   => 'Jamdani & Crafts',
				'price'      => 3200,
				'sale_price' => '',
				'stock'      => 6,
				'sku'        => 'PC-NKS-01',
				'desc'       => 'Traditional hand-stitched cotton Nakshi Kantha throw blanket.',
				'vars'       => array(),
			),
			array(
				'title'      => 'Sundarbans Raw Honey (500g)',
				'category'   => 'Organic Pantry',
				'price'      => 680,
				'sale_price' => 620,
				'stock'      => 30,
				'sku'        => 'PC-HNY-01',
				'desc'       => '100% pure, unfiltered mangrove blossom honey.',
				'vars'       => array(
					array( 'label' => '500g Jar', 'price' => 620 ),
					array( 'label' => '1kg Jar', 'price' => 1180 ),
				),
			),
			array(
				'title'      => 'Festive Bakery Gift Hamper',
				'category'   => 'Gift Boxes',
				'price'      => 1950,
				'sale_price' => '',
				'stock'      => 10,
				'sku'        => 'PC-GFT-01',
				'desc'       => 'Curated gift box with brownies, butter cookies, and artisanal tea.',
				'vars'       => array(),
			),
		);

		$created = 0;
		foreach ( $samples as $item ) {
			$existing = get_posts(
				array(
					'post_type'   => 'pingc_product',
					'title'       => $item['title'],
					'post_status' => 'any',
					'numberposts' => 1,
					'fields'      => 'ids',
				)
			);
			if ( ! empty( $existing ) ) {
				continue;
			}

			$post_id = wp_insert_post(
				array(
					'post_type'    => 'pingc_product',
					'post_title'   => $item['title'],
					'post_content' => $item['desc'],
					'post_status'  => 'publish',
				)
			);

			if ( $post_id && ! is_wp_error( $post_id ) ) {
				wp_set_object_terms( $post_id, $item['category'], 'pingc_category' );
				update_post_meta( $post_id, '_pingc_price', $item['price'] );
				update_post_meta( $post_id, '_pingc_sale_price', $item['sale_price'] );
				update_post_meta( $post_id, '_pingc_stock', $item['stock'] );
				update_post_meta( $post_id, '_pingc_sku', $item['sku'] );
				update_post_meta( $post_id, '_pingc_variations', ! empty( $item['vars'] ) ? wp_json_encode( $item['vars'] ) : '' );
				$created++;
			}
		}

		return array(
			'created' => $created,
			/* translators: %d: Number of demo products imported */
			'message' => sprintf( __( 'Imported %d sample products.', 'pingcommerce-for-whatsapp' ), $created ),
		);
	}
}
