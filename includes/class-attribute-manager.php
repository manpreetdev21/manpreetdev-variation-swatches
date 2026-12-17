<?php
/**
 * Swatch configuration of global attributes.
 *
 * Attributes are rows in a WooCommerce table, not terms, so their swatch settings live in one option keyed by
 * attribute ID. The WooCommerce attribute type is left alone: deactivating this plugin leaves the store unchanged.
 *
 * @package ManpreetDev\VariationSwatches
 */

namespace ManpreetDev\VariationSwatches;

defined( 'ABSPATH' ) || exit;

/**
 * Global attribute settings.
 */
final class Attribute_Manager {

	const OPTION = 'mdvs_attributes';

	/**
	 * Register hooks.
	 */
	public static function init() {
		add_action( 'woocommerce_attribute_deleted', array( __CLASS__, 'forget' ) );
	}

	/**
	 * Fields that can override the global design, on attributes and on products.
	 *
	 * @return array<string,array>
	 */
	public static function design_fields() {
		$global = array( '' => __( 'Use the default', 'manpreetdev-variation-swatches' ) );
		$blank  = array( 'empty' => true );
		return array(
			'shape'          => Settings::select( __( 'Shape', 'manpreetdev-variation-swatches' ), '', $global + Settings::shapes() ),
			'radius'         => Settings::number(
				__( 'Corner radius (px)', 'manpreetdev-variation-swatches' ),
				'',
				0,
				200,
				$blank + array(
					'css'     => '--mdvs-radius-custom',
					'unit'    => 'px',
					'show_if' => array( 'shape' => 'custom' ),
				)
			),
			'width'          => Settings::number(
				__( 'Width (px)', 'manpreetdev-variation-swatches' ),
				'',
				10,
				400,
				$blank + array(
					'css'  => '--mdvs-w',
					'unit' => 'px',
				)
			),
			'height'         => Settings::number(
				__( 'Height (px)', 'manpreetdev-variation-swatches' ),
				'',
				10,
				400,
				$blank + array(
					'css'  => '--mdvs-h',
					'unit' => 'px',
				)
			),
			'tooltip'        => Settings::select( __( 'Tooltip', 'manpreetdev-variation-swatches' ), '', $global + self::yes_no() ),
			'show_label'     => Settings::select( __( 'Names under color and image swatches', 'manpreetdev-variation-swatches' ), '', $global + self::yes_no() ),
			'image_fit'      => Settings::select( __( 'Image cropping', 'manpreetdev-variation-swatches' ), '', $global + Settings::fits(), array( 'css' => '--mdvs-fit' ) ),
			'image_position' => Settings::select( __( 'Image focus', 'manpreetdev-variation-swatches' ), '', $global + Settings::positions(), array( 'css' => '--mdvs-pos' ) ),
			'font_size'      => Settings::number(
				__( 'Font size (px)', 'manpreetdev-variation-swatches' ),
				'',
				8,
				60,
				$blank + array(
					'css'  => '--mdvs-fs',
					'unit' => 'px',
				)
			),
			'bg'             => Settings::field( 'color', __( 'Background', 'manpreetdev-variation-swatches' ), '', $blank + array( 'css' => '--mdvs-bg' ) ),
			'text'           => Settings::field( 'color', __( 'Text color', 'manpreetdev-variation-swatches' ), '', $blank + array( 'css' => '--mdvs-text' ) ),
			'border'         => Settings::field( 'color', __( 'Border color', 'manpreetdev-variation-swatches' ), '', $blank + array( 'css' => '--mdvs-border' ) ),
		);
	}

	/**
	 * Labels of the Swatch Design settings that a saved configuration replaces.
	 *
	 * @param array $config Saved attribute or product settings.
	 * @return array<string,string> Field key => label.
	 */
	public static function own_design( array $config ) {
		$fields = array_diff_key( self::design_fields(), array_flip( array( 'tooltip', 'show_label' ) ) );
		return wp_list_pluck( array_intersect_key( $fields, array_filter( $config, static fn( $value ) => is_string( $value ) && '' !== $value ) ), 'label' );
	}

	/**
	 * Make an attribute follow the global design again. Its swatch type and other settings stay.
	 *
	 * @param int $attribute_id Attribute ID.
	 */
	public static function use_global_design( $attribute_id ) {
		$config = self::all()[ $attribute_id ] ?? array();
		self::save( $attribute_id, array_diff_key( $config, self::own_design( $config ) ) );
	}

	/**
	 * Fields on the Products > Attributes form.
	 *
	 * @return array<string,array>
	 */
	public static function fields() {
		return array(
			'type' => Settings::select( __( 'Swatch type', 'manpreetdev-variation-swatches' ), '', array( '' => __( 'Use the default', 'manpreetdev-variation-swatches' ) ) + Settings::types() ),
		) + self::design_fields();
	}

	/**
	 * Yes and no choices.
	 *
	 * @return array<string,string>
	 */
	public static function yes_no() {
		return array(
			'yes' => __( 'Show', 'manpreetdev-variation-swatches' ),
			'no'  => __( 'Hide', 'manpreetdev-variation-swatches' ),
		);
	}

	/**
	 * Saved settings of every attribute.
	 *
	 * @return array<int,array>
	 */
	public static function all() {
		$all = get_option( self::OPTION, array() );
		return is_array( $all ) ? $all : array();
	}

	/**
	 * Settings of one attribute, with blanks filled in.
	 *
	 * @param int $attribute_id Attribute ID; 0 for custom product attributes.
	 * @return array<string,string>
	 */
	public static function get( $attribute_id ) {
		static $blank = null;
		$blank        = $blank ?? wp_list_pluck( self::fields(), 'default' );
		$config       = array_merge( $blank, self::all()[ $attribute_id ] ?? array() );

		// Attributes using the WooCommerce "visual" type work before anything is configured here.
		if ( '' === $config['type'] && $attribute_id ) {
			$attribute = wc_get_attribute( $attribute_id );
			if ( $attribute && 'wc-visual' === $attribute->type ) {
				$config['type'] = 'color';
			}
		}
		return $config;
	}

	/**
	 * Validate and store one attribute.
	 *
	 * @param int   $attribute_id Attribute ID.
	 * @param array $raw          Unslashed input.
	 */
	public static function save( $attribute_id, array $raw ) {
		$all = self::all();
		$row = array();
		foreach ( self::fields() as $key => $field ) {
			$value = Settings::sanitize( $field, $raw[ $key ] ?? '' );
			if ( '' !== $value ) {
				$row[ $key ] = $value;
			}
		}
		if ( $row ) {
			$all[ $attribute_id ] = $row;
		} else {
			unset( $all[ $attribute_id ] );
		}
		update_option( self::OPTION, $all, true );
	}

	/**
	 * Drop the settings of a deleted attribute.
	 *
	 * @param int $attribute_id Attribute ID.
	 */
	public static function forget( $attribute_id ) {
		$all = self::all();
		if ( isset( $all[ $attribute_id ] ) ) {
			unset( $all[ $attribute_id ] );
			update_option( self::OPTION, $all, true );
		}
	}
}
