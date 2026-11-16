<?php

defined( 'ABSPATH' ) || exit;

class WMREG_Admin {

	public function __construct() {
		add_action( 'admin_menu', array( $this, 'add_menu' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );
		add_action( 'admin_init', array( $this, 'handle_actions' ) );

		// Show the B2B fields on user profile screens.
		add_action( 'show_user_profile', array( $this, 'render_profile_fields' ) );
		add_action( 'edit_user_profile', array( $this, 'render_profile_fields' ) );
	}

	public function add_menu() {

		$pending = count( WMREG_Approvals::get_pending_users() );
		$badge   = $pending ? ' <span class="awaiting-mod count-' . esc_attr( $pending ) . '"><span class="pending-count">' . esc_html( $pending ) . '</span></span>' : '';

		add_submenu_page(
			'woocommerce',
			__( 'B2B Registration', 'wmgrs-registration-form-account-approval-for-woocommerce' ),
			__( 'B2B Registration', 'wmgrs-registration-form-account-approval-for-woocommerce' ) . $badge,
			'manage_woocommerce',
			'wmgrs-registration-form-account-approval-for-woocommerce',
			array( $this, 'render_page' )
		);
	}

	/**
	 * The field-builder script, on this plugin's own screen only.
	 */
	public function enqueue_admin_assets( $hook ) {

		if ( false === strpos( (string) $hook, 'wmgrs-registration-form-account-approval-for-woocommerce' ) ) {
			return;
		}

		wp_enqueue_script(
			'wmreg-admin',
			WMREG_URL . 'assets/admin.js',
			array(),
			WMREG_VERSION,
			true
		);
	}

	protected function get_tabs() {
		return array(
			'approvals' => __( 'Pending Approvals', 'wmgrs-registration-form-account-approval-for-woocommerce' ),
			'fields'    => __( 'Registration Fields', 'wmgrs-registration-form-account-approval-for-woocommerce' ),
			'settings'  => __( 'Settings', 'wmgrs-registration-form-account-approval-for-woocommerce' ),
		);
	}

	protected function current_tab() {
		$tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'approvals'; // phpcs:ignore WordPress.Security.NonceVerification
		return array_key_exists( $tab, $this->get_tabs() ) ? $tab : 'approvals';
	}

	protected function page_url( $args = array() ) {
		return add_query_arg( array_merge( array( 'page' => 'wmgrs-registration-form-account-approval-for-woocommerce' ), $args ), admin_url( 'admin.php' ) );
	}

	public function render_page() {

		$tab = $this->current_tab();
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Registration Form & Account Approval', 'wmgrs-registration-form-account-approval-for-woocommerce' ); ?></h1>

			<?php if ( isset( $_GET['saved'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification ?>
				<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Saved.', 'wmgrs-registration-form-account-approval-for-woocommerce' ); ?></p></div>
			<?php endif; ?>
			<?php if ( isset( $_GET['approved'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification ?>
				<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'User approved and notified by email.', 'wmgrs-registration-form-account-approval-for-woocommerce' ); ?></p></div>
			<?php endif; ?>
			<?php if ( isset( $_GET['rejected'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification ?>
				<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'User rejected and notified by email.', 'wmgrs-registration-form-account-approval-for-woocommerce' ); ?></p></div>
			<?php endif; ?>

			<nav class="nav-tab-wrapper">
				<?php foreach ( $this->get_tabs() as $key => $label ) : ?>
					<a href="<?php echo esc_url( $this->page_url( array( 'tab' => $key ) ) ); ?>"
						class="nav-tab <?php echo $tab === $key ? 'nav-tab-active' : ''; ?>">
						<?php echo esc_html( $label ); ?>
					</a>
				<?php endforeach; ?>
			</nav>

			<?php
			if ( 'fields' === $tab ) {
				$this->render_fields_tab();
			} elseif ( 'settings' === $tab ) {
				$this->render_settings_tab();
			} else {
				$this->render_approvals_tab();
			}
			?>
		</div>
		<?php
	}

	/* ------------------------------------------------------------------ */
	/* Approvals tab                                                       */
	/* ------------------------------------------------------------------ */

	protected function render_approvals_tab() {

		$pending = WMREG_Approvals::get_pending_users();
		$fields  = WMREG_Fields::get_fields();
		?>
		<p class="description" style="margin-top:12px;">
			<?php esc_html_e( 'New registrations wait here until you approve them. Approved users get the role configured in Settings and are notified by email.', 'wmgrs-registration-form-account-approval-for-woocommerce' ); ?>
		</p>

		<table class="widefat striped">
			<thead>
				<tr>
					<th><?php esc_html_e( 'Name', 'wmgrs-registration-form-account-approval-for-woocommerce' ); ?></th>
					<th><?php esc_html_e( 'Email', 'wmgrs-registration-form-account-approval-for-woocommerce' ); ?></th>
					<?php foreach ( $fields as $field ) : ?>
						<th><?php echo esc_html( $field['label'] ); ?></th>
					<?php endforeach; ?>
					<th><?php esc_html_e( 'Registered', 'wmgrs-registration-form-account-approval-for-woocommerce' ); ?></th>
					<th><?php esc_html_e( 'Actions', 'wmgrs-registration-form-account-approval-for-woocommerce' ); ?></th>
				</tr>
			</thead>
			<tbody>
			<?php if ( empty( $pending ) ) : ?>
				<tr><td colspan="<?php echo esc_attr( 4 + count( $fields ) ); ?>"><?php esc_html_e( 'No registrations waiting for approval. 🎉', 'wmgrs-registration-form-account-approval-for-woocommerce' ); ?></td></tr>
			<?php else : ?>
				<?php foreach ( $pending as $user ) : ?>
					<tr>
						<td>
							<a href="<?php echo esc_url( get_edit_user_link( $user->ID ) ); ?>">
								<strong><?php echo esc_html( trim( $user->first_name . ' ' . $user->last_name ) ); ?></strong>
							</a>
						</td>
						<td><a href="mailto:<?php echo esc_attr( $user->user_email ); ?>"><?php echo esc_html( $user->user_email ); ?></a></td>
						<?php foreach ( $fields as $id => $field ) : ?>
							<td>
								<?php
								$value = get_user_meta( $user->ID, 'wmreg_' . $id, true );
								if ( 'file' === $field['type'] && $value ) {
									echo '<a href="' . esc_url( $value ) . '" target="_blank" rel="noopener">' . esc_html__( 'View file', 'wmgrs-registration-form-account-approval-for-woocommerce' ) . '</a>';
								} else {
									echo esc_html( $value ? $value : '—' );
								}
								?>
							</td>
						<?php endforeach; ?>
						<td><?php echo esc_html( mysql2date( get_option( 'date_format' ), $user->user_registered ) ); ?></td>
						<td>
							<a class="button button-primary"
								href="<?php echo esc_url( wp_nonce_url( $this->page_url( array( 'wmreg_action' => 'approve', 'user' => $user->ID ) ), 'wmreg_approve_' . $user->ID ) ); ?>">
								<?php esc_html_e( 'Approve', 'wmgrs-registration-form-account-approval-for-woocommerce' ); ?>
							</a>
							<a class="button" style="color:#b32d2e;"
								onclick="return confirm('<?php echo esc_js( __( 'Reject this registration? The user will be notified.', 'wmgrs-registration-form-account-approval-for-woocommerce' ) ); ?>');"
								href="<?php echo esc_url( wp_nonce_url( $this->page_url( array( 'wmreg_action' => 'reject', 'user' => $user->ID ) ), 'wmreg_reject_' . $user->ID ) ); ?>">
								<?php esc_html_e( 'Reject', 'wmgrs-registration-form-account-approval-for-woocommerce' ); ?>
							</a>
						</td>
					</tr>
				<?php endforeach; ?>
			<?php endif; ?>
			</tbody>
		</table>
		<?php
	}

	/* ------------------------------------------------------------------ */
	/* Fields builder tab                                                  */
	/* ------------------------------------------------------------------ */

	protected function render_fields_tab() {

		$fields = WMREG_Fields::get_fields();
		?>
		<p class="description" style="margin-top:12px;">
			<?php esc_html_e( 'These fields are shown on the B2B registration form in addition to name, email and password. Rows are shown in this order.', 'wmgrs-registration-form-account-approval-for-woocommerce' ); ?>
		</p>

		<form method="post" action="<?php echo esc_url( $this->page_url( array( 'tab' => 'fields' ) ) ); ?>">
			<?php wp_nonce_field( 'wmreg_save_fields' ); ?>
			<input type="hidden" name="wmreg_action" value="save_fields">

			<table class="widefat" id="wmreg-fields-table" style="max-width:900px;">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Label', 'wmgrs-registration-form-account-approval-for-woocommerce' ); ?></th>
						<th><?php esc_html_e( 'Type', 'wmgrs-registration-form-account-approval-for-woocommerce' ); ?></th>
						<th><?php esc_html_e( 'Required', 'wmgrs-registration-form-account-approval-for-woocommerce' ); ?></th>
						<th><?php esc_html_e( 'Options (select only, one per line)', 'wmgrs-registration-form-account-approval-for-woocommerce' ); ?></th>
						<th style="width:70px;"></th>
					</tr>
				</thead>
				<tbody id="wmreg-field-rows">
					<?php foreach ( $fields as $id => $field ) : ?>
						<?php $this->render_field_row( $id, $field ); ?>
					<?php endforeach; ?>
				</tbody>
				<tfoot>
					<tr><td colspan="5"><button type="button" class="button" id="wmreg-add-field"><?php esc_html_e( 'Add field', 'wmgrs-registration-form-account-approval-for-woocommerce' ); ?></button></td></tr>
				</tfoot>
			</table>

			<template id="wmreg-field-row-template">
				<?php $this->render_field_row( '', array( 'label' => '', 'type' => 'text', 'required' => 'no', 'options' => '' ) ); ?>
			</template>

			<p class="submit">
				<button type="submit" class="button button-primary"><?php esc_html_e( 'Save Fields', 'wmgrs-registration-form-account-approval-for-woocommerce' ); ?></button>
			</p>
		</form>

		<?php
	}

	protected function render_field_row( $id, $field ) {
		?>
		<tr>
			<td>
				<input type="hidden" name="wmreg_field_id[]" value="<?php echo esc_attr( $id ); ?>">
				<input type="text" name="wmreg_field_label[]" value="<?php echo esc_attr( $field['label'] ); ?>" style="width:100%;" placeholder="<?php esc_attr_e( 'e.g. Company name', 'wmgrs-registration-form-account-approval-for-woocommerce' ); ?>">
			</td>
			<td>
				<select name="wmreg_field_type[]">
					<option value="text" <?php selected( $field['type'], 'text' ); ?>><?php esc_html_e( 'Text', 'wmgrs-registration-form-account-approval-for-woocommerce' ); ?></option>
					<option value="textarea" <?php selected( $field['type'], 'textarea' ); ?>><?php esc_html_e( 'Textarea', 'wmgrs-registration-form-account-approval-for-woocommerce' ); ?></option>
					<option value="select" <?php selected( $field['type'], 'select' ); ?>><?php esc_html_e( 'Select', 'wmgrs-registration-form-account-approval-for-woocommerce' ); ?></option>
					<option value="checkbox" <?php selected( $field['type'], 'checkbox' ); ?>><?php esc_html_e( 'Checkbox', 'wmgrs-registration-form-account-approval-for-woocommerce' ); ?></option>
					<option value="file" <?php selected( $field['type'], 'file' ); ?>><?php esc_html_e( 'File upload', 'wmgrs-registration-form-account-approval-for-woocommerce' ); ?></option>
				</select>
			</td>
			<td style="text-align:center;">
				<select name="wmreg_field_required[]">
					<option value="no" <?php selected( $field['required'], 'no' ); ?>><?php esc_html_e( 'No', 'wmgrs-registration-form-account-approval-for-woocommerce' ); ?></option>
					<option value="yes" <?php selected( $field['required'], 'yes' ); ?>><?php esc_html_e( 'Yes', 'wmgrs-registration-form-account-approval-for-woocommerce' ); ?></option>
				</select>
			</td>
			<td>
				<textarea name="wmreg_field_options[]" rows="2" style="width:100%;"><?php echo esc_textarea( $field['options'] ); ?></textarea>
			</td>
			<td>
				<button type="button" class="button wmreg-remove-field"><?php esc_html_e( 'Remove', 'wmgrs-registration-form-account-approval-for-woocommerce' ); ?></button>
			</td>
		</tr>
		<?php
	}

	/* ------------------------------------------------------------------ */
	/* Settings tab                                                        */
	/* ------------------------------------------------------------------ */

	protected function render_settings_tab() {

		$settings = WMREG_Fields::get_settings();
		$roles    = WMREG_Fields::get_assignable_roles();
		$page_id  = (int) get_option( 'wmreg_page_id' );
		?>
		<form method="post" action="<?php echo esc_url( $this->page_url( array( 'tab' => 'settings' ) ) ); ?>">
			<?php wp_nonce_field( 'wmreg_save_settings' ); ?>
			<input type="hidden" name="wmreg_action" value="save_settings">

			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><?php esc_html_e( 'Manual approval', 'wmgrs-registration-form-account-approval-for-woocommerce' ); ?></th>
					<td>
						<label>
							<input type="checkbox" name="settings[require_approval]" value="yes" <?php checked( $settings['require_approval'], 'yes' ); ?>>
							<?php esc_html_e( 'New registrations must be approved before they can log in', 'wmgrs-registration-form-account-approval-for-woocommerce' ); ?>
						</label>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="wmreg_approved_role"><?php esc_html_e( 'Role after approval', 'wmgrs-registration-form-account-approval-for-woocommerce' ); ?></label></th>
					<td>
						<select name="settings[approved_role]" id="wmreg_approved_role">
							<?php foreach ( $roles as $key => $label ) : ?>
								<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $settings['approved_role'], $key ); ?>><?php echo esc_html( $label ); ?></option>
							<?php endforeach; ?>
						</select>
						<p class="description"><?php esc_html_e( 'Only customer-level roles are listed — roles that can edit content or manage the shop are never assignable. The plugin adds a "Wholesale Customer" role you can target with the B2B Managers pricing plugins.', 'wmgrs-registration-form-account-approval-for-woocommerce' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="wmreg_notify_email"><?php esc_html_e( 'Notification email', 'wmgrs-registration-form-account-approval-for-woocommerce' ); ?></label></th>
					<td>
						<input type="email" name="settings[notify_email]" id="wmreg_notify_email" class="regular-text"
							value="<?php echo esc_attr( $settings['notify_email'] ); ?>">
						<p class="description"><?php esc_html_e( 'New registration alerts are sent to this address.', 'wmgrs-registration-form-account-approval-for-woocommerce' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Registration page', 'wmgrs-registration-form-account-approval-for-woocommerce' ); ?></th>
					<td>
						<?php if ( $page_id && get_post( $page_id ) ) : ?>
							<a href="<?php echo esc_url( get_permalink( $page_id ) ); ?>" target="_blank" rel="noopener"><?php echo esc_html( get_the_title( $page_id ) ); ?></a>
							<p class="description"><?php esc_html_e( 'Contains the [wmreg_registration] shortcode — you can move it to any page.', 'wmgrs-registration-form-account-approval-for-woocommerce' ); ?></p>
						<?php else : ?>
							<em><?php esc_html_e( 'Create a page with the [wmreg_registration] shortcode.', 'wmgrs-registration-form-account-approval-for-woocommerce' ); ?></em>
						<?php endif; ?>
					</td>
				</tr>
			</table>

			<p class="submit">
				<button type="submit" class="button button-primary"><?php esc_html_e( 'Save Settings', 'wmgrs-registration-form-account-approval-for-woocommerce' ); ?></button>
			</p>
		</form>
		<?php
	}

	/* ------------------------------------------------------------------ */
	/* Handlers                                                            */
	/* ------------------------------------------------------------------ */

	public function handle_actions() {

		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}

		// Approve / reject (GET with nonce).
		if ( isset( $_GET['page'], $_GET['wmreg_action'], $_GET['user'] ) && 'wmgrs-registration-form-account-approval-for-woocommerce' === sanitize_key( wp_unslash( $_GET['page'] ) ) ) {

			$user_id = absint( wp_unslash( $_GET['user'] ) );
			$action  = sanitize_key( wp_unslash( $_GET['wmreg_action'] ) );

			// Only registrations made through this plugin can be approved or
			// rejected, and only by someone allowed to edit that user.
			if ( ! get_user_meta( $user_id, '_wmreg_status', true ) || ! current_user_can( 'edit_user', $user_id ) || user_can( $user_id, 'manage_options' ) ) {
				wp_die( esc_html__( 'This user cannot be changed here.', 'wmgrs-registration-form-account-approval-for-woocommerce' ) );
			}

			if ( 'approve' === $action ) {
				check_admin_referer( 'wmreg_approve_' . $user_id );
				WMREG_Approvals::approve( $user_id );
				wp_safe_redirect( $this->page_url( array( 'tab' => 'approvals', 'approved' => 1 ) ) );
				exit;
			}

			if ( 'reject' === $action ) {
				check_admin_referer( 'wmreg_reject_' . $user_id );
				WMREG_Approvals::reject( $user_id );
				wp_safe_redirect( $this->page_url( array( 'tab' => 'approvals', 'rejected' => 1 ) ) );
				exit;
			}
		}

		if ( ! isset( $_POST['wmreg_action'] ) ) {
			return;
		}

		$action = sanitize_key( wp_unslash( $_POST['wmreg_action'] ) );

		if ( 'save_fields' === $action ) {

			check_admin_referer( 'wmreg_save_fields' );

			$fields = WMREG_Fields::sanitize_fields_input(
				isset( $_POST['wmreg_field_id'] ) ? array_map( 'sanitize_key', (array) wp_unslash( $_POST['wmreg_field_id'] ) ) : array(),
				isset( $_POST['wmreg_field_label'] ) ? array_map( 'sanitize_text_field', (array) wp_unslash( $_POST['wmreg_field_label'] ) ) : array(),
				isset( $_POST['wmreg_field_type'] ) ? array_map( 'sanitize_key', (array) wp_unslash( $_POST['wmreg_field_type'] ) ) : array(),
				isset( $_POST['wmreg_field_required'] ) ? array_map( 'sanitize_key', (array) wp_unslash( $_POST['wmreg_field_required'] ) ) : array(),
				isset( $_POST['wmreg_field_options'] ) ? array_map( 'sanitize_textarea_field', (array) wp_unslash( $_POST['wmreg_field_options'] ) ) : array()
			);

			WMREG_Fields::save_fields( $fields );

			wp_safe_redirect( $this->page_url( array( 'tab' => 'fields', 'saved' => 1 ) ) );
			exit;
		}

		if ( 'save_settings' === $action ) {

			check_admin_referer( 'wmreg_save_settings' );

			$raw = isset( $_POST['settings'] ) ? map_deep( (array) wp_unslash( $_POST['settings'] ), 'sanitize_text_field' ) : array();
			WMREG_Fields::save_settings( $raw );

			wp_safe_redirect( $this->page_url( array( 'tab' => 'settings', 'saved' => 1 ) ) );
			exit;
		}
	}

	/* ------------------------------------------------------------------ */
	/* User profile display                                                */
	/* ------------------------------------------------------------------ */

	public function render_profile_fields( $user ) {

		$fields = WMREG_Fields::get_fields();
		$status = get_user_meta( $user->ID, '_wmreg_status', true );

		if ( empty( $fields ) && ! $status ) {
			return;
		}
		?>
		<h2><?php esc_html_e( 'B2B Registration', 'wmgrs-registration-form-account-approval-for-woocommerce' ); ?></h2>
		<table class="form-table" role="presentation">
			<?php if ( $status ) : ?>
				<tr>
					<th><?php esc_html_e( 'Approval status', 'wmgrs-registration-form-account-approval-for-woocommerce' ); ?></th>
					<td><strong><?php echo esc_html( ucfirst( $status ) ); ?></strong></td>
				</tr>
			<?php endif; ?>
			<?php foreach ( $fields as $id => $field ) : ?>
				<?php $value = get_user_meta( $user->ID, 'wmreg_' . $id, true ); ?>
				<tr>
					<th><?php echo esc_html( $field['label'] ); ?></th>
					<td>
						<?php
						if ( 'file' === $field['type'] && $value ) {
							echo '<a href="' . esc_url( $value ) . '" target="_blank" rel="noopener">' . esc_html__( 'View file', 'wmgrs-registration-form-account-approval-for-woocommerce' ) . '</a>';
						} else {
							echo esc_html( $value ? $value : '—' );
						}
						?>
					</td>
				</tr>
			<?php endforeach; ?>
		</table>
		<?php
	}
}
