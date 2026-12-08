<?php
/**
 * Integration tests for the admin settings page.
 *
 * @package WP_Referral_Code
 */

class AdminSettingsPageTest extends WP_UnitTestCase {

	public function set_up() {
		parent::set_up();

		require_once ABSPATH . 'wp-admin/includes/plugin.php';
		require_once ABSPATH . 'wp-admin/includes/template.php';
	}

	public function tear_down() {
		unset( $GLOBALS['menu'], $GLOBALS['parent_file'], $GLOBALS['plugin_page'], $GLOBALS['title'] );
		delete_option( WP_Referral_Code::OPTION_NAME );
		global $wp_settings_errors;
		$wp_settings_errors = [];
		wp_dequeue_style( 'wp-referral-code-settings' );
		wp_deregister_style( 'wp-referral-code-settings' );
		wp_dequeue_script( 'wp-referral-code-settings' );
		wp_deregister_script( 'wp-referral-code-settings' );
		wp_set_current_user( 0 );
		set_current_screen( 'front' );
		parent::tear_down();
	}

	public function test_admin_settings_page_registers_and_renders(): void {
		$admin_id = self::factory()->user->create( [ 'role' => 'administrator' ] );
		wp_set_current_user( $admin_id );
		set_current_screen( 'settings_page_wp-referral-code' );
		$GLOBALS['menu']        = [];
		$GLOBALS['parent_file'] = 'options-general.php';
		$GLOBALS['plugin_page'] = 'wp-referral-code';

		$settings = new WP_Referral_Code_Settings();
		$settings->add_options_page();
		$settings->settings_init();

		global $submenu;
		$registered_slugs = isset( $submenu['options-general.php'] )
			? wp_list_pluck( $submenu['options-general.php'], 2 )
			: [];
		$this->assertContains( 'wp-referral-code', $registered_slugs );

		ob_start();
		$settings->get_options_page_html();
		$output = (string) ob_get_clean();

		$this->assertStringContainsString( 'action="options.php"', $output );
		$this->assertStringContainsString( 'wp_referral_code_options[register_url]', $output );
		$this->assertStringContainsString( 'wp_referral_code_options[code_length]', $output );
		$this->assertStringContainsString( 'wp_referral_code_options[reset_existing_codes]', $output );
		$this->assertStringContainsString( 'wp_referral_code_options[expiration_time]', $output );
		$this->assertStringContainsString( 'wp_referral_code_options[show_referral_info_columns]', $output );
		$this->assertStringContainsString( 'wrc-shortcodes-table', $output );
		$this->assertStringContainsString( 'wrc-shortcode-row', $output );
		$this->assertStringNotContainsString( 'wrc-copy-shortcode', $output );
		$this->assertStringNotContainsString( 'Changing this option will reset refer code of all users', $output );

		// Rendering a second time in the same request should still produce full HTML.
		ob_start();
		$settings->get_options_page_html();
		$second_output = (string) ob_get_clean();
		$this->assertStringContainsString( 'wp_referral_code_options[register_url]', $second_output );
	}

	public function test_admin_settings_assets_enqueue_only_on_settings_screen(): void {
		$admin_id = self::factory()->user->create( [ 'role' => 'administrator' ] );
		wp_set_current_user( $admin_id );
		set_current_screen( 'settings_page_wp-referral-code' );

		$settings = new WP_Referral_Code_Settings();

		$settings->enqueue_assets( 'edit.php' );
		$this->assertFalse( wp_style_is( 'wp-referral-code-settings', 'enqueued' ) );
		$this->assertFalse( wp_script_is( 'wp-referral-code-settings', 'enqueued' ) );

		$settings->enqueue_assets( 'settings_page_wp-referral-code' );
		$this->assertTrue( wp_style_is( 'wp-referral-code-settings', 'enqueued' ) );
		$this->assertTrue( wp_script_is( 'wp-referral-code-settings', 'enqueued' ) );
	}

	public function test_admin_settings_page_denies_non_admin_user(): void {
		$subscriber_id = self::factory()->user->create( [ 'role' => 'subscriber' ] );
		wp_set_current_user( $subscriber_id );
		set_current_screen( 'settings_page_wp-referral-code' );

		$settings = new WP_Referral_Code_Settings();

		ob_start();
		$settings->get_options_page_html();
		$output = (string) ob_get_clean();

		$this->assertSame( '', $output );
	}

	public function test_sanitize_callback_keeps_existing_codes_on_length_change_by_default(): void {
		$admin_id = self::factory()->user->create( [ 'role' => 'administrator' ] );
		wp_set_current_user( $admin_id );
		set_current_screen( 'settings_page_wp-referral-code' );

		$existing_user_id = self::factory()->user->create();
		update_user_meta( $existing_user_id, WP_Refer_Code::META_REF_CODE, 'oldlen' );

		$settings = new WP_Referral_Code_Settings();
		$result   = $settings->sanitize_callback(
			[
				'code_length'                => '8',
				'register_url'               => 'https://example.com/signup',
				'expiration_time'            => '24',
				'show_referral_info_columns' => '0',
			]
		);
		update_option( WP_Referral_Code::OPTION_NAME, $result );

		$this->assertSame( 8, $result['code_length'] );
		$this->assertSame( 'https://example.com/signup', $result['register_url'] );
		$this->assertSame( 24, $result['expiration_time'] );
		$this->assertSame( '0', $result['show_referral_info_columns'] );
		$this->assertArrayNotHasKey( 'reset_existing_codes', $result );

		// Existing user keeps their original code.
		$existing_code = (string) get_user_meta( $existing_user_id, WP_Refer_Code::META_REF_CODE, true );
		$this->assertSame( 'oldlen', $existing_code );

		// Newly generated code uses the updated length.
		$new_user_id = self::factory()->user->create();
		delete_user_meta( $new_user_id, WP_Refer_Code::META_REF_CODE );
		$new_user_code = ( new WP_Refer_Code( $new_user_id ) )->get_ref_code();
		$this->assertSame( 8, strlen( $new_user_code ) );
	}

	public function test_sanitize_callback_resets_codes_when_checkbox_is_checked(): void {
		$admin_id = self::factory()->user->create( [ 'role' => 'administrator' ] );
		wp_set_current_user( $admin_id );
		set_current_screen( 'settings_page_wp-referral-code' );

		$user_id = self::factory()->user->create();
		update_user_meta( $user_id, WP_Refer_Code::META_REF_CODE, 'oldlen' );

		$settings = new WP_Referral_Code_Settings();
		$result   = $settings->sanitize_callback(
			[
				'code_length'                => '8',
				'register_url'               => 'https://example.com/signup',
				'expiration_time'            => '24',
				'show_referral_info_columns' => '1',
				'reset_existing_codes'       => '1',
			]
		);

		$this->assertSame( 8, $result['code_length'] );
		$this->assertArrayNotHasKey( 'reset_existing_codes', $result );

		$new_code = (string) get_user_meta( $user_id, WP_Refer_Code::META_REF_CODE, true );
		$this->assertSame( 8, strlen( $new_code ) );
		$this->assertNotSame( 'oldlen', $new_code );
	}

	public function test_sanitize_callback_rejects_invalid_and_unknown_inputs(): void {
		$admin_id = self::factory()->user->create( [ 'role' => 'administrator' ] );
		wp_set_current_user( $admin_id );
		set_current_screen( 'settings_page_wp-referral-code' );

		$user_id = self::factory()->user->create();
		update_user_meta( $user_id, WP_Refer_Code::META_REF_CODE, 'keepme' );

		$defaults = WP_Referral_Code::get_options();
		$settings = new WP_Referral_Code_Settings();

		// Non-array input.
		$this->assertSame( $defaults, $settings->sanitize_callback( 'invalid' ) );

		// Unknown key.
		$this->assertSame(
			$defaults,
			$settings->sanitize_callback( [ 'unexpected_key' => '1' ] )
		);

		// Invalid code_length, URL, and expiration_time (must not reset codes even if checkbox is ticked).
		$this->assertSame(
			$defaults,
			$settings->sanitize_callback(
				[
					'code_length'          => '2',
					'register_url'         => 'not-a-valid-url',
					'expiration_time'      => '0',
					'reset_existing_codes' => '1',
				]
			)
		);
		$this->assertNotEmpty( get_settings_errors( $settings->page_slug ) );
		$this->assertSame( 'keepme', (string) get_user_meta( $user_id, WP_Refer_Code::META_REF_CODE, true ) );
	}
}
