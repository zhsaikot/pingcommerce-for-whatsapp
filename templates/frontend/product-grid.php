<?php
/**
 * Storefront Product Grid Template.
 *
 * @package PingCommerce
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="pingc-store">
	<?php if ( ! $is_open ) : ?>
		<div class="pingc-hours-banner">
			<?php echo esc_html( $settings['shop_closed_notice'] ); ?>
		</div>
	<?php endif; ?>

	<div class="pingc-store-bar">
		<div class="pingc-store-bar__cats">
			<button type="button" class="pingc-cat-pill is-active" data-cat="all"><?php esc_html_e( 'All', 'pingcommerce-for-whatsapp' ); ?></button>
			<?php if ( ! is_wp_error( $categories ) && ! empty( $categories ) ) : ?>
				<?php foreach ( $categories as $pingc_cat ) : ?>
					<button type="button" class="pingc-cat-pill" data-cat="<?php echo esc_attr( $pingc_cat->slug ); ?>">
						<?php echo esc_html( $pingc_cat->name ); ?>
					</button>
				<?php endforeach; ?>
			<?php endif; ?>
		</div>

		<div class="pingc-store-bar__controls">
			<div class="pingc-search-wrap" data-limit="6">
				<input type="search" id="pingc-store-search" class="pingc-input <?php echo ! empty( $settings['enable_live_search'] ) ? 'pingc-js-live-search' : ''; ?>" placeholder="<?php esc_attr_e( 'Search products...', 'pingcommerce-for-whatsapp' ); ?>" autocomplete="off" />
				<?php if ( ! empty( $settings['enable_live_search'] ) ) : ?>
					<div class="pingc-search-dropdown" hidden></div>
				<?php endif; ?>
			</div>
			<select id="pingc-store-sort" class="pingc-input">
				<option value="default"><?php esc_html_e( 'Sort: Default', 'pingcommerce-for-whatsapp' ); ?></option>
				<option value="price-asc"><?php esc_html_e( 'Price: Low to High', 'pingcommerce-for-whatsapp' ); ?></option>
				<option value="price-desc"><?php esc_html_e( 'Price: High to Low', 'pingcommerce-for-whatsapp' ); ?></option>
			</select>
			<?php if ( ! empty( $settings['enable_wishlist'] ) ) : ?>
				<button type="button" class="pingc-btn pingc-btn--outline pingc-js-open-wishlist" aria-label="<?php esc_attr_e( 'Saved Items', 'pingcommerce-for-whatsapp' ); ?>">
					&#9825; (<span class="pingc-wishlist-count">0</span>)
				</button>
			<?php endif; ?>
			<button type="button" id="pingc-open-cart-btn" class="pingc-btn pingc-btn--primary">
				<?php esc_html_e( 'Cart', 'pingcommerce-for-whatsapp' ); ?> (<span id="pingc-cart-count">0</span>)
			</button>
		</div>
	</div>

	<div class="pingc-grid" id="pingc-product-grid">
		<?php if ( empty( $products ) ) : ?>
			<p class="pingc-muted"><?php esc_html_e( 'No products found.', 'pingcommerce-for-whatsapp' ); ?></p>
		<?php else : ?>
			<?php
			foreach ( $products as $pingc_p ) :
				$pingc_pid        = $pingc_p->ID;
				$pingc_bp         = PingC_Pricing_Service::get_product_base_pricing( $pingc_pid );
				$pingc_price      = $pingc_bp['regular'];
				$pingc_has_sale   = $pingc_bp['has_sale'];
				$pingc_active_prc = $pingc_bp['active'];
				$pingc_stock      = (int) get_post_meta( $pingc_pid, '_pingc_stock', true );
				$pingc_dsel       = PingC_Pricing_Service::get_default_selection( $pingc_pid );
				$pingc_has_vars   = ! empty( $pingc_dsel['groups'] );
				$pingc_multi_var  = count( $pingc_dsel['groups'] ) > 1;
				$pingc_raw_vars   = get_post_meta( $pingc_pid, '_pingc_variations', true );
				$pingc_vars       = $pingc_raw_vars ? json_decode( $pingc_raw_vars, true ) : array();
				$pingc_terms      = wp_get_post_terms( $pingc_pid, 'pingc_category', array( 'fields' => 'all' ) );
				$pingc_cat_slugs  = ! is_wp_error( $pingc_terms ) ? implode( ',', wp_list_pluck( $pingc_terms, 'slug' ) ) : '';
				$pingc_cat_name   = ( ! is_wp_error( $pingc_terms ) && ! empty( $pingc_terms ) ) ? $pingc_terms[0]->name : '';
				$pingc_thumb      = get_the_post_thumbnail_url( $pingc_pid, 'medium' );
				$pingc_cta_label  = ! empty( $settings['card_cta_label'] ) ? $settings['card_cta_label'] : __( 'Add to Cart', 'pingcommerce-for-whatsapp' );
				$pingc_excerpt    = wp_trim_words( wp_strip_all_tags( $pingc_p->post_excerpt ? $pingc_p->post_excerpt : $pingc_p->post_content ), 12 );
				?>
				<article class="pingc-card" data-title="<?php echo esc_attr( strtolower( $pingc_p->post_title ) ); ?>" data-cats="<?php echo esc_attr( $pingc_cat_slugs ); ?>" data-price="<?php echo esc_attr( (string) $pingc_active_prc ); ?>">
					<div class="pingc-card__media-wrap">
						<a href="<?php echo esc_url( get_permalink( $pingc_pid ) ); ?>" class="pingc-card__media">
							<?php if ( $pingc_thumb ) : ?>
								<img src="<?php echo esc_url( $pingc_thumb ); ?>" alt="<?php echo esc_attr( $pingc_p->post_title ); ?>" loading="lazy" />
							<?php else : ?>
								<div class="pingc-card__placeholder"><?php echo esc_html( mb_substr( $pingc_p->post_title, 0, 1 ) ); ?></div>
							<?php endif; ?>
							<?php if ( ! empty( $settings['card_show_stock'] ) && $pingc_stock <= 0 ) : ?>
								<span class="pingc-stock-badge is-out"><?php esc_html_e( 'Out of Stock', 'pingcommerce-for-whatsapp' ); ?></span>
							<?php endif; ?>
						</a>
						<?php if ( ! empty( $settings['enable_wishlist'] ) ) : ?>
							<button type="button"
								class="pingc-wishlist-btn pingc-wishlist-btn--card pingc-js-wishlist-toggle"
								aria-label="<?php esc_attr_e( 'Save to wishlist', 'pingcommerce-for-whatsapp' ); ?>"
								data-id="<?php echo esc_attr( (string) $pingc_pid ); ?>"
								data-title="<?php echo esc_attr( $pingc_p->post_title ); ?>"
								data-price="<?php echo esc_attr( (string) $pingc_active_prc ); ?>"
								data-url="<?php echo esc_url( get_permalink( $pingc_pid ) ); ?>"
								data-thumb="<?php echo esc_url( $pingc_thumb ? $pingc_thumb : '' ); ?>"
								data-has-vars="<?php echo $pingc_has_vars ? '1' : '0'; ?>">
								<span aria-hidden="true">&#9825;</span>
							</button>
						<?php endif; ?>
					</div>

					<div class="pingc-card__body">
						<?php if ( ! empty( $settings['card_show_category'] ) && '' !== $pingc_cat_name ) : ?>
							<span class="pingc-card__cat"><?php echo esc_html( $pingc_cat_name ); ?></span>
						<?php endif; ?>
						<h3 class="pingc-card__title">
							<a href="<?php echo esc_url( get_permalink( $pingc_pid ) ); ?>"><?php echo esc_html( $pingc_p->post_title ); ?></a>
						</h3>
						<?php if ( ! empty( $settings['card_show_excerpt'] ) && '' !== $pingc_excerpt ) : ?>
							<p class="pingc-card__excerpt"><?php echo esc_html( $pingc_excerpt ); ?></p>
						<?php endif; ?>
						<div class="pingc-card__price">
							<strong><?php echo esc_html( pingc_format_price( $pingc_has_vars ? $pingc_dsel['price'] : $pingc_active_prc ) ); ?></strong>
							<?php if ( ! $pingc_has_vars && $pingc_has_sale ) : ?>
								<del><?php echo esc_html( pingc_format_price( $pingc_price ) ); ?></del>
							<?php endif; ?>
						</div>

						<?php if ( $pingc_multi_var ) : ?>
							<a href="<?php echo esc_url( get_permalink( $pingc_pid ) ); ?>" class="pingc-btn pingc-btn--outline">
								<?php esc_html_e( 'Select Options', 'pingcommerce-for-whatsapp' ); ?>
							</a>
						<?php else : ?>
							<?php if ( ! empty( $pingc_vars ) && is_array( $pingc_vars ) ) : ?>
								<select class="pingc-input pingc-var-select" aria-label="<?php esc_attr_e( 'Select variation', 'pingcommerce-for-whatsapp' ); ?>">
									<?php foreach ( $pingc_vars as $pingc_v ) : ?>
										<?php if ( empty( $pingc_v['label'] ) ) { continue; } ?>
										<option value="<?php echo esc_attr( $pingc_v['label'] ); ?>" data-price="<?php echo esc_attr( (string) $pingc_v['price'] ); ?>">
											<?php echo esc_html( $pingc_v['label'] . ' — ' . pingc_format_price( $pingc_v['price'] ) ); ?>
										</option>
									<?php endforeach; ?>
								</select>
							<?php endif; ?>

							<?php if ( $pingc_stock > 0 ) : ?>
								<button type="button"
									class="pingc-btn pingc-btn--primary pingc-add-to-cart"
									data-id="<?php echo esc_attr( (string) $pingc_pid ); ?>"
									data-title="<?php echo esc_attr( $pingc_p->post_title ); ?>"
									data-price="<?php echo esc_attr( (string) ( $pingc_has_vars ? $pingc_dsel['price'] : $pingc_active_prc ) ); ?>"
									data-var="<?php echo esc_attr( $pingc_dsel['label'] ); ?>"
									data-thumb="<?php echo esc_url( $pingc_thumb ? $pingc_thumb : '' ); ?>">
									<?php echo esc_html( $pingc_cta_label ); ?>
								</button>
							<?php else : ?>
								<button type="button" class="pingc-btn pingc-btn--disabled" disabled>
									<?php esc_html_e( 'Out of Stock', 'pingcommerce-for-whatsapp' ); ?>
								</button>
							<?php endif; ?>
						<?php endif; ?>
					</div>
				</article>
			<?php endforeach; ?>
		<?php endif; ?>
	</div>
</div>
