<?php
/**
 * Slide-out Wishlist / Saved Items Drawer Template.
 *
 * @package PingCommerce
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="pingc-store">
	<div id="pingc-wishlist-drawer" class="pingc-drawer" hidden>
		<div class="pingc-drawer__backdrop" id="pingc-wishlist-close-bg"></div>
		<div class="pingc-drawer__panel" role="dialog" aria-label="<?php esc_attr_e( 'Your Wishlist', 'pingcommerce-for-whatsapp' ); ?>">
			<div class="pingc-drawer__head">
				<h3><?php esc_html_e( 'Saved Items', 'pingcommerce-for-whatsapp' ); ?></h3>
				<button type="button" id="pingc-wishlist-close" class="pingc-close" aria-label="<?php esc_attr_e( 'Close wishlist', 'pingcommerce-for-whatsapp' ); ?>">&times;</button>
			</div>
			<div id="pingc-wishlist-items" class="pingc-drawer__body">
				<p class="pingc-muted"><?php esc_html_e( 'No saved items yet.', 'pingcommerce-for-whatsapp' ); ?></p>
			</div>
		</div>
	</div>
</div>
