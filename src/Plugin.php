<?php
/**
 * Plugin bootstrap.
 *
 * @package AsimSaleem\WooOrderStatusSms
 */

namespace AsimSaleem\WooOrderStatusSms;

defined( 'ABSPATH' ) || exit;

/**
 * Wires everything together once WooCommerce is available.
 */
final class Plugin {

	/**
	 * Whether boot() already ran.
	 *
	 * @var bool
	 */
	private static $booted = false;

	/**
	 * Boot on plugins_loaded.
	 *
	 * @return void
	 */
	public static function boot() {
		if ( self::$booted ) {
			return;
		}
		self::$booted = true;

		add_action( 'init', array( __CLASS__, 'load_textdomain' ) );

		if ( ! class_exists( 'WooCommerce' ) ) {
			add_action( 'admin_notices', array( __CLASS__, 'missing_woocommerce_notice' ) );
			return;
		}

		if ( is_admin() ) {
			( new Admin\SettingsTab() )->register();
			( new Admin\OrderMetaBox() )->register();
			( new Admin\Assets() )->register();
			( new Admin\Ajax() )->register();
			add_filter( 'plugin_action_links_' . plugin_basename( WOSST_FILE ), array( __CLASS__, 'action_links' ) );
		}
	}

	/**
	 * Load translations.
	 *
	 * @return void
	 */
	public static function load_textdomain() {
		load_plugin_textdomain( 'woo-order-status-sms-template', false, dirname( plugin_basename( WOSST_FILE ) ) . '/languages' );
	}

	/**
	 * Add a "Settings" link on the Plugins screen.
	 *
	 * @param array $links Links.
	 * @return array
	 */
	public static function action_links( $links ) {
		array_unshift(
			$links,
			sprintf(
				'<a href="%s">%s</a>',
				esc_url( admin_url( 'admin.php?page=wc-settings&tab=' . Admin\SettingsTab::TAB ) ),
				esc_html__( 'Settings', 'woo-order-status-sms-template' )
			)
		);
		return $links;
	}

	/**
	 * Admin notice when WooCommerce is not active.
	 *
	 * @return void
	 */
	public static function missing_woocommerce_notice() {
		if ( ! current_user_can( 'activate_plugins' ) ) {
			return;
		}
		printf(
			'<div class="notice notice-warning"><p>%s</p></div>',
			esc_html__( 'Woo Order Status SMS Template needs WooCommerce to be installed and active.', 'woo-order-status-sms-template' )
		);
	}
}
