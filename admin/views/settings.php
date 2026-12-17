<?php
/**
 * Settings tab, generated from the schema.
 *
 * @package ManpreetDev\VariationSwatches
 *
 * @var string $tab Tab key.
 */

namespace ManpreetDev\VariationSwatches;

defined( 'ABSPATH' ) || exit;

$mdvs_schema = Settings::schema()[ $tab ];

// Short lists of choices become segmented buttons. Long ones, also after translation, stay dropdowns.
$mdvs_prepare = static function ( array $field ) {
	if ( 'select' === $field['type'] && count( $field['choices'] ) <= 4 && mb_strlen( implode( '', $field['choices'] ) ) <= 60 ) {
		$field['type'] = 'segment';
	}
	return $field;
};
if ( 'design' === $tab ) {
	require __DIR__ . '/overrides.php';
}
?>
<form method="post" class="mdvs-layout<?php echo empty( $mdvs_schema['preview'] ) ? '' : ' has-preview'; ?>">
	<?php wp_nonce_field( 'mdvs_admin', 'mdvs_nonce' ); ?>
	<input type="hidden" name="mdvs_action" value="save">
	<div class="mdvs-sheet">
		<?php foreach ( $mdvs_schema['sections'] as $mdvs_id => $mdvs_section ) : ?>
			<section class="mdvs-section" id="mdvs-section-<?php echo esc_attr( $mdvs_id ); ?>">
				<h3><?php echo esc_html( $mdvs_section['title'] ); ?></h3>
				<?php if ( ! empty( $mdvs_section['desc'] ) ) : ?>
					<p class="mdvs-intro"><?php echo esc_html( $mdvs_section['desc'] ); ?></p>
				<?php endif; ?>
				<div class="mdvs-fields">
					<?php Fields::rows( array_map( $mdvs_prepare, $mdvs_section['fields'] ), Settings::all(), 'mdvs', 'mdvs' ); ?>
				</div>
			</section>
		<?php endforeach; ?>
		<div class="mdvs-save">
			<?php submit_button( __( 'Save changes', 'manpreetdev-variation-swatches' ), 'primary', 'submit', false ); ?>
			<span class="mdvs-unsaved" role="status" data-text="<?php esc_attr_e( 'You have unsaved changes.', 'manpreetdev-variation-swatches' ); ?>"></span>
			<a class="mdvs-discard" href="<?php echo esc_url( Admin::url( $tab ) ); ?>" hidden><?php esc_html_e( 'Discard changes', 'manpreetdev-variation-swatches' ); ?></a>
		</div>
	</div>
	<?php
	if ( ! empty( $mdvs_schema['preview'] ) ) {
		require __DIR__ . '/preview.php';
	}
	?>
</form>
