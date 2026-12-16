<?php
/**
 * SMS-friendly price tests.
 *
 * @package AsimSaleem\WooOrderStatusSms
 */

namespace AsimSaleem\WooOrderStatusSms\Tests\Unit;

use AsimSaleem\WooOrderStatusSms\Engine\MessageLength;
use AsimSaleem\WooOrderStatusSms\Engine\PriceText;
use PHPUnit\Framework\TestCase;

final class PriceTextTest extends TestCase {

	/**
	 * @dataProvider prices
	 *
	 * @param string $price    Formatted price.
	 * @param string $symbol   Symbol.
	 * @param string $currency Currency code.
	 * @param string $expected Result.
	 */
	public function test_plain( $price, $symbol, $currency, $expected ) {
		$this->assertSame( $expected, PriceText::plain( $price, $symbol, $currency ) );
	}

	public static function prices() {
		return array(
			'rupee left'          => array( '₨4,900.00', '₨', 'PKR', 'Rs 4,900.00' ),
			'rupee left space'    => array( "₨\xC2\xA04,900", '₨', 'PKR', 'Rs 4,900' ),
			'rupee right'         => array( '4,900₨', '₨', 'PKR', '4,900 Rs' ),
			'indian rupee'        => array( '₹1,200.00', '₹', 'INR', 'Rs 1,200.00' ),
			'taka'                => array( '৳500', '৳', 'BDT', 'Tk 500' ),
			'other unicode'       => array( 'د.إ250.00', 'د.إ', 'AED', 'AED 250.00' ),
			'dollar untouched'    => array( '$25.00', '$', 'USD', '$25.00' ),
			'pound untouched'     => array( '£25.00', '£', 'GBP', '£25.00' ),
			'already text'        => array( 'Rs 4,900', 'Rs', 'PKR', 'Rs 4,900' ),
			'no symbol'           => array( '4,900.00', '', 'PKR', '4,900.00' ),
		);
	}

	public function test_result_keeps_english_messages_in_gsm7() {
		$this->assertTrue( MessageLength::is_gsm( 'Total: ' . PriceText::plain( '₨4,900.00', '₨', 'PKR' ) ) );
		$this->assertFalse( MessageLength::is_gsm( 'Total: ₨4,900.00' ) );
	}
}
