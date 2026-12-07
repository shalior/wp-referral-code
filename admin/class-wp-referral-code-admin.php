<?php
/**
 * The admin-specific functionality of the plugin.
 *
 * @link       http://shalior.ir/wp-referral-code
 * @since      1.0.0
 *
 * @package    WP_Referral_Code
 * @subpackage WP_Referral_Code/admin
 */

if ( ! defined( 'WPINC' ) ) {
	die;
}

/**
 * The admin-specific functionality of the plugin.
 *
 * Defines the plugin name, version, and admin dependencies.
 *
 * @package    WP_Referral_Code
 * @subpackage WP_Referral_Code/admin
 * @author     Shalior <contact@shalior.ir>
 */
class WP_Referral_Code_Admin {

	/**
	 * The ID of this plugin.
	 *
	 * @since    1.0.0
	 * @access   private
	 * @var      string $wp_referral_code The ID of this plugin.
	 */
	private string $wp_referral_code;

	/**
	 * The version of this plugin.
	 *
	 * @since    1.0.0
	 * @access   private
	 * @var      string $version The current version of this plugin.
	 */
	private string $version;

	/**
	 * Initialize the class and set its properties.
	 *
	 * @param string $wp_referral_code The name of this plugin.
	 * @param string $version          The version of this plugin.
	 *
	 * @since    1.0.0
	 */
	public function __construct( string $wp_referral_code, string $version ) {
		$this->wp_referral_code = $wp_referral_code;
		$this->version          = $version;
		$this->load_dependencies();
	}

	/**
	 * Loads admin related dependencies.
	 *
	 * @return void
	 */
	public function load_dependencies(): void {
		require_once WP_REFERRAL_CODE_PATH . '/admin/class-wp-referral-code-user-edit.php';
		require_once WP_REFERRAL_CODE_PATH . '/admin/class-wp-referral-code-options.php';
		require_once WP_REFERRAL_CODE_PATH . '/admin/class-wp-referral-code-users-columns.php';
		require_once WP_REFERRAL_CODE_PATH . '/admin/class-wp-referral-code-search-user.php';

		if ( is_admin() ) {
			add_filter( 'plugin_action_links', [ $this, 'add_plugin_action_links' ], 10, 2 );
		}
	}

	/**
	 * Appends Settings and Documentation links to the plugin action links list.
	 *
	 * @param array  $links Existing plugin action links.
	 * @param string $file  Plugin file basename.
	 *
	 * @return array
	 */
	public function add_plugin_action_links( array $links, string $file ): array {
		if ( plugin_basename( 'wp-referral-code/wp-referral-code.php' ) === $file ) {
			$links[] = '<a href="' . esc_url( admin_url( 'options-general.php?page=wp-referral-code' ) ) . '">' . esc_html__( 'Settings', 'wp-referral-code' ) . '</a>';
			$links[] = '<a href="https://shalior.ir/wp-referral-code">' . esc_html__( 'Documentation & Support', 'wp-referral-code' ) . '</a>';
		}

		return $links;
	}
}
