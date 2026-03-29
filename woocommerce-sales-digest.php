<?php
/**
 * Plugin Name: Sales Digest for WooCommerce
 * Plugin URI:  https://es2.ltd/
 * Description: Automatically emails scheduled WooCommerce sales summaries with a CSV attachment.
 * Version:     1.0.1
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * Requires Plugins: woocommerce
 * Author:      S A Yusuf
 * Author URI:  https://es2.ltd
 * License:     GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: woocommerce-sales-digest
 * Domain Path: /languages
 *
 * WC requires at least: 8.0
 * WC tested up to: 8.6
 *
 * @package WSD
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Define plugin constants.
define( 'WSD_VERSION', '1.0.1' );
define( 'WSD_FILE', __FILE__ );
define( 'WSD_PLUGIN_DIR', plugin_dir_path( WSD_FILE ) );
define( 'WSD_PLUGIN_URL', untrailingslashit( plugins_url( '/', WSD_FILE ) ) );

require_once WSD_PLUGIN_DIR . 'includes/class-wsd-bootstrap.php';

/**
 * Initialize the plugin.
 */
function wsd_init() {
	\WSD\WSD_Bootstrap::get_instance();
}
add_action( 'plugins_loaded', 'wsd_init' );

/**
 * Declare HPOS compatibility.
 */
add_action(
	'before_woocommerce_init',
	function() {
		if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
		}
	}
);

/**
 * Activation hook.
 */
function wsd_activate() {
	if ( class_exists( '\WSD\WSD_Bootstrap' ) ) {
		\WSD\WSD_Bootstrap::on_activation();
	}
}
register_activation_hook( __FILE__, 'wsd_activate' );

/**
 * Deactivation hook.
 */
function wsd_deactivate() {
	if ( class_exists( '\WSD\WSD_Bootstrap' ) ) {
		\WSD\WSD_Bootstrap::on_deactivation();
	}
}
register_deactivation_hook( __FILE__, 'wsd_deactivate' );
