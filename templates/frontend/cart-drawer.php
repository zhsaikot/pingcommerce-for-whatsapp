<?php
/**
 * Slide-Out Mini-Cart Drawer Template.
 *
 * @package PingCommerce
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="pingc-store">
	<div id="pingc-cart-drawer" class="pingc-drawer" hidden>
		<div class="pingc-drawer__backdrop" id="pingc-drawer-close-bg"></div>
		<aside class="pingc-drawer__panel" role="dialog" aria-modal="true" aria-label="<?php esc_attr_e( 'Shopping Cart', 'pingcommerce-for-whatsapp' ); ?>">
			<div class="pingc-drawer__head">
				<h3><?php esc_html_e( 'Your Cart', 'pingcommerce-for-whatsapp' ); ?></h3>
				<button type="button" id="pingc-drawer-close" class="pingc-modal__close" aria-label="<?php esc_attr_e( 'Close cart', 'pingcommerce-for-whatsapp' ); ?>">&times;</button>
			</div>
			<div id="pingc-cart-items" class="pingc-drawer__body"></div>
			<div class="pingc-drawer__foot">
				<div class="pingc-drawer__subtotal">
					<span><?php esc_html_e( 'Subtotal', 'pingcommerce-for-whatsapp' ); ?></span>
					<strong id="pingc-cart-subtotal">0</strong>
				</div>
				<button type="button" id="pingc-open-checkout-btn" class="pingc-btn pingc-btn--primary pingc-btn--full">
					<?php esc_html_e( 'Proceed to Checkout →', 'pingcommerce-for-whatsapp' ); ?>
				</button>
			</div>
		</aside>
	</div>
</div>
