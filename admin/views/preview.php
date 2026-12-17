<?php
/**
 * Live preview. Uses the real swatch template and stylesheet; the admin script applies unsaved values.
 *
 * @package ManpreetDev\VariationSwatches
 *
 * @var string $tab Tab key.
 */

namespace ManpreetDev\VariationSwatches;

defined( 'ABSPATH' ) || exit;

$mdvs_states = array(
	__( 'Normal', 'manpreetdev-variation-swatches' ),
	__( 'Hover', 'manpreetdev-variation-swatches' ),
	__( 'Selected', 'manpreetdev-variation-swatches' ),
	__( 'Unavailable', 'manpreetdev-variation-swatches' ),
	__( 'Sold out', 'manpreetdev-variation-swatches' ),
);
$mdvs_colors = array( '#2f6f4f', '#c2410c', '#1d4ed8', '#9333ea', '#b45309' );
$mdvs_sample = MDVS_URL . 'assets/images/sample.svg';
$mdvs_types  = array(
	'color'      => __( 'Color', 'manpreetdev-variation-swatches' ),
	'image'      => __( 'Image', 'manpreetdev-variation-swatches' ),
	'label'      => __( 'Label', 'manpreetdev-variation-swatches' ),
	'radio'      => __( 'Radio', 'manpreetdev-variation-swatches' ),
	'image_text' => __( 'Image + text', 'manpreetdev-variation-swatches' ),
);
$mdvs_shape  = Settings::get( 'shape' );
?>
<aside class="mdvs-preview" aria-label="<?php esc_attr_e( 'Live preview', 'manpreetdev-variation-swatches' ); ?>">
	<div class="mdvs-preview-head">
		<h3><?php esc_html_e( 'Live preview', 'manpreetdev-variation-swatches' ); ?></h3>
		<?php if ( 'design' === $tab ) : ?>
			<div class="mdvs-device" role="group" aria-label="<?php esc_attr_e( 'Preview size', 'manpreetdev-variation-swatches' ); ?>">
				<button type="button" data-device="desktop" aria-pressed="true"><?php esc_html_e( 'Desktop', 'manpreetdev-variation-swatches' ); ?></button>
				<button type="button" data-device="mobile" aria-pressed="false"><?php esc_html_e( 'Mobile', 'manpreetdev-variation-swatches' ); ?></button>
			</div>
		<?php endif; ?>
	</div>
	<p class="mdvs-intro"><?php esc_html_e( 'From left: normal, hover, selected, unavailable, out of stock.', 'manpreetdev-variation-swatches' ); ?></p>
	<div class="mdvs-preview-stage" inert data-unavailable_effect="<?php echo esc_attr( Settings::get( 'unavailable_effect' ) ); ?>" data-oos_effect="<?php echo esc_attr( Settings::get( 'oos_effect' ) ); ?>">
		<?php
		foreach ( $mdvs_types as $mdvs_type => $mdvs_type_label ) {
			$mdvs_items = array();
			foreach ( $mdvs_states as $mdvs_i => $mdvs_state ) {
				$mdvs_items[] = array(
					'value'     => (string) $mdvs_i,
					'name'      => $mdvs_state,
					'css'       => 'color' === $mdvs_type ? Swatch_Renderer::background( 1 === $mdvs_i ? array( '#c2410c', '#fde68a' ) : array( $mdvs_colors[ $mdvs_i ] ), 'split', 135 ) : '',
					'image'     => in_array( $mdvs_type, array( 'image', 'image_text' ), true ) ? $mdvs_sample : '',
					'style'     => '',
					'tip'       => '',
					'tip_image' => '',
					'url'       => '',
				);
			}
			echo '<h4>' . esc_html( $mdvs_type_label ) . '</h4>';
			// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the template.
			// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- The template escapes every value.
			echo Swatch_Renderer::template(
				$mdvs_items,
				array(
					'type'       => $mdvs_type,
					'shape'      => $mdvs_shape,
					'show_label' => false,
					'show_name'  => false,
					'style'      => '',
				),
				array(
					'link'     => '',
					'selected' => '2',
					'limit'    => 0,
				),
				'preview_' . $mdvs_type,
				$mdvs_type_label
			);
			// phpcs:enable WordPress.Security.EscapeOutput.OutputNotEscaped
		}
		?>
		<h4><?php esc_html_e( 'Tooltip', 'manpreetdev-variation-swatches' ); ?></h4>
		<div class="mdvs-tip" data-side="top"><span class="mdvs-tip-text"><?php esc_html_e( 'Forest green', 'manpreetdev-variation-swatches' ); ?></span></div>
	</div>
</aside>
