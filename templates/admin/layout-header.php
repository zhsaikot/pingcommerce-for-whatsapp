<?php
/**
 * Admin Top Horizontal Navigation Bar.
 *
 * @package PingCommerce
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$pingc_nav_items = array(
	'overview' => array(
		'label' => __( 'Overview', 'pingcommerce-for-whatsapp' ),
		'url'   => admin_url( 'admin.php?page=pingc-overview' ),
	),
	'orders'   => array(
		'label' => __( 'Orders', 'pingcommerce-for-whatsapp' ),
		'url'   => admin_url( 'admin.php?page=pingc-orders' ),
	),
	'products'   => array(
		'label' => __( 'Products', 'pingcommerce-for-whatsapp' ),
		'url'   => admin_url( 'edit.php?post_type=pingc_product' ),
	),
	'categories' => array(
		'label' => __( 'Categories', 'pingcommerce-for-whatsapp' ),
		'url'   => admin_url( 'edit-tags.php?taxonomy=pingc_category&post_type=pingc_product' ),
	),
	'settings'   => array(
		'label' => __( 'Settings', 'pingcommerce-for-whatsapp' ),
		'url'   => admin_url( 'admin.php?page=pingc-settings' ),
	),
);
$pingc_header_settings = pingc_get_settings();
$pingc_brand_name      = ! empty( $pingc_header_settings['dashboard_brand_name'] ) ? $pingc_header_settings['dashboard_brand_name'] : __( 'PingCommerce', 'pingcommerce-for-whatsapp' );
$pingc_custom_logo     = ! empty( $pingc_header_settings['dashboard_logo_url'] ) ? $pingc_header_settings['dashboard_logo_url'] : '';
$pingc_use_full_logo   = ( '' === $pingc_custom_logo && 'PingCommerce' === $pingc_brand_name );
?>
<div class="pingc-admin">
	<header class="pingc-topbar">
		<div class="pingc-topbar__left">
			<div class="pingc-brand">
				<?php if ( $pingc_use_full_logo ) : ?>
					<img src="<?php echo esc_url( PINGC_PLUGIN_URL . 'assets/images/pingcommerce-logo.svg' ); ?>" alt="<?php esc_attr_e( 'PingCommerce', 'pingcommerce-for-whatsapp' ); ?>" height="32" style="height:32px;width:auto;display:block;" />
				<?php else : ?>
					<img src="<?php echo esc_url( $pingc_custom_logo ? $pingc_custom_logo : PINGC_PLUGIN_URL . 'assets/images/pingcommerce-icon.svg' ); ?>" alt="<?php echo esc_attr( $pingc_brand_name ); ?>" width="32" height="32" style="border-radius:8px;object-fit:cover;" />
					<span class="pingc-brand__name"><?php echo esc_html( $pingc_brand_name ); ?></span>
				<?php endif; ?>
			</div>
			<nav class="pingc-nav" aria-label="<?php esc_attr_e( 'PingCommerce Navigation', 'pingcommerce-for-whatsapp' ); ?>">
				<?php foreach ( $pingc_nav_items as $pingc_key => $pingc_item ) : ?>
					<a href="<?php echo esc_url( $pingc_item['url'] ); ?>" class="pingc-nav__link <?php echo ( isset( $active_tab ) && $active_tab === $pingc_key ) ? 'is-active' : ''; ?>">
						<?php echo esc_html( $pingc_item['label'] ); ?>
					</a>
				<?php endforeach; ?>
			</nav>
		</div>
		<div class="pingc-topbar__right">
			<a href="<?php echo esc_url( get_post_type_archive_link( 'pingc_product' ) ); ?>" target="_blank" rel="noopener" class="pingc-btn pingc-btn--outline">
				<?php esc_html_e( 'View Storefront', 'pingcommerce-for-whatsapp' ); ?>
			</a>
		</div>
	</header>
