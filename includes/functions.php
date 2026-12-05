<?php
/**
 * Helpers.
 *
 * @package TWDataToolsJobListings
 */

defined( 'ABSPATH' ) || exit;

/**
 * API base URL, no trailing slash.
 *
 * @return string
 */
function twdtjl_api_base() {
	return untrailingslashit( apply_filters( 'twdtjl_api_base', TWDTJL_API_BASE ) );
}

/**
 * API key in effect (empty = free tier).
 *
 * @return string
 */
function twdtjl_get_key() {
	return trim( (string) get_option( 'twdtjl_api_key', '' ) );
}

/**
 * Maximum rows per request for the current tier.
 *
 * @return int
 */
function twdtjl_max_limit() {
	return '' !== twdtjl_get_key() ? 1000 : 20;
}

/**
 * Default row limit from settings, clamped to the tier maximum.
 *
 * @return int
 */
function twdtjl_default_limit() {
	$limit = absint( get_option( 'twdtjl_default_limit', 20 ) );
	if ( $limit < 1 ) {
		$limit = 20;
	}
	return min( $limit, twdtjl_max_limit() );
}

/**
 * Cache lifetime in seconds.
 *
 * @param string $path API path.
 * @param array  $args Query args.
 * @return int
 */
function twdtjl_cache_ttl( $path = '', $args = array() ) {
	$hours = absint( get_option( 'twdtjl_cache_ttl', 6 ) );
	if ( $hours < 1 ) {
		$hours = 6;
	}
	return (int) apply_filters( 'twdtjl_cache_ttl', $hours * HOUR_IN_SECONDS, $path, $args );
}

/**
 * Loose boolean parser for shortcode attributes.
 *
 * @param mixed $value Value.
 * @return bool
 */
function twdtjl_bool( $value ) {
	return in_array( strtolower( trim( (string) $value ) ), array( '1', 'true', 'yes', 'on' ), true );
}

/**
 * Delete all cached API responses.
 */
function twdtjl_flush_cache() {
	global $wpdb;
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
	$wpdb->query(
		"DELETE FROM {$wpdb->options} WHERE option_name LIKE '\_transient\_twdtjl\_%' OR option_name LIKE '\_transient\_timeout\_twdtjl\_%'"
	);
}
