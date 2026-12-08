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
	 * Admin page hook suffix returned by add_options_page().
	 *
	 * @var string
	 */
	private string $page_hook = '';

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
	 * Registers admin hooks for settings initialization, menu page, and assets.
	 *
	 * @return void
	 */
	public function load_settings(): void {
		add_action( 'admin_init', [ $this, 'settings_init' ] );
		add_action( 'admin_menu', [ $this, 'add_options_page' ] );
		add_action( 'admin_enqueue_scripts', [ $this, 'enqueue_assets' ] );
	}

	/**
	 * Enqueues settings page styles and scripts only on the plugin settings screen.
	 *
	 * @param string $hook_suffix Current admin page hook suffix.
	 *
	 * @return void
	 */
	public function enqueue_assets( string $hook_suffix ): void {
		$expected_hook = '' !== $this->page_hook ? $this->page_hook : 'settings_page_' . $this->page_slug;
		if ( $hook_suffix !== $expected_hook ) {
			return;
		}

		wp_enqueue_style(
			'wp-referral-code-settings',
			WP_REFERRAL_CODE_URI . 'admin/css/settings.css',
			[],
			WP_REFERRAL_CODE_VERSION
		);

		wp_enqueue_script(
			'wp-referral-code-settings',
			WP_REFERRAL_CODE_URI . 'admin/js/settings.js',
			[ 'wp-a11y' ],
			WP_REFERRAL_CODE_VERSION,
			true
		);

		wp_localize_script(
			'wp-referral-code-settings',
			'wrcSettings',
			[
				'copiedLabel'  => __( 'Copied!', 'wp-referral-code' ),
				'copiedNotice' => __( 'Shortcode copied to clipboard.', 'wp-referral-code' ),
				'sampleCode'   => 'a7x9k2m4p8',
			]
		);
	}

	/**
	 * Renders a field partial with current options and field arguments.
	 *
	 * @param string $partial Partial filename inside admin/partials/options/.
	 * @param array  $args    Field arguments from add_settings_field().
	 *
	 * @return void
	 */
	private function render_field_partial( string $partial, array $args ): void {
		$option = WP_Referral_Code::get_options();
		// Expose sanitized field ID alongside $args for the included partial.
		$wrc_field_id = isset( $args['label_for'] ) ? (string) $args['label_for'] : '';

		include WP_REFERRAL_CODE_PATH . 'admin/partials/options/' . $partial;
	}

	/**
	 * Renders the code length setting field.
	 *
	 * @param array $args Field arguments.
	 *
	 * @return void
	 */
	public function field_code_length( array $args ): void {
		$this->render_field_partial( 'field-code-length.php', $args );
	}

	/**
	 * Renders the register URL setting field.
	 *
	 * @param array $args Field arguments.
	 *
	 * @return void
	 */
	public function field_register_url( array $args ): void {
		$this->render_field_partial( 'field-register-url.php', $args );
	}

	/**
	 * Renders the expiration time setting field.
	 *
	 * @param array $args Field arguments.
	 *
	 * @return void
	 */
	public function field_expiration_time( array $args ): void {
		$this->render_field_partial( 'field-expiration-time.php', $args );
	}

	/**
	 * Renders the show referral info columns setting field.
	 *
	 * @param array $args Field arguments.
	 *
	 * @return void
	 */
	public function field_show_referral_info_columns( array $args ): void {
		$this->render_field_partial( 'field-show-referral-info-cols.php', $args );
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
			'',
			'__return_empty_string',
			$this->page_slug
		);

		add_settings_field(
			'wp_referral_code_register_url',
			__( 'Registration URL', 'wp-referral-code' ),
			[ $this, 'field_register_url' ],
			$this->page_slug,
			'wp_referral_code_section_1',
			[
				'label_for' => 'register_url',
				'class'     => 'wrc-row',
			]
		);

		add_settings_field(
			'wp_referral_code_code_length',
			__( 'Referral Code Length', 'wp-referral-code' ),
			[ $this, 'field_code_length' ],
			$this->page_slug,
			'wp_referral_code_section_1',
			[
				'label_for' => 'code_length',
				'class'     => 'wrc-row',
			]
		);

		add_settings_field(
			'wp_referral_code_expiration_time',
			__( 'Cookie Expiration', 'wp-referral-code' ),
			[ $this, 'field_expiration_time' ],
			$this->page_slug,
			'wp_referral_code_section_1',
			[
				'label_for' => 'expiration_time',
				'class'     => 'wrc-row',
			]
		);

		add_settings_field(
			'wp_referral_code_show_referral_info_columns',
			__( 'Users Table Columns', 'wp-referral-code' ),
			[ $this, 'field_show_referral_info_columns' ],
			$this->page_slug,
			'wp_referral_code_section_1',
			[
				'label_for' => 'show_referral_info_columns',
				'class'     => 'wrc-row',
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

		$expected_keys = [
			'code_length',
			'register_url',
			'expiration_time',
			'show_referral_info_columns',
			'reset_existing_codes',
		];
		$data_keys     = array_keys( $data );

		// Reject unknown setting keys.
		if ( array_diff( $data_keys, $expected_keys ) ) {
			add_settings_error( $this->page_slug, $this->page_slug, __( 'Unknown setting!', 'wp-referral-code' ) );
			return $current_options;
		}

		$have_err        = false;
		$code_length     = filter_var(
			$data['code_length'] ?? '',
			FILTER_VALIDATE_INT,
			[
				'options' => [
					'min_range' => 3,
					'max_range' => 10,
				],
			]
		);
		$register_url    = isset( $data['register_url'] ) ? trim( (string) $data['register_url'] ) : '';
		$expiration_time = filter_var(
			$data['expiration_time'] ?? '',
			FILTER_VALIDATE_INT,
			[
				'options' => [
					'min_range' => 1,
				],
			]
		);

		if ( false === $code_length ) {
			add_settings_error(
				$this->page_slug,
				'wrc_invalid_code_length',
				__( 'Referral code length must be a whole number between 3 and 10.', 'wp-referral-code' )
			);
			$have_err = true;
		}

		if ( false === wrc_is_valid_url( $register_url ) ) {
			add_settings_error(
				$this->page_slug,
				'wrc_invalid_register_url',
				__( 'Please enter a valid registration URL starting with http:// or https://.', 'wp-referral-code' )
			);
			$have_err = true;
		}

		if ( false === $expiration_time ) {
			add_settings_error(
				$this->page_slug,
				'wrc_invalid_expiration_time',
				__( 'Cookie expiration time must be a positive number of hours.', 'wp-referral-code' )
			);
			$have_err = true;
		}

		$show_columns = isset( $data['show_referral_info_columns'] ) && in_array( (string) $data['show_referral_info_columns'], [ '0', '1' ], true )
			? (string) $data['show_referral_info_columns']
			: '0';

		$should_reset_codes = isset( $data['reset_existing_codes'] ) && '1' === (string) $data['reset_existing_codes'];

		if ( $have_err ) {
			return $current_options;
		}

		$sanitized = [
			'code_length'                => (int) $code_length,
			'register_url'               => esc_url_raw( $register_url ),
			'expiration_time'            => (int) $expiration_time,
			'show_referral_info_columns' => $show_columns,
		];

		// Only reset existing users' referral codes when explicitly requested.
		if ( $should_reset_codes ) {
			wrc_set_ref_code_all_users( true, $sanitized['code_length'] );
			add_settings_error(
				$this->page_slug,
				'wrc_codes_reset',
				__( 'Settings saved. Referral codes for all existing users have been reset.', 'wp-referral-code' ),
				'updated'
			);
		}

		$this->options                       = $sanitized;
		$GLOBALS['wp_referral_code_options'] = $sanitized;

		return $sanitized;
	}

	/**
	 * Returns metadata for the Shortcodes & Editor Blocks reference table.
	 *
	 * @return array
	 */
	public function get_shortcodes_reference(): array {
		return [
			[
				'shortcode'   => '[wp-referral-code var="copy_ref_link"]',
				'block_title' => __( 'Copy Referral Link', 'wp-referral-code' ),
				'block_name'  => 'wp-referral-code/copy-ref-link',
				'description' => __( 'Displays a box that lets the current user copy their referral link or code with one click.', 'wp-referral-code' ),
				'attributes'  => [
					'copy_target (ref_link|ref_code)',
					'label',
					'button_text',
					'show_icon',
					'copied_text',
					'button_position (right|left)',
					'button_bg_color',
					'button_text_color',
					'input_bg_color',
					'input_text_color',
					'border_radius',
					'logged_out_message',
				],
			],
			[
				'shortcode'   => '[wp-referral-code var="ref_code"]',
				'block_title' => __( 'Referral Code', 'wp-referral-code' ),
				'block_name'  => 'wp-referral-code/ref-code',
				'description' => __( 'Displays the current user\'s unique referral code.', 'wp-referral-code' ),
				'attributes'  => [
					'prefix',
					'suffix',
					'tag (span|p|div|code|strong)',
					'copy_on_click',
					'copied_text',
					'logged_out_message',
				],
			],
			[
				'shortcode'   => '[wp-referral-code var="ref_link"]',
				'block_title' => __( 'Referral Link', 'wp-referral-code' ),
				'block_name'  => 'wp-referral-code/ref-link',
				'description' => __( 'Displays the current user\'s referral link combining the registration URL and their referral code.', 'wp-referral-code' ),
				'attributes'  => [
					'as_link',
					'link_text',
					'open_in_new_tab',
					'prefix',
					'suffix',
					'logged_out_message',
				],
			],
			[
				'shortcode'   => '[wp-referral-code var="invited_count"]',
				'block_title' => __( 'Invited Users Count', 'wp-referral-code' ),
				'block_name'  => 'wp-referral-code/invited-count',
				'description' => __( 'Displays the number of users the current user has referred.', 'wp-referral-code' ),
				'attributes'  => [
					'prefix',
					'suffix',
					'singular_label',
					'plural_label',
					'zero_text',
					'logged_out_message',
				],
			],
			[
				'shortcode'   => '[wp-referral-code var="invited_list"]',
				'block_title' => __( 'Invited Users List', 'wp-referral-code' ),
				'block_name'  => 'wp-referral-code/invited-list',
				'description' => __( 'Displays a list of users referred by the current user. Filter hooks remain supported for custom formatting.', 'wp-referral-code' ),
				'attributes'  => [
					'list_style (ul|ol)',
					'display_field',
					'show_avatar',
					'avatar_size',
					'show_date',
					'limit',
					'order (asc|desc)',
					'empty_message',
					'logged_out_message',
				],
			],
			[
				'shortcode'   => '[wp-referral-code var="most_referring_users"]',
				'block_title' => __( 'Top Referring Users', 'wp-referral-code' ),
				'block_name'  => 'wp-referral-code/most-referring-users',
				'description' => __( 'Displays a leaderboard table of the top referring users.', 'wp-referral-code' ),
				'attributes'  => [
					'limit',
					'display_field',
					'show_rank',
					'show_avatar',
					'avatar_size',
					'show_header',
					'rank_heading',
					'user_heading',
					'count_heading',
					'striped',
					'show_to_guests',
					'empty_message',
					'logged_out_message',
				],
			],
		];
	}

	/**
	 * Registers the plugin options page under Settings.
	 *
	 * @return void
	 */
	public function add_options_page(): void {
		$hook = add_options_page(
			__( 'WP Referral Code Settings', 'wp-referral-code' ),
			__( 'WP Referral Code', 'wp-referral-code' ),
			'manage_options',
			$this->page_slug,
			[ $this, 'get_options_page_html' ]
		);

		if ( is_string( $hook ) ) {
			$this->page_hook = $hook;
		}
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

		$shortcodes_reference = $this->get_shortcodes_reference();

		require WP_REFERRAL_CODE_PATH . 'admin/partials/options/wp-referral-code-admin-setting-view.php';
	}
}

WP_Referral_Code_Settings::get_instance();
