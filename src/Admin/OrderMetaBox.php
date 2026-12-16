<?php
/**
 * "Customer message" box on the order edit screen.
 *
 * @package AsimSaleem\WooOrderStatusSms
 */

namespace AsimSaleem\WooOrderStatusSms\Admin;

use AsimSaleem\WooOrderStatusSms\Engine\MessageTypes;
use AsimSaleem\WooOrderStatusSms\Engine\OrderVariables;
use AsimSaleem\WooOrderStatusSms\Engine\Phone;
use AsimSaleem\WooOrderStatusSms\MessageComposer;

defined( 'ABSPATH' ) || exit;

/**
 * Shows the composed message with Copy, WhatsApp and SMS buttons, and the
 * courier and tracking fields the shipped message uses.
 *
 * Works on both order screens: the legacy post editor (shop_order) and the
 * High-Performance Order Storage screen (woocommerce_page_wc-orders).
 */
final class OrderMetaBox {

	const NONCE_ACTION = 'wosst_save_order';
	const NONCE_FIELD  = 'wosst_nonce';

	/**
	 * Couriers offered as suggestions in the courier field.
	 *
	 * @var string[]
	 */
	const COURIERS = array( 'TCS', 'Leopards', 'M&P', 'PostEx', 'Trax', 'Call Courier', 'BlueEx', 'Rider', 'Swyft', 'Pakistan Post', 'DHL' );

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function register() {
		add_action( 'add_meta_boxes', array( $this, 'add' ), 10, 2 );
		add_action( 'woocommerce_process_shop_order_meta', array( $this, 'save' ), 20, 1 );
	}

	/**
	 * Screen id of the order edit screen in use.
	 *
	 * @return string
	 */
	public static function screen_id() {
		if ( function_exists( 'wc_get_page_screen_id' ) ) {
			return wc_get_page_screen_id( 'shop-order' );
		}
		return 'shop_order';
	}

	/**
	 * Add the box.
	 *
	 * @return void
	 */
	public function add() {
		add_meta_box(
			'wosst-message',
			__( 'Customer message', 'woo-order-status-sms-template' ),
			array( $this, 'render' ),
			self::screen_id(),
			'side',
			'high'
		);
	}

	/**
	 * Output the box.
	 *
	 * @param \WP_Post|\WC_Order $post_or_order Post (legacy screen) or order (HPOS screen).
	 * @return void
	 */
	public function render( $post_or_order ) {
		$order = $post_or_order instanceof \WC_Order ? $post_or_order : wc_get_order( $post_or_order->ID );
		if ( ! $order ) {
			return;
		}

		$messages  = MessageComposer::all( $order );
		$language  = MessageComposer::language( $order );
		$type      = MessageComposer::suggested_type( $order );
		$phone     = MessageComposer::phone( $order );
		$text      = $messages[ $type ][ $language ];
		$length    = MessageComposer::length( $text );
		$tracking  = OrderVariables::tracking( $order );
		$types     = Labels::types();
		$languages = Labels::languages();

		wp_nonce_field( self::NONCE_ACTION, self::NONCE_FIELD );
		?>
		<div class="wosst"
			data-order-id="<?php echo esc_attr( (string) $order->get_id() ); ?>"
			data-phone="<?php echo esc_attr( $phone ); ?>"
			data-messages="<?php echo esc_attr( wp_json_encode( $messages ) ); ?>">

			<p class="wosst-row">
				<label for="wosst-type"><?php esc_html_e( 'Message', 'woo-order-status-sms-template' ); ?></label>
				<select id="wosst-type" class="wosst-type">
					<?php foreach ( $types as $id => $label ) : ?>
						<option value="<?php echo esc_attr( $id ); ?>" <?php selected( $type, $id ); ?>><?php echo esc_html( $label ); ?></option>
					<?php endforeach; ?>
				</select>
			</p>

			<p class="wosst-row">
				<label for="wosst-language"><?php esc_html_e( 'Language', 'woo-order-status-sms-template' ); ?></label>
				<select id="wosst-language" name="wosst_language" class="wosst-language">
					<?php foreach ( $languages as $code => $label ) : ?>
						<option value="<?php echo esc_attr( $code ); ?>" <?php selected( $language, $code ); ?>><?php echo esc_html( $label ); ?></option>
					<?php endforeach; ?>
				</select>
			</p>

			<label class="screen-reader-text" for="wosst-preview"><?php esc_html_e( 'Message preview', 'woo-order-status-sms-template' ); ?></label>
			<textarea id="wosst-preview" class="wosst-preview" rows="7" dir="<?php echo MessageTypes::is_rtl( $language ) ? 'rtl' : 'ltr'; ?>" lang="<?php echo esc_attr( $language ); ?>"><?php echo esc_textarea( $text ); ?></textarea>
			<p class="wosst-counter description" aria-live="polite">
				<?php
				printf(
					/* translators: 1: characters, 2: SMS parts, 3: encoding. */
					esc_html__( '%1$d characters, %2$d SMS (%3$s)', 'woo-order-status-sms-template' ),
					(int) $length['characters'],
					(int) $length['segments'],
					esc_html( $length['encoding'] )
				);
				?>
			</p>
			<p class="wosst-edited description" hidden><?php esc_html_e( 'Edited by hand. Pick the message again to reset it.', 'woo-order-status-sms-template' ); ?></p>

			<div class="wosst-actions">
				<button type="button" class="button wosst-copy"><?php esc_html_e( 'Copy', 'woo-order-status-sms-template' ); ?></button>
				<a class="button button-primary wosst-whatsapp" target="_blank" rel="noopener noreferrer" href="<?php echo esc_url( Phone::whatsapp_link( $phone, $text ) ); ?>"><?php esc_html_e( 'WhatsApp', 'woo-order-status-sms-template' ); ?></a>
				<a class="button wosst-sms" href="<?php echo esc_url( Phone::sms_link( $phone, $text ), array( 'sms' ) ); ?>"><?php esc_html_e( 'SMS', 'woo-order-status-sms-template' ); ?></a>
			</div>

			<p class="description wosst-phone">
				<?php
				if ( '' !== $phone ) {
					/* translators: %s: phone number in international format. */
					printf( esc_html__( 'Customer: +%s', 'woo-order-status-sms-template' ), esc_html( $phone ) );
				} else {
					esc_html_e( 'No valid phone number on this order. WhatsApp will ask which chat to use.', 'woo-order-status-sms-template' );
				}
				?>
			</p>

			<hr>
			<p class="wosst-row">
				<label for="wosst-courier"><?php esc_html_e( 'Courier', 'woo-order-status-sms-template' ); ?></label>
				<input type="text" id="wosst-courier" name="wosst_courier" class="wosst-field" data-key="courier" list="wosst-couriers" value="<?php echo esc_attr( $tracking['courier'] ); ?>" autocomplete="off">
				<datalist id="wosst-couriers">
					<?php foreach ( self::COURIERS as $courier ) : ?>
						<option value="<?php echo esc_attr( $courier ); ?>"></option>
					<?php endforeach; ?>
				</datalist>
			</p>
			<p class="wosst-row">
				<label for="wosst-tracking"><?php esc_html_e( 'Tracking number', 'woo-order-status-sms-template' ); ?></label>
				<input type="text" id="wosst-tracking" name="wosst_tracking" class="wosst-field" data-key="tracking" value="<?php echo esc_attr( $tracking['number'] ); ?>" autocomplete="off">
			</p>
			<p class="wosst-row">
				<label for="wosst-tracking-url"><?php esc_html_e( 'Tracking link', 'woo-order-status-sms-template' ); ?></label>
				<input type="url" id="wosst-tracking-url" name="wosst_tracking_url" class="wosst-field" data-key="tracking_url" value="<?php echo esc_attr( $tracking['url'] ); ?>" placeholder="https://" autocomplete="off">
			</p>
			<p class="description"><?php esc_html_e( 'Saved with the order. The preview updates as you type.', 'woo-order-status-sms-template' ); ?></p>
		</div>
		<?php
	}

	/**
	 * Save courier, tracking and language with the order.
	 *
	 * @param int $order_id Order id.
	 * @return void
	 */
	public function save( $order_id ) {
		if ( ! isset( $_POST[ self::NONCE_FIELD ] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST[ self::NONCE_FIELD ] ) ), self::NONCE_ACTION ) ) {
			return;
		}
		if ( ! current_user_can( 'edit_shop_order', $order_id ) && ! current_user_can( 'edit_shop_orders' ) ) {
			return;
		}
		$order = wc_get_order( $order_id );
		if ( ! $order ) {
			return;
		}

		$courier  = isset( $_POST['wosst_courier'] ) ? sanitize_text_field( wp_unslash( $_POST['wosst_courier'] ) ) : '';
		$tracking = isset( $_POST['wosst_tracking'] ) ? sanitize_text_field( wp_unslash( $_POST['wosst_tracking'] ) ) : '';
		$url      = isset( $_POST['wosst_tracking_url'] ) ? esc_url_raw( wp_unslash( $_POST['wosst_tracking_url'] ), array( 'http', 'https' ) ) : '';
		$language = isset( $_POST['wosst_language'] ) ? sanitize_key( wp_unslash( $_POST['wosst_language'] ) ) : '';

		$order->update_meta_data( OrderVariables::META_COURIER, $courier );
		$order->update_meta_data( OrderVariables::META_TRACKING, $tracking );
		$order->update_meta_data( OrderVariables::META_TRACKING_URL, $url );
		if ( in_array( $language, MessageTypes::LANGUAGES, true ) ) {
			$order->update_meta_data( OrderVariables::META_LANGUAGE, $language );
		}
		$order->save();
	}
}
