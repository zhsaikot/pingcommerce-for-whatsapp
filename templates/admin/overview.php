<?php
/**
 * Admin Overview Dashboard Template.
 *
 * @package PingCommerce
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

include PINGC_PLUGIN_DIR . 'templates/admin/layout-header.php';

$pingc_product_count = wp_count_posts( 'pingc_product' );
$pingc_published     = isset( $pingc_product_count->publish ) ? (int) $pingc_product_count->publish : 0;

$pingc_daily_map = array();
if ( ! empty( $stats['daily'] ) ) {
	foreach ( $stats['daily'] as $pingc_d ) {
		$pingc_daily_map[ $pingc_d['day'] ] = (float) $pingc_d['rev'];
	}
}
$pingc_chart_days = array();
$pingc_max_rev    = 1.0;
for ( $pingc_i = 6; $pingc_i >= 0; $pingc_i-- ) {
	$pingc_date = gmdate( 'Y-m-d', strtotime( "-{$pingc_i} days" ) );
	$pingc_val  = isset( $pingc_daily_map[ $pingc_date ] ) ? $pingc_daily_map[ $pingc_date ] : 0.0;
	if ( $pingc_val > $pingc_max_rev ) {
		$pingc_max_rev = $pingc_val;
	}
	$pingc_chart_days[] = array(
		'label' => gmdate( 'D', strtotime( $pingc_date ) ),
		'value' => $pingc_val,
	);
}
?>
	<div class="pingc-kpi-grid">
		<div class="pingc-card pingc-kpi">
			<span class="pingc-kpi__label"><?php esc_html_e( 'Total Revenue', 'pingcommerce-for-whatsapp' ); ?></span>
			<strong class="pingc-kpi__value"><?php echo esc_html( pingc_format_price( $stats['revenue'] ) ); ?></strong>
			<span class="pingc-badge pingc-badge--delivered"><?php esc_html_e( 'Excludes cancelled', 'pingcommerce-for-whatsapp' ); ?></span>
		</div>
		<div class="pingc-card pingc-kpi">
			<span class="pingc-kpi__label"><?php esc_html_e( 'Total Orders', 'pingcommerce-for-whatsapp' ); ?></span>
			<strong class="pingc-kpi__value"><?php echo esc_html( (string) $stats['total_orders'] ); ?></strong>
			<span class="pingc-badge pingc-badge--new"><?php esc_html_e( 'WhatsApp Checkout', 'pingcommerce-for-whatsapp' ); ?></span>
		</div>
		<div class="pingc-card pingc-kpi">
			<span class="pingc-kpi__label"><?php esc_html_e( 'Active / Pending', 'pingcommerce-for-whatsapp' ); ?></span>
			<strong class="pingc-kpi__value"><?php echo esc_html( (string) $stats['pending'] ); ?></strong>
			<span class="pingc-badge pingc-badge--preparing"><?php esc_html_e( 'Needs attention', 'pingcommerce-for-whatsapp' ); ?></span>
		</div>
		<div class="pingc-card pingc-kpi">
			<span class="pingc-kpi__label"><?php esc_html_e( 'Published Products', 'pingcommerce-for-whatsapp' ); ?></span>
			<strong class="pingc-kpi__value"><?php echo esc_html( (string) $pingc_published ); ?></strong>
			<span class="pingc-badge pingc-badge--confirmed"><?php esc_html_e( 'Shortcode: [pingc_grid]', 'pingcommerce-for-whatsapp' ); ?></span>
		</div>
	</div>

	<div class="pingc-overview-split">
		<div class="pingc-card">
			<h2 class="pingc-card__title"><?php esc_html_e( '7-Day Revenue', 'pingcommerce-for-whatsapp' ); ?></h2>
			<svg viewBox="0 0 420 150" class="pingc-chart" role="img" aria-label="<?php esc_attr_e( '7-Day Revenue Chart', 'pingcommerce-for-whatsapp' ); ?>">
				<?php
				foreach ( $pingc_chart_days as $pingc_idx => $pingc_day ) :
					$pingc_bar_h = max( 8, (int) round( ( $pingc_day['value'] / $pingc_max_rev ) * 105 ) );
					$pingc_x     = 14 + ( $pingc_idx * 58 );
					$pingc_y     = 120 - $pingc_bar_h;
					$pingc_fill  = ( $pingc_day['value'] >= $pingc_max_rev && $pingc_day['value'] > 0 ) ? '#16a36a' : '#e8f7ef';
					?>
					<rect x="<?php echo esc_attr( (string) $pingc_x ); ?>" y="<?php echo esc_attr( (string) $pingc_y ); ?>" width="36" height="<?php echo esc_attr( (string) $pingc_bar_h ); ?>" rx="6" fill="<?php echo esc_attr( $pingc_fill ); ?>" />
					<text x="<?php echo esc_attr( (string) ( $pingc_x + 18 ) ); ?>" y="140" text-anchor="middle" font-size="11" fill="#778196"><?php echo esc_html( $pingc_day['label'] ); ?></text>
				<?php endforeach; ?>
			</svg>
		</div>

		<div class="pingc-card pingc-quick-actions">
			<h2 class="pingc-card__title"><?php esc_html_e( 'Quick Actions', 'pingcommerce-for-whatsapp' ); ?></h2>
			<a href="<?php echo esc_url( admin_url( 'post-new.php?post_type=pingc_product' ) ); ?>" class="pingc-btn pingc-btn--primary">
				<?php esc_html_e( '+ Add New Product', 'pingcommerce-for-whatsapp' ); ?>
			</a>
			<button type="button" id="pingc-demo-import-btn" class="pingc-btn pingc-btn--soft">
				<?php esc_html_e( 'Import 8 Demo Products', 'pingcommerce-for-whatsapp' ); ?>
			</button>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="pingc_export_csv" />
				<?php wp_nonce_field( 'pingc_export_csv_nonce' ); ?>
				<button type="submit" class="pingc-btn pingc-btn--outline pingc-btn--full">
					<?php esc_html_e( 'Export Orders CSV', 'pingcommerce-for-whatsapp' ); ?>
				</button>
			</form>
			<p id="pingc-demo-msg" class="pingc-muted"></p>
		</div>
	</div>

	<div class="pingc-card">
		<div class="pingc-card__head">
			<h2 class="pingc-card__title"><?php esc_html_e( 'Recent Orders', 'pingcommerce-for-whatsapp' ); ?></h2>
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=pingc-orders' ) ); ?>" class="pingc-link"><?php esc_html_e( 'View All Orders →', 'pingcommerce-for-whatsapp' ); ?></a>
		</div>
		<?php if ( empty( $recent_orders ) ) : ?>
			<p class="pingc-muted"><?php esc_html_e( 'No orders yet. Add [pingc_grid] to any page to start accepting WhatsApp orders.', 'pingcommerce-for-whatsapp' ); ?></p>
		<?php else : ?>
			<table class="pingc-table">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Order #', 'pingcommerce-for-whatsapp' ); ?></th>
						<th><?php esc_html_e( 'Customer', 'pingcommerce-for-whatsapp' ); ?></th>
						<th><?php esc_html_e( 'Payment', 'pingcommerce-for-whatsapp' ); ?></th>
						<th><?php esc_html_e( 'Total', 'pingcommerce-for-whatsapp' ); ?></th>
						<th><?php esc_html_e( 'Status', 'pingcommerce-for-whatsapp' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $recent_orders as $pingc_o ) : ?>
						<tr>
							<td><strong>#<?php echo esc_html( $pingc_o['order_number'] ); ?></strong></td>
							<td><?php echo esc_html( $pingc_o['customer_name'] . ' (' . $pingc_o['phone'] . ')' ); ?></td>
							<td><?php echo esc_html( strtoupper( $pingc_o['payment_method'] ) ); ?></td>
							<td><strong><?php echo esc_html( pingc_format_price( $pingc_o['total'] ) ); ?></strong></td>
							<td><span class="pingc-badge pingc-badge--<?php echo esc_attr( $pingc_o['status'] ); ?>"><?php echo esc_html( ucfirst( $pingc_o['status'] ) ); ?></span></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		<?php endif; ?>
	</div>
</div>
