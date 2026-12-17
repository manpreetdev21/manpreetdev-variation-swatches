<?php
/**
 * Swatch design of attribute terms, stored as term metadata.
 *
 * @package ManpreetDev\VariationSwatches
 */

namespace ManpreetDev\VariationSwatches;

defined( 'ABSPATH' ) || exit;

/**
 * Term swatch data.
 */
final class Term_Meta {

	const KEY = '_mdvs_swatch';

	/**
	 * Term fields. "types" lists the swatch types a field applies to; all types when missing.
	 *
	 * @return array<string,array>
	 */
	public static function fields() {
		$blank = array( 'empty' => true );
		$text  = array( 'types' => array( 'label', 'radio', 'image_text' ) );
		return array(
			'colors'        => Settings::field(
				'colors',
				__( 'Colors', 'manpreetdev-variation-swatches' ),
				array(),
				array(
					'types' => array( 'color' ),
					'desc'  => __( 'One color for a plain swatch, two for dual color, three or more for multicolor.', 'manpreetdev-variation-swatches' ),
				)
			),
			'blend'         => Settings::select(
				__( 'With several colors', 'manpreetdev-variation-swatches' ),
				'split',
				array(
					'split'    => __( 'Split into solid segments', 'manpreetdev-variation-swatches' ),
					'gradient' => __( 'Blend as a gradient', 'manpreetdev-variation-swatches' ),
				),
				array( 'types' => array( 'color' ) )
			),
			'angle'         => Settings::number( __( 'Color angle (degrees)', 'manpreetdev-variation-swatches' ), '135', 0, 360, array( 'types' => array( 'color' ) ) ),
			'image'         => Settings::field( 'image', __( 'Image', 'manpreetdev-variation-swatches' ), 0, array( 'types' => array( 'image', 'image_text' ) ) ),
			'label'         => Settings::field( 'text', __( 'Custom label', 'manpreetdev-variation-swatches' ), '', array( 'desc' => __( 'Shown instead of the term name on swatches. The term itself does not change.', 'manpreetdev-variation-swatches' ) ) ),
			'tooltip'       => Settings::field( 'text', __( 'Tooltip text', 'manpreetdev-variation-swatches' ), '' ),
			'tooltip_image' => Settings::field( 'image', __( 'Tooltip image', 'manpreetdev-variation-swatches' ), 0 ),
			'bg'            => Settings::field( 'color', __( 'Background', 'manpreetdev-variation-swatches' ), '', $blank + array( 'css' => '--mdvs-bg' ) ),
			'text'          => Settings::field( 'color', __( 'Text color', 'manpreetdev-variation-swatches' ), '', $blank + $text + array( 'css' => '--mdvs-text' ) ),
			'border'        => Settings::field( 'color', __( 'Border color', 'manpreetdev-variation-swatches' ), '', $blank + array( 'css' => '--mdvs-border' ) ),
		);
	}

	/**
	 * Swatch data of a term, with blanks filled in.
	 *
	 * @param int $term_id Term ID.
	 * @return array<string,mixed>
	 */
	public static function get( $term_id ) {
		$data = get_term_meta( $term_id, self::KEY, true );
		$data = array_merge( self::blank(), is_array( $data ) ? $data : array() );

		// Reuse what was already entered for the WooCommerce "visual" attribute type.
		if ( ! $data['colors'] ) {
			$color          = get_term_meta( $term_id, 'color', true );
			$color          = is_string( $color ) ? sanitize_hex_color( $color ) : '';
			$data['colors'] = $color ? array( $color ) : array();
		}
		if ( ! $data['image'] ) {
			$image         = get_term_meta( $term_id, 'image', true );
			$data['image'] = is_numeric( $image ) ? absint( $image ) : 0;
		}
		return $data;
	}

	/**
	 * Empty swatch data.
	 *
	 * @return array<string,mixed>
	 */
	public static function blank() {
		static $blank = null;
		$blank        = $blank ?? wp_list_pluck( self::fields(), 'default' );
		return $blank;
	}

	/**
	 * Validate input and keep only values that differ from the defaults.
	 *
	 * @param array $raw Unslashed input.
	 * @return array<string,mixed>
	 */
	public static function sanitize( array $raw ) {
		$data = array();
		foreach ( self::fields() as $key => $field ) {
			$value = Settings::sanitize( $field, $raw[ $key ] ?? $field['default'] );
			if ( $value !== $field['default'] ) {
				$data[ $key ] = $value;
			}
		}
		return $data;
	}

	/**
	 * Validate and store a term design.
	 *
	 * @param int   $term_id Term ID.
	 * @param array $raw     Unslashed input.
	 */
	public static function save( $term_id, array $raw ) {
		$data = self::sanitize( $raw );
		if ( $data ) {
			update_term_meta( $term_id, self::KEY, $data );
		} else {
			delete_term_meta( $term_id, self::KEY );
		}
	}
}
