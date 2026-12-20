<?php
/**
 * Single Product Page Layout (Oraimo-inspired structure, injected via the_content).
 *
 * @package PingCommerce
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$pingc_price      = (float) get_post_meta( $product_id, '_pingc_price', true );
$pingc_sale       = get_post_meta( $product_id, '_pingc_sale_price', true );
$pingc_has_sale   = ( '' !== $pingc_sale && (float) $pingc_sale > 0 && $pingc_price > (float) $pingc_sale );
$pingc_active_prc = $pingc_has_sale ? (float) $pingc_sale : $pingc_price;
$pingc_save_pct   = $pingc_has_sale ? (int) round( ( ( $pingc_price - $pingc_active_prc ) / $pingc_price ) * 100 ) : 0;
$pingc_stock      = (int) get_post_meta( $product_id, '_pingc_stock', true );
$pingc_sku        = get_post_meta( $product_id, '_pingc_sku', true );
$pingc_raw_vars   = get_post_meta( $product_id, '_pingc_variations', true );
$pingc_vars       = $pingc_raw_vars ? json_decode( $pingc_raw_vars, true ) : array();
$pingc_terms      = wp_get_post_terms( $product_id, 'pingc_category', array( 'fields' => 'names' ) );
$pingc_cat_name   = ( ! is_wp_error( $pingc_terms ) && ! empty( $pingc_terms ) ) ? $pingc_terms[0] : '';

$pingc_thumb_url = get_the_post_thumbnail_url( $product_id, 'large' );
$pingc_gal_raw   = get_post_meta( $product_id, '_pingc_gallery', true );
$pingc_gal_ids   = array_filter( array_map( 'absint', explode( ',', (string) $pingc_gal_raw ) ) );
$pingc_gal_urls  = array();
if ( $pingc_thumb_url ) {
	$pingc_gal_urls[] = $pingc_thumb_url;
}
foreach ( $pingc_gal_ids as $pingc_gid ) {
	$pingc_gurl = wp_get_attachment_image_url( $pingc_gid, 'large' );
	if ( $pingc_gurl && ! in_array( $pingc_gurl, $pingc_gal_urls, true ) ) {
		$pingc_gal_urls[] = $pingc_gurl;
	}
}
$pingc_main_img  = ! empty( $pingc_gal_urls ) ? $pingc_gal_urls[0] : '';
$pingc_shop_url  = get_post_type_archive_link( 'pingc_product' );
$pingc_cta_label = ! empty( $settings['card_cta_label'] ) ? $settings['card_cta_label'] : __( 'Add to Cart', 'pingcommerce-for-whatsapp' );

$pingc_init_price = $pingc_active_prc;
$pingc_init_var   = '';
$pingc_var_groups = array();
if ( ! empty( $pingc_vars ) && is_array( $pingc_vars ) ) {
	foreach ( $pingc_vars as $pingc_v ) {
		if ( empty( $pingc_v['label'] ) ) {
			continue;
		}
		$pingc_gtype                        = ! empty( $pingc_v['type'] ) && 'Option' !== $pingc_v['type'] ? (string) $pingc_v['type'] : __( 'Select Option', 'pingcommerce-for-whatsapp' );
		$pingc_var_groups[ $pingc_gtype ][] = $pingc_v;
	}
	$pingc_init_labels = array();
	foreach ( $pingc_var_groups as $pingc_gitems ) {
		if ( ! empty( $pingc_gitems[0]['label'] ) ) {
			$pingc_init_labels[] = (string) $pingc_gitems[0]['label'];
			if ( isset( $pingc_gitems[0]['price'] ) ) {
				$pingc_init_price = (float) $pingc_gitems[0]['price'];
			}
		}
	}
	$pingc_init_var = implode( ' / ', $pingc_init_labels );
}
?>
<div class="pingc-store pingc-single-wrap">
	<nav class="pingc-breadcrumb" aria-label="<?php esc_attr_e( 'Breadcrumb', 'pingcommerce-for-whatsapp' ); ?>">
		<a href="<?php echo esc_url( $pingc_shop_url ); ?>"><?php esc_html_e( 'Shop', 'pingcommerce-for-whatsapp' ); ?></a>
		<span>&raquo;</span>
		<?php if ( '' !== $pingc_cat_name ) : ?>
			<span><?php echo esc_html( $pingc_cat_name ); ?></span>
			<span>&raquo;</span>
		<?php endif; ?>
		<strong><?php echo esc_html( get_the_title( $product_id ) ); ?></strong>
	</nav>

	<div class="pingc-single-box">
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
				<h1 class="pingc-single-title"><?php echo esc_html( get_the_title( $product_id ) ); ?></h1>
				<?php
				if ( ! empty( $settings['enable_reviews'] ) && class_exists( 'PingC_Reviews' ) ) :
					$pingc_rating_sum = PingC_Reviews::get_rating_summary( $product_id );
					if ( $pingc_rating_sum['count'] > 0 ) :
						?>
						<div class="pingc-rating-summary">
							<span class="pingc-stars" aria-hidden="true"><?php echo esc_html( PingC_Reviews::format_stars( $pingc_rating_sum['avg'] ) ); ?></span>
							<strong><?php echo esc_html( number_format( $pingc_rating_sum['avg'], 1 ) ); ?></strong>
							<a href="#pingc-reviews" class="pingc-muted">
								<?php
								/* translators: %d: Number of reviews */
								echo esc_html( sprintf( _n( '(%d review)', '(%d reviews)', $pingc_rating_sum['count'], 'pingcommerce-for-whatsapp' ), $pingc_rating_sum['count'] ) );
								?>
							</a>
						</div>
						<?php
					endif;
				endif;
				?>
				<div class="pingc-single-badges">
					<?php if ( '' !== $pingc_cat_name ) : ?>
						<span class="pingc-card__cat"><?php echo esc_html( $pingc_cat_name ); ?></span>
					<?php endif; ?>
					<?php if ( $pingc_stock > 0 ) : ?>
						<span class="pingc-single-stock is-in"><?php esc_html_e( 'In Stock', 'pingcommerce-for-whatsapp' ); ?></span>
					<?php else : ?>
						<span class="pingc-single-stock is-out"><?php esc_html_e( 'Out of Stock', 'pingcommerce-for-whatsapp' ); ?></span>
					<?php endif; ?>
					<?php if ( '' !== $pingc_sku ) : ?>
						<span class="pingc-muted"><?php esc_html_e( 'SKU:', 'pingcommerce-for-whatsapp' ); ?> <?php echo esc_html( $pingc_sku ); ?></span>
					<?php endif; ?>
				</div>

				<div class="pingc-card__price pingc-card__price--lg">
					<strong id="pingc-single-price"><?php echo esc_html( pingc_format_price( $pingc_init_price ) ); ?></strong>
					<?php if ( $pingc_has_sale ) : ?>
						<del><?php echo esc_html( pingc_format_price( $pingc_price ) ); ?></del>
						<span class="pingc-save-badge">
							<?php
							/* translators: %d: Discount percentage */
							echo esc_html( sprintf( __( 'Save %d%%', 'pingcommerce-for-whatsapp' ), $pingc_save_pct ) );
							?>
						</span>
					<?php endif; ?>
				</div>

				<?php if ( ! empty( $pingc_var_groups ) ) : ?>
					<?php foreach ( $pingc_var_groups as $pingc_gname => $pingc_gitems ) : ?>
						<?php $pingc_is_color = ( 'Color' === $pingc_gname ); ?>
						<div class="pingc-field pingc-attr-group">
							<label class="pingc-attr-label">
								<span><?php echo esc_html( $pingc_gname ); ?></span>
								<?php if ( $pingc_is_color && ! empty( $pingc_gitems[0]['label'] ) ) : ?>
									<strong class="pingc-selected-val"><?php echo esc_html( $pingc_gitems[0]['label'] ); ?></strong>
								<?php endif; ?>
							</label>
							<div class="pingc-var-pills">
								<?php foreach ( $pingc_gitems as $pingc_vidx => $pingc_v ) : ?>
									<?php if ( $pingc_is_color && ! empty( $pingc_v['color'] ) ) : ?>
										<button type="button"
											class="pingc-var-pill pingc-color-swatch <?php echo 0 === $pingc_vidx ? 'is-active' : ''; ?>"
											data-label="<?php echo esc_attr( $pingc_v['label'] ); ?>"
											data-price="<?php echo esc_attr( (string) $pingc_v['price'] ); ?>"
											title="<?php echo esc_attr( $pingc_v['label'] ); ?>"
											aria-label="<?php echo esc_attr( $pingc_v['label'] ); ?>">
											<span class="pingc-color-circle" style="background-color:<?php echo esc_attr( $pingc_v['color'] ); ?>;"></span>
										</button>
									<?php else : ?>
										<button type="button"
											class="pingc-var-pill pingc-size-pill <?php echo 0 === $pingc_vidx ? 'is-active' : ''; ?>"
											data-label="<?php echo esc_attr( $pingc_v['label'] ); ?>"
											data-price="<?php echo esc_attr( (string) $pingc_v['price'] ); ?>">
											<?php echo esc_html( $pingc_v['label'] ); ?>
										</button>
									<?php endif; ?>
								<?php endforeach; ?>
							</div>
						</div>
					<?php endforeach; ?>
				<?php endif; ?>

				<div class="pingc-single-qty-row">
					<span class="pingc-qty-label"><?php esc_html_e( 'Qty', 'pingcommerce-for-whatsapp' ); ?></span>
					<div class="pingc-single-qty">
						<button type="button" id="pingc-qty-minus" aria-label="<?php esc_attr_e( 'Decrease quantity', 'pingcommerce-for-whatsapp' ); ?>">-</button>
						<input type="number" id="pingc-single-qty-val" value="1" min="1" max="<?php echo esc_attr( (string) max( 1, $pingc_stock ) ); ?>" readonly />
						<button type="button" id="pingc-qty-plus" aria-label="<?php esc_attr_e( 'Increase quantity', 'pingcommerce-for-whatsapp' ); ?>">+</button>
					</div>
					<button type="button" id="pingc-open-cart-btn" class="pingc-btn pingc-btn--outline pingc-cart-pill-btn">
						<?php esc_html_e( 'Cart', 'pingcommerce-for-whatsapp' ); ?> (<span id="pingc-cart-count">0</span>)
					</button>
					<?php if ( ! empty( $settings['enable_wishlist'] ) ) : ?>
						<button type="button"
							class="pingc-btn pingc-btn--outline pingc-wishlist-btn pingc-js-wishlist-toggle"
							aria-label="<?php esc_attr_e( 'Save to wishlist', 'pingcommerce-for-whatsapp' ); ?>"
							data-id="<?php echo esc_attr( (string) $product_id ); ?>"
							data-title="<?php echo esc_attr( get_the_title( $product_id ) ); ?>"
							data-price="<?php echo esc_attr( (string) $pingc_init_price ); ?>"
							data-url="<?php echo esc_url( get_permalink( $product_id ) ); ?>"
							data-thumb="<?php echo esc_url( $pingc_main_img ); ?>">
							<span aria-hidden="true">&#9825;</span> <?php esc_html_e( 'Save', 'pingcommerce-for-whatsapp' ); ?>
						</button>
					<?php endif; ?>
				</div>

				<div class="pingc-single-cta-row">
					<?php if ( $pingc_stock > 0 ) : ?>
						<button type="button"
							class="pingc-btn pingc-btn--outline pingc-single-add"
							data-id="<?php echo esc_attr( (string) $product_id ); ?>"
							data-title="<?php echo esc_attr( get_the_title( $product_id ) ); ?>"
							data-price="<?php echo esc_attr( (string) $pingc_init_price ); ?>"
							data-var="<?php echo esc_attr( $pingc_init_var ); ?>"
							data-thumb="<?php echo esc_url( $pingc_main_img ); ?>">
							<?php echo esc_html( $pingc_cta_label ); ?>
						</button>
						<button type="button"
							class="pingc-btn pingc-btn--primary pingc-single-buy"
							data-id="<?php echo esc_attr( (string) $product_id ); ?>"
							data-title="<?php echo esc_attr( get_the_title( $product_id ) ); ?>"
							data-price="<?php echo esc_attr( (string) $pingc_init_price ); ?>"
							data-var="<?php echo esc_attr( $pingc_init_var ); ?>"
							data-thumb="<?php echo esc_url( $pingc_main_img ); ?>">
							<?php esc_html_e( 'Buy Now on WhatsApp', 'pingcommerce-for-whatsapp' ); ?>
						</button>
					<?php else : ?>
						<button type="button" class="pingc-btn pingc-btn--disabled pingc-btn--full" disabled>
							<?php esc_html_e( 'Out of Stock', 'pingcommerce-for-whatsapp' ); ?>
						</button>
					<?php endif; ?>
				</div>

				<div class="pingc-trust-box">
					<div class="pingc-trust-item">
						<strong><?php esc_html_e( 'Secure Payment', 'pingcommerce-for-whatsapp' ); ?></strong>
						<span><?php esc_html_e( 'COD, bKash & Nagad', 'pingcommerce-for-whatsapp' ); ?></span>
					</div>
					<div class="pingc-trust-item">
						<strong><?php esc_html_e( 'Fast Delivery', 'pingcommerce-for-whatsapp' ); ?></strong>
						<span><?php esc_html_e( 'All over Bangladesh', 'pingcommerce-for-whatsapp' ); ?></span>
					</div>
					<div class="pingc-trust-item">
						<strong><?php esc_html_e( 'Direct Support', 'pingcommerce-for-whatsapp' ); ?></strong>
						<span><?php esc_html_e( 'Instant WhatsApp chat', 'pingcommerce-for-whatsapp' ); ?></span>
					</div>
				</div>
			</div>
		</div>
	</div>

	<?php if ( ! empty( $product_desc ) ) : ?>
		<section class="pingc-single-desc-card">
			<h3><?php esc_html_e( 'Product Description', 'pingcommerce-for-whatsapp' ); ?></h3>
			<div class="pingc-single-desc-body">
				<?php echo wp_kses_post( $product_desc ); ?>
			</div>
		</section>
	<?php endif; ?>

	<?php if ( ! empty( $settings['enable_reviews'] ) && class_exists( 'PingC_Reviews' ) ) : ?>
		<?php
		$pingc_reviews_list = PingC_Reviews::get_approved_reviews( $product_id );
		$pingc_rsum         = PingC_Reviews::get_rating_summary( $product_id );
		?>
		<section id="pingc-reviews" class="pingc-single-desc-card pingc-reviews-sec">
			<div class="pingc-reviews-head">
				<h3>
					<?php esc_html_e( 'Customer Reviews', 'pingcommerce-for-whatsapp' ); ?>
					<?php if ( $pingc_rsum['count'] > 0 ) : ?>
						<span class="pingc-stars"><?php echo esc_html( PingC_Reviews::format_stars( $pingc_rsum['avg'] ) ); ?></span>
						<span class="pingc-muted"><?php echo esc_html( number_format( $pingc_rsum['avg'], 1 ) . ' (' . $pingc_rsum['count'] . ')' ); ?></span>
					<?php endif; ?>
				</h3>
			</div>

			<?php if ( ! empty( $pingc_reviews_list ) ) : ?>
				<div class="pingc-reviews-list">
					<?php foreach ( $pingc_reviews_list as $pingc_rev ) : ?>
						<article class="pingc-review-card">
							<div class="pingc-review-card__top">
								<strong><?php echo esc_html( $pingc_rev['author'] ); ?></strong>
								<?php if ( $pingc_rev['verified'] ) : ?>
									<span class="pingc-verified-badge">&#10003; <?php esc_html_e( 'Verified Buyer', 'pingcommerce-for-whatsapp' ); ?></span>
								<?php endif; ?>
								<span class="pingc-muted pingc-review-date"><?php echo esc_html( $pingc_rev['date'] ); ?></span>
							</div>
							<div class="pingc-stars"><?php echo esc_html( PingC_Reviews::format_stars( $pingc_rev['rating'] ) ); ?></div>
							<p class="pingc-review-card__body"><?php echo esc_html( $pingc_rev['content'] ); ?></p>
							<?php if ( ! empty( $pingc_rev['images'] ) ) : ?>
								<div class="pingc-review-photos">
									<?php foreach ( $pingc_rev['images'] as $pingc_rimg ) : ?>
										<a href="<?php echo esc_url( $pingc_rimg['full'] ); ?>" target="_blank" rel="noopener">
											<img src="<?php echo esc_url( $pingc_rimg['thumb'] ); ?>" alt="" loading="lazy" />
										</a>
									<?php endforeach; ?>
								</div>
							<?php endif; ?>
							<?php if ( ! empty( $pingc_rev['replies'] ) ) : ?>
								<div class="pingc-review-replies">
									<?php foreach ( $pingc_rev['replies'] as $pingc_rep ) : ?>
										<div class="pingc-review-reply">
											<div class="pingc-review-reply__top">
												<span class="pingc-reply-arrow" aria-hidden="true">&#8627;</span>
												<strong><?php echo esc_html( $pingc_rep['author'] ); ?></strong>
												<?php if ( $pingc_rep['is_admin'] ) : ?>
													<span class="pingc-reply-badge"><?php esc_html_e( 'Store Reply', 'pingcommerce-for-whatsapp' ); ?></span>
												<?php else : ?>
													<span class="pingc-reply-badge is-user"><?php esc_html_e( 'Reply', 'pingcommerce-for-whatsapp' ); ?></span>
												<?php endif; ?>
												<span class="pingc-muted pingc-review-date"><?php echo esc_html( $pingc_rep['date'] ); ?></span>
											</div>
											<p class="pingc-review-reply__body"><?php echo esc_html( $pingc_rep['content'] ); ?></p>
										</div>
									<?php endforeach; ?>
								</div>
							<?php endif; ?>
						</article>
					<?php endforeach; ?>
				</div>
			<?php else : ?>
				<p class="pingc-muted"><?php esc_html_e( 'No reviews yet. Be the first to review this product!', 'pingcommerce-for-whatsapp' ); ?></p>
			<?php endif; ?>

			<form class="pingc-review-form pingc-js-review-form" data-product-id="<?php echo esc_attr( (string) $product_id ); ?>">
				<h4><?php esc_html_e( 'Write a Review', 'pingcommerce-for-whatsapp' ); ?></h4>
				<div class="pingc-star-picker" role="radiogroup" aria-label="<?php esc_attr_e( 'Rating', 'pingcommerce-for-whatsapp' ); ?>">
					<?php for ( $pingc_s = 1; $pingc_s <= 5; $pingc_s++ ) : ?>
						<button type="button" class="pingc-star-btn <?php echo $pingc_s <= 5 ? 'is-active' : ''; ?>" data-rating="<?php echo esc_attr( (string) $pingc_s ); ?>" aria-label="<?php echo esc_attr( (string) $pingc_s ); ?>">&#9733;</button>
					<?php endfor; ?>
					<input type="hidden" name="rating" value="5" />
				</div>
				<div class="pingc-review-row">
					<input type="text" name="author_name" class="pingc-input" placeholder="<?php esc_attr_e( 'Your Name *', 'pingcommerce-for-whatsapp' ); ?>" required />
					<input type="text" name="phone" class="pingc-input" placeholder="<?php esc_attr_e( 'Order Phone (for Verified Buyer badge)', 'pingcommerce-for-whatsapp' ); ?>" />
				</div>
				<textarea name="comment" rows="3" class="pingc-input" placeholder="<?php esc_attr_e( 'Share your experience with this product... *', 'pingcommerce-for-whatsapp' ); ?>" required></textarea>
				<div class="pingc-review-upload">
					<label class="pingc-review-upload__label">
						<span><?php esc_html_e( 'Attach Photos (optional, up to 3, max 2MB each)', 'pingcommerce-for-whatsapp' ); ?></span>
						<input type="file" name="review_images[]" class="pingc-js-review-files" accept="image/jpeg,image/png,image/webp" multiple />
					</label>
					<div class="pingc-review-previews" hidden></div>
				</div>
				<div style="display:none;" aria-hidden="true">
					<input type="text" name="pingc_hp_website" tabindex="-1" autocomplete="off" />
				</div>
				<button type="submit" class="pingc-btn pingc-btn--primary"><?php esc_html_e( 'Submit Review', 'pingcommerce-for-whatsapp' ); ?></button>
				<p class="pingc-review-msg" hidden></p>
			</form>
		</section>
	<?php endif; ?>

	<?php if ( ! empty( $related_products ) ) : ?>
		<section class="pingc-related-sec">
			<h3><?php esc_html_e( 'You May Also Like', 'pingcommerce-for-whatsapp' ); ?></h3>
			<div class="pingc-related-grid">
				<?php
				foreach ( $related_products as $pingc_rel ) :
					$pingc_rid   = $pingc_rel->ID;
					$pingc_rp    = (float) get_post_meta( $pingc_rid, '_pingc_price', true );
					$pingc_rs    = get_post_meta( $pingc_rid, '_pingc_sale_price', true );
					$pingc_rprc  = ( '' !== $pingc_rs && (float) $pingc_rs > 0 ) ? (float) $pingc_rs : $pingc_rp;
					$pingc_rimg  = get_the_post_thumbnail_url( $pingc_rid, 'medium' );
					?>
					<article class="pingc-card">
						<a href="<?php echo esc_url( get_permalink( $pingc_rid ) ); ?>" class="pingc-card__media">
							<?php if ( $pingc_rimg ) : ?>
								<img src="<?php echo esc_url( $pingc_rimg ); ?>" alt="<?php echo esc_attr( $pingc_rel->post_title ); ?>" loading="lazy" />
							<?php else : ?>
								<div class="pingc-card__placeholder"><?php echo esc_html( mb_substr( $pingc_rel->post_title, 0, 1 ) ); ?></div>
							<?php endif; ?>
						</a>
						<div class="pingc-card__body">
							<h4 class="pingc-card__title">
								<a href="<?php echo esc_url( get_permalink( $pingc_rid ) ); ?>"><?php echo esc_html( $pingc_rel->post_title ); ?></a>
							</h4>
							<div class="pingc-card__price">
								<strong><?php echo esc_html( pingc_format_price( $pingc_rprc ) ); ?></strong>
							</div>
						</div>
					</article>
				<?php endforeach; ?>
			</div>
		</section>
	<?php endif; ?>
</div>
