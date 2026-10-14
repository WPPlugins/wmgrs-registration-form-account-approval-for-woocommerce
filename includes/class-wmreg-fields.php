<?php

defined( 'ABSPATH' ) || exit;

/**
 * Registration field definitions + settings.
 *
 * Fields live in the 'wmreg_fields' option as an ordered array:
 *
 * [
 *   'field_ab12cd34' => [
 *     'label'    => 'Company name',
 *     'type'     => 'text',      // text | textarea | select | checkbox | file
 *     'required' => 'yes',
 *     'options'  => "Option A\nOption B", // select only, one per line
 *   ],
 * ]
 *
 * Submitted values are stored in user meta as wmreg_{field_id}; file fields
 * store the uploaded file URL.
 */
class WMREG_Fields {

	const OPTION_FIELDS   = 'wmreg_fields';
	const OPTION_SETTINGS = 'wmreg_settings';

	const ALLOWED_TYPES = array( 'text', 'textarea', 'select', 'checkbox', 'file' );

	public static function get_fields() {

		$fields = get_option( self::OPTION_FIELDS, array() );

		if ( ! is_array( $fields ) ) {
			return array();
		}

		$clean = array();

		foreach ( $fields as $id => $field ) {
			if ( empty( $field['label'] ) ) {
				continue;
			}
			$clean[ $id ] = wp_parse_args( $field, array(
				'label'    => '',
				'type'     => 'text',
				'required' => 'no',
				'options'  => '',
			) );
		}

		return $clean;
	}

	/**
	 * Sanitize raw builder rows ($_POST arrays) into the fields option shape.
	 */
	public static function sanitize_fields_input( $ids, $labels, $types, $requireds, $options ) {

		$fields = array();
		$count  = is_array( $labels ) ? count( $labels ) : 0;

		for ( $i = 0; $i < $count; $i++ ) {

			$label = isset( $labels[ $i ] ) ? sanitize_text_field( $labels[ $i ] ) : '';

			if ( '' === $label ) {
				continue;
			}

			$id = isset( $ids[ $i ] ) ? sanitize_key( $ids[ $i ] ) : '';
			if ( '' === $id || 0 !== strpos( $id, 'field_' ) ) {
				$id = 'field_' . substr( md5( uniqid( 'wmreg', true ) . $i ), 0, 8 );
			}

			$type = isset( $types[ $i ] ) && in_array( $types[ $i ], self::ALLOWED_TYPES, true ) ? $types[ $i ] : 'text';

			$fields[ $id ] = array(
				'label'    => $label,
				'type'     => $type,
				'required' => isset( $requireds[ $i ] ) && 'yes' === $requireds[ $i ] ? 'yes' : 'no',
				'options'  => isset( $options[ $i ] ) ? sanitize_textarea_field( $options[ $i ] ) : '',
			);
		}

		return $fields;
	}

	public static function save_fields( $fields ) {
		update_option( self::OPTION_FIELDS, $fields, false );
	}

	/**
	 * Select options for a field, one per line.
	 */
	public static function get_field_options( $field ) {
		$lines = preg_split( '/\r\n|\r|\n/', (string) $field['options'] );
		return array_values( array_filter( array_map( 'trim', $lines ) ) );
	}

	/* ------------------------------------------------------------------ */
	/* Settings                                                            */
	/* ------------------------------------------------------------------ */

	public static function get_settings_defaults() {
		return array(
			'require_approval' => 'yes',
			'approved_role'    => 'customer',
			'notify_email'     => get_option( 'admin_email' ),
		);
	}

	public static function get_settings() {
		$settings = get_option( self::OPTION_SETTINGS, array() );
		if ( ! is_array( $settings ) ) {
			$settings = array();
		}
		return wp_parse_args( $settings, self::get_settings_defaults() );
	}

	public static function get_setting( $key, $default = '' ) {
		$settings = self::get_settings();
		return isset( $settings[ $key ] ) ? $settings[ $key ] : $default;
	}

	public static function save_settings( $raw ) {

		$clean = array();

		$clean['require_approval'] = ( isset( $raw['require_approval'] ) && 'yes' === $raw['require_approval'] ) ? 'yes' : 'no';

		$role                   = isset( $raw['approved_role'] ) ? sanitize_key( $raw['approved_role'] ) : 'customer';
		$clean['approved_role'] = self::is_safe_role( $role ) ? $role : 'customer';

		$clean['notify_email'] = isset( $raw['notify_email'] ) && is_email( $raw['notify_email'] )
			? sanitize_email( $raw['notify_email'] )
			: get_option( 'admin_email' );

		update_option( self::OPTION_SETTINGS, $clean, false );
	}

	/**
	 * Capabilities a role may hold to be given to a registrant. Only
	 * customer-level roles qualify: anything that can edit content, manage
	 * the shop or manage users (Editor, Shop Manager, Administrator...) is
	 * never assignable through registration or approval.
	 *
	 * @return string[]
	 */
	public static function get_safe_capabilities() {
		return array( 'read', 'level_0' );
	}

	/**
	 * Whether a role is customer-level and may be given to a registrant.
	 */
	public static function is_safe_role( $role_key ) {

		if ( 'wmreg_pending' === $role_key ) {
			return false;
		}

		$role = get_role( $role_key );

		if ( ! $role ) {
			return false;
		}

		$granted = array_keys( array_filter( (array) $role->capabilities ) );

		return empty( array_diff( $granted, self::get_safe_capabilities() ) );
	}

	/**
	 * The configured role after approval, re-validated every time it is used.
	 */
	public static function get_approved_role() {
		$role = self::get_setting( 'approved_role', 'customer' );
		return self::is_safe_role( $role ) ? $role : 'customer';
	}

	/**
	 * Roles assignable on approval: customer-level roles only.
	 */
	public static function get_assignable_roles() {

		$choices = array();

		foreach ( wp_roles()->roles as $key => $role ) {
			if ( ! self::is_safe_role( $key ) ) {
				continue;
			}
			$choices[ $key ] = translate_user_role( $role['name'] );
		}

		return $choices;
	}
}
