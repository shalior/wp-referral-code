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

	public function test_shortcode_returns_empty_for_logged_out_users() {
		wp_set_current_user( 0 );

		$this->assertSame( '', do_shortcode( '[wp-referral-code var="ref_code"]' ) );
		$this->assertSame( '', do_shortcode( '[wp-referral-code var="ref_link"]' ) );
		$this->assertSame( '', do_shortcode( '[wp-referral-code var="invited_count"]' ) );
	}

	public function test_shortcode_outputs_ref_code_and_ref_link_for_logged_in_user() {
		$user_id = self::factory()->user->create();
		$ref     = new WP_Refer_Code( $user_id );
		wp_set_current_user( $user_id );

		$code_output = do_shortcode( '[wp-referral-code var="ref_code"]' );
		$link_output = do_shortcode( '[wp-referral-code var="ref_link"]' );

		$this->assertSame( $ref->get_ref_code(), $code_output );
		$this->assertStringContainsString( 'ref=' . $ref->get_ref_code(), $link_output );
	}

	public function test_shortcode_outputs_invited_count_and_invited_list() {
		$referrer_id = self::factory()->user->create();
		$referrer    = new WP_Refer_Code( $referrer_id );
		wp_set_current_user( $referrer_id );

		$this->assertSame( '0', do_shortcode( '[wp-referral-code var="invited_count"]' ) );
		$this->assertStringContainsString( 'wrc-empty-invite-list-message', do_shortcode( '[wp-referral-code var="invited_list"]' ) );

		$_COOKIE['refer_code'] = $referrer->get_ref_code();
		$first_user            = self::factory()->user->create_and_get( array( 'user_login' => 'invited_one' ) );

		$_COOKIE['refer_code'] = $referrer->get_ref_code();
		$second_user           = self::factory()->user->create_and_get( array( 'user_login' => 'invited_two' ) );

		$this->assertSame( '2', do_shortcode( '[wp-referral-code var="invited_count"]' ) );

		$list_output = do_shortcode( '[wp-referral-code var="invited_list"]' );
		$this->assertStringContainsString( $first_user->user_login, $list_output );
		$this->assertStringContainsString( $second_user->user_login, $list_output );
	}
}
