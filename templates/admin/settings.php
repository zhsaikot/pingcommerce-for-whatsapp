<?php
/**
 * Admin Settings Page Template (6 Tabs).
 *
 * @package PingCommerce
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

include PINGC_PLUGIN_DIR . 'templates/admin/layout-header.php';

$pingc_tabs = array(
	'general'    => __( 'General', 'pingcommerce-for-whatsapp' ),
	'whatsapp'   => __( 'WhatsApp', 'pingcommerce-for-whatsapp' ),
	'delivery'   => __( 'Delivery', 'pingcommerce-for-whatsapp' ),
	'payments'   => __( 'Payments', 'pingcommerce-for-whatsapp' ),
	'coupons'    => __( 'Coupons', 'pingcommerce-for-whatsapp' ),
	'shop_hours' => __( 'Shop Hours', 'pingcommerce-for-whatsapp' ),
	'appearance' => __( 'Appearance', 'pingcommerce-for-whatsapp' ),
	'elementor'  => __( 'Elementor', 'pingcommerce-for-whatsapp' ),
	'demo_data'  => __( 'Demo Data', 'pingcommerce-for-whatsapp' ),
);
// phpcs:ignore WordPress.Security.NonceVerification.Recommended
$pingc_saved = isset( $_GET['updated'] ) && '1' === $_GET['updated'];
?>
	<?php if ( $pingc_saved ) : ?>
		<div class="pingc-notice pingc-notice--success">
			<?php esc_html_e( 'Settings saved successfully.', 'pingcommerce-for-whatsapp' ); ?>
		</div>
	<?php endif; ?>

	<div class="pingc-card pingc-subtabs">
		<?php foreach ( $pingc_tabs as $pingc_tkey => $pingc_tlabel ) : ?>
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=pingc-settings&tab=' . $pingc_tkey ) ); ?>" class="pingc-pill <?php echo $sub_tab === $pingc_tkey ? 'is-active' : ''; ?>">
				<?php echo esc_html( $pingc_tlabel ); ?>
			</a>
		<?php endforeach; ?>
	</div>

	<div class="pingc-card">
		<?php if ( 'demo_data' === $sub_tab ) : ?>
			<h2 class="pingc-card__title"><?php esc_html_e( '1-Click Demo Store Setup', 'pingcommerce-for-whatsapp' ); ?></h2>
			<p class="pingc-muted"><?php esc_html_e( 'Import 8 sample products (Cake, Jamdani Saree, Bakery, Raw Honey, Gift Hamper) with categories, variations, and stock.', 'pingcommerce-for-whatsapp' ); ?></p>
			<button type="button" id="pingc-demo-import-btn" class="pingc-btn pingc-btn--primary">
				<?php esc_html_e( 'Import 8 Sample Products', 'pingcommerce-for-whatsapp' ); ?>
			</button>
			<p id="pingc-demo-msg" class="pingc-muted"></p>
		<?php else : ?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="pingc-form">
				<input type="hidden" name="action" value="pingc_save_settings" />
				<input type="hidden" name="pingc_tab" value="<?php echo esc_attr( $sub_tab ); ?>" />
				<?php wp_nonce_field( 'pingc_save_settings_nonce' ); ?>

				<?php if ( 'general' === $sub_tab ) : ?>
					<h2 class="pingc-card__title"><?php esc_html_e( 'General Store Settings', 'pingcommerce-for-whatsapp' ); ?></h2>
					<div class="pingc-field">
						<label for="store_name"><?php esc_html_e( 'Store Name', 'pingcommerce-for-whatsapp' ); ?></label>
						<input type="text" id="store_name" name="store_name" value="<?php echo esc_attr( $settings['store_name'] ); ?>" class="pingc-input" />
					</div>
					<div class="pingc-field">
						<label for="currency"><?php esc_html_e( 'Currency', 'pingcommerce-for-whatsapp' ); ?></label>
						<select id="currency" name="currency" class="pingc-input">
							<option value="BDT" <?php selected( $settings['currency'], 'BDT' ); ?>>BDT (৳)</option>
							<option value="USD" <?php selected( $settings['currency'], 'USD' ); ?>>USD ($)</option>
							<option value="EUR" <?php selected( $settings['currency'], 'EUR' ); ?>>EUR (€)</option>
						</select>
					</div>
					<div class="pingc-field">
						<label for="stock_deduction_stage"><?php esc_html_e( 'Deduct Stock When', 'pingcommerce-for-whatsapp' ); ?></label>
						<select id="stock_deduction_stage" name="stock_deduction_stage" class="pingc-input">
							<option value="confirmed" <?php selected( $settings['stock_deduction_stage'], 'confirmed' ); ?>><?php esc_html_e( 'Order is Confirmed (Recommended)', 'pingcommerce-for-whatsapp' ); ?></option>
							<option value="new" <?php selected( $settings['stock_deduction_stage'], 'new' ); ?>><?php esc_html_e( 'New Order is Placed', 'pingcommerce-for-whatsapp' ); ?></option>
						</select>
					</div>
					<div class="pingc-form-row">
						<div class="pingc-field">
							<label for="shop_slug"><?php esc_html_e( 'Storefront Archive Slug', 'pingcommerce-for-whatsapp' ); ?></label>
							<input type="text" id="shop_slug" name="shop_slug" value="<?php echo esc_attr( $settings['shop_slug'] ); ?>" class="pingc-input" placeholder="product" />
						</div>
						<div class="pingc-field">
							<label for="product_slug"><?php esc_html_e( 'Single Product Slug', 'pingcommerce-for-whatsapp' ); ?></label>
							<input type="text" id="product_slug" name="product_slug" value="<?php echo esc_attr( $settings['product_slug'] ); ?>" class="pingc-input" placeholder="product" />
						</div>
					</div>
					<div class="pingc-field pingc-field--check">
						<label><input type="checkbox" name="delete_data_on_uninstall" value="1" <?php checked( ! empty( $settings['delete_data_on_uninstall'] ), true ); ?> /> <?php esc_html_e( 'Remove all PingCommerce orders, products, and settings when plugin is deleted', 'pingcommerce-for-whatsapp' ); ?></label>
					</div>

				<?php elseif ( 'whatsapp' === $sub_tab ) : ?>
					<h2 class="pingc-card__title"><?php esc_html_e( 'WhatsApp Checkout Settings', 'pingcommerce-for-whatsapp' ); ?></h2>
					<div class="pingc-field">
						<label for="whatsapp_number"><?php esc_html_e( 'Merchant WhatsApp Number (with country code, e.g. 88017XXXXXXXX)', 'pingcommerce-for-whatsapp' ); ?></label>
						<input type="text" id="whatsapp_number" name="whatsapp_number" value="<?php echo esc_attr( $settings['whatsapp_number'] ); ?>" class="pingc-input" placeholder="8801712345678" />
					</div>
					<div class="pingc-field">
						<label for="whatsapp_greeting"><?php esc_html_e( 'Order Message Greeting', 'pingcommerce-for-whatsapp' ); ?></label>
						<textarea id="whatsapp_greeting" name="whatsapp_greeting" rows="3" class="pingc-input"><?php echo esc_textarea( $settings['whatsapp_greeting'] ); ?></textarea>
					</div>
					<div class="pingc-field pingc-field--check">
						<label>
							<input type="checkbox" name="floating_wa_enabled" value="1" <?php checked( (int) $settings['floating_wa_enabled'], 1 ); ?> />
							<?php esc_html_e( 'Show floating WhatsApp chat button on storefront', 'pingcommerce-for-whatsapp' ); ?>
						</label>
					</div>
					<div class="pingc-field">
						<label for="floating_wa_label"><?php esc_html_e( 'Floating Button Label', 'pingcommerce-for-whatsapp' ); ?></label>
						<input type="text" id="floating_wa_label" name="floating_wa_label" value="<?php echo esc_attr( $settings['floating_wa_label'] ); ?>" class="pingc-input" />
					</div>

				<?php elseif ( 'delivery' === $sub_tab ) : ?>
					<h2 class="pingc-card__title"><?php esc_html_e( 'Delivery Zones & Fees', 'pingcommerce-for-whatsapp' ); ?></h2>
					<div class="pingc-field">
						<label for="delivery_inside_fee"><?php esc_html_e( 'Inside Dhaka Fee', 'pingcommerce-for-whatsapp' ); ?></label>
						<input type="number" step="0.01" min="0" id="delivery_inside_fee" name="delivery_inside_fee" value="<?php echo esc_attr( (string) $settings['delivery_inside_fee'] ); ?>" class="pingc-input" />
					</div>
					<div class="pingc-field">
						<label for="delivery_outside_fee"><?php esc_html_e( 'Outside Dhaka Fee', 'pingcommerce-for-whatsapp' ); ?></label>
						<input type="number" step="0.01" min="0" id="delivery_outside_fee" name="delivery_outside_fee" value="<?php echo esc_attr( (string) $settings['delivery_outside_fee'] ); ?>" class="pingc-input" />
					</div>
					<div class="pingc-field">
						<label for="delivery_pickup_fee"><?php esc_html_e( 'Store Pickup Fee', 'pingcommerce-for-whatsapp' ); ?></label>
						<input type="number" step="0.01" min="0" id="delivery_pickup_fee" name="delivery_pickup_fee" value="<?php echo esc_attr( (string) $settings['delivery_pickup_fee'] ); ?>" class="pingc-input" />
					</div>

				<?php elseif ( 'payments' === $sub_tab ) : ?>
					<h2 class="pingc-card__title"><?php esc_html_e( 'Payment Methods', 'pingcommerce-for-whatsapp' ); ?></h2>
					<div class="pingc-field pingc-field--check">
						<label><input type="checkbox" name="cod_enabled" value="1" <?php checked( (int) $settings['cod_enabled'], 1 ); ?> /> <?php esc_html_e( 'Enable Cash on Delivery (COD)', 'pingcommerce-for-whatsapp' ); ?></label>
					</div>
					<div class="pingc-field pingc-field--check">
						<label><input type="checkbox" name="bkash_enabled" value="1" <?php checked( (int) $settings['bkash_enabled'], 1 ); ?> /> <?php esc_html_e( 'Enable bKash (Personal / Send Money)', 'pingcommerce-for-whatsapp' ); ?></label>
					</div>
					<div class="pingc-field">
						<label for="bkash_number"><?php esc_html_e( 'bKash Number', 'pingcommerce-for-whatsapp' ); ?></label>
						<input type="text" id="bkash_number" name="bkash_number" value="<?php echo esc_attr( $settings['bkash_number'] ); ?>" class="pingc-input" placeholder="017XXXXXXXX" />
					</div>
					<div class="pingc-field pingc-field--check">
						<label><input type="checkbox" name="nagad_enabled" value="1" <?php checked( (int) $settings['nagad_enabled'], 1 ); ?> /> <?php esc_html_e( 'Enable Nagad', 'pingcommerce-for-whatsapp' ); ?></label>
					</div>
					<div class="pingc-field">
						<label for="nagad_number"><?php esc_html_e( 'Nagad Number', 'pingcommerce-for-whatsapp' ); ?></label>
						<input type="text" id="nagad_number" name="nagad_number" value="<?php echo esc_attr( $settings['nagad_number'] ); ?>" class="pingc-input" placeholder="018XXXXXXXX" />
					</div>
					<div class="pingc-field pingc-field--check">
						<label><input type="checkbox" name="bank_enabled" value="1" <?php checked( (int) $settings['bank_enabled'], 1 ); ?> /> <?php esc_html_e( 'Enable Bank Transfer', 'pingcommerce-for-whatsapp' ); ?></label>
					</div>
					<div class="pingc-field">
						<label for="bank_instructions"><?php esc_html_e( 'Bank Transfer Instructions', 'pingcommerce-for-whatsapp' ); ?></label>
						<textarea id="bank_instructions" name="bank_instructions" rows="3" class="pingc-input"><?php echo esc_textarea( $settings['bank_instructions'] ); ?></textarea>
					</div>

				<?php elseif ( 'coupons' === $sub_tab ) : ?>
					<h2 class="pingc-card__title"><?php esc_html_e( 'Promo & Discount Coupons', 'pingcommerce-for-whatsapp' ); ?></h2>
					<?php $pingc_coupons = isset( $settings['coupons'] ) && is_array( $settings['coupons'] ) ? $settings['coupons'] : array(); ?>
					<div id="pingc-coupon-rows" class="pingc-var-rows">
						<?php foreach ( $pingc_coupons as $pingc_c ) : ?>
							<div class="pingc-var-row">
								<input type="text" name="pingc_coupon_code[]" value="<?php echo esc_attr( $pingc_c['code'] ); ?>" class="pingc-input pingc-var-label" placeholder="SAVE10" />
								<select name="pingc_coupon_type[]" class="pingc-input pingc-var-type">
									<option value="percent" <?php selected( $pingc_c['type'], 'percent' ); ?>><?php esc_html_e( 'Percent (%)', 'pingcommerce-for-whatsapp' ); ?></option>
									<option value="fixed" <?php selected( $pingc_c['type'], 'fixed' ); ?>><?php esc_html_e( 'Fixed Amount', 'pingcommerce-for-whatsapp' ); ?></option>
								</select>
								<input type="number" step="0.01" min="0" name="pingc_coupon_amount[]" value="<?php echo esc_attr( (string) $pingc_c['amount'] ); ?>" class="pingc-input pingc-var-price" placeholder="10" />
								<button type="button" class="pingc-var-remove pingc-coupon-rm" aria-label="<?php esc_attr_e( 'Remove coupon', 'pingcommerce-for-whatsapp' ); ?>">&times;</button>
							</div>
						<?php endforeach; ?>
					</div>
					<div>
						<button type="button" id="pingc-add-coupon" class="pingc-btn pingc-btn--outline"><?php esc_html_e( '+ Add Coupon', 'pingcommerce-for-whatsapp' ); ?></button>
					</div>
					<template id="pingc-coupon-tpl">
						<div class="pingc-var-row">
							<input type="text" name="pingc_coupon_code[]" value="" class="pingc-input pingc-var-label" placeholder="SAVE10" />
							<select name="pingc_coupon_type[]" class="pingc-input pingc-var-type">
								<option value="percent"><?php esc_html_e( 'Percent (%)', 'pingcommerce-for-whatsapp' ); ?></option>
								<option value="fixed"><?php esc_html_e( 'Fixed Amount', 'pingcommerce-for-whatsapp' ); ?></option>
							</select>
							<input type="number" step="0.01" min="0" name="pingc_coupon_amount[]" value="" class="pingc-input pingc-var-price" placeholder="10" />
							<button type="button" class="pingc-var-remove pingc-coupon-rm" aria-label="<?php esc_attr_e( 'Remove coupon', 'pingcommerce-for-whatsapp' ); ?>">&times;</button>
						</div>
					</template>

				<?php elseif ( 'shop_hours' === $sub_tab ) : ?>
					<h2 class="pingc-card__title"><?php esc_html_e( 'Shop Open / Close Hours', 'pingcommerce-for-whatsapp' ); ?></h2>
					<div class="pingc-field pingc-field--check">
						<label><input type="checkbox" name="shop_hours_enabled" value="1" <?php checked( (int) $settings['shop_hours_enabled'], 1 ); ?> /> <?php esc_html_e( 'Enable Shop Hours notice banner', 'pingcommerce-for-whatsapp' ); ?></label>
					</div>
					<div class="pingc-field">
						<label for="shop_open_time"><?php esc_html_e( 'Opening Time (24h HH:MM)', 'pingcommerce-for-whatsapp' ); ?></label>
						<input type="time" id="shop_open_time" name="shop_open_time" value="<?php echo esc_attr( $settings['shop_open_time'] ); ?>" class="pingc-input" />
					</div>
					<div class="pingc-field">
						<label for="shop_close_time"><?php esc_html_e( 'Closing Time (24h HH:MM)', 'pingcommerce-for-whatsapp' ); ?></label>
						<input type="time" id="shop_close_time" name="shop_close_time" value="<?php echo esc_attr( $settings['shop_close_time'] ); ?>" class="pingc-input" />
					</div>
					<div class="pingc-field">
						<label for="shop_closed_notice"><?php esc_html_e( 'Closed Notice Banner Text', 'pingcommerce-for-whatsapp' ); ?></label>
						<textarea id="shop_closed_notice" name="shop_closed_notice" rows="2" class="pingc-input"><?php echo esc_textarea( $settings['shop_closed_notice'] ); ?></textarea>
					</div>

				<?php elseif ( 'appearance' === $sub_tab ) : ?>
					<h2 class="pingc-card__title"><?php esc_html_e( 'Dashboard Personalization', 'pingcommerce-for-whatsapp' ); ?></h2>
					<div class="pingc-field">
						<label for="dashboard_brand_name"><?php esc_html_e( 'Dashboard Brand Name', 'pingcommerce-for-whatsapp' ); ?></label>
						<input type="text" id="dashboard_brand_name" name="dashboard_brand_name" value="<?php echo esc_attr( $settings['dashboard_brand_name'] ); ?>" class="pingc-input" placeholder="PingCommerce" />
					</div>
					<div class="pingc-field">
						<label for="dashboard_logo_url"><?php esc_html_e( 'Custom Dashboard Logo URL', 'pingcommerce-for-whatsapp' ); ?></label>
						<div style="display:flex;gap:8px;align-items:center;">
							<input type="url" id="dashboard_logo_url" name="dashboard_logo_url" value="<?php echo esc_url( $settings['dashboard_logo_url'] ); ?>" class="pingc-input" style="flex:1;" placeholder="<?php esc_attr_e( 'Default PingCommerce icon', 'pingcommerce-for-whatsapp' ); ?>" />
							<button type="button" id="pingc-logo-upload" class="pingc-btn pingc-btn--outline"><?php esc_html_e( 'Select Logo', 'pingcommerce-for-whatsapp' ); ?></button>
							<button type="button" id="pingc-logo-reset" class="pingc-btn pingc-btn--outline"><?php esc_html_e( 'Reset', 'pingcommerce-for-whatsapp' ); ?></button>
						</div>
					</div>
					<?php
					$pingc_elementor_on = pingc_is_elementor_active();
					$pingc_active_pal   = pingc_get_active_palette();
					?>
					<div class="pingc-field">
						<label for="color_mode"><?php esc_html_e( 'Global Color Source', 'pingcommerce-for-whatsapp' ); ?></label>
						<select id="color_mode" name="color_mode" class="pingc-input">
							<option value="custom" <?php selected( $settings['color_mode'], 'custom' ); ?>><?php esc_html_e( 'Plugin Custom Colors (Use pickers below)', 'pingcommerce-for-whatsapp' ); ?></option>
							<option value="theme" <?php selected( $settings['color_mode'], 'theme' ); ?>><?php esc_html_e( 'Active WordPress Theme Global Colors', 'pingcommerce-for-whatsapp' ); ?></option>
							<option value="elementor" <?php selected( $settings['color_mode'], 'elementor' ); ?> <?php disabled( ! $pingc_elementor_on ); ?>>
								<?php
								echo esc_html(
									$pingc_elementor_on
										? __( 'Elementor Global Colors', 'pingcommerce-for-whatsapp' )
										: __( 'Elementor Global Colors (Elementor not active)', 'pingcommerce-for-whatsapp' )
								);
								?>
							</option>
						</select>
						<p class="pingc-muted">
							<?php esc_html_e( 'Active resolved palette:', 'pingcommerce-for-whatsapp' ); ?>
							<span style="display:inline-flex;gap:6px;vertical-align:middle;margin-left:6px;">
								<span title="Primary" style="display:inline-block;width:14px;height:14px;border-radius:4px;border:1px solid #d1d5db;background:<?php echo esc_attr( $pingc_active_pal['primary'] ); ?>;"></span>
								<span title="Hover" style="display:inline-block;width:14px;height:14px;border-radius:4px;border:1px solid #d1d5db;background:<?php echo esc_attr( $pingc_active_pal['hover'] ); ?>;"></span>
								<span title="Pill" style="display:inline-block;width:14px;height:14px;border-radius:4px;border:1px solid #d1d5db;background:<?php echo esc_attr( $pingc_active_pal['pill'] ); ?>;"></span>
								<span title="Text" style="display:inline-block;width:14px;height:14px;border-radius:4px;border:1px solid #d1d5db;background:<?php echo esc_attr( $pingc_active_pal['ink'] ); ?>;"></span>
							</span>
						</p>
					</div>
					<div class="pingc-form-row">
						<div class="pingc-field">
							<label for="primary_color"><?php esc_html_e( 'Primary Button Color', 'pingcommerce-for-whatsapp' ); ?></label>
							<div style="display:flex;gap:10px;align-items:center;">
								<input type="color" id="primary_color" name="primary_color" value="<?php echo esc_attr( $settings['primary_color'] ); ?>" style="width:48px;height:38px;padding:2px;border:1px solid var(--pc-border);border-radius:8px;cursor:pointer;" />
								<span class="pingc-muted"><?php echo esc_html( $settings['primary_color'] ); ?></span>
							</div>
						</div>
						<div class="pingc-field">
							<label for="button_hover_color"><?php esc_html_e( 'Button Hover Color', 'pingcommerce-for-whatsapp' ); ?></label>
							<div style="display:flex;gap:10px;align-items:center;">
								<input type="color" id="button_hover_color" name="button_hover_color" value="<?php echo esc_attr( $settings['button_hover_color'] ); ?>" style="width:48px;height:38px;padding:2px;border:1px solid var(--pc-border);border-radius:8px;cursor:pointer;" />
								<span class="pingc-muted"><?php echo esc_html( $settings['button_hover_color'] ); ?></span>
							</div>
						</div>
						<div class="pingc-field">
							<label for="button_text_color"><?php esc_html_e( 'Button Text Color', 'pingcommerce-for-whatsapp' ); ?></label>
							<div style="display:flex;gap:10px;align-items:center;">
								<input type="color" id="button_text_color" name="button_text_color" value="<?php echo esc_attr( $settings['button_text_color'] ); ?>" style="width:48px;height:38px;padding:2px;border:1px solid var(--pc-border);border-radius:8px;cursor:pointer;" />
								<span class="pingc-muted"><?php echo esc_html( $settings['button_text_color'] ); ?></span>
							</div>
						</div>
						<div class="pingc-field">
							<label for="pill_active_color"><?php esc_html_e( 'Active Size / Variation Pill Color', 'pingcommerce-for-whatsapp' ); ?></label>
							<div style="display:flex;gap:10px;align-items:center;">
								<input type="color" id="pill_active_color" name="pill_active_color" value="<?php echo esc_attr( $settings['pill_active_color'] ); ?>" style="width:48px;height:38px;padding:2px;border:1px solid var(--pc-border);border-radius:8px;cursor:pointer;" />
								<span class="pingc-muted"><?php echo esc_html( $settings['pill_active_color'] ); ?></span>
							</div>
						</div>
						<div class="pingc-field">
							<label for="ink_color"><?php esc_html_e( 'Body & Heading Text Color', 'pingcommerce-for-whatsapp' ); ?></label>
							<div style="display:flex;gap:10px;align-items:center;">
								<input type="color" id="ink_color" name="ink_color" value="<?php echo esc_attr( $settings['ink_color'] ); ?>" style="width:48px;height:38px;padding:2px;border:1px solid var(--pc-border);border-radius:8px;cursor:pointer;" />
								<span class="pingc-muted"><?php echo esc_html( $settings['ink_color'] ); ?></span>
							</div>
						</div>
						<div class="pingc-field">
							<label for="surface_color"><?php esc_html_e( 'Card Surface Color', 'pingcommerce-for-whatsapp' ); ?></label>
							<div style="display:flex;gap:10px;align-items:center;">
								<input type="color" id="surface_color" name="surface_color" value="<?php echo esc_attr( $settings['surface_color'] ); ?>" style="width:48px;height:38px;padding:2px;border:1px solid var(--pc-border);border-radius:8px;cursor:pointer;" />
								<span class="pingc-muted"><?php echo esc_html( $settings['surface_color'] ); ?></span>
							</div>
						</div>
					</div>

					<hr style="border:0;border-top:1px solid var(--pc-border);margin:8px 0;" />
					<h2 class="pingc-card__title"><?php esc_html_e( 'Product Card Personalization', 'pingcommerce-for-whatsapp' ); ?></h2>
					<div class="pingc-form-row pingc-form-row--3">
						<div class="pingc-field">
							<label for="grid_columns"><?php esc_html_e( 'Desktop Grid Columns', 'pingcommerce-for-whatsapp' ); ?></label>
							<select id="grid_columns" name="grid_columns" class="pingc-input">
								<option value="auto" <?php selected( $settings['grid_columns'], 'auto' ); ?>><?php esc_html_e( 'Auto-Fill', 'pingcommerce-for-whatsapp' ); ?></option>
								<option value="3" <?php selected( $settings['grid_columns'], '3' ); ?>><?php esc_html_e( '3 Columns', 'pingcommerce-for-whatsapp' ); ?></option>
								<option value="4" <?php selected( $settings['grid_columns'], '4' ); ?>><?php esc_html_e( '4 Columns', 'pingcommerce-for-whatsapp' ); ?></option>
							</select>
						</div>
						<div class="pingc-field">
							<label for="card_radius"><?php esc_html_e( 'Card Corner Radius', 'pingcommerce-for-whatsapp' ); ?></label>
							<select id="card_radius" name="card_radius" class="pingc-input">
								<option value="8" <?php selected( (string) $settings['card_radius'], '8' ); ?>><?php esc_html_e( '8px (Compact)', 'pingcommerce-for-whatsapp' ); ?></option>
								<option value="14" <?php selected( (string) $settings['card_radius'], '14' ); ?>><?php esc_html_e( '14px (Default)', 'pingcommerce-for-whatsapp' ); ?></option>
								<option value="20" <?php selected( (string) $settings['card_radius'], '20' ); ?>><?php esc_html_e( '20px (Rounded)', 'pingcommerce-for-whatsapp' ); ?></option>
							</select>
						</div>
						<div class="pingc-field">
							<label for="card_image_ratio"><?php esc_html_e( 'Card Image Ratio', 'pingcommerce-for-whatsapp' ); ?></label>
							<select id="card_image_ratio" name="card_image_ratio" class="pingc-input">
								<option value="4/3" <?php selected( $settings['card_image_ratio'], '4/3' ); ?>>4:3 (Landscape)</option>
								<option value="1/1" <?php selected( $settings['card_image_ratio'], '1/1' ); ?>>1:1 (Square)</option>
								<option value="4/5" <?php selected( $settings['card_image_ratio'], '4/5' ); ?>>4:5 (Portrait)</option>
							</select>
						</div>
					</div>
					<div class="pingc-field">
						<label for="card_cta_label"><?php esc_html_e( 'Product Card Button Label', 'pingcommerce-for-whatsapp' ); ?></label>
						<input type="text" id="card_cta_label" name="card_cta_label" value="<?php echo esc_attr( $settings['card_cta_label'] ); ?>" class="pingc-input" placeholder="Add to Cart" />
					</div>
					<div class="pingc-field pingc-field--check">
						<label><input type="checkbox" name="card_show_category" value="1" <?php checked( (int) $settings['card_show_category'], 1 ); ?> /> <?php esc_html_e( 'Show category badge on product cards', 'pingcommerce-for-whatsapp' ); ?></label>
					</div>
					<div class="pingc-field pingc-field--check">
						<label><input type="checkbox" name="card_show_stock" value="1" <?php checked( (int) $settings['card_show_stock'], 1 ); ?> /> <?php esc_html_e( 'Show stock badge on product cards', 'pingcommerce-for-whatsapp' ); ?></label>
					</div>
					<div class="pingc-field pingc-field--check">
						<label><input type="checkbox" name="card_show_excerpt" value="1" <?php checked( (int) $settings['card_show_excerpt'], 1 ); ?> /> <?php esc_html_e( 'Show short description on product cards', 'pingcommerce-for-whatsapp' ); ?></label>
					</div>
					<hr style="border:0;border-top:1px solid var(--pc-border);margin:8px 0;" />
					<h2 class="pingc-card__title"><?php esc_html_e( 'Storefront UX Features', 'pingcommerce-for-whatsapp' ); ?></h2>
					<div class="pingc-field pingc-field--check">
						<label><input type="checkbox" name="enable_live_search" value="1" <?php checked( (int) $settings['enable_live_search'], 1 ); ?> /> <?php esc_html_e( 'Enable Live Search dropdown (instant results while typing)', 'pingcommerce-for-whatsapp' ); ?></label>
					</div>
					<div class="pingc-field pingc-field--check">
						<label><input type="checkbox" name="enable_wishlist" value="1" <?php checked( (int) $settings['enable_wishlist'], 1 ); ?> /> <?php esc_html_e( 'Enable Wishlist / Saved Items (heart toggle + slide-out drawer)', 'pingcommerce-for-whatsapp' ); ?></label>
					</div>
					<div class="pingc-field pingc-field--check">
						<label><input type="checkbox" name="enable_reviews" value="1" <?php checked( (int) $settings['enable_reviews'], 1 ); ?> /> <?php esc_html_e( 'Enable Product Reviews & Star Ratings (with Verified Buyer badge)', 'pingcommerce-for-whatsapp' ); ?></label>
					</div>

				<?php elseif ( 'elementor' === $sub_tab ) : ?>
					<h2 class="pingc-card__title"><?php esc_html_e( 'Elementor Templates & Theme Builder', 'pingcommerce-for-whatsapp' ); ?></h2>
					<?php if ( ! pingc_is_elementor_active() ) : ?>
						<p class="pingc-muted"><?php esc_html_e( 'Elementor is not currently active. Install and activate Elementor to design Single Product pages, Archives, and Loop Item cards visually.', 'pingcommerce-for-whatsapp' ); ?></p>
					<?php else : ?>
						<?php $pingc_el_templates = class_exists( 'PingC_Elementor' ) ? PingC_Elementor::get_elementor_templates() : array(); ?>
						<p class="pingc-muted">
							<?php esc_html_e( 'Assign saved Elementor templates below for Elementor Free. If you use Elementor Pro Theme Builder, Display Conditions automatically take priority over these dropdowns.', 'pingcommerce-for-whatsapp' ); ?>
						</p>
						<div class="pingc-field">
							<label for="elementor_single_template_id"><?php esc_html_e( 'Single Product Template', 'pingcommerce-for-whatsapp' ); ?></label>
							<select id="elementor_single_template_id" name="elementor_single_template_id" class="pingc-input">
								<option value="0"><?php esc_html_e( 'Default PingCommerce Layout', 'pingcommerce-for-whatsapp' ); ?></option>
								<?php foreach ( $pingc_el_templates as $pingc_tid => $pingc_ttitle ) : ?>
									<option value="<?php echo esc_attr( (string) $pingc_tid ); ?>" <?php selected( (int) $settings['elementor_single_template_id'], (int) $pingc_tid ); ?>>
										<?php echo esc_html( $pingc_ttitle ); ?>
									</option>
								<?php endforeach; ?>
							</select>
						</div>
						<div class="pingc-field">
							<label for="elementor_archive_template_id"><?php esc_html_e( 'Product Archive / Shop Template', 'pingcommerce-for-whatsapp' ); ?></label>
							<select id="elementor_archive_template_id" name="elementor_archive_template_id" class="pingc-input">
								<option value="0"><?php esc_html_e( 'Default PingCommerce Grid', 'pingcommerce-for-whatsapp' ); ?></option>
								<?php foreach ( $pingc_el_templates as $pingc_tid => $pingc_ttitle ) : ?>
									<option value="<?php echo esc_attr( (string) $pingc_tid ); ?>" <?php selected( (int) $settings['elementor_archive_template_id'], (int) $pingc_tid ); ?>>
										<?php echo esc_html( $pingc_ttitle ); ?>
									</option>
								<?php endforeach; ?>
							</select>
						</div>
						<p>
							<a href="<?php echo esc_url( admin_url( 'edit.php?post_type=elementor_library' ) ); ?>" class="pingc-btn pingc-btn--outline">
								<?php esc_html_e( 'Manage Elementor Templates', 'pingcommerce-for-whatsapp' ); ?>
							</a>
						</p>
					<?php endif; ?>
				<?php endif; ?>

				<div class="pingc-form__submit">
					<button type="submit" class="pingc-btn pingc-btn--primary"><?php esc_html_e( 'Save Settings', 'pingcommerce-for-whatsapp' ); ?></button>
				</div>
			</form>
		<?php endif; ?>
	</div>
</div>
