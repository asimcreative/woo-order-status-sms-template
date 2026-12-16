<?php
/**
 * Phone normalisation and link tests.
 *
 * @package AsimSaleem\WooOrderStatusSms
 */

namespace AsimSaleem\WooOrderStatusSms\Tests\Unit;

use AsimSaleem\WooOrderStatusSms\Engine\Phone;
use PHPUnit\Framework\TestCase;

final class PhoneTest extends TestCase {

	/**
	 * @dataProvider pakistani_numbers
	 *
	 * @param string $raw      As typed.
	 * @param string $expected Normalised.
	 */
	public function test_pakistani_formats( $raw, $expected ) {
		$this->assertSame( $expected, Phone::to_international( $raw, '92' ) );
	}

	public static function pakistani_numbers() {
		return array(
			'local mobile'          => array( '03001234567', '923001234567' ),
			'local with dash'       => array( '0300-1234567', '923001234567' ),
			'plus and spaces'       => array( '+92 300 1234567', '923001234567' ),
			'double zero'           => array( '0092 300 1234567', '923001234567' ),
			'already international' => array( '923001234567', '923001234567' ),
			'missing leading zero'  => array( '3001234567', '923001234567' ),
			'landline'              => array( '021-34567890', '922134567890' ),
			'brackets'              => array( '(0300) 123 4567', '923001234567' ),
		);
	}

	public function test_billing_country_wins_over_default() {
		$this->assertSame( '971501234567', Phone::to_international( '050 123 4567', '92', 'AE' ) );
		$this->assertSame( '447700900123', Phone::to_international( '07700 900123', '92', 'gb' ) );
	}

	public function test_unknown_country_uses_default_code() {
		$this->assertSame( '923001234567', Phone::to_international( '03001234567', '+92', 'ZZ' ) );
	}

	public function test_invalid_numbers_return_empty() {
		$this->assertSame( '', Phone::to_international( '', '92' ) );
		$this->assertSame( '', Phone::to_international( 'n/a', '92' ) );
		$this->assertSame( '', Phone::to_international( '12345', '92' ) );
		$this->assertSame( '', Phone::to_international( '+92 300 1234567 8901234', '92' ) );
	}

	public function test_whatsapp_link_encodes_text() {
		$this->assertSame(
			'https://wa.me/923001234567?text=Hi%20Ali%2C%20order%20%231042%20%26%20more',
			Phone::whatsapp_link( '923001234567', 'Hi Ali, order #1042 & more' )
		);
	}

	public function test_whatsapp_link_encodes_urdu_and_line_breaks() {
		$link = Phone::whatsapp_link( '923001234567', "آرڈر\nشکریہ" );
		$this->assertStringStartsWith( 'https://wa.me/923001234567?text=', $link );
		$this->assertSame( "آرڈر\nشکریہ", rawurldecode( substr( $link, strlen( 'https://wa.me/923001234567?text=' ) ) ) );
		$this->assertStringContainsString( '%0A', $link );
	}

	public function test_whatsapp_link_without_number_lets_user_pick_chat() {
		$this->assertSame( 'https://wa.me/?text=Hi', Phone::whatsapp_link( '', 'Hi' ) );
	}

	public function test_sms_link() {
		$this->assertSame( 'sms:+923001234567?&body=Hi%20there', Phone::sms_link( '923001234567', 'Hi there' ) );
		$this->assertSame( 'sms:?&body=Hi', Phone::sms_link( '', 'Hi' ) );
	}
}
