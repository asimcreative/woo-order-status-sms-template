<?php
/**
 * WooCommerce > Settings > Order messages tab.
 *
 * @package AsimSaleem\WooOrderStatusSms
 */

namespace AsimSaleem\WooOrderStatusSms\Admin;

use AsimSaleem\WooOrderStatusSms\Engine\MessageTypes;
use AsimSaleem\WooOrderStatusSms\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Settings tab built on the WooCommerce settings API, which handles the
 * nonce ("woocommerce-settings") and the "manage_woocommerce" capability.
 * Values are sanitized per option through
 * woocommerce_admin_settings_sanitize_option_{$option}.
 */
final class SettingsTab {

	const TAB = 'wosst';

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function register() {
		add_filter( 'woocommerce_settings_tabs_array', array( $this, 'add_tab' ), 50 );
		add_action( 'woocommerce_settings_tabs_' . self::TAB, array( $this, 'render' ) );
		add_action( 'woocommerce_update_options_' . self::TAB, array( $this, 'save' ) );

		add_filter( 'woocommerce_admin_settings_sanitize_option_' . Settings::TEMPLATES, array( $this, 'sanitize_template' ), 10, 3 );
		add_filter( 'woocommerce_admin_settings_sanitize_option_' . Settings::STATUS_MAP, array( $this, 'sanitize_type' ), 10, 3 );
		add_filter( 'woocommerce_admin_settings_sanitize_option_' . Settings::DEFAULT_LANGUAGE, array( Settings::class, 'sanitize_language' ) );
		add_filter( 'woocommerce_admin_settings_sanitize_option_' . Settings::COUNTRY_CODE, array( Settings::class, 'sanitize_country_code' ) );
	}

	/**
	 * Add the tab.
	 *
	 * @param array $tabs Tabs.
	 * @return array
	 */
	public function add_tab( $tabs ) {
		$tabs[ self::TAB ] = __( 'Order messages', 'woo-order-status-sms-template' );
		return $tabs;
	}

	/**
	 * Templates are plain text: sanitize the raw value, not WooCommerce's
	 * wp_kses_post() result.
	 *
	 * @param mixed $value  Sanitized value.
	 * @param array $option Field.
	 * @param mixed $raw    Raw value.
	 * @return string
	 */
	public function sanitize_template( $value, $option, $raw ) {
		return Settings::sanitize_template( null === $raw ? $value : $raw );
	}

	/**
	 * Status map values must be a message type or empty.
	 *
	 * @param mixed $value  Sanitized value.
	 * @param array $option Field.
	 * @param mixed $raw    Raw value.
	 * @return string
	 */
	public function sanitize_type( $value, $option, $raw ) {
		return Settings::sanitize_type( null === $raw ? $value : $raw );
	}

	/**
	 * Field definitions for woocommerce_admin_fields().
	 *
	 * @return array
	 */
	public function fields() {
		$fields = array(
			array(
				'id'    => 'wosst_general',
				'type'  => 'title',
				'title' => __( 'Order messages', 'woo-order-status-sms-template' ),
				'desc'  => __( 'Write the messages once. On each order screen the plugin fills in the customer, totals and tracking, shows a preview, and gives you Copy, WhatsApp and SMS buttons. Messages are sent from your own phone or WhatsApp; no SMS gateway or paid API is used.', 'woo-order-status-sms-template' ),
			),
			array(
				'id'      => Settings::DEFAULT_LANGUAGE,
				'type'    => 'select',
				'title'   => __( 'Default language', 'woo-order-status-sms-template' ),
				'default' => 'en',
				'options' => Labels::languages(),
				'desc'    => __( 'Can be changed per order on the order screen.', 'woo-order-status-sms-template' ),
			),
			array(
				'id'                => Settings::COUNTRY_CODE,
				'type'              => 'text',
				'title'             => __( 'Default country calling code', 'woo-order-status-sms-template' ),
				'default'           => '92',
				'css'               => 'width: 6em;',
				'custom_attributes' => array( 'inputmode' => 'numeric' ),
				'desc'              => __( 'Used to turn local numbers such as 0300 0000000 into WhatsApp format (92 for Pakistan). The billing country is used when it is known.', 'woo-order-status-sms-template' ),
			),
			array(
				'id'          => Settings::SUPPORT_PHONE,
				'type'        => 'text',
				'title'       => __( 'Support phone', 'woo-order-status-sms-template' ),
				'default'     => '',
				'placeholder' => '0300 0000000',
				'desc'        => __( 'Available as {support_phone}.', 'woo-order-status-sms-template' ),
			),
			array(
				'id'      => Settings::COD_FIRST,
				'type'    => 'checkbox',
				'title'   => __( 'COD confirmation first', 'woo-order-status-sms-template' ),
				'desc'    => __( 'Suggest the COD confirmation message for cash on delivery orders that are pending, on hold or processing.', 'woo-order-status-sms-template' ),
				'default' => 'yes',
			),
			array(
				'id'      => Settings::LOG_NOTES,
				'type'    => 'checkbox',
				'title'   => __( 'Order notes', 'woo-order-status-sms-template' ),
				'desc'    => __( 'Add a private order note when a message is copied or opened in WhatsApp or SMS.', 'woo-order-status-sms-template' ),
				'default' => 'yes',
			),
			array(
				'id'   => 'wosst_general',
				'type' => 'sectionend',
			),
			array(
				'id'    => 'wosst_mapping',
				'type'  => 'title',
				'title' => __( 'Suggested message per order status', 'woo-order-status-sms-template' ),
				'desc'  => __( 'The order screen preselects this message. You can always pick another one.', 'woo-order-status-sms-template' ),
			),
		);

		$type_options = array( '' => __( 'No suggestion', 'woo-order-status-sms-template' ) ) + Labels::types();
		$defaults     = MessageTypes::default_status_map();
		foreach ( wc_get_order_statuses() as $status => $label ) {
			$slug     = preg_replace( '/^wc-/', '', $status );
			$fields[] = array(
				'id'      => Settings::STATUS_MAP . '[' . $slug . ']',
				'type'    => 'select',
				'title'   => $label,
				'default' => isset( $defaults[ $slug ] ) ? $defaults[ $slug ] : '',
				'options' => $type_options,
			);
		}
		$fields[] = array(
			'id'   => 'wosst_mapping',
			'type' => 'sectionend',
		);

		$placeholders = array();
		foreach ( Labels::placeholders() as $key => $description ) {
			$placeholders[] = '<code>{' . esc_html( $key ) . '}</code> ' . esc_html( $description );
		}
		$fields[] = array(
			'id'    => 'wosst_templates_help',
			'type'  => 'title',
			'title' => __( 'Templates', 'woo-order-status-sms-template' ),
			'desc'  => '<p>' . esc_html__( 'Put optional parts in square brackets: "[ Tracking: {tracking}.]" is left out when the order has no tracking number. Leave a template empty to use the default.', 'woo-order-status-sms-template' ) . '</p>'
				. '<details><summary>' . esc_html__( 'Placeholders', 'woo-order-status-sms-template' ) . '</summary><p>' . implode( '<br>', $placeholders ) . '</p></details>',
		);
		$fields[] = array(
			'id'   => 'wosst_templates_help',
			'type' => 'sectionend',
		);

		$descriptions = Labels::type_descriptions();
		$languages    = Labels::languages();
		foreach ( Labels::types() as $type => $label ) {
			$fields[] = array(
				'id'    => 'wosst_template_' . $type,
				'type'  => 'title',
				'title' => $label,
				'desc'  => $descriptions[ $type ],
			);
			foreach ( $languages as $language => $language_label ) {
				$fields[] = array(
					'id'                => Settings::TEMPLATES . '[' . Settings::template_key( $type, $language ) . ']',
					'type'              => 'textarea',
					/* translators: %s: language name. */
					'title'             => sprintf( __( '%s template', 'woo-order-status-sms-template' ), $language_label ),
					'default'           => '',
					'css'               => 'width: 100%; max-width: 640px; min-height: 90px;',
					'custom_attributes' => array(
						'placeholder' => MessageTypes::default_template( $type, $language ),
						'dir'         => MessageTypes::is_rtl( $language ) ? 'rtl' : 'ltr',
						'lang'        => $language,
						'rows'        => '4',
					),
				);
			}
			$fields[] = array(
				'id'   => 'wosst_template_' . $type,
				'type' => 'sectionend',
			);
		}

		/**
		 * Filters the settings fields of the Order messages tab.
		 *
		 * @param array $fields Fields for woocommerce_admin_fields().
		 */
		return apply_filters( 'wosst_settings_fields', $fields );
	}

	/**
	 * Output the tab.
	 *
	 * @return void
	 */
	public function render() {
		woocommerce_admin_fields( $this->fields() );
	}

	/**
	 * Save the tab.
	 *
	 * @return void
	 */
	public function save() {
		woocommerce_update_options( $this->fields() );
	}
}
