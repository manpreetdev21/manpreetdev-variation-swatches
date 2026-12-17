<?php
/**
 * Attributes and products with a design of their own. The global design does not reach them.
 *
 * @package ManpreetDev\VariationSwatches
 */

namespace ManpreetDev\VariationSwatches;

defined( 'ABSPATH' ) || exit;

$mdvs_attributes = array();
foreach ( wc_get_attribute_taxonomies() as $mdvs_attribute ) {
	$mdvs_own = Attribute_Manager::own_design( Attribute_Manager::get( (int) $mdvs_attribute->attribute_id ) );
	if ( $mdvs_own ) {
		$mdvs_attributes[ (int) $mdvs_attribute->attribute_id ] = array( $mdvs_attribute->attribute_label, $mdvs_own );
	}
}
$mdvs_products = Dashboard::own_design();
if ( ! $mdvs_attributes && ! $mdvs_products ) {
	return;
}
?>
<section class="mdvs-sheet mdvs-overrides">
	<h3><?php esc_html_e( 'Not everything follows this design', 'manpreetdev-variation-swatches' ); ?></h3>
	<p class="mdvs-intro"><?php esc_html_e( 'These have settings of their own, which win over this page.', 'manpreetdev-variation-swatches' ); ?></p>
	<ul>
		<?php foreach ( $mdvs_attributes as $mdvs_id => $mdvs_row ) : ?>
			<li>
				<span><strong><?php echo esc_html( $mdvs_row[0] ); ?></strong> <?php echo esc_html( implode( ', ', $mdvs_row[1] ) ); ?></span>
				<a href="<?php echo esc_url( admin_url( 'edit.php?post_type=product&page=product_attributes&edit=' . $mdvs_id ) ); ?>"><?php esc_html_e( 'Edit attribute', 'manpreetdev-variation-swatches' ); ?></a>
				<form method="post">
					<?php wp_nonce_field( 'mdvs_admin', 'mdvs_nonce' ); ?>
					<input type="hidden" name="mdvs_action" value="inherit">
					<input type="hidden" name="attribute" value="<?php echo esc_attr( $mdvs_id ); ?>">
					<button class="button"><?php esc_html_e( 'Use this design', 'manpreetdev-variation-swatches' ); ?><span class="screen-reader-text"> (<?php echo esc_html( $mdvs_row[0] ); ?>)</span></button>
				</form>
			</li>
		<?php endforeach; ?>
		<?php foreach ( $mdvs_products as $mdvs_id => $mdvs_own ) : ?>
			<li>
				<span><strong><?php echo esc_html( get_the_title( $mdvs_id ) ); ?></strong> <?php echo esc_html( implode( ', ', $mdvs_own ) ); ?></span>
				<a href="<?php echo esc_url( (string) get_edit_post_link( $mdvs_id, 'raw' ) ); ?>"><?php esc_html_e( 'Edit product', 'manpreetdev-variation-swatches' ); ?></a>
			</li>
		<?php endforeach; ?>
	</ul>
</section>
