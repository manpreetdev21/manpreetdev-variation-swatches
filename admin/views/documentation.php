<?php
/**
 * Documentation tab.
 *
 * @package ManpreetDev\VariationSwatches
 */

namespace ManpreetDev\VariationSwatches;

defined( 'ABSPATH' ) || exit;

$mdvs_docs = array(
	__( 'Set up swatches', 'manpreetdev-variation-swatches' ) => array(
		__( 'Go to Products > Attributes and edit an attribute. Under "Variation swatches", choose a swatch type and, if needed, its own shape, size and colors.', 'manpreetdev-variation-swatches' ),
		__( 'Click "Configure terms" and edit each term. Color attributes accept one color, two colors, many colors or a gradient. Image attributes take a picture from the media library.', 'manpreetdev-variation-swatches' ),
		__( 'Custom attributes that exist on one product only are styled in the Variation Swatches tab of that product.', 'manpreetdev-variation-swatches' ),
		__( 'For attributes of the WooCommerce "visual" type, colors and images entered there are used until you set your own.', 'manpreetdev-variation-swatches' ),
	),
	__( 'Customize one product', 'manpreetdev-variation-swatches' ) => array(
		__( 'Edit the product and open Product data > Variation Swatches. You can turn swatches off, change the type, shape or size, and set colors, images, labels, tooltips and positions per option.', 'manpreetdev-variation-swatches' ),
		__( 'Product settings win over attribute settings, and attribute settings win over the global design.', 'manpreetdev-variation-swatches' ),
		__( 'A hidden attribute follows the other choices and takes an option that is in stock, preferably its default under Variations > Default Form Values.', 'manpreetdev-variation-swatches' ),
	),
	__( 'Shop pages', 'manpreetdev-variation-swatches' ) => array(
		__( 'When a customer picks every attribute of a product, the price updates and the button adds that variation to the cart. With a partial selection, the button leads to the product page with those options selected.', 'manpreetdev-variation-swatches' ),
		__( 'If your theme uses its own product cards without WooCommerce hooks, add [mdvs_swatches] to the card template or use [mdvs_swatches id="123"].', 'manpreetdev-variation-swatches' ),
	),
	__( 'Product filter', 'manpreetdev-variation-swatches' ) => array(
		__( 'Add the "Swatch Product Filter" block or widget to a shop sidebar or template, or use the shortcode: [mdvs_filter attribute="pa_color,pa_size" query_type="or" ajax="yes" counts="yes" labels="no"].', 'manpreetdev-variation-swatches' ),
		__( 'Filters appear on the shop, category, tag and attribute pages. They use the standard WooCommerce filter links, so sorting, pagination and other filters keep working.', 'manpreetdev-variation-swatches' ),
		__( 'If AJAX filtering reloads the page, enter the CSS selector of your product area under Advanced Settings.', 'manpreetdev-variation-swatches' ),
	),
	__( 'Stock', 'manpreetdev-variation-swatches' )      => array(
		__( 'Quantities come from WooCommerce and appear only when a swatch stands for one variation with managed stock. They stay hidden if WooCommerce is set to never show the quantity.', 'manpreetdev-variation-swatches' ),
		__( 'Texts may contain {stock}, which becomes the remaining quantity.', 'manpreetdev-variation-swatches' ),
	),
	__( 'For developers', 'manpreetdev-variation-swatches' ) => array(
		__( 'Copy frontend/templates/swatches.php to yourtheme/woocommerce/swatches.php to change the markup.', 'manpreetdev-variation-swatches' ),
		__( 'Filters: mdvs_product_enabled, mdvs_attribute_config, mdvs_swatches, mdvs_variation_matrix. Action: mdvs_loaded.', 'manpreetdev-variation-swatches' ),
		__( 'JavaScript events: mdvs_synced on the variation form, mdvs_archive_variation and mdvs_filtered on the body. After adding product cards with your own script, call MDVS.startArchives().', 'manpreetdev-variation-swatches' ),
	),
	__( 'Troubleshooting', 'manpreetdev-variation-swatches' ) => array(
		__( 'Dropdowns still show: check that swatches are on, that no other swatch plugin is active, and that the attribute is not set to "Dropdown".', 'manpreetdev-variation-swatches' ),
		__( 'An option appears as text: it has no color or image yet. Tools > Checks lists all of them.', 'manpreetdev-variation-swatches' ),
		__( 'The new WooCommerce "Add to Cart + Options" block draws its own variation picker. Swatches replace the classic variation form, which is also used by the standard Add to Cart block.', 'manpreetdev-variation-swatches' ),
	),
);
?>
<section class="mdvs-card mdvs-docs">
	<h2><?php esc_html_e( 'Documentation', 'manpreetdev-variation-swatches' ); ?></h2>
	<?php foreach ( $mdvs_docs as $mdvs_title => $mdvs_points ) : ?>
		<h3><?php echo esc_html( $mdvs_title ); ?></h3>
		<ul class="mdvs-issues">
			<?php foreach ( $mdvs_points as $mdvs_point ) : ?>
				<li><?php echo esc_html( $mdvs_point ); ?></li>
			<?php endforeach; ?>
		</ul>
	<?php endforeach; ?>
</section>
