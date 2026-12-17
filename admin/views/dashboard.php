<?php
/**
 * Dashboard tab.
 *
 * @package ManpreetDev\VariationSwatches
 */

namespace ManpreetDev\VariationSwatches;

defined( 'ABSPATH' ) || exit;

$mdvs_counts = Dashboard::attributes();
$mdvs_cards  = array(
	array( Dashboard::products(), __( 'Products using swatches', 'manpreetdev-variation-swatches' ) ),
	array( $mdvs_counts['configured'], __( 'Global attributes configured', 'manpreetdev-variation-swatches' ) ),
	array( $mdvs_counts['color'], __( 'Color attributes', 'manpreetdev-variation-swatches' ) ),
	array( $mdvs_counts['image'] + $mdvs_counts['image_text'], __( 'Image attributes', 'manpreetdev-variation-swatches' ) ),
	array( $mdvs_counts['label'], __( 'Label attributes', 'manpreetdev-variation-swatches' ) ),
	array( $mdvs_counts['radio'], __( 'Radio attributes', 'manpreetdev-variation-swatches' ) ),
);
$mdvs_tested = get_file_data( MDVS_FILE, array( 'wc' => 'WC tested up to' ) )['wc'];
$mdvs_newer  = version_compare( implode( '.', array_slice( explode( '.', WC_VERSION ), 0, 2 ) ), $mdvs_tested, '>' );
$mdvs_hpos   = Tools::debug_info()['HPOS'];
?>
<div class="mdvs-stats">
	<?php foreach ( $mdvs_cards as $mdvs_card ) : ?>
		<div class="mdvs-stat"><strong><?php echo esc_html( number_format_i18n( $mdvs_card[0] ) ); ?></strong><span><?php echo esc_html( $mdvs_card[1] ); ?></span></div>
	<?php endforeach; ?>
</div>
<div class="mdvs-columns">
	<section class="mdvs-card">
		<h2><?php esc_html_e( 'Get started', 'manpreetdev-variation-swatches' ); ?></h2>
		<ol class="mdvs-steps">
			<li><a href="<?php echo esc_url( admin_url( 'edit.php?post_type=product&page=product_attributes' ) ); ?>"><?php esc_html_e( 'Choose a swatch type for your attributes', 'manpreetdev-variation-swatches' ); ?></a></li>
			<li><?php esc_html_e( 'Open "Configure terms" of an attribute to set its colors and images', 'manpreetdev-variation-swatches' ); ?></li>
			<li><a href="<?php echo esc_url( Admin::url( 'design' ) ); ?>"><?php esc_html_e( 'Match the design to your theme', 'manpreetdev-variation-swatches' ); ?></a></li>
			<li><a href="<?php echo esc_url( Admin::url( 'archive' ) ); ?>"><?php esc_html_e( 'Decide what shop pages show', 'manpreetdev-variation-swatches' ); ?></a></li>
		</ol>
		<p><a class="button button-primary" href="<?php echo esc_url( Admin::url( 'documentation' ) ); ?>"><?php esc_html_e( 'Read the documentation', 'manpreetdev-variation-swatches' ); ?></a></p>
	</section>
	<section class="mdvs-card">
		<h2><?php esc_html_e( 'Status', 'manpreetdev-variation-swatches' ); ?></h2>
		<table class="mdvs-facts">
			<tr><th scope="row"><?php esc_html_e( 'Swatches', 'manpreetdev-variation-swatches' ); ?></th><td><?php echo Settings::on( 'enabled' ) ? esc_html__( 'On', 'manpreetdev-variation-swatches' ) : esc_html__( 'Off', 'manpreetdev-variation-swatches' ); ?></td></tr>
			<tr><th scope="row"><?php esc_html_e( 'Plugin version', 'manpreetdev-variation-swatches' ); ?></th><td><?php echo esc_html( MDVS_VERSION ); ?></td></tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'WooCommerce', 'manpreetdev-variation-swatches' ); ?></th>
				<td>
					<?php
					echo esc_html( WC_VERSION ) . ' – ';
					if ( $mdvs_newer ) {
						/* translators: %s: WooCommerce version. */
						echo esc_html( sprintf( __( 'newer than the tested version %s', 'manpreetdev-variation-swatches' ), $mdvs_tested ) );
					} else {
						esc_html_e( 'compatible', 'manpreetdev-variation-swatches' );
					}
					?>
				</td>
			</tr>
			<tr><th scope="row"><?php esc_html_e( 'High-performance order storage', 'manpreetdev-variation-swatches' ); ?></th><td><?php echo 'on' === $mdvs_hpos ? esc_html__( 'On, supported', 'manpreetdev-variation-swatches' ) : esc_html__( 'Off, supported', 'manpreetdev-variation-swatches' ); ?></td></tr>
		</table>
	</section>
</div>
