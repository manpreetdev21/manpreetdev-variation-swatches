<?php
/**
 * Maintenance tools: checks, export, import, reset and debug information.
 *
 * @package ManpreetDev\VariationSwatches
 */

namespace ManpreetDev\VariationSwatches;

use WP_Error;

defined( 'ABSPATH' ) || exit;

/**
 * Tools.
 */
final class Tools {

	/**
	 * Refresh attribute caches and drop settings of attributes that no longer exist.
	 *
	 * @return int Number of removed leftovers.
	 */
	public static function rebuild_attributes() {
		delete_transient( 'wc_attribute_taxonomies' );
		\WC_Cache_Helper::invalidate_cache_group( 'woocommerce-attributes' );
		$ids  = array_map( 'intval', wp_list_pluck( wc_get_attribute_taxonomies(), 'attribute_id' ) );
		$all  = Attribute_Manager::all();
		$keep = array_intersect_key( $all, array_flip( $ids ) );
		update_option( Attribute_Manager::OPTION, $keep, true );
		Installer::clear_transients();
		return count( $all ) - count( $keep );
	}

	/**
	 * Look for problems in attribute and term designs.
	 *
	 * @param string $check "attributes", "images" or "colors".
	 * @return array[] Issues: message, link.
	 */
	public static function check( $check ) {
		$issues = array();
		foreach ( wc_get_attribute_taxonomies() as $attribute ) {
			$id       = (int) $attribute->attribute_id;
			$taxonomy = wc_attribute_taxonomy_name( $attribute->attribute_name );
			$config   = Attribute_Manager::get( $id );
			$link     = admin_url( 'edit.php?post_type=product&page=product_attributes&edit=' . $id );
			$terms    = get_terms(
				array(
					'taxonomy'   => $taxonomy,
					'hide_empty' => false,
				)
			);
			$terms    = is_wp_error( $terms ) ? array() : $terms;

			if ( 'attributes' === $check ) {
				foreach ( Attribute_Manager::all()[ $id ] ?? array() as $key => $value ) {
					$field = Attribute_Manager::fields()[ $key ] ?? null;
					if ( ! $field || Settings::sanitize( $field, $value ) !== $value ) {
						/* translators: 1: attribute name, 2: setting key. */
						$issues[] = array( sprintf( __( '%1$s: the saved value of "%2$s" is not valid.', 'manpreetdev-variation-swatches' ), $attribute->attribute_label, $key ), $link );
					}
				}
				if ( '' === $config['type'] ) {
					/* translators: %s: attribute name. */
					$issues[] = array( sprintf( __( '%s: no swatch type chosen, the default is used.', 'manpreetdev-variation-swatches' ), $attribute->attribute_label ), $link );
				} elseif ( ! $terms ) {
					/* translators: %s: attribute name. */
					$issues[] = array( sprintf( __( '%s: the attribute has no terms.', 'manpreetdev-variation-swatches' ), $attribute->attribute_label ), $link );
				}
				continue;
			}

			foreach ( $terms as $term ) {
				$data   = Term_Meta::get( $term->term_id );
				$stored = get_term_meta( $term->term_id, Term_Meta::KEY, true );
				$stored = is_array( $stored ) ? $stored : array();
				$edit   = (string) get_edit_term_link( $term->term_id, $taxonomy, 'product' );
				$name   = $attribute->attribute_label . ' > ' . $term->name;

				if ( 'images' === $check ) {
					if ( in_array( $config['type'], array( 'image', 'image_text' ), true ) && ! $data['image'] ) {
						/* translators: %s: attribute and term name. */
						$issues[] = array( sprintf( __( '%s: no image chosen.', 'manpreetdev-variation-swatches' ), $name ), $edit );
					}
					foreach ( array( 'image', 'tooltip_image' ) as $key ) {
						if ( $data[ $key ] && ! wp_attachment_is_image( $data[ $key ] ) ) {
							/* translators: 1: attribute and term name, 2: attachment ID. */
							$issues[] = array( sprintf( __( '%1$s: image #%2$d was deleted or is not an image.', 'manpreetdev-variation-swatches' ), $name, $data[ $key ] ), $edit );
						}
					}
				} elseif ( 'colors' === $check ) {
					if ( 'color' === $config['type'] && ! $data['colors'] && ! $data['image'] ) {
						/* translators: %s: attribute and term name. */
						$issues[] = array( sprintf( __( '%s: no color chosen.', 'manpreetdev-variation-swatches' ), $name ), $edit );
					}
					$colors = array_merge( (array) ( $stored['colors'] ?? array() ), array_filter( array( $stored['bg'] ?? '', $stored['text'] ?? '', $stored['border'] ?? '' ) ) );
					foreach ( $colors as $color ) {
						if ( ! is_string( $color ) || ! sanitize_hex_color( $color ) ) {
							/* translators: 1: attribute and term name, 2: color value. */
							$issues[] = array( sprintf( __( '%1$s: "%2$s" is not a valid HEX color.', 'manpreetdev-variation-swatches' ), $name, is_scalar( $color ) ? $color : '?' ), $edit );
						}
					}
				}
			}
		}
		return $issues;
	}

	/**
	 * Everything needed to recreate the setup on another site.
	 *
	 * @return array
	 */
	public static function export() {
		$data = array(
			'plugin'     => 'manpreetdev-variation-swatches',
			'version'    => MDVS_VERSION,
			'site'       => home_url(),
			'settings'   => Settings::all(),
			'attributes' => array(),
			'terms'      => array(),
		);
		$all  = Attribute_Manager::all();
		foreach ( wc_get_attribute_taxonomies() as $attribute ) {
			$taxonomy = wc_attribute_taxonomy_name( $attribute->attribute_name );
			if ( isset( $all[ (int) $attribute->attribute_id ] ) ) {
				$data['attributes'][ $taxonomy ] = $all[ (int) $attribute->attribute_id ];
			}
			$terms = get_terms(
				array(
					'taxonomy'   => $taxonomy,
					'hide_empty' => false,
				)
			);
			foreach ( is_wp_error( $terms ) ? array() : $terms as $term ) {
				$meta = get_term_meta( $term->term_id, Term_Meta::KEY, true );
				if ( is_array( $meta ) && $meta ) {
					$data['terms'][ $taxonomy ][ $term->slug ] = $meta;
				}
			}
		}
		return $data;
	}

	/**
	 * Import an export file. Only existing attributes and terms receive settings; none are created.
	 *
	 * @param string $json File contents.
	 * @return array{0:int,1:int}|WP_Error Number of attributes and terms updated.
	 */
	public static function import( $json ) {
		$data = json_decode( $json, true );
		if ( ! is_array( $data ) || 'manpreetdev-variation-swatches' !== ( $data['plugin'] ?? '' ) || ! is_array( $data['settings'] ?? null ) ) {
			return new WP_Error( 'mdvs_import', __( 'This is not a settings file of this plugin. Nothing was changed.', 'manpreetdev-variation-swatches' ) );
		}

		Settings::save( $data['settings'] );

		$attributes = 0;
		foreach ( array_filter( (array) ( $data['attributes'] ?? array() ), 'is_array' ) as $taxonomy => $config ) {
			$id = taxonomy_exists( $taxonomy ) ? wc_attribute_taxonomy_id_by_name( $taxonomy ) : 0;
			if ( $id ) {
				Attribute_Manager::save( $id, $config );
				++$attributes;
			}
		}

		// Attachment IDs mean something else on another site.
		$same_site = home_url() === ( $data['site'] ?? '' );
		$terms     = 0;
		foreach ( array_filter( (array) ( $data['terms'] ?? array() ), 'is_array' ) as $taxonomy => $rows ) {
			if ( ! taxonomy_exists( $taxonomy ) || ! wc_attribute_taxonomy_id_by_name( $taxonomy ) ) {
				continue;
			}
			foreach ( array_filter( $rows, 'is_array' ) as $slug => $design ) {
				$term = get_term_by( 'slug', (string) $slug, $taxonomy );
				if ( $term ) {
					if ( ! $same_site ) {
						$design = array_diff_key(
							$design,
							array(
								'image'         => 1,
								'tooltip_image' => 1,
							)
						) + array_intersect_key(
							Term_Meta::get( $term->term_id ),
							array(
								'image'         => 1,
								'tooltip_image' => 1,
							)
						);
					}
					Term_Meta::save( $term->term_id, $design );
					++$terms;
				}
			}
		}
		Installer::clear_transients();
		return array( $attributes, $terms );
	}

	/**
	 * Environment facts for support requests. No customer or order data.
	 *
	 * @return array<string,string>
	 */
	public static function debug_info() {
		$theme = wp_get_theme();
		$hpos     = class_exists( \Automattic\WooCommerce\Utilities\OrderUtil::class ) && \Automattic\WooCommerce\Utilities\OrderUtil::custom_orders_table_usage_is_enabled();
		$defaults = wp_list_pluck( Settings::fields(), 'default' );
		$changed  = array_filter( Settings::all(), static fn( $value, $key ) => ( $defaults[ $key ] ?? null ) !== $value, ARRAY_FILTER_USE_BOTH );
		return array(
			'Plugin'                => MDVS_VERSION,
			'WordPress'             => get_bloginfo( 'version' ),
			'WooCommerce'           => WC_VERSION,
			'PHP'                   => PHP_VERSION,
			'Theme'                 => $theme->get( 'Name' ) . ' ' . $theme->get( 'Version' ) . ( wp_is_block_theme() ? ' (block theme)' : '' ),
			'HPOS'                  => $hpos ? 'on' : 'off',
			'Hide out of stock'     => (string) get_option( 'woocommerce_hide_out_of_stock_items', 'no' ),
			'Other swatch plugins'  => implode( ', ', Plugin::conflicts() ) ? implode( ', ', Plugin::conflicts() ) : 'none',
			'Template overrides'    => locate_template( array( 'woocommerce/single-product/add-to-cart/variable.php', 'woocommerce/swatches.php' ) ) ? 'yes' : 'no',
			'Changed settings'      => (string) wp_json_encode( $changed ),
			'Configured attributes' => (string) wp_json_encode( Attribute_Manager::all() ),
		);
	}
}
