<?php
/**
 * Handles custom functionality on the edit user screen.
 *
 * @package    WP_Referral_Code
 * @subpackage WP_Referral_Code/admin
 * @author     Shalior <contact@shalior.ir>
 */

if ( ! defined( 'WPINC' ) ) {
	die;
}

/**
 * Edit user screen class.
 *
 * @access public
 */
final class Shalior_Grs_User_Edit {

	/**
	 * Singleton instance.
	 *
	 * @var self|null
	 */
	private static ?self $instance = null;

	/**
	 * Sets up needed actions/filters for the admin to initialize.
	 *
	 * @return void
	 * @since  1.0.0
	 * @access public
	 */
	public function __construct() {
		if ( ! is_admin() ) {
			return;
		}

		// Only run our customization on the 'user-edit.php' and 'profile.php' pages in the admin.
		add_action( 'load-user-edit.php', [ $this, 'load_user_edit' ] );
		add_action( 'load-profile.php', [ $this, 'load_user_edit' ] );
		add_action( 'wp_ajax_wp_referral_code_delete_user_relation', [ $this, 'ajax_delete_user_relation' ] );
		add_action( 'wp_ajax_wp_referral_code_add_user_relation', [ $this, 'ajax_add_user_relation' ] );
	}

	/**
	 * Adds actions/filters on load.
	 *
	 * @return void
	 * @since  1.0.0
	 * @access public
	 */
	public function load_user_edit(): void {
		if ( ! current_user_can( 'promote_users' ) ) {
			return;
		}

		add_action( 'show_user_profile', [ $this, 'profile_fields' ], 1 );
		add_action( 'edit_user_profile', [ $this, 'profile_fields' ], 1 );

		add_action( 'profile_update', [ $this, 'update_ref_code' ], 10, 1 );
		add_action( 'user_profile_update_errors', [ $this, 'validate_ref_code' ], 10, 3 );

		wp_enqueue_style( 'select2', WP_REFERRAL_CODE_URI . 'admin/css/select2.min.css', [], WP_REFERRAL_CODE_VERSION, 'all' );
		wp_enqueue_style( 'wp-referral-code-user-edit', WP_REFERRAL_CODE_URI . 'admin/css/user-edit.css', [ 'select2' ], WP_REFERRAL_CODE_VERSION, 'all' );

		wp_enqueue_script( 'select2', WP_REFERRAL_CODE_URI . 'admin/js/select2.full.min.js', [ 'jquery' ], WP_REFERRAL_CODE_VERSION, true );
		wp_enqueue_script( 'wp-referral-code-main', WP_REFERRAL_CODE_URI . 'admin/js/user-edit.js', [ 'jquery', 'select2', 'wp-a11y' ], WP_REFERRAL_CODE_VERSION, true );

		wp_localize_script(
			'wp-referral-code-main',
			'WPReferralCode',
			[
				'alert'             => [
					'title'       => __( 'Remove referral relation?', 'wp-referral-code' ),
					'text'        => __( 'This removes the user from the invited list and clears their referrer.', 'wp-referral-code' ),
					'confirmText' => __( 'Remove', 'wp-referral-code' ),
					'cancelText'  => __( 'Cancel', 'wp-referral-code' ),
					'error'       => __( 'Could not update referral relation', 'wp-referral-code' ),
				],
				'confirmedAlert'    => [
					'title' => __( 'Removed', 'wp-referral-code' ),
					'text'  => __( 'The referral relation has been removed.', 'wp-referral-code' ),
				],
				'labels'            => [
					'remove'       => __( 'Remove', 'wp-referral-code' ),
					'failed'       => __( 'Failed', 'wp-referral-code' ),
					'copy'         => __( 'Copy', 'wp-referral-code' ),
					'copied'       => __( 'Copied!', 'wp-referral-code' ),
					'copiedNotice' => __( 'Referral link copied to clipboard.', 'wp-referral-code' ),
				],
				'searchPlaceholder' => __( 'Search by name, username, or email…', 'wp-referral-code' ),
				'nonce'             => wp_create_nonce( 'wp_referral_code_delete_user_relation_nonce' ),
				'nonceAdd'          => wp_create_nonce( 'wp_referral_code_add_user_relation_nonce' ),
				'nonceSearch'       => wp_create_nonce( 'wp_referral_code_search_user_select2' ),
			]
		);
	}

	/**
	 * Saves updated referral code from the user edit screen.
	 *
	 * @param int $user_id User ID being updated.
	 *
	 * @return void
	 */
	public function update_ref_code( int $user_id ): void {
		if ( ! current_user_can( 'promote_users' ) || ! current_user_can( 'edit_user', $user_id ) ) {
			return;
		}

		if ( ! isset( $_POST['wrc_update_ref_code_nonce'], $_POST['wrc_new_ref_code'] ) ) {
			return;
		}

		$nonce = sanitize_text_field( wp_unslash( $_POST['wrc_update_ref_code_nonce'] ) );
		if ( ! wp_verify_nonce( $nonce, 'update_ref_code' ) ) {
			return;
		}

		$new_ref_code = sanitize_text_field( wp_unslash( $_POST['wrc_new_ref_code'] ) );

		if ( empty( $new_ref_code ) ) {
			return;
		}

		( new WP_Refer_Code( $user_id ) )->update_ref_code( $new_ref_code );
	}

	/**
	 * Validate submitted ref code.
	 *
	 * @param WP_Error $errors Error object.
	 * @param bool     $update Whether this is a user update.
	 * @param object   $user   User object (stdClass from WP core).
	 *
	 * @return void
	 */
	public function validate_ref_code( WP_Error $errors, bool $update, object $user ): void {
		if ( ! $update ) {
			return;
		}

		if ( ! isset( $_POST['wrc_update_ref_code_nonce'], $_POST['wrc_new_ref_code'] ) ) {
			return;
		}

		$nonce = sanitize_text_field( wp_unslash( $_POST['wrc_update_ref_code_nonce'] ) );
		if ( ! wp_verify_nonce( $nonce, 'update_ref_code' ) ) {
			return;
		}

		$new_ref_code = sanitize_text_field( wp_unslash( $_POST['wrc_new_ref_code'] ) );

		if ( empty( $new_ref_code ) ) {
			return;
		}

		$ref_code_owner_id = WP_Refer_Code::get_user_id_by_ref_code( $new_ref_code );
		if ( false === $ref_code_owner_id ) {
			return;
		}

		if ( isset( $user->ID ) && $ref_code_owner_id !== (int) $user->ID ) {
			$errors->add( 'unique-ref-code', __( 'That referral code is already assigned to another user.', 'wp-referral-code' ) );
		}
	}

	/**
	 * Handles AJAX request to delete referral relation.
	 *
	 * @return void
	 */
	public function ajax_delete_user_relation(): void {
		[ $to_delete_user_id, $referrer_id ] = $this->ajax_relation_request_validation( 'wp_referral_code_delete_user_relation_nonce' );

		wp_referral_code_delete_relation( $to_delete_user_id, $referrer_id );
		wp_send_json_success(
			[
				'done',
				$referrer_id,
				$to_delete_user_id,
			]
		);
	}

	/**
	 * Handles AJAX request to manually add referral relation.
	 *
	 * @return void
	 */
	public function ajax_add_user_relation(): void {
		[ $to_add_user_id, $referrer_id ] = $this->ajax_relation_request_validation( 'wp_referral_code_add_user_relation_nonce' );

		if ( $to_add_user_id === $referrer_id ) {
			wp_send_json_error(
				[
					'error' => __( 'A user cannot be added as their own referrer.', 'wp-referral-code' ),
				],
				200
			);
		}

		$already_has_referrer = ! empty( get_user_meta( $to_add_user_id, WP_Refer_Code::META_REFERRER_ID, true ) );

		if ( $already_has_referrer ) {
			wp_send_json_error(
				[
					'error' => __( 'This user already has a referrer. Remove their existing relation first.', 'wp-referral-code' ),
				],
				200
			);
		}

		// Set referrer as inviter of new user.
		update_user_meta( $to_add_user_id, WP_Refer_Code::META_REFERRER_ID, $referrer_id );

		// Adding new user to referrer invited list.
		wp_referral_code_add_user_to_referrer_invite_list( $to_add_user_id, $referrer_id );
		do_action( 'wp_referral_code_manual_user_added', $to_add_user_id, $referrer_id );

		wp_send_json_success(
			[
				'done',
				$referrer_id,
				$to_add_user_id,
			]
		);
	}

	/**
	 * Adds custom profile fields.
	 *
	 * @param WP_User $user User object.
	 *
	 * @return void
	 * @since  1.0.0
	 * @access public
	 */
	public function profile_fields( WP_User $user ): void {
		if ( ! current_user_can( 'promote_users' ) || ! current_user_can( 'edit_user', $user->ID ) ) {
			return;
		}

		$user_id  = $user->ID;
		$ref_code = new WP_Refer_Code( $user_id );

		ob_start();
		?>
		<h2 id="wp-referral-code-user-edit"><?php esc_html_e( 'WP Referral Code', 'wp-referral-code' ); ?></h2>
		<?php wp_nonce_field( 'update_ref_code', 'wrc_update_ref_code_nonce' ); ?>
		<table class="form-table wrc-user-profile-table" role="presentation">
			<tbody>
				<?php
				include WP_REFERRAL_CODE_PATH . '/admin/partials/wp-referral-code-admin-update-ref-code.php';
				include WP_REFERRAL_CODE_PATH . '/admin/partials/wp-referral-code-admin-invited-users.php';
				?>
			</tbody>
		</table>
		<?php
		// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped
		echo ob_get_clean();
		// phpcs:enable
	}

	/**
	 * Returns a readable display name for a user with fallback to display_name and user_login.
	 *
	 * @param WP_User $user User object.
	 *
	 * @return string
	 */
	public static function format_user_name( WP_User $user ): string {
		$full_name = trim( (string) $user->first_name . ' ' . (string) $user->last_name );
		if ( '' !== $full_name ) {
			return $full_name;
		}

		$display_name = trim( (string) $user->display_name );
		if ( '' !== $display_name ) {
			return $display_name;
		}

		return (string) $user->user_login;
	}

	/**
	 * Returns the instance.
	 *
	 * @return Shalior_Grs_User_Edit
	 * @since  1.0.0
	 * @access public
	 */
	public static function get_instance(): self {
		self::$instance ??= new self();

		return self::$instance;
	}

	/**
	 * Validates nonce, capabilities, and target users for relation AJAX endpoints.
	 *
	 * @param string $nonce_action Nonce action name.
	 *
	 * @return int[] Tuple of [ $user_id, $referrer_id ].
	 */
	private function ajax_relation_request_validation( string $nonce_action ): array {
		check_ajax_referer( $nonce_action, 'nonce', true );

		$data        = wp_unslash( $_POST );
		$user_id     = isset( $data['user_id'] ) ? absint( $data['user_id'] ) : 0;
		$referrer_id = isset( $data['referrer_id'] ) ? absint( $data['referrer_id'] ) : 0;

		if ( ! current_user_can( 'promote_users' ) || ! current_user_can( 'edit_user', $user_id ) || ! current_user_can( 'edit_user', $referrer_id ) ) {
			wp_send_json_error(
				[ 'error' => __( 'Unauthorized request.', 'wp-referral-code' ) ],
				403
			);
		}

		if ( false === get_user_by( 'id', $user_id ) || false === get_user_by( 'id', $referrer_id ) ) {
			wp_send_json_error(
				[
					'error' => __( 'Invalid data', 'wp-referral-code' ),
				],
				422
			);
		}

		return [ $user_id, $referrer_id ];
	}
}

Shalior_Grs_User_Edit::get_instance();
