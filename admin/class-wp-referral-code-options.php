<?php
/**
 * Plugin options management.
 *
 * @package    WP_Referral_Code
 * @subpackage WP_Referral_Code/admin
 */

if ( ! defined( 'WPINC' ) ) {
	die;
}

/**
 * Handles options of the plugin.
 *
 * @access     public
 * @package    WP_Referral_Code
 * @subpackage WP_Referral_Code/admin
 * @author     Shalior <contact@shalior.ir>
 */
final class WP_Referral_Code_Settings {

	/**
	 * Singleton instance.
	 *
	 * @var self|null
	 */
	private static ?self $instance = null;

	/**
	 * Admin page slug.
	 *
	 * @var string
	 */
	public string $page_slug = 'wp-referral-code';

	/**
	 * Cached plugin options.
	 *
	 * @var array
	 */
	private array $options = [];

	/**
	 * Sets up needed actions/filters for the admin options to initialize.
	 *
	 * @return void
	 * @since  2.0.0
	 * @access public
	 */
	public function __construct() {
		if ( ! is_admin() ) {
			return;
		}

		$this->options = WP_Referral_Code::get_options();
		$this->load_settings();
	}

	/**
	 * Returns the instance.
	 *
	 * @return WP_Referral_Code_Settings
	 * @since  2.0.0
	 * @access public
	 */
	public static function get_instance(): self {
		self::$instance ??= new self();

		return self::$instance;
	}

	/**
	 * Registers admin hooks for settings initialization and menu page.
	 *
	 * @return void
	 */
	public function load_settings(): void {
		add_action( 'admin_init', [ $this, 'settings_init' ] );
		add_action( 'admin_menu', [ $this, 'add_options_page' ] );
	}

	/**
	 * Renders the code length setting field.
	 *
	 * @param array $args Field arguments.
	 *
	 * @return void
	 */
	public function field_code_length( array $args ): void {
		$option = WP_Referral_Code::get_options();
		include WP_REFERRAL_CODE_PATH . 'admin/partials/options/field-code-length.php';
	}

	/**
	 * Renders the register URL setting field.
	 *
	 * @param array $args Field arguments.
	 *
	 * @return void
	 */
	public function field_register_url( array $args ): void {
		$option = WP_Referral_Code::get_options();
		include WP_REFERRAL_CODE_PATH . 'admin/partials/options/field-register-url.php';
	}

	/**
	 * Renders the expiration time setting field.
	 *
	 * @param array $args Field arguments.
	 *
	 * @return void
	 */
	public function field_expiration_time( array $args ): void {
		$option = WP_Referral_Code::get_options();
		include WP_REFERRAL_CODE_PATH . 'admin/partials/options/field-expiration-time.php';
	}

	/**
	 * Renders the show referral info columns setting field.
	 *
	 * @param array $args Field arguments.
	 *
	 * @return void
	 */
	public function field_show_referral_info_columns( array $args ): void {
		$option = WP_Referral_Code::get_options();
		include WP_REFERRAL_CODE_PATH . 'admin/partials/options/field-show-referral-info-cols.php';
	}

	/**
	 * Registers plugin settings, sections, and fields.
	 *
	 * @return void
	 */
	public function settings_init(): void {
		$args = [
			'description'       => '',
			'sanitize_callback' => [ $this, 'sanitize_callback' ],
			'show_in_rest'      => false,
		];
		register_setting( $this->page_slug, WP_Referral_Code::OPTION_NAME, $args );

		add_settings_section(
			'wp_referral_code_section_1',
			__( 'Settings', 'wp-referral-code' ),
			'__return_empty_string',
			$this->page_slug
		);

		add_settings_field(
			'wp_referral_code_register_url',
			__( 'Register url', 'wp-referral-code' ),
			[ $this, 'field_register_url' ],
			$this->page_slug,
			'wp_referral_code_section_1',
			[
				'label_for' => 'register_url',
				'class'     => 'wrc_row',
			]
		);

		add_settings_field(
			'wp_referral_code_code_length',
			__( 'Refer code length', 'wp-referral-code' ),
			[ $this, 'field_code_length' ],
			$this->page_slug,
			'wp_referral_code_section_1',
			[
				'label_for' => 'code_length',
				'class'     => 'wrc_row',
			]
		);

		add_settings_field(
			'wp_referral_code_expiration_time',
			__( 'Expiration time(hours)', 'wp-referral-code' ),
			[ $this, 'field_expiration_time' ],
			$this->page_slug,
			'wp_referral_code_section_1',
			[
				'label_for' => 'expiration_time',
				'class'     => 'wrc_row',
			]
		);

		add_settings_field(
			'wp_referral_code_show_referral_info_columns',
			__( 'Show referral info columns', 'wp-referral-code' ),
			[ $this, 'field_show_referral_info_columns' ],
			$this->page_slug,
			'wp_referral_code_section_1',
			[
				'label_for' => 'show_referral_info_columns',
				'class'     => 'wrc_row',
			]
		);
	}

	/**
	 * Validates and sanitizes submitted settings.
	 *
	 * @param mixed $data Submitted settings data.
	 *
	 * @return array
	 */
	public function sanitize_callback( $data ): array {
		$current_options = WP_Referral_Code::get_options();
		$this->options   = $current_options;

		if ( ! is_array( $data ) ) {
			return $current_options;
		}

		$expected_keys = [ 'code_length', 'register_url', 'expiration_time', 'show_referral_info_columns' ];
		$data_keys     = array_keys( $data );

		// Reject unknown setting keys.
		if ( array_diff( $data_keys, $expected_keys ) ) {
			add_settings_error( $this->page_slug, $this->page_slug, __( 'Unknown setting!', 'wp-referral-code' ) );
			return $current_options;
		}

		$have_err        = false;
		$code_length     = $data['code_length'] ?? '';
		$register_url    = isset( $data['register_url'] ) ? (string) $data['register_url'] : '';
		$expiration_time = $data['expiration_time'] ?? '';

		if ( ! is_numeric( $code_length ) || (int) $code_length < 3 || (int) $code_length > 10 ) {
			add_settings_error( $this->page_slug, $this->page_slug, __( 'Chose a number between 3 & 10', 'wp-referral-code' ) );
			$have_err = true;
		}

		if ( false === wrc_is_valid_url( $register_url ) ) {
			add_settings_error( $this->page_slug, $this->page_slug, __( 'Register Url is not valid', 'wp-referral-code' ) );
			$have_err = true;
		}

		if ( ! is_numeric( $expiration_time ) || (int) $expiration_time <= 0 ) {
			add_settings_error( $this->page_slug, $this->page_slug, __( 'Expiration time is not valid', 'wp-referral-code' ) );
			$have_err = true;
		}

		$show_columns = isset( $data['show_referral_info_columns'] ) && in_array( (string) $data['show_referral_info_columns'], [ '0', '1' ], true )
			? (string) $data['show_referral_info_columns']
			: '0';

		if ( $have_err ) {
			return $current_options;
		}

		$sanitized = [
			'code_length'                => (int) $code_length,
			'register_url'               => esc_url_raw( $register_url ),
			'expiration_time'            => (int) $expiration_time,
			'show_referral_info_columns' => $show_columns,
		];

		// Reset ref codes if no error found and code_length value has changed.
		if ( (int) $current_options['code_length'] !== $sanitized['code_length'] ) {
			wrc_set_ref_code_all_users( true, $sanitized['code_length'] );
		}

		$this->options                       = $sanitized;
		$GLOBALS['wp_referral_code_options'] = $sanitized;

		return $sanitized;
	}

	/**
	 * Registers the plugin options page under Settings.
	 *
	 * @return void
	 */
	public function add_options_page(): void {
		add_options_page(
			'WP Referral Code Options',
			'WP Referral Code',
			'manage_options',
			$this->page_slug,
			[ $this, 'get_options_page_html' ]
		);
	}

	/**
	 * Renders the plugin options page HTML.
	 *
	 * @return void
	 */
	public function get_options_page_html(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		require WP_REFERRAL_CODE_PATH . 'admin/partials/options/wp-referral-code-admin-setting-view.php';
	}
}

WP_Referral_Code_Settings::get_instance();
