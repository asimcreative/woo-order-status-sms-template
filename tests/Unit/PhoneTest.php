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
			'local mobile'          => array( '03000000000', '923000000000' ),
			'local with dash'       => array( '0300-0000000', '923000000000' ),
			'plus and spaces'       => array( '+92 300 0000000', '923000000000' ),
			'double zero'           => array( '0092 300 0000000', '923000000000' ),
			'already international' => array( '923000000000', '923000000000' ),
			'missing leading zero'  => array( '3000000000', '923000000000' ),
			'landline'              => array( '021-00000000', '922100000000' ),
			'brackets'              => array( '(0300) 000 0000', '923000000000' ),
		);
	}

	public function test_billing_country_wins_over_default() {
		$this->assertSame( '971500000000', Phone::to_international( '050 000 0000', '92', 'AE' ) );
		$this->assertSame( '447700900123', Phone::to_international( '07700 900123', '92', 'gb' ) );
	}

	public function test_unknown_country_uses_default_code() {
		$this->assertSame( '923000000000', Phone::to_international( '03000000000', '+92', 'ZZ' ) );
	}

	public function test_invalid_numbers_return_empty() {
		$this->assertSame( '', Phone::to_international( '', '92' ) );
		$this->assertSame( '', Phone::to_international( 'n/a', '92' ) );
		$this->assertSame( '', Phone::to_international( '12345', '92' ) );
		$this->assertSame( '', Phone::to_international( '+92 300 0000000 8901234', '92' ) );
	}

	public function test_whatsapp_link_encodes_text() {
		$this->assertSame(
			'https://wa.me/923000000000?text=Hi%20Ali%2C%20order%20%231042%20%26%20more',
			Phone::whatsapp_link( '923000000000', 'Hi Ali, order #1042 & more' )
		);
	}

	public function test_whatsapp_link_encodes_urdu_and_line_breaks() {
		$link = Phone::whatsapp_link( '923000000000', "آرڈر\nشکریہ" );
		$this->assertStringStartsWith( 'https://wa.me/923000000000?text=', $link );
		$this->assertSame( "آرڈر\nشکریہ", rawurldecode( substr( $link, strlen( 'https://wa.me/923000000000?text=' ) ) ) );
		$this->assertStringContainsString( '%0A', $link );
	}

	public function test_whatsapp_link_without_number_lets_user_pick_chat() {
		$this->assertSame( 'https://wa.me/?text=Hi', Phone::whatsapp_link( '', 'Hi' ) );
	}

	public function test_sms_link() {
		$this->assertSame( 'sms:+923000000000?&body=Hi%20there', Phone::sms_link( '923000000000', 'Hi there' ) );
		$this->assertSame( 'sms:?&body=Hi', Phone::sms_link( '', 'Hi' ) );
	}
}
