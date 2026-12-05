<?php
/**
 * Settings page, connection test (REST) and cache clearing.
 *
 * @package TWDataToolsJobListings
 */

defined( 'ABSPATH' ) || exit;

add_action( 'admin_menu', 'twdtjl_settings_menu' );
add_action( 'admin_init', 'twdtjl_register_settings' );
add_action( 'rest_api_init', 'twdtjl_register_rest' );
add_action( 'admin_enqueue_scripts', 'twdtjl_admin_assets' );
add_action( 'admin_post_twdtjl_clear_cache', 'twdtjl_handle_clear_cache' );
add_filter( 'plugin_action_links_' . plugin_basename( TWDTJL_FILE ), 'twdtjl_action_links' );

/**
 * Add the Settings menu item.
 */
function twdtjl_settings_menu() {
	add_options_page(
		__( 'TW Data Tools Job Listings', 'twdatatools-job-listings' ),
		__( 'TW Data Tools Job Listings', 'twdatatools-job-listings' ),
		'manage_options',
		'twdtjl-settings',
		'twdtjl_render_settings_page'
	);
}

/**
 * Plugin list "Settings" link.
 *
 * @param array $links Links.
 * @return array
 */
function twdtjl_action_links( $links ) {
	array_unshift( $links, '<a href="' . esc_url( admin_url( 'options-general.php?page=twdtjl-settings' ) ) . '">' . esc_html__( 'Settings', 'twdatatools-job-listings' ) . '</a>' );
	return $links;
}

/**
 * Register options.
 */
function twdtjl_register_settings() {
	register_setting(
		'twdtjl_settings',
		'twdtjl_api_key',
		array(
			'type'              => 'string',
			'sanitize_callback' => 'twdtjl_sanitize_key',
			'default'           => '',
		)
	);
	register_setting(
		'twdtjl_settings',
		'twdtjl_cache_ttl',
		array(
			'type'              => 'integer',
			'sanitize_callback' => 'twdtjl_sanitize_ttl',
			'default'           => 6,
		)
	);
	register_setting(
		'twdtjl_settings',
		'twdtjl_show_credit',
		array(
			'type'              => 'integer',
			'sanitize_callback' => 'twdtjl_sanitize_checkbox',
			'default'           => 0,
		)
	);
	register_setting(
		'twdtjl_settings',
		'twdtjl_default_limit',
		array(
			'type'              => 'integer',
			'sanitize_callback' => 'twdtjl_sanitize_limit',
			'default'           => 20,
		)
	);
}

/**
 * Checkbox to 0 or 1.
 *
 * @param mixed $value Raw value.
 * @return int
 */
function twdtjl_sanitize_checkbox( $value ) {
	return empty( $value ) ? 0 : 1;
}

/**
 * Sanitize the API key and clear cached data (a new key changes results).
 *
 * @param mixed $value Raw value.
 * @return string
 */
function twdtjl_sanitize_key( $value ) {
	twdtjl_flush_cache();
	return preg_replace( '/[^A-Za-z0-9_\-\.]/', '', trim( (string) $value ) );
}

/**
 * Cache hours, 1 to 168.
 *
 * @param mixed $value Raw value.
 * @return int
 */
function twdtjl_sanitize_ttl( $value ) {
	return max( 1, min( 168, absint( $value ) ) );
}

/**
 * Default limit, 1 to 1000 (tier cap applies at request time).
 *
 * @param mixed $value Raw value.
 * @return int
 */
function twdtjl_sanitize_limit( $value ) {
	return max( 1, min( 1000, absint( $value ) ) );
}

/**
 * Load admin JS on our settings page only.
 *
 * @param string $hook Current admin page hook.
 */
function twdtjl_admin_assets( $hook ) {
	if ( 'settings_page_twdtjl-settings' !== $hook ) {
		return;
	}
	wp_enqueue_script( 'twdtjl-admin', TWDTJL_URL . 'assets/js/admin.js', array(), TWDTJL_VERSION, true );
	wp_localize_script(
		'twdtjl-admin',
		'twdtjlAdmin',
		array(
			'url'     => esc_url_raw( rest_url( 'twdtjl/v1/test' ) ),
			'nonce'   => wp_create_nonce( 'wp_rest' ),
			'working' => __( 'Testing...', 'twdatatools-job-listings' ),
			'failed'  => __( 'Request failed.', 'twdatatools-job-listings' ),
		)
	);
}

/**
 * REST route for the "Test connection" button.
 */
function twdtjl_register_rest() {
	register_rest_route(
		'twdtjl/v1',
		'/test',
		array(
			'methods'             => 'POST',
			'callback'            => 'twdtjl_rest_test',
			'permission_callback' => function () {
				return current_user_can( 'manage_options' );
			},
		)
	);
}

/**
 * Call /v1/meta (uncached) and report. The REST cookie nonce (X-WP-Nonce) is
 * verified by core before this runs.
 *
 * @return WP_REST_Response
 */
function twdtjl_rest_test() {
	$res = twdtjl_api_request( '/v1/meta' );
	if ( is_wp_error( $res ) ) {
		return new WP_REST_Response(
			array(
				'ok'      => false,
				'message' => $res->get_error_message(),
			),
			200
		);
	}
	$jobs      = isset( $res['jobs'] ) ? (int) $res['jobs'] : 0;
	$companies = isset( $res['companies'] ) ? (int) $res['companies'] : 0;
	return new WP_REST_Response(
		array(
			'ok'      => true,
			'message' => sprintf(
				/* translators: 1: number of jobs, 2: number of companies */
				__( 'Connected. Index has %1$s jobs from %2$s companies.', 'twdatatools-job-listings' ),
				number_format_i18n( $jobs ),
				number_format_i18n( $companies )
			),
		),
		200
	);
}

/**
 * Clear-cache handler.
 */
function twdtjl_handle_clear_cache() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You are not allowed to do this.', 'twdatatools-job-listings' ), 403 );
	}
	check_admin_referer( 'twdtjl_clear_cache' );
	twdtjl_flush_cache();
	wp_safe_redirect( admin_url( 'options-general.php?page=twdtjl-settings&twdtjl_cleared=1' ) );
	exit;
}

/**
 * Render the settings page.
 */
function twdtjl_render_settings_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'TW Data Tools Job Listings', 'twdatatools-job-listings' ); ?></h1>
		<?php if ( isset( $_GET['twdtjl_cleared'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
			<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Cache cleared.', 'twdatatools-job-listings' ); ?></p></div>
		<?php endif; ?>

		<p><?php esc_html_e( 'Shortcode example:', 'twdatatools-job-listings' ); ?> <code>[twdtjl_jobs company="aecom" limit="20"]</code></p>

		<form method="post" action="options.php">
			<?php settings_fields( 'twdtjl_settings' ); ?>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="twdtjl_api_key"><?php esc_html_e( 'API key (optional)', 'twdatatools-job-listings' ); ?></label></th>
					<td>
						<input type="password" id="twdtjl_api_key" name="twdtjl_api_key" class="regular-text" autocomplete="off" value="<?php echo esc_attr( get_option( 'twdtjl_api_key', '' ) ); ?>" />
						<p class="description">
							<?php esc_html_e( 'Optional. Without a key the data service returns up to 20 jobs per request. If you have a key for a paid plan of the data service, enter it here to allow longer lists and the since filter. The key is sent to the data service in a request header.', 'twdatatools-job-listings' ); ?>
						</p>
						<p class="description">
							<?php esc_html_e( 'Where to get an API key:', 'twdatatools-job-listings' ); ?>
							<a href="<?php echo esc_url( 'https://career-index-api.printfilestudio.workers.dev/buy?plan=starter&src=wp' ); ?>" target="_blank" rel="nofollow noopener"><?php esc_html_e( 'Get a Starter API key (US$29/month) from the TW Data Tools data service', 'twdatatools-job-listings' ); ?></a>.
							<?php esc_html_e( 'The plugin works without a key.', 'twdatatools-job-listings' ); ?>
						</p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="twdtjl_cache_ttl"><?php esc_html_e( 'Cache (hours)', 'twdatatools-job-listings' ); ?></label></th>
					<td><input type="number" min="1" max="168" id="twdtjl_cache_ttl" name="twdtjl_cache_ttl" value="<?php echo esc_attr( (int) get_option( 'twdtjl_cache_ttl', 6 ) ); ?>" class="small-text" /></td>
				</tr>
				<tr>
					<th scope="row"><label for="twdtjl_default_limit"><?php esc_html_e( 'Default number of jobs', 'twdatatools-job-listings' ); ?></label></th>
					<td>
						<input type="number" min="1" max="1000" id="twdtjl_default_limit" name="twdtjl_default_limit" value="<?php echo esc_attr( (int) get_option( 'twdtjl_default_limit', 20 ) ); ?>" class="small-text" />
						<p class="description"><?php esc_html_e( 'Used when a shortcode or block has no limit. Capped at 20 without an API key.', 'twdatatools-job-listings' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Credit link', 'twdatatools-job-listings' ); ?></th>
					<td>
						<label for="twdtjl_show_credit">
							<input type="checkbox" id="twdtjl_show_credit" name="twdtjl_show_credit" value="1" <?php checked( 1, (int) get_option( 'twdtjl_show_credit', 0 ) ); ?> />
							<?php esc_html_e( 'Show a small "Powered by TW Data Tools" link under job lists', 'twdatatools-job-listings' ); ?>
						</label>
						<p class="description"><?php esc_html_e( 'Off by default.', 'twdatatools-job-listings' ); ?></p>
					</td>
				</tr>
			</table>
			<?php submit_button(); ?>
		</form>

		<h2><?php esc_html_e( 'Connection', 'twdatatools-job-listings' ); ?></h2>
		<p>
			<button type="button" class="button" id="twdtjl-test"><?php esc_html_e( 'Test connection', 'twdatatools-job-listings' ); ?></button>
			<span id="twdtjl-test-result" role="status" style="margin-left:1em;"></span>
		</p>

		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="twdtjl_clear_cache" />
			<?php wp_nonce_field( 'twdtjl_clear_cache' ); ?>
			<?php submit_button( __( 'Clear cache', 'twdatatools-job-listings' ), 'secondary', 'submit', false ); ?>
		</form>
	</div>
	<?php
}
