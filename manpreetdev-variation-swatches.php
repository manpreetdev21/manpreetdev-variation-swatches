<?php
/**
 * Plugin Name:          ManpreetDev Variation Swatches for WooCommerce
 * Plugin URI:           https://github.com/manpreetdev21/manpreetdev-variation-swatches
 * Description:          Color, image, label, radio and image + text swatches for WooCommerce products, shop pages, cart, orders and filters. Every feature is free.
 * Version:              1.0.0
 * Author:               Manpreet Singh
 * License:              GPL-2.0-or-later
 * License URI:          https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:          manpreetdev-variation-swatches
 * Domain Path:          /languages
 * Requires at least:    6.4
 * Requires PHP:         8.0
 * Requires Plugins:     woocommerce
 * WC requires at least: 8.6
 * WC tested up to:      11.3
 *
 * @package ManpreetDev\VariationSwatches
 */

namespace ManpreetDev\VariationSwatches;

defined( 'ABSPATH' ) || exit;

define( 'MDVS_VERSION', '1.0.0' );
define( 'MDVS_FILE', __FILE__ );
define( 'MDVS_PATH', plugin_dir_path( __FILE__ ) );
define( 'MDVS_URL', plugin_dir_url( __FILE__ ) );

// ManpreetDev\VariationSwatches\Term_Meta => class-term-meta.php in one of the code folders.
spl_autoload_register(
	static function ( $class_name ) {
		if ( ! str_starts_with( $class_name, __NAMESPACE__ . '\\' ) ) {
			return;
		}
		$file = 'class-' . strtolower( str_replace( '_', '-', substr( $class_name, strlen( __NAMESPACE__ ) + 1 ) ) ) . '.php';
		foreach ( array( 'includes', 'admin', 'frontend', 'widgets' ) as $dir ) {
			if ( is_readable( MDVS_PATH . $dir . '/' . $file ) ) {
				require_once MDVS_PATH . $dir . '/' . $file;
				return;
			}
		}
	}
);

register_activation_hook( __FILE__, array( Installer::class, 'activate' ) );
register_deactivation_hook( __FILE__, array( Installer::class, 'deactivate' ) );

add_action(
	'before_woocommerce_init',
	static function () {
		if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', MDVS_FILE, true );
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', MDVS_FILE, true );
		}
	}
);

add_action( 'plugins_loaded', array( Plugin::class, 'boot' ) );
