<?php
/**
 * Admin scripts and styles for the order screen.
 *
 * @package AsimSaleem\WooOrderStatusSms
 */

namespace AsimSaleem\WooOrderStatusSms\Admin;

defined( 'ABSPATH' ) || exit;

/**
 * Loads assets only on the order edit screen.
 */
final class Assets {

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function register() {
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue' ) );
	}

	/**
	 * Enqueue on the order edit screen (legacy or HPOS).
	 *
	 * @return void
	 */
	public function enqueue() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || OrderMetaBox::screen_id() !== $screen->id ) {
			return;
		}

		$url = plugin_dir_url( WOSST_FILE ) . 'assets/';
		wp_enqueue_style( 'wosst-admin', $url . 'admin.css', array(), WOSST_VERSION );
		wp_enqueue_script( 'wosst-admin', $url . 'admin.js', array(), WOSST_VERSION, true );
		wp_localize_script(
			'wosst-admin',
			'wosstAdmin',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( Ajax::NONCE ),
				'i18n'    => array(
					/* translators: 1: characters, 2: SMS parts, 3: encoding. */
					'counter'    => __( '%1$d characters, %2$d SMS (%3$s)', 'woo-order-status-sms-template' ),
					'copied'     => __( 'Copied', 'woo-order-status-sms-template' ),
					'copyFailed' => __( 'Copy failed: select the text and copy it manually.', 'woo-order-status-sms-template' ),
					'copy'       => __( 'Copy', 'woo-order-status-sms-template' ),
				),
			)
		);
	}
}
