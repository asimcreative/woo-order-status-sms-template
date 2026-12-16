<?php
/**
 * Minimal stand-in for WC_Order with the getters OrderVariables uses.
 *
 * @package AsimSaleem\WooOrderStatusSms
 */

namespace AsimSaleem\WooOrderStatusSms\Tests\Stubs;

final class FakeOrder {

	/** @var array<string, mixed> */
	public $data;

	/** @var array<string, mixed> */
	public $meta = array();

	/** @var FakeItem[] */
	public $items = array();

	public function __construct( array $data = array() ) {
		$this->data = array_merge(
			array(
				'billing_first_name'   => 'Ayesha',
				'billing_last_name'    => 'Khan',
				'shipping_first_name'  => '',
				'shipping_last_name'   => '',
				'order_number'         => '1042',
				'total'                => '2450.00',
				'currency'             => 'PKR',
				'payment_method'       => 'cod',
				'payment_method_title' => 'Cash on delivery',
				'status'               => 'processing',
				'paid'                 => false,
				'date_created'         => new \DateTimeImmutable( '2026-12-16 10:30:00' ),
			),
			$data
		);
	}

	public function __call( $name, $args ) {
		$key = substr( $name, 4 );
		return array_key_exists( $key, $this->data ) ? $this->data[ $key ] : null;
	}

	public function get_meta( $key ) {
		return isset( $this->meta[ $key ] ) ? $this->meta[ $key ] : '';
	}

	public function get_items() {
		return $this->items;
	}

	public function is_paid() {
		return (bool) $this->data['paid'];
	}
}

final class FakeItem {

	private $name;
	private $quantity;

	public function __construct( $name, $quantity ) {
		$this->name     = $name;
		$this->quantity = $quantity;
	}

	public function get_name() {
		return $this->name;
	}

	public function get_quantity() {
		return $this->quantity;
	}
}
