<?php
/**
 * Fired when the plugin is uninstalled via WordPress Plugins screen.
 *
 * @package PingCommerce
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

$pingc_settings = get_option( 'pingc_settings', array() );
if ( empty( $pingc_settings['delete_data_on_uninstall'] ) ) {
	return;
}

global $wpdb;

$pingc_orders_tbl = $wpdb->prefix . 'pingc_orders';
$pingc_items_tbl  = $wpdb->prefix . 'pingc_order_items';

// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.DirectDatabaseQuery.SchemaChange
$wpdb->query( $wpdb->prepare( 'DROP TABLE IF EXISTS %i', $pingc_items_tbl ) );
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.DirectDatabaseQuery.SchemaChange
$wpdb->query( $wpdb->prepare( 'DROP TABLE IF EXISTS %i', $pingc_orders_tbl ) );

$pingc_products = get_posts(
	array(
		'post_type'      => 'pingc_product',
		'post_status'    => 'any',
		'posts_per_page' => -1,
		'fields'         => 'ids',
	)
);
foreach ( $pingc_products as $pingc_pid ) {
	wp_delete_post( (int) $pingc_pid, true );
}

delete_option( 'pingc_settings' );
delete_option( 'pingc_db_version' );
delete_option( 'pingc_rewrite_version' );
delete_option( 'pingc_order_seq' );
