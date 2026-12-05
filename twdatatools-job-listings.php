<?php
/**
 * Plugin Name:       TW Data Tools Job Listings
 * Description:       Show live job listings from the free TW Data Tools job-data API with a shortcode or block. Works without an account; an optional API key raises the list size.
 * Version:           0.1.3
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            TW Data Tools
 * Author URI:        https://github.com/twdatatools
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       twdatatools-job-listings
 *
 * @package TWDataToolsJobListings
 */

defined( 'ABSPATH' ) || exit;

define( 'TWDTJL_VERSION', '0.1.3' );
define( 'TWDTJL_FILE', __FILE__ );
define( 'TWDTJL_DIR', plugin_dir_path( __FILE__ ) );
define( 'TWDTJL_URL', plugin_dir_url( __FILE__ ) );
define( 'TWDTJL_API_BASE', 'https://career-index-api.printfilestudio.workers.dev' );
define( 'TWDTJL_SITE_URL', 'https://open-career-index.printfilestudio.workers.dev' );

require_once TWDTJL_DIR . 'includes/functions.php';
require_once TWDTJL_DIR . 'includes/api.php';
require_once TWDTJL_DIR . 'includes/render.php';
require_once TWDTJL_DIR . 'includes/settings.php';

add_action( 'init', 'twdtjl_register_assets_and_block' );
add_shortcode( 'twdtjl_jobs', 'twdtjl_shortcode' );

/**
 * Register front-end style, editor script and the block.
 */
function twdtjl_register_assets_and_block() {
	wp_register_style( 'twdtjl-style', TWDTJL_URL . 'assets/css/twdtjl.css', array(), TWDTJL_VERSION );
	wp_register_script(
		'twdtjl-block-editor',
		TWDTJL_URL . 'blocks/jobs/editor.js',
		array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-server-side-render', 'wp-i18n' ),
		TWDTJL_VERSION,
		true
	);
	if ( function_exists( 'wp_set_script_translations' ) ) {
		wp_set_script_translations( 'twdtjl-block-editor', 'twdatatools-job-listings' );
	}
	register_block_type(
		TWDTJL_DIR . 'blocks/jobs',
		array( 'render_callback' => 'twdtjl_block_render' )
	);
}

/**
 * Block render callback.
 *
 * @param array $attributes Block attributes.
 * @return string
 */
function twdtjl_block_render( $attributes ) {
	return twdtjl_render_jobs( (array) $attributes );
}

/**
 * Shortcode callback.
 *
 * @param array $atts Shortcode attributes.
 * @return string
 */
function twdtjl_shortcode( $atts ) {
	return twdtjl_render_jobs( (array) $atts );
}
