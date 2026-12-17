<?php
/**
 * Swatches inside the WooCommerce variation form.
 *
 * The native dropdown stays in the form, hidden, and remains the single source of truth.
 *
 * @package ManpreetDev\VariationSwatches
 */

namespace ManpreetDev\VariationSwatches;

use WC_Product;

defined( 'ABSPATH' ) || exit;

/**
 * Product page integration.
 */
final class Product_Page {

	/**
	 * Register hooks.
	 */
	public static function init() {
		add_filter( 'woocommerce_dropdown_variation_attribute_options_html', array( __CLASS__, 'dropdown' ), 30, 2 );
		add_action( 'woocommerce_before_variations_form', array( __CLASS__, 'form_data' ) );
		add_action( 'woocommerce_after_variations_table', array( __CLASS__, 'copy_button' ) );
		add_filter( 'woocommerce_attribute', array( __CLASS__, 'attributes_table' ), 20, 2 );
	}

	/**
	 * Add swatches after a native dropdown.
	 *
	 * @param string $html Dropdown markup.
	 * @param array  $args Dropdown arguments.
	 * @return string
	 */
	public static function dropdown( $html, $args ) {
		$product   = $args['product'] ?? null;
		$attribute = (string) ( $args['attribute'] ?? '' );
		if ( ! $product instanceof WC_Product || '' === $attribute || ! Product_Settings::enabled( $product ) ) {
			return $html;
		}

		$options = $args['options'] ?? array();
		if ( ! $options ) {
			$options = $product->get_variation_attributes()[ $attribute ] ?? array();
		}

		$selected = (string) ( $args['selected'] ?? '' );
		if ( taxonomy_exists( $attribute ) ) {
			$selected = sanitize_title( $selected );
		} elseif ( ! in_array( $selected, $options, true ) ) {
			$match    = array_filter( $options, static fn( $option ) => sanitize_title( $option ) === $selected );
			$selected = $match ? reset( $match ) : '';
		}

		$config   = Product_Settings::resolve( $product, $attribute );
		$swatches = Swatch_Renderer::group(
			$product,
			$attribute,
			$options,
			array(
				'selected' => $selected,
				'limit'    => (int) Settings::get( 'max_visible' ),
			),
			$config
		);
		if ( '' === $swatches && ! $config['hidden'] ) {
			return $html;
		}

		Frontend::enqueue();
		wp_enqueue_script( 'mdvs-product' );

		return sprintf( '<div class="mdvs-field%s%s">%s%s</div>', $config['hidden'] ? ' mdvs-hidden' : '', $swatches ? ' mdvs-has-swatches' : '', $html, $swatches );
	}

	/**
	 * Print the availability matrix inside the form.
	 */
	public static function form_data() {
		global $product;
		if ( $product instanceof WC_Product && $product->is_type( 'variable' ) && Product_Settings::enabled( $product ) ) {
			printf( '<span class="mdvs-matrix" hidden data-matrix="%s"></span>', esc_attr( wp_json_encode( Variation_Handler::matrix( $product, false ) ) ) );
		}
	}

	/**
	 * Copy-link button. The script reveals it once a variation is selected.
	 */
	public static function copy_button() {
		global $product;
		if ( Settings::on( 'copy_url' ) && $product instanceof WC_Product && Product_Settings::enabled( $product ) ) {
			printf(
				'<p class="mdvs-copy" hidden><button type="button" class="mdvs-copy-button button" data-url="%s">%s</button> <span class="mdvs-copy-status" role="status"></span></p>',
				esc_url( $product->get_permalink() ),
				esc_html( Settings::get( 'copy_url_text' ) )
			);
		}
	}

	/**
	 * Swatches in the Additional information table.
	 *
	 * @param string                $html      Attribute values markup.
	 * @param \WC_Product_Attribute $attribute Attribute.
	 * @return string
	 */
	public static function attributes_table( $html, $attribute ) {
		if ( ! Settings::on( 'attributes_table' ) || ! $attribute instanceof \WC_Product_Attribute || ! $attribute->is_taxonomy() ) {
			return $html;
		}
		$type = Attribute_Manager::get( $attribute->get_id() )['type'];
		if ( ! in_array( $type, array( 'color', 'image', 'image_text' ), true ) ) {
			return $html;
		}
		$out = '';
		foreach ( (array) $attribute->get_terms() as $term ) {
			$out .= '<span class="mdvs-info">' . self::chip( Term_Meta::get( $term->term_id ), $type ) . esc_html( $term->name ) . '</span> ';
		}
		if ( '' === $out ) {
			return $html;
		}
		Frontend::enqueue();
		return '<p>' . $out . '</p>';
	}

	/**
	 * Small decorative swatch with inline styles, so it also works in emails. '' when the term has no visual.
	 *
	 * @param array  $data Swatch data.
	 * @param string $type Swatch type.
	 * @return string
	 */
	public static function chip( array $data, $type ) {
		$visual = Swatch_Renderer::visual( $data, $type );
		$style  = 'display:inline-block;width:18px;height:18px;margin:0 5px 0 0;vertical-align:middle;border:1px solid #8b93a1;border-radius:3px;';
		if ( $visual['image'] ) {
			return sprintf( '<img class="mdvs-chip" src="%s" alt="" width="18" height="18" style="%sobject-fit:cover;">', esc_url( $visual['image'] ), esc_attr( $style ) );
		}
		if ( $visual['css'] ) {
			// Email clients without gradient support fall back to the first color.
			$gradient = count( $data['colors'] ) > 1 ? 'background-image:' . $visual['css'] . ';' : '';
			return sprintf( '<span class="mdvs-chip" style="%s"></span>', esc_attr( $style . 'background-color:' . $data['colors'][0] . ';' . $gradient ) );
		}
		return '';
	}
}
