# ManpreetDev Variation Swatches for WooCommerce

Color, image, label and radio swatches for WooCommerce variations, shop pages and product filters. Free, with no paid version, license key or external service.

- **Author:** Manpreet Singh
- **License:** GPL-2.0-or-later
- **Requires:** WordPress 6.4+, WooCommerce 8.6+, PHP 8.0+

## Install

1. Copy the folder `manpreetdev-variation-swatches` to `wp-content/plugins/`.
2. Deactivate any other swatch plugin. Two of them would both replace the same dropdowns.
3. Activate **ManpreetDev Variation Swatches for WooCommerce** under **Plugins**.

## Set up

1. **Products > Attributes**: edit an attribute and choose its swatch type (color, image, label, radio, image + text or dropdown).
2. **Configure terms**: give each term its color, image, label or tooltip. One color makes a plain swatch, two a dual color, more a multicolor. Several colors can also form a gradient.
3. **WooCommerce > Variation Swatches**: adjust the design with the live preview, and choose what product and shop pages show.

### Change one product

Edit the product and open **Product data > Variation Swatches**. You can turn swatches off, change the type, shape and size, hide an attribute, and set the order, color, image, label and tooltip of each option.

When settings differ, the most specific one wins: product option, product attribute, product, attribute, global design.

### Add a filter

Use the **Swatch Product Filter** widget or block on a shop page, or the shortcode:

```
[mdvs_filter attribute="pa_color,pa_size" query_type="or" ajax="yes" counts="yes" labels="no" title="Filter"]
```

| Option | Values | Meaning |
| --- | --- | --- |
| `attribute` | `pa_color,pa_size` | One or more global attributes |
| `query_type` | `and`, `or` | Products need all chosen options, or any of them |
| `ajax` | `yes`, `no` | Update the list without reloading the page |
| `counts` | `yes`, `no` | Show the number of products |
| `labels` | `yes`, `no` | Show names under color and image swatches |
| `title` | text | Optional heading |

### Show swatches in custom product cards

`[mdvs_swatches]` inside the product loop, or `[mdvs_swatches id="123"]` anywhere.

### Link to a variation

Add the attributes to the product address. The plugin keeps it up to date while customers choose.

```
/product/shirt/?attribute_pa_color=blue&attribute_pa_size=small
```

## Tools

**WooCommerce > Variation Swatches > Tools** clears caches, finds missing images and invalid colors, and shows debug information. Administrators can also export, import and reset settings there. Nothing on this screen deletes products, variations or attributes.

Deleting the plugin keeps its data by default. To remove it, first turn off **Keep settings and swatch designs when the plugin is deleted** under **Advanced Settings**.

## For developers

**Template:** copy `frontend/templates/swatches.php` to `yourtheme/woocommerce/swatches.php`.

**PHP hooks**

| Hook | Type | Purpose |
| --- | --- | --- |
| `mdvs_loaded` | action | The plugin is ready |
| `mdvs_product_enabled` | filter | Turn swatches on or off for a product |
| `mdvs_attribute_config` | filter | Change the settings of an attribute on a product |
| `mdvs_swatches` | filter | Change the swatches before output |
| `mdvs_variation_matrix` | filter | Change the availability data |

**JavaScript events:** `mdvs_synced` on the variation form; `mdvs_archive_variation` and `mdvs_filtered` on `body`. After adding product cards with your own script, call `MDVS.startArchives()`.

**Self-check** (reads only):

```
wp eval-file wp-content/plugins/manpreetdev-variation-swatches/tests/check.php
```

**Folders**

| Folder | Content |
| --- | --- |
| `admin/` | Settings screens, attribute, term and product forms |
| `includes/` | Settings, variations, stock, cart, filter, AJAX, tools |
| `frontend/` | Product page, shop pages, template |
| `widgets/` | Filter widget |
| `assets/` | Scripts, styles, sample image |
| `languages/` | Translation template |
| `docs/` | Testing and compatibility report |

## Known limits

- The WooCommerce **Add to Cart + Options** block draws its own variation picker, so swatches do not appear in it. The standard product form works, including in block themes.
- Designs of other swatch plugins are not imported.

See [docs/testing-report.md](docs/testing-report.md) for what was tested and what was not.
