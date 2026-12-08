<?php
/**
 * Integration tests for the [wp-referral-code] shortcode.
 *
 * @package WP_Referral_Code
 */

class ShortcodeTest extends WP_UnitTestCase {

	public function tear_down() {
		unset( $_COOKIE['refer_code'] );
		wp_set_current_user( 0 );
		parent::tear_down();
	}

	public function test_shortcode_returns_empty_for_logged_out_users(): void {
		wp_set_current_user( 0 );

		$this->assertSame( '', do_shortcode( '[wp-referral-code var="ref_code"]' ) );
		$this->assertSame( '', do_shortcode( '[wp-referral-code var="ref_link"]' ) );
		$this->assertSame( '', do_shortcode( '[wp-referral-code var="invited_count"]' ) );
	}

	public function test_shortcode_handles_missing_or_unknown_var_attribute(): void {
		$user_id = self::factory()->user->create();
		wp_set_current_user( $user_id );

		$this->assertSame( '', do_shortcode( '[wp-referral-code]' ) );
		$this->assertSame( '', do_shortcode( '[wp-referral-code var="unknown_var"]' ) );
	}

	public function test_shortcode_outputs_ref_code_and_ref_link_for_logged_in_user(): void {
		$user_id = self::factory()->user->create();
		$ref     = new WP_Refer_Code( $user_id );
		wp_set_current_user( $user_id );

		$code_output = do_shortcode( '[wp-referral-code var="ref_code"]' );
		$link_output = do_shortcode( '[wp-referral-code var="ref_link"]' );

		$this->assertSame( $ref->get_ref_code(), $code_output );
		$this->assertStringContainsString( 'ref=' . $ref->get_ref_code(), $link_output );
	}

	public function test_shortcode_outputs_invited_count_and_invited_list(): void {
		$referrer_id = self::factory()->user->create();
		$referrer    = new WP_Refer_Code( $referrer_id );
		wp_set_current_user( $referrer_id );

		$this->assertSame( '0', do_shortcode( '[wp-referral-code var="invited_count"]' ) );
		$this->assertStringContainsString( 'wrc-empty-invite-list-message', do_shortcode( '[wp-referral-code var="invited_list"]' ) );

		$_COOKIE['refer_code'] = $referrer->get_ref_code();
		$first_user            = self::factory()->user->create_and_get( [ 'user_login' => 'invited_one' ] );

		$_COOKIE['refer_code'] = $referrer->get_ref_code();
		$second_user           = self::factory()->user->create_and_get( [ 'user_login' => 'invited_two' ] );

		$this->assertSame( '2', do_shortcode( '[wp-referral-code var="invited_count"]' ) );

		$list_output = do_shortcode( '[wp-referral-code var="invited_list"]' );
		$this->assertStringContainsString( $first_user->user_login, $list_output );
		$this->assertStringContainsString( $second_user->user_login, $list_output );
	}

	public function test_shortcode_outputs_most_referring_users_with_single_tbody_and_skips_deleted(): void {
		$top_referrer_id    = self::factory()->user->create( [ 'user_login' => 'top_ref_user' ] );
		$second_referrer_id = self::factory()->user->create( [ 'user_login' => 'second_ref_user' ] );
		$deleted_referrer   = self::factory()->user->create( [ 'user_login' => 'deleted_ref_user' ] );

		$top_ref    = new WP_Refer_Code( $top_referrer_id );
		$second_ref = new WP_Refer_Code( $second_referrer_id );

		// Create 2 referrals for top_ref, 1 for second_ref, 1 deleted relation, and 1 orphaned referrer ID.
		$_COOKIE['refer_code'] = $top_ref->get_ref_code();
		self::factory()->user->create();
		$_COOKIE['refer_code'] = $top_ref->get_ref_code();
		self::factory()->user->create();

		$_COOKIE['refer_code'] = $second_ref->get_ref_code();
		$removed_invited_id    = self::factory()->user->create();
		$_COOKIE['refer_code'] = $second_ref->get_ref_code();
		self::factory()->user->create();
		wp_referral_code_delete_relation( $removed_invited_id, $second_referrer_id );

		$orphan_invited = self::factory()->user->create();
		update_user_meta( $orphan_invited, WP_Refer_Code::META_REFERRER_ID, $deleted_referrer );
		wp_delete_user( $deleted_referrer );

		wp_set_current_user( $top_referrer_id );
		$output = do_shortcode( '[wp-referral-code var="most_referring_users"]' );

		$this->assertSame( 1, substr_count( $output, '<tbody class="wrc-most-referring-tbody">' ) );
		$this->assertStringContainsString( 'top_ref_user', $output );
		$this->assertStringContainsString( 'second_ref_user', $output );
		$this->assertStringNotContainsString( 'deleted_ref_user', $output );
		$this->assertLessThan( strpos( $output, 'second_ref_user' ), strpos( $output, 'top_ref_user' ) );
	}

	public function test_shortcode_outputs_copy_ref_link_box(): void {
		$user_id = self::factory()->user->create();
		$ref     = new WP_Refer_Code( $user_id );
		wp_set_current_user( $user_id );

		$output = do_shortcode( '[wp-referral-code var="copy_ref_link"]' );

		$this->assertStringContainsString( 'wprc-copy-link', $output );
		$this->assertStringContainsString( $ref->get_ref_code(), $output );
	}

	public function test_shortcode_logged_out_message_option(): void {
		wp_set_current_user( 0 );

		$output = do_shortcode( '[wp-referral-code var="ref_code" logged_out_message="Please sign in"]' );
		$this->assertStringContainsString( 'wrc-logged-out-message', $output );
		$this->assertStringContainsString( 'Please sign in', $output );
	}

	public function test_shortcode_ref_code_custom_options(): void {
		$user_id = self::factory()->user->create();
		$ref     = new WP_Refer_Code( $user_id );
		wp_set_current_user( $user_id );

		$wrapped = do_shortcode( '[wp-referral-code var="ref_code" prefix="Code: " suffix="!" tag="code"]' );
		$this->assertStringContainsString( '<code class="wrc-ref-code">', $wrapped );
		$this->assertStringContainsString( 'Code: ', $wrapped );
		$this->assertStringContainsString( $ref->get_ref_code(), $wrapped );

		$clickable = do_shortcode( '[wp-referral-code var="ref_code" copy_on_click="true" copied_text="Done!"]' );
		$this->assertStringContainsString( 'wrc-copy-on-click', $clickable );
		$this->assertStringContainsString( 'data-clipboard-text="' . esc_attr( $ref->get_ref_code() ) . '"', $clickable );
		$this->assertStringContainsString( 'data-copied-text="Done!"', $clickable );
	}

	public function test_shortcode_ref_link_custom_options(): void {
		$user_id = self::factory()->user->create();
		$ref     = new WP_Refer_Code( $user_id );
		wp_set_current_user( $user_id );

		$output = do_shortcode( '[wp-referral-code var="ref_link" as_link="true" link_text="Invite Friends" open_in_new_tab="true" prefix="Share: "]' );
		$this->assertStringContainsString( 'Share: ', $output );
		$this->assertStringContainsString( '<a class="wrc-ref-link"', $output );
		$this->assertStringContainsString( 'ref=' . $ref->get_ref_code(), $output );
		$this->assertStringContainsString( 'target="_blank"', $output );
		$this->assertStringContainsString( 'rel="noopener noreferrer"', $output );
		$this->assertStringContainsString( '>Invite Friends</a>', $output );
	}

	public function test_shortcode_invited_count_custom_options(): void {
		$referrer_id = self::factory()->user->create();
		$referrer    = new WP_Refer_Code( $referrer_id );
		wp_set_current_user( $referrer_id );

		$zero = do_shortcode( '[wp-referral-code var="invited_count" zero_text="No invites yet"]' );
		$this->assertStringContainsString( 'No invites yet', $zero );

		$_COOKIE['refer_code'] = $referrer->get_ref_code();
		self::factory()->user->create();

		$singular = do_shortcode( '[wp-referral-code var="invited_count" prefix="Total: " singular_label=" friend" plural_label=" friends"]' );
		$this->assertSame( 'Total: 1 friend', $singular );

		$_COOKIE['refer_code'] = $referrer->get_ref_code();
		self::factory()->user->create();

		$plural = do_shortcode( '[wp-referral-code var="invited_count" prefix="Total: " singular_label=" friend" plural_label=" friends"]' );
		$this->assertSame( 'Total: 2 friends', $plural );
	}

	public function test_shortcode_invited_list_custom_options(): void {
		$referrer_id = self::factory()->user->create();
		$referrer    = new WP_Refer_Code( $referrer_id );
		wp_set_current_user( $referrer_id );

		$empty = do_shortcode( '[wp-referral-code var="invited_list" empty_message="Nothing here"]' );
		$this->assertStringContainsString( 'Nothing here', $empty );

		$_COOKIE['refer_code'] = $referrer->get_ref_code();
		self::factory()->user->create(
			[
				'user_login'   => 'first_invited',
				'display_name' => 'First Person',
			]
		);

		$_COOKIE['refer_code'] = $referrer->get_ref_code();
		self::factory()->user->create(
			[
				'user_login'   => 'second_invited',
				'display_name' => 'Second Person',
			]
		);

		$output = do_shortcode( '[wp-referral-code var="invited_list" list_style="ol" display_field="display_name" show_avatar="true" show_date="true" order="desc" limit="1"]' );
		$this->assertStringContainsString( '<ol class="wrc-invited-users wrc-has-avatars">', $output );
		$this->assertStringContainsString( 'Second Person', $output );
		$this->assertStringNotContainsString( 'First Person', $output );
		$this->assertStringContainsString( 'wrc-invited-user-date', $output );
		$this->assertStringContainsString( 'wrc-avatar', $output );
	}

	public function test_shortcode_most_referring_users_custom_options(): void {
		$top_id = self::factory()->user->create(
			[
				'user_login'   => 'leader_login',
				'display_name' => 'Leader Display',
			]
		);
		$top    = new WP_Refer_Code( $top_id );

		$_COOKIE['refer_code'] = $top->get_ref_code();
		self::factory()->user->create();

		wp_set_current_user( 0 );
		$hidden_for_guest = do_shortcode( '[wp-referral-code var="most_referring_users"]' );
		$this->assertSame( '', $hidden_for_guest );

		$guest_allowed = do_shortcode( '[wp-referral-code var="most_referring_users" show_to_guests="true" display_field="display_name" show_rank="true" rank_heading="Pos" user_heading="Member" count_heading="Invites" striped="true" limit="5"]' );
		$this->assertStringContainsString( 'wrc-table-striped', $guest_allowed );
		$this->assertStringContainsString( 'Pos', $guest_allowed );
		$this->assertStringContainsString( 'Member', $guest_allowed );
		$this->assertStringContainsString( 'Invites', $guest_allowed );
		$this->assertStringContainsString( 'Leader Display', $guest_allowed );
	}

	public function test_shortcode_copy_ref_link_custom_options(): void {
		$user_id = self::factory()->user->create();
		$ref     = new WP_Refer_Code( $user_id );
		wp_set_current_user( $user_id );

		$output = do_shortcode( '[wp-referral-code var="copy_ref_link" copy_target="ref_code" label="Your Invite Code" button_text="Copy Code" show_icon="false" copied_text="Saved!" button_position="left" button_bg_color="#112233" button_text_color="#ffffff" border_radius="8"]' );

		$this->assertStringContainsString( 'Your Invite Code', $output );
		$this->assertStringContainsString( 'Copy Code', $output );
		$this->assertStringNotContainsString( '<svg', $output );
		$this->assertStringContainsString( 'wrc-btn-left', $output );
		$this->assertStringContainsString( 'data-copied-text="Saved!"', $output );
		$this->assertStringContainsString( 'data-clipboard-text="' . esc_attr( $ref->get_ref_code() ) . '"', $output );
		$this->assertStringContainsString( '--wrc-copy-btn-bg:#112233', $output );
		$this->assertStringContainsString( '--wrc-copy-radius:8px', $output );
	}
}
