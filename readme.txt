=== ManpreetDev Variation Swatches for WooCommerce ===
Contributors: manpreetdev
Tags: woocommerce, variation swatches, color swatches, product filter, attributes
Requires at least: 6.4
Tested up to: 7.2
Requires PHP: 8.0
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Color, image, label and radio swatches for product variations, shop pages and filters. Every feature is free.

== Description ==

Replaces the dropdowns of variable products with swatches customers can see and click. The plugin sits on top of the normal WooCommerce variation form, so prices, stock, images and the cart keep working the way WooCommerce does them.

There is no paid version, no license key, no account and no external service.

**Swatch types**

* Color: one color, two colors, many colors or a gradient
* Image
* Label / button
* Radio button
* Image with text

**Product page**

* Price, stock, image, SKU, description, weight and dimensions update through WooCommerce
* Impossible and sold-out combinations are marked: disable, blur, cross out or hide
* Links that open with a variation selected, with an optional "copy link" button
* Tooltips with text, image, color and price
* Optional remaining quantity and low-stock text

**Shop pages**

* Swatches in the shop, categories, tags, related products, upsells, cross-sells and product shortcodes
* Image and price preview, and add to cart without leaving the page
* "+3 more" for long lists

**Filter**

* Swatch filter as a widget, a block and a shortcode
* AND / OR, product counts, AJAX updates; keeps sorting and other filters

**Management**

* Global design with a live preview, then overrides per attribute, per product and per option
* Swatches in the cart, mini cart, checkout, order details and emails
* Import and export, checks for missing images and colors, optional log
* Keyboard and screen reader support

== Installation ==

1. Upload the folder `manpreetdev-variation-swatches` to `/wp-content/plugins/`, or upload the ZIP file under Plugins > Add New.
2. Activate the plugin. WooCommerce must be active.
3. Deactivate any other swatch plugin. Two of them would both replace the same dropdowns.
4. Go to Products > Attributes, edit an attribute and choose its swatch type.
5. Click "Configure terms" and set the color or image of each term.
6. Adjust the design under WooCommerce > Variation Swatches.

== Frequently Asked Questions ==

= Does it change my products or orders? =

No. It stores its own settings next to them. Resetting or deleting the plugin never removes products, variations, attributes or orders.

= Can I style a single product differently? =

Yes. Edit the product and open Product data > Variation Swatches.

= How do I add the filter? =

Use the "Swatch Product Filter" widget or block on a shop page, or this shortcode: `[mdvs_filter attribute="pa_color,pa_size" query_type="or" ajax="yes" counts="yes"]`

= My theme has its own product cards and shows no swatches =

Add `[mdvs_swatches id="123"]` or, inside the loop, `[mdvs_swatches]`.

= Does it work with the "Add to Cart + Options" block? =

That block draws its own variation picker, so swatches do not appear there. They work with the standard product form, including in block themes.

= What happens when I delete the plugin? =

Settings and designs are kept, so you can reinstall it later. To remove everything, first turn off "Keep settings and swatch designs when the plugin is deleted" under Advanced Settings.

== Changelog ==

= 1.0.0 =
* First release.
