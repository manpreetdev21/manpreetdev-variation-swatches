<?php
/**
 * Dashboard figures.
 *
 * @package ManpreetDev\VariationSwatches
 */

namespace ManpreetDev\VariationSwatches;

defined( 'ABSPATH' ) || exit;

/**
 * Dashboard data.
 */
final class Dashboard {

	/**
	 * Attribute totals by effective swatch type.
	 *
	 * @return array<string,int>
	 */
	public static function attributes() {
		$counts = array_fill_keys( array_keys( Settings::types() ), 0 ) + array( 'configured' => 0 );
		foreach ( wc_get_attribute_taxonomies() as $attribute ) {
			$type = Attribute_Manager::get( (int) $attribute->attribute_id )['type'];
			if ( '' !== $type ) {
				++$counts['configured'];
				++$counts[ $type ];
			}
		}
		return $counts;
	}

	/**
	 * Published variable products that show at least one swatch group.
	 *
	 * @return int
	 */
	public static function products() {
		if ( ! Settings::on( 'enabled' ) ) {
			return 0;
		}
		$version = md5( \WC_Cache_Helper::get_transient_version( 'product' ) . wp_json_encode( array( Settings::get( 'default_type' ), Attribute_Manager::all(), get_option( 'mdvs_cache_salt' ) ) ) );
		$cached  = get_transient( 'mdvs_product_count' );
		if ( is_array( $cached ) && $cached[0] === $version ) {
			return $cached[1];
		}

		$query = array(
			'post_type'              => 'product',
			'post_status'            => 'publish',
			'posts_per_page'         => -1,
			'fields'                 => 'ids',
			'no_found_rows'          => true,
			'update_post_meta_cache' => false,
			'update_post_term_cache' => false,
			// phpcs:disable WordPress.DB.SlowDBQuery -- Cached, admin only.
			'tax_query'              => array(
				array(
					'taxonomy' => 'product_type',
					'field'    => 'slug',
					'terms'    => 'variable',
				),
			),
			'meta_query'             => array(
				array(
					'key'     => Product_Settings::DISABLED,
					'compare' => 'NOT EXISTS',
				),
			),
			// phpcs:enable
		);

		if ( 'select' === Settings::get( 'default_type' ) ) {
			// Only configured attributes and product overrides produce swatches.
			$taxonomies = array( 'relation' => 'OR' );
			foreach ( wc_get_attribute_taxonomies() as $attribute ) {
				if ( ! in_array( Attribute_Manager::get( (int) $attribute->attribute_id )['type'], array( '', 'select' ), true ) ) {
					$taxonomies[] = array(
						'taxonomy' => wc_attribute_taxonomy_name( $attribute->attribute_name ),
						'operator' => 'EXISTS',
					);
				}
			}
			$ids = array();
			if ( count( $taxonomies ) > 1 ) {
				$by_attribute                = $query;
				$by_attribute['tax_query'][] = $taxonomies; // phpcs:ignore WordPress.DB.SlowDBQuery
				$ids                         = get_posts( $by_attribute );
			}
			$by_override                 = $query;
			$by_override['meta_query'][] = array( // phpcs:ignore WordPress.DB.SlowDBQuery
				'key'     => Product_Settings::KEY,
				'compare' => 'EXISTS',
			);
			$count                       = count( array_unique( array_merge( $ids, get_posts( $by_override ) ) ) );
		} else {
			$count = count( get_posts( $query ) );
		}

		set_transient( 'mdvs_product_count', array( $version, $count ), DAY_IN_SECONDS );
		return $count;
	}
}
