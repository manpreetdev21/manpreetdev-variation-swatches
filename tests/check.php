<?php
/**
 * Self-check. Reads only; safe on a live store.
 *
 * Run: wp eval-file wp-content/plugins/manpreetdev-variation-swatches/tests/check.php
 *
 * @package ManpreetDev\VariationSwatches
 */

namespace ManpreetDev\VariationSwatches;

defined( 'ABSPATH' ) || exit;

if ( ! defined( 'WP_CLI' ) ) {
	return;
}

$mdvs_checks = 0;
$mdvs_check  = static function ( $passed, $message ) use ( &$mdvs_checks ) {
	if ( ! $passed ) {
		\WP_CLI::error( "Failed: $message" );
	}
	++$mdvs_checks;
};

// Input validation.
$mdvs_term = Term_Meta::sanitize(
	array(
		'colors' => array( '#c81e28', 'red;}body{display:none', '<script>' ),
		'label'  => '<b>Navy</b>',
		'image'  => '999999999',
	)
);
$mdvs_check( array( '#c81e28' ) === $mdvs_term['colors'], 'only HEX colors are kept' );
$mdvs_check( 'Navy' === $mdvs_term['label'], 'markup is removed from labels' );
$mdvs_check( empty( $mdvs_term['image'] ), 'unknown images are refused' );

$mdvs_product = Product_Settings::sanitize(
	array(
		'shape'      => '"><script>',
		'attributes' => array(
			array(
				'name' => 'pa_color',
				'type' => 'nonsense',
			),
		),
	)
);
$mdvs_check( array() === $mdvs_product, 'invalid product settings are dropped' );

// The availability data must lead to the same variation as WooCommerce itself.
$mdvs_store = \WC_Data_Store::load( 'product' );
foreach ( wc_get_products(
	array(
		'type'  => 'variable',
		'limit' => 20,
	)
) as $mdvs_item ) {
	$mdvs_matrix = Variation_Handler::matrix( $mdvs_item, false );
	foreach ( array_slice( $mdvs_matrix['r'] ?? array(), 0, 50 ) as $mdvs_row ) {
		if ( in_array( '', $mdvs_row[1], true ) ) {
			continue; // "Any" values need a concrete choice.
		}
		$mdvs_chosen = array_combine( $mdvs_matrix['a'], $mdvs_row[1] );
		$mdvs_native = (int) $mdvs_store->find_matching_product_variation( $mdvs_item, $mdvs_chosen );
		$mdvs_check( (int) Variation_Handler::find( $mdvs_item, $mdvs_chosen )[0] === $mdvs_native, "variation {$mdvs_row[0]} matches WooCommerce" );
	}
	$mdvs_check( ! Variation_Handler::find( $mdvs_item, array_fill_keys( $mdvs_matrix['a'] ?? array( 'x' ), "x' OR 1=1" ) )[0], 'unknown values find nothing' );
}

\WP_CLI::success( "$mdvs_checks checks passed." );
