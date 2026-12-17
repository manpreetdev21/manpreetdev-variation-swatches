<?php
/**
 * Small swatches next to purchased variations. Display filters only; cart and order data stay untouched.
 *
 * @package ManpreetDev\VariationSwatches
 */

namespace ManpreetDev\VariationSwatches;

use WC_Order_Item_Product;
use WC_Product;

defined( 'ABSPATH' ) || exit;

/**
 * Cart, checkout, order and email display.
 */
final class Cart_Integration {

	/**
	 * Where an order item name is being printed: "order", "email" or ''.
	 *
	 * @var string
	 */
	private static $order_context = '';

	/**
	 * Whether the classic mini cart is being printed.
	 *
	 * @var bool
	 */
	private static $mini_cart = false;

	/**
	 * Register hooks.
	 */
	public static function init() {
		add_filter( 'woocommerce_cart_item_name', array( __CLASS__, 'cart_item' ), 20, 2 );
		add_action(
			'woocommerce_before_mini_cart',
			static function () {
				self::$mini_cart = true;
			}
		);
		add_action(
			'woocommerce_after_mini_cart',
			static function () {
				self::$mini_cart = false;
			}
		);

		add_filter( 'woocommerce_order_item_name', array( __CLASS__, 'order_item' ), 20, 2 );
		add_action(
			'woocommerce_order_details_before_order_table_items',
			static function () {
				self::$order_context = 'order';
			}
		);
		add_action(
			'woocommerce_order_details_after_order_table_items',
			static function () {
				self::$order_context = '';
			}
		);
		add_filter( 'render_block_data', array( __CLASS__, 'order_block' ) );
		add_action( 'woocommerce_email_before_order_table', array( __CLASS__, 'email_start' ), 10, 3 );
		add_action(
			'woocommerce_email_after_order_table',
			static function () {
				self::$order_context = '';
			}
		);

		add_filter( 'safe_style_css', array( __CLASS__, 'email_styles' ) );

		add_action( 'woocommerce_blocks_loaded', array( __CLASS__, 'store_api' ) );
		if ( did_action( 'woocommerce_blocks_loaded' ) ) {
			self::store_api();
		}
		add_action( 'woocommerce_blocks_enqueue_cart_block_scripts_before', array( __CLASS__, 'block_script' ) );
		add_action( 'woocommerce_blocks_enqueue_checkout_block_scripts_before', array( __CLASS__, 'block_script' ) );
	}

	/**
	 * HTML emails only: plain-text emails would print the markup.
	 *
	 * @param \WC_Order $order         Order.
	 * @param bool      $sent_to_admin Admin email.
	 * @param bool      $plain_text    Plain text.
	 */
	public static function email_start( $order, $sent_to_admin = false, $plain_text = false ) {
		self::$order_context = $plain_text ? '' : 'email';
	}

	/**
	 * Older WordPress versions strip "display" from inline styles. Emails have no stylesheet to make up for it.
	 *
	 * @param string[] $styles Allowed CSS properties.
	 * @return string[]
	 */
	public static function email_styles( $styles ) {
		return 'email' === self::$order_context ? array_merge( $styles, array( 'display', 'white-space' ) ) : $styles;
	}

	/**
	 * The order confirmation block has no action around its items, so watch for the block itself.
	 *
	 * @param array $block Parsed block.
	 * @return array
	 */
	public static function order_block( $block ) {
		if ( 'woocommerce/order-confirmation-totals' === ( $block['blockName'] ?? '' ) ) {
			self::$order_context = 'order';
		}
		return $block;
	}

	/**
	 * Classic cart, mini cart and checkout.
	 *
	 * @param string $name      Item name markup.
	 * @param array  $cart_item Cart item.
	 * @return string
	 */
	public static function cart_item( $name, $cart_item ) {
		if ( self::$mini_cart ) {
			$setting = 'show_mini_cart';
		} else {
			$setting = is_checkout() ? 'show_checkout' : 'show_cart';
		}
		if ( ! Settings::on( $setting ) || empty( $cart_item['variation'] ) || ! ( $cart_item['data'] ?? null ) instanceof WC_Product ) {
			return $name;
		}
		return self::append( $name, self::visuals( $cart_item['product_id'], $cart_item['variation'] ) );
	}

	/**
	 * Order details and emails.
	 *
	 * @param string $name Item name markup.
	 * @param mixed  $item Order item.
	 * @return string
	 */
	public static function order_item( $name, $item ) {
		if ( ! self::$order_context || ! $item instanceof WC_Order_Item_Product || ! $item->get_variation_id() || ! Settings::on( 'show_' . self::$order_context ) ) {
			return $name;
		}
		$variation = array();
		foreach ( $item->get_meta_data() as $meta ) {
			if ( is_string( $meta->value ) && ! str_starts_with( (string) $meta->key, '_' ) ) {
				$variation[ $meta->key ] = $meta->value;
			}
		}
		return self::append( $name, self::visuals( $item->get_product_id(), $variation ) );
	}

	/**
	 * Add chips after a name.
	 *
	 * @param string $name  Name markup.
	 * @param array  $chips Visuals.
	 * @return string
	 */
	private static function append( $name, array $chips ) {
		$html = implode( '', array_column( $chips, 'html' ) );
		return '' === $html ? $name : $name . ' <span class="mdvs-chips" style="white-space:nowrap;">' . $html . '</span>';
	}

	/**
	 * Visual representation of chosen attributes. Attributes shown as text have none.
	 *
	 * @param int   $product_id Parent product ID.
	 * @param array $variation  Attribute (with or without "attribute_" prefix) => value.
	 * @return array[]
	 */
	private static function visuals( $product_id, array $variation ) {
		$product = wc_get_product( $product_id );
		if ( ! $product || ! Product_Settings::enabled( $product ) ) {
			return array();
		}
		$visuals = array();
		foreach ( $variation as $key => $value ) {
			$attribute = preg_replace( '/^attribute_/', '', (string) $key );
			$value     = (string) $value;
			$config    = Product_Settings::resolve( $product, $attribute );
			if ( '' === $value || ! in_array( $config['type'], array( 'color', 'image', 'image_text' ), true ) ) {
				continue;
			}
			$term = taxonomy_exists( $attribute ) ? get_term_by( 'slug', $value, $attribute ) : null;
			$data = Swatch_Renderer::data( $value, $term ? $term : null, $config );
			$html = Product_Page::chip( $data, $config['type'] );
			if ( '' !== $html ) {
				$visuals[] = array(
					'html'  => $html,
					'label' => wc_attribute_label( $attribute, $product ),
				) + Swatch_Renderer::visual( $data, $config['type'] );
			}
		}
		return $visuals;
	}

	/**
	 * Give the cart and checkout blocks the visuals of each item.
	 */
	public static function store_api() {
		if ( ! function_exists( 'woocommerce_store_api_register_endpoint_data' ) ) {
			return;
		}
		woocommerce_store_api_register_endpoint_data(
			array(
				'endpoint'        => 'cart-item',
				'namespace'       => 'mdvs',
				'schema_type'     => ARRAY_A,
				'data_callback'   => array( __CLASS__, 'store_api_data' ),
				'schema_callback' => static fn() => array(
					'visuals' => array(
						'description' => 'Swatch visuals of the chosen attributes.',
						'type'        => 'array',
						'readonly'    => true,
					),
				),
			)
		);
	}

	/**
	 * Store API data of one cart item.
	 *
	 * @param array $cart_item Cart item.
	 * @return array
	 */
	public static function store_api_data( $cart_item ) {
		$visuals = empty( $cart_item['variation'] ) ? array() : self::visuals( $cart_item['product_id'], $cart_item['variation'] );
		return array( 'visuals' => array_map( static fn( $visual ) => array_diff_key( $visual, array( 'html' => 1 ) ), $visuals ) );
	}

	/**
	 * Script for the cart and checkout blocks. Loads before them, because lines drawn earlier would miss the filter.
	 */
	public static function block_script() {
		wp_enqueue_script( 'mdvs-blocks-cart', MDVS_URL . 'assets/js/blocks-cart.js', array( 'wc-blocks-checkout' ), MDVS_VERSION, true );
		wp_localize_script(
			'mdvs-blocks-cart',
			'MDVS_CART',
			array(
				'cart'    => Settings::get( 'show_cart' ),
				'summary' => Settings::get( 'show_checkout' ),
			)
		);
	}
}
