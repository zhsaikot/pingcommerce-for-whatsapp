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

			<button type="button" id="pingc-open-manual-order" class="pingc-btn pingc-btn--primary">
				<?php esc_html_e( '+ Add Order', 'pingcommerce-for-whatsapp' ); ?>
			</button>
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
						<th><?php esc_html_e( 'Product', 'pingcommerce-for-whatsapp' ); ?></th>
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
							<td>
								<div class="pingc-order-prod">
									<?php if ( ! empty( $pingc_o['thumb_url'] ) ) : ?>
										<img src="<?php echo esc_url( $pingc_o['thumb_url'] ); ?>" alt="" class="pingc-order-thumb" width="38" height="38" />
									<?php else : ?>
										<span class="pingc-order-thumb pingc-order-thumb--placeholder"><?php echo esc_html( $pingc_o['primary_item'] ? mb_substr( $pingc_o['primary_item'], 0, 1 ) : '#' ); ?></span>
									<?php endif; ?>
									<div class="pingc-order-prod__text">
										<span><?php echo esc_html( $pingc_o['primary_item'] ? $pingc_o['primary_item'] : '—' ); ?></span>
										<?php if ( ! empty( $pingc_o['item_count'] ) && (int) $pingc_o['item_count'] > 1 ) : ?>
											<div class="pingc-more-wrap">
												<button type="button" class="pingc-more-items-btn">
													<?php
													/* translators: %d: Number of additional items */
													echo esc_html( sprintf( __( '+%d more', 'pingcommerce-for-whatsapp' ), (int) $pingc_o['item_count'] - 1 ) );
													?>
												</button>
												<?php if ( ! empty( $pingc_o['extra_items'] ) ) : ?>
													<div class="pingc-more-popover" role="tooltip">
														<?php foreach ( $pingc_o['extra_items'] as $pingc_ex ) : ?>
															<div class="pingc-more-popover__item">
																<?php if ( ! empty( $pingc_ex['thumb_url'] ) ) : ?>
																	<img src="<?php echo esc_url( $pingc_ex['thumb_url'] ); ?>" alt="" class="pingc-more-popover__thumb" width="28" height="28" />
																<?php endif; ?>
																<span>
																	<?php
																	echo esc_html( $pingc_ex['qty'] . '× ' . $pingc_ex['name'] );
																	if ( '' !== $pingc_ex['variation'] ) {
																		echo ' <small>(' . esc_html( $pingc_ex['variation'] ) . ')</small>';
																	}
																	?>
																</span>
															</div>
														<?php endforeach; ?>
													</div>
												<?php endif; ?>
											</div>
										<?php endif; ?>
									</div>
								</div>
							</td>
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
								<select class="pingc-status-select pingc-status-select--<?php echo esc_attr( $pingc_o['status'] ); ?>" data-order-id="<?php echo esc_attr( (string) $pingc_o['id'] ); ?>" aria-label="<?php esc_attr_e( 'Order status', 'pingcommerce-for-whatsapp' ); ?>">
									<?php foreach ( $statuses as $pingc_skey => $pingc_slabel ) : ?>
										<option value="<?php echo esc_attr( $pingc_skey ); ?>" <?php selected( $pingc_o['status'], $pingc_skey ); ?>>
											<?php echo esc_html( $pingc_slabel ); ?>
										</option>
									<?php endforeach; ?>
								</select>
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
				<button type="button" id="pingc-modal-delete" class="pingc-btn pingc-btn--danger"><?php esc_html_e( 'Delete', 'pingcommerce-for-whatsapp' ); ?></button>
			</div>
		</div>
	</div>

	<?php
	$pingc_products = get_posts(
		array(
			'post_type'      => 'pingc_product',
			'post_status'    => 'publish',
			'posts_per_page' => 200,
			'orderby'        => 'title',
			'order'          => 'ASC',
		)
	);
	$pingc_settings = pingc_get_settings();
	?>
	<div id="pingc-manual-order-modal" class="pingc-modal" hidden>
		<div class="pingc-modal__backdrop"></div>
		<div class="pingc-modal__dialog" role="dialog" aria-modal="true" aria-labelledby="pingc-manual-title">
			<div class="pingc-modal__head">
				<h2 id="pingc-manual-title"><?php esc_html_e( 'Create Manual Order', 'pingcommerce-for-whatsapp' ); ?></h2>
				<button type="button" class="pingc-modal__close" aria-label="<?php esc_attr_e( 'Close', 'pingcommerce-for-whatsapp' ); ?>">&times;</button>
			</div>
			<form id="pingc-manual-order-form">
				<div class="pingc-modal__body pingc-manual-body">
					<div class="pingc-form-row">
						<div class="pingc-field">
							<label for="pingc_m_name"><?php esc_html_e( 'Customer Name *', 'pingcommerce-for-whatsapp' ); ?></label>
							<input type="text" id="pingc_m_name" name="customer_name" required class="pingc-input" placeholder="<?php esc_attr_e( 'e.g. Nusrat Jahan', 'pingcommerce-for-whatsapp' ); ?>" />
						</div>
						<div class="pingc-field">
							<label for="pingc_m_phone"><?php esc_html_e( 'Phone Number *', 'pingcommerce-for-whatsapp' ); ?></label>
							<input type="text" id="pingc_m_phone" name="phone" required class="pingc-input" placeholder="017XXXXXXXX" />
						</div>
					</div>

					<div class="pingc-field">
						<label for="pingc_m_address"><?php esc_html_e( 'Delivery Address *', 'pingcommerce-for-whatsapp' ); ?></label>
						<textarea id="pingc_m_address" name="address" rows="2" required class="pingc-input" placeholder="<?php esc_attr_e( 'House, Road, Area, City', 'pingcommerce-for-whatsapp' ); ?>"></textarea>
					</div>

					<div class="pingc-form-row pingc-form-row--3">
						<div class="pingc-field">
							<label for="pingc_m_delivery"><?php esc_html_e( 'Delivery Zone', 'pingcommerce-for-whatsapp' ); ?></label>
							<select id="pingc_m_delivery" name="delivery_method" class="pingc-input">
								<option value="inside_dhaka" data-fee="<?php echo esc_attr( (string) $pingc_settings['delivery_inside_fee'] ); ?>">
									<?php esc_html_e( 'Inside Dhaka', 'pingcommerce-for-whatsapp' ); ?> (<?php echo esc_html( pingc_format_price( $pingc_settings['delivery_inside_fee'] ) ); ?>)
								</option>
								<option value="outside_dhaka" data-fee="<?php echo esc_attr( (string) $pingc_settings['delivery_outside_fee'] ); ?>">
									<?php esc_html_e( 'Outside Dhaka', 'pingcommerce-for-whatsapp' ); ?> (<?php echo esc_html( pingc_format_price( $pingc_settings['delivery_outside_fee'] ) ); ?>)
								</option>
								<option value="pickup" data-fee="<?php echo esc_attr( (string) $pingc_settings['delivery_pickup_fee'] ); ?>">
									<?php esc_html_e( 'Store Pickup', 'pingcommerce-for-whatsapp' ); ?> (<?php echo esc_html( pingc_format_price( $pingc_settings['delivery_pickup_fee'] ) ); ?>)
								</option>
							</select>
						</div>
						<div class="pingc-field">
							<label for="pingc_m_payment"><?php esc_html_e( 'Payment Method', 'pingcommerce-for-whatsapp' ); ?></label>
							<select id="pingc_m_payment" name="payment_method" class="pingc-input">
								<option value="cod"><?php esc_html_e( 'Cash on Delivery', 'pingcommerce-for-whatsapp' ); ?></option>
								<option value="bkash"><?php esc_html_e( 'bKash', 'pingcommerce-for-whatsapp' ); ?></option>
								<option value="nagad"><?php esc_html_e( 'Nagad', 'pingcommerce-for-whatsapp' ); ?></option>
								<option value="bank"><?php esc_html_e( 'Bank Transfer', 'pingcommerce-for-whatsapp' ); ?></option>
							</select>
						</div>
						<div class="pingc-field">
							<label for="pingc_m_status"><?php esc_html_e( 'Initial Status', 'pingcommerce-for-whatsapp' ); ?></label>
							<select id="pingc_m_status" name="status" class="pingc-input">
								<?php foreach ( $statuses as $pingc_skey => $pingc_slabel ) : ?>
									<option value="<?php echo esc_attr( $pingc_skey ); ?>" <?php selected( $pingc_skey, 'confirmed' ); ?>>
										<?php echo esc_html( $pingc_slabel ); ?>
									</option>
								<?php endforeach; ?>
							</select>
						</div>
					</div>

					<div class="pingc-form-row">
						<div class="pingc-field">
							<label for="pingc_m_trxid"><?php esc_html_e( 'TrxID (Optional)', 'pingcommerce-for-whatsapp' ); ?></label>
							<input type="text" id="pingc_m_trxid" name="trxid" class="pingc-input" placeholder="e.g. BKS982341" />
						</div>
						<div class="pingc-field">
							<label for="pingc_m_note"><?php esc_html_e( 'Order Note (Optional)', 'pingcommerce-for-whatsapp' ); ?></label>
							<input type="text" id="pingc_m_note" name="order_note" class="pingc-input" placeholder="<?php esc_attr_e( 'Phone / WhatsApp note...', 'pingcommerce-for-whatsapp' ); ?>" />
						</div>
					</div>

					<div class="pingc-field">
						<label><?php esc_html_e( 'Order Items *', 'pingcommerce-for-whatsapp' ); ?></label>
						<div id="pingc-manual-items" class="pingc-var-rows"></div>
						<div>
							<button type="button" id="pingc-manual-add-item" class="pingc-btn pingc-btn--outline">
								<?php esc_html_e( '+ Add Item', 'pingcommerce-for-whatsapp' ); ?>
							</button>
						</div>
					</div>

					<div class="pingc-manual-total">
						<span><?php esc_html_e( 'Estimated Total:', 'pingcommerce-for-whatsapp' ); ?></span>
						<strong id="pingc-manual-total-val">0</strong>
					</div>
					<p id="pingc-manual-error" class="pingc-error" hidden></p>
				</div>

				<div class="pingc-modal__foot">
					<button type="button" class="pingc-btn pingc-btn--outline pingc-manual-cancel"><?php esc_html_e( 'Cancel', 'pingcommerce-for-whatsapp' ); ?></button>
					<button type="submit" id="pingc-manual-submit" class="pingc-btn pingc-btn--primary"><?php esc_html_e( 'Save Order', 'pingcommerce-for-whatsapp' ); ?></button>
				</div>
			</form>

			<template id="pingc-manual-item-tpl">
				<div class="pingc-manual-item-row">
					<select class="pingc-input pingc-m-prod" required>
						<option value=""><?php esc_html_e( 'Select product...', 'pingcommerce-for-whatsapp' ); ?></option>
						<?php
						foreach ( $pingc_products as $pingc_prod ) :
							$pingc_p_base = (float) get_post_meta( $pingc_prod->ID, '_pingc_price', true );
							$pingc_p_sale = get_post_meta( $pingc_prod->ID, '_pingc_sale_price', true );
							$pingc_p_prc  = ( '' !== $pingc_p_sale && (float) $pingc_p_sale > 0 ) ? (float) $pingc_p_sale : $pingc_p_base;
							$pingc_p_vars = get_post_meta( $pingc_prod->ID, '_pingc_variations', true );
							?>
							<option value="<?php echo esc_attr( (string) $pingc_prod->ID ); ?>" data-price="<?php echo esc_attr( (string) $pingc_p_prc ); ?>" data-vars="<?php echo esc_attr( (string) $pingc_p_vars ); ?>">
								<?php echo esc_html( $pingc_prod->post_title . ' (' . pingc_format_price( $pingc_p_prc ) . ')' ); ?>
							</option>
						<?php endforeach; ?>
					</select>
					<select class="pingc-input pingc-m-var" hidden>
						<option value=""><?php esc_html_e( 'Default', 'pingcommerce-for-whatsapp' ); ?></option>
					</select>
					<input type="number" min="1" value="1" class="pingc-input pingc-m-qty" aria-label="<?php esc_attr_e( 'Quantity', 'pingcommerce-for-whatsapp' ); ?>" />
					<button type="button" class="pingc-var-remove pingc-manual-rm-item" aria-label="<?php esc_attr_e( 'Remove item', 'pingcommerce-for-whatsapp' ); ?>">&times;</button>
				</div>
			</template>
		</div>
	</div>
</div>
