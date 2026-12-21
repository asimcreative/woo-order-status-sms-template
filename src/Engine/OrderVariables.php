<?php
/**
 * Placeholder values for an order.
 *
 * @package AsimSaleem\WooOrderStatusSms
 */

namespace AsimSaleem\WooOrderStatusSms\Engine;

defined( 'ABSPATH' ) || exit;

/**
 * Builds the {placeholder} values from a WC_Order.
 *
 * Only public WC_Order methods are used (get_meta, get_billing_*, get_total,
 * ...), so it works with High-Performance Order Storage and can be tested
 * with a small stand-in object. Formatting that needs WordPress (prices,
 * dates, status names) is passed in as callables.
 */
final class OrderVariables {

	const META_TRACKING     = '_wosst_tracking_number';
	const META_COURIER      = '_wosst_courier';
	const META_TRACKING_URL = '_wosst_tracking_url';
	const META_LANGUAGE     = '_wosst_language';

	/**
	 * Meta key used by the WooCommerce Shipment Tracking extension.
	 */
	const SHIPMENT_TRACKING_META = '_wc_shipment_tracking_items';

	const MAX_ITEMS = 5;

	/**
	 * Values for every placeholder in MessageTypes::PLACEHOLDERS.
	 *
	 * @param object               $order   WC_Order (or anything with the same getters).
	 * @param array<string, mixed> $context store_name, support_phone and optional callables
	 *                                      format_money(float $amount, string $currency),
	 *                                      format_date($date), status_label(string $status).
	 * @return array<string, string>
	 */
	public static function from_order( $order, array $context = array() ) {
		$context = array_merge(
			array(
				'store_name'    => '',
				'support_phone' => '',
				'format_money'  => static function ( $amount, $currency ) {
					return trim( $currency . ' ' . number_format( (float) $amount, 2 ) );
				},
				'format_date'   => static function ( $date ) {
					return $date instanceof \DateTimeInterface ? $date->format( 'j M Y' ) : '';
				},
				'status_label'  => static function ( $status ) {
					return ucwords( str_replace( '-', ' ', (string) $status ) );
				},
			),
			$context
		);

		$first = trim( (string) $order->get_billing_first_name() );
		$last  = trim( (string) $order->get_billing_last_name() );
		if ( '' === $first && '' === $last && is_callable( array( $order, 'get_shipping_first_name' ) ) ) {
			$first = trim( (string) $order->get_shipping_first_name() );
			$last  = trim( (string) $order->get_shipping_last_name() );
		}

		$total    = call_user_func( $context['format_money'], (float) $order->get_total(), (string) $order->get_currency() );
		$tracking = self::tracking( $order );
		$due      = self::collects_cash( $order ) ? self::outstanding( $order ) : 0.0;

		return array(
			'name'           => trim( $first . ' ' . $last ),
			'first_name'     => $first,
			'order_number'   => (string) $order->get_order_number(),
			'total'          => (string) $total,
			'amount_due'     => $due > 0 ? (string) call_user_func( $context['format_money'], $due, (string) $order->get_currency() ) : '',
			'payment_method' => (string) $order->get_payment_method_title(),
			'items'          => self::items( $order ),
			'tracking'       => $tracking['number'],
			'courier'        => $tracking['courier'],
			'tracking_url'   => $tracking['url'],
			'status'         => (string) call_user_func( $context['status_label'], (string) $order->get_status() ),
			'date'           => (string) call_user_func( $context['format_date'], $order->get_date_created() ),
			'store_name'     => (string) $context['store_name'],
			'support_phone'  => (string) $context['support_phone'],
		);
	}

	/**
	 * Order total minus partial refunds, for example for an item that was out
	 * of stock and refunded before dispatch.
	 *
	 * @param object $order Order.
	 * @return float
	 */
	private static function outstanding( $order ) {
		$refunded = is_callable( array( $order, 'get_total_refunded' ) ) ? (float) $order->get_total_refunded() : 0.0;
		// Rounded, so 0.1 + 0.2 style leftovers do not count as an amount.
		return round( (float) $order->get_total() - $refunded, 4 );
	}

	/**
	 * Whether the courier still collects the total: cash on delivery orders
	 * that are not cancelled, refunded or failed.
	 *
	 * WooCommerce treats "processing" and "completed" as paid, but for cash
	 * on delivery the money is only collected at the door, and many stores
	 * mark orders "completed" when they hand them to the courier.
	 *
	 * @param object $order Order.
	 * @return bool
	 */
	public static function collects_cash( $order ) {
		if ( 'cod' !== $order->get_payment_method() ) {
			return false;
		}
		return ! in_array( (string) $order->get_status(), array( 'cancelled', 'refunded', 'failed', 'delivered' ), true );
	}

	/**
	 * Tracking number, courier and URL: this plugin's fields first, then the
	 * latest entry saved by the WooCommerce Shipment Tracking extension.
	 *
	 * @param object $order Order.
	 * @return array{number: string, courier: string, url: string}
	 */
	public static function tracking( $order ) {
		$result = array(
			'number'  => trim( (string) $order->get_meta( self::META_TRACKING ) ),
			'courier' => trim( (string) $order->get_meta( self::META_COURIER ) ),
			'url'     => trim( (string) $order->get_meta( self::META_TRACKING_URL ) ),
		);
		if ( '' !== $result['number'] ) {
			return $result;
		}

		$items = $order->get_meta( self::SHIPMENT_TRACKING_META );
		if ( ! is_array( $items ) || empty( $items ) ) {
			return $result;
		}
		$latest = end( $items );
		if ( ! is_array( $latest ) || empty( $latest['tracking_number'] ) ) {
			return $result;
		}

		$courier = '';
		if ( ! empty( $latest['custom_tracking_provider'] ) ) {
			$courier = (string) $latest['custom_tracking_provider'];
		} elseif ( ! empty( $latest['tracking_provider'] ) ) {
			$courier = ucwords( str_replace( array( '-', '_' ), ' ', (string) $latest['tracking_provider'] ) );
		}

		return array(
			'number'  => trim( (string) $latest['tracking_number'] ),
			'courier' => '' !== $result['courier'] ? $result['courier'] : $courier,
			'url'     => '' !== $result['url'] ? $result['url'] : trim( (string) ( isset( $latest['custom_tracking_link'] ) ? $latest['custom_tracking_link'] : '' ) ),
		);
	}

	/**
	 * "Lawn suit x2, Dupatta x1", at most five lines then "+N".
	 *
	 * @param object $order Order.
	 * @return string
	 */
	private static function items( $order ) {
		$parts = array();
		$extra = 0;
		foreach ( (array) $order->get_items() as $item ) {
			if ( count( $parts ) >= self::MAX_ITEMS ) {
				++$extra;
				continue;
			}
			$parts[] = trim( (string) $item->get_name() ) . ' x' . (int) $item->get_quantity();
		}
		return implode( ', ', $parts ) . ( $extra ? ' +' . $extra : '' );
	}
}
