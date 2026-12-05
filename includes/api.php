<?php
/**
 * API client for the TW Data Tools job-data API (spec v1).
 *
 * @package TWDataToolsJobListings
 */

defined( 'ABSPATH' ) || exit;

/**
 * Uncached request to the API.
 *
 * @param string $path Path such as /v1/jobs.
 * @param array  $args Query args.
 * @param bool   $raw  Return the raw body (CSV) instead of decoded JSON.
 * @return array|string|WP_Error
 */
function twdtjl_api_request( $path, $args = array(), $raw = false ) {
	$url     = add_query_arg( array_map( 'strval', $args ), twdtjl_api_base() . $path );
	$headers = array(
		'Accept'     => $raw ? 'text/csv' : 'application/json',
		'User-Agent' => 'TWDataToolsJobListings/' . TWDTJL_VERSION . ' WordPress/' . get_bloginfo( 'version' ),
	);
	$key     = twdtjl_get_key();
	if ( '' !== $key ) {
		$headers['X-API-Key'] = $key; // Header, never the query string, so it is not logged in URLs.
	}

	$response = wp_remote_get(
		$url,
		array(
			'timeout' => 10,
			'headers' => $headers,
		)
	);
	if ( is_wp_error( $response ) ) {
		return $response;
	}

	$code = (int) wp_remote_retrieve_response_code( $response );
	$body = wp_remote_retrieve_body( $response );

	if ( 200 !== $code ) {
		$message = sprintf(
			/* translators: %d: HTTP status code */
			__( 'The data service answered with HTTP %d.', 'twdatatools-job-listings' ),
			$code
		);
		$data = json_decode( $body, true );
		if ( is_array( $data ) && isset( $data['error']['message'] ) && is_string( $data['error']['message'] ) ) {
			$message = $data['error']['message'];
		}
		return new WP_Error( 'twdtjl_http_' . $code, $message, array( 'status' => $code ) );
	}

	if ( $raw ) {
		return (string) $body;
	}

	$data = json_decode( $body, true );
	if ( ! is_array( $data ) ) {
		return new WP_Error( 'twdtjl_bad_json', __( 'The data service returned an unreadable response.', 'twdatatools-job-listings' ) );
	}
	return $data;
}

/**
 * Cached GET. Falls back to a stale copy (up to 7 days) if the API is down.
 *
 * @param string $path Path.
 * @param array  $args Query args.
 * @return array|WP_Error
 */
function twdtjl_api_get_cached( $path, $args = array() ) {
	ksort( $args );
	$hash  = md5( twdtjl_api_base() . $path . wp_json_encode( $args ) . ( '' !== twdtjl_get_key() ? 'k' : 'f' ) );
	$fresh = get_transient( 'twdtjl_' . $hash );
	if ( is_array( $fresh ) ) {
		return $fresh;
	}

	$result = twdtjl_api_request( $path, $args );
	if ( is_wp_error( $result ) ) {
		$stale = get_transient( 'twdtjl_s_' . $hash );
		if ( is_array( $stale ) ) {
			return $stale;
		}
		return $result;
	}

	set_transient( 'twdtjl_' . $hash, $result, twdtjl_cache_ttl( $path, $args ) );
	set_transient( 'twdtjl_s_' . $hash, $result, 7 * DAY_IN_SECONDS );
	return $result;
}

/**
 * Pull the list of jobs out of a /v1/jobs response. The spec does not fix the
 * envelope, so accept a bare list or an object with jobs/items/data.
 *
 * @param array $data Decoded response.
 * @return array
 */
function twdtjl_extract_rows( $data ) {
	if ( isset( $data[0] ) || array() === $data ) {
		return is_array( $data ) ? $data : array();
	}
	foreach ( array( 'jobs', 'items', 'data', 'results' ) as $k ) {
		if ( isset( $data[ $k ] ) && is_array( $data[ $k ] ) ) {
			return $data[ $k ];
		}
	}
	return array();
}

/**
 * Reduce raw params to the single filter the API accepts (company > role > location).
 *
 * @param array $p Params with company/role/location/since/remote.
 * @return array Query args, empty if no filter was given.
 */
function twdtjl_filter_args( $p ) {
	$args = array();
	foreach ( array( 'company', 'role', 'location' ) as $k ) {
		if ( ! empty( $p[ $k ] ) ) {
			$args[ $k ] = sanitize_title( $p[ $k ] );
			break;
		}
	}
	if ( empty( $args ) ) {
		return array();
	}
	if ( ! empty( $p['remote'] ) ) {
		$args['remote'] = 'true';
	}
	if ( '' !== twdtjl_get_key() && ! empty( $p['since'] ) && preg_match( '/^\d{4}-\d{2}-\d{2}$/', $p['since'] ) ) {
		$args['since'] = $p['since'];
	}
	return $args;
}
