<?php
/**
 * Clean up plugin settings on uninstall.
 *
 * User accounts, their custom field meta, and the roles created by the plugin
 * are KEPT — they are your customer data. Remove the 'wmreg_pending' and
 * 'wholesale_customer' roles manually if you no longer need them.
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_option( 'wmreg_fields' );
delete_option( 'wmreg_settings' );
delete_option( 'wmreg_page_id' );
