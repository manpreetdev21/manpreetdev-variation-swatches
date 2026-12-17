<?php
/**
 * Wires the modules together.
 *
 * @package ManpreetDev\VariationSwatches
 */

namespace ManpreetDev\VariationSwatches;

defined( 'ABSPATH' ) || exit;

/**
 * Plugin bootstrap.
 */
final class Plugin {

	const MIN_WC = '8.6';

	/**
	 * Register every module, or explain why the plugin cannot run.
	 */
	public static function boot() {
		if ( ! defined( 'WC_VERSION' ) || version_compare( WC_VERSION, self::MIN_WC, '<' ) ) {
			add_action( 'admin_notices', array( __CLASS__, 'woocommerce_notice' ) );
			return;
		}

		Attribute_Manager::init();
		Variation_Handler::init();
		Frontend::init();
		Product_Page::init();
		Archive::init();
		Cart_Integration::init();
		Product_Filter::init();
		Shortcodes::init();
		Ajax_Handler::init();

		if ( is_admin() ) {
			Admin::init();
			Attribute_Admin::init();
			Product_Admin::init();
		}

		/**
		 * Fires once all swatch modules are registered.
		 *
		 * @since 1.0.0
		 */
		do_action( 'mdvs_loaded' );
	}

	/**
	 * Missing or outdated WooCommerce notice.
	 */
	public static function woocommerce_notice() {
		if ( ! current_user_can( 'activate_plugins' ) ) {
			return;
		}
		printf(
			'<div class="notice notice-error"><p>%s</p></div>',
			esc_html(
				sprintf(
					/* translators: %s: minimum WooCommerce version. */
					__( 'ManpreetDev Variation Swatches needs WooCommerce %s or newer to be active.', 'manpreetdev-variation-swatches' ),
					self::MIN_WC
				)
			)
		);
	}

	/**
	 * Names of other active swatch plugins that replace the same dropdowns.
	 *
	 * @return string[]
	 */
	public static function conflicts() {
		$known = array(
			'woo-variation-swatches/woo-variation-swatches.php' => 'Variation Swatches for WooCommerce',
			'variation-swatches-for-woocommerce/variation-swatches-for-woocommerce.php' => 'Variation Swatches for WooCommerce (ThemeAlien)',
			'woo-product-variation-swatches/woo-product-variation-swatches.php' => 'Variation Swatches for WooCommerce (RadiusTheme)',
			'variation-swatches-woo/variation-swatches-woo.php' => 'Variation Swatches for WooCommerce (CartFlows)',
		);
		return array_values( array_intersect_key( $known, array_flip( (array) get_option( 'active_plugins', array() ) ) ) );
	}
}
