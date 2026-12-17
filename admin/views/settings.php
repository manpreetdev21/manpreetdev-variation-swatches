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
?>
<form method="post" class="mdvs-layout<?php echo empty( $mdvs_schema['preview'] ) ? '' : ' has-preview'; ?>">
	<?php wp_nonce_field( 'mdvs_admin', 'mdvs_nonce' ); ?>
	<input type="hidden" name="mdvs_action" value="save">
	<div class="mdvs-main">
		<?php foreach ( $mdvs_schema['sections'] as $mdvs_section ) : ?>
			<section class="mdvs-card">
				<h2><?php echo esc_html( $mdvs_section['title'] ); ?></h2>
				<?php if ( ! empty( $mdvs_section['desc'] ) ) : ?>
					<p class="mdvs-intro"><?php echo esc_html( $mdvs_section['desc'] ); ?></p>
				<?php endif; ?>
				<?php Fields::rows( $mdvs_section['fields'], Settings::all(), 'mdvs', 'mdvs' ); ?>
			</section>
		<?php endforeach; ?>
		<div class="mdvs-save"><?php submit_button( __( 'Save changes', 'manpreetdev-variation-swatches' ), 'primary', 'submit', false ); ?></div>
	</div>
	<?php
	if ( ! empty( $mdvs_schema['preview'] ) ) {
		require __DIR__ . '/preview.php';
	}
	?>
</form>
