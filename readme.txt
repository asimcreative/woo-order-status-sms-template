=== Woo Order Status SMS Template ===
Contributors: asimcreative
Tags: woocommerce, whatsapp, sms, order status, urdu
Requires at least: 6.6
Tested up to: 7.2
Requires PHP: 7.4
WC requires at least: 8.0
WC tested up to: 11.3
Stable tag: 1.0.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Order status messages in English and Urdu, previewed on the order screen and sent by you with Copy, WhatsApp or SMS. No paid SMS API.

== Description ==

Write your order messages once. On each order the plugin fills in the customer's name, order number, total, courier and tracking number, shows a preview with an SMS length counter, and gives you Copy, WhatsApp click-to-chat and SMS buttons. You press send from your own phone or WhatsApp, so there is no gateway, no API key and no cost per message.

**Message types**

* Order processing
* Cash on delivery confirmation
* Shipped
* Delivered
* Cancelled

Each type has an English and an Urdu template with ready-made defaults. Urdu previews are shown right to left.

**Placeholders**

{name}, {first_name}, {order_number}, {total}, {amount_due}, {payment_method}, {items}, {tracking}, {courier}, {tracking_url}, {status}, {date}, {store_name} and {support_phone}.

**Optional segments**

Wrap text in square brackets and it is left out when its placeholder is empty. "[ Tracking number: {tracking}.]" disappears for orders without a tracking number, and "[ Please keep {amount_due} ready.]" only appears for cash on delivery orders that are still unpaid.

**Other features**

* Character and SMS segment counter for plain text (GSM-7) and Urdu or emoji (Unicode).
* Local phone numbers such as 0300 0000000 are turned into the international format WhatsApp needs.
* The rupee sign is written as "Rs" so English messages stay in one plain SMS.
* Courier, tracking number and tracking link fields on the order. Data from the WooCommerce Shipment Tracking extension is read too.
* Choose the suggested message for each order status, custom statuses included.
* Optional private order note each time a message is copied or opened in WhatsApp or SMS.
* Compatible with High-Performance Order Storage (HPOS).
* No external requests and no tracking.

== Installation ==

1. Upload the plugin folder to `/wp-content/plugins/` or install the zip from Plugins > Add New > Upload Plugin.
2. Activate the plugin. WooCommerce must be active.
3. Go to WooCommerce > Settings > Order messages to set the country calling code, support phone and templates.
4. Open any order and use the Customer message box on the right.

== Frequently Asked Questions ==

= Does this send SMS automatically? =

No, and that is on purpose. The plugin writes the message and opens WhatsApp, your SMS app or the clipboard. You press send. There is no gateway to pay for and no API key to manage.

= What does "2 SMS (UCS-2)" mean? =

One SMS holds 160 plain characters (GSM-7). Urdu and emoji use Unicode (UCS-2), where one SMS holds 70 characters and longer messages are split into parts of 67. The counter shows how many parts your carrier will charge for.

= My customers enter phone numbers like 0300-0000000. Will WhatsApp work? =

Yes. Spaces and dashes are removed and the leading 0 is replaced with your country code from the settings. Numbers that already start with + or 00 keep their own country code, and a 0 typed after the code (+92 (0)300 0000000) is dropped. A national number typed without the 0 (for example 3000000000, a 10-digit Indian or US number, or an 8-digit Qatar number) gets the country code too, taken from the billing country when the plugin knows it.

= Can I change the messages or add another language? =

Yes. Every template can be edited under WooCommerce > Settings > Order messages; leave one empty to go back to the default. The built-in languages are English and Urdu; use the wosst_message filter to swap in text for another language, or edit the Urdu templates to suit Roman Urdu.

= Does it work with custom order statuses such as "Shipped" or "Delivered"? =

Yes. Every registered status appears in the status mapping, so you can link it to a message type.

= What happens when I delete the plugin? =

Its settings are removed. Courier and tracking details on orders are kept, because they are part of your order history.

== Changelog ==

= 1.0.1 =
* Fixed: the amount due on cash on delivery orders leaves out partial refunds.
* Fixed: a 0 typed after the calling code (+92 (0)300 0000000) is dropped from WhatsApp and SMS links.
* Fixed: numbers typed without a leading 0 get the calling code for India, the US and Canada, the UK, Bangladesh and the Gulf countries, not only for Pakistani mobiles.

= 1.0.0 =
* First release: five message types in English and Urdu, placeholders with optional segments, order screen preview with Copy, WhatsApp and SMS buttons, SMS counter, tracking fields, status mapping, HPOS support.
