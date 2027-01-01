<?php
/**
 * SMS length and segment counter.
 *
 * @package AsimSaleem\WooOrderStatusSms
 */

namespace AsimSaleem\WooOrderStatusSms\Engine;

defined( 'ABSPATH' ) || exit;

/**
 * Counts characters and SMS segments the way phone networks do.
 *
 * Messages that only use the GSM-7 alphabet fit 160 characters in one SMS
 * (153 per part when split). Any other character, including every Urdu
 * letter, switches the whole message to UCS-2: 70 characters in one SMS,
 * 67 per part. Characters from the GSM-7 extension table (^ { } \ [ ~ ] |
 * and the euro sign) take two positions.
 *
 * WhatsApp has no such limit; the counter matters when you paste the text
 * into a normal SMS.
 */
final class MessageLength {

	const GSM_BASIC    = "@£\$¥èéùìòÇ\nØø\rÅåΔ_ΦΓΛΩΠΨΣΘΞÆæßÉ !\"#¤%&'()*+,-./0123456789:;<=>?¡ABCDEFGHIJKLMNOPQRSTUVWXYZÄÖÑÜ§¿abcdefghijklmnopqrstuvwxyzäöñüà";
	const GSM_EXTENDED = "^{}\\[~]|€\f";

	/**
	 * Analyse a message.
	 *
	 * @param string $text Message text (UTF-8).
	 * @return array{encoding: string, characters: int, segments: int, per_segment: int, remaining: int}
	 */
	public static function analyze( $text ) {
		$chars  = self::chars( (string) $text );
		$gsm    = true;
		$widths = array();
		foreach ( $chars as $char ) {
			if ( false !== self::position( self::GSM_BASIC, $char ) ) {
				$widths[] = 1;
			} elseif ( false !== self::position( self::GSM_EXTENDED, $char ) ) {
				$widths[] = 2;
			} else {
				$gsm = false;
				break;
			}
		}

		if ( ! $gsm ) {
			$widths = array();
			foreach ( $chars as $char ) {
				// Characters outside the Basic Multilingual Plane (emoji) use two UTF-16 units.
				$widths[] = strlen( $char ) >= 4 ? 2 : 1;
			}
		}

		$units    = array_sum( $widths );
		$single   = $gsm ? 160 : 70;
		$multi    = $gsm ? 153 : 67;
		$segments = $units > 0 ? 1 : 0;
		$used     = $units;

		if ( $units > $single ) {
			// A two-unit character is never split between parts: it moves to
			// the next one and leaves a position empty.
			$used = 0;
			foreach ( $widths as $width ) {
				if ( $used + $width > $multi ) {
					++$segments;
					$used = 0;
				}
				$used += $width;
			}
		}
		$per_segment = $segments > 1 ? $multi : $single;

		return array(
			'encoding'    => $gsm ? 'GSM-7' : 'UCS-2',
			'characters'  => $units,
			'segments'    => $segments,
			'per_segment' => $per_segment,
			'remaining'   => $per_segment - $used,
		);
	}

	/**
	 * Whether the text uses only the GSM-7 alphabet (basic or extension).
	 *
	 * @param string $text Text.
	 * @return bool
	 */
	public static function is_gsm( $text ) {
		return 'GSM-7' === self::analyze( $text )['encoding'];
	}

	/**
	 * Split UTF-8 text into characters.
	 *
	 * @param string $text Text.
	 * @return string[]
	 */
	private static function chars( $text ) {
		if ( '' === $text ) {
			return array();
		}
		$chars = preg_split( '//u', $text, -1, PREG_SPLIT_NO_EMPTY );
		return false === $chars ? str_split( $text ) : $chars;
	}

	/**
	 * Multibyte-safe strpos without requiring mbstring.
	 *
	 * @param string $haystack Alphabet.
	 * @param string $char     One character.
	 * @return int|false
	 */
	private static function position( $haystack, $char ) {
		return strpos( $haystack, $char );
	}
}
