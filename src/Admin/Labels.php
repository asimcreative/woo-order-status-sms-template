<?php
/**
 * Translatable labels for message types, languages and placeholders.
 *
 * @package AsimSaleem\WooOrderStatusSms
 */

namespace AsimSaleem\WooOrderStatusSms\Admin;

use AsimSaleem\WooOrderStatusSms\Engine\MessageTypes;

defined( 'ABSPATH' ) || exit;

/**
 * Labels shown in the admin.
 */
final class Labels {

	/**
	 * Message type labels.
	 *
	 * @return array<string, string>
	 */
	public static function types() {
		return array(
			MessageTypes::PROCESSING => __( 'Order received (processing)', 'woo-order-status-sms-template' ),
			MessageTypes::COD        => __( 'COD confirmation', 'woo-order-status-sms-template' ),
			MessageTypes::SHIPPED    => __( 'Shipped', 'woo-order-status-sms-template' ),
			MessageTypes::DELIVERED  => __( 'Delivered', 'woo-order-status-sms-template' ),
			MessageTypes::CANCELLED  => __( 'Cancelled', 'woo-order-status-sms-template' ),
		);
	}

	/**
	 * When each message is meant to be sent.
	 *
	 * @return array<string, string>
	 */
	public static function type_descriptions() {
		return array(
			MessageTypes::PROCESSING => __( 'Sent when a prepaid order is received and being prepared.', 'woo-order-status-sms-template' ),
			MessageTypes::COD        => __( 'Asks cash on delivery customers to confirm before you dispatch. Confirming COD orders reduces fake orders and returns.', 'woo-order-status-sms-template' ),
			MessageTypes::SHIPPED    => __( 'Sent when the parcel is handed to the courier. Add the courier and tracking number on the order screen first.', 'woo-order-status-sms-template' ),
			MessageTypes::DELIVERED  => __( 'Thank-you message after delivery.', 'woo-order-status-sms-template' ),
			MessageTypes::CANCELLED  => __( 'Lets the customer know the order was cancelled.', 'woo-order-status-sms-template' ),
		);
	}

	/**
	 * Language labels.
	 *
	 * @return array<string, string>
	 */
	public static function languages() {
		return array(
			'en' => __( 'English', 'woo-order-status-sms-template' ),
			'ur' => __( 'Urdu', 'woo-order-status-sms-template' ),
		);
	}

	/**
	 * Placeholder descriptions, in MessageTypes::PLACEHOLDERS order.
	 *
	 * @return array<string, string>
	 */
	public static function placeholders() {
		return array(
			'name'           => __( 'Customer name (billing, or shipping when billing is empty)', 'woo-order-status-sms-template' ),
			'first_name'     => __( 'Customer first name', 'woo-order-status-sms-template' ),
			'order_number'   => __( 'Order number', 'woo-order-status-sms-template' ),
			'total'          => __( 'Order total', 'woo-order-status-sms-template' ),
			'amount_due'     => __( 'Amount to collect: the total minus refunds for cash on delivery orders that are not cancelled, refunded or delivered, otherwise empty', 'woo-order-status-sms-template' ),
			'payment_method' => __( 'Payment method title', 'woo-order-status-sms-template' ),
			'items'          => __( 'Products and quantities, e.g. "Lawn suit x2"', 'woo-order-status-sms-template' ),
			'tracking'       => __( 'Tracking number', 'woo-order-status-sms-template' ),
			'courier'        => __( 'Courier name', 'woo-order-status-sms-template' ),
			'tracking_url'   => __( 'Tracking link', 'woo-order-status-sms-template' ),
			'status'         => __( 'Order status', 'woo-order-status-sms-template' ),
			'date'           => __( 'Order date', 'woo-order-status-sms-template' ),
			'store_name'     => __( 'Store name (site title)', 'woo-order-status-sms-template' ),
			'support_phone'  => __( 'Support phone from these settings', 'woo-order-status-sms-template' ),
		);
	}
}
