<?php
/**
 * Single Product Purchase Box & Gallery (Injected via the_content).
 *
 * @package PingCommerce
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$pingc_price      = (float) get_post_meta( $product_id, '_pingc_price', true );
$pingc_sale       = get_post_meta( $product_id, '_pingc_sale_price', true );
$pingc_active_prc = ( '' !== $pingc_sale && (float) $pingc_sale > 0 ) ? (float) $pingc_sale : $pingc_price;
$pingc_stock      = (int) get_post_meta( $product_id, '_pingc_stock', true );
$pingc_sku        = get_post_meta( $product_id, '_pingc_sku', true );
$pingc_raw_vars   = get_post_meta( $product_id, '_pingc_variations', true );
$pingc_vars       = $pingc_raw_vars ? json_decode( $pingc_raw_vars, true ) : array();
$pingc_terms      = wp_get_post_terms( $product_id, 'pingc_category', array( 'fields' => 'names' ) );
$pingc_cat_name   = ( ! is_wp_error( $pingc_terms ) && ! empty( $pingc_terms ) ) ? $pingc_terms[0] : '';

$pingc_thumb_url  = get_the_post_thumbnail_url( $product_id, 'large' );
$pingc_gal_raw    = get_post_meta( $product_id, '_pingc_gallery', true );
$pingc_gal_ids    = array_filter( array_map( 'absint', explode( ',', (string) $pingc_gal_raw ) ) );
$pingc_gal_urls   = array();
if ( $pingc_thumb_url ) {
	$pingc_gal_urls[] = $pingc_thumb_url;
}
foreach ( $pingc_gal_ids as $pingc_gid ) {
	$pingc_gurl = wp_get_attachment_image_url( $pingc_gid, 'large' );
	if ( $pingc_gurl && ! in_array( $pingc_gurl, $pingc_gal_urls, true ) ) {
		$pingc_gal_urls[] = $pingc_gurl;
	}
}
$pingc_main_img = ! empty( $pingc_gal_urls ) ? $pingc_gal_urls[0] : '';
?>
<div class="pingc-store pingc-single-box">
	<div class="pingc-single-grid">
		<div class="pingc-single-media">
			<div class="pingc-single-stage">
				<?php if ( $pingc_main_img ) : ?>
					<img id="pingc-main-img" src="<?php echo esc_url( $pingc_main_img ); ?>" alt="<?php echo esc_attr( get_the_title( $product_id ) ); ?>" />
				<?php else : ?>
					<div class="pingc-card__placeholder"><?php echo esc_html( mb_substr( get_the_title( $product_id ), 0, 1 ) ); ?></div>
				<?php endif; ?>
			</div>
			<?php if ( count( $pingc_gal_urls ) > 1 ) : ?>
				<div class="pingc-single-thumbs">
					<?php foreach ( $pingc_gal_urls as $pingc_idx => $pingc_url ) : ?>
						<button type="button" class="pingc-single-thumb <?php echo 0 === $pingc_idx ? 'is-active' : ''; ?>" data-src="<?php echo esc_url( $pingc_url ); ?>">
							<img src="<?php echo esc_url( $pingc_url ); ?>" alt="" />
						</button>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
		</div>

		<div class="pingc-single-info">
			<div class="pingc-single-badges">
				<?php if ( '' !== $pingc_cat_name ) : ?>
					<span class="pingc-card__cat"><?php echo esc_html( $pingc_cat_name ); ?></span>
				<?php endif; ?>
				<?php if ( $pingc_stock > 0 ) : ?>
					<span class="pingc-single-stock is-in"><?php esc_html_e( 'In Stock', 'pingcommerce-for-whatsapp' ); ?></span>
				<?php else : ?>
					<span class="pingc-single-stock is-out"><?php esc_html_e( 'Out of Stock', 'pingcommerce-for-whatsapp' ); ?></span>
				<?php endif; ?>
			</div>

			<div class="pingc-card__price pingc-card__price--lg">
				<strong><?php echo esc_html( pingc_format_price( $pingc_active_prc ) ); ?></strong>
				<?php if ( '' !== $pingc_sale && (float) $pingc_sale > 0 && $pingc_price > (float) $pingc_sale ) : ?>
					<del><?php echo esc_html( pingc_format_price( $pingc_price ) ); ?></del>
				<?php endif; ?>
			</div>

			<?php if ( '' !== $pingc_sku ) : ?>
				<p class="pingc-muted"><?php esc_html_e( 'SKU:', 'pingcommerce-for-whatsapp' ); ?> <?php echo esc_html( $pingc_sku ); ?></p>
			<?php endif; ?>

			<?php if ( ! empty( $pingc_vars ) && is_array( $pingc_vars ) ) : ?>
				<div class="pingc-field">
					<label for="pingc-single-var"><?php esc_html_e( 'Select Option', 'pingcommerce-for-whatsapp' ); ?></label>
					<select id="pingc-single-var" class="pingc-input pingc-var-select">
						<?php foreach ( $pingc_vars as $pingc_v ) : ?>
							<option value="<?php echo esc_attr( $pingc_v['label'] ); ?>" data-price="<?php echo esc_attr( (string) $pingc_v['price'] ); ?>">
								<?php echo esc_html( $pingc_v['label'] . ' — ' . pingc_format_price( $pingc_v['price'] ) ); ?>
							</option>
						<?php endforeach; ?>
					</select>
				</div>
			<?php endif; ?>

			<div class="pingc-single-box__actions">
				<?php if ( $pingc_stock > 0 ) : ?>
					<button type="button"
						class="pingc-btn pingc-btn--primary pingc-add-to-cart"
						data-id="<?php echo esc_attr( (string) $product_id ); ?>"
						data-title="<?php echo esc_attr( get_the_title( $product_id ) ); ?>"
						data-price="<?php echo esc_attr( (string) $pingc_active_prc ); ?>">
						<?php echo esc_html( ! empty( $settings['card_cta_label'] ) ? $settings['card_cta_label'] : __( 'Add to Cart', 'pingcommerce-for-whatsapp' ) ); ?>
					</button>
				<?php else : ?>
					<button type="button" class="pingc-btn pingc-btn--disabled" disabled>
						<?php esc_html_e( 'Out of Stock', 'pingcommerce-for-whatsapp' ); ?>
					</button>
				<?php endif; ?>

				<button type="button" id="pingc-open-cart-btn" class="pingc-btn pingc-btn--outline">
					<?php esc_html_e( 'Cart', 'pingcommerce-for-whatsapp' ); ?> (<span id="pingc-cart-count">0</span>)
				</button>
			</div>
		</div>
	</div>
</div>
