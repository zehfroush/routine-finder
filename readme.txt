=== Routine Finder for WooCommerce ===
Requires at least: 6.0
Tested up to: 6.9
Requires PHP: 7.4
WC requires at least: 7.0
Stable tag: 1.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

A mobile-friendly "find your routine" quiz for WooCommerce, with left-to-right and right-to-left layouts.

== Description ==

Customers answer a few questions, see a matching set of products and add them all to the cart with a bundle discount.

* Questions & answers: any number of questions and answers. Set a default answer for each question so the page opens with a ready-made routine.
* Routines: title, conditions (which answers lead to it), 1 to 6 products, a warning note, its own discount and button text.
  The first routine from the top that matches the answers is shown, so place more specific routines higher.
* Check combinations: a table of every possible combination of answers and the routine shown for it.
* Appearance & texts: texts, 12 colors, corner radius and what happens after adding to cart. Fonts always come from your theme.
* Backup: export and import settings as JSON, and reset to the defaults.

= Discount =

The button adds every product of the routine to the cart with one click. The cart shows a separate discount line, such as "Gum health routine discount".
The discount only applies while all products of that routine are in the cart. If the quantities differ, it covers complete sets only.
No separate bundle plugin is needed.

== Installation ==

1. Go to Plugins > Add New Plugin > Upload Plugin, upload the zip file and activate the plugin.
2. Go to WooCommerce > Routine Finder. In the "Routines & products" tab, choose products for each routine and save.
3. Add the [routine_finder] shortcode to a page. In the Flatsome UX Builder, a "Routine Finder" element is also available under Content.

== Notes ==

* For a variable product, choose one specific variation.
* If a product goes out of stock, it is marked "Out of stock" and the routine's buy button is replaced by a message.
* If you use a page cache, clear it after changing prices or settings.
* The JavaScript file does not need jQuery and only loads on pages that use the shortcode.
* The plugin does not modify theme or core files. Deleting it also deletes its settings.

== Changelog ==

= 1.1.0 =
* First public release, with the settings page, default content and documentation in English.
* The layout follows the text direction of the site.
* Persian digits are optional and off by default.

= 1.0.1 =
* Rewrote the product search in the dashboard: it treats the Arabic and Persian forms of Yeh and Kaf as the same letter, also searches by SKU and ID, and lists the latest products before anything is typed.

= 1.0.0 =
* Initial version.
