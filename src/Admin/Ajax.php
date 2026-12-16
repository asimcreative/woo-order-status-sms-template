<?php
/**
 * Admin AJAX: live preview and "message sent" order notes.
 *
 * @package AsimSaleem\WooOrderStatusSms
 */

namespace AsimSaleem\WooOrderStatusSms\Admin;

use AsimSaleem\WooOrderStatusSms\MessageComposer;
use AsimSaleem\WooOrderStatusSms\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Both endpoints need the "wosst_ajax" nonce and permission to edit the
 * order.
 */
final class Ajax {

	const NONCE = 'wosst_ajax';

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function register() {
		add_action( 'wp_ajax_wosst_preview', array( $this, 'preview' ) );
		add_action( 'wp_ajax_wosst_log', array( $this, 'log' ) );
	}

	/**
	 * Re-compose every message with unsaved courier and tracking values.
	 *
	 * @return void
	 */
	public function preview() {
		$order = $this->order_from_request();
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- verified in order_from_request().
		$overrides = array();
		foreach ( array( 'courier', 'tracking', 'tracking_url' ) as $key ) {
			if ( isset( $_POST[ $key ] ) ) {
				$overrides[ $key ] = 'tracking_url' === $key
					? esc_url_raw( wp_unslash( $_POST[ $key ] ), array( 'http', 'https' ) )
					: sanitize_text_field( wp_unslash( $_POST[ $key ] ) );
			}
		}
		// phpcs:enable
		wp_send_json_success( array( 'messages' => MessageComposer::all( $order, $overrides ) ) );
	}

	/**
	 * Add a private order note saying which message was sent and how.
	 *
	 * @return void
	 */
	public function log() {
		$order = $this->order_from_request();
		if ( ! Settings::enabled( Settings::LOG_NOTES ) ) {
			wp_send_json_success( array( 'logged' => false ) );
		}
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- verified in order_from_request().
		$type     = isset( $_POST['type'] ) ? Settings::sanitize_type( sanitize_key( wp_unslash( $_POST['type'] ) ) ) : '';
		$language = isset( $_POST['language'] ) ? Settings::sanitize_language( sanitize_key( wp_unslash( $_POST['language'] ) ) ) : 'en';
		$channel  = isset( $_POST['channel'] ) ? sanitize_key( wp_unslash( $_POST['channel'] ) ) : '';
		// phpcs:enable

		$types     = Labels::types();
		$languages = Labels::languages();
		$channels  = array(
			'copy'     => __( 'copied', 'woo-order-status-sms-template' ),
			'whatsapp' => __( 'opened in WhatsApp', 'woo-order-status-sms-template' ),
			'sms'      => __( 'opened in the SMS app', 'woo-order-status-sms-template' ),
		);
		if ( '' === $type || ! isset( $channels[ $channel ] ) ) {
			wp_send_json_error( array( 'message' => __( 'Unknown message or channel.', 'woo-order-status-sms-template' ) ), 400 );
		}

		$user = wp_get_current_user();
		$note = sprintf(
			/* translators: 1: message type, 2: language, 3: how it was sent, 4: user display name. */
			__( 'Customer message "%1$s" (%2$s) %3$s by %4$s.', 'woo-order-status-sms-template' ),
			$types[ $type ],
			$languages[ $language ],
			$channels[ $channel ],
			$user && $user->exists() ? $user->display_name : __( 'a shop manager', 'woo-order-status-sms-template' )
		);
		$order->add_order_note( $note, 0, true );
		wp_send_json_success( array( 'logged' => true ) );
	}

	/**
	 * Check the nonce and capability and load the order, or stop.
	 *
	 * @return \WC_Order
	 */
	private function order_from_request() {
		check_ajax_referer( self::NONCE, 'nonce' );
		$order_id = isset( $_POST['order_id'] ) ? absint( wp_unslash( $_POST['order_id'] ) ) : 0;
		$order    = $order_id ? wc_get_order( $order_id ) : false;
		if ( ! $order || ! ( current_user_can( 'edit_shop_order', $order_id ) || current_user_can( 'edit_shop_orders' ) ) ) {
			wp_send_json_error( array( 'message' => __( 'You cannot edit this order.', 'woo-order-status-sms-template' ) ), 403 );
		}
		return $order;
	}
}
