<?php
/**
 * Tools tab.
 *
 * @package ManpreetDev\VariationSwatches
 *
 * @var array $report Check result: array( check key, issues ), or an empty array.
 */

namespace ManpreetDev\VariationSwatches;

defined( 'ABSPATH' ) || exit;

$mdvs_can_manage = current_user_can( 'manage_options' );
$mdvs_button     = static function ( $action, $label, $hidden = '' ) {
	echo '<form method="post">';
	wp_nonce_field( 'mdvs_admin', 'mdvs_nonce', true );
	printf( '<input type="hidden" name="mdvs_action" value="%s">', esc_attr( $action ) );
	if ( $hidden ) {
		printf( '<input type="hidden" name="check" value="%s">', esc_attr( $hidden ) );
	}
	printf( '<button class="button">%s</button></form>', esc_html( $label ) );
};
?>
<?php if ( $report ) : ?>
	<section class="mdvs-card" id="mdvs-report">
		<h2><?php esc_html_e( 'Check result', 'manpreetdev-variation-swatches' ); ?></h2>
		<?php if ( $report[1] ) : ?>
			<ul class="mdvs-issues">
				<?php foreach ( $report[1] as $mdvs_issue ) : ?>
					<li><?php echo esc_html( $mdvs_issue[0] ); ?> <a href="<?php echo esc_url( $mdvs_issue[1] ); ?>"><?php esc_html_e( 'Edit', 'manpreetdev-variation-swatches' ); ?></a></li>
				<?php endforeach; ?>
			</ul>
		<?php else : ?>
			<p><?php esc_html_e( 'No problems found.', 'manpreetdev-variation-swatches' ); ?></p>
		<?php endif; ?>
	</section>
<?php endif; ?>
<div class="mdvs-columns">
	<section class="mdvs-card">
		<h2><?php esc_html_e( 'Caches', 'manpreetdev-variation-swatches' ); ?></h2>
		<p><?php esc_html_e( 'Availability data refreshes by itself when products change. Use these after direct database changes.', 'manpreetdev-variation-swatches' ); ?></p>
		<div class="mdvs-buttons">
			<?php
			$mdvs_button( 'clear', __( 'Clear plugin caches', 'manpreetdev-variation-swatches' ) );
			$mdvs_button( 'rebuild', __( 'Refresh attribute configuration', 'manpreetdev-variation-swatches' ) );
			?>
		</div>
	</section>
	<section class="mdvs-card">
		<h2><?php esc_html_e( 'Checks', 'manpreetdev-variation-swatches' ); ?></h2>
		<p><?php esc_html_e( 'Checks only read data. Each result links to the screen where you can fix it.', 'manpreetdev-variation-swatches' ); ?></p>
		<div class="mdvs-buttons">
			<?php
			$mdvs_button( 'check', __( 'Validate attribute settings', 'manpreetdev-variation-swatches' ), 'attributes' );
			$mdvs_button( 'check', __( 'Find missing images', 'manpreetdev-variation-swatches' ), 'images' );
			$mdvs_button( 'check', __( 'Find missing or invalid colors', 'manpreetdev-variation-swatches' ), 'colors' );
			?>
		</div>
	</section>
	<?php if ( $mdvs_can_manage ) : ?>
		<section class="mdvs-card">
			<h2><?php esc_html_e( 'Export and import', 'manpreetdev-variation-swatches' ); ?></h2>
			<p><?php esc_html_e( 'The file holds plugin settings plus attribute and term designs. Importing updates existing attributes and terms by slug and never creates any. Images are only kept on the same site.', 'manpreetdev-variation-swatches' ); ?></p>
			<div class="mdvs-buttons"><?php $mdvs_button( 'export', __( 'Download settings', 'manpreetdev-variation-swatches' ) ); ?></div>
			<form method="post" enctype="multipart/form-data" class="mdvs-import">
				<?php wp_nonce_field( 'mdvs_admin', 'mdvs_nonce' ); ?>
				<input type="hidden" name="mdvs_action" value="import">
				<label for="mdvs-file"><?php esc_html_e( 'Settings file', 'manpreetdev-variation-swatches' ); ?></label>
				<input type="file" id="mdvs-file" name="file" accept=".json,application/json" required>
				<button class="button"><?php esc_html_e( 'Import settings', 'manpreetdev-variation-swatches' ); ?></button>
			</form>
		</section>
		<section class="mdvs-card">
			<h2><?php esc_html_e( 'Reset', 'manpreetdev-variation-swatches' ); ?></h2>
			<p><?php esc_html_e( 'Restores the default settings. Products, variations and attributes are never deleted.', 'manpreetdev-variation-swatches' ); ?></p>
			<form method="post" class="mdvs-reset">
				<?php wp_nonce_field( 'mdvs_admin', 'mdvs_nonce' ); ?>
				<input type="hidden" name="mdvs_action" value="reset">
				<p><label><input type="checkbox" name="designs" value="1"> <?php esc_html_e( 'Also delete the swatch designs of attributes, terms and products', 'manpreetdev-variation-swatches' ); ?></label></p>
				<button class="button mdvs-danger"><?php esc_html_e( 'Reset settings', 'manpreetdev-variation-swatches' ); ?></button>
			</form>
		</section>
	<?php endif; ?>
</div>
<section class="mdvs-card">
	<h2><?php esc_html_e( 'Debug information', 'manpreetdev-variation-swatches' ); ?></h2>
	<p>
		<?php
		printf(
			/* translators: %s: link to the log screen. */
			esc_html__( 'Include this in support requests. Debug messages are in %s when the debug log is on.', 'manpreetdev-variation-swatches' ),
			'<a href="' . esc_url( admin_url( 'admin.php?page=wc-status&tab=logs' ) ) . '">' . esc_html__( 'WooCommerce logs', 'manpreetdev-variation-swatches' ) . '</a>'
		);
		?>
	</p>
	<textarea readonly rows="12" class="large-text code" aria-label="<?php esc_attr_e( 'Debug information', 'manpreetdev-variation-swatches' ); ?>">
<?php
foreach ( Tools::debug_info() as $mdvs_key => $mdvs_value ) {
	echo esc_textarea( "$mdvs_key: $mdvs_value\n" );
}
?>
</textarea>
</section>
