<?php
/**
 * Compact variation data for swatches. Selection itself stays with WooCommerce.
 *
 * @package ManpreetDev\VariationSwatches
 */

namespace ManpreetDev\VariationSwatches;

use WC_Cache_Helper;
use WC_Data_Store;
use WC_Product;

defined( 'ABSPATH' ) || exit;

/**
 * Variation data.
 */
final class Variation_Handler {

	/**
	 * Register hooks.
	 */
	public static function init() {
		add_filter( 'woocommerce_ajax_variation_threshold', array( __CLASS__, 'ajax_threshold' ) );
	}

	/**
	 * Number of variations above which WooCommerce loads details on demand.
	 *
	 * @param int $threshold WooCommerce or theme value.
	 * @return int
	 */
	public static function ajax_threshold( $threshold ) {
		$own = (int) Settings::get( 'ajax_threshold' );
		return 30 === $own ? $threshold : $own;
	}

	/**
	 * Availability matrix: which option combinations exist, their stock state, image and (optionally) price.
	 *
	 * Shape: a => attribute keys, r => rows of [ id, values, stock, quantity, low, image ID, price, price text ],
	 * i => image ID => [ src, srcset, sizes ].
	 *
	 * @param WC_Product $product     Variable product.
	 * @param bool       $with_images Include image sources for product lists.
	 * @return array
	 */
	public static function matrix( WC_Product $product, $with_images ) {
		// WooCommerce has already loaded every variation on small product pages, so live data costs nothing there.
		if ( ! $with_images && count( $product->get_children() ) <= apply_filters( 'woocommerce_ajax_variation_threshold', 30, $product ) ) { // phpcs:ignore WooCommerce.Commenting.CommentHooks, WordPress.NamingConventions.PrefixAllGlobals -- WooCommerce core filter.
			$matrix = self::build( $product, false );
		} else {
			$key     = 'mdvs_m_' . $product->get_id();
			$version = md5( implode( '|', array( MDVS_VERSION, get_option( 'mdvs_cache_salt' ), WC_Cache_Helper::get_transient_version( 'product' ), Stock_Manager::cache_key() ) ) );
			$cached  = get_transient( $key );
			if ( ! is_array( $cached ) || ( $cached['version'] ?? '' ) !== $version ) {
				$cached = array(
					'version' => $version,
					'matrix'  => self::build( $product, true ),
				);
				set_transient( $key, $cached, DAY_IN_SECONDS );
			}
			$matrix = $cached['matrix'];
			if ( ! $with_images ) {
				unset( $matrix['i'] );
			}
		}

		// Prices depend on the visitor (tax, currency), so they are added per request from the WooCommerce price cache.
		if ( Settings::on( 'tooltip' ) && Settings::on( 'tooltip_price' ) ) {
			$prices = $product->get_variation_prices( true )['price'] ?? array();
			foreach ( $matrix['r'] as &$row ) {
				if ( isset( $prices[ $row[0] ] ) ) {
					$row[6] = (float) $prices[ $row[0] ];
					$row[7] = html_entity_decode( wp_strip_all_tags( wc_price( $prices[ $row[0] ] ) ), ENT_QUOTES, 'UTF-8' );
				}
			}
			unset( $row );
		}

		/**
		 * Filters the availability matrix of a variable product.
		 *
		 * @since 1.0.0
		 * @param array      $matrix  Matrix.
		 * @param WC_Product $product Product.
		 */
		return apply_filters( 'mdvs_variation_matrix', $matrix, $product );
	}

	/**
	 * Build the matrix from the same variations WooCommerce offers.
	 *
	 * @param WC_Product $product     Variable product.
	 * @param bool       $with_images Include image sources.
	 * @return array
	 */
	private static function build( WC_Product $product, $with_images ) {
		$keys = array();
		foreach ( array_keys( $product->get_variation_attributes() ) as $name ) {
			$keys[] = 'attribute_' . sanitize_title( $name );
		}

		$matrix = array(
			'a' => $keys,
			'r' => array(),
		);
		$images = array();
		foreach ( $product->get_available_variations( 'objects' ) as $variation ) {
			$attributes = $variation->get_variation_attributes();
			$values     = array();
			foreach ( $keys as $key ) {
				$values[] = (string) ( $attributes[ $key ] ?? '' );
			}
			$stock         = Stock_Manager::describe( $variation );
			$image         = (int) $variation->get_image_id( 'edit' );
			$images[]      = $image;
			$matrix['r'][] = array( $variation->get_id(), $values, $stock[0], $stock[1], $stock[2], $image );
		}

		if ( ! $matrix['r'] && $product->get_children() ) {
			Logger::log( 'Product has variations but none can be offered. Check prices, status and stock.', array( 'product_id' => $product->get_id() ) );
		}

		if ( $with_images ) {
			$images = array_values( array_unique( array_filter( $images ) ) );
			_prime_post_caches( $images, false, true );
			$matrix['i'] = array();
			foreach ( $images as $id ) {
				$src = wp_get_attachment_image_url( $id, 'woocommerce_thumbnail' );
				if ( $src ) {
					$matrix['i'][ $id ] = array( $src, (string) wp_get_attachment_image_srcset( $id, 'woocommerce_thumbnail' ), (string) wp_get_attachment_image_sizes( $id, 'woocommerce_thumbnail' ) );
				} else {
					Logger::log(
						'Variation image is missing.',
						array(
							'product_id'    => $product->get_id(),
							'attachment_id' => $id,
						)
					);
				}
			}
			$matrix['i'] = (object) $matrix['i'];
		}
		return $matrix;
	}

	/**
	 * Find the variation for a set of chosen attributes. The ID is derived here, never taken from the browser.
	 *
	 * @param WC_Product $product    Variable product.
	 * @param array      $attributes attribute_* => value, unslashed.
	 * @return array{0:int,1:array} Variation ID (0 when none) and the attributes that belong to the product.
	 */
	public static function find( WC_Product $product, array $attributes ) {
		$clean = array();
		foreach ( $product->get_variation_attributes() as $name => $options ) {
			$key   = 'attribute_' . sanitize_title( $name );
			$value = isset( $attributes[ $key ] ) && is_string( $attributes[ $key ] ) ? wp_check_invalid_utf8( $attributes[ $key ] ) : '';
			if ( '' === $value || ! in_array( $value, $options, true ) ) {
				return array( 0, array() );
			}
			$clean[ $key ] = $value;
		}
		$id        = $clean ? (int) WC_Data_Store::load( 'product' )->find_matching_product_variation( $product, $clean ) : 0;
		$variation = $id ? wc_get_product( $id ) : null;

		return $variation && $variation->get_parent_id() === $product->get_id() ? array( $id, $clean ) : array( 0, array() );
	}
}
