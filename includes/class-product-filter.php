<?php
/**
 * Swatch filter for product archives.
 *
 * Uses the WooCommerce layered navigation URL parameters (filter_color=red,blue&query_type_color=or), so WooCommerce
 * itself filters the main query and sorting, pagination and other filters keep working.
 *
 * @package ManpreetDev\VariationSwatches
 */

namespace ManpreetDev\VariationSwatches;

use Automattic\WooCommerce\Internal\ProductAttributesLookup\Filterer;
use WC_Query;

defined( 'ABSPATH' ) || exit;

/**
 * Filter rendering for the widget, block and shortcode.
 */
final class Product_Filter {

	/**
	 * Register hooks.
	 */
	public static function init() {
		add_action( 'widgets_init', static fn() => register_widget( Swatch_Filter_Widget::class ) );
		add_action( 'init', array( __CLASS__, 'register_block' ) );
		add_action( 'enqueue_block_editor_assets', array( __CLASS__, 'block_data' ) );
	}

	/**
	 * Default options.
	 *
	 * @return array<string,string>
	 */
	public static function defaults() {
		return array(
			'attribute'  => '',
			'title'      => '',
			'query_type' => 'and',
			'ajax'       => 'yes',
			'counts'     => 'no',
			'labels'     => 'no',
		);
	}

	/**
	 * Register the block. Rendering is shared with the shortcode.
	 */
	public static function register_block() {
		wp_register_script( 'mdvs-filter-block', MDVS_URL . 'assets/js/filter-block.js', array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-i18n' ), MDVS_VERSION, true );
		wp_set_script_translations( 'mdvs-filter-block', 'manpreetdev-variation-swatches', MDVS_PATH . 'languages' );
		register_block_type(
			'mdvs/product-filter',
			array(
				'api_version'           => 3,
				'title'                 => __( 'Swatch Product Filter', 'manpreetdev-variation-swatches' ),
				'category'              => 'woocommerce',
				'attributes'            => array_map(
					static fn( $value ) => array(
						'type'    => 'string',
						'default' => $value,
					),
					self::defaults()
				),
				'supports'              => array( 'html' => false ),
				'editor_script_handles' => array( 'mdvs-filter-block' ),
				'render_callback'       => static function ( $attributes ) {
					$html = self::render( $attributes );
					return '' === $html ? '' : '<div ' . get_block_wrapper_attributes() . '>' . $html . '</div>';
				},
			)
		);
	}

	/**
	 * Attribute list for the block editor.
	 */
	public static function block_data() {
		wp_add_inline_script( 'mdvs-filter-block', 'var MDVS_ATTRIBUTES = ' . wp_json_encode( Settings::attribute_choices(), JSON_HEX_TAG ) . ';', 'before' );
	}

	/**
	 * Render a filter.
	 *
	 * @param array $options See defaults(). "attribute" is a comma-separated list.
	 * @return string
	 */
	public static function render( array $options ) {
		if ( ! is_shop() && ! is_product_taxonomy() ) {
			return '';
		}
		$options = array_map( 'strval', array_merge( self::defaults(), array_intersect_key( $options, self::defaults() ) ) );
		$groups  = '';
		$active  = false;
		foreach ( array_filter( array_map( 'trim', explode( ',', $options['attribute'] ) ) ) as $attribute ) {
			$taxonomy = taxonomy_exists( $attribute ) ? $attribute : wc_attribute_taxonomy_name( $attribute );
			$chosen   = WC_Query::get_layered_nav_chosen_attributes()[ $taxonomy ]['terms'] ?? array();
			$active   = $active || $chosen;
			$groups  .= self::group( $taxonomy, $chosen, $options );
		}
		if ( '' === $groups ) {
			// Keeps its place, so that AJAX filtering can bring the options back.
			return '<div class="mdvs-filter is-empty"></div>';
		}

		if ( 'yes' === $options['ajax'] ) {
			wp_enqueue_script( 'mdvs-filter' );
		}

		return sprintf(
			'<div class="mdvs-filter" data-ajax="%d">%s%s%s</div>',
			'yes' === $options['ajax'] ? 1 : 0,
			'' !== $options['title'] ? '<h3 class="mdvs-filter-title">' . esc_html( $options['title'] ) . '</h3>' : '',
			$groups,
			$active ? sprintf( '<a class="mdvs-filter-clear" rel="nofollow" href="%s">%s</a>', esc_url( self::url( $options['attribute'] ) ), esc_html__( 'Clear filters', 'manpreetdev-variation-swatches' ) ) : ''
		);
	}

	/**
	 * Swatches of one attribute.
	 *
	 * @param string   $taxonomy Attribute taxonomy.
	 * @param string[] $chosen   Active term slugs.
	 * @param array    $options  Filter options.
	 * @return string
	 */
	private static function group( $taxonomy, array $chosen, array $options ) {
		$attribute_id = taxonomy_exists( $taxonomy ) ? wc_attribute_taxonomy_id_by_name( $taxonomy ) : 0;
		$terms        = $attribute_id ? get_terms(
			array(
				'taxonomy'   => $taxonomy,
				'hide_empty' => true,
			)
		) : array();
		if ( ! $terms || is_wp_error( $terms ) ) {
			return '';
		}

		$saved  = Attribute_Manager::get( $attribute_id );
		$type   = $saved['type'] ? $saved['type'] : Settings::get( 'default_type' );
		$config = array(
			'type'       => 'select' === $type ? 'label' : $type,
			'shape'      => $saved['shape'] ? $saved['shape'] : Settings::get( 'shape' ),
			'show_label' => 'yes' === $options['labels'],
			'show_name'  => false,
			'style'      => Settings::css_vars( Attribute_Manager::design_fields(), $saved ),
		);

		$counts = self::counts( wp_list_pluck( $terms, 'term_id' ), $taxonomy, $options['query_type'] );
		$items  = array();
		foreach ( $terms as $term ) {
			$selected = in_array( $term->slug, $chosen, true );
			$count    = null === $counts ? null : (int) ( $counts[ $term->term_id ] ?? 0 );
			if ( 0 === $count && ! $selected ) {
				continue;
			}
			$data   = Term_Meta::get( $term->term_id );
			$visual = Swatch_Renderer::visual( $data, $config['type'] );
			$name   = '' !== $data['label'] ? $data['label'] : $term->name;
			$item   = array(
				'value'     => $term->slug,
				'name'      => $name,
				'style'     => Settings::css_vars( Term_Meta::fields(), $data ),
				'tip'       => Settings::on( 'tooltip' ) && 'no' !== $saved['tooltip'] ? ( $data['tooltip'] ? $data['tooltip'] : $name ) : '',
				'tip_image' => '',
				'selected'  => $selected,
				'url'       => self::url( $taxonomy, $selected ? array_diff( $chosen, array( $term->slug ) ) : array_merge( $chosen, array( $term->slug ) ), $options['query_type'] ),
			) + $visual;
			if ( 'yes' === $options['counts'] && null !== $count ) {
				$item['count'] = $count;
				/* translators: 1: option name, 2: number of products. */
				$item['aria'] = sprintf( _n( '%1$s, %2$d product', '%1$s, %2$d products', $count, 'manpreetdev-variation-swatches' ), $name, $count );
			}
			$items[] = $item;
		}
		if ( ! $items ) {
			return '';
		}

		$label = wc_attribute_label( $taxonomy );
		return '<div class="mdvs-filter-group"><div class="mdvs-filter-label">' . esc_html( $label ) . '</div>'
			. Swatch_Renderer::template(
				$items,
				$config,
				array(
					'link'     => '#',
					'selected' => '',
					'limit'    => 0,
				),
				'filter_' . wc_attribute_taxonomy_slug( $taxonomy ),
				$label
			)
			. '</div>';
	}

	/**
	 * Products per term under the active filters, or null when WooCommerce cannot tell.
	 *
	 * @param int[]  $term_ids   Term IDs.
	 * @param string $taxonomy   Taxonomy.
	 * @param string $query_type "and" or "or".
	 * @return array<int,int>|null
	 */
	private static function counts( array $term_ids, $taxonomy, $query_type ) {
		if ( ! class_exists( Filterer::class ) ) {
			return null;
		}
		$add_or_filters = static fn( $query ) => self::or_filters( $query, $taxonomy );
		add_filter( 'woocommerce_get_filtered_term_product_counts_query', $add_or_filters );
		try {
			return wc_get_container()->get( Filterer::class )->get_filtered_term_product_counts( $term_ids, $taxonomy, 'or' === $query_type ? 'or' : 'and' );
		} catch ( \Throwable $e ) {
			Logger::log( 'Filter counts are unavailable: ' . $e->getMessage(), array( 'taxonomy' => $taxonomy ) );
			return null;
		} finally {
			remove_filter( 'woocommerce_get_filtered_term_product_counts_query', $add_or_filters );
		}
	}

	/**
	 * With the attributes lookup table, WooCommerce counts apply the AND filters of other attributes but not their
	 * OR filters, so an option could promise products that a click does not show. Add those OR filters the way the
	 * WooCommerce product query applies them. Without the table, the tax query already holds every filter.
	 *
	 * @param array  $query    SQL parts of the WooCommerce count query.
	 * @param string $taxonomy Taxonomy being counted.
	 * @return array
	 */
	private static function or_filters( $query, $taxonomy ) {
		$filterer = wc_get_container()->get( Filterer::class );
		if ( ! is_array( $query ) || ! $filterer->filtering_via_lookup_table_is_active() ) {
			return $query;
		}
		$table = wc_get_container()->get( \Automattic\WooCommerce\Internal\ProductAttributesLookup\LookupDataStore::class )->get_lookup_table_name();
		// phpcs:ignore WooCommerce.Commenting.CommentHooks -- WooCommerce core filter, used with the same default as WooCommerce.
		$stock = apply_filters( 'woocommerce_product_attributes_filterer_hide_out_of_stock', 'yes' === get_option( 'woocommerce_hide_out_of_stock_items' ) ) ? ' AND in_stock = 1' : '';

		foreach ( WC_Query::get_layered_nav_chosen_attributes() as $other => $data ) {
			if ( $other === $taxonomy || 'or' !== $data['query_type'] ) {
				continue;
			}
			$ids = get_terms(
				array(
					'taxonomy'   => $other,
					'slug'       => $data['terms'],
					'fields'     => 'ids',
					'hide_empty' => false,
				)
			);
			if ( ! is_array( $ids ) || ! $ids ) {
				continue;
			}
			$query['where'] .= " AND product_or_parent_id IN ( SELECT product_or_parent_id FROM ( SELECT product_or_parent_id FROM {$table} WHERE term_id IN (" . implode( ',', array_map( 'absint', $ids ) ) . "){$stock} ) temp )";
		}
		return $query;
	}

	/**
	 * Archive URL with other parameters kept, back on the first page.
	 *
	 * @param string   $attributes Attribute, or comma-separated attributes to clear.
	 * @param string[] $slugs      Active term slugs; none removes the filter.
	 * @param string   $query_type "and" or "or".
	 * @return string
	 */
	private static function url( $attributes, array $slugs = array(), $query_type = 'and' ) {
		$object = get_queried_object();
		$base   = is_product_taxonomy() && $object instanceof \WP_Term ? get_term_link( $object ) : wc_get_page_permalink( 'shop' );
		$params = array_diff_key( array_filter( wc_clean( wp_unslash( $_GET ) ), 'is_scalar' ), array_flip( array( 'paged', 'product-page', '_', 'query' ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public filter links.
		foreach ( array_map( 'trim', explode( ',', $attributes ) ) as $attribute ) {
			$slug = wc_attribute_taxonomy_slug( $attribute );
			unset( $params[ "filter_$slug" ], $params[ "query_type_$slug" ] );
			if ( $slugs ) {
				$params[ "filter_$slug" ] = implode( ',', $slugs );
				if ( 'or' === $query_type ) {
					$params[ "query_type_$slug" ] = 'or';
				}
			}
		}
		return str_replace( '%2C', ',', add_query_arg( array_map( 'rawurlencode', $params ), $base ) );
	}
}
