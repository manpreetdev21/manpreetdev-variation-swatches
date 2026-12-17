<?php
/**
 * Swatches in product lists.
 *
 * @package ManpreetDev\VariationSwatches
 */

namespace ManpreetDev\VariationSwatches;

use WC_Product;

defined( 'ABSPATH' ) || exit;

/**
 * Archive integration.
 */
final class Archive {

	/**
	 * Register hooks. Both positions sit outside the product link, which closes at priority 5.
	 */
	public static function init() {
		add_action( 'woocommerce_after_shop_loop_item', array( __CLASS__, 'before_button' ), 7 );
		add_action( 'woocommerce_after_shop_loop_item', array( __CLASS__, 'after_button' ), 15 );
		add_filter( 'render_block_woocommerce/product-button', array( __CLASS__, 'block_button' ), 10, 3 );
	}

	/**
	 * Loop position before the button.
	 */
	public static function before_button() {
		self::loop( 'before_button' );
	}

	/**
	 * Loop position after the button.
	 */
	public static function after_button() {
		self::loop( 'after_button' );
	}

	/**
	 * Output swatches in a classic product loop.
	 *
	 * @param string $position Current position.
	 */
	private static function loop( $position ) {
		global $product;
		if ( doing_filter( 'render_block' ) ) {
			return; // WooCommerce repeats the classic hooks inside block templates, where block_button() does the work.
		}
		if ( Settings::get( 'archive_position' ) === $position && $product instanceof WC_Product && self::allowed( (string) wc_get_loop_prop( 'name' ), (bool) wc_get_loop_prop( 'is_shortcode' ) ) ) {
			echo self::render( $product ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built from escaped templates.
		}
	}

	/**
	 * Output swatches next to the button of product blocks (block themes).
	 *
	 * @param string    $html     Block markup.
	 * @param array     $block    Parsed block.
	 * @param \WP_Block $instance Block instance.
	 * @return string
	 */
	public static function block_button( $html, $block, $instance ) {
		$position   = Settings::get( 'archive_position' );
		$product    = wc_get_product( (int) ( $instance->context['postId'] ?? 0 ) );
		$collection = (string) ( $instance->context['collection'] ?? '' );
		$names      = array(
			'woocommerce/product-collection/related'     => 'related',
			'woocommerce/product-collection/upsells'     => 'up-sells',
			'woocommerce/product-collection/cross-sells' => 'cross-sells',
		);
		if ( 'manual' === $position || ! $product || ( is_product() && (int) get_queried_object_id() === $product->get_id() ) || ! self::allowed( $names[ $collection ] ?? '', false ) ) {
			return $html;
		}
		$swatches = self::render( $product );
		return 'before_button' === $position ? $swatches . $html : $html . $swatches;
	}

	/**
	 * Whether the current list may show swatches.
	 *
	 * @param string $name         Loop name.
	 * @param bool   $is_shortcode Shortcode loop.
	 * @return bool
	 */
	private static function allowed( $name, $is_shortcode ) {
		if ( ! Settings::on( 'archive_enabled' ) ) {
			return false;
		}
		if ( in_array( $name, array( 'related', 'up-sells', 'cross-sells' ), true ) ) {
			$context = $name;
		} else {
			$context = ! $is_shortcode && ( is_shop() || is_product_taxonomy() ) ? 'shop' : 'other';
		}
		return in_array( $context, (array) Settings::get( 'archive_contexts' ), true );
	}

	/**
	 * Swatches of one product for lists.
	 *
	 * @param WC_Product $product Product.
	 * @return string
	 */
	public static function render( WC_Product $product ) {
		if ( ! $product->is_type( 'variable' ) || ! Product_Settings::enabled( $product ) ) {
			return '';
		}

		$only   = (array) Settings::get( 'archive_attributes' );
		$select = Settings::on( 'archive_select' );
		$link   = $product->get_permalink();
		$groups = '';
		foreach ( $product->get_variation_attributes() as $attribute => $options ) {
			if ( $only && ! in_array( $attribute, $only, true ) ) {
				continue;
			}
			$config = Product_Settings::resolve( $product, $attribute, 'archive' );
			if ( $config['hidden'] ) {
				continue;
			}
			$groups .= Swatch_Renderer::group(
				$product,
				$attribute,
				array_values( array_filter( $options, static fn( $option ) => '' !== $option ) ),
				array(
					'context'  => 'archive',
					'limit'    => (int) Settings::get( 'archive_max' ),
					'link'     => $select ? '' : $link,
					'more_url' => 'link' === Settings::get( 'archive_more' ) ? $link : '',
				),
				$config
			);
		}
		if ( '' === $groups ) {
			return '';
		}

		wp_enqueue_script( 'mdvs-archive' );

		return sprintf(
			'<div class="mdvs-archive" style="--mdvs-align:%1$s" data-product="%2$d" data-link="%3$s" data-matrix="%4$s">%5$s%6$s</div>',
			esc_attr( Settings::get( 'archive_align' ) ),
			$product->get_id(),
			esc_url( $link ),
			esc_attr( wp_json_encode( Variation_Handler::matrix( $product, true ) ) ),
			$groups,
			$select ? sprintf(
				'<div class="mdvs-archive-info"><span class="mdvs-archive-names"></span> <button type="button" class="mdvs-clear" hidden>%s</button></div><div class="mdvs-archive-message" role="status"></div>',
				esc_html__( 'Clear', 'manpreetdev-variation-swatches' )
			) : ''
		);
	}
}
