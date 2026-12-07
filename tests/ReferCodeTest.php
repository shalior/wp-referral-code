<?php
/**
 * Integration tests for WP_Refer_Code, generator, and helper functions.
 *
 * @package WP_Referral_Code
 */

class ReferCodeTest extends WP_UnitTestCase {

	public function set_up() {
		parent::set_up();
	}

	public function test_user_factory(): void {
		$user = self::factory()->user->create_and_get();

		$this->assertInstanceOf( WP_User::class, $user );
	}

	public function test_it_can_create_a_refer_code_for_user(): void {
		remove_action( 'user_register', 'wp_referral_code_handle_new_registration', 20 );
		$user = self::factory()->user->create_and_get();

		$this->assertEmpty( $user->get( WP_Refer_Code::META_REF_CODE ) );

		$ref_code_instance = new WP_Refer_Code( $user->ID );
		$ref_code          = $ref_code_instance->get_ref_code();

		$this->assertNotEmpty( $ref_code );
		add_action( 'user_register', 'wp_referral_code_handle_new_registration', 20, 1 );
	}

	public function test_constructor_throws_for_invalid_user_id(): void {
		$this->expectException( RuntimeException::class );
		new WP_Refer_Code( 99999999 );
	}

	public function test_get_user_id_by_ref_code(): void {
		$user_id  = self::factory()->user->create();
		$ref      = new WP_Refer_Code( $user_id );
		$ref_code = $ref->get_ref_code();

		$this->assertSame( $user_id, WP_Refer_Code::get_user_id_by_ref_code( $ref_code ) );
		$this->assertFalse( WP_Refer_Code::get_user_id_by_ref_code( 'nonexistent-ref-code' ) );
		$this->assertFalse( WP_Refer_Code::get_user_id_by_ref_code( '' ) );
	}

	public function test_update_ref_code_and_get_ref_link_with_custom_query_filter(): void {
		$user_id = self::factory()->user->create();
		$ref     = new WP_Refer_Code( $user_id );

		$updated = $ref->update_ref_code( 'custom123' );
		$this->assertNotFalse( $updated );
		$this->assertSame( 'custom123', $ref->get_ref_code() );
		$this->assertSame( $user_id, WP_Refer_Code::get_user_id_by_ref_code( 'custom123' ) );

		$filter = static fn( string $query ): string => 'partner';
		add_filter( 'wp_referral_code', $filter );
		$link = $ref->get_ref_link();
		remove_filter( 'wp_referral_code', $filter );

		$this->assertStringContainsString( 'partner=custom123', $link );
	}

	public function test_generator_produces_exact_lengths_and_deprecated_singleton_matches(): void {
		$generator = Shalior_Referral_Code_Generator::get_instance();

		$this->assertSame( $generator, Shalior_Referral_Code_Generator::getInstance() );

		foreach ( [ 3, 6, 10 ] as $length ) {
			$code = $generator->get_ref_code( $length );
			$this->assertSame( $length, strlen( $code ) );
			$this->assertMatchesRegularExpression( '/^[a-z0-9]+$/', $code );
		}
	}

	public function test_wrc_is_valid_url(): void {
		$this->assertTrue( wrc_is_valid_url( 'https://example.com/register' ) );
		$this->assertTrue( wrc_is_valid_url( 'http://example.com/wp-login.php?action=register' ) );
		$this->assertFalse( wrc_is_valid_url( 'ftp://example.com/register' ) );
		$this->assertFalse( wrc_is_valid_url( 'not-a-url' ) );
		$this->assertFalse( wrc_is_valid_url( '' ) );
	}

	public function test_wrc_set_ref_code_all_users_respects_refresh_flag(): void {
		remove_action( 'user_register', 'wp_referral_code_handle_new_registration', 20 );
		$user_with_code    = self::factory()->user->create();
		$user_without_code = self::factory()->user->create();
		add_action( 'user_register', 'wp_referral_code_handle_new_registration', 20, 1 );

		update_user_meta( $user_with_code, WP_Refer_Code::META_REF_CODE, 'keepme' );
		delete_user_meta( $user_without_code, WP_Refer_Code::META_REF_CODE );

		wrc_set_ref_code_all_users( false, 8 );
		$this->assertSame( 'keepme', get_user_meta( $user_with_code, WP_Refer_Code::META_REF_CODE, true ) );
		$this->assertSame( 8, strlen( (string) get_user_meta( $user_without_code, WP_Refer_Code::META_REF_CODE, true ) ) );

		wrc_set_ref_code_all_users( true, 7 );
		$this->assertNotSame( 'keepme', get_user_meta( $user_with_code, WP_Refer_Code::META_REF_CODE, true ) );
		$this->assertSame( 7, strlen( (string) get_user_meta( $user_with_code, WP_Refer_Code::META_REF_CODE, true ) ) );
		$this->assertSame( 7, strlen( (string) get_user_meta( $user_without_code, WP_Refer_Code::META_REF_CODE, true ) ) );
	}
}
