<?php
/**
 * Swatches of one attribute.
 *
 * Override by copying to yourtheme/woocommerce/swatches.php. Keep the classes and data attributes: scripts use them.
 *
 * @package ManpreetDev\VariationSwatches
 * @version 1.0.0
 *
 * @var array[] $items     Swatches: value, name, css, image, style, tip, tip_image, url.
 * @var array   $config    Resolved settings.
 * @var array   $args      Render arguments.
 * @var string  $key       Attribute key, such as attribute_pa_color.
 * @var string  $label     Attribute label.
 * @var string  $classes   Group classes.
 * @var int     $limit     Number of swatches shown before "more", 0 for all.
 * @var string  $more_text Text of the "more" control.
 */

defined( 'ABSPATH' ) || exit;

$mdvs_link     = '' !== $args['link'];
$mdvs_has_text = in_array( $config['type'], array( 'label', 'radio', 'image_text' ), true );
$mdvs_values   = array_column( $items, 'value' );
$mdvs_focus    = in_array( $args['selected'], $mdvs_values, true ) ? $args['selected'] : $mdvs_values[0];
?>
<div class="<?php echo esc_attr( $classes ); ?>" data-attribute="<?php echo esc_attr( $key ); ?>" data-label="<?php echo esc_attr( $label ); ?>" data-show-name="<?php echo $config['show_name'] ? '1' : '0'; ?>"<?php echo $config['style'] ? ' style="' . esc_attr( $config['style'] ) . '"' : ''; ?>>
	<div class="mdvs-list" role="<?php echo $mdvs_link ? 'group' : 'radiogroup'; ?>" aria-label="<?php echo esc_attr( $label ); ?>">
		<?php
		foreach ( $items as $mdvs_i => $mdvs_item ) :
			$mdvs_selected = $mdvs_link ? ! empty( $mdvs_item['selected'] ) : (string) $args['selected'] === (string) $mdvs_item['value'];
			$mdvs_visual   = $mdvs_item['css'] || $mdvs_item['image'];
			$mdvs_classes  = 'mdvs-item' . ( $mdvs_visual ? '' : ' mdvs-plain' ) . ( $mdvs_selected ? ' is-selected' : '' ) . ( $limit && $mdvs_i >= $limit && ! $mdvs_selected ? ' mdvs-extra' : '' );
			?>
			<<?php echo $mdvs_link ? 'a href="' . esc_url( $mdvs_item['url'] ) . '"' . ( isset( $mdvs_item['selected'] ) ? ' rel="nofollow"' : '' ) . ( $mdvs_selected ? ' aria-current="true"' : '' ) : 'div role="radio" aria-checked="' . ( $mdvs_selected ? 'true' : 'false' ) . '" tabindex="' . ( $mdvs_focus === $mdvs_item['value'] ? '0' : '-1' ) . '"'; ?>
				class="<?php echo esc_attr( $mdvs_classes ); ?>"
				data-value="<?php echo esc_attr( $mdvs_item['value'] ); ?>"
				data-name="<?php echo esc_attr( $mdvs_item['name'] ); ?>"
				aria-label="<?php echo esc_attr( $mdvs_item['aria'] ?? $mdvs_item['name'] ); ?>"
				<?php if ( $mdvs_item['tip'] || $mdvs_item['tip_image'] ) : ?>
					data-tip="<?php echo esc_attr( $mdvs_item['tip'] ); ?>"
					<?php if ( $mdvs_item['tip_image'] ) : ?>
						data-tip-image="<?php echo esc_url( $mdvs_item['tip_image'] ); ?>"
					<?php endif; ?>
				<?php endif; ?>
				<?php echo $mdvs_item['style'] ? 'style="' . esc_attr( $mdvs_item['style'] ) . '"' : ''; ?>
			>
				<span class="mdvs-box">
					<?php if ( 'radio' === $config['type'] ) : ?>
						<span class="mdvs-dot"></span>
					<?php elseif ( 'label' !== $config['type'] && $mdvs_item['image'] ) : ?>
						<span class="mdvs-fill"><img src="<?php echo esc_url( $mdvs_item['image'] ); ?>" alt="" loading="lazy" decoding="async"></span>
					<?php elseif ( 'label' !== $config['type'] && $mdvs_item['css'] ) : ?>
						<span class="mdvs-fill" style="background:<?php echo esc_attr( $mdvs_item['css'] ); ?>"></span>
					<?php endif; ?>
					<?php if ( $mdvs_has_text || ! $mdvs_visual ) : ?>
						<span class="mdvs-text"><?php echo esc_html( $mdvs_item['name'] ); ?></span>
					<?php endif; ?>
				</span>
				<?php if ( $config['show_label'] && ! $mdvs_has_text && $mdvs_visual ) : ?>
					<span class="mdvs-caption"><?php echo esc_html( $mdvs_item['name'] ); ?></span>
				<?php endif; ?>
				<?php if ( isset( $mdvs_item['count'] ) ) : ?>
					<span class="mdvs-count"><?php echo esc_html( number_format_i18n( $mdvs_item['count'] ) ); ?></span>
				<?php endif; ?>
			</<?php echo $mdvs_link ? 'a' : 'div'; ?>>
		<?php endforeach; ?>
	</div>
	<?php if ( $limit ) : ?>
		<a class="mdvs-more" href="<?php echo esc_url( $args['more_url'] ?? '#' ); ?>" <?php echo empty( $args['more_url'] ) ? 'role="button" aria-expanded="false"' : ''; ?> aria-label="<?php echo esc_attr( $label . ': ' . $more_text ); ?>"><?php echo esc_html( $more_text ); ?></a>
	<?php endif; ?>
</div>
