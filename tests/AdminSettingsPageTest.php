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
		wp_set_current_user( 0 );
		set_current_screen( 'front' );
		parent::tear_down();
	}

	public function test_admin_settings_page_registers_and_renders() {
		$admin_id = self::factory()->user->create( array( 'role' => 'administrator' ) );
		wp_set_current_user( $admin_id );
		set_current_screen( 'settings_page_wp-referral-code' );
		$GLOBALS['menu']        = array();
		$GLOBALS['parent_file'] = 'options-general.php';
		$GLOBALS['plugin_page'] = 'wp-referral-code';

		$settings = new WP_Referral_Code_Settings();
		$settings->add_options_page();
		$settings->settings_init();

		global $submenu;
		$registered_slugs = isset( $submenu['options-general.php'] )
			? wp_list_pluck( $submenu['options-general.php'], 2 )
			: array();
		$this->assertContains( 'wp-referral-code', $registered_slugs );

		ob_start();
		$settings->get_options_page_html();
		$output = ob_get_clean();

		$this->assertStringContainsString( 'action="options.php"', $output );
		$this->assertStringContainsString( 'wp_referral_code_options[register_url]', $output );
		$this->assertStringContainsString( 'wp_referral_code_options[code_length]', $output );
		$this->assertStringContainsString( 'wp_referral_code_options[expiration_time]', $output );
		$this->assertStringContainsString( 'wp_referral_code_options[show_referral_info_columns]', $output );
		$this->assertStringContainsString( 'wrc-shortcodes-table', $output );
	}

	public function test_admin_settings_page_denies_non_admin_user() {
		$subscriber_id = self::factory()->user->create( array( 'role' => 'subscriber' ) );
		wp_set_current_user( $subscriber_id );
		set_current_screen( 'settings_page_wp-referral-code' );

		$settings = new WP_Referral_Code_Settings();

		ob_start();
		$settings->get_options_page_html();
		$output = ob_get_clean();

		$this->assertSame( '', $output );
	}
}
