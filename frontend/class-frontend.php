<?php
/**
 * Front-end assets and the settings passed to scripts.
 *
 * @package ManpreetDev\VariationSwatches
 */

namespace ManpreetDev\VariationSwatches;

defined( 'ABSPATH' ) || exit;

/**
 * Asset loader.
 */
final class Frontend {

	/**
	 * Register hooks.
	 */
	public static function init() {
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'register' ), 5 );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'maybe_enqueue' ), 20 );
		add_filter( 'body_class', array( __CLASS__, 'body_class' ) );
	}

	/**
	 * Register scripts and styles. Nothing is printed until something enqueues them.
	 */
	public static function register() {
		wp_register_style( 'mdvs-swatches', MDVS_URL . 'assets/css/swatches.css', array(), MDVS_VERSION );
		wp_add_inline_style( 'mdvs-swatches', self::css() );

		wp_register_script( 'mdvs-swatches', MDVS_URL . 'assets/js/swatches.js', array( 'jquery' ), MDVS_VERSION, true );
		wp_add_inline_script( 'mdvs-swatches', 'var MDVS = ' . wp_json_encode( self::script_data(), JSON_HEX_TAG | JSON_HEX_AMP ) . ';', 'before' );

		wp_register_script( 'mdvs-product', MDVS_URL . 'assets/js/variation-swatches.js', array( 'mdvs-swatches' ), MDVS_VERSION, true );
		wp_register_script( 'mdvs-archive', MDVS_URL . 'assets/js/archive-swatches.js', array( 'mdvs-swatches' ), MDVS_VERSION, true );
		wp_register_script( 'mdvs-filter', MDVS_URL . 'assets/js/filter.js', array( 'mdvs-swatches' ), MDVS_VERSION, true );
	}

	/**
	 * Load assets in the head on pages where swatches are expected. Elsewhere the renderer enqueues them when used.
	 */
	public static function maybe_enqueue() {
		$load = Settings::on( 'enabled' ) && ( is_product() || ( Settings::on( 'archive_enabled' ) && ( is_shop() || is_product_taxonomy() ) ) );
		if ( $load || 'always' === Settings::get( 'asset_loading' ) ) {
			self::enqueue();
			wp_enqueue_script( 'mdvs-product' );
			wp_enqueue_script( 'mdvs-archive' );
		}
		if ( Settings::on( 'enabled' ) && Settings::on( 'quick_view' ) && ( is_shop() || is_product_taxonomy() ) ) {
			wp_enqueue_script( 'mdvs-product' );
			wp_enqueue_script( 'wc-add-to-cart-variation' );
		}
	}

	/**
	 * Enqueue what every swatch needs.
	 */
	public static function enqueue() {
		if ( ! wp_style_is( 'mdvs-swatches', 'registered' ) ) {
			self::register();
		}
		wp_enqueue_style( 'mdvs-swatches' );
		wp_enqueue_script( 'mdvs-swatches' );
	}

	/**
	 * Design settings as custom properties. They only affect elements of this plugin.
	 *
	 * @return string
	 */
	public static function css() {
		$settings = Settings::all();
		$css      = ':root{' . Settings::css_vars( Settings::fields(), $settings ) . '}';
		$mobile   = '';
		foreach ( array(
			'mobile_width'  => 'w',
			'mobile_height' => 'h',
		) as $key => $name ) {
			if ( '' !== $settings[ $key ] ) {
				$mobile .= "--mdvs-{$name}:{$settings[ $key ]}px;";
			}
		}
		return $css . ( $mobile ? "@media (max-width:767px){:root{{$mobile}}}" : '' );
	}

	/**
	 * Data for scripts.
	 *
	 * @return array
	 */
	private static function script_data() {
		return array(
			'ajax'       => \WC_AJAX::get_endpoint( '%%endpoint%%' ),
			'nonce'      => wp_create_nonce( 'mdvs' ),
			'product'    => is_product() ? (int) get_queried_object_id() : 0,
			'deselect'   => Settings::on( 'deselect' ),
			'partial'    => Settings::on( 'partial_image' ),
			'url'        => Settings::on( 'variation_url' ),
			'quickView'  => Settings::on( 'quick_view' ),
			'separator'  => Settings::get( 'name_separator' ),
			'cart'       => Settings::on( 'archive_cart' ),
			'button'     => Settings::get( 'archive_button_text' ),
			'filterArea' => Settings::get( 'filter_selector' ),
			'redirect'   => 'yes' === get_option( 'woocommerce_cart_redirect_after_add' ) ? wc_get_cart_url() : '',
			'cartUrl'    => wc_get_cart_url(),
			'debug'      => Settings::on( 'debug_log' ),
			'effects'    => array(
				'unavailable' => Settings::get( 'unavailable_effect' ),
				'oos'         => Settings::get( 'oos_effect' ),
			),
			'oosClick'   => Settings::on( 'oos_clickable' ) && 'disable' !== Settings::get( 'oos_effect' ),
			'oosLabel'   => Settings::on( 'oos_label' ) ? Settings::get( 'oos_label_text' ) : '',
			'stockText'  => Settings::get( 'stock_text' ),
			'lowText'    => Settings::get( 'low_stock_text' ),
			'tip'        => array(
				'position'  => Settings::get( 'tooltip_position' ),
				'animation' => Settings::get( 'tooltip_animation' ),
				'delay'     => (int) Settings::get( 'tooltip_delay' ),
				'color'     => Settings::on( 'tooltip_color' ),
			),
			'i18n'       => array(
				'unavailable' => __( 'unavailable', 'manpreetdev-variation-swatches' ),
				'oos'         => __( 'out of stock', 'manpreetdev-variation-swatches' ),
				'copied'      => __( 'Link copied', 'manpreetdev-variation-swatches' ),
				'copyFailed'  => __( 'Could not copy. The link is:', 'manpreetdev-variation-swatches' ),
				'noMatch'     => __( 'Sorry, no product matches this selection. Please choose another combination.', 'manpreetdev-variation-swatches' ),
				'error'       => __( 'Something went wrong. Please try again.', 'manpreetdev-variation-swatches' ),
				'viewCart'    => __( 'View cart', 'manpreetdev-variation-swatches' ),
				'updated'     => __( 'Product list updated.', 'manpreetdev-variation-swatches' ),
			),
		);
	}

	/**
	 * Body class for the label layout.
	 *
	 * @param string[] $classes Classes.
	 * @return string[]
	 */
	public static function body_class( $classes ) {
		if ( Settings::on( 'label_above' ) ) {
			$classes[] = 'mdvs-labels-above';
		}
		return $classes;
	}
}
