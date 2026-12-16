<?php
/**
 * Placeholder template engine.
 *
 * @package AsimSaleem\WooOrderStatusSms
 */

namespace AsimSaleem\WooOrderStatusSms\Engine;

defined( 'ABSPATH' ) || exit;

/**
 * Turns "Hi {name}, order #{order_number}[ Tracking: {tracking}]" into a
 * message.
 *
 * Rules:
 * - {placeholder} is replaced with its value. Placeholders that are not in
 *   the variables are left as typed, so a typo is visible in the preview.
 * - [optional segment] is a part in square brackets that contains at least
 *   one placeholder. It is kept (without the brackets) only when every
 *   placeholder inside has a non-empty value, otherwise it is removed.
 *   Brackets without a placeholder are ordinary text.
 * - Replacement is a single pass, so a value that itself contains
 *   "{total}" (for example a customer name) is never expanded.
 * - Whitespace is tidied: repeated spaces collapse, spaces before
 *   punctuation are removed and lines are trimmed. Line breaks are kept.
 *
 * Framework-free and unit tested.
 */
final class TemplateEngine {

	const PLACEHOLDER = '/\{([a-z][a-z0-9_]*)\}/';
	const SEGMENT     = '/\[([^\[\]]*\{[a-z][a-z0-9_]*\}[^\[\]]*)\]/u';

	/**
	 * Render a template.
	 *
	 * @param string               $template Template text.
	 * @param array<string, mixed> $vars     Placeholder values, keyed without braces.
	 * @return string
	 */
	public static function render( $template, array $vars ) {
		$text   = str_replace( array( "\r\n", "\r" ), "\n", (string) $template );
		$values = array();
		foreach ( $vars as $key => $value ) {
			$values[ (string) $key ] = self::clean_value( $value );
		}

		$text = preg_replace_callback(
			self::SEGMENT,
			static function ( $found ) use ( $values ) {
				foreach ( self::placeholders_in( $found[1] ) as $name ) {
					if ( ! isset( $values[ $name ] ) || '' === $values[ $name ] ) {
						return '';
					}
				}
				return $found[1];
			},
			$text
		);

		$text = preg_replace_callback(
			self::PLACEHOLDER,
			static function ( $found ) use ( $values ) {
				return array_key_exists( $found[1], $values ) ? $values[ $found[1] ] : $found[0];
			},
			$text
		);

		return self::tidy( $text );
	}

	/**
	 * Placeholder names used in a template, in order of first use.
	 *
	 * @param string $template Template text.
	 * @return string[]
	 */
	public static function placeholders_in( $template ) {
		preg_match_all( self::PLACEHOLDER, (string) $template, $matches );
		return array_values( array_unique( $matches[1] ) );
	}

	/**
	 * Placeholders in a template that are not in the known list.
	 *
	 * @param string   $template Template text.
	 * @param string[] $known    Known placeholder names.
	 * @return string[]
	 */
	public static function unknown_placeholders( $template, array $known ) {
		return array_values( array_diff( self::placeholders_in( $template ), $known ) );
	}

	/**
	 * Values are single-line strings.
	 *
	 * @param mixed $value Raw value.
	 * @return string
	 */
	private static function clean_value( $value ) {
		if ( is_bool( $value ) ) {
			$value = $value ? '1' : '';
		}
		if ( ! is_scalar( $value ) ) {
			return '';
		}
		$value = preg_replace( '/\s+/u', ' ', (string) $value );
		return trim( $value );
	}

	/**
	 * Collapse spaces, remove spaces before punctuation, trim every line and
	 * keep at most one empty line in a row.
	 *
	 * @param string $text Text.
	 * @return string
	 */
	private static function tidy( $text ) {
		$text = preg_replace( '/[ \t]+/u', ' ', $text );
		// Space before Latin and Urdu punctuation: , . ! ? : ; ، ۔ ؟.
		$text = preg_replace( '/ +([,.!?:;\x{060C}\x{06D4}\x{061F}])/u', '$1', $text );
		$text = preg_replace( '/^ +| +$/mu', '', $text );
		$text = preg_replace( "/\n{3,}/", "\n\n", $text );
		return trim( $text );
	}
}
