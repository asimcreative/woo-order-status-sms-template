<?php
/**
 * Composes the messages for an order.
 *
 * @package AsimSaleem\WooOrderStatusSms
 */

namespace AsimSaleem\WooOrderStatusSms;

use AsimSaleem\WooOrderStatusSms\Engine\MessageLength;
use AsimSaleem\WooOrderStatusSms\Engine\MessageTypes;
use AsimSaleem\WooOrderStatusSms\Engine\OrderVariables;
use AsimSaleem\WooOrderStatusSms\Engine\Phone;
use AsimSaleem\WooOrderStatusSms\Engine\PriceText;
use AsimSaleem\WooOrderStatusSms\Engine\TemplateEngine;

defined( 'ABSPATH' ) || exit;

/**
 * Connects the framework-free engine to WordPress and WooCommerce
 * formatting: prices, dates, status names and the site title.
 */
final class MessageComposer {

	/**
	 * Placeholder values for an order.
	 *
	 * @param \WC_Order            $order     Order.
	 * @param array<string, mixed> $overrides Values that replace the order's, e.g. unsaved tracking fields.
	 * @return array<string, string>
	 */
	public static function vars( $order, array $overrides = array() ) {
		$vars = OrderVariables::from_order(
			$order,
			array(
				'store_name'    => wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ),
				'support_phone' => (string) get_option( Settings::SUPPORT_PHONE, '' ),
				'format_money'  => array( __CLASS__, 'plain_price' ),
				'format_date'   => static function ( $date ) {
					return $date ? wc_format_datetime( $date ) : '';
				},
				'status_label'  => 'wc_get_order_status_name',
			)
		);
		foreach ( $overrides as $key => $value ) {
			if ( array_key_exists( $key, $vars ) ) {
				$vars[ $key ] = sanitize_text_field( (string) $value );
			}
		}

		/**
		 * Filters the placeholder values for an order. Add your own keys to
		 * use them as {placeholders}.
		 *
		 * @param array<string, string> $vars  Values keyed by placeholder name.
		 * @param \WC_Order             $order Order.
		 */
		return apply_filters( 'wosst_message_vars', $vars, $order );
	}

	/**
	 * One message.
	 *
	 * @param \WC_Order             $order    Order.
	 * @param string                $type     Message type id.
	 * @param string                $language Language code.
	 * @param array<string, string> $vars     Values from vars().
	 * @return string
	 */
	public static function message( $order, $type, $language, array $vars ) {
		$text = TemplateEngine::render( Settings::template( $type, $language ), $vars );

		/**
		 * Filters a composed message.
		 *
		 * @param string    $text     Message.
		 * @param string    $type     Message type id.
		 * @param string    $language Language code.
		 * @param \WC_Order $order    Order.
		 */
		return (string) apply_filters( 'wosst_message', $text, $type, $language, $order );
	}

	/**
	 * Every message type in every language.
	 *
	 * @param \WC_Order            $order     Order.
	 * @param array<string, mixed> $overrides Placeholder overrides.
	 * @return array<string, array<string, string>>
	 */
	public static function all( $order, array $overrides = array() ) {
		$vars     = self::vars( $order, $overrides );
		$messages = array();
		foreach ( MessageTypes::ids() as $type ) {
			foreach ( MessageTypes::LANGUAGES as $language ) {
				$messages[ $type ][ $language ] = self::message( $order, $type, $language, $vars );
			}
		}
		return $messages;
	}

	/**
	 * The customer's number in international format, or ''.
	 *
	 * @param \WC_Order $order Order.
	 * @return string
	 */
	public static function phone( $order ) {
		$raw = $order->get_billing_phone();
		if ( '' === trim( (string) $raw ) && is_callable( array( $order, 'get_shipping_phone' ) ) ) {
			$raw = $order->get_shipping_phone();
		}
		return Phone::to_international( $raw, Settings::country_code(), $order->get_billing_country() );
	}

	/**
	 * Language for an order: saved on the order, otherwise the store default.
	 *
	 * @param \WC_Order $order Order.
	 * @return string
	 */
	public static function language( $order ) {
		$saved = $order->get_meta( OrderVariables::META_LANGUAGE );
		return in_array( $saved, MessageTypes::LANGUAGES, true ) ? $saved : Settings::default_language();
	}

	/**
	 * Suggested message type for the order's current status.
	 *
	 * @param \WC_Order $order Order.
	 * @return string
	 */
	public static function suggested_type( $order ) {
		$type = MessageTypes::suggest( $order->get_status(), $order->get_payment_method(), Settings::status_map(), Settings::enabled( Settings::COD_FIRST ) );
		return '' !== $type ? $type : MessageTypes::PROCESSING;
	}

	/**
	 * Price as plain, SMS-friendly text ("Rs 2,450.00"), using the store's
	 * price format.
	 *
	 * @param float  $amount   Amount.
	 * @param string $currency Currency code.
	 * @return string
	 */
	public static function plain_price( $amount, $currency ) {
		$html   = wc_price( $amount, array( 'currency' => $currency ) );
		$text   = html_entity_decode( wp_strip_all_tags( $html ), ENT_QUOTES, 'UTF-8' );
		$symbol = html_entity_decode( get_woocommerce_currency_symbol( $currency ), ENT_QUOTES, 'UTF-8' );

		/**
		 * Filters the price text used in messages.
		 *
		 * @param string $price    Price, e.g. "Rs 2,450.00".
		 * @param float  $amount   Amount.
		 * @param string $currency Currency code.
		 */
		return (string) apply_filters( 'wosst_price_text', PriceText::plain( $text, $symbol, $currency ), $amount, $currency );
	}

	/**
	 * Length details for the counter under the preview.
	 *
	 * @param string $text Message.
	 * @return array
	 */
	public static function length( $text ) {
		return MessageLength::analyze( $text );
	}
}
