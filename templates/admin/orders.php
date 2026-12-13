<?php
/**
 * Admin Orders Management & Detail Modal Template.
 *
 * @package PingCommerce
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

include PINGC_PLUGIN_DIR . 'templates/admin/layout-header.php';
?>
	<div class="pingc-card pingc-toolbar">
		<div class="pingc-filter-pills">
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=pingc-orders' ) ); ?>" class="pingc-pill <?php echo 'all' === $status_filter ? 'is-active' : ''; ?>">
				<?php esc_html_e( 'All', 'pingcommerce-for-whatsapp' ); ?>
			</a>
			<?php foreach ( $statuses as $pingc_skey => $pingc_slabel ) : ?>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=pingc-orders&status=' . $pingc_skey ) ); ?>" class="pingc-pill <?php echo $status_filter === $pingc_skey ? 'is-active' : ''; ?>">
					<?php echo esc_html( $pingc_slabel ); ?>
				</a>
			<?php endforeach; ?>
		</div>

		<div class="pingc-toolbar__actions">
			<form method="get" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>" class="pingc-search-form">
				<input type="hidden" name="page" value="pingc-orders" />
				<input type="search" name="s" value="<?php echo esc_attr( $search ); ?>" placeholder="<?php esc_attr_e( 'Order # or phone...', 'pingcommerce-for-whatsapp' ); ?>" class="pingc-input" />
				<button type="submit" class="pingc-btn pingc-btn--outline"><?php esc_html_e( 'Search', 'pingcommerce-for-whatsapp' ); ?></button>
			</form>

			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="pingc_export_csv" />
				<?php wp_nonce_field( 'pingc_export_csv_nonce' ); ?>
				<button type="submit" class="pingc-btn pingc-btn--soft"><?php esc_html_e( 'Export CSV', 'pingcommerce-for-whatsapp' ); ?></button>
			</form>
		</div>
	</div>

	<div class="pingc-card">
		<?php if ( empty( $orders ) ) : ?>
			<p class="pingc-muted"><?php esc_html_e( 'No orders match the current filter.', 'pingcommerce-for-whatsapp' ); ?></p>
		<?php else : ?>
			<table class="pingc-table">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Order #', 'pingcommerce-for-whatsapp' ); ?></th>
						<th><?php esc_html_e( 'Customer', 'pingcommerce-for-whatsapp' ); ?></th>
						<th><?php esc_html_e( 'Phone', 'pingcommerce-for-whatsapp' ); ?></th>
						<th><?php esc_html_e( 'Payment / TrxID', 'pingcommerce-for-whatsapp' ); ?></th>
						<th><?php esc_html_e( 'Total', 'pingcommerce-for-whatsapp' ); ?></th>
						<th><?php esc_html_e( 'Status', 'pingcommerce-for-whatsapp' ); ?></th>
						<th><?php esc_html_e( 'Date', 'pingcommerce-for-whatsapp' ); ?></th>
						<th><?php esc_html_e( 'Action', 'pingcommerce-for-whatsapp' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $orders as $pingc_o ) : ?>
						<tr data-order-row="<?php echo esc_attr( (string) $pingc_o['id'] ); ?>">
							<td><strong>#<?php echo esc_html( $pingc_o['order_number'] ); ?></strong></td>
							<td><?php echo esc_html( $pingc_o['customer_name'] ); ?></td>
							<td><?php echo esc_html( $pingc_o['phone'] ); ?></td>
							<td>
								<?php
								echo esc_html( strtoupper( $pingc_o['payment_method'] ) );
								if ( '' !== $pingc_o['trxid'] ) {
									echo ' · <code>' . esc_html( $pingc_o['trxid'] ) . '</code>';
								}
								?>
							</td>
							<td><strong><?php echo esc_html( pingc_format_price( $pingc_o['total'] ) ); ?></strong></td>
							<td>
								<span class="pingc-badge pingc-badge--<?php echo esc_attr( $pingc_o['status'] ); ?>" data-row-badge="<?php echo esc_attr( (string) $pingc_o['id'] ); ?>">
									<?php echo esc_html( isset( $statuses[ $pingc_o['status'] ] ) ? $statuses[ $pingc_o['status'] ] : ucfirst( $pingc_o['status'] ) ); ?>
								</span>
							</td>
							<td><?php echo esc_html( mysql2date( 'M j, g:i a', $pingc_o['created_at'] ) ); ?></td>
							<td>
								<button type="button" class="pingc-btn pingc-btn--outline pingc-view-order" data-order-id="<?php echo esc_attr( (string) $pingc_o['id'] ); ?>">
									<?php esc_html_e( 'View', 'pingcommerce-for-whatsapp' ); ?>
								</button>
							</td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		<?php endif; ?>
	</div>

	<div id="pingc-order-modal" class="pingc-modal" hidden>
		<div class="pingc-modal__backdrop"></div>
		<div class="pingc-modal__dialog" role="dialog" aria-modal="true" aria-labelledby="pingc-modal-title">
			<div class="pingc-modal__head">
				<h2 id="pingc-modal-title"><?php esc_html_e( 'Order Details', 'pingcommerce-for-whatsapp' ); ?></h2>
				<button type="button" class="pingc-modal__close" aria-label="<?php esc_attr_e( 'Close', 'pingcommerce-for-whatsapp' ); ?>">&times;</button>
			</div>
			<div id="pingc-modal-body" class="pingc-modal__body"></div>
			<div class="pingc-modal__foot">
				<select id="pingc-modal-status" class="pingc-input">
					<?php foreach ( $statuses as $pingc_skey => $pingc_slabel ) : ?>
						<option value="<?php echo esc_attr( $pingc_skey ); ?>"><?php echo esc_html( $pingc_slabel ); ?></option>
					<?php endforeach; ?>
				</select>
				<button type="button" id="pingc-modal-save-status" class="pingc-btn pingc-btn--outline"><?php esc_html_e( 'Update Status', 'pingcommerce-for-whatsapp' ); ?></button>
				<a id="pingc-modal-wa-reply" href="#" target="_blank" rel="noopener" class="pingc-btn pingc-btn--primary"><?php esc_html_e( 'Reply on WhatsApp', 'pingcommerce-for-whatsapp' ); ?></a>
				<a id="pingc-modal-print" href="#" target="_blank" rel="noopener" class="pingc-btn pingc-btn--soft"><?php esc_html_e( 'Print Invoice', 'pingcommerce-for-whatsapp' ); ?></a>
			</div>
		</div>
	</div>
</div>
