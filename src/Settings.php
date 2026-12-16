<?php
/**
 * Option names, defaults and sanitizers.
 *
 * @package AsimSaleem\WooOrderStatusSms
 */

namespace AsimSaleem\WooOrderStatusSms;

use AsimSaleem\WooOrderStatusSms\Engine\MessageTypes;

defined( 'ABSPATH' ) || exit;

/**
 * All plugin options in one place.
 *
 * Templates and the status map are stored as one array option each
 * (wosst_templates[processing_en], wosst_status_map[completed]), which the
 * WooCommerce settings API saves natively. The pure helpers (sanitizers,
 * *_from()) are unit tested; the getters read get_option().
 */
final class Settings {

	const TEMPLATES        = 'wosst_templates';
	const STATUS_MAP       = 'wosst_status_map';
	const DEFAULT_LANGUAGE = 'wosst_default_language';
	const COUNTRY_CODE     = 'wosst_country_code';
	const SUPPORT_PHONE    = 'wosst_support_phone';
	const COD_FIRST        = 'wosst_cod_first';
	const LOG_NOTES        = 'wosst_log_notes';

	const MAX_TEMPLATE_LENGTH = 1000;

	/**
	 * Every option and its default, for registration and uninstall.
	 *
	 * @return array<string, mixed>
	 */
	public static function option_defaults() {
		return array(
			self::TEMPLATES        => array(),
			self::STATUS_MAP       => array(),
			self::DEFAULT_LANGUAGE => 'en',
			self::COUNTRY_CODE     => '92',
			self::SUPPORT_PHONE    => '',
			self::COD_FIRST        => 'yes',
			self::LOG_NOTES        => 'yes',
		);
	}

	/**
	 * Key of a template inside the templates option.
	 *
	 * @param string $type     Message type id.
	 * @param string $language Language code.
	 * @return string
	 */
	public static function template_key( $type, $language ) {
		return $type . '_' . $language;
	}

	/**
	 * Template from the stored option array, falling back to the default when
	 * empty.
	 *
	 * @param mixed  $stored   Stored option value.
	 * @param string $type     Message type id.
	 * @param string $language Language code.
	 * @return string
	 */
	public static function template_from( $stored, $type, $language ) {
		$key = self::template_key( $type, $language );
		if ( is_array( $stored ) && isset( $stored[ $key ] ) && '' !== trim( (string) $stored[ $key ] ) ) {
			return (string) $stored[ $key ];
		}
		return MessageTypes::default_template( $type, $language );
	}

	/**
	 * Status map from the stored option, on top of the defaults. An empty
	 * string means "no suggestion" and overrides a default.
	 *
	 * @param mixed $stored Stored option value.
	 * @return array<string, string>
	 */
	public static function status_map_from( $stored ) {
		$map = MessageTypes::default_status_map();
		if ( is_array( $stored ) ) {
			foreach ( $stored as $status => $type ) {
				$map[ preg_replace( '/^wc-/', '', (string) $status ) ] = self::sanitize_type( $type );
			}
		}
		return $map;
	}

	/**
	 * Template text: plain text, Unix line breaks, no tags, at most
	 * MAX_TEMPLATE_LENGTH characters.
	 *
	 * @param mixed $value Raw value.
	 * @return string
	 */
	public static function sanitize_template( $value ) {
		if ( ! is_scalar( $value ) ) {
			return '';
		}
		$value = str_replace( array( "\r\n", "\r" ), "\n", (string) $value );
		$value = preg_replace( '/<[^>]*>/', '', $value );
		$value = preg_replace( '/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', $value );
		$value = trim( $value );
		if ( function_exists( 'mb_substr' ) ) {
			return mb_substr( $value, 0, self::MAX_TEMPLATE_LENGTH, 'UTF-8' );
		}
		return $value;
	}

	/**
	 * Message type id or ''.
	 *
	 * @param mixed $value Raw value.
	 * @return string
	 */
	public static function sanitize_type( $value ) {
		$value = is_scalar( $value ) ? (string) $value : '';
		return in_array( $value, MessageTypes::ids(), true ) ? $value : '';
	}

	/**
	 * Language code, "en" by default.
	 *
	 * @param mixed $value Raw value.
	 * @return string
	 */
	public static function sanitize_language( $value ) {
		return in_array( $value, MessageTypes::LANGUAGES, true ) ? $value : 'en';
	}

	/**
	 * Calling code: 1 to 4 digits, "92" when invalid.
	 *
	 * @param mixed $value Raw value.
	 * @return string
	 */
	public static function sanitize_country_code( $value ) {
		$digits = preg_replace( '/\D+/', '', is_scalar( $value ) ? (string) $value : '' );
		$digits = ltrim( $digits, '0' );
		return ( '' !== $digits && strlen( $digits ) <= 4 ) ? $digits : '92';
	}

	/**
	 * Saved template for a message (option value or default).
	 *
	 * @param string $type     Message type id.
	 * @param string $language Language code.
	 * @return string
	 */
	public static function template( $type, $language ) {
		return self::template_from( get_option( self::TEMPLATES, array() ), $type, $language );
	}

	/**
	 * Saved status map.
	 *
	 * @return array<string, string>
	 */
	public static function status_map() {
		return self::status_map_from( get_option( self::STATUS_MAP, array() ) );
	}

	/**
	 * Store's default message language.
	 *
	 * @return string
	 */
	public static function default_language() {
		return self::sanitize_language( get_option( self::DEFAULT_LANGUAGE, 'en' ) );
	}

	/**
	 * Default country calling code.
	 *
	 * @return string
	 */
	public static function country_code() {
		return self::sanitize_country_code( get_option( self::COUNTRY_CODE, '92' ) );
	}

	/**
	 * Whether a yes/no option is on.
	 *
	 * @param string $option Option name.
	 * @return bool
	 */
	public static function enabled( $option ) {
		$defaults = self::option_defaults();
		return 'yes' === get_option( $option, isset( $defaults[ $option ] ) ? $defaults[ $option ] : 'no' );
	}
}
