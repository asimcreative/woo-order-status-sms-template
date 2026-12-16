<?php
/**
 * Message types, languages, placeholders and default templates.
 *
 * @package AsimSaleem\WooOrderStatusSms
 */

namespace AsimSaleem\WooOrderStatusSms\Engine;

defined( 'ABSPATH' ) || exit;

/**
 * The five order messages in English and Urdu, the placeholders they can
 * use and which message fits an order status.
 *
 * Framework-free: labels for the admin screens are translated in the Admin
 * classes, not here.
 */
final class MessageTypes {

	const PROCESSING = 'processing';
	const SHIPPED    = 'shipped';
	const COD        = 'cod_confirmation';
	const DELIVERED  = 'delivered';
	const CANCELLED  = 'cancelled';

	const LANGUAGES = array( 'en', 'ur' );

	/**
	 * Placeholders every template can use.
	 */
	const PLACEHOLDERS = array(
		'name',
		'first_name',
		'order_number',
		'total',
		'amount_due',
		'payment_method',
		'items',
		'tracking',
		'courier',
		'tracking_url',
		'status',
		'date',
		'store_name',
		'support_phone',
	);

	/**
	 * Message type ids in display order.
	 *
	 * @return string[]
	 */
	public static function ids() {
		return array( self::PROCESSING, self::COD, self::SHIPPED, self::DELIVERED, self::CANCELLED );
	}

	/**
	 * Whether a language is written right to left.
	 *
	 * @param string $language Language code.
	 * @return bool
	 */
	public static function is_rtl( $language ) {
		return 'ur' === $language;
	}

	/**
	 * Default status => message type map. Statuses are WooCommerce status
	 * slugs without "wc-". "shipped" and "delivered" cover custom statuses
	 * added by other plugins.
	 *
	 * @return array<string, string>
	 */
	public static function default_status_map() {
		return array(
			'pending'    => '',
			'on-hold'    => self::PROCESSING,
			'processing' => self::PROCESSING,
			'completed'  => self::SHIPPED,
			'shipped'    => self::SHIPPED,
			'delivered'  => self::DELIVERED,
			'cancelled'  => self::CANCELLED,
		);
	}

	/**
	 * The message that fits an order best.
	 *
	 * Cash on delivery orders that are not shipped yet get the COD
	 * confirmation, because confirming COD orders by phone or WhatsApp before
	 * dispatch cuts fake orders and returns.
	 *
	 * @param string                $status         Order status, with or without "wc-".
	 * @param string                $payment_method Payment method id (cod, bacs, ...).
	 * @param array<string, string> $map            Status => type map.
	 * @param bool                  $cod_first      Suggest the COD confirmation for unshipped COD orders.
	 * @return string Message type id, or '' when nothing fits.
	 */
	public static function suggest( $status, $payment_method, array $map, $cod_first = true ) {
		$status = preg_replace( '/^wc-/', '', (string) $status );
		if ( $cod_first && 'cod' === $payment_method && in_array( $status, array( 'pending', 'on-hold', 'processing' ), true ) ) {
			return self::COD;
		}
		$type = isset( $map[ $status ] ) ? $map[ $status ] : '';
		return in_array( $type, self::ids(), true ) ? $type : '';
	}

	/**
	 * Default template text.
	 *
	 * @param string $type     Message type id.
	 * @param string $language "en" or "ur".
	 * @return string
	 */
	public static function default_template( $type, $language ) {
		$templates = self::defaults();
		$language  = in_array( $language, self::LANGUAGES, true ) ? $language : 'en';
		return isset( $templates[ $type ][ $language ] ) ? $templates[ $type ][ $language ] : '';
	}

	/**
	 * All default templates.
	 *
	 * @return array<string, array<string, string>>
	 */
	public static function defaults() {
		return array(
			self::PROCESSING => array(
				'en' => 'Hi {name}, thank you for your order #{order_number} at {store_name}. We have received it and are preparing it now. Total: {total}.',
				'ur' => 'السلام علیکم {name}، {store_name} پر آپ کا آرڈر نمبر {order_number} موصول ہو گیا ہے اور تیار کیا جا رہا ہے۔ کل رقم: {total}۔ شکریہ!',
			),
			self::COD        => array(
				'en' => 'Hi {name}, we received your cash on delivery order #{order_number} for {total} at {store_name}. Please reply 1 to confirm or 2 to cancel.',
				'ur' => 'السلام علیکم {name}، {store_name} پر آپ کا کیش آن ڈیلیوری آرڈر نمبر {order_number} ({total}) موصول ہوا ہے۔ تصدیق کے لیے 1 اور منسوخی کے لیے 2 لکھ کر جواب دیں۔',
			),
			self::SHIPPED    => array(
				'en' => 'Hi {name}, your order #{order_number} is on its way.[ Courier: {courier}.][ Tracking number: {tracking}.][ Track it here: {tracking_url}][ Please keep {amount_due} ready at delivery.] - {store_name}',
				'ur' => '{name}، آپ کا آرڈر نمبر {order_number} روانہ کر دیا گیا ہے۔[ کوریئر: {courier}۔][ ٹریکنگ نمبر: {tracking}۔][ ٹریک کریں: {tracking_url}][ ڈیلیوری کے وقت {amount_due} تیار رکھیں۔] - {store_name}',
			),
			self::DELIVERED  => array(
				'en' => 'Hi {name}, your order #{order_number} has been delivered. Thank you for shopping with {store_name}![ Questions? Call {support_phone}.]',
				'ur' => '{name}، آپ کا آرڈر نمبر {order_number} ڈیلیور ہو گیا ہے۔ {store_name} سے خریداری کا شکریہ![ کسی سوال کے لیے {support_phone} پر رابطہ کریں۔]',
			),
			self::CANCELLED  => array(
				'en' => 'Hi {name}, your order #{order_number} at {store_name} has been cancelled. If this was a mistake, reply to this message and we will help.',
				'ur' => '{name}، {store_name} پر آپ کا آرڈر نمبر {order_number} منسوخ کر دیا گیا ہے۔ اگر یہ غلطی سے ہوا ہے تو اس پیغام کا جواب دیں، ہم مدد کریں گے۔',
			),
		);
	}
}
