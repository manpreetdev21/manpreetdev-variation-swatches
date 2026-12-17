<?php
/**
 * AJAX add to cart for product lists.
 *
 * Variation details come from the WooCommerce get_variation endpoint; only adding a variation with
 * "any" attributes needs an endpoint of its own.
 *
 * @package ManpreetDev\VariationSwatches
 */

namespace ManpreetDev\VariationSwatches;

defined( 'ABSPATH' ) || exit;

/**
 * AJAX endpoints.
 */
final class Ajax_Handler {

	/**
	 * Register hooks.
	 */
	public static function init() {
		add_action( 'wc_ajax_mdvs_add_to_cart', array( __CLASS__, 'add_to_cart' ) );
	}

	/**
	 * Add the variation that matches the posted attributes.
	 */
	public static function add_to_cart() {
		if ( ! check_ajax_referer( 'mdvs', 'nonce', false ) ) {
			// Page caches serve old nonces. The caller may retry once with this one; other sites cannot read the response.
			wp_send_json_error( array( 'nonce' => wp_create_nonce( 'mdvs' ) ), 403 );
		}

		$product_id = isset( $_POST['product_id'] ) ? absint( wp_unslash( $_POST['product_id'] ) ) : 0;
		$quantity   = isset( $_POST['quantity'] ) ? wc_stock_amount( sanitize_text_field( wp_unslash( $_POST['quantity'] ) ) ) : 1;
		$attributes = isset( $_POST['attributes'] ) && is_array( $_POST['attributes'] ) ? wp_unslash( $_POST['attributes'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Each value must equal a known option, see Variation_Handler::find().
		$product    = wc_get_product( $product_id );

		if ( ! $product || ! $product->is_type( 'variable' ) || ! is_post_publicly_viewable( $product_id ) || post_password_required( $product_id ) || $quantity <= 0 ) {
			self::fail( 'Add to cart request for a product that cannot be bought.', $product_id );
		}

		list( $variation_id, $attributes ) = Variation_Handler::find( $product, $attributes );

		$variation = $variation_id ? wc_get_product( $variation_id ) : null;
		if ( ! $variation ) {
			self::fail( 'No variation matches the posted attributes.', $product_id, __( 'Sorry, no product matches this selection. Please choose another combination.', 'manpreetdev-variation-swatches' ) );
		}
		if ( ! $variation->is_purchasable() || ! $variation->is_in_stock() ) {
			self::fail( 'Variation is out of stock or not purchasable.', $product_id, __( 'Sorry, this option is out of stock.', 'manpreetdev-variation-swatches' ) );
		}

		// phpcs:disable WooCommerce.Commenting.CommentHooks, WordPress.NamingConventions.PrefixAllGlobals -- WooCommerce core hooks.
		$passed = apply_filters( 'woocommerce_add_to_cart_validation', true, $product_id, $quantity, $variation_id, $attributes );
		if ( ! $passed || false === WC()->cart->add_to_cart( $product_id, $quantity, $variation_id, $attributes ) ) {
			$errors = wp_list_pluck( wc_get_notices( 'error' ), 'notice' );
			wc_clear_notices();
			self::fail( 'WooCommerce refused the cart item.', $product_id, wp_strip_all_tags( implode( ' ', $errors ) ) );
		}

		do_action( 'woocommerce_ajax_added_to_cart', $product_id );
		// phpcs:enable

		if ( 'yes' === get_option( 'woocommerce_cart_redirect_after_add' ) ) {
			wc_add_to_cart_message( array( $product_id => $quantity ), true );
		}
		\WC_AJAX::get_refreshed_fragments();
	}

	/**
	 * Send an error and log its cause.
	 *
	 * @param string $reason     Log message.
	 * @param int    $product_id Product ID.
	 * @param string $message    Customer message.
	 */
	private static function fail( $reason, $product_id, $message = '' ) {
		Logger::log( $reason, array( 'product_id' => $product_id ), 'error' );
		wp_send_json_error( array( 'message' => $message ? $message : __( 'Something went wrong. Please try again.', 'manpreetdev-variation-swatches' ) ) );
	}
}
