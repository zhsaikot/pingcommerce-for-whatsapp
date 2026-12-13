<?php
/**
 * Single Product Purchase Box (Injected via the_content).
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
?>
<div class="pingc-store pingc-single-box">
	<div class="pingc-single-box__top">
		<div>
			<div class="pingc-card__price pingc-card__price--lg">
				<strong><?php echo esc_html( pingc_format_price( $pingc_active_prc ) ); ?></strong>
				<?php if ( '' !== $pingc_sale && (float) $pingc_sale > 0 && $pingc_price > (float) $pingc_sale ) : ?>
					<del><?php echo esc_html( pingc_format_price( $pingc_price ) ); ?></del>
				<?php endif; ?>
			</div>
			<?php if ( '' !== $pingc_sku ) : ?>
				<p class="pingc-muted"><?php esc_html_e( 'SKU:', 'pingcommerce-for-whatsapp' ); ?> <?php echo esc_html( $pingc_sku ); ?></p>
			<?php endif; ?>
		</div>
		<button type="button" id="pingc-open-cart-btn" class="pingc-btn pingc-btn--outline">
			<?php esc_html_e( 'Cart', 'pingcommerce-for-whatsapp' ); ?> (<span id="pingc-cart-count">0</span>)
		</button>
	</div>

	<div class="pingc-single-box__actions">
		<?php if ( ! empty( $pingc_vars ) && is_array( $pingc_vars ) ) : ?>
			<select class="pingc-input pingc-var-select" aria-label="<?php esc_attr_e( 'Select variation', 'pingcommerce-for-whatsapp' ); ?>">
				<?php foreach ( $pingc_vars as $pingc_v ) : ?>
					<option value="<?php echo esc_attr( $pingc_v['label'] ); ?>" data-price="<?php echo esc_attr( (string) $pingc_v['price'] ); ?>">
						<?php echo esc_html( $pingc_v['label'] . ' — ' . pingc_format_price( $pingc_v['price'] ) ); ?>
					</option>
				<?php endforeach; ?>
			</select>
		<?php endif; ?>

		<?php if ( $pingc_stock > 0 ) : ?>
			<button type="button"
				class="pingc-btn pingc-btn--primary pingc-add-to-cart"
				data-id="<?php echo esc_attr( (string) $product_id ); ?>"
				data-title="<?php echo esc_attr( get_the_title( $product_id ) ); ?>"
				data-price="<?php echo esc_attr( (string) $pingc_active_prc ); ?>">
				<?php esc_html_e( 'Add to Cart', 'pingcommerce-for-whatsapp' ); ?>
			</button>
		<?php else : ?>
			<button type="button" class="pingc-btn pingc-btn--disabled" disabled>
				<?php esc_html_e( 'Out of Stock', 'pingcommerce-for-whatsapp' ); ?>
			</button>
		<?php endif; ?>
	</div>
</div>
