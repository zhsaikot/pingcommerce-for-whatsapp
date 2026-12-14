<?php
/**
 * WordPress Main Dashboard Widget: PingCommerce Store Snapshot.
 *
 * @package PingCommerce
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$pingc_summary  = PingC_Order_Manager::get_wp_dashboard_summary();
$pingc_settings = pingc_get_settings();
$pingc_wa_empty = empty( $pingc_settings['whatsapp_number'] );
?>
<div class="pingc-wp-widget">
	<div class="pingc-wp-kpis">
		<div class="pingc-wp-kpi">
			<span><?php esc_html_e( "Today's Revenue", 'pingcommerce-for-whatsapp' ); ?></span>
			<strong><?php echo esc_html( pingc_format_price( $pingc_summary['today_revenue'] ) ); ?></strong>
		</div>
		<div class="pingc-wp-kpi <?php echo $pingc_summary['new_count'] > 0 ? 'is-highlight' : ''; ?>">
			<span><?php esc_html_e( 'New Orders', 'pingcommerce-for-whatsapp' ); ?></span>
			<strong><?php echo esc_html( (string) $pingc_summary['new_count'] ); ?></strong>
		</div>
		<div class="pingc-wp-kpi">
			<span><?php esc_html_e( 'Active / Preparing', 'pingcommerce-for-whatsapp' ); ?></span>
			<strong><?php echo esc_html( (string) $pingc_summary['preparing_count'] ); ?></strong>
		</div>
		<div class="pingc-wp-kpi">
			<span><?php esc_html_e( 'Low / Out of Stock', 'pingcommerce-for-whatsapp' ); ?></span>
			<strong><?php echo esc_html( (string) count( $pingc_summary['low_stock'] ) ); ?></strong>
		</div>
	</div>

	<div class="pingc-wp-alerts">
		<h4><?php esc_html_e( 'Notifications', 'pingcommerce-for-whatsapp' ); ?></h4>
		<?php if ( 0 === $pingc_summary['new_count'] && empty( $pingc_summary['low_stock'] ) && ! $pingc_wa_empty ) : ?>
			<p class="pingc-wp-alert is-ok"><?php esc_html_e( 'All caught up! No pending alerts.', 'pingcommerce-for-whatsapp' ); ?></p>
		<?php else : ?>
			<?php if ( $pingc_summary['new_count'] > 0 ) : ?>
				<div class="pingc-wp-alert is-info">
					<span>
						<?php
						echo esc_html(
							sprintf(
								/* translators: %d: Number of new orders */
								_n( '%d new order awaiting confirmation.', '%d new orders awaiting confirmation.', $pingc_summary['new_count'], 'pingcommerce-for-whatsapp' ),
								$pingc_summary['new_count']
							)
						);
						?>
					</span>
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=pingc-orders&status=new' ) ); ?>"><?php esc_html_e( 'Review', 'pingcommerce-for-whatsapp' ); ?> &rarr;</a>
				</div>
			<?php endif; ?>

			<?php if ( $pingc_wa_empty ) : ?>
				<div class="pingc-wp-alert is-warn">
					<span><?php esc_html_e( 'WhatsApp number is not configured yet.', 'pingcommerce-for-whatsapp' ); ?></span>
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=pingc-settings&tab=whatsapp' ) ); ?>"><?php esc_html_e( 'Set Now', 'pingcommerce-for-whatsapp' ); ?> &rarr;</a>
				</div>
			<?php endif; ?>

			<?php foreach ( array_slice( $pingc_summary['low_stock'], 0, 3 ) as $pingc_ls ) : ?>
				<div class="pingc-wp-alert is-warn">
					<span>
						<?php
						echo esc_html(
							sprintf(
								/* translators: 1: Product title, 2: Remaining stock */
								__( 'Low stock: %1$s (%2$d left)', 'pingcommerce-for-whatsapp' ),
								$pingc_ls['title'],
								$pingc_ls['stock']
							)
						);
						?>
					</span>
					<?php if ( $pingc_ls['url'] ) : ?>
						<a href="<?php echo esc_url( $pingc_ls['url'] ); ?>"><?php esc_html_e( 'Restock', 'pingcommerce-for-whatsapp' ); ?> &rarr;</a>
					<?php endif; ?>
				</div>
			<?php endforeach; ?>
		<?php endif; ?>
	</div>

	<?php if ( ! empty( $pingc_summary['recent_orders'] ) ) : ?>
		<div class="pingc-wp-recent">
			<h4><?php esc_html_e( 'Recent Orders', 'pingcommerce-for-whatsapp' ); ?></h4>
			<ul>
				<?php foreach ( $pingc_summary['recent_orders'] as $pingc_ro ) : ?>
					<li>
						<span><strong>#<?php echo esc_html( $pingc_ro['order_number'] ); ?></strong> &middot; <?php echo esc_html( $pingc_ro['customer_name'] ); ?></span>
						<span>
							<strong><?php echo esc_html( pingc_format_price( $pingc_ro['total'] ) ); ?></strong>
							<span class="pingc-badge pingc-badge--<?php echo esc_attr( $pingc_ro['status'] ); ?>"><?php echo esc_html( ucfirst( $pingc_ro['status'] ) ); ?></span>
						</span>
					</li>
				<?php endforeach; ?>
			</ul>
		</div>
	<?php endif; ?>

	<div class="pingc-wp-actions">
		<a href="<?php echo esc_url( admin_url( 'admin.php?page=pingc-overview' ) ); ?>" class="button button-primary"><?php esc_html_e( 'Open Store Overview', 'pingcommerce-for-whatsapp' ); ?></a>
		<a href="<?php echo esc_url( admin_url( 'admin.php?page=pingc-orders' ) ); ?>" class="button"><?php esc_html_e( 'Manage Orders', 'pingcommerce-for-whatsapp' ); ?></a>
		<a href="<?php echo esc_url( admin_url( 'post-new.php?post_type=pingc_product' ) ); ?>" class="button"><?php esc_html_e( '+ Add Product', 'pingcommerce-for-whatsapp' ); ?></a>
	</div>
</div>
