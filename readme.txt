=== SW Bulk Edit Inventory for WooCommerce ===
Contributors: spaceworksnet
Donate link: https://buymeacoffee.com/spaceworks
Tags: woocommerce, inventory, stock, bulk edit, sku
Requires at least: 5.5
Tested up to: 7.1
Requires PHP: 7.4
Requires Plugins: woocommerce
Stable tag: 1.0.9
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Lightweight, spreadsheet-like bulk editor for WooCommerce stock (Qty/Price/SKU).

== Description ==
**SW Bulk Edit Inventory for WooCommerce** shows your products and their variations in one table so that you can update titles, SKUs, regular prices and stock quantities in one go.

* Products and variations in one table (variations are listed under their parent product)
* Edit title, SKU, regular price, "Manage stock" and stock quantity
* Only the rows and fields you changed are saved
* Each row is saved separately: a duplicated SKU on one row does not stop the others, and failed rows are listed
* Search by title or SKU, filter by stock status, 5–200 rows per page
* HPOS (High-Performance Order Storage) compatible
* Translation-ready (translations are delivered through translate.wordpress.org)

The editor is under **Products → SW Bulk Inventory** and is available to users who can manage WooCommerce.

== Installation ==
1. Install and activate WooCommerce.
2. Upload the `sw-bulk-edit-inventory-for-woocommerce` folder to `/wp-content/plugins/`, or install the plugin from **Plugins → Add New**.
3. Activate the plugin and open **Products → SW Bulk Inventory**.

== Frequently Asked Questions ==
= The stock columns are not shown. =
Enable stock management under **WooCommerce → Settings → Products → Inventory**. The editor shows the stock columns only when it is enabled.

= Can I edit the sale price? =
Not in this version. Only the regular price can be edited.

= Does the plugin send any data to an external server? =
No. The "Report a bug" and "Support / Feedback" links open space-works.net only when you click them. The plugin version, WordPress and PHP versions and your site URL are placed after "#" in that link, so they are not sent to the server or recorded in access logs.

== Screenshots ==
1. Products and variations in one table. Edit title, SKU, regular price, "Manage stock" and stock quantity, then click Save Changes.
2. Search by title or SKU to narrow the list before editing.

== Changelog ==
= 1.0.9 =
- Translation files are no longer bundled; translations are delivered through translate.wordpress.org.

= 1.0.8 =
- Security hardening: translated labels are escaped before they are added to the editor table.

= 1.0.7 =
- When more than 200 rows are sent at once, the editor now says how many rows were not saved and keeps them on screen.
- Stock status filter labels and the page navigation (Page / Previous / Next) are now translatable.
- Plugins screen: added an "Open editor" link and "Report a bug", "Support / Feedback" and "Donate via PayPal" links.
- Admin footer: added a "Support / Feedback" link.
- The bug-report link now carries only the plugin, version, WordPress, PHP, site URL and error code, even when the values are changed by a filter.
- Security hardening: search input is unslashed before sanitizing, and the stock-management notice is passed through wp_kses (WordPress Plugin Check).
- Declares WooCommerce as a required plugin. Tested with WordPress 7.1 and WooCommerce 11.3.

= 1.0.6 =
- The SpaceWorks footer (developer, report a bug, donation links) now appears only on this plugin's own admin screen, in the same format as other SpaceWorks plugins.
- Fix: a duplicated or invalid SKU no longer stops the whole save with a server error. Each row is saved separately and failed rows are listed.
- Only changed rows and fields are saved (product titles and modified dates of untouched products are no longer rewritten).
- Up to 200 rows are saved per request (same as the list limit).

= 1.0.5 =
- "Report a bug" link now opens space-works.net/report-issues/ with plugin, version, WP, PHP and site URL in the URL fragment.
