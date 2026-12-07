<?php
/**
 * The core plugin class.
 *
 * This is used to define internationalization, admin-specific hooks, and
 * public-facing site hooks.
 *
 * Also maintains the unique identifier of this plugin as well as the current
 * version of the plugin.
 *
 * @since      1.0.0
 * @package    WP_Referral_Code
 * @subpackage WP_Referral_Code/includes
 * @author     Shalior <contact@shalior.ir>
 */

if ( ! defined( 'WPINC' ) ) {
	die;
}

/**
 * Core plugin singleton class.
 */
class WP_Referral_Code {

	public const OPTION_NAME             = 'wp_referral_code_options';
	public const COOKIE_NAME             = 'refer_code';
	public const DEFAULT_CODE_LENGTH     = 6;
	public const DEFAULT_EXPIRATION_TIME = 10;

	/**
	 * Singleton instance.
	 *
	 * @var self|null
	 */
	private static ?self $instance = null;

	/**
	 * The unique identifier of this plugin.
	 *
	 * @since    1.0.0
	 * @access   protected
	 * @var      string $wp_referral_code The string used to uniquely identify this plugin.
	 */
	protected string $wp_referral_code;

	/**
	 * The current version of the plugin.
	 *
	 * @since    1.0.0
	 * @access   protected
	 * @var      string $version The current version of the plugin.
	 */
	protected string $version;

	/**
	 * The Options of WP Referral Code.
	 *
	 * @since    1.0.0
	 * @access   public
	 * @var      array
	 */
	public array $options = [];

	/**
	 * Returns default plugin options.
	 *
	 * @return array
	 */
	public static function get_default_options(): array {
		return [
			'code_length'                => self::DEFAULT_CODE_LENGTH,
			'register_url'               => wp_registration_url(),
			'expiration_time'            => self::DEFAULT_EXPIRATION_TIME,
			'show_referral_info_columns' => '1',
		];
	}

	/**
	 * Returns plugin options merged with defaults.
	 *
	 * @return array
	 */
	public static function get_options(): array {
		$saved = get_option( self::OPTION_NAME, [] );

		if ( ! is_array( $saved ) ) {
			$saved = [];
		}

		return wp_parse_args( $saved, self::get_default_options() );
	}

	/**
	 * Define the core functionality of the plugin.
	 *
	 * Set the plugin name and the plugin version that can be used throughout the plugin.
	 * Load the dependencies, define the locale, and set the hooks for the admin area and
	 * the public-facing side of the site.
	 *
	 * @since    1.0.0
	 */
	public function __construct() {
		$this->version          = defined( 'WP_REFERRAL_CODE_VERSION' ) ? WP_REFERRAL_CODE_VERSION : '2.0.0';
		$this->wp_referral_code = 'wp-referral-code';
		$this->options          = self::get_options();

		$this->load_dependencies();
		$this->define_admin_hooks();
		$this->define_public_hooks();

		add_action( 'init', [ $this, 'init' ], 1 );
	}

	/**
	 * Returns an instance of the class.
	 *
	 * @return WP_Referral_Code
	 */
	public static function get_instance(): self {
		self::$instance ??= new self();

		return self::$instance;
	}

	/**
	 * Load the required dependencies for this plugin.
	 *
	 * @since    1.0.0
	 * @access   private
	 * @return   void
	 */
	private function load_dependencies(): void {
		require_once plugin_dir_path( __DIR__ ) . 'includes/helpers/bootstrap.php';
		require_once plugin_dir_path( __DIR__ ) . 'admin/class-wp-referral-code-admin.php';
		require_once plugin_dir_path( __DIR__ ) . 'public/class-wp-referral-code-public.php';
		require_once plugin_dir_path( __DIR__ ) . 'includes/class-wp-refer-code.php';
		require_once plugin_dir_path( __DIR__ ) . 'includes/wp-referral-code-registration.php';
	}

	/**
	 * Register all of the hooks related to the admin area functionality
	 * of the plugin.
	 *
	 * @since    1.0.0
	 * @access   private
	 * @return   void
	 */
	private function define_admin_hooks(): void {
		new WP_Referral_Code_Admin( $this->get_wp_referral_code(), $this->get_version() );
	}

	/**
	 * The name of the plugin used to uniquely identify it within the context of
	 * WordPress and to define internationalization functionality.
	 *
	 * @return    string    The name of the plugin.
	 * @since     1.0.0
	 */
	public function get_wp_referral_code(): string {
		return $this->wp_referral_code;
	}

	/**
	 * Retrieve the version number of the plugin.
	 *
	 * @return    string    The version number of the plugin.
	 * @since     1.0.0
	 */
	public function get_version(): string {
		return $this->version;
	}

	/**
	 * Register all of the hooks related to the public-facing functionality
	 * of the plugin.
	 *
	 * @since    1.0.0
	 * @access   private
	 * @return   void
	 */
	private function define_public_hooks(): void {
		new WP_Referral_Code_Public( $this->get_wp_referral_code(), $this->get_version() );
	}

	/**
	 * Handles initiation of plugin.
	 * Sets cookies if request has a ref code.
	 *
	 * @return void
	 */
	public function init(): void {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		$query_var = wrc_get_ref_code_query();
		if ( ! isset( $_GET[ $query_var ] ) ) {
			return;
		}

		$refer_code = sanitize_text_field( wp_unslash( $_GET[ $query_var ] ) );
		if ( '' === $refer_code ) {
			return;
		}

		$options = self::get_options();
		$expires = (int) ( $options['expiration_time'] ?? self::DEFAULT_EXPIRATION_TIME ) * HOUR_IN_SECONDS;
		wrc_set_cookie( self::COOKIE_NAME, $refer_code, time() + $expires );
		// phpcs:enable
	}
}
