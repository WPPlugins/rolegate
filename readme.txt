=== RoleGate – Payment Methods by User Role for WooCommerce ===
Contributors: zeejaystudio
Tags: payment methods, user role, payment gateways, b2b, wholesale
Requires at least: 6.5
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Show or hide WooCommerce payment methods by user role. Invoice for wholesale, cards for guests. Works on the Checkout block and classic checkout.

== Description ==

Not every customer should see every payment method. Wholesale buyers may pay by bank transfer or invoice, while guests should pay by card. **RoleGate** lets you choose, in one simple grid, which payment methods each user role can use at checkout.

It works with the **WooCommerce Checkout block**, the default checkout in new stores, the classic `[woocommerce_checkout]` checkout and the "Pay for order" page.

= Features =

* One grid: payment methods down the side, user roles across the top. Untick a box to hide that method from that role.
* A "Guests (not logged in)" column for visitors without an account
* Works with every payment method, including Stripe, PayPal, bank transfer, cheque, cash on delivery and custom gateways
* Works with every user role, including roles added by wholesale, membership and B2B plugins
* Hidden payment methods are also blocked when an order is placed, so they can't be used by changing the page
* Warns you when a role is left with no payment method
* Customers with several roles can use a payment method if any of their roles can
* Everything stays allowed until you change it, so new payment methods and roles work straight away

= Examples =

* Bank transfer and cheque only for the "Wholesale customer" role
* Cash on delivery only for logged-in customers, never for guests
* Hide "Invoice" from everyone except approved trade accounts

== Installation ==

1. Install and activate the plugin. WooCommerce must be active.
2. Go to **WooCommerce > Settings > Payment Methods by Role**.
3. Untick the payment methods each role should not see, and save.

== Frequently Asked Questions ==

= Does it work with the WooCommerce Checkout block? =

Yes. It works on the Checkout block, the classic checkout and the Pay for order page.

= Can a customer still use a hidden payment method? =

No. WooCommerce checks the payment method again when the order is placed, and hidden methods are rejected.

= Which roles can I choose? =

Every role on your site, plus "Guests (not logged in)". Roles added by other plugins, such as "Wholesale customer", appear automatically.

= What happens if a customer has more than one role? =

They can use a payment method if at least one of their roles is allowed to.

= What happens when I add a new payment method? =

It's allowed for everyone until you untick it.

= Does it send any data anywhere? =

No. The plugin does not connect to any external service.

= For developers =

Filters: `zjspm_is_allowed` (final say per payment method), `zjspm_current_roles`, `zjspm_roles`. Actions: `zjspm_loaded`, `zjspm_settings_after_grid`, `zjspm_settings_saved`.

== Screenshots ==

1. The payment methods and roles grid.
2. Checkout for a wholesale customer showing only bank transfer and cheque.

== Changelog ==

= 1.0.0 =
* First release.
