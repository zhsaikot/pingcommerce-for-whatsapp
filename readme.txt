=== PingCommerce – Lightweight Store for WhatsApp ===
Contributors: zhsaikot
Tags: whatsapp, ecommerce, store, bangladesh, bkash
Requires at least: 6.2
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Lightweight, zero-server-cost WordPress e-commerce plugin for WhatsApp orders with Bangladesh delivery zones, bKash/Nagad support, and built-in order management — no WooCommerce required.

== Description ==

**PingCommerce** lets you launch a fast, mobile-first online store inside WordPress and receive structured customer orders directly on WhatsApp — with zero external API keys, zero monthly SaaS fees, and no WooCommerce bloat.

= Key Features =
* **Zero WooCommerce Required:** Dedicated `pingc_product` custom post type with categories, Visual Variation Repeater (Size, Color swatches, Weight, Flavor, Custom), gallery uploader, SKU, stock tracking, and sale pricing.
* **Unified Storefront & Custom Permalinks:** Renders `[pingc_grid]` cleanly on both Classic and Block themes with configurable Storefront & Product permalink slugs.
* **Server-Side Price, Coupon & Total Security:** All product/variation prices, delivery fees, and promo discounts are calculated and verified on the server before saving to the database.
* **1-Page Guest Checkout & WhatsApp Flow:** Itemized order summary with savings badge, generates a clean `wa.me` link plus a **Copy Order Summary** clipboard fallback.
* **Bangladesh-First Delivery & Payments:** Configurable Inside Dhaka, Outside Dhaka, and Store Pickup fees, plus Cash on Delivery, bKash, Nagad (with TrxID), and Bank Transfer.
* **Anti-Spam & Stock Protection:** Hidden honeypot field, IP-based rate limiting via WordPress Transients, BD phone validation, and configurable stock deduction (on Confirmed or New).
* **Clean Admin & WP Dashboard Integration:** Overview KPIs, 7-day SVG revenue chart, WP Dashboard Store Snapshot widget & notifications, Manual Order Entry, inline status dropdown, `+N more` item popover, order detail modal, 1-click WhatsApp reply, print-ready HTML invoice, and CSV export.
* **Appearance & Global Color Sync:** Choose between Plugin Custom Colors (6 separate pickers), Active WordPress Theme Global Colors, or Elementor Global Colors, plus product card layout controls.
* **1-Click Demo Importer:** Seed 8 sample products with bundled images in one click.

== Installation ==

1. Upload the `pingcommerce-for-whatsapp` folder to `/wp-content/plugins/`.
2. Activate the plugin through the **Plugins** menu in WordPress.
3. Go to **PingCommerce → Settings** to configure your WhatsApp number, delivery fees, and payment methods.
4. Add `[pingc_grid]` (or the **PingCommerce Product Grid** block) to any page.

== Changelog ==

= 1.0.0 =
* Initial release.
