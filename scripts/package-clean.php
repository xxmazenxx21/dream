<?php
/**
 * Remove local test data from the COPY of the database that package.sh makes.
 *
 * Orders are only ever removed here, in the copy. The first check stops the script
 * on any other database, whoever runs it.
 *
 * @package dream
 */

if ( 'dream_package_copy' !== DB_NAME ) {
	WP_CLI::error( 'this only runs on the copy that scripts/package.sh makes' );
}

global $wpdb;

if ( $wpdb->get_var( 'SELECT DATABASE()' ) !== DB_NAME ) {
	WP_CLI::error( 'connected to an unexpected database' );
}

// Contact messages, orders, and WordPress's own leftovers.
$dream_types = "'dream_message','shop_order','shop_order_refund','shop_order_placehold','revision','auto-draft','customize_changeset'";
$wpdb->query( "DELETE FROM {$wpdb->posts} WHERE post_type IN ({$dream_types}) OR post_status = 'auto-draft'" );
$wpdb->query( "DELETE m FROM {$wpdb->postmeta} m LEFT JOIN {$wpdb->posts} p ON p.ID = m.post_id WHERE p.ID IS NULL" );
$wpdb->query( "DELETE FROM {$wpdb->comments}" );
$wpdb->query( "DELETE FROM {$wpdb->commentmeta}" );

$dream_tables = array(
	'wc_orders',
	'wc_orders_meta',
	'wc_order_addresses',
	'wc_order_operational_data',
	'wc_order_stats',
	'wc_order_product_lookup',
	'wc_order_tax_lookup',
	'wc_order_coupon_lookup',
	'wc_customer_lookup',
	'wc_download_log',
	'wc_reserved_stock',
	'wc_rate_limits',
	'wc_webhooks',
	'wc_admin_notes',
	'wc_admin_note_actions',
	'wc_product_download_directories',
	'woocommerce_order_items',
	'woocommerce_order_itemmeta',
	'woocommerce_payment_tokens',
	'woocommerce_payment_tokenmeta',
	'woocommerce_downloadable_product_permissions',
	'woocommerce_sessions',
	'woocommerce_api_keys',
	'woocommerce_log',
	'actionscheduler_actions',
	'actionscheduler_claims',
	'actionscheduler_logs',
	'rank_math_404_logs',
);
foreach ( $dream_tables as $dream_table ) {
	$dream_table = $wpdb->prefix . $dream_table;
	if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $dream_table ) ) ) === $dream_table ) {
		$wpdb->query( "DELETE FROM `{$dream_table}`" );
	}
}

// Customers made while testing. Whoever can manage the site stays.
foreach ( get_users( array( 'role__in' => array( 'customer', 'subscriber' ), 'fields' => 'ID' ) ) as $dream_user ) {
	$wpdb->delete( $wpdb->usermeta, array( 'user_id' => $dream_user ) );
	$wpdb->delete( $wpdb->users, array( 'ID' => $dream_user ) );
}
$wpdb->query( "DELETE FROM {$wpdb->usermeta} WHERE meta_key IN ('session_tokens','_application_passwords') OR meta_key LIKE '\\_woocommerce\\_persistent\\_cart%' OR meta_key LIKE '%community-events-location'" );

// Caches, and the scheduled tasks and rewrite rules WordPress makes again itself.
$wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE '\\_transient\\_%' OR option_name LIKE '\\_site\\_transient\\_%' OR option_name IN ('rewrite_rules','cron','recently_activated','recovery_keys')" );

// The developer's plugin does not go along.
$dream_plugins = array_values( array_diff( (array) maybe_unserialize( $wpdb->get_var( "SELECT option_value FROM {$wpdb->options} WHERE option_name = 'active_plugins'" ) ), array( 'query-monitor/query-monitor.php' ) ) );
$wpdb->update( $wpdb->options, array( 'option_value' => serialize( $dream_plugins ) ), array( 'option_name' => 'active_plugins' ) );

WP_CLI::success( 'the copy is clean' );
