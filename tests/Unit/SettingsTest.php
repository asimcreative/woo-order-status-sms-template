<?php
/**
 * Settings helper tests.
 *
 * @package AsimSaleem\WooOrderStatusSms
 */

namespace AsimSaleem\WooOrderStatusSms\Tests\Unit;

use AsimSaleem\WooOrderStatusSms\Engine\MessageTypes;
use AsimSaleem\WooOrderStatusSms\Settings;
use PHPUnit\Framework\TestCase;

final class SettingsTest extends TestCase {

	public function test_template_falls_back_to_default() {
		$this->assertSame( MessageTypes::default_template( 'shipped', 'ur' ), Settings::template_from( array(), 'shipped', 'ur' ) );
		$this->assertSame( MessageTypes::default_template( 'shipped', 'ur' ), Settings::template_from( array( 'shipped_ur' => '   ' ), 'shipped', 'ur' ) );
		$this->assertSame( MessageTypes::default_template( 'shipped', 'en' ), Settings::template_from( 'corrupt', 'shipped', 'en' ) );
		$this->assertSame( 'Custom {name}', Settings::template_from( array( 'shipped_en' => 'Custom {name}' ), 'shipped', 'en' ) );
	}

	public function test_status_map_merges_with_defaults() {
		$map = Settings::status_map_from(
			array(
				'wc-completed'   => 'delivered',
				'processing'     => '',
				'wc-out-for-del' => 'shipped',
				'refunded'       => 'bogus',
			)
		);
		$this->assertSame( 'delivered', $map['completed'] );
		$this->assertSame( '', $map['processing'] );
		$this->assertSame( 'shipped', $map['out-for-del'] );
		$this->assertSame( '', $map['refunded'] );
		$this->assertSame( 'cancelled', $map['cancelled'] );
	}

	public function test_sanitize_template() {
		$this->assertSame( "Hi {name},\nthanks", Settings::sanitize_template( "  Hi <b>{name}</b>,\r\nthanks\x07 " ) );
		$this->assertSame( '', Settings::sanitize_template( array( 'x' ) ) );
		$this->assertSame( Settings::MAX_TEMPLATE_LENGTH, mb_strlen( Settings::sanitize_template( str_repeat( 'ب', 1200 ) ) ) );
		$this->assertSame( '[ Courier: {courier}]', Settings::sanitize_template( '[ Courier: {courier}]' ) );
	}

	public function test_sanitize_choices() {
		$this->assertSame( 'shipped', Settings::sanitize_type( 'shipped' ) );
		$this->assertSame( '', Settings::sanitize_type( 'refunded' ) );
		$this->assertSame( 'ur', Settings::sanitize_language( 'ur' ) );
		$this->assertSame( 'en', Settings::sanitize_language( 'fr' ) );
	}

	/**
	 * @dataProvider country_codes
	 *
	 * @param mixed  $input    Raw.
	 * @param string $expected Stored.
	 */
	public function test_sanitize_country_code( $input, $expected ) {
		$this->assertSame( $expected, Settings::sanitize_country_code( $input ) );
	}

	public static function country_codes() {
		return array(
			'plain'        => array( '92', '92' ),
			'plus'         => array( '+971', '971' ),
			'double zero'  => array( '0044', '44' ),
			'too long'     => array( '12345', '92' ),
			'empty'        => array( '', '92' ),
			'not a string' => array( array(), '92' ),
		);
	}

	public function test_defaults_cover_every_option() {
		$this->assertSame(
			array( 'wosst_templates', 'wosst_status_map', 'wosst_default_language', 'wosst_country_code', 'wosst_support_phone', 'wosst_cod_first', 'wosst_log_notes' ),
			array_keys( Settings::option_defaults() )
		);
	}
}
