<?php
/**
 * Phone number normalisation and click-to-chat links.
 *
 * @package AsimSaleem\WooOrderStatusSms
 */

namespace AsimSaleem\WooOrderStatusSms\Engine;

defined( 'ABSPATH' ) || exit;

/**
 * Turns the phone numbers customers type at checkout ("0300-0000000",
 * "+92 300 0000000", "0092300...") into the international digits that
 * wa.me and sms: links need, and builds those links.
 */
final class Phone {

	/**
	 * Length of a national number without the trunk 0, per calling code.
	 * A number of exactly this length, typed without + or 0, gets the
	 * calling code added.
	 *
	 * @var array<string, int>
	 */
	const NATIONAL_LENGTHS = array(
		'1'   => 10, // US and Canada.
		'44'  => 10, // United Kingdom.
		'91'  => 10, // India.
		'92'  => 10, // Pakistan.
		'880' => 10, // Bangladesh.
		'971' => 9,  // United Arab Emirates.
		'966' => 9,  // Saudi Arabia.
		'965' => 8,  // Kuwait.
		'968' => 8,  // Oman.
		'973' => 8,  // Bahrain.
		'974' => 8,  // Qatar.
	);

	/**
	 * Calling codes whose national numbers are written with a leading 0 that
	 * is not dialled from abroad, as in "+92 (0)300 0000000".
	 *
	 * @var string[]
	 */
	const TRUNK_ZERO_CODES = array( '44', '91', '92', '880', '971', '966' );

	/**
	 * Normalise to international format, digits only (e.g. 923000000000).
	 *
	 * @param string $raw          Number as typed.
	 * @param string $country_code Default country calling code, digits only (92 for Pakistan).
	 * @param string $country      Billing country ISO code, used to pick the calling code when known.
	 * @return string Digits, or '' when the number cannot be valid.
	 */
	public static function to_international( $raw, $country_code = '92', $country = '' ) {
		$raw = trim( (string) $raw );
		if ( '' === $raw ) {
			return '';
		}
		$has_plus = 0 === strpos( $raw, '+' );
		$digits   = preg_replace( '/\D+/', '', $raw );
		$code     = self::calling_code( $country, $country_code );
		$national = isset( self::NATIONAL_LENGTHS[ $code ] ) ? self::NATIONAL_LENGTHS[ $code ] : 0;

		if ( $has_plus ) {
			$number = $digits;
		} elseif ( 0 === strpos( $digits, '00' ) ) {
			$number = substr( $digits, 2 );
		} elseif ( 0 === strpos( $digits, '0' ) ) {
			$number = $code . substr( $digits, 1 );
		} elseif ( '' !== $code && 0 === strpos( $digits, $code ) && strlen( $digits ) > strlen( $code ) + 8 ) {
			$number = $digits;
		} elseif ( $national > 0 && strlen( $digits ) === $national ) {
			// National number typed without a leading 0: 3000000000 in
			// Pakistan, 9876543210 in India, 5551234567 in the US, or an
			// 8-digit Qatar number (those countries have no trunk 0 at all).
			$number = $code . $digits;
		} else {
			$number = $digits;
		}

		foreach ( self::TRUNK_ZERO_CODES as $trunk_code ) {
			if ( 0 === strpos( $number, $trunk_code . '0' ) ) {
				$number = $trunk_code . substr( $number, strlen( $trunk_code ) + 1 );
				break;
			}
		}

		$length = strlen( $number );
		if ( $length < 8 || $length > 15 || '0' === $number[0] ) {
			return '';
		}
		return $number;
	}

	/**
	 * WhatsApp click-to-chat link. Without a number, WhatsApp asks which chat
	 * to send the text to.
	 *
	 * @param string $international Digits from to_international().
	 * @param string $text          Message.
	 * @return string
	 */
	public static function whatsapp_link( $international, $text ) {
		$path = preg_replace( '/\D+/', '', (string) $international );
		return 'https://wa.me/' . $path . '?text=' . rawurlencode( (string) $text );
	}

	/**
	 * Link with the sms: scheme that opens the messaging app with the text filled in.
	 * "?&body=" works on both Android and iOS.
	 *
	 * @param string $international Digits from to_international().
	 * @param string $text          Message.
	 * @return string
	 */
	public static function sms_link( $international, $text ) {
		$number = preg_replace( '/\D+/', '', (string) $international );
		return 'sms:' . ( '' !== $number ? '+' . $number : '' ) . '?&body=' . rawurlencode( (string) $text );
	}

	/**
	 * Calling code for a billing country, falling back to the default.
	 *
	 * @param string $country      ISO 3166-1 alpha-2 code.
	 * @param string $fallback     Default calling code.
	 * @return string
	 */
	private static function calling_code( $country, $fallback ) {
		$codes   = array(
			'PK' => '92',
			'IN' => '91',
			'BD' => '880',
			'AE' => '971',
			'SA' => '966',
			'QA' => '974',
			'OM' => '968',
			'KW' => '965',
			'BH' => '973',
			'GB' => '44',
			'US' => '1',
			'CA' => '1',
		);
		$country = strtoupper( (string) $country );
		if ( isset( $codes[ $country ] ) ) {
			return $codes[ $country ];
		}
		return preg_replace( '/\D+/', '', (string) $fallback );
	}
}
