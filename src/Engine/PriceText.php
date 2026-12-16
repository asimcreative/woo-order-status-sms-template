<?php
/**
 * Prices as SMS-friendly text.
 *
 * @package AsimSaleem\WooOrderStatusSms
 */

namespace AsimSaleem\WooOrderStatusSms\Engine;

defined( 'ABSPATH' ) || exit;

/**
 * WooCommerce shows rupees as "₨" (U+20A8). That character is not in the
 * GSM-7 alphabet, so a single "₨" turns a 160-character English SMS into a
 * 70-character Unicode one and can double its cost. This class swaps such
 * symbols for the text customers write anyway ("Rs 4,900.00") or the ISO
 * currency code.
 */
final class PriceText {

	/**
	 * Replacements for symbols that are not GSM-7.
	 */
	const LOCAL = array(
		'PKR' => 'Rs',
		'INR' => 'Rs',
		'LKR' => 'Rs',
		'NPR' => 'Rs',
		'BDT' => 'Tk',
	);

	/**
	 * Make a formatted price SMS-friendly.
	 *
	 * @param string $price    Price as plain text, e.g. "₨4,900.00".
	 * @param string $symbol   Currency symbol used in it, e.g. "₨".
	 * @param string $currency ISO currency code, e.g. "PKR".
	 * @return string
	 */
	public static function plain( $price, $symbol, $currency ) {
		$price  = trim( str_replace( "\xC2\xA0", ' ', (string) $price ) );
		$symbol = (string) $symbol;
		if ( '' === $symbol || false === strpos( $price, $symbol ) || MessageLength::is_gsm( $symbol ) ) {
			return $price;
		}
		$currency    = strtoupper( (string) $currency );
		$replacement = isset( self::LOCAL[ $currency ] ) ? self::LOCAL[ $currency ] : $currency;
		$price       = str_replace( $symbol, $replacement, $price );

		// Put a space between the replacement text and the digits next to it.
		$quoted = preg_quote( $replacement, '/' );
		$price  = preg_replace( '/(' . $quoted . ')(?=[\d.,-])/u', '$1 ', $price );
		$price  = preg_replace( '/(?<=[\d])(' . $quoted . ')/u', ' $1', $price );
		return preg_replace( '/ {2,}/', ' ', $price );
	}
}
