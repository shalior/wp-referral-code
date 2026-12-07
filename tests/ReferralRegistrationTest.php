<?php
/**
 * Integration tests for the core referral registration and relation flows.
 *
 * @package WP_Referral_Code
 */

class ReferralRegistrationTest extends WP_UnitTestCase {

	public function tear_down() {
		unset( $_COOKIE['refer_code'], $_GET['ref'], $GLOBALS['wrc_test_cookies'] );
		delete_option( WP_Referral_Code::OPTION_NAME );
		parent::tear_down();
	}

	public function test_ref_query_param_sets_cookie_and_links_registration(): void {
		$referrer_id = self::factory()->user->create();
		$referrer    = new WP_Refer_Code( $referrer_id );
		$ref_code    = $referrer->get_ref_code();

		$before_called = 0;
		$after_called  = 0;

		$before_cb = static function () use ( &$before_called ): void {
			$before_called++;
		};
		$after_cb  = static function () use ( &$after_called ): void {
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
		$this->assertSame( $referrer_id, $invited->get_referrer_id() );
		$this->assertContains( $invited_id, $referrer->get_invited_users_id() );
		$this->assertArrayNotHasKey( 'refer_code', $_COOKIE );
		$this->assertSame( 1, $before_called );
		$this->assertSame( 1, $after_called );
	}

	public function test_registration_with_invalid_referral_code_does_not_link_user(): void {
		$_COOKIE['refer_code'] = 'nonexistent-code-999';
		$user_id               = self::factory()->user->create();

		$ref = new WP_Refer_Code( $user_id );

		$this->assertNotEmpty( $ref->get_ref_code() );
		$this->assertFalse( $ref->get_referrer_id() );
		$this->assertArrayNotHasKey( 'refer_code', $_COOKIE );
	}

	public function test_validate_submission_filter_can_reject_referral(): void {
		$referrer_id = self::factory()->user->create();
		$referrer    = new WP_Refer_Code( $referrer_id );

		$reject_cb = static fn(): bool => false;
		add_filter( 'wp_referral_code_validate_submission', $reject_cb );

		$_COOKIE['refer_code'] = $referrer->get_ref_code();
		$invited_id            = self::factory()->user->create();

		remove_filter( 'wp_referral_code_validate_submission', $reject_cb );

		$invited = new WP_Refer_Code( $invited_id );

		$this->assertFalse( $invited->get_referrer_id() );
		$this->assertNotContains( $invited_id, $referrer->get_invited_users_id() );
	}

	public function test_new_user_ref_code_filter_overrides_cookie(): void {
		$referrer_id = self::factory()->user->create();
		$referrer    = new WP_Refer_Code( $referrer_id );

		$override_cb = static fn(): string => $referrer->get_ref_code();
		add_filter( 'wp_referral_code_new_user_ref_code', $override_cb );

		unset( $_COOKIE['refer_code'] );
		$invited_id = self::factory()->user->create();

		remove_filter( 'wp_referral_code_new_user_ref_code', $override_cb );

		$invited = new WP_Refer_Code( $invited_id );

		$this->assertSame( $referrer_id, $invited->get_referrer_id() );
		$this->assertContains( $invited_id, $referrer->get_invited_users_id() );
	}

	public function test_delete_relation_removes_meta_and_fires_hook(): void {
		$referrer_id = self::factory()->user->create();
		$referrer    = new WP_Refer_Code( $referrer_id );

		$_COOKIE['refer_code'] = $referrer->get_ref_code();
		$invited_id            = self::factory()->user->create();

		$deleted_args = [];
		$after_cb     = static function ( int $deleted_user_id, int $deleted_referrer_id ) use ( &$deleted_args ): void {
			$deleted_args = [ $deleted_user_id, $deleted_referrer_id ];
		};
		add_action( 'wp_referral_code_after_relation_deleted', $after_cb, 10, 2 );

		wp_referral_code_delete_relation( $invited_id, $referrer_id );

		remove_action( 'wp_referral_code_after_relation_deleted', $after_cb, 10 );

		$invited = new WP_Refer_Code( $invited_id );

		$this->assertFalse( $invited->get_referrer_id() );
		$this->assertFalse( metadata_exists( 'user', $invited_id, WP_Refer_Code::META_REFERRER_ID ) );
		$this->assertNotContains( $invited_id, $referrer->get_invited_users_id() );
		$this->assertSame( [ $invited_id, $referrer_id ], $deleted_args );
	}

	public function test_empty_ref_query_param_does_not_set_cookie(): void {
		$_GET['ref'] = '   ';
		WP_Referral_Code::get_instance()->init();

		$this->assertArrayNotHasKey( 'refer_code', $GLOBALS['wrc_test_cookies'] ?? [] );
	}

	public function test_get_options_merges_partial_saved_options_with_defaults(): void {
		update_option( WP_Referral_Code::OPTION_NAME, [ 'code_length' => 8 ] );

		$options = WP_Referral_Code::get_options();

		$this->assertSame( 8, $options['code_length'] );
		$this->assertSame( WP_Referral_Code::DEFAULT_EXPIRATION_TIME, $options['expiration_time'] );
		$this->assertSame( '1', $options['show_referral_info_columns'] );
		$this->assertNotEmpty( $options['register_url'] );
	}
}
