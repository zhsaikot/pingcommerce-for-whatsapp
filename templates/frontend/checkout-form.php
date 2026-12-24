<?php
/**
 * 1-Page Guest Checkout & Order Confirmation Modal Template.
 *
 * @package PingCommerce
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="pingc-store">
	<div id="pingc-checkout-modal" class="pingc-modal" hidden>
		<div class="pingc-modal__backdrop" id="pingc-checkout-close-bg"></div>
		<div class="pingc-modal__dialog" role="dialog" aria-modal="true" aria-labelledby="pingc-checkout-title">
			<div class="pingc-modal__head">
				<h3 id="pingc-checkout-title"><?php esc_html_e( '1-Page Guest Checkout', 'pingcommerce-for-whatsapp' ); ?></h3>
				<button type="button" id="pingc-checkout-close" class="pingc-modal__close" aria-label="<?php esc_attr_e( 'Close checkout', 'pingcommerce-for-whatsapp' ); ?>">&times;</button>
			</div>

			<div id="pingc-checkout-form-wrap" class="pingc-modal__body">
				<?php
				$pingc_wa_ready     = PingC_Order_Validator::is_whatsapp_configured();
				$pingc_enabled_pays = PingC_Order_Validator::get_enabled_payment_methods();
				$pingc_first_pay    = ! empty( $pingc_enabled_pays ) ? (string) array_key_first( $pingc_enabled_pays ) : '';
				$pingc_can_checkout = ( $pingc_wa_ready && ! empty( $pingc_enabled_pays ) );
				$pingc_pay_labels   = array(
					'cod'   => __( 'Cash on Delivery', 'pingcommerce-for-whatsapp' ),
					'bkash' => __( 'bKash', 'pingcommerce-for-whatsapp' ),
					'nagad' => __( 'Nagad', 'pingcommerce-for-whatsapp' ),
					'bank'  => __( 'Bank Transfer', 'pingcommerce-for-whatsapp' ),
				);
				?>
				<?php if ( ! $pingc_wa_ready ) : ?>
					<p class="pingc-error"><?php esc_html_e( 'Checkout is temporarily unavailable: the store owner has not configured a WhatsApp number yet.', 'pingcommerce-for-whatsapp' ); ?></p>
				<?php elseif ( empty( $pingc_enabled_pays ) ) : ?>
					<p class="pingc-error"><?php esc_html_e( 'Checkout is temporarily unavailable: no payment methods are currently enabled.', 'pingcommerce-for-whatsapp' ); ?></p>
				<?php endif; ?>
				<form id="pingc-checkout-form" class="pingc-form">
					<div class="pingc-hp" aria-hidden="true">
						<label for="pingc_hp_website"><?php esc_html_e( 'Website', 'pingcommerce-for-whatsapp' ); ?></label>
						<input type="text" id="pingc_hp_website" name="pingc_hp_website" tabindex="-1" autocomplete="off" />
					</div>

					<div class="pingc-form-row">
						<div class="pingc-field">
							<label for="pingc_name"><?php esc_html_e( 'Full Name *', 'pingcommerce-for-whatsapp' ); ?></label>
							<input type="text" id="pingc_name" name="customer_name" required class="pingc-input" placeholder="<?php esc_attr_e( 'e.g. Nusrat Jahan', 'pingcommerce-for-whatsapp' ); ?>" />
						</div>
						<div class="pingc-field">
							<label for="pingc_phone"><?php esc_html_e( 'Phone Number *', 'pingcommerce-for-whatsapp' ); ?></label>
							<input type="tel" id="pingc_phone" name="phone" required class="pingc-input" placeholder="<?php echo 'BDT' === $settings['currency'] ? '017XXXXXXXX' : '+1...'; ?>" />
						</div>
					</div>

					<div class="pingc-field">
						<label for="pingc_address"><?php esc_html_e( 'Delivery Address *', 'pingcommerce-for-whatsapp' ); ?></label>
						<textarea id="pingc_address" name="address" rows="2" required class="pingc-input" placeholder="<?php esc_attr_e( 'House, Road, Area, City', 'pingcommerce-for-whatsapp' ); ?>"></textarea>
					</div>

					<div class="pingc-field">
						<label><?php esc_html_e( 'Delivery Zone', 'pingcommerce-for-whatsapp' ); ?></label>
						<div class="pingc-radio-group">
							<label class="pingc-radio-card">
								<input type="radio" name="delivery_method" value="inside_dhaka" checked />
								<span><?php esc_html_e( 'Inside Dhaka', 'pingcommerce-for-whatsapp' ); ?> (<?php echo esc_html( pingc_format_price( $settings['delivery_inside_fee'] ) ); ?>)</span>
							</label>
							<label class="pingc-radio-card">
								<input type="radio" name="delivery_method" value="outside_dhaka" />
								<span><?php esc_html_e( 'Outside Dhaka', 'pingcommerce-for-whatsapp' ); ?> (<?php echo esc_html( pingc_format_price( $settings['delivery_outside_fee'] ) ); ?>)</span>
							</label>
							<label class="pingc-radio-card">
								<input type="radio" name="delivery_method" value="pickup" />
								<span><?php esc_html_e( 'Store Pickup', 'pingcommerce-for-whatsapp' ); ?> (<?php echo esc_html( pingc_format_price( $settings['delivery_pickup_fee'] ) ); ?>)</span>
							</label>
						</div>
					</div>

					<div class="pingc-field">
						<label><?php esc_html_e( 'Payment Method', 'pingcommerce-for-whatsapp' ); ?></label>
						<div class="pingc-radio-group">
							<?php foreach ( $pingc_pay_labels as $pingc_pkey => $pingc_plabel ) : ?>
								<?php if ( ! empty( $pingc_enabled_pays[ $pingc_pkey ] ) ) : ?>
									<label class="pingc-radio-card">
										<input type="radio" name="payment_method" value="<?php echo esc_attr( $pingc_pkey ); ?>" <?php checked( $pingc_first_pay, $pingc_pkey ); ?> />
										<span><?php echo esc_html( $pingc_plabel ); ?></span>
									</label>
								<?php endif; ?>
							<?php endforeach; ?>
						</div>
					</div>

					<div id="pingc-payment-info" class="pingc-pay-info" hidden>
						<p id="pingc-pay-instruction"
							data-bkash="<?php echo esc_attr( $settings['bkash_number'] ); ?>"
							data-nagad="<?php echo esc_attr( $settings['nagad_number'] ); ?>"
							data-bank="<?php echo esc_attr( $settings['bank_instructions'] ); ?>"></p>
						<div id="pingc-trxid-wrap" class="pingc-field" hidden>
							<label for="pingc_trxid"><?php esc_html_e( 'Transaction ID (TrxID) *', 'pingcommerce-for-whatsapp' ); ?></label>
							<input type="text" id="pingc_trxid" name="trxid" class="pingc-input" placeholder="e.g. BKS9823410X" />
						</div>
					</div>

					<div class="pingc-field">
						<label for="pingc_coupon"><?php esc_html_e( 'Promo Code (Optional)', 'pingcommerce-for-whatsapp' ); ?></label>
						<div style="display:flex;gap:8px;">
							<input type="text" id="pingc_coupon" name="coupon_code" class="pingc-input" placeholder="e.g. SAVE10" style="flex:1;" />
							<button type="button" id="pingc-apply-coupon" class="pingc-btn pingc-btn--outline" style="margin-top:0;"><?php esc_html_e( 'Apply', 'pingcommerce-for-whatsapp' ); ?></button>
						</div>
						<p id="pingc-coupon-msg" class="pingc-muted" hidden></p>
					</div>

					<div class="pingc-field">
						<label for="pingc_note"><?php esc_html_e( 'Order Note (Optional)', 'pingcommerce-for-whatsapp' ); ?></label>
						<input type="text" id="pingc_note" name="order_note" class="pingc-input" placeholder="<?php esc_attr_e( 'Any special instructions...', 'pingcommerce-for-whatsapp' ); ?>" />
					</div>

					<div class="pingc-summary-box" id="pingc-checkout-summary-box">
						<div class="pingc-summary-box__title"><?php esc_html_e( 'Order Summary', 'pingcommerce-for-whatsapp' ); ?></div>
						<div id="pingc-checkout-items" class="pingc-summary-items"></div>
						<div class="pingc-summary-rows">
							<div class="pingc-summary-row">
								<span><?php esc_html_e( 'Items Subtotal', 'pingcommerce-for-whatsapp' ); ?></span>
								<strong id="pingc-checkout-subtotal">0</strong>
							</div>
							<div class="pingc-summary-row">
								<span id="pingc-checkout-delivery-label"><?php esc_html_e( 'Delivery Charge', 'pingcommerce-for-whatsapp' ); ?></span>
								<strong id="pingc-checkout-delivery">0</strong>
							</div>
							<div class="pingc-summary-row is-discount" id="pingc-checkout-discount-row" hidden>
								<span id="pingc-checkout-discount-label"><?php esc_html_e( 'Coupon Discount', 'pingcommerce-for-whatsapp' ); ?></span>
								<strong id="pingc-checkout-discount">-0</strong>
							</div>
						</div>
						<div class="pingc-checkout-summary">
							<div>
								<span><?php esc_html_e( 'Total Payable', 'pingcommerce-for-whatsapp' ); ?></span>
								<div id="pingc-checkout-saved" class="pingc-saved-pill" hidden></div>
							</div>
							<strong id="pingc-checkout-total" class="pingc-checkout-total-amt">0</strong>
						</div>
					</div>

					<p id="pingc-checkout-error" class="pingc-error" hidden></p>

					<button type="submit" id="pingc-submit-order" class="pingc-btn pingc-btn--primary pingc-btn--full" <?php disabled( ! $pingc_can_checkout ); ?>>
						<?php esc_html_e( 'Place Order & Open WhatsApp', 'pingcommerce-for-whatsapp' ); ?>
					</button>
					<p class="pingc-muted" style="font-size:12px;margin:6px 0 0;text-align:center;">
						<?php esc_html_e( 'Your order details are saved locally on this site and shared with WhatsApp only when you tap Open WhatsApp.', 'pingcommerce-for-whatsapp' ); ?>
					</p>
				</form>
			</div>

			<div id="pingc-confirmation-wrap" class="pingc-modal__body pingc-confirm" hidden>
				<div class="pingc-confirm__badge"><?php esc_html_e( 'Order Saved', 'pingcommerce-for-whatsapp' ); ?> · <strong id="pingc-confirm-number"></strong></div>
				<h4><?php esc_html_e( 'Order Saved! Send on WhatsApp to Confirm', 'pingcommerce-for-whatsapp' ); ?></h4>
				<p class="pingc-muted"><?php esc_html_e( 'Your order is saved in our system. Tap below to open WhatsApp with your summary — it is not sent until you press Send inside WhatsApp.', 'pingcommerce-for-whatsapp' ); ?></p>
				<pre id="pingc-confirm-summary" class="pingc-confirm__summary"></pre>
				<div class="pingc-confirm__actions">
					<a id="pingc-confirm-wa-btn" href="#" target="_blank" rel="noopener" class="pingc-btn pingc-btn--primary pingc-btn--full">
						<?php esc_html_e( 'Send Order on WhatsApp', 'pingcommerce-for-whatsapp' ); ?>
					</a>
					<button type="button" id="pingc-confirm-copy-btn" class="pingc-btn pingc-btn--outline pingc-btn--full">
						<?php esc_html_e( 'Copy Order Summary', 'pingcommerce-for-whatsapp' ); ?>
					</button>
				</div>
				<p id="pingc-copy-feedback" class="pingc-muted"></p>
			</div>
		</div>
	</div>
</div>
