<?php
/**
 * Remove plugin data on uninstall.
 *
 * @package TWDataToolsJobListings
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'twdtjl_api_key' );
delete_option( 'twdtjl_cache_ttl' );
delete_option( 'twdtjl_default_limit' );
delete_option( 'twdtjl_show_credit' );

global $wpdb;
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
$wpdb->query(
	"DELETE FROM {$wpdb->options} WHERE option_name LIKE '\_transient\_twdtjl\_%' OR option_name LIKE '\_transient\_timeout\_twdtjl\_%'"
);
