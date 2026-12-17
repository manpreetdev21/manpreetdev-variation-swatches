<?php
/**
 * Builds swatch markup from resolved settings.
 *
 * @package ManpreetDev\VariationSwatches
 */

namespace ManpreetDev\VariationSwatches;

use WC_Product;
use WP_Term;

defined( 'ABSPATH' ) || exit;

/**
 * Swatch renderer.
 */
final class Swatch_Renderer {

	/**
	 * Markup for one attribute of a product, or '' when it should stay a dropdown.
	 *
	 * @param WC_Product $product   Product.
	 * @param string     $attribute Attribute name.
	 * @param string[]   $options   Option slugs (taxonomies) or raw values (custom attributes).
	 * @param array      $args      context, selected, limit, link (URL that turns swatches into links).
	 * @param array|null $config    Resolved settings, when the caller already has them.
	 * @return string
	 */
	public static function group( WC_Product $product, $attribute, array $options, array $args = array(), $config = null ) {
		$args   = wp_parse_args(
			$args,
			array(
				'context'  => 'product',
				'selected' => '',
				'limit'    => 0,
				'link'     => '',
			)
		);
		$config = $config ?? Product_Settings::resolve( $product, $attribute, $args['context'] );
		if ( 'select' === $config['type'] || ! $options ) {
			return '';
		}

		$items = self::items( $product, $attribute, $options, $config );
		if ( ! $items ) {
			return '';
		}

		$key = 'attribute_' . sanitize_title( $attribute );
		if ( '' !== $args['link'] ) {
			foreach ( $items as &$item ) {
				$item['url'] = add_query_arg( rawurlencode( $key ), rawurlencode( $item['value'] ), $args['link'] );
			}
			unset( $item );
		}

		return self::template( $items, $config, $args, $key, wc_attribute_label( $attribute, $product ) );
	}

	/**
	 * Render swatches through the template.
	 *
	 * @param array[] $items  Swatches.
	 * @param array   $config Resolved settings.
	 * @param array   $args   Render arguments.
	 * @param string  $key    Attribute key.
	 * @param string  $label  Attribute label.
	 * @return string
	 */
	public static function template( array $items, array $config, array $args, $key, $label ) {
		Frontend::enqueue();

		return wc_get_template_html(
			'swatches.php',
			array(
				'items'     => $items,
				'config'    => $config,
				'args'      => $args,
				'key'       => $key,
				'label'     => $label,
				'classes'   => self::classes( $config['type'], $config['shape'] ),
				'limit'     => $args['limit'] > 0 && count( $items ) > $args['limit'] ? (int) $args['limit'] : 0,
				'more_text' => str_replace( '{count}', number_format_i18n( count( $items ) - $args['limit'] ), Settings::get( 'archive_more_text' ) ),
			),
			'',
			MDVS_PATH . 'frontend/templates/'
		);
	}

	/**
	 * Group classes. The admin preview applies the same ones.
	 *
	 * @param string $type  Swatch type.
	 * @param string $shape Shape.
	 * @return string
	 */
	public static function classes( $type, $shape ) {
		$classes = array(
			'mdvs-group',
			'mdvs-type-' . str_replace( '_', '-', $type ),
			'mdvs-shape-' . $shape,
			'mdvs-layout-' . Settings::get( 'layout' ),
			'mdvs-hover-' . Settings::get( 'hover_effect' ),
		);
		foreach ( array(
			'selected_check' => 'mdvs-check',
			'radio_frame'    => 'mdvs-frame',
			'uppercase'      => 'mdvs-upper',
		) as $setting => $class_name ) {
			if ( Settings::on( $setting ) ) {
				$classes[] = $class_name;
			}
		}
		return implode( ' ', $classes );
	}

	/**
	 * Swatches of an attribute in display order.
	 *
	 * @param WC_Product $product   Product.
	 * @param string     $attribute Attribute name.
	 * @param string[]   $options   Options.
	 * @param array      $config    Resolved settings.
	 * @return array[]
	 */
	private static function items( WC_Product $product, $attribute, array $options, array $config ) {
		$items = array();
		if ( taxonomy_exists( $attribute ) ) {
			foreach ( wc_get_product_terms( $product->get_id(), $attribute, array( 'fields' => 'all' ) ) as $term ) {
				if ( in_array( $term->slug, $options, true ) ) {
					$items[] = self::item( $term->slug, $term, $attribute, $product, $config );
				}
			}
		} else {
			foreach ( $options as $option ) {
				$items[] = self::item( $option, null, $attribute, $product, $config );
			}
		}

		// Options without a position keep their attribute order after the positioned ones (usort is stable).
		usort( $items, static fn( $a, $b ) => $a['order'] <=> $b['order'] );

		/**
		 * Filters the swatches of an attribute before they are rendered.
		 *
		 * @since 1.0.0
		 * @param array[]    $items     Swatches.
		 * @param WC_Product $product   Product.
		 * @param string     $attribute Attribute name.
		 * @param array      $config    Resolved settings.
		 */
		return apply_filters( 'mdvs_swatches', $items, $product, $attribute, $config );
	}

	/**
	 * One swatch.
	 *
	 * @param string       $value     Option value.
	 * @param WP_Term|null $term      Term, for global attributes.
	 * @param string       $attribute Attribute name.
	 * @param WC_Product   $product   Product.
	 * @param array        $config    Resolved settings.
	 * @return array
	 */
	private static function item( $value, $term, $attribute, WC_Product $product, array $config ) {
		$data   = self::data( $value, $term, $config );
		$name   = $term ? $term->name : $value;
		$name   = apply_filters( 'woocommerce_variation_option_name', $name, $term, $attribute, $product ); // phpcs:ignore WooCommerce.Commenting.CommentHooks, WordPress.NamingConventions.PrefixAllGlobals -- WooCommerce core filter.
		$name   = '' !== $data['label'] ? $data['label'] : wp_strip_all_tags( $name );
		$visual = self::visual( $data, $config['type'], $config['image_size'] );

		if ( ! $visual['css'] && ! $visual['image'] && in_array( $config['type'], array( 'color', 'image' ), true ) ) {
			Logger::log(
				'Option has no color or image and is shown as text.',
				array(
					'attribute' => $attribute,
					'option'    => $value,
				),
				'notice'
			);
		}

		return array(
			'value'     => $value,
			'name'      => $name,
			'css'       => $visual['css'],
			'image'     => $visual['image'],
			'style'     => Settings::css_vars( Term_Meta::fields(), $data ),
			'order'     => (int) ( $data['order'] ?? PHP_INT_MAX ),
			'tip'       => $config['tooltip'] ? ( '' !== $data['tooltip'] ? $data['tooltip'] : $name ) : '',
			'tip_image' => $config['tooltip'] ? self::tooltip_image( $data, $visual ) : '',
			'url'       => '',
		);
	}

	/**
	 * Design of an option: the term, overridden by the product.
	 *
	 * @param string       $value  Option value.
	 * @param WP_Term|null $term   Term, for global attributes.
	 * @param array        $config Resolved settings.
	 * @return array<string,mixed>
	 */
	public static function data( $value, $term, array $config ) {
		$own  = $config['terms'][ $value ] ?? array();
		$data = array_merge( $term ? Term_Meta::get( $term->term_id ) : Term_Meta::blank(), $own );
		if ( ! empty( $own['colors'] ) ) {
			// Product colors come with their own blend; the one of the term belongs to the term colors.
			$blend = array_flip( array( 'blend', 'angle' ) );
			$data  = array_merge( $data, array_intersect_key( Term_Meta::blank(), $blend ), array_intersect_key( $own, $blend ) );
		}
		return $data;
	}

	/**
	 * Color or image of a swatch, whichever the type asks for first.
	 *
	 * @param array  $data Swatch data.
	 * @param string $type Swatch type.
	 * @param string $size Image size.
	 * @return array{css:string,image:string}
	 */
	public static function visual( array $data, $type, $size = 'thumbnail' ) {
		$css   = self::background( $data['colors'], $data['blend'], (int) $data['angle'] );
		$image = $data['image'] ? (string) wp_get_attachment_image_url( $data['image'], $size ) : '';
		if ( $css && $image ) {
			if ( 'color' === $type ) {
				$image = '';
			} else {
				$css = '';
			}
		}
		return array(
			'css'   => $css,
			'image' => $image,
		);
	}

	/**
	 * CSS background for one or more colors. Input is already validated as hex.
	 *
	 * @param string[] $colors Hex colors.
	 * @param string   $blend  "split" or "gradient".
	 * @param int      $angle  Angle in degrees.
	 * @return string
	 */
	public static function background( array $colors, $blend, $angle ) {
		$count = count( $colors );
		if ( $count < 2 ) {
			return $colors[0] ?? '';
		}
		if ( 'gradient' !== $blend ) {
			foreach ( $colors as $i => $color ) {
				$colors[ $i ] = sprintf( '%s %s%% %s%%', $color, round( 100 * $i / $count, 2 ), round( 100 * ( $i + 1 ) / $count, 2 ) );
			}
		}
		return sprintf( 'linear-gradient(%ddeg, %s)', $angle, implode( ', ', $colors ) );
	}

	/**
	 * Tooltip image URL: the dedicated one, else the swatch image when enlarging is on.
	 *
	 * @param array $data   Swatch data.
	 * @param array $visual Swatch visual.
	 * @return string
	 */
	private static function tooltip_image( array $data, array $visual ) {
		$id = $data['tooltip_image'];
		if ( ! $id && $visual['image'] && Settings::on( 'tooltip_image' ) ) {
			$id = $data['image'];
		}
		return $id ? (string) wp_get_attachment_image_url( $id, 'medium' ) : '';
	}
}
