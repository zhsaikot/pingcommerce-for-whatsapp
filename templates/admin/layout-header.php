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
	'products' => array(
		'label' => __( 'Products', 'pingcommerce-for-whatsapp' ),
		'url'   => admin_url( 'edit.php?post_type=pingc_product' ),
	),
	'settings' => array(
		'label' => __( 'Settings', 'pingcommerce-for-whatsapp' ),
		'url'   => admin_url( 'admin.php?page=pingc-settings' ),
	),
);
?>
<div class="pingc-admin">
	<header class="pingc-topbar">
		<div class="pingc-topbar__left">
			<div class="pingc-brand">
				<img src="<?php echo esc_url( PINGC_PLUGIN_URL . 'assets/images/pingcommerce-icon.svg' ); ?>" alt="<?php esc_attr_e( 'PingCommerce Logo', 'pingcommerce-for-whatsapp' ); ?>" width="32" height="32" />
				<span class="pingc-brand__name"><?php esc_html_e( 'PingCommerce', 'pingcommerce-for-whatsapp' ); ?></span>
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
