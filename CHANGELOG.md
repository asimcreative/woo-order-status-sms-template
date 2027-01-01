# Changelog

All notable changes to this project are documented in this file. The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/) and the project uses [Semantic Versioning](https://semver.org/).

## Unreleased

### Fixed

- The SMS counter could show one part too few when an emoji or a two-position character such as `€` or `[` fell on the border between two parts. Phones move it to the next part instead of splitting it.

## 1.0.1 - 2026-12-21

### Fixed

- `{amount_due}` ignored partial refunds, so after one item was refunded before dispatch the shipped message still asked the customer to keep the full total ready. It is now the total minus refunds, and empty when nothing is left to pay (a fully refunded or free order no longer says "keep Rs 0.00 ready").
- Phone numbers typed with both the calling code and the 0, such as `+92 (0)300 0000000` or `0092 0300 0000000`, kept the 0 and produced WhatsApp and SMS links to a number that does not exist. The 0 is now dropped for Pakistan, India, Bangladesh, the UK, the UAE and Saudi Arabia.
- Phone numbers typed without a leading 0 now get the calling code for India, the US and Canada, the UK, Bangladesh and the Gulf countries, not only for Pakistani mobiles, so wa.me and sms: links open the right chat (for example 9876543210 with an Indian billing address becomes 919876543210 instead of 9876543210).

## 1.0.0 - 2026-12-16

### Added

- Template engine with `{placeholder}` values and optional `[ ... ]` segments that drop out when a value is empty.
- Five message types (processing, COD confirmation, shipped, delivered, cancelled) with English and Urdu default templates.
- Order variables: name, order number, total, amount due for unpaid cash on delivery orders, items, courier, tracking number and link, status, date, store name and support phone.
- Support for the WooCommerce Shipment Tracking extension's tracking data.
- "Customer message" box on the order screen with live preview, right-to-left Urdu preview, SMS character and segment counter, and Copy, WhatsApp and SMS buttons.
- Courier, tracking number, tracking link and message language fields saved as order meta.
- WooCommerce > Settings > Order messages tab: default language, country calling code, support phone, status mapping and templates.
- Optional private order note when a message is copied or opened in WhatsApp or SMS.
- Phone normalisation to international format for wa.me and sms: links.
- Rupee prices written as "Rs" so English messages stay in GSM-7.
- Filters: `wosst_message_vars`, `wosst_message`, `wosst_price_text` and `wosst_settings_fields`.
- HPOS compatibility declaration and support for both order screens.
- Uninstall routine that removes the plugin options on single sites and multisite.
- PHPUnit tests for the template engine, message length, phones, message types, order variables, price text, settings and uninstall.
