<?php
/**
 * Activation, deactivation and uninstall.
 *
 * @package ManpreetDev\VariationSwatches
 */

namespace ManpreetDev\VariationSwatches;

defined( 'ABSPATH' ) || exit;

/**
 * Plugin lifecycle.
 */
final class Installer {

	/**
	 * Store the version. Settings use schema defaults until first saved, so nothing else is written.
	 */
	public static function activate() {
		update_option( 'mdvs_version', MDVS_VERSION, false );
		self::clear_transients();
	}

	/**
	 * Remove generated caches only. Settings stay.
	 */
	public static function deactivate() {
		self::clear_transients();
	}

	/**
	 * Delete every transient this plugin generated.
	 *
	 * @return int Number of removed transients.
	 */
	public static function clear_transients() {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- There is no API to list transients by prefix.
		$names = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s",
				$wpdb->esc_like( '_transient_mdvs_' ) . '%'
			)
		);
		foreach ( $names as $name ) {
			delete_transient( substr( $name, strlen( '_transient_' ) ) );
		}

		// Persistent object caches do not keep transients in the options table; a new salt retires them.
		update_option( 'mdvs_cache_salt', (string) time() . wp_rand( 100, 999 ), true );

		return count( $names );
	}

	/**
	 * Delete everything the plugin stored. Products, variations, attributes and terms are never touched.
	 *
	 * @param bool $designs Also delete attribute, term and product swatch designs.
	 */
	public static function delete_data( $designs ) {
		delete_option( 'mdvs_settings' );

		if ( $designs ) {
			delete_option( 'mdvs_attributes' );
			delete_metadata( 'term', 0, '_mdvs_swatch', '', true );
			delete_metadata( 'post', 0, '_mdvs_product', '', true );
			delete_metadata( 'post', 0, '_mdvs_disabled', '', true );
		}
	}
}
