<?php
/**
 * Order placeholder value tests.
 *
 * @package AsimSaleem\WooOrderStatusSms
 */

namespace AsimSaleem\WooOrderStatusSms\Tests\Unit;

use AsimSaleem\WooOrderStatusSms\Engine\MessageTypes;
use AsimSaleem\WooOrderStatusSms\Engine\OrderVariables;
use AsimSaleem\WooOrderStatusSms\Engine\TemplateEngine;
use AsimSaleem\WooOrderStatusSms\Tests\Stubs\FakeItem;
use AsimSaleem\WooOrderStatusSms\Tests\Stubs\FakeOrder;
use PHPUnit\Framework\TestCase;

require_once dirname( __DIR__ ) . '/stubs/FakeOrder.php';

final class OrderVariablesTest extends TestCase {

	private function context() {
		return array(
			'store_name'    => 'Example Store',
			'support_phone' => '0300 0000000',
			'format_money'  => static function ( $amount ) {
				return 'Rs ' . number_format( $amount );
			},
		);
	}

	public function test_builds_every_placeholder() {
		$order        = new FakeOrder();
		$order->items = array( new FakeItem( 'Lawn suit', 2 ), new FakeItem( 'Dupatta', 1 ) );
		$vars         = OrderVariables::from_order( $order, $this->context() );

		$this->assertSame( MessageTypes::PLACEHOLDERS, array_keys( $vars ) );
		$this->assertSame( 'Ayesha Khan', $vars['name'] );
		$this->assertSame( 'Ayesha', $vars['first_name'] );
		$this->assertSame( '1042', $vars['order_number'] );
		$this->assertSame( 'Rs 2,450', $vars['total'] );
		$this->assertSame( 'Rs 2,450', $vars['amount_due'] );
		$this->assertSame( 'Cash on delivery', $vars['payment_method'] );
		$this->assertSame( 'Lawn suit x2, Dupatta x1', $vars['items'] );
		$this->assertSame( 'Processing', $vars['status'] );
		$this->assertSame( '16 Dec 2026', $vars['date'] );
		$this->assertSame( 'Example Store', $vars['store_name'] );
		$this->assertSame( '0300 0000000', $vars['support_phone'] );
	}

	public function test_amount_due_only_for_open_cod_orders() {
		$this->assertSame( '', OrderVariables::from_order( new FakeOrder( array( 'payment_method' => 'stripe' ) ) )['amount_due'] );
		$this->assertSame( 'PKR 2,450.00', OrderVariables::from_order( new FakeOrder() )['amount_due'] );
		// "Completed" often means "handed to the courier": cash is still due.
		$this->assertSame( 'PKR 2,450.00', OrderVariables::from_order( new FakeOrder( array( 'status' => 'completed' ) ) )['amount_due'] );
		foreach ( array( 'cancelled', 'refunded', 'failed', 'delivered' ) as $status ) {
			$this->assertSame( '', OrderVariables::from_order( new FakeOrder( array( 'status' => $status ) ) )['amount_due'], $status );
		}
	}

	public function test_amount_due_leaves_out_partial_refunds() {
		$vars = OrderVariables::from_order( new FakeOrder( array( 'total_refunded' => '450.00' ) ) );
		$this->assertSame( 'PKR 2,000.00', $vars['amount_due'] );
		$this->assertSame( 'PKR 2,450.00', $vars['total'] );

		$vars = OrderVariables::from_order( new FakeOrder( array( 'total_refunded' => '2450.00' ) ) );
		$this->assertSame( '', $vars['amount_due'] );
	}

	public function test_no_amount_due_for_free_orders() {
		$this->assertSame( '', OrderVariables::from_order( new FakeOrder( array( 'total' => '0.00' ) ) )['amount_due'] );
	}

	public function test_falls_back_to_shipping_name() {
		$order = new FakeOrder(
			array(
				'billing_first_name'  => '',
				'billing_last_name'   => '',
				'shipping_first_name' => 'Bilal',
				'shipping_last_name'  => 'Ahmed',
			)
		);
		$this->assertSame( 'Bilal Ahmed', OrderVariables::from_order( $order )['name'] );
	}

	public function test_long_item_lists_are_shortened() {
		$order = new FakeOrder();
		for ( $i = 1; $i <= 7; $i++ ) {
			$order->items[] = new FakeItem( "Item $i", 1 );
		}
		$this->assertSame( 'Item 1 x1, Item 2 x1, Item 3 x1, Item 4 x1, Item 5 x1 +2', OrderVariables::from_order( $order )['items'] );
	}

	public function test_own_tracking_fields_win() {
		$order       = new FakeOrder();
		$order->meta = array(
			OrderVariables::META_TRACKING          => ' LE7712345 ',
			OrderVariables::META_COURIER           => 'Leopards',
			OrderVariables::META_TRACKING_URL      => 'https://example.com/track/LE7712345',
			OrderVariables::SHIPMENT_TRACKING_META => array( array( 'tracking_number' => 'OTHER' ) ),
		);
		$this->assertSame(
			array(
				'number'  => 'LE7712345',
				'courier' => 'Leopards',
				'url'     => 'https://example.com/track/LE7712345',
			),
			OrderVariables::tracking( $order )
		);
	}

	public function test_reads_shipment_tracking_extension() {
		$order       = new FakeOrder();
		$order->meta = array(
			OrderVariables::SHIPMENT_TRACKING_META => array(
				array(
					'tracking_number'   => 'OLD1',
					'tracking_provider' => 'tcs',
				),
				array(
					'tracking_number'          => 'NEW2',
					'tracking_provider'        => '',
					'custom_tracking_provider' => 'PostEx',
					'custom_tracking_link'     => 'https://example.com/t/NEW2',
				),
			),
		);
		$this->assertSame(
			array(
				'number'  => 'NEW2',
				'courier' => 'PostEx',
				'url'     => 'https://example.com/t/NEW2',
			),
			OrderVariables::tracking( $order )
		);

		$order->meta[ OrderVariables::SHIPMENT_TRACKING_META ] = array(
			array(
				'tracking_number'   => 'X9',
				'tracking_provider' => 'm-and-p',
			),
		);
		$this->assertSame( 'M And P', OrderVariables::tracking( $order )['courier'] );
	}

	public function test_no_tracking_is_empty() {
		$this->assertSame(
			array(
				'number'  => '',
				'courier' => '',
				'url'     => '',
			),
			OrderVariables::tracking( new FakeOrder() )
		);
	}

	public function test_full_message_for_a_cod_order() {
		$order       = new FakeOrder();
		$order->meta = array(
			OrderVariables::META_TRACKING => '7712345678',
			OrderVariables::META_COURIER  => 'TCS',
		);
		$vars = OrderVariables::from_order( $order, $this->context() );
		$this->assertSame(
			'Ayesha Khan، آپ کا آرڈر نمبر 1042 روانہ کر دیا گیا ہے۔ کوریئر: TCS۔ ٹریکنگ نمبر: 7712345678۔ ڈیلیوری کے وقت Rs 2,450 تیار رکھیں۔ - Example Store',
			TemplateEngine::render( MessageTypes::default_template( MessageTypes::SHIPPED, 'ur' ), $vars )
		);
	}
}
