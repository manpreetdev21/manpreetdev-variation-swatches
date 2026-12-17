<?php
/**
 * Dashboard tab.
 *
 * @package ManpreetDev\VariationSwatches
 */

namespace ManpreetDev\VariationSwatches;

defined( 'ABSPATH' ) || exit;

$mdvs_counts  = Dashboard::attributes();
$mdvs_figures = array(
	array( Dashboard::products(), __( 'Products using swatches', 'manpreetdev-variation-swatches' ) ),
	array( $mdvs_counts['configured'], __( 'Attributes set up', 'manpreetdev-variation-swatches' ) ),
	array( $mdvs_counts['color'], __( 'Color attributes', 'manpreetdev-variation-swatches' ) ),
	array( $mdvs_counts['image'] + $mdvs_counts['image_text'], __( 'Image attributes', 'manpreetdev-variation-swatches' ) ),
	array( $mdvs_counts['label'], __( 'Label attributes', 'manpreetdev-variation-swatches' ) ),
	array( $mdvs_counts['radio'], __( 'Radio attributes', 'manpreetdev-variation-swatches' ) ),
);
$mdvs_samples = Dashboard::samples();
$mdvs_on      = Settings::on( 'enabled' );
$mdvs_tested  = get_file_data( MDVS_FILE, array( 'wc' => 'WC tested up to' ) )['wc'];
$mdvs_newer   = version_compare( implode( '.', array_slice( explode( '.', WC_VERSION ), 0, 2 ) ), $mdvs_tested, '>' );
$mdvs_hpos    = Tools::debug_info()['HPOS'];
$mdvs_manage  = admin_url( 'edit.php?post_type=product&page=product_attributes' );
?>
<section class="mdvs-sheet mdvs-samples">
	<?php foreach ( $mdvs_samples as $mdvs_sample ) : ?>
		<div class="mdvs-sample">
			<div class="mdvs-sample-head">
				<h3><?php echo esc_html( $mdvs_sample['label'] ); ?></h3>
				<span class="mdvs-tag"><?php echo esc_html( Settings::types()[ $mdvs_sample['type'] ] ); ?></span>
				<?php if ( $mdvs_sample['default'] ) : ?>
					<span class="mdvs-hint"><?php esc_html_e( 'Uses the default type', 'manpreetdev-variation-swatches' ); ?></span>
				<?php endif; ?>
				<span class="mdvs-sample-links">
					<a href="<?php echo esc_url( $mdvs_sample['edit'] ); ?>"><?php esc_html_e( 'Change type', 'manpreetdev-variation-swatches' ); ?><span class="screen-reader-text"> (<?php echo esc_html( $mdvs_sample['label'] ); ?>)</span></a>
					<a href="<?php echo esc_url( $mdvs_sample['terms'] ); ?>"><?php esc_html_e( 'All options', 'manpreetdev-variation-swatches' ); ?><span class="screen-reader-text"> (<?php echo esc_html( $mdvs_sample['label'] ); ?>)</span></a>
				</span>
			</div>
			<?php if ( $mdvs_sample['items'] ) : ?>
				<ul class="mdvs-tiles">
					<?php foreach ( $mdvs_sample['items'] as $mdvs_item ) : ?>
						<li>
							<?php if ( ! isset( $mdvs_item['css'] ) ) : ?>
								<a class="mdvs-tile is-text" href="<?php echo esc_url( $mdvs_item['edit'] ); ?>"><?php echo esc_html( $mdvs_item['name'] ); ?></a>
							<?php else : ?>
								<a class="mdvs-tile" href="<?php echo esc_url( $mdvs_item['edit'] ); ?>">
									<?php if ( $mdvs_item['image'] ) : ?>
										<img src="<?php echo esc_url( $mdvs_item['image'] ); ?>" alt="" loading="lazy">
									<?php elseif ( $mdvs_item['css'] ) : ?>
										<span class="mdvs-face" style="background:<?php echo esc_attr( $mdvs_item['css'] ); ?>"></span>
									<?php else : ?>
										<span class="mdvs-face is-empty"><?php esc_html_e( 'Not set', 'manpreetdev-variation-swatches' ); ?></span>
									<?php endif; ?>
									<span class="mdvs-tile-name"><?php echo esc_html( $mdvs_item['name'] ); ?></span>
								</a>
							<?php endif; ?>
						</li>
					<?php endforeach; ?>
				</ul>
				<?php if ( $mdvs_sample['total'] > count( $mdvs_sample['items'] ) ) : ?>
					<p class="mdvs-hint">
						<?php
						/* translators: 1: number shown, 2: total number. */
						echo esc_html( sprintf( __( 'Showing %1$s of %2$s options.', 'manpreetdev-variation-swatches' ), number_format_i18n( count( $mdvs_sample['items'] ) ), number_format_i18n( $mdvs_sample['total'] ) ) );
						?>
					</p>
				<?php endif; ?>
			<?php else : ?>
				<p class="mdvs-hint"><?php esc_html_e( 'This attribute has no options yet. Add some under "All options".', 'manpreetdev-variation-swatches' ); ?></p>
			<?php endif; ?>
		</div>
	<?php endforeach; ?>
	<?php if ( ! $mdvs_samples ) : ?>
		<div class="mdvs-sample">
			<h3><?php esc_html_e( 'Create your first attribute', 'manpreetdev-variation-swatches' ); ?></h3>
			<p><?php esc_html_e( 'Attributes such as color or size hold the options that become swatches.', 'manpreetdev-variation-swatches' ); ?></p>
			<p><a class="button button-primary" href="<?php echo esc_url( $mdvs_manage ); ?>"><?php esc_html_e( 'Add an attribute', 'manpreetdev-variation-swatches' ); ?></a></p>
		</div>
	<?php endif; ?>
</section>

<dl class="mdvs-figures">
	<?php foreach ( $mdvs_figures as $mdvs_figure ) : ?>
		<div><dt><?php echo esc_html( $mdvs_figure[1] ); ?></dt><dd><?php echo esc_html( number_format_i18n( $mdvs_figure[0] ) ); ?></dd></div>
	<?php endforeach; ?>
</dl>

<div class="mdvs-columns">
	<section>
		<h3><?php esc_html_e( 'Get started', 'manpreetdev-variation-swatches' ); ?></h3>
		<ol class="mdvs-steps">
			<li><a href="<?php echo esc_url( $mdvs_manage ); ?>"><?php esc_html_e( 'Choose a swatch type for your attributes', 'manpreetdev-variation-swatches' ); ?></a></li>
			<li><?php esc_html_e( 'Click an option above to set its color or image', 'manpreetdev-variation-swatches' ); ?></li>
			<li><a href="<?php echo esc_url( Admin::url( 'design' ) ); ?>"><?php esc_html_e( 'Match the design to your theme', 'manpreetdev-variation-swatches' ); ?></a></li>
			<li><a href="<?php echo esc_url( Admin::url( 'archive' ) ); ?>"><?php esc_html_e( 'Decide what shop pages show', 'manpreetdev-variation-swatches' ); ?></a></li>
		</ol>
		<p><a href="<?php echo esc_url( Admin::url( 'documentation' ) ); ?>"><?php esc_html_e( 'Read the documentation', 'manpreetdev-variation-swatches' ); ?></a></p>
	</section>
	<section>
		<h3><?php esc_html_e( 'Status', 'manpreetdev-variation-swatches' ); ?></h3>
		<table class="mdvs-facts">
			<tr><th scope="row"><?php esc_html_e( 'Swatches', 'manpreetdev-variation-swatches' ); ?></th><td><span class="mdvs-light<?php echo $mdvs_on ? ' is-good' : ''; ?>"></span><?php echo $mdvs_on ? esc_html__( 'On', 'manpreetdev-variation-swatches' ) : esc_html__( 'Off', 'manpreetdev-variation-swatches' ); ?> <a href="<?php echo esc_url( Admin::url( 'general' ) ); ?>"><?php esc_html_e( 'Change', 'manpreetdev-variation-swatches' ); ?></a></td></tr>
			<tr><th scope="row"><?php esc_html_e( 'Plugin version', 'manpreetdev-variation-swatches' ); ?></th><td><?php echo esc_html( MDVS_VERSION ); ?></td></tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'WooCommerce', 'manpreetdev-variation-swatches' ); ?></th>
				<td>
					<span class="mdvs-light<?php echo $mdvs_newer ? ' is-warning' : ' is-good'; ?>"></span>
					<?php
					if ( $mdvs_newer ) {
						/* translators: 1: installed version, 2: tested version. */
						echo esc_html( sprintf( __( '%1$s, newer than the tested version %2$s', 'manpreetdev-variation-swatches' ), WC_VERSION, $mdvs_tested ) );
					} else {
						/* translators: %s: installed version. */
						echo esc_html( sprintf( __( '%s, compatible', 'manpreetdev-variation-swatches' ), WC_VERSION ) );
					}
					?>
				</td>
			</tr>
			<tr><th scope="row"><?php esc_html_e( 'High-performance order storage', 'manpreetdev-variation-swatches' ); ?></th><td><span class="mdvs-light is-good"></span><?php echo 'on' === $mdvs_hpos ? esc_html__( 'On, supported', 'manpreetdev-variation-swatches' ) : esc_html__( 'Off, supported', 'manpreetdev-variation-swatches' ); ?></td></tr>
		</table>
	</section>
</div>
