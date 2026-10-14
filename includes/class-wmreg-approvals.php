<?php

defined( 'ABSPATH' ) || exit;

/**
 * Approval state machine: pending users can't log in until approved.
 *
 * User meta '_wmreg_status': pending | approved | rejected.
 * Pending/rejected users keep the capability-less 'wmreg_pending' role.
 */
class WMREG_Approvals {

	public function __construct() {
		add_filter( 'wp_authenticate_user', array( $this, 'block_unapproved_login' ), 10, 1 );
	}

	/**
	 * Stop pending/rejected accounts from logging in (wp-login and the
	 * WooCommerce My Account form both pass through wp_authenticate_user).
	 */
	public function block_unapproved_login( $user ) {

		if ( is_wp_error( $user ) || ! $user instanceof WP_User ) {
			return $user;
		}

		$status = get_user_meta( $user->ID, '_wmreg_status', true );

		if ( 'pending' === $status ) {
			return new WP_Error(
				'wmreg_pending',
				__( 'Your account is awaiting approval. You will receive an email once it has been reviewed.', 'wmgrs-registration-form-account-approval-for-woocommerce' )
			);
		}

		if ( 'rejected' === $status ) {
			return new WP_Error(
				'wmreg_rejected',
				__( 'Your registration was not approved. Please contact us if you believe this is a mistake.', 'wmgrs-registration-form-account-approval-for-woocommerce' )
			);
		}

		return $user;
	}

	/**
	 * Approve a user: assign the configured role, flip status, notify them.
	 */
	public static function approve( $user_id ) {

		$user = get_userdata( $user_id );

		if ( ! $user ) {
			return false;
		}

		$user->set_role( WMREG_Fields::get_approved_role() );
		update_user_meta( $user_id, '_wmreg_status', 'approved' );

		$subject = sprintf(
			/* translators: %s: site name */
			__( 'Your account at %s has been approved', 'wmgrs-registration-form-account-approval-for-woocommerce' ),
			get_bloginfo( 'name' )
		);

		$body = sprintf(
			"%s\n\n%s\n%s",
			__( 'Good news — your account has been approved! You can now log in and start ordering.', 'wmgrs-registration-form-account-approval-for-woocommerce' ),
			__( 'Log in here:', 'wmgrs-registration-form-account-approval-for-woocommerce' ),
			wc_get_page_permalink( 'myaccount' )
		);

		wp_mail( $user->user_email, $subject, $body );

		return true;
	}

	/**
	 * Reject a user: keep them locked out, flip status, notify them.
	 */
	public static function reject( $user_id ) {

		$user = get_userdata( $user_id );

		if ( ! $user ) {
			return false;
		}

		update_user_meta( $user_id, '_wmreg_status', 'rejected' );

		$subject = sprintf(
			/* translators: %s: site name */
			__( 'Your registration at %s', 'wmgrs-registration-form-account-approval-for-woocommerce' ),
			get_bloginfo( 'name' )
		);

		$body = __( 'Thank you for your interest. Unfortunately we could not approve your registration at this time. Please contact us if you have questions.', 'wmgrs-registration-form-account-approval-for-woocommerce' );

		wp_mail( $user->user_email, $subject, $body );

		return true;
	}

	/**
	 * Users awaiting review.
	 *
	 * @return WP_User[]
	 */
	public static function get_pending_users() {

		return get_users( array(
			'meta_key'   => '_wmreg_status', // phpcs:ignore WordPress.DB.SlowDBQuery
			'meta_value' => 'pending',       // phpcs:ignore WordPress.DB.SlowDBQuery
			'orderby'    => 'registered',
			'order'      => 'DESC',
			'number'     => 200,
		) );
	}
}
