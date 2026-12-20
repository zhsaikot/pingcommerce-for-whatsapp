<?php
/**
 * Elementor Widget: Product Reviews & Rating Summary.
 *
 * @package PingCommerce
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Renders either the full Reviews section + form (Single) or compact star rating (Loop Card).
 */
class PingC_Widget_Product_Reviews extends PingC_Elementor_Widget_Base {

	/**
	 * Widget slug.
	 *
	 * @return string
	 */
	public function get_name() {
		return 'pingc_product_reviews';
	}

	/**
	 * Widget title.
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'Product Reviews & Ratings', 'pingcommerce-for-whatsapp' );
	}

	/**
	 * Widget icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-rating';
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
				'label' => __( 'Display Mode', 'pingcommerce-for-whatsapp' ),
			)
		);

		$this->add_control(
			'mode',
			array(
				'label'   => __( 'Mode', 'pingcommerce-for-whatsapp' ),
				'type'    => \Elementor\Controls_Manager::SELECT,
				'default' => 'full',
				'options' => array(
					'full'    => __( 'Full Reviews & Submit Form (Single Product)', 'pingcommerce-for-whatsapp' ),
					'summary' => __( 'Star Summary Only (Loop Card / Header)', 'pingcommerce-for-whatsapp' ),
				),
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
		$product_id = $this->get_product_id();
		if ( ! $product_id || ! class_exists( 'PingC_Reviews' ) ) {
			return;
		}
		$this->enqueue_assets();
		$settings = $this->get_settings_for_display();
		$mode     = $settings['mode'] ?? 'full';
		$sum      = PingC_Reviews::get_rating_summary( $product_id );

		if ( 'summary' === $mode ) {
			if ( $sum['count'] <= 0 ) {
				return;
			}
			?>
			<div class="pingc-store">
				<div class="pingc-rating-summary">
					<span class="pingc-stars" aria-hidden="true"><?php echo esc_html( PingC_Reviews::format_stars( $sum['avg'] ) ); ?></span>
					<strong><?php echo esc_html( number_format( $sum['avg'], 1 ) ); ?></strong>
					<span class="pingc-muted">(<?php echo esc_html( (string) $sum['count'] ); ?>)</span>
				</div>
			</div>
			<?php
			return;
		}

		$reviews = PingC_Reviews::get_approved_reviews( $product_id );
		?>
		<div class="pingc-store">
			<section class="pingc-single-desc-card pingc-reviews-sec">
				<div class="pingc-reviews-head">
					<h3>
						<?php esc_html_e( 'Customer Reviews', 'pingcommerce-for-whatsapp' ); ?>
						<?php if ( $sum['count'] > 0 ) : ?>
							<span class="pingc-stars"><?php echo esc_html( PingC_Reviews::format_stars( $sum['avg'] ) ); ?></span>
							<span class="pingc-muted"><?php echo esc_html( number_format( $sum['avg'], 1 ) . ' (' . $sum['count'] . ')' ); ?></span>
						<?php endif; ?>
					</h3>
				</div>
				<?php if ( ! empty( $reviews ) ) : ?>
					<div class="pingc-reviews-list">
						<?php foreach ( $reviews as $rev ) : ?>
							<article class="pingc-review-card">
								<div class="pingc-review-card__top">
									<strong><?php echo esc_html( $rev['author'] ); ?></strong>
									<?php if ( $rev['verified'] ) : ?>
										<span class="pingc-verified-badge">&#10003; <?php esc_html_e( 'Verified Buyer', 'pingcommerce-for-whatsapp' ); ?></span>
									<?php endif; ?>
									<span class="pingc-muted pingc-review-date"><?php echo esc_html( $rev['date'] ); ?></span>
								</div>
								<div class="pingc-stars"><?php echo esc_html( PingC_Reviews::format_stars( $rev['rating'] ) ); ?></div>
								<p class="pingc-review-card__body"><?php echo esc_html( $rev['content'] ); ?></p>
								<?php if ( ! empty( $rev['images'] ) ) : ?>
									<div class="pingc-review-photos">
										<?php foreach ( $rev['images'] as $rimg ) : ?>
											<a href="<?php echo esc_url( $rimg['full'] ); ?>" target="_blank" rel="noopener">
												<img src="<?php echo esc_url( $rimg['thumb'] ); ?>" alt="" loading="lazy" />
											</a>
										<?php endforeach; ?>
									</div>
								<?php endif; ?>
								<?php if ( ! empty( $rev['replies'] ) ) : ?>
									<div class="pingc-review-replies">
										<?php foreach ( $rev['replies'] as $rep ) : ?>
											<div class="pingc-review-reply">
												<div class="pingc-review-reply__top">
													<span class="pingc-reply-arrow" aria-hidden="true">&#8627;</span>
													<strong><?php echo esc_html( $rep['author'] ); ?></strong>
													<?php if ( $rep['is_admin'] ) : ?>
														<span class="pingc-reply-badge"><?php esc_html_e( 'Store Reply', 'pingcommerce-for-whatsapp' ); ?></span>
													<?php else : ?>
														<span class="pingc-reply-badge is-user"><?php esc_html_e( 'Reply', 'pingcommerce-for-whatsapp' ); ?></span>
													<?php endif; ?>
													<span class="pingc-muted pingc-review-date"><?php echo esc_html( $rep['date'] ); ?></span>
												</div>
												<p class="pingc-review-reply__body"><?php echo esc_html( $rep['content'] ); ?></p>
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
					<div class="pingc-star-picker">
						<?php for ( $s = 1; $s <= 5; $s++ ) : ?>
							<button type="button" class="pingc-star-btn is-active" data-rating="<?php echo esc_attr( (string) $s ); ?>">&#9733;</button>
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
		</div>
		<?php
	}
}
