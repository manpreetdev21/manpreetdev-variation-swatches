<?php
/**
 * Stock facts shown on swatches, always derived from WooCommerce stock rules.
 *
 * @package ManpreetDev\VariationSwatches
 */

namespace ManpreetDev\VariationSwatches;

use WC_Product_Variation;

defined( 'ABSPATH' ) || exit;

/**
 * Stock helper.
 */
final class Stock_Manager {

	const OUT       = 0;
	const IN        = 1;
	const BACKORDER = 2;

	/**
	 * Stock state, quantity to display (null when it must not be shown) and whether it is low.
	 *
	 * @param WC_Product_Variation $variation Variation.
	 * @return array{0:int,1:float|null,2:int}
	 */
	public static function describe( WC_Product_Variation $variation ) {
		if ( ! $variation->is_in_stock() ) {
			return array( self::OUT, null, 0 );
		}
		$state = $variation->is_on_backorder( 1 ) ? self::BACKORDER : self::IN;
		$mode  = Settings::get( 'stock_indicator' );

		// Backorders make the remaining quantity meaningless as a limit, so it is never advertised.
		if ( 'none' === $mode || ! $variation->managing_stock() || $variation->backorders_allowed() ) {
			return array( $state, null, 0 );
		}

		$quantity  = (float) $variation->get_stock_quantity();
		$threshold = '' !== Settings::get( 'low_stock' ) ? (int) Settings::get( 'low_stock' ) : wc_get_low_stock_amount( $variation );
		$low       = $quantity <= $threshold;
		$format    = get_option( 'woocommerce_stock_format' );
		$show      = $quantity > 0 && 'no_amount' !== $format && ( $low || ( 'always' === $mode && 'low_amount' !== $format ) );

		return array( $state, $show ? $quantity : null, $show && $low ? 1 : 0 );
	}

	/**
	 * Everything the cached stock facts depend on besides the product itself.
	 *
	 * @return string
	 */
	public static function cache_key() {
		return implode( '|', array( Settings::get( 'stock_indicator' ), Settings::get( 'low_stock' ), get_option( 'woocommerce_stock_format' ), get_option( 'woocommerce_notify_low_stock_amount' ), get_option( 'woocommerce_hide_out_of_stock_items' ) ) );
	}
}
