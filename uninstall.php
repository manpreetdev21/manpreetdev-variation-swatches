<?php
/**
 * Uninstall. Keeps settings and designs unless the store owner opted to delete them.
 *
 * @package ManpreetDev\VariationSwatches
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

require_once __DIR__ . '/includes/class-installer.php';

/**
 * Clean the current site.
 */
function mdvs_uninstall_site() {
	$mdvs_settings = (array) get_option( 'mdvs_settings', array() );

	\ManpreetDev\VariationSwatches\Installer::clear_transients();

	if ( 'no' === ( $mdvs_settings['keep_data'] ?? 'yes' ) ) {
		\ManpreetDev\VariationSwatches\Installer::delete_data( true );
		delete_option( 'mdvs_version' );
	}
	delete_option( 'mdvs_cache_salt' );
}

if ( is_multisite() ) {
	foreach ( get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	) as $mdvs_site_id ) {
		switch_to_blog( $mdvs_site_id );
		mdvs_uninstall_site();
		restore_current_blog();
	}
} else {
	mdvs_uninstall_site();
}
