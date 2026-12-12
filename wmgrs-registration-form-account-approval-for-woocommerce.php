<?php
/**
 * Plugin Name: Registration Form & Account Approval for WooCommerce by B2B Managers
 * Plugin URI: https://b2bmanagers.com/extensions/b2b-registration-approval-for-woocommerce/
 * Description: A WooCommerce registration form with custom fields (company, tax number, file uploads) and manual account approval. New customers can't log in until you approve them and assign their role — ideal for B2B and wholesale stores.
 * Version: 1.0.2
 * Requires at least: 5.6
 * Requires PHP: 7.4
 * Requires Plugins: woocommerce
 * WC requires at least: 4.0
 * WC tested up to: 11.2
 * Author: B2B Managers
 * Author URI: https://b2bmanagers.com/
 * License: GPL-2.0+
 * License URI: https://www.gnu.org/licenses/gpl-2.0.txt
 * Text Domain: wmgrs-registration-form-account-approval-for-woocommerce
 * Domain Path: /languages/
 */

defined( 'ABSPATH' ) || exit;

if ( ! defined( 'WMREG_VERSION' ) ) {
	define( 'WMREG_VERSION', '1.0.2' );
}

if ( ! defined( 'WMREG_URL' ) ) {
	define( 'WMREG_URL', plugin_dir_url( __FILE__ ) );
}

if ( ! defined( 'WMREG_PLUGIN_DIR' ) ) {
	define( 'WMREG_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
}

/**
 * Declare HPOS compatibility (we don't touch order storage).
 */
add_action( 'before_woocommerce_init', function () {
	if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', __FILE__, true );
	}
} );

add_action( 'plugins_loaded', function () {

	if ( ! class_exists( 'WooCommerce' ) ) {
		add_action( 'admin_notices', function () {
			echo '<div class="notice notice-error"><p>';
			esc_html_e( 'Registration Form & Account Approval for WooCommerce requires WooCommerce to be installed and active.', 'wmgrs-registration-form-account-approval-for-woocommerce' );
			echo '</p></div>';
		} );
		return;
	}

	// B2B Registration Pro ships the same features and reads the same
	// settings. Stand down while it is active so nothing runs twice.
	if ( defined( 'WMREG_PRO_VERSION' ) ) {
		return;
	}

	include_once WMREG_PLUGIN_DIR . 'includes/class-wmreg-fields.php';
	include_once WMREG_PLUGIN_DIR . 'includes/class-wmreg-approvals.php';
	include_once WMREG_PLUGIN_DIR . 'includes/class-wmreg-frontend.php';

	new WMREG_Approvals();
	new WMREG_Frontend();

	if ( is_admin() ) {
		include_once WMREG_PLUGIN_DIR . 'includes/class-wmreg-admin.php';
		new WMREG_Admin();
	}
}, 20 );

/**
 * Activation: roles, registration page, seed default fields.
 */
register_activation_hook( __FILE__, function () {

	// Role for accounts awaiting approval — no capabilities at all.
	add_role( 'wmreg_pending', __( 'Pending Approval (B2B)', 'wmgrs-registration-form-account-approval-for-woocommerce' ), array() );

	// A wholesale role you can assign on approval and target with the
	// B2B Managers pricing plugins. Same capability as "Customer".
	add_role( 'wholesale_customer', __( 'Wholesale Customer', 'wmgrs-registration-form-account-approval-for-woocommerce' ), array( 'read' => true ) );

	// Registration page.
	$page_id = (int) get_option( 'wmreg_page_id' );

	if ( ! $page_id || ! get_post( $page_id ) ) {
		$page_id = wp_insert_post( array(
			'post_title'   => __( 'B2B Registration', 'wmgrs-registration-form-account-approval-for-woocommerce' ),
			'post_content' => '[wmreg_registration]',
			'post_status'  => 'publish',
			'post_type'    => 'page',
		) );

		if ( $page_id && ! is_wp_error( $page_id ) ) {
			update_option( 'wmreg_page_id', $page_id, false );
		}
	}

	// Seed default fields on first activation.
	if ( ! get_option( 'wmreg_fields' ) ) {
		update_option( 'wmreg_fields', array(
			'field_company' => array(
				'label'    => __( 'Company name', 'wmgrs-registration-form-account-approval-for-woocommerce' ),
				'type'     => 'text',
				'required' => 'yes',
				'options'  => '',
			),
			'field_taxno'   => array(
				'label'    => __( 'VAT / Tax number', 'wmgrs-registration-form-account-approval-for-woocommerce' ),
				'type'     => 'text',
				'required' => 'no',
				'options'  => '',
			),
			'field_phone'   => array(
				'label'    => __( 'Phone', 'wmgrs-registration-form-account-approval-for-woocommerce' ),
				'type'     => 'text',
				'required' => 'no',
				'options'  => '',
			),
		), false );
	}
} );
