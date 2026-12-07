<?php
/**
 * Integration tests for the core referral registration and relation flows.
 *
 * @package WP_Referral_Code
 */

class ReferralRegistrationTest extends WP_UnitTestCase {

	public function tear_down() {
		unset( $_COOKIE['refer_code'], $_GET['ref'], $GLOBALS['wrc_test_cookies'] );
		parent::tear_down();
	}

	public function test_ref_query_param_sets_cookie_and_links_registration() {
		$referrer_id = self::factory()->user->create();
		$referrer    = new WP_Refer_Code( $referrer_id );
		$ref_code    = $referrer->get_ref_code();

		$before_called = 0;
		$after_called  = 0;

		$before_cb = function () use ( &$before_called ) {
			$before_called++;
		};
		$after_cb  = function () use ( &$after_called ) {
			$after_called++;
		};

		add_action( 'wp_referral_code_before_refer_submitted', $before_cb, 10, 3 );
		add_action( 'wp_referral_code_after_refer_submitted', $after_cb, 10, 3 );

		$_GET['ref'] = $ref_code;
		WP_Referral_Code::get_instance()->init();

		$this->assertArrayHasKey( 'refer_code', $GLOBALS['wrc_test_cookies'] );
		$this->assertSame( $ref_code, $GLOBALS['wrc_test_cookies']['refer_code']['value'] );
		$this->assertGreaterThan( time(), $GLOBALS['wrc_test_cookies']['refer_code']['expire'] );

		$_COOKIE['refer_code'] = $GLOBALS['wrc_test_cookies']['refer_code']['value'];
		$invited_id            = self::factory()->user->create();

		remove_action( 'wp_referral_code_before_refer_submitted', $before_cb, 10 );
		remove_action( 'wp_referral_code_after_refer_submitted', $after_cb, 10 );

		$invited = new WP_Refer_Code( $invited_id );

		$this->assertNotEmpty( $invited->get_ref_code() );
		$this->assertNotEquals( $ref_code, $invited->get_ref_code() );
		$this->assertEquals( $referrer_id, (int) $invited->get_referrer_id() );
		$this->assertContains( $invited_id, $referrer->get_invited_users_id() );
		$this->assertArrayNotHasKey( 'refer_code', $_COOKIE );
		$this->assertSame( 1, $before_called );
		$this->assertSame( 1, $after_called );
	}

	public function test_registration_with_invalid_referral_code_does_not_link_user() {
		$_COOKIE['refer_code'] = 'nonexistent-code-999';
		$user_id               = self::factory()->user->create();

		$ref = new WP_Refer_Code( $user_id );

		$this->assertNotEmpty( $ref->get_ref_code() );
		$this->assertEmpty( $ref->get_referrer_id() );
		$this->assertArrayNotHasKey( 'refer_code', $_COOKIE );
	}

	public function test_delete_relation_removes_referrer_and_invited_link() {
		$referrer_id = self::factory()->user->create();
		$referrer    = new WP_Refer_Code( $referrer_id );

		$_COOKIE['refer_code'] = $referrer->get_ref_code();
		$invited_id            = self::factory()->user->create();

		wp_referral_code_delete_relation( $invited_id, $referrer_id );

		$invited = new WP_Refer_Code( $invited_id );

		$this->assertEmpty( $invited->get_referrer_id() );
		$this->assertNotContains( $invited_id, $referrer->get_invited_users_id() );
	}
}
