<?php
/**
 * Plugin Name:          Woo Order Status SMS Template
 * Plugin URI:           https://github.com/asimcreative/woo-order-status-sms-template
 * Description:          Compose order status messages (processing, shipped, COD confirmation, delivered, cancelled) from English and Urdu templates with placeholders, preview them on the order screen and send them yourself with Copy or WhatsApp click-to-chat. No paid SMS API.
 * Version:              1.0.1
 * Requires at least:    6.6
 * Requires PHP:         7.4
 * Requires Plugins:     woocommerce
 * Author:               Muhammad Asim Saleem
 * Author URI:           https://www.asimsaleem.dev
 * License:              GPL-2.0-or-later
 * License URI:          https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:          woo-order-status-sms-template
 * Domain Path:          /languages
 * WC requires at least: 8.0
 * WC tested up to:      11.3
 *
 * @package AsimSaleem\WooOrderStatusSms
 */

defined( 'ABSPATH' ) || exit;

if ( defined( 'WOSST_VERSION' ) ) {
	return;
}

define( 'WOSST_VERSION', '1.0.1' );
define( 'WOSST_FILE', __FILE__ );
define( 'WOSST_DIR', __DIR__ . '/' );

/*
 * Small PSR-4 autoloader for the plugin's own classes. Composer is only used
 * for development tooling, so the plugin runs without a vendor directory.
 */
spl_autoload_register(
	static function ( $class_name ) {
		$prefix = 'AsimSaleem\\WooOrderStatusSms\\';
		if ( 0 !== strpos( $class_name, $prefix ) ) {
			return;
		}
		$relative = substr( $class_name, strlen( $prefix ) );
		$file     = WOSST_DIR . 'src/' . str_replace( '\\', '/', $relative ) . '.php';
		if ( is_readable( $file ) ) {
			require_once $file;
		}
	}
);

/*
 * Declare compatibility with High-Performance Order Storage. Orders are only
 * read and written through WC_Order methods, never through post meta.
 */
add_action(
	'before_woocommerce_init',
	static function () {
		if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', WOSST_FILE, true );
		}
	}
);

add_action( 'plugins_loaded', array( \AsimSaleem\WooOrderStatusSms\Plugin::class, 'boot' ) );
