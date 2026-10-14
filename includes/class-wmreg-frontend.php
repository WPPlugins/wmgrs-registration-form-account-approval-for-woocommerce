<?php

defined( 'ABSPATH' ) || exit;

/**
 * The [wmreg_registration] form: render, validate, create the user.
 */
class WMREG_Frontend {

	public function __construct() {
		add_shortcode( 'wmreg_registration', array( $this, 'render_form' ) );
		add_action( 'template_redirect', array( $this, 'handle_submission' ) );
	}

	/* ------------------------------------------------------------------ */
	/* Render                                                              */
	/* ------------------------------------------------------------------ */

	public function render_form() {

		if ( is_user_logged_in() ) {
			return '<p>' . esc_html__( 'You already have an account and are logged in.', 'wmgrs-registration-form-account-approval-for-woocommerce' ) . '</p>';
		}

		$fields = WMREG_Fields::get_fields();
		$errors = isset( $GLOBALS['wmreg_errors'] ) ? (array) $GLOBALS['wmreg_errors'] : array();
		$old    = isset( $GLOBALS['wmreg_old'] ) ? (array) $GLOBALS['wmreg_old'] : array();

		ob_start();

		$done = isset( $_GET['wmreg_done'] ) ? sanitize_key( wp_unslash( $_GET['wmreg_done'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display-only flag after redirect.

		if ( '' !== $done ) {
			if ( 'pending' === $done ) {
				echo '<div class="woocommerce-message" role="alert">'
					. esc_html__( 'Thank you for registering! Your account is awaiting review — we will email you once it has been approved.', 'wmgrs-registration-form-account-approval-for-woocommerce' )
					. '</div>';
			} else {
				echo '<div class="woocommerce-message" role="alert">'
					. esc_html__( 'Your account has been created. You can log in now.', 'wmgrs-registration-form-account-approval-for-woocommerce' )
					. '</div>';
			}
			return ob_get_clean();
		}

		foreach ( $errors as $error ) {
			echo '<div class="woocommerce-error" role="alert">' . esc_html( $error ) . '</div>';
		}
		?>
		<form method="post" enctype="multipart/form-data" class="wmreg-form" style="max-width:560px;">
			<?php wp_nonce_field( 'wmreg_register' ); ?>
			<?php
			/** This action is documented in woocommerce/templates/myaccount/form-login.php */
			do_action( 'woocommerce_register_form_start' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce core hook, fired so captcha / anti-spam plugins can add their fields.
			?>

			<p class="form-row">
				<label><?php esc_html_e( 'First name', 'wmgrs-registration-form-account-approval-for-woocommerce' ); ?> *<br>
					<input type="text" name="wmreg_first_name" required style="width:100%;"
						value="<?php echo esc_attr( isset( $old['first_name'] ) ? $old['first_name'] : '' ); ?>">
				</label>
			</p>
			<p class="form-row">
				<label><?php esc_html_e( 'Last name', 'wmgrs-registration-form-account-approval-for-woocommerce' ); ?> *<br>
					<input type="text" name="wmreg_last_name" required style="width:100%;"
						value="<?php echo esc_attr( isset( $old['last_name'] ) ? $old['last_name'] : '' ); ?>">
				</label>
			</p>
			<p class="form-row">
				<label><?php esc_html_e( 'Email address', 'wmgrs-registration-form-account-approval-for-woocommerce' ); ?> *<br>
					<input type="email" name="wmreg_email" required style="width:100%;"
						value="<?php echo esc_attr( isset( $old['email'] ) ? $old['email'] : '' ); ?>">
				</label>
			</p>
			<p class="form-row">
				<label><?php esc_html_e( 'Password', 'wmgrs-registration-form-account-approval-for-woocommerce' ); ?> *<br>
					<input type="password" name="wmreg_password" required minlength="8" style="width:100%;" autocomplete="new-password">
				</label>
			</p>

			<?php foreach ( $fields as $id => $field ) : ?>
				<?php
				$name     = 'wmreg_custom_' . $id;
				$required = 'yes' === $field['required'];
				$old_val  = isset( $old[ $name ] ) ? $old[ $name ] : '';
				?>
				<p class="form-row">
					<label><?php echo esc_html( $field['label'] ); ?><?php echo $required ? ' *' : ''; ?><br>
						<?php if ( 'textarea' === $field['type'] ) : ?>
							<textarea name="<?php echo esc_attr( $name ); ?>" rows="3" style="width:100%;" <?php echo $required ? 'required' : ''; ?>><?php echo esc_textarea( $old_val ); ?></textarea>
						<?php elseif ( 'select' === $field['type'] ) : ?>
							<select name="<?php echo esc_attr( $name ); ?>" style="width:100%;" <?php echo $required ? 'required' : ''; ?>>
								<option value=""><?php esc_html_e( '— Select —', 'wmgrs-registration-form-account-approval-for-woocommerce' ); ?></option>
								<?php foreach ( WMREG_Fields::get_field_options( $field ) as $option ) : ?>
									<option value="<?php echo esc_attr( $option ); ?>" <?php selected( $old_val, $option ); ?>><?php echo esc_html( $option ); ?></option>
								<?php endforeach; ?>
							</select>
						<?php elseif ( 'checkbox' === $field['type'] ) : ?>
							<input type="checkbox" name="<?php echo esc_attr( $name ); ?>" value="yes" <?php checked( $old_val, 'yes' ); ?> <?php echo $required ? 'required' : ''; ?>>
						<?php elseif ( 'file' === $field['type'] ) : ?>
							<input type="file" name="<?php echo esc_attr( $name ); ?>" accept=".pdf,.jpg,.jpeg,.png" <?php echo $required ? 'required' : ''; ?>>
							<small><?php esc_html_e( 'PDF, JPG or PNG, max 5 MB.', 'wmgrs-registration-form-account-approval-for-woocommerce' ); ?></small>
						<?php else : ?>
							<input type="text" name="<?php echo esc_attr( $name ); ?>" style="width:100%;" <?php echo $required ? 'required' : ''; ?>
								value="<?php echo esc_attr( $old_val ); ?>">
						<?php endif; ?>
					</label>
				</p>
			<?php endforeach; ?>

			<?php
			/** This action is documented in woocommerce/templates/myaccount/form-login.php */
			do_action( 'woocommerce_register_form' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce core hook, fired so captcha / anti-spam plugins can add their fields.
			?>

			<?php /* Honeypot */ ?>
			<p style="position:absolute;left:-9999px;" aria-hidden="true">
				<input type="text" name="wmreg_website" tabindex="-1" autocomplete="off">
			</p>

			<p>
				<button type="submit" name="wmreg_submit" value="1" class="button alt">
					<?php esc_html_e( 'Register', 'wmgrs-registration-form-account-approval-for-woocommerce' ); ?>
				</button>
			</p>
		</form>
		<?php
		return ob_get_clean();
	}

	/* ------------------------------------------------------------------ */
	/* Submit                                                              */
	/* ------------------------------------------------------------------ */

	public function handle_submission() {

		if ( ! isset( $_POST['wmreg_submit'] ) ) {
			return;
		}

		if ( ! isset( $_POST['_wpnonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ), 'wmreg_register' ) ) {
			$GLOBALS['wmreg_errors'] = array( __( 'Your session expired. Please submit the form again.', 'wmgrs-registration-form-account-approval-for-woocommerce' ) );
			return;
		}

		// Honeypot: pretend everything worked.
		if ( ! empty( $_POST['wmreg_website'] ) ) {
			wp_safe_redirect( add_query_arg( 'wmreg_done', 'pending', $this->page_url() ) );
			exit;
		}

		$errors = array();
		$old    = array();

		$first_name = isset( $_POST['wmreg_first_name'] ) ? sanitize_text_field( wp_unslash( $_POST['wmreg_first_name'] ) ) : '';
		$last_name  = isset( $_POST['wmreg_last_name'] ) ? sanitize_text_field( wp_unslash( $_POST['wmreg_last_name'] ) ) : '';
		$email      = isset( $_POST['wmreg_email'] ) ? sanitize_email( wp_unslash( $_POST['wmreg_email'] ) ) : '';
		$password   = isset( $_POST['wmreg_password'] ) ? (string) wp_unslash( $_POST['wmreg_password'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- passwords must not be altered by sanitizing.

		$old['first_name'] = $first_name;
		$old['last_name']  = $last_name;
		$old['email']      = $email;

		if ( '' === $first_name || '' === $last_name ) {
			$errors[] = __( 'Please fill in your first and last name.', 'wmgrs-registration-form-account-approval-for-woocommerce' );
		}

		if ( ! is_email( $email ) ) {
			$errors[] = __( 'Please enter a valid email address.', 'wmgrs-registration-form-account-approval-for-woocommerce' );
		} elseif ( email_exists( $email ) ) {
			$errors[] = __( 'An account with this email already exists. Try logging in instead.', 'wmgrs-registration-form-account-approval-for-woocommerce' );
		}

		if ( strlen( $password ) < 8 ) {
			$errors[] = __( 'Please choose a password of at least 8 characters.', 'wmgrs-registration-form-account-approval-for-woocommerce' );
		}

		// Custom fields.
		$fields = WMREG_Fields::get_fields();
		$values = array();
		$files  = array();

		foreach ( $fields as $id => $field ) {

			$name = 'wmreg_custom_' . $id;

			if ( 'file' === $field['type'] ) {

				$has_file = isset( $_FILES[ $name ] ) && ! empty( $_FILES[ $name ]['name'] );

				if ( 'yes' === $field['required'] && ! $has_file ) {
					/* translators: %s: field label */
					$errors[] = sprintf( __( 'Please upload a file for "%s".', 'wmgrs-registration-form-account-approval-for-woocommerce' ), $field['label'] );
				}

				if ( $has_file ) {
					$files[ $id ] = $name;
				}

				continue;
			}

			if ( 'checkbox' === $field['type'] ) {
				$value = isset( $_POST[ $name ] ) && 'yes' === sanitize_key( wp_unslash( $_POST[ $name ] ) ) ? 'yes' : 'no';
			} elseif ( 'textarea' === $field['type'] ) {
				$value = isset( $_POST[ $name ] ) ? sanitize_textarea_field( wp_unslash( $_POST[ $name ] ) ) : '';
			} else {
				$value = isset( $_POST[ $name ] ) ? sanitize_text_field( wp_unslash( $_POST[ $name ] ) ) : '';
			}

			if ( 'select' === $field['type'] && '' !== $value && ! in_array( $value, WMREG_Fields::get_field_options( $field ), true ) ) {
				$value = '';
			}

			if ( 'yes' === $field['required'] && ( '' === $value || ( 'checkbox' === $field['type'] && 'no' === $value ) ) ) {
				/* translators: %s: field label */
				$errors[] = sprintf( __( 'Please fill in "%s".', 'wmgrs-registration-form-account-approval-for-woocommerce' ), $field['label'] );
			}

			$values[ $id ]  = $value;
			$old[ $name ]   = $value;
		}

		if ( ! empty( $errors ) ) {
			$GLOBALS['wmreg_errors'] = $errors;
			$GLOBALS['wmreg_old']    = $old;
			return; // Page renders with errors + old values.
		}

		// Handle file uploads (validated types, WP-managed storage).
		$uploaded = array();

		if ( ! empty( $files ) ) {

			require_once ABSPATH . 'wp-admin/includes/file.php';

			$allowed_mimes = array(
				'pdf'          => 'application/pdf',
				'jpg|jpeg'     => 'image/jpeg',
				'png'          => 'image/png',
			);

			foreach ( $files as $id => $input_name ) {

				if ( ! isset( $_FILES[ $input_name ] ) ) {
					continue;
				}

				// A malformed request can send a file entry with no size at
				// all; treat that the same as too big — refused, not uploaded.
				if ( ! isset( $_FILES[ $input_name ]['size'] ) || (int) $_FILES[ $input_name ]['size'] > 5 * MB_IN_BYTES ) {
					$GLOBALS['wmreg_errors'] = array( __( 'Uploaded files must be smaller than 5 MB.', 'wmgrs-registration-form-account-approval-for-woocommerce' ) );
					$GLOBALS['wmreg_old']    = $old;
					return;
				}

				$result = wp_handle_upload( $_FILES[ $input_name ], array( // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- validated by wp_handle_upload() against the allowed MIME types.
					'test_form'                => false,
					'mimes'                    => $allowed_mimes,
					// Random file names, so uploaded documents can't be guessed.
					'unique_filename_callback' => function ( $dir, $name, $ext ) {
						return 'wmreg-' . wp_generate_password( 20, false ) . strtolower( $ext );
					},
				) );

				if ( isset( $result['error'] ) ) {
					$GLOBALS['wmreg_errors'] = array( $result['error'] );
					$GLOBALS['wmreg_old']    = $old;
					return;
				}

				$uploaded[ $id ] = esc_url_raw( $result['url'] );
			}
		}

		// Create the account with WooCommerce's own customer registration
		// function, so its validation hooks (woocommerce_register_post,
		// woocommerce_registration_errors) run and security / anti-spam
		// plugins hooked there can block the registration. The user is NOT
		// logged in. The role is always customer-level: the capability-less
		// pending role, or a re-validated customer-level role.
		$require_approval = ( 'yes' === WMREG_Fields::get_setting( 'require_approval', 'yes' ) );
		$role             = $require_approval ? 'wmreg_pending' : WMREG_Fields::get_approved_role();

		$set_role = static function ( $data ) use ( $role ) {
			$data['role'] = $role;
			return $data;
		};

		add_filter( 'woocommerce_new_customer_data', $set_role, PHP_INT_MAX );

		$user_id = wc_create_new_customer(
			$email,
			'',
			$password,
			array(
				'first_name' => $first_name,
				'last_name'  => $last_name,
				'source'     => 'wmreg-registration-form',
			)
		);

		remove_filter( 'woocommerce_new_customer_data', $set_role, PHP_INT_MAX );

		if ( is_wp_error( $user_id ) ) {
			$GLOBALS['wmreg_errors'] = array( $user_id->get_error_message() );
			$GLOBALS['wmreg_old']    = $old;
			return;
		}

		update_user_meta( $user_id, '_wmreg_status', $require_approval ? 'pending' : 'approved' );

		foreach ( $values as $id => $value ) {
			update_user_meta( $user_id, 'wmreg_' . $id, $value );
		}

		foreach ( $uploaded as $id => $url ) {
			update_user_meta( $user_id, 'wmreg_' . $id, $url );
		}

		$this->notify_admin( $user_id, $fields );

		wp_safe_redirect( add_query_arg( 'wmreg_done', $require_approval ? 'pending' : 'created', $this->page_url() ) );
		exit;
	}

	protected function page_url() {
		$page_id = (int) get_option( 'wmreg_page_id' );
		return $page_id ? get_permalink( $page_id ) : home_url( '/' );
	}

	protected function notify_admin( $user_id, $fields ) {

		$user = get_userdata( $user_id );

		$lines   = array();
		$lines[] = __( 'Name', 'wmgrs-registration-form-account-approval-for-woocommerce' ) . ': ' . $user->first_name . ' ' . $user->last_name;
		$lines[] = __( 'Email', 'wmgrs-registration-form-account-approval-for-woocommerce' ) . ': ' . $user->user_email;

		foreach ( $fields as $id => $field ) {
			$value = get_user_meta( $user_id, 'wmreg_' . $id, true );
			if ( '' !== $value ) {
				$lines[] = $field['label'] . ': ' . $value;
			}
		}

		$subject = sprintf(
			/* translators: %s: site name */
			__( 'New registration awaiting review at %s', 'wmgrs-registration-form-account-approval-for-woocommerce' ),
			get_bloginfo( 'name' )
		);

		$body = implode( "\n", $lines ) . "\n\n"
			. __( 'Review and approve here:', 'wmgrs-registration-form-account-approval-for-woocommerce' ) . "\n"
			. admin_url( 'admin.php?page=wmgrs-registration-form-account-approval-for-woocommerce' );

		wp_mail( WMREG_Fields::get_setting( 'notify_email', get_option( 'admin_email' ) ), $subject, $body );
	}
}
