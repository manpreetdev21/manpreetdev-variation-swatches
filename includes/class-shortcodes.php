<?php
/**
 * Shortcodes.
 *
 * @package ManpreetDev\VariationSwatches
 */

namespace ManpreetDev\VariationSwatches;

defined( 'ABSPATH' ) || exit;

/**
 * [mdvs_swatches] and [mdvs_filter].
 */
final class Shortcodes {

	/**
	 * Register hooks.
	 */
	public static function init() {
		add_shortcode( 'mdvs_swatches', array( __CLASS__, 'swatches' ) );
		add_shortcode( 'mdvs_filter', array( __CLASS__, 'filter' ) );
	}

	/**
	 * Swatches of one product: [mdvs_swatches id="12"]. Uses the current product without an ID.
	 *
	 * @param array|string $atts Attributes.
	 * @return string
	 */
	public static function swatches( $atts ) {
		$atts    = shortcode_atts( array( 'id' => 0 ), $atts, 'mdvs_swatches' );
		$product = wc_get_product( $atts['id'] ? absint( $atts['id'] ) : get_the_ID() );
		return $product && $product->is_visible() ? Archive::render( $product ) : '';
	}

	/**
	 * Product filter: [mdvs_filter attribute="pa_color,pa_size" query_type="or" ajax="yes" counts="yes"].
	 *
	 * @param array|string $atts Attributes.
	 * @return string
	 */
	public static function filter( $atts ) {
		return Product_Filter::render( shortcode_atts( Product_Filter::defaults(), $atts, 'mdvs_filter' ) );
	}
}
