<?php
/**
 * SMS length tests.
 *
 * @package AsimSaleem\WooOrderStatusSms
 */

namespace AsimSaleem\WooOrderStatusSms\Tests\Unit;

use AsimSaleem\WooOrderStatusSms\Engine\MessageLength;
use PHPUnit\Framework\TestCase;

final class MessageLengthTest extends TestCase {

	public function test_empty_message() {
		$r = MessageLength::analyze( '' );
		$this->assertSame( 0, $r['segments'] );
		$this->assertSame( 0, $r['characters'] );
		$this->assertSame( 'GSM-7', $r['encoding'] );
		$this->assertSame( 160, $r['remaining'] );
	}

	public function test_plain_english_fits_160() {
		$r = MessageLength::analyze( str_repeat( 'a', 160 ) );
		$this->assertSame( 'GSM-7', $r['encoding'] );
		$this->assertSame( 1, $r['segments'] );
		$this->assertSame( 0, $r['remaining'] );
	}

	public function test_long_english_uses_153_per_part() {
		$r = MessageLength::analyze( str_repeat( 'a', 161 ) );
		$this->assertSame( 2, $r['segments'] );
		$this->assertSame( 153, $r['per_segment'] );
		$this->assertSame( 306 - 161, $r['remaining'] );
		$this->assertSame( 3, MessageLength::analyze( str_repeat( 'a', 307 ) )['segments'] );
	}

	public function test_extension_characters_count_twice() {
		$r = MessageLength::analyze( 'Total [Rs] {500} €' );
		$this->assertSame( 'GSM-7', $r['encoding'] );
		$this->assertSame( 18 + 5, $r['characters'] );
	}

	public function test_gsm_accents_stay_gsm() {
		$this->assertSame( 'GSM-7', MessageLength::analyze( 'Café £5 ü' )['encoding'] );
	}

	public function test_urdu_switches_to_ucs2() {
		$text = 'آپ کا آرڈر روانہ ہو گیا ہے';
		$r    = MessageLength::analyze( $text );
		$this->assertSame( 'UCS-2', $r['encoding'] );
		$this->assertSame( 26, $r['characters'] );
		$this->assertSame( 1, $r['segments'] );
		$this->assertSame( 70, $r['per_segment'] );
	}

	public function test_long_urdu_uses_67_per_part() {
		$r = MessageLength::analyze( str_repeat( 'ب', 71 ) );
		$this->assertSame( 2, $r['segments'] );
		$this->assertSame( 67, $r['per_segment'] );
		$this->assertSame( 2, MessageLength::analyze( str_repeat( 'ب', 134 ) )['segments'] );
		$this->assertSame( 3, MessageLength::analyze( str_repeat( 'ب', 135 ) )['segments'] );
	}

	public function test_one_non_gsm_character_switches_everything() {
		$r = MessageLength::analyze( str_repeat( 'a', 100 ) . '’' );
		$this->assertSame( 'UCS-2', $r['encoding'] );
		$this->assertSame( 2, $r['segments'] );
	}

	public function test_emoji_counts_two_units() {
		$this->assertSame( 4, MessageLength::analyze( 'ok👍' )['characters'] );
	}

	public function test_emoji_is_not_split_between_parts() {
		// 134 units, but a part holds only 33 emoji (66 of its 67 units).
		$r = MessageLength::analyze( str_repeat( '👍', 67 ) );
		$this->assertSame( 134, $r['characters'] );
		$this->assertSame( 3, $r['segments'] );
		$this->assertSame( 65, $r['remaining'] );
	}

	public function test_extension_character_is_not_split_between_parts() {
		// 306 units, but the euro sign does not fit in the last position of part 1.
		$r = MessageLength::analyze( str_repeat( 'a', 152 ) . '€' . str_repeat( 'a', 152 ) );
		$this->assertSame( 306, $r['characters'] );
		$this->assertSame( 3, $r['segments'] );
		$this->assertSame( 152, $r['remaining'] );
	}
}
