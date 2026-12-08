<?php
/**
 * Integration tests for admin users list columns/sorting and user edit validation.
 *
 * @package WP_Referral_Code
 */

class AdminUsersAndEditTest extends WP_UnitTestCase {

	public function tear_down() {
		unset( $_POST['wrc_update_ref_code_nonce'], $_POST['wrc_new_ref_code'], $_SERVER['REQUEST_URI'] );
		wp_set_current_user( 0 );
		set_current_screen( 'front' );
		parent::tear_down();
	}

	public function test_users_columns_fill_cells_handles_counts_and_deleted_referrer(): void {
		$admin_id    = self::factory()->user->create( [ 'role' => 'administrator' ] );
		$referrer_id = self::factory()->user->create( [ 'user_login' => 'col_referrer' ] );
		$invited_id  = self::factory()->user->create();

		wp_set_current_user( $admin_id );
		set_current_screen( 'users' );
		$_SERVER['REQUEST_URI'] = '/wp-admin/users.php';

		update_user_meta( $invited_id, WP_Refer_Code::META_REFERRER_ID, $referrer_id );
		wp_referral_code_add_user_to_referrer_invite_list( $invited_id, $referrer_id );

		$columns = new WP_Referral_Code_Users_Columns();

		$this->assertSame( '1', $columns->fill_cells( '', 'invited_users_count', $referrer_id ) );
		$invited_by_html = $columns->fill_cells( '', 'invited_by', $invited_id );
		$this->assertStringContainsString( 'col_referrer', $invited_by_html );

		// Deleting the referrer should gracefully return empty string instead of throwing/notice.
		wp_delete_user( $referrer_id );
		$this->assertSame( '', $columns->fill_cells( '', 'invited_by', $invited_id ) );
	}

	public function test_users_columns_sort_by_invite_count_orders_desc_and_asc(): void {
		$admin_id = self::factory()->user->create( [ 'role' => 'administrator' ] );
		$user_0   = self::factory()->user->create( [ 'user_login' => 'sort_zero' ] );
		$user_1   = self::factory()->user->create( [ 'user_login' => 'sort_one' ] );
		$user_2   = self::factory()->user->create( [ 'user_login' => 'sort_two' ] );

		$ref_1 = new WP_Refer_Code( $user_1 );
		$ref_2 = new WP_Refer_Code( $user_2 );

		$_COOKIE['refer_code'] = $ref_1->get_ref_code();
		self::factory()->user->create();

		$_COOKIE['refer_code'] = $ref_2->get_ref_code();
		self::factory()->user->create();
		$_COOKIE['refer_code'] = $ref_2->get_ref_code();
		self::factory()->user->create();

		wp_set_current_user( $admin_id );
		set_current_screen( 'users' );

		$columns = new WP_Referral_Code_Users_Columns();
		add_action( 'pre_user_query', [ $columns, 'sort_by_invite_count' ] );

		$desc_query = new WP_User_Query(
			[
				'include' => [ $user_0, $user_1, $user_2 ],
				'orderby' => 'invited_users_count',
				'order'   => 'DESC',
				'fields'  => 'ID',
			]
		);
		$desc_ids   = array_map( 'intval', $desc_query->get_results() );
		$this->assertSame( [ $user_2, $user_1, $user_0 ], $desc_ids );

		$asc_query = new WP_User_Query(
			[
				'include' => [ $user_0, $user_1, $user_2 ],
				'orderby' => 'invited_users_count',
				'order'   => 'ASC',
				'fields'  => 'ID',
			]
		);
		$asc_ids   = array_map( 'intval', $asc_query->get_results() );
		$this->assertSame( [ $user_0, $user_1, $user_2 ], $asc_ids );

		remove_action( 'pre_user_query', [ $columns, 'sort_by_invite_count' ] );
	}

	public function test_user_edit_validate_ref_code_rejects_duplicate_and_allows_own(): void {
		$admin_id = self::factory()->user->create( [ 'role' => 'administrator' ] );
		wp_set_current_user( $admin_id );
		set_current_screen( 'user-edit' );

		$owner_id = self::factory()->user->create();
		$other_id = self::factory()->user->create();
		$owner    = new WP_Refer_Code( $owner_id );
		$other    = new WP_Refer_Code( $other_id );

		$user_edit = new Shalior_Grs_User_Edit();

		$_POST['wrc_update_ref_code_nonce'] = wp_create_nonce( 'update_ref_code' );

		// Duplicate owned by another user -> error.
		$_POST['wrc_new_ref_code'] = $other->get_ref_code();
		$errors                    = new WP_Error();
		$user_obj                  = (object) [ 'ID' => $owner_id ];
		$user_edit->validate_ref_code( $errors, true, $user_obj );
		$this->assertContains( 'unique-ref-code', $errors->get_error_codes() );

		// Own code -> allowed.
		$_POST['wrc_new_ref_code'] = $owner->get_ref_code();
		$own_errors                = new WP_Error();
		$user_edit->validate_ref_code( $own_errors, true, $user_obj );
		$this->assertEmpty( $own_errors->get_error_codes() );

		// Missing field -> no errors or warnings.
		unset( $_POST['wrc_new_ref_code'] );
		$missing_errors = new WP_Error();
		$user_edit->validate_ref_code( $missing_errors, true, $user_obj );
		$this->assertEmpty( $missing_errors->get_error_codes() );
	}

	public function test_profile_screen_shows_referral_info_for_admins_only(): void {
		$admin_id      = self::factory()->user->create( [ 'role' => 'administrator' ] );
		$subscriber_id = self::factory()->user->create( [ 'role' => 'subscriber' ] );

		set_current_screen( 'profile' );
		$_SERVER['REQUEST_URI'] = '/wp-admin/profile.php';

		$user_edit   = new Shalior_Grs_User_Edit();
		$search_user = new Shalior_Search_User();

		$this->assertNotFalse( has_action( 'load-profile.php', [ $user_edit, 'load_user_edit' ] ) );
		$this->assertNotFalse( has_action( 'load-user-edit.php', [ $user_edit, 'load_user_edit' ] ) );
		$this->assertNotFalse( has_action( 'load-profile.php', [ $search_user, 'load_user_edit' ] ) );
		$this->assertNotFalse( has_action( 'load-user-edit.php', [ $search_user, 'load_user_edit' ] ) );

		// Subscribers should not get profile fields hooked on load-profile.php.
		wp_set_current_user( $subscriber_id );
		$user_edit->load_user_edit();
		$this->assertFalse( has_action( 'show_user_profile', [ $user_edit, 'profile_fields' ] ) );

		// Administrators should get profile fields hooked and rendered on show_user_profile.
		wp_set_current_user( $admin_id );
		$user_edit->load_user_edit();
		$this->assertNotFalse( has_action( 'show_user_profile', [ $user_edit, 'profile_fields' ] ) );

		$admin_user = get_userdata( $admin_id );
		$ref_code   = ( new WP_Refer_Code( $admin_id ) )->get_ref_code();

		ob_start();
		$user_edit->profile_fields( $admin_user );
		$output = ob_get_clean();

		$this->assertStringContainsString( 'wp-referral-code-user-edit', $output );
		$this->assertStringContainsString( 'wrc-user-profile-table', $output );
		$this->assertStringContainsString( 'wrc_new_ref_code', $output );
		$this->assertStringContainsString( 'wrc-copy-ref-link', $output );
		$this->assertStringContainsString( $ref_code, $output );
		$this->assertTrue( wp_style_is( 'wp-referral-code-user-edit', 'enqueued' ) );

		// Format user name falls back cleanly when first/last name are empty.
		$fallback_user_id = self::factory()->user->create(
			[
				'user_login'   => 'noname_user',
				'display_name' => 'NoName Display',
				'first_name'   => '',
				'last_name'    => '',
			]
		);
		$fallback_user    = get_userdata( $fallback_user_id );
		$this->assertSame( 'NoName Display', Shalior_Grs_User_Edit::format_user_name( $fallback_user ) );

		// Clean up hooks added by test instances.
		remove_action( 'load-user-edit.php', [ $user_edit, 'load_user_edit' ] );
		remove_action( 'load-profile.php', [ $user_edit, 'load_user_edit' ] );
		remove_action( 'load-user-edit.php', [ $search_user, 'load_user_edit' ] );
		remove_action( 'load-profile.php', [ $search_user, 'load_user_edit' ] );
		remove_action( 'show_user_profile', [ $user_edit, 'profile_fields' ], 1 );
		remove_action( 'edit_user_profile', [ $user_edit, 'profile_fields' ], 1 );
		remove_action( 'profile_update', [ $user_edit, 'update_ref_code' ], 10 );
		remove_action( 'user_profile_update_errors', [ $user_edit, 'validate_ref_code' ], 10 );
	}
}
