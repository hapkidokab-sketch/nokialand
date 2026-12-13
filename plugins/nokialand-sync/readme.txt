=== Nokialand Sync ===
Requires at least: 6.0
Requires PHP: 7.4
Requires Plugins: woocommerce
Stable tag: 1.0.0
License: GPLv2 or later

Sends WooCommerce products to other sites and keeps their price and stock in step.

== Description ==

* Target sites: WooCommerce (REST API keys) or any custom-coded site (signed JSON to one endpoint; ready receiver for PHP + MySQL in receiver/).
* Send from: the plugin's Products tab, the WooCommerce products list (bulk actions), or the box on the product edit screen.
* Link existing products on a target by SKU without changing them.
* Automatic updates: any change of price or stock (admin edit, order, import, direct meta write) is queued and sent a few seconds later, only if something changed.
* Per-site price rule: multiplier (toman ↔ rial), percent, fixed amount, rounding.
* Variable products and variations, categories (created with their parents), attributes, images.
* Background queue: Action Scheduler (bundled with WooCommerce). Log tab, status badges.
* Read-only product feed for sites that prefer to pull: /wp-json/nls/v1/products (key protected).
* WP-CLI: wp nls sites | wp nls test <site> | wp nls push <id|all> --site=<site> [--mode=full|price|link]

== Installation ==

1. Upload the zip in Plugins → Add New → Upload, activate.
2. WooCommerce → همگام‌سازی سایت‌ها → افزودن سایت.
