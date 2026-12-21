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

	/**
	 * @dataProvider national_numbers_without_zero
	 *
	 * @param string $raw      Number as typed.
	 * @param string $country  Billing country.
	 * @param string $expected International digits.
	 */
	public function test_national_number_without_leading_zero_gets_country_code( $raw, $country, $expected ) {
		$this->assertSame( $expected, Phone::to_international( $raw, '92', $country ) );
	}

	public static function national_numbers_without_zero() {
		return array(
			'India mobile'            => array( '98765 43210', 'IN', '919876543210' ),
			'India mobile starting 91' => array( '9123456789', 'IN', '919123456789' ),
			'US number'               => array( '(555) 123-4567', 'US', '15551234567' ),
			'UAE mobile'              => array( '50 000 0000', 'AE', '971500000000' ),
			'Qatar mobile'            => array( '3312 3456', 'QA', '97433123456' ),
			'Pakistan landline'       => array( '2100000000', 'PK', '922100000000' ),
			'foreign number kept'     => array( '447700900123', 'PK', '447700900123' ),
			'US with country code'    => array( '1 555 123 4567', 'US', '15551234567' ),
		);
	}

	/**
	 * @dataProvider numbers_with_code_and_zero
	 *
	 * @param string $raw      Number as typed.
	 * @param string $country  Billing country.
	 * @param string $expected International digits.
	 */
	public function test_zero_after_the_calling_code_is_dropped( $raw, $country, $expected ) {
		$this->assertSame( $expected, Phone::to_international( $raw, '92', $country ) );
	}

	public static function numbers_with_code_and_zero() {
		return array(
			'plus and bracketed zero' => array( '+92 (0)300 0000000', 'PK', '923000000000' ),
			'plus and zero'           => array( '+92 0300 0000000', 'PK', '923000000000' ),
			'double zero prefix'      => array( '0092 0300 0000000', 'PK', '923000000000' ),
			'code without plus'       => array( '92 0300 0000000', 'PK', '923000000000' ),
			'UK number'               => array( '+44 (0)7700 900123', 'PK', '447700900123' ),
			'UAE number'              => array( '+971 (0)50 000 0000', 'AE', '971500000000' ),
			'Italy keeps its zero'    => array( '+39 06 0000 0000', 'PK', '390600000000' ),
		);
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
