<?php
/**
 * Clean Print-Ready HTML Invoice Template.
 *
 * @package PingCommerce
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="pingc-admin pingc-invoice-wrap">
	<div class="pingc-invoice-actions no-print">
		<button type="button" onclick="window.print()" class="pingc-btn pingc-btn--primary">
			<?php esc_html_e( 'Print Invoice', 'pingcommerce-for-whatsapp' ); ?>
		</button>
	</div>

	<div class="pingc-invoice">
		<div class="pingc-invoice__head">
			<div style="display:flex;align-items:center;gap:12px;">
				<?php $pingc_inv_logo = ! empty( $settings['dashboard_logo_url'] ) ? $settings['dashboard_logo_url'] : PINGC_PLUGIN_URL . 'assets/images/pingcommerce-icon.svg'; ?>
				<img src="<?php echo esc_url( $pingc_inv_logo ); ?>" alt="<?php echo esc_attr( $settings['store_name'] ); ?>" width="36" height="36" style="border-radius:8px;object-fit:contain;" />
				<div>
					<h1 style="margin:0;"><?php echo esc_html( $settings['store_name'] ); ?></h1>
					<p style="margin:2px 0 0;"><?php esc_html_e( 'Order Invoice', 'pingcommerce-for-whatsapp' ); ?></p>
				</div>
			</div>
			<div class="pingc-invoice__meta">
				<strong>#<?php echo esc_html( $order['order_number'] ); ?></strong><br />
				<span><?php echo esc_html( mysql2date( 'F j, Y g:i a', $order['created_at'] ) ); ?></span>
			</div>
		</div>

		<div class="pingc-invoice__customer">
			<div>
				<strong><?php esc_html_e( 'Bill & Deliver To:', 'pingcommerce-for-whatsapp' ); ?></strong><br />
				<?php echo esc_html( $order['customer_name'] ); ?><br />
				<?php echo esc_html( $order['phone'] ); ?><br />
				<?php echo nl2br( esc_html( $order['address'] ) ); ?>
			</div>
			<div>
				<strong><?php esc_html_e( 'Payment & Delivery:', 'pingcommerce-for-whatsapp' ); ?></strong><br />
				<?php echo esc_html( strtoupper( $order['payment_method'] ) ); ?>
				<?php if ( '' !== $order['trxid'] ) : ?>
					(<?php echo esc_html( $order['trxid'] ); ?>)
				<?php endif; ?>
				<br />
				<?php echo esc_html( PingC_Order_Manager::get_delivery_label( $order['delivery_method'] ) ); ?>
			</div>
		</div>

		<table class="pingc-table">
			<thead>
				<tr>
					<th><?php esc_html_e( 'Item', 'pingcommerce-for-whatsapp' ); ?></th>
					<th><?php esc_html_e( 'Qty', 'pingcommerce-for-whatsapp' ); ?></th>
					<th><?php esc_html_e( 'Price', 'pingcommerce-for-whatsapp' ); ?></th>
					<th><?php esc_html_e( 'Total', 'pingcommerce-for-whatsapp' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $order['items'] as $pingc_item ) : ?>
					<tr>
						<td>
							<?php echo esc_html( $pingc_item['product_name'] ); ?>
							<?php if ( '' !== $pingc_item['variation'] ) : ?>
								<small>(<?php echo esc_html( $pingc_item['variation'] ); ?>)</small>
							<?php endif; ?>
						</td>
						<td><?php echo esc_html( (string) $pingc_item['qty'] ); ?></td>
						<td><?php echo esc_html( pingc_format_price( $pingc_item['unit_price'] ) ); ?></td>
						<td><?php echo esc_html( pingc_format_price( $pingc_item['line_total'] ) ); ?></td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>

		<div class="pingc-invoice__totals">
			<p><?php esc_html_e( 'Subtotal:', 'pingcommerce-for-whatsapp' ); ?> <strong><?php echo esc_html( pingc_format_price( $order['subtotal'] ) ); ?></strong></p>
			<?php if ( (float) $order['discount'] > 0 ) : ?>
				<p><?php esc_html_e( 'Discount:', 'pingcommerce-for-whatsapp' ); ?> <strong>-<?php echo esc_html( pingc_format_price( $order['discount'] ) ); ?></strong></p>
			<?php endif; ?>
			<p><?php esc_html_e( 'Delivery:', 'pingcommerce-for-whatsapp' ); ?> <strong><?php echo esc_html( pingc_format_price( $order['delivery_fee'] ) ); ?></strong></p>
			<p class="pingc-invoice__grand"><?php esc_html_e( 'Total:', 'pingcommerce-for-whatsapp' ); ?> <strong><?php echo esc_html( pingc_format_price( $order['total'] ) ); ?></strong></p>
		</div>
	</div>
</div>
