# Woo Order Status SMS Template: WooCommerce order messages for WhatsApp and SMS in English and Urdu

Woo Order Status SMS Template is a free, open-source WooCommerce plugin for small stores that writes order status messages in English and Urdu and lets you send them from the order screen with Copy, WhatsApp and SMS buttons. It is built by [Muhammad Asim Saleem](https://www.asimsaleem.dev).

On each order it fills in the customer's name, order number, total, courier and tracking number and shows a live preview with an SMS length counter. You send the message yourself from your own phone or WhatsApp. There is no paid SMS gateway, no API key and no per-message cost.

**Install:** download a zip of this repository and upload it under **Plugins → Add New → Upload Plugin**, or `git clone https://github.com/asimcreative/woo-order-status-sms-template.git` into `wp-content/plugins`.

[![CI](https://github.com/asimcreative/woo-order-status-sms-template/actions/workflows/ci.yml/badge.svg)](https://github.com/asimcreative/woo-order-status-sms-template/actions/workflows/ci.yml) [![License: GPL v2+](https://img.shields.io/badge/license-GPL--2.0--or--later-blue.svg)](LICENSE) [![WordPress 6.6+](https://img.shields.io/badge/WordPress-6.6%2B-21759b.svg)](https://wordpress.org/) [![WooCommerce 8.0+](https://img.shields.io/badge/WooCommerce-8.0%2B-7f54b3.svg)](https://woocommerce.com/) [![PHP 7.4+](https://img.shields.io/badge/PHP-7.4%2B-777bb4.svg)](https://www.php.net/) [![HPOS compatible](https://img.shields.io/badge/HPOS-compatible-success.svg)](https://woocommerce.com/document/high-performance-order-storage/)

![Customer message box on an order screen on a local test store (WordPress 7.2, WooCommerce 11.3): the filled-in "Order received" message, its character and SMS count, Copy, WhatsApp and SMS buttons, and courier and tracking fields](docs/screenshot-order-message.png)

Built for small stores, especially cash on delivery shops in Pakistan, where a quick WhatsApp message ("your parcel is on its way, please keep Rs 2,450 ready") saves failed deliveries and returns.

## Features

- **Five message types:** order processing, COD confirmation, shipped, delivered and cancelled.
- **English and Urdu templates** for each type, with sensible defaults. Urdu previews are shown right to left.
- **Placeholders** such as `{name}`, `{order_number}`, `{total}` and `{tracking}`, plus courier, tracking link, amount due, items and more.
- **Optional segments:** wrap text in `[ ... ]` and it is left out when its placeholder is empty, so "Tracking number: ." never reaches a customer.
- **Order screen box** with type and language pickers, live preview, character and SMS segment counter (GSM-7 and Unicode), and Copy, WhatsApp click-to-chat and SMS buttons.
- **Courier and tracking fields** on the order, saved as order meta. Reads the WooCommerce Shipment Tracking extension's data too, when it is installed.
- **Status mapping:** choose which message is suggested for each order status, including custom statuses. COD orders can get the COD confirmation first.
- **Phone normalisation:** `0300 0000000`, `+92 300 0000000`, `+92 (0)300 0000000` and `0092...` all become `923000000000` for wa.me links.
- **SMS-friendly prices:** the rupee sign `₨` is written as `Rs`, so an English message stays in one cheap GSM-7 SMS instead of switching to Unicode.
- **Optional order notes:** a private note such as `Customer message "Shipped" (English) opened in WhatsApp by Asim.` is added when you use Copy, WhatsApp or SMS.
- **HPOS compatible** (High-Performance Order Storage) and the legacy posts screen.
- **No external requests.** Nothing is sent from your server, and no data leaves the store.

## Screenshots

![WooCommerce, Settings, Order messages tab: default language, calling code, support phone and the suggested message per order status](docs/screenshot-settings.png)

Screenshots are from a local test store (WordPress 7.2, WooCommerce 11.3) with sample products and a test order.

## Requirements

- WordPress 6.6 or newer (tested up to 7.2)
- WooCommerce 8.0 or newer (tested up to 11.3)
- PHP 7.4 or newer

## Installation

1. Download the plugin folder (or a zip of this repository) and upload it to `wp-content/plugins/woo-order-status-sms-template`.
2. Activate **Woo Order Status SMS Template** under **Plugins**.
3. Go to **WooCommerce > Settings > Order messages** to set your country calling code, support phone and templates.

To build a clean zip without the development files:

```bash
git archive --format=zip --prefix=woo-order-status-sms-template/ -o woo-order-status-sms-template.zip HEAD
```

`.gitattributes` keeps tests and tooling out of the archive.

## Usage

1. Open an order (**WooCommerce > Orders**, then click an order).
2. In the **Customer message** box on the right, the plugin suggests a message for the order's status. Change the type or language if you need to.
3. For a shipped message, fill in the courier, tracking number and tracking link. The preview updates as you type.
4. Click **WhatsApp** to open a chat with the customer and the text already filled in, **SMS** to open your phone's messaging app, or **Copy** to paste it anywhere.
5. Click **Update** on the order to save the courier, tracking and language for next time.

wa.me links open WhatsApp Desktop or WhatsApp Web on a computer and the app on a phone, so open the order on your phone to send from the store's WhatsApp number.

### Placeholders

| Placeholder | Example | Notes |
| --- | --- | --- |
| `{name}` | Ayesha Khan | Billing first and last name, falls back to shipping name |
| `{first_name}` | Ayesha | |
| `{order_number}` | 1042 | Respects sequential order number plugins |
| `{total}` | Rs 2,450.00 | Order total in the store's price format |
| `{amount_due}` | Rs 2,450.00 | The total minus partial refunds. Only for cash on delivery orders that are still to be paid, empty otherwise |
| `{payment_method}` | Cash on delivery | Payment method title |
| `{items}` | Lawn suit x2, Dupatta x1 | Up to five lines, then "+N" |
| `{tracking}` | LE99887766 | Tracking number |
| `{courier}` | Leopards | Courier name |
| `{tracking_url}` | https://example.com/track | Tracking link |
| `{status}` | Processing | Order status label |
| `{date}` | 16 December 2026 | Order date in the site's date format |
| `{store_name}` | Example Store | Site title |
| `{support_phone}` | 0300 0000000 | From the settings |

Unknown placeholders are left as they are, so a typo stays visible in the preview.

### Optional segments

Text inside square brackets is shown only when every placeholder in it has a value:

```text
Hi {name}, your order #{order_number} is on its way.[ Tracking number: {tracking}.][ Please keep {amount_due} ready at delivery.]
```

For a prepaid order with no tracking number this becomes:

```text
Hi Ayesha, your order #1042 is on its way.
```

Brackets without a placeholder inside are kept as normal text.

### Example messages

English, shipped, cash on delivery:

```text
Hi Ayesha Khan, your order #1042 is on its way. Courier: Leopards. Tracking number: LE99887766. Please keep Rs 2,450.00 ready at delivery. - Example Store
```

Urdu, delivered:

```text
Ayesha Khan، آپ کا آرڈر نمبر 1042 ڈیلیور ہو گیا ہے۔ Example Store سے خریداری کا شکریہ!
```

## Settings

**WooCommerce > Settings > Order messages** has three parts:

- **Order messages:** default language, default country calling code (for example `92`), support phone, "COD confirmation first" and "Order notes".
- **Suggested message per order status:** the message preselected for each order status. You can always pick another one on the order screen.
- **Templates:** an English and an Urdu template for each message type. Leave a template empty to use the built-in default.

## Hooks for developers

```php
// Add or change placeholder values.
add_filter( 'wosst_message_vars', function ( array $vars, WC_Order $order ) {
	$vars['city'] = $order->get_shipping_city();
	return $vars;
}, 10, 2 );

// Change the final message text.
add_filter( 'wosst_message', function ( $text, $type, $language, $order ) {
	return $text . ' Reply STOP to opt out.';
}, 10, 4 );

// Change how prices are written in messages.
add_filter( 'wosst_price_text', function ( $text, $amount, $currency ) {
	return 'PKR ' . number_format( $amount );
}, 10, 3 );

// Add fields to the settings tab.
add_filter( 'wosst_settings_fields', function ( array $fields ) {
	return $fields;
} );
```

Order meta keys: `_wosst_courier`, `_wosst_tracking_number`, `_wosst_tracking_url` and `_wosst_language`. They are written with `$order->update_meta_data()`, so they work with HPOS.

## Development

```bash
composer install
composer test     # PHPUnit tests for the template engine, lengths, phones, types and settings
composer phpcs    # WordPress coding standards
```

The unit tests do not need WordPress or a database. They cover the template engine (placeholders, optional segments, whitespace and Urdu punctuation), SMS segment counting, phone normalisation, message type suggestions, order variables, price text, settings sanitizers and uninstall.

## FAQ

### Does this send SMS automatically?

No, and that is on purpose. The plugin writes the message and opens WhatsApp, your SMS app or the clipboard. You press send. There is no gateway to pay for and no API key to manage.

### What does "2 SMS (UCS-2)" mean?

One SMS holds 160 plain characters (GSM-7). Urdu and emoji use Unicode (UCS-2), where one SMS holds 70 characters and longer messages are split into parts of 67. The counter shows how many parts your carrier will charge for.

### My customers enter phone numbers like 0300-0000000. Will WhatsApp work?

Yes. Spaces and dashes are removed and the leading 0 is replaced with your country code from the settings. Numbers that already start with `+` or `00` keep their own country code. A national number typed without the 0 (for example 3000000000, a 10-digit Indian or US number, or an 8-digit Qatar number) gets the country code too, taken from the billing country when the plugin knows it.

### Can I change the messages or add another language?

Yes. Every template can be edited under **WooCommerce > Settings > Order messages**; leave one empty to go back to the default. The built-in languages are English and Urdu; use the `wosst_message` filter to swap in text for another language, or edit the Urdu templates to suit Roman Urdu.

### Does it work with custom order statuses such as "Shipped" or "Delivered"?

Yes. Every registered status appears in the status mapping, so you can link it to a message type.

### What happens when I delete the plugin?

Its settings are removed. Courier and tracking details on orders are kept, because they are part of your order history.

## Changelog

See [CHANGELOG.md](CHANGELOG.md).

## License

GPL-2.0-or-later. See [LICENSE](LICENSE).

Built by [Asim Saleem](https://www.asimsaleem.dev)
