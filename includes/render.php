<?php
/**
 * Front-end rendering shared by the shortcode and the block.
 *
 * @package TWDataToolsJobListings
 */

defined( 'ABSPATH' ) || exit;

/**
 * Render a job list.
 *
 * @param array $atts company, role, location, limit, remote, show_date, columns, since.
 * @return string HTML (escaped).
 */
function twdtjl_render_jobs( $atts ) {
	$a = wp_parse_args(
		(array) $atts,
		array(
			'company'   => '',
			'role'      => '',
			'location'  => '',
			'limit'     => 0,
			'remote'    => '',
			'show_date' => 'true',
			'columns'   => 1,
			'since'     => '',
		)
	);

	$args = twdtjl_filter_args( $a );
	if ( empty( $args ) ) {
		if ( current_user_can( 'edit_posts' ) ) {
			return '<p class="twdtjl-notice">' . esc_html__( 'TW Data Tools Job Listings: set company, role or location, for example [twdtjl_jobs company="aecom"].', 'twdatatools-job-listings' ) . '</p>';
		}
		return '';
	}

	$limit = absint( $a['limit'] );
	if ( $limit < 1 ) {
		$limit = twdtjl_default_limit();
	}
	$args['limit'] = min( $limit, twdtjl_max_limit() );

	$data = twdtjl_api_get_cached( '/v1/jobs', $args );
	wp_enqueue_style( 'twdtjl-style' );

	if ( is_wp_error( $data ) ) {
		$out = '<div class="twdtjl-jobs"><p class="twdtjl-notice">' . esc_html__( 'Job listings are temporarily unavailable. Please check back soon.', 'twdatatools-job-listings' ) . '</p></div>';
		if ( current_user_can( 'manage_options' ) ) {
			$out .= '<p class="twdtjl-notice">' . esc_html( $data->get_error_message() ) . '</p>';
		}
		return $out;
	}

	$rows = array_slice( twdtjl_extract_rows( $data ), 0, $args['limit'] );
	if ( empty( $rows ) ) {
		return '<div class="twdtjl-jobs"><p class="twdtjl-notice">' . esc_html__( 'No open positions found.', 'twdatatools-job-listings' ) . '</p></div>' . twdtjl_credit_html();
	}

	$columns   = max( 1, min( 3, absint( $a['columns'] ) ) );
	$show_date = twdtjl_bool( $a['show_date'] );

	$html  = '<div class="twdtjl-jobs twdtjl-cols-' . (int) $columns . '"><ul class="twdtjl-list">';
	foreach ( $rows as $job ) {
		if ( ! is_array( $job ) || empty( $job['title'] ) ) {
			continue;
		}
		$link = ! empty( $job['applyUrl'] ) ? $job['applyUrl'] : ( isset( $job['url'] ) ? $job['url'] : '' );
		$link = esc_url( $link, array( 'http', 'https' ) );

		$html .= '<li class="twdtjl-job">';
		if ( '' !== $link ) {
			$html .= '<a class="twdtjl-title" href="' . $link . '" rel="nofollow noopener" target="_blank">' . esc_html( $job['title'] ) . '</a>';
		} else {
			$html .= '<span class="twdtjl-title">' . esc_html( $job['title'] ) . '</span>';
		}

		$meta = array();
		if ( ! empty( $job['company'] ) ) {
			$meta[] = '<span class="twdtjl-company">' . esc_html( $job['company'] ) . '</span>';
		}
		if ( ! empty( $job['location'] ) ) {
			$meta[] = '<span class="twdtjl-location">' . esc_html( $job['location'] ) . '</span>';
		}
		if ( isset( $job['remote'] ) && true === $job['remote'] ) {
			$meta[] = '<span class="twdtjl-remote">' . esc_html__( 'Remote', 'twdatatools-job-listings' ) . '</span>';
		}
		if ( $show_date && ! empty( $job['postedAt'] ) && is_string( $job['postedAt'] ) ) {
			$ts = strtotime( $job['postedAt'] );
			if ( $ts ) {
				$meta[] = '<time class="twdtjl-date" datetime="' . esc_attr( gmdate( 'Y-m-d', $ts ) ) . '">' . esc_html( date_i18n( get_option( 'date_format' ), $ts ) ) . '</time>';
			}
		}
		if ( $meta ) {
			$html .= '<span class="twdtjl-meta">' . implode( '', $meta ) . '</span>'; // Each part is escaped above.
		}
		$html .= '</li>';
	}
	$html .= '</ul></div>';

	return $html . twdtjl_credit_html();
}

/**
 * Optional "Powered by" line. Off unless the site owner enables it in the
 * settings. Filter `twdtjl_credit_html` to change the markup.
 *
 * @return string
 */
function twdtjl_credit_html() {
	if ( ! get_option( 'twdtjl_show_credit', 0 ) ) {
		return '';
	}
	$html = '<p class="twdtjl-credit">' . sprintf(
		/* translators: %s: link to TW Data Tools */
		esc_html__( 'Powered by %s', 'twdatatools-job-listings' ),
		'<a href="' . esc_url( TWDTJL_SITE_URL ) . '" rel="noopener">TW Data Tools</a>'
	) . '</p>';
	return (string) apply_filters( 'twdtjl_credit_html', $html );
}
