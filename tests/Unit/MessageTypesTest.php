<?php
/**
 * Message types and default template tests.
 *
 * @package AsimSaleem\WooOrderStatusSms
 */

namespace AsimSaleem\WooOrderStatusSms\Tests\Unit;

use AsimSaleem\WooOrderStatusSms\Engine\MessageTypes;
use AsimSaleem\WooOrderStatusSms\Engine\TemplateEngine;
use PHPUnit\Framework\TestCase;

final class MessageTypesTest extends TestCase {

	public function test_five_types_in_two_languages() {
		$this->assertSame( array( 'processing', 'cod_confirmation', 'shipped', 'delivered', 'cancelled' ), MessageTypes::ids() );
		foreach ( MessageTypes::ids() as $type ) {
			foreach ( MessageTypes::LANGUAGES as $language ) {
				$this->assertNotSame( '', MessageTypes::default_template( $type, $language ), "$type/$language" );
			}
		}
	}

	public function test_default_templates_only_use_known_placeholders() {
		foreach ( MessageTypes::defaults() as $type => $languages ) {
			foreach ( $languages as $language => $template ) {
				$this->assertSame( array(), TemplateEngine::unknown_placeholders( $template, MessageTypes::PLACEHOLDERS ), "$type/$language" );
				$this->assertContains( 'order_number', TemplateEngine::placeholders_in( $template ), "$type/$language" );
			}
		}
	}

	public function test_urdu_defaults_are_urdu() {
		foreach ( MessageTypes::defaults() as $type => $languages ) {
			$this->assertMatchesRegularExpression( '/[\x{0600}-\x{06FF}]/u', $languages['ur'], $type );
			$this->assertDoesNotMatchRegularExpression( '/[\x{0600}-\x{06FF}]/u', $languages['en'], $type );
		}
	}

	public function test_unknown_language_falls_back_to_english() {
		$this->assertSame( MessageTypes::default_template( 'shipped', 'en' ), MessageTypes::default_template( 'shipped', 'fr' ) );
		$this->assertSame( '', MessageTypes::default_template( 'refunded', 'en' ) );
	}

	public function test_rtl() {
		$this->assertTrue( MessageTypes::is_rtl( 'ur' ) );
		$this->assertFalse( MessageTypes::is_rtl( 'en' ) );
	}

	public function test_shipped_template_without_tracking_reads_well() {
		$vars = array(
			'name'         => 'Ali',
			'order_number' => '1042',
			'courier'      => '',
			'tracking'     => '',
			'tracking_url' => '',
			'amount_due'   => '',
			'store_name'   => 'Example Store',
		);
		$this->assertSame(
			'Hi Ali, your order #1042 is on its way. - Example Store',
			TemplateEngine::render( MessageTypes::default_template( 'shipped', 'en' ), $vars )
		);
		$vars['courier']    = 'TCS';
		$vars['tracking']   = '7712345678';
		$vars['amount_due'] = 'Rs 2,450';
		$this->assertSame(
			'Hi Ali, your order #1042 is on its way. Courier: TCS. Tracking number: 7712345678. Please keep Rs 2,450 ready at delivery. - Example Store',
			TemplateEngine::render( MessageTypes::default_template( 'shipped', 'en' ), $vars )
		);
	}

	/**
	 * @dataProvider suggestions
	 *
	 * @param string $status   Order status.
	 * @param string $method   Payment method.
	 * @param string $expected Suggested type.
	 */
	public function test_suggest( $status, $method, $expected ) {
		$this->assertSame( $expected, MessageTypes::suggest( $status, $method, MessageTypes::default_status_map() ) );
	}

	public static function suggestions() {
		return array(
			'cod processing'     => array( 'processing', 'cod', 'cod_confirmation' ),
			'cod with prefix'    => array( 'wc-on-hold', 'cod', 'cod_confirmation' ),
			'card processing'    => array( 'processing', 'stripe', 'processing' ),
			'completed shipped'  => array( 'completed', 'cod', 'shipped' ),
			'custom delivered'   => array( 'wc-delivered', 'bacs', 'delivered' ),
			'cancelled'          => array( 'cancelled', 'cod', 'cancelled' ),
			'pending card'       => array( 'pending', 'bacs', '' ),
			'refunded unmapped'  => array( 'refunded', 'bacs', '' ),
		);
	}

	public function test_suggest_respects_settings() {
		$map = array(
			'processing' => 'not-a-type',
			'completed'  => 'delivered',
		);
		$this->assertSame( '', MessageTypes::suggest( 'processing', 'bacs', $map ) );
		$this->assertSame( 'delivered', MessageTypes::suggest( 'completed', 'cod', $map ) );
		$this->assertSame( '', MessageTypes::suggest( 'processing', 'cod', $map, false ) );
	}
}
