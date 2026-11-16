<?php
/**
 * Clean up plugin settings on uninstall.
 *
 * User accounts, their custom field meta, and the roles created by the plugin
 * are KEPT — they are your customer data. Remove the 'wmreg_pending' and
 * 'wholesale_customer' roles manually if you no longer need them.
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

// The Pro plugin and the B2B Managers Suite read these same options
// and meta. While either is installed (active or not), keep them so
// removing the free plugin never wipes the Pro or suite setup.
if ( ! function_exists( 'get_plugins' ) ) {
	require_once ABSPATH . 'wp-admin/includes/plugin.php';
}

foreach ( array_keys( get_plugins() ) as $wmgrs_installed ) {
	if ( in_array( basename( $wmgrs_installed ), array( 'wmreg-b2b-registration-pro.php', 'b2b-by-woomanagers.php' ), true ) ) {
		return;
	}
}

delete_option( 'wmreg_fields' );
delete_option( 'wmreg_settings' );
delete_option( 'wmreg_page_id' );
