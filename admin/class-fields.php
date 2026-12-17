<?php
/**
 * Form controls for settings, attributes, terms and products.
 *
 * @package ManpreetDev\VariationSwatches
 */

namespace ManpreetDev\VariationSwatches;

defined( 'ABSPATH' ) || exit;

/**
 * Control renderer.
 */
final class Fields {

	/**
	 * Print one control.
	 *
	 * @param string $name  Input name.
	 * @param string $id    Element ID.
	 * @param array  $field Field definition.
	 * @param mixed  $value Current value.
	 * @param string $attr  "name", or "data-name" for controls that are collected by script.
	 */
	public static function control( $name, $id, array $field, $value, $attr = 'name' ) {
		$name_attr = sprintf( '%s="%s"', 'data-name' === $attr ? 'data-name' : 'name', esc_attr( $name ) );
		$css       = empty( $field['css'] ) ? '' : sprintf( ' data-css="%s" data-unit="%s" data-blank="%s"', esc_attr( $field['css'] ), esc_attr( $field['unit'] ?? '' ), esc_attr( $field['blank'] ?? '' ) );
		$describe  = empty( $field['desc'] ) ? '' : sprintf( ' aria-describedby="%s-desc"', esc_attr( $id ) );

		// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- $name_attr, $css and $describe are escaped above.
		switch ( $field['type'] ) {
			case 'toggle':
				printf( '<input type="hidden" %s value="no">', $name_attr );
				printf( '<label class="mdvs-toggle"><input type="checkbox" id="%s" %s value="yes" %s%s><span aria-hidden="true"></span></label>', esc_attr( $id ), $name_attr, checked( $value, 'yes', false ), $describe );
				break;

			case 'segment':
				// Few, short choices: all visible at once.
				printf( '<fieldset class="mdvs-segment" id="%s"%s><legend class="screen-reader-text">%s</legend>', esc_attr( $id ), $describe, esc_html( $field['label'] ) );
				foreach ( $field['choices'] as $key => $label ) {
					printf( '<label><input type="radio" %s value="%s" %s%s><span>%s</span></label>', $name_attr, esc_attr( $key ), checked( (string) $value, (string) $key, false ), $css, esc_html( $label ) );
				}
				echo '</fieldset>';
				break;

			case 'select':
				printf( '<select id="%s" %s%s%s>', esc_attr( $id ), $name_attr, $css, $describe );
				foreach ( $field['choices'] as $key => $label ) {
					printf( '<option value="%s" %s>%s</option>', esc_attr( $key ), selected( (string) $value, (string) $key, false ), esc_html( $label ) );
				}
				echo '</select>';
				break;

			case 'multicheck':
				$choices = is_callable( $field['choices'] ) ? call_user_func( $field['choices'] ) : $field['choices'];
				printf( '<fieldset class="mdvs-checks" id="%s"><legend class="screen-reader-text">%s</legend><input type="hidden" name="%s[]" value="">', esc_attr( $id ), esc_html( $field['label'] ), esc_attr( $name ) );
				foreach ( $choices as $key => $label ) {
					printf( '<label><input type="checkbox" name="%s[]" value="%s" %s> %s</label>', esc_attr( $name ), esc_attr( $key ), checked( in_array( (string) $key, (array) $value, true ), true, false ), esc_html( $label ) );
				}
				if ( ! $choices ) {
					esc_html_e( 'No global attributes yet.', 'manpreetdev-variation-swatches' );
				}
				echo '</fieldset>';
				break;

			case 'number':
				printf( '<input type="number" id="%s" %s value="%s" min="%s" max="%s" step="%s"%s%s>', esc_attr( $id ), $name_attr, esc_attr( $value ), esc_attr( $field['min'] ), esc_attr( $field['max'] ), esc_attr( $field['step'] ?? 1 ), $css, $describe );
				break;

			case 'color':
				printf( '<input type="text" class="mdvs-color" id="%s" %s value="%s" data-default-color="%s" maxlength="7"%s%s>', esc_attr( $id ), $name_attr, esc_attr( $value ), esc_attr( $field['default'] ), $css, $describe );
				break;

			case 'colors':
				printf( '<div class="mdvs-colors" id="%s" data-list-name="%s" data-list-attr="%s"><input type="hidden" %s value="">', esc_attr( $id ), esc_attr( $name . '[]' ), esc_attr( $attr ), str_replace( '="' . esc_attr( $name ) . '"', '="' . esc_attr( $name ) . '[]"', $name_attr ) );
				foreach ( (array) $value as $color ) {
					printf( '<span class="mdvs-color-row"><input type="text" class="mdvs-color" aria-label="%s" %s="%s[]" value="%s" maxlength="7"><button type="button" class="button-link mdvs-remove-color">%s</button></span>', esc_attr( $field['label'] ), 'data-name' === $attr ? 'data-name' : 'name', esc_attr( $name ), esc_attr( $color ), esc_html__( 'Remove', 'manpreetdev-variation-swatches' ) );
				}
				printf( '<button type="button" class="button mdvs-add-color">%s</button></div>', esc_html__( 'Add color', 'manpreetdev-variation-swatches' ) );
				break;

			case 'image':
				$url = $value ? wp_get_attachment_image_url( (int) $value, 'thumbnail' ) : '';
				printf(
					'<div class="mdvs-image" id="%1$s"><input type="hidden" %2$s value="%3$s"><img src="%4$s" alt="" width="60" height="60"%5$s><button type="button" class="button mdvs-pick-image">%6$s</button> <button type="button" class="button-link mdvs-remove-image"%5$s>%7$s</button></div>',
					esc_attr( $id ),
					$name_attr,
					esc_attr( $value ? $value : '' ),
					esc_url( (string) $url ),
					$url ? '' : ' hidden',
					esc_html__( 'Choose image', 'manpreetdev-variation-swatches' ),
					esc_html__( 'Remove', 'manpreetdev-variation-swatches' )
				);
				break;

			default:
				printf( '<input type="text" class="regular-text" id="%s" %s value="%s"%s>', esc_attr( $id ), $name_attr, esc_attr( $value ), $describe );
		}
		// phpcs:enable

		if ( ! empty( $field['desc'] ) ) {
			printf( '<p class="description" id="%s-desc">%s</p>', esc_attr( $id ), esc_html( $field['desc'] ) );
		}
	}

	/**
	 * Print a label and control for each field.
	 *
	 * @param array  $fields Field definitions.
	 * @param array  $values Values by key.
	 * @param string $base   Name prefix, such as mdvs[attributes][0].
	 * @param string $id     ID prefix.
	 * @param string $attr   See control().
	 */
	public static function rows( array $fields, array $values, $base, $id, $attr = 'name' ) {
		foreach ( $fields as $key => $field ) {
			printf( '<div class="mdvs-row mdvs-row-%s" id="%s-row" data-field="%s"%s>', esc_attr( $field['type'] ), esc_attr( $id . '-' . $key ), esc_attr( $key ), self::show_if( $field ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in show_if().
			self::label( $id . '-' . $key, $field );
			echo '<div class="mdvs-control">';
			self::control( "{$base}[{$key}]", $id . '-' . $key, $field, $values[ $key ] ?? $field['default'], $attr );
			echo '</div></div>';
		}
	}

	/**
	 * Print a field label. Composite controls have no single input to point at.
	 *
	 * @param string $id    Element ID.
	 * @param array  $field Field definition.
	 */
	public static function label( $id, array $field ) {
		if ( in_array( $field['type'], array( 'multicheck', 'segment', 'colors', 'image' ), true ) ) {
			printf( '<span class="mdvs-label">%s</span>', esc_html( $field['label'] ) );
		} else {
			printf( '<label class="mdvs-label" for="%s">%s</label>', esc_attr( $id ), esc_html( $field['label'] ) );
		}
	}

	/**
	 * Condition attribute, escaped.
	 *
	 * @param array $field Field definition.
	 * @return string
	 */
	public static function show_if( array $field ) {
		return empty( $field['show_if'] ) ? '' : ' data-show-if="' . esc_attr( wp_json_encode( $field['show_if'] ) ) . '"';
	}
}
