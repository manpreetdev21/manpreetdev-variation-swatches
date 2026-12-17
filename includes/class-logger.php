<?php
/**
 * Optional debug log, written to WooCommerce > Status > Logs.
 *
 * @package ManpreetDev\VariationSwatches
 */

namespace ManpreetDev\VariationSwatches;

defined( 'ABSPATH' ) || exit;

/**
 * Thin wrapper over the WooCommerce logger.
 */
final class Logger {

	const SOURCE = 'manpreetdev-variation-swatches';

	/**
	 * Messages already logged in this request.
	 *
	 * @var array<string,bool>
	 */
	private static $seen = array();

	/**
	 * Log a message when debug logging is on. Callers must only pass catalog data, never customer data.
	 *
	 * @param string $message Message.
	 * @param array  $context Product, attribute or term identifiers.
	 * @param string $level   WooCommerce log level.
	 */
	public static function log( $message, array $context = array(), $level = 'warning' ) {
		if ( 'yes' !== Settings::get( 'debug_log' ) ) {
			return;
		}
		$line = $message . ( $context ? ' ' . wp_json_encode( $context ) : '' );
		if ( isset( self::$seen[ $line ] ) ) {
			return;
		}
		self::$seen[ $line ] = true;
		wc_get_logger()->log( $level, $line, array( 'source' => self::SOURCE ) );
	}
}
