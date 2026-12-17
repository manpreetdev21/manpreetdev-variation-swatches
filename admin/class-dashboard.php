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
	 * Options shown per attribute on the dashboard.
	 */
	const SAMPLES = 24;

	/**
	 * Global attributes with their first options, drawn the way customers see them.
	 *
	 * @return array<int,array<string,mixed>>
	 */
	public static function samples() {
		$samples = array();
		foreach ( wc_get_attribute_taxonomies() as $attribute ) {
			$taxonomy = wc_attribute_taxonomy_name( $attribute->attribute_name );
			$saved    = Attribute_Manager::get( (int) $attribute->attribute_id )['type'];
			$type     = $saved ? $saved : Settings::get( 'default_type' );
			$terms    = get_terms(
				array(
					'taxonomy'   => $taxonomy,
					'hide_empty' => false,
					'number'     => self::SAMPLES,
				)
			);
			$items    = array();
			foreach ( is_wp_error( $terms ) ? array() : $terms as $term ) {
				$data    = Term_Meta::get( $term->term_id );
				$items[] = array(
					'name' => $data['label'] ? $data['label'] : $term->name,
					'edit' => (string) get_edit_term_link( $term->term_id, $taxonomy, 'product' ),
				) + ( in_array( $type, array( 'color', 'image', 'image_text' ), true ) ? Swatch_Renderer::visual( $data, $type ) : array() );
			}
			$samples[] = array(
				'label'   => $attribute->attribute_label,
				'type'    => $type,
				'default' => ! $saved,
				'items'   => $items,
				'total'   => (int) wp_count_terms(
					array(
						'taxonomy'   => $taxonomy,
						'hide_empty' => false,
					)
				),
				'edit'    => admin_url( 'edit.php?post_type=product&page=product_attributes&edit=' . (int) $attribute->attribute_id ),
				'terms'   => admin_url( 'edit-tags.php?taxonomy=' . $taxonomy . '&post_type=product' ),
			);
		}
		return $samples;
	}

	/**
	 * Products that replace parts of the global design.
	 *
	 * @return array<int,string[]> Product ID => setting labels.
	 */
	public static function own_design() {
		$found = array();
		// ponytail: lists the 50 newest; add paging if a shop ever styles more products by hand.
		$ids = get_posts(
			array(
				'post_type'      => 'product',
				'post_status'    => 'any',
				'posts_per_page' => 50,
				'fields'         => 'ids',
				'meta_key'       => Product_Settings::KEY, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Admin only.
			)
		);
		foreach ( $ids as $id ) {
			$saved = get_post_meta( $id, Product_Settings::KEY, true );
			$own   = array();
			foreach ( is_array( $saved ) ? array_merge( array( $saved ), array_values( $saved['attributes'] ?? array() ) ) : array() as $layer ) {
				$own += Attribute_Manager::own_design( (array) $layer );
			}
			if ( $own ) {
				$found[ $id ] = $own;
			}
		}
		return $found;
	}

	/**
	 * Attribute totals by effective swatch type. "configured" counts attributes with a type of their own.
	 *
	 * @return array<string,int>
	 */
	public static function attributes() {
		$counts = array_fill_keys( array_keys( Settings::types() ), 0 ) + array( 'configured' => 0 );
		foreach ( wc_get_attribute_taxonomies() as $attribute ) {
			$type = Attribute_Manager::get( (int) $attribute->attribute_id )['type'];
			if ( '' !== $type ) {
				++$counts['configured'];
			}
			++$counts[ $type ? $type : Settings::get( 'default_type' ) ];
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
