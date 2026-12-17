<?php
/**
 * Product-level swatch settings, and the resolver that layers them over attribute and global settings.
 *
 * @package ManpreetDev\VariationSwatches
 */

namespace ManpreetDev\VariationSwatches;

use WC_Product;

defined( 'ABSPATH' ) || exit;

/**
 * Product overrides.
 *
 * Stored shape: array( design fields..., 'show_name', 'attributes' => array( key => array( 'type', design fields...,
 * 'show_name', 'hide', 'terms' => array( option => term fields + 'order' ) ) ) ).
 */
final class Product_Settings {

	const KEY      = '_mdvs_product';
	const DISABLED = '_mdvs_disabled';

	/**
	 * Fields for the whole product.
	 *
	 * @return array<string,array>
	 */
	public static function fields() {
		$global = array( '' => __( 'Use the default', 'manpreetdev-variation-swatches' ) );
		return array(
			'type'      => Settings::select( __( 'Swatch type', 'manpreetdev-variation-swatches' ), '', $global + Settings::types() ),
			'show_name' => Settings::select( __( 'Selected option next to the attribute name', 'manpreetdev-variation-swatches' ), '', $global + Attribute_Manager::yes_no() ),
		) + Attribute_Manager::design_fields();
	}

	/**
	 * Fields for one attribute of a product.
	 *
	 * @return array<string,array>
	 */
	public static function attribute_fields() {
		return self::fields() + array(
			'hide' => Settings::select(
				__( 'Visibility', 'manpreetdev-variation-swatches' ),
				'',
				array(
					''        => __( 'Show everywhere', 'manpreetdev-variation-swatches' ),
					'archive' => __( 'Hide in product lists', 'manpreetdev-variation-swatches' ),
					'product' => __( 'Hide on the product page', 'manpreetdev-variation-swatches' ),
					'both'    => __( 'Hide everywhere', 'manpreetdev-variation-swatches' ),
				),
				array( 'desc' => __( 'A hidden attribute follows the other choices: it takes an option that is in stock, preferably its default value.', 'manpreetdev-variation-swatches' ) )
			),
		);
	}

	/**
	 * Fields for one option of an attribute.
	 *
	 * @return array<string,array>
	 */
	public static function term_fields() {
		return array(
			'order' => Settings::number( __( 'Position', 'manpreetdev-variation-swatches' ), '', 1, 9999, array( 'empty' => true ) ),
		) + Term_Meta::fields();
	}

	/**
	 * Whether swatches are on for a product.
	 *
	 * @param WC_Product $product Product.
	 * @return bool
	 */
	public static function enabled( WC_Product $product ) {
		/**
		 * Filters whether swatches are used for a product.
		 *
		 * @since 1.0.0
		 * @param bool       $enabled Enabled.
		 * @param WC_Product $product Product.
		 */
		return (bool) apply_filters( 'mdvs_product_enabled', Settings::on( 'enabled' ) && 'yes' !== $product->get_meta( self::DISABLED ), $product );
	}

	/**
	 * Saved overrides of a product.
	 *
	 * @param WC_Product $product Product.
	 * @return array
	 */
	public static function get( WC_Product $product ) {
		$data = $product->get_meta( self::KEY );
		return is_array( $data ) ? $data : array();
	}

	/**
	 * Validate product input. Blank values are dropped, so they inherit.
	 *
	 * @param array $raw Unslashed input. Attributes are a list of rows with "name"; terms are a list of rows with "value".
	 * @return array
	 */
	public static function sanitize( array $raw ) {
		$pick = static function ( array $fields, array $input ) {
			$out = array();
			foreach ( $fields as $key => $field ) {
				$value = Settings::sanitize( $field, $input[ $key ] ?? '' );
				if ( '' !== $value ) {
					$out[ $key ] = $value;
				}
			}
			return $out;
		};

		$data = $pick( self::fields(), $raw );
		foreach ( array_filter( (array) ( $raw['attributes'] ?? array() ), 'is_array' ) as $row ) {
			$name = sanitize_title( (string) ( $row['name'] ?? '' ) );
			if ( '' === $name ) {
				continue;
			}
			$attribute = $pick( self::attribute_fields(), $row );
			foreach ( array_filter( (array) ( $row['terms'] ?? array() ), 'is_array' ) as $term_row ) {
				$option = wc_clean( (string) ( $term_row['value'] ?? '' ) );
				$term   = Term_Meta::sanitize( $term_row ) + $pick( array_intersect_key( self::term_fields(), array( 'order' => 1 ) ), $term_row );
				if ( '' !== $option && $term ) {
					$attribute['terms'][ $option ] = $term;
				}
			}
			if ( $attribute ) {
				$data['attributes'][ $name ] = $attribute;
			}
		}
		return $data;
	}

	/**
	 * Effective settings of one attribute on one product: global < attribute < product < product attribute.
	 *
	 * @param WC_Product $product   Product.
	 * @param string     $attribute Attribute name as WooCommerce passes it, such as pa_color or Size.
	 * @param string     $context   "product" or "archive".
	 * @return array{type:string,shape:string,tooltip:bool,show_label:bool,show_name:bool,hidden:bool,style:string,image_size:string,terms:array}
	 */
	public static function resolve( WC_Product $product, $attribute, $context = 'product' ) {
		$archive = 'archive' === $context;
		$saved   = self::get( $product );
		$own     = $saved['attributes'][ sanitize_title( $attribute ) ] ?? array();
		$layers  = array( Attribute_Manager::get( taxonomy_exists( $attribute ) ? wc_attribute_taxonomy_id_by_name( $attribute ) : 0 ), $saved, $own );
		$values  = array();
		foreach ( $layers as $layer ) {
			$values = array_merge( $values, array_filter( $layer, static fn( $value ) => is_string( $value ) && '' !== $value ) );
		}

		if ( $archive ) {
			$values['width']  = Settings::get( 'archive_width' );
			$values['height'] = Settings::get( 'archive_height' );
		}
		$side = max( (int) ( $values['width'] ?? Settings::get( 'width' ) ), (int) ( $values['height'] ?? Settings::get( 'height' ) ) );
		$fit  = $values['image_fit'] ?? Settings::get( 'image_fit' );

		$yes    = static fn( $key, $setting ) => 'yes' === ( $values[ $key ] ?? Settings::get( $setting ) );
		$config = array(
			'type'       => $values['type'] ?? Settings::get( 'default_type' ),
			'shape'      => $values['shape'] ?? Settings::get( 'shape' ),
			'tooltip'    => $yes( 'tooltip', 'tooltip' ) && ( ! $archive || Settings::on( 'archive_tooltip' ) ),
			'show_label' => ! $archive && $yes( 'show_label', 'show_option_label' ),
			'show_name'  => $archive ? Settings::on( 'archive_names' ) : $yes( 'show_name', 'show_selected_name' ),
			'hidden'     => in_array( $values['hide'] ?? '', array( 'both', $context ), true ),
			'style'      => Settings::css_vars( Attribute_Manager::design_fields(), $values ),
			'image_size' => $side > 150 ? 'large' : ( $side > 75 || 'contain' === $fit ? 'medium' : 'thumbnail' ), // Uncropped sizes when the whole image must show.
			'terms'      => $own['terms'] ?? array(),
		);

		/**
		 * Filters the effective swatch settings of an attribute.
		 *
		 * @since 1.0.0
		 * @param array      $config    Settings.
		 * @param WC_Product $product   Product.
		 * @param string     $attribute Attribute name.
		 * @param string     $context   "product" or "archive".
		 */
		return apply_filters( 'mdvs_attribute_config', $config, $product, $attribute, $context );
	}
}
