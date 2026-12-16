<?php
/**
 * Template engine tests.
 *
 * @package AsimSaleem\WooOrderStatusSms
 */

namespace AsimSaleem\WooOrderStatusSms\Tests\Unit;

use AsimSaleem\WooOrderStatusSms\Engine\TemplateEngine;
use PHPUnit\Framework\TestCase;

final class TemplateEngineTest extends TestCase {

	public function test_replaces_placeholders() {
		$this->assertSame(
			'Hi Ayesha, order #1042 total Rs 2,450.',
			TemplateEngine::render(
				'Hi {name}, order #{order_number} total {total}.',
				array(
					'name'         => 'Ayesha',
					'order_number' => '1042',
					'total'        => 'Rs 2,450',
				)
			)
		);
	}

	public function test_unknown_placeholders_are_left_visible() {
		$this->assertSame( 'Hi {nmae}', TemplateEngine::render( 'Hi {nmae}', array( 'name' => 'Ali' ) ) );
	}

	public function test_known_but_empty_placeholder_becomes_empty() {
		$this->assertSame( 'Tracking:', TemplateEngine::render( 'Tracking: {tracking}', array( 'tracking' => '' ) ) );
	}

	public function test_optional_segment_kept_when_all_values_present() {
		$this->assertSame(
			'Shipped. Courier: TCS, tracking 123.',
			TemplateEngine::render(
				'Shipped.[ Courier: {courier}, tracking {tracking}.]',
				array(
					'courier'  => 'TCS',
					'tracking' => '123',
				)
			)
		);
	}

	public function test_optional_segment_removed_when_any_value_missing() {
		$vars = array(
			'courier'  => 'TCS',
			'tracking' => '',
		);
		$this->assertSame( 'Shipped.', TemplateEngine::render( 'Shipped.[ Courier: {courier}, tracking {tracking}.]', $vars ) );
		$this->assertSame( 'Shipped.', TemplateEngine::render( 'Shipped.[ Ref {unknown}]', $vars ) );
	}

	public function test_several_segments_are_independent() {
		$out = TemplateEngine::render(
			'Order {order_number} is on its way.[ Courier: {courier}.][ Tracking: {tracking}.][ Keep {amount_due} ready.]',
			array(
				'order_number' => '7',
				'courier'      => 'Leopards',
				'tracking'     => '',
				'amount_due'   => 'Rs 1,200',
			)
		);
		$this->assertSame( 'Order 7 is on its way. Courier: Leopards. Keep Rs 1,200 ready.', $out );
	}

	public function test_brackets_without_placeholders_are_plain_text() {
		$this->assertSame( 'Reply [1] to confirm', TemplateEngine::render( 'Reply [1] to confirm', array() ) );
	}

	public function test_values_are_not_expanded_twice() {
		$this->assertSame(
			'Hi {total} Khan, total 500',
			TemplateEngine::render(
				'Hi {name}, total {total}',
				array(
					'name'  => '{total} Khan',
					'total' => '500',
				)
			)
		);
	}

	public function test_values_are_single_line_and_trimmed() {
		$this->assertSame( 'Hi Ali Raza!', TemplateEngine::render( 'Hi {name}!', array( 'name' => "  Ali\r\n  Raza " ) ) );
		$this->assertSame( 'x', TemplateEngine::render( 'x{a}', array( 'a' => array( 'nested' ) ) ) );
		$this->assertSame( 'n=5', TemplateEngine::render( 'n={n}', array( 'n' => 5 ) ) );
	}

	public function test_tidies_whitespace_and_keeps_line_breaks() {
		$this->assertSame(
			"Hi Ali, thanks.\n\nTeam",
			TemplateEngine::render( "Hi  {name} ,  thanks {missing_value}.\r\n\r\n\r\n\r\n  Team  ", array( 'name' => 'Ali', 'missing_value' => '' ) )
		);
	}

	public function test_urdu_text_and_punctuation() {
		$out = TemplateEngine::render(
			'السلام علیکم {name} ، آپ کا آرڈر #{order_number} روانہ ہو گیا ہے ۔[ ٹریکنگ نمبر: {tracking} ۔]',
			array(
				'name'         => 'عائشہ',
				'order_number' => '1042',
				'tracking'     => 'LE123',
			)
		);
		$this->assertSame( 'السلام علیکم عائشہ، آپ کا آرڈر #1042 روانہ ہو گیا ہے۔ ٹریکنگ نمبر: LE123۔', $out );
	}

	public function test_lists_placeholders() {
		$template = 'Hi {name}, #{order_number} {name} [{tracking}] {Bad} {1x}';
		$this->assertSame( array( 'name', 'order_number', 'tracking' ), TemplateEngine::placeholders_in( $template ) );
		$this->assertSame( array( 'tracking' ), TemplateEngine::unknown_placeholders( $template, array( 'name', 'order_number' ) ) );
	}
}
