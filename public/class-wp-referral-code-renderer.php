<?php
/**
 * Shared rendering engine for WP Referral Code shortcodes and Gutenberg blocks.
 *
 * @package    WP_Referral_Code
 * @subpackage WP_Referral_Code/public
 */

if ( ! defined( 'WPINC' ) ) {
	die;
}

/**
 * Renders referral widgets for both shortcodes and dynamic editor blocks.
 */
class WP_Referral_Code_Renderer {

	/**
	 * Registers shared front-end CSS and JS assets for shortcodes and blocks.
	 *
	 * @return void
	 */
	public static function register_assets(): void {
		wp_register_script(
			'wrc-copy-ref-link',
			WP_REFERRAL_CODE_URI . 'public/js/wp-referral-code-public.js',
			[ 'clipboard' ],
			WP_REFERRAL_CODE_VERSION,
			true
		);

		wp_register_style(
			'wrc-copy-ref-link-styles',
			WP_REFERRAL_CODE_URI . 'public/css/wp-referral-code-copy-link.css',
			[],
			WP_REFERRAL_CODE_VERSION
		);

		wp_register_style(
			'wrc-public-styles',
			WP_REFERRAL_CODE_URI . 'public/css/wp-referral-code-public.css',
			[],
			WP_REFERRAL_CODE_VERSION
		);
	}

	/**
	 * Ensures assets are registered before enqueuing them.
	 *
	 * @return void
	 */
	private static function ensure_assets_registered(): void {
		if ( ! wp_script_is( 'wrc-copy-ref-link', 'registered' ) || ! wp_style_is( 'wrc-public-styles', 'registered' ) ) {
			self::register_assets();
		}
	}

	/**
	 * Parses boolean-like shortcode or block attribute values.
	 *
	 * @param bool|int|string|null $value         Raw attribute value.
	 * @param bool                 $default_value Fallback boolean when value is empty or unrecognized.
	 *
	 * @return bool
	 */
	public static function parse_bool( $value, bool $default_value = false ): bool {
		if ( is_bool( $value ) ) {
			return $value;
		}

		if ( is_int( $value ) ) {
			return 0 !== $value;
		}

		if ( is_string( $value ) ) {
			$normalized = strtolower( trim( $value ) );
			if ( in_array( $normalized, [ '1', 'true', 'yes', 'on' ], true ) ) {
				return true;
			}
			if ( in_array( $normalized, [ '0', 'false', 'no', 'off' ], true ) ) {
				return false;
			}
		}

		return $default_value;
	}

	/**
	 * Checks whether sample preview data may be rendered for the current request.
	 *
	 * Sample preview data is strictly restricted to authenticated Block Editor
	 * REST preview requests so frontend visitors never see placeholder data.
	 *
	 * @param array $args Render arguments.
	 *
	 * @return bool
	 */
	public static function is_sample_preview_allowed( array $args ): bool {
		if ( ! self::parse_bool( $args['preview_sample_data'] ?? false, false ) ) {
			return false;
		}

		$is_editor_rest = defined( 'REST_REQUEST' ) && REST_REQUEST && current_user_can( 'edit_posts' );

		return (bool) apply_filters( 'wp_referral_code_allow_sample_preview', $is_editor_rest );
	}

	/**
	 * Sanitizes a CSS color value for safe output inside inline custom properties.
	 *
	 * @param string $color Raw CSS color string.
	 *
	 * @return string
	 */
	public static function sanitize_css_color( string $color ): string {
		$color = trim( $color );
		if ( '' === $color ) {
			return '';
		}

		$hex = sanitize_hex_color( $color );
		if ( ! empty( $hex ) ) {
			return $hex;
		}

		if ( 1 === preg_match( '/^(?:rgb|rgba|hsl|hsla)\(\s*[0-9.,%\s\/]+\s*\)$/i', $color ) ) {
			return $color;
		}

		if ( 1 === preg_match( '/^var\(--[a-zA-Z0-9_-]+\)$/', $color ) ) {
			return $color;
		}

		return '';
	}

	/**
	 * Formats a WP_User field value with safe fallback to user_login.
	 *
	 * @param WP_User $user  WordPress user object.
	 * @param string  $field Field key to read.
	 *
	 * @return string
	 */
	public static function format_user_display( WP_User $user, string $field = 'user_login' ): string {
		switch ( $field ) {
			case 'display_name':
				$value = (string) $user->display_name;
				break;
			case 'first_name':
				$value = (string) $user->first_name;
				break;
			case 'user_nicename':
				$value = (string) $user->user_nicename;
				break;
			case 'user_email':
				$value = (string) $user->user_email;
				break;
			case 'user_login':
			default:
				$value = (string) $user->user_login;
				break;
		}

		if ( '' === trim( $value ) ) {
			return (string) $user->user_login;
		}

		return $value;
	}

	/**
	 * Queries the top referring users ordered by referral count descending.
	 *
	 * @param int $limit Maximum number of rows to fetch.
	 *
	 * @return array
	 */
	public static function get_top_referring_users( int $limit ): array {
		global $wpdb;

		$limit = max( 1, $limit );

		$results = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT COUNT(meta_value) as counted, meta_value as id FROM {$wpdb->usermeta} WHERE meta_key = %s AND meta_value IS NOT NULL AND meta_value != '' GROUP BY meta_value ORDER BY counted DESC LIMIT %d",
				WP_Refer_Code::META_REFERRER_ID,
				$limit
			),
			ARRAY_A
		);

		return is_array( $results ) ? $results : [];
	}

	/**
	 * Renders a logged-out fallback message if configured.
	 *
	 * @param array $args Render arguments.
	 *
	 * @return string
	 */
	public static function render_logged_out_message( array $args ): string {
		$message = isset( $args['logged_out_message'] ) ? trim( (string) $args['logged_out_message'] ) : '';
		if ( '' === $message ) {
			return '';
		}

		self::ensure_assets_registered();
		wp_enqueue_style( 'wrc-public-styles' );

		return '<p class="wrc-logged-out-message">' . esc_html( $message ) . '</p>';
	}

	/**
	 * Returns a deterministic sample referral code matching the configured length.
	 *
	 * @return string
	 */
	public static function get_sample_ref_code(): string {
		$options = WP_Referral_Code::get_options();
		$length  = (int) ( $options['code_length'] ?? WP_Referral_Code::DEFAULT_CODE_LENGTH );
		$length  = max( 4, min( 16, $length ) );

		return substr( 'REF2026SAMPLE987', 0, $length );
	}

	/**
	 * Returns a deterministic sample referral link for editor previews.
	 *
	 * @return string
	 */
	public static function get_sample_ref_link(): string {
		$options      = WP_Referral_Code::get_options();
		$register_url = $options['register_url'] ?? wp_registration_url();
		$ref_link     = add_query_arg( [ wrc_get_ref_code_query() => self::get_sample_ref_code() ], $register_url );

		return esc_url( $ref_link );
	}

	/**
	 * Returns sample invited users data for editor previews.
	 *
	 * @return array
	 */
	public static function get_sample_invited_users(): array {
		return [
			[
				'id'            => 101,
				'user_login'    => 'alex_morgan',
				'display_name'  => 'Alex Morgan',
				'first_name'    => 'Alex',
				'user_nicename' => 'alex-morgan',
				'user_email'    => 'alex@example.com',
				'registered'    => '2026-01-12 09:30:00',
			],
			[
				'id'            => 102,
				'user_login'    => 'samira_chen',
				'display_name'  => 'Samira Chen',
				'first_name'    => 'Samira',
				'user_nicename' => 'samira-chen',
				'user_email'    => 'samira@example.com',
				'registered'    => '2026-02-04 14:15:00',
			],
			[
				'id'            => 103,
				'user_login'    => 'jordan_patel',
				'display_name'  => 'Jordan Patel',
				'first_name'    => 'Jordan',
				'user_nicename' => 'jordan-patel',
				'user_email'    => 'jordan@example.com',
				'registered'    => '2026-03-19 18:45:00',
			],
		];
	}

	/**
	 * Returns sample top referring users data for editor previews.
	 *
	 * @param int $limit Maximum sample rows to return.
	 *
	 * @return array
	 */
	public static function get_sample_top_referring_users( int $limit ): array {
		$sample = [
			[
				'id'            => 201,
				'counted'       => '24',
				'user_login'    => 'elena_rostova',
				'display_name'  => 'Elena Rostova',
				'first_name'    => 'Elena',
				'user_nicename' => 'elena-rostova',
			],
			[
				'id'            => 202,
				'counted'       => '18',
				'user_login'    => 'marcus_reed',
				'display_name'  => 'Marcus Reed',
				'first_name'    => 'Marcus',
				'user_nicename' => 'marcus-reed',
			],
			[
				'id'            => 203,
				'counted'       => '12',
				'user_login'    => 'priya_nair',
				'display_name'  => 'Priya Nair',
				'first_name'    => 'Priya',
				'user_nicename' => 'priya-nair',
			],
			[
				'id'            => 204,
				'counted'       => '7',
				'user_login'    => 'liam_oconnor',
				'display_name'  => 'Liam O\'Connor',
				'first_name'    => 'Liam',
				'user_nicename' => 'liam-oconnor',
			],
			[
				'id'            => 205,
				'counted'       => '3',
				'user_login'    => 'hana_sato',
				'display_name'  => 'Hana Sato',
				'first_name'    => 'Hana',
				'user_nicename' => 'hana-sato',
			],
		];

		return array_slice( $sample, 0, max( 1, $limit ) );
	}

	/**
	 * Builds a sample SVG avatar placeholder for editor previews.
	 *
	 * @param int $size Avatar width and height in pixels.
	 *
	 * @return string
	 */
	public static function get_sample_avatar_html( int $size ): string {
		$size = max( 16, min( 96, $size ) );

		return sprintf(
			'<span class="wrc-avatar wrc-sample-avatar" style="width:%1$dpx;height:%1$dpx;" aria-hidden="true"><svg viewBox="0 0 24 24" width="%1$d" height="%1$d" fill="currentColor"><circle cx="12" cy="8" r="4"/><path d="M4 20c0-4 3.6-7 8-7s8 3 8 7"/></svg></span>',
			$size
		);
	}

	/**
	 * Renders the current user's referral code.
	 *
	 * @param array $args Rendering arguments.
	 *
	 * @return string
	 */
	public static function render_ref_code( array $args = [] ): string {
		$args = wp_parse_args(
			$args,
			[
				'prefix'              => '',
				'suffix'              => '',
				'tag'                 => '',
				'copy_on_click'       => false,
				'copied_text'         => '',
				'logged_out_message'  => '',
				'preview_sample_data' => false,
			]
		);

		$is_sample = self::is_sample_preview_allowed( $args );

		if ( $is_sample ) {
			$code = self::get_sample_ref_code();
		} else {
			if ( ! is_user_logged_in() ) {
				return self::render_logged_out_message( $args );
			}

			$ref_code = new WP_Refer_Code( get_current_user_id() );
			$code     = $ref_code->get_ref_code();
		}

		$prefix        = (string) $args['prefix'];
		$suffix        = (string) $args['suffix'];
		$copy_on_click = self::parse_bool( $args['copy_on_click'], false );
		$allowed_tags  = [ 'span', 'p', 'div', 'code', 'strong' ];
		$tag           = in_array( (string) $args['tag'], $allowed_tags, true ) ? (string) $args['tag'] : '';

		// Preserve raw bare code output for backward-compatible shortcode usage.
		if ( '' === $prefix && '' === $suffix && '' === $tag && ! $copy_on_click ) {
			return $code;
		}

		if ( $copy_on_click ) {
			self::ensure_assets_registered();
			wp_enqueue_script( 'wrc-copy-ref-link' );
			wp_enqueue_style( 'wrc-public-styles' );

			$copied_text = '' !== trim( (string) $args['copied_text'] )
				? (string) $args['copied_text']
				: __( 'Copied!', 'wp-referral-code' );

			$code_html = sprintf(
				'<button type="button" class="wrc-ref-code wrc-copy-on-click" data-clipboard-text="%1$s" data-copied-text="%2$s" aria-label="%3$s"><span class="wrc-ref-code-value">%4$s</span><span class="wrc-copy-feedback" aria-live="polite"></span></button>',
				esc_attr( $code ),
				esc_attr( $copied_text ),
				/* translators: %s: referral code */
				esc_attr( sprintf( __( 'Copy referral code %s', 'wp-referral-code' ), $code ) ),
				esc_html( $code )
			);

			$inner = ( '' !== $prefix ? '<span class="wrc-ref-code-prefix">' . esc_html( $prefix ) . '</span>' : '' )
				. $code_html
				. ( '' !== $suffix ? '<span class="wrc-ref-code-suffix">' . esc_html( $suffix ) . '</span>' : '' );

			if ( '' !== $tag ) {
				return '<' . $tag . ' class="wrc-ref-code-wrap">' . $inner . '</' . $tag . '>';
			}

			return $inner;
		}

		$content = esc_html( $prefix ) . '<span class="wrc-ref-code-value">' . esc_html( $code ) . '</span>' . esc_html( $suffix );

		if ( '' !== $tag ) {
			return '<' . $tag . ' class="wrc-ref-code">' . $content . '</' . $tag . '>';
		}

		return esc_html( $prefix . $code . $suffix );
	}

	/**
	 * Renders the current user's referral link.
	 *
	 * @param array $args Rendering arguments.
	 *
	 * @return string
	 */
	public static function render_ref_link( array $args = [] ): string {
		$args = wp_parse_args(
			$args,
			[
				'as_link'             => false,
				'link_text'           => '',
				'open_in_new_tab'     => false,
				'prefix'              => '',
				'suffix'              => '',
				'logged_out_message'  => '',
				'preview_sample_data' => false,
			]
		);

		$is_sample = self::is_sample_preview_allowed( $args );

		if ( $is_sample ) {
			$link = self::get_sample_ref_link();
		} else {
			if ( ! is_user_logged_in() ) {
				return self::render_logged_out_message( $args );
			}

			$ref_code = new WP_Refer_Code( get_current_user_id() );
			$link     = $ref_code->get_ref_link();
		}

		$as_link         = self::parse_bool( $args['as_link'], false );
		$open_in_new_tab = self::parse_bool( $args['open_in_new_tab'], false );
		$prefix          = (string) $args['prefix'];
		$suffix          = (string) $args['suffix'];

		// Preserve raw bare URL output for backward-compatible shortcode usage.
		if ( ! $as_link && '' === $prefix && '' === $suffix ) {
			return $link;
		}

		if ( $as_link ) {
			$link_text = '' !== trim( (string) $args['link_text'] ) ? (string) $args['link_text'] : $link;
			$target    = $open_in_new_tab ? ' target="_blank" rel="noopener noreferrer"' : '';
			$link_html = '<a class="wrc-ref-link" href="' . esc_url( $link ) . '"' . $target . '>' . esc_html( $link_text ) . '</a>';

			return esc_html( $prefix ) . $link_html . esc_html( $suffix );
		}

		return esc_html( $prefix ) . esc_url( $link ) . esc_html( $suffix );
	}

	/**
	 * Renders the current user's invited users count.
	 *
	 * @param array $args Rendering arguments.
	 *
	 * @return string
	 */
	public static function render_invited_count( array $args = [] ): string {
		$args = wp_parse_args(
			$args,
			[
				'prefix'              => '',
				'suffix'              => '',
				'singular_label'      => '',
				'plural_label'        => '',
				'zero_text'           => '',
				'logged_out_message'  => '',
				'preview_sample_data' => false,
			]
		);

		$is_sample = self::is_sample_preview_allowed( $args );

		if ( $is_sample ) {
			$count = 5;
		} else {
			if ( ! is_user_logged_in() ) {
				return self::render_logged_out_message( $args );
			}

			$ref_code = new WP_Refer_Code( get_current_user_id() );
			$count    = count( $ref_code->get_invited_users_id() );
		}

		$prefix         = (string) $args['prefix'];
		$suffix         = (string) $args['suffix'];
		$singular_label = (string) $args['singular_label'];
		$plural_label   = (string) $args['plural_label'];
		$zero_text      = (string) $args['zero_text'];

		if ( 0 === $count && '' !== $zero_text ) {
			return '<span class="wrc-invited-count wrc-invited-count-zero">' . esc_html( $zero_text ) . '</span>';
		}

		// Preserve raw numeric string output for backward-compatible shortcode usage.
		if ( '' === $prefix && '' === $suffix && '' === $singular_label && '' === $plural_label ) {
			return (string) $count;
		}

		if ( 1 === $count && '' !== $singular_label ) {
			$after = $singular_label;
		} elseif ( 1 !== $count && '' !== $plural_label ) {
			$after = $plural_label;
		} else {
			$after = $suffix;
		}

		return esc_html( $prefix . (string) $count . $after );
	}

	/**
	 * Renders the current user's invited users list.
	 *
	 * @param array $args Rendering arguments.
	 *
	 * @return string
	 */
	public static function render_invited_list( array $args = [] ): string {
		$args = wp_parse_args(
			$args,
			[
				'list_style'          => 'ul',
				'display_field'       => 'user_login',
				'show_avatar'         => false,
				'avatar_size'         => 32,
				'show_date'           => false,
				'limit'               => 0,
				'order'               => 'asc',
				'empty_message'       => '',
				'logged_out_message'  => '',
				'preview_sample_data' => false,
			]
		);

		$is_sample = self::is_sample_preview_allowed( $args );

		if ( ! $is_sample && ! is_user_logged_in() ) {
			return self::render_logged_out_message( $args );
		}

		$list_style    = 'ol' === strtolower( (string) $args['list_style'] ) ? 'ol' : 'ul';
		$display_field = (string) $args['display_field'];
		$show_avatar   = self::parse_bool( $args['show_avatar'], false );
		$avatar_size   = max( 16, min( 96, (int) $args['avatar_size'] ) );
		$show_date     = self::parse_bool( $args['show_date'], false );
		$limit         = max( 0, (int) $args['limit'] );
		$order         = 'desc' === strtolower( (string) $args['order'] ) ? 'desc' : 'asc';
		$empty_message = (string) $args['empty_message'];

		if ( $show_avatar || $show_date ) {
			self::ensure_assets_registered();
			wp_enqueue_style( 'wrc-public-styles' );
		}

		$sample_entries = [];
		$invited_users  = [];

		if ( $is_sample ) {
			$sample_entries = self::get_sample_invited_users();
			if ( 'desc' === $order ) {
				$sample_entries = array_reverse( $sample_entries );
			}
			if ( $limit > 0 ) {
				$sample_entries = array_slice( $sample_entries, 0, $limit );
			}
		} else {
			$ref_code      = new WP_Refer_Code( get_current_user_id() );
			$invited_users = $ref_code->get_invited_users_id();
			if ( 'desc' === $order ) {
				$invited_users = array_reverse( $invited_users );
			}
			if ( $limit > 0 ) {
				$invited_users = array_slice( $invited_users, 0, $limit );
			}
		}

		$view_args = [
			'list_style'     => $list_style,
			'display_field'  => $display_field,
			'show_avatar'    => $show_avatar,
			'avatar_size'    => $avatar_size,
			'show_date'      => $show_date,
			'empty_message'  => $empty_message,
			'is_sample'      => $is_sample,
			'sample_entries' => $sample_entries,
		];

		ob_start();
		require WP_REFERRAL_CODE_PATH . 'public/partials/invited-list.php';

		return (string) ob_get_clean();
	}

	/**
	 * Renders the leaderboard of top referring users.
	 *
	 * @param array $args Rendering arguments.
	 *
	 * @return string
	 */
	public static function render_most_referring_users( array $args = [] ): string {
		$args = wp_parse_args(
			$args,
			[
				'limit'               => 0,
				'display_field'       => 'user_login',
				'show_rank'           => false,
				'show_avatar'         => false,
				'avatar_size'         => 32,
				'show_header'         => true,
				'rank_heading'        => '',
				'user_heading'        => '',
				'count_heading'       => '',
				'is_striped'          => false,
				'empty_message'       => '',
				'show_to_guests'      => false,
				'logged_out_message'  => '',
				'preview_sample_data' => false,
			]
		);

		$is_sample      = self::is_sample_preview_allowed( $args );
		$show_to_guests = self::parse_bool( $args['show_to_guests'], false );

		if ( ! $is_sample && ! is_user_logged_in() && ! $show_to_guests ) {
			return self::render_logged_out_message( $args );
		}

		$requested_limit = (int) $args['limit'];
		$base_limit      = $requested_limit > 0 ? $requested_limit : 10;
		$limit           = max( 1, (int) apply_filters( 'wp_referral_code_invited_limit_most_referring', $base_limit ) );

		$display_field = (string) $args['display_field'];
		$show_rank     = self::parse_bool( $args['show_rank'], false );
		$show_avatar   = self::parse_bool( $args['show_avatar'], false );
		$avatar_size   = max( 16, min( 96, (int) $args['avatar_size'] ) );
		$show_header   = self::parse_bool( $args['show_header'], true );
		$is_striped    = self::parse_bool( $args['is_striped'], false );

		if ( $show_rank || $show_avatar || $is_striped ) {
			self::ensure_assets_registered();
			wp_enqueue_style( 'wrc-public-styles' );
		}

		$results = $is_sample
			? self::get_sample_top_referring_users( $limit )
			: self::get_top_referring_users( $limit );

		$view_args = [
			'display_field' => $display_field,
			'show_rank'     => $show_rank,
			'show_avatar'   => $show_avatar,
			'avatar_size'   => $avatar_size,
			'show_header'   => $show_header,
			'rank_heading'  => (string) $args['rank_heading'],
			'user_heading'  => (string) $args['user_heading'],
			'count_heading' => (string) $args['count_heading'],
			'is_striped'    => $is_striped,
			'empty_message' => (string) $args['empty_message'],
			'is_sample'     => $is_sample,
		];

		ob_start();
		require WP_REFERRAL_CODE_PATH . 'public/partials/most-referring-list.php';

		return (string) ob_get_clean();
	}

	/**
	 * Renders the interactive copy referral link/code box.
	 *
	 * @param array $args Rendering arguments.
	 *
	 * @return string
	 */
	public static function render_copy_ref_link( array $args = [] ): string {
		$args = wp_parse_args(
			$args,
			[
				'copy_target'         => 'ref_link',
				'label'               => '',
				'button_text'         => '',
				'show_icon'           => true,
				'copied_text'         => '',
				'button_position'     => 'right',
				'button_bg_color'     => '',
				'button_text_color'   => '',
				'input_bg_color'      => '',
				'input_text_color'    => '',
				'border_radius'       => null,
				'logged_out_message'  => '',
				'preview_sample_data' => false,
			]
		);

		$is_sample = self::is_sample_preview_allowed( $args );

		if ( ! $is_sample && ! is_user_logged_in() ) {
			return self::render_logged_out_message( $args );
		}

		$copy_target = 'ref_code' === strtolower( (string) $args['copy_target'] ) ? 'ref_code' : 'ref_link';

		if ( $is_sample ) {
			$ref_code   = null;
			$copy_value = 'ref_code' === $copy_target ? self::get_sample_ref_code() : self::get_sample_ref_link();
		} else {
			$ref_code   = new WP_Refer_Code( get_current_user_id() );
			$copy_value = 'ref_code' === $copy_target ? $ref_code->get_ref_code() : $ref_code->get_ref_link();
		}

		self::ensure_assets_registered();
		wp_enqueue_script( 'wrc-copy-ref-link' );
		wp_enqueue_style( 'wrc-copy-ref-link-styles' );

		$button_position = 'left' === strtolower( (string) $args['button_position'] ) ? 'left' : 'right';
		$show_icon       = self::parse_bool( $args['show_icon'], true );
		$button_text     = (string) $args['button_text'];

		// Ensure the button always renders at least an icon or text.
		if ( ! $show_icon && '' === trim( $button_text ) ) {
			$show_icon = true;
		}

		$copied_text = '' !== trim( (string) $args['copied_text'] )
			? (string) $args['copied_text']
			: __( 'Copied!', 'wp-referral-code' );

		$css_vars = [];

		$btn_bg = self::sanitize_css_color( (string) $args['button_bg_color'] );
		if ( '' !== $btn_bg ) {
			$css_vars[] = '--wrc-copy-btn-bg:' . $btn_bg;
		}

		$btn_color = self::sanitize_css_color( (string) $args['button_text_color'] );
		if ( '' !== $btn_color ) {
			$css_vars[] = '--wrc-copy-btn-color:' . $btn_color;
		}

		$input_bg = self::sanitize_css_color( (string) $args['input_bg_color'] );
		if ( '' !== $input_bg ) {
			$css_vars[] = '--wrc-copy-input-bg:' . $input_bg;
		}

		$input_color = self::sanitize_css_color( (string) $args['input_text_color'] );
		if ( '' !== $input_color ) {
			$css_vars[] = '--wrc-copy-input-color:' . $input_color;
		}

		if ( null !== $args['border_radius'] && '' !== $args['border_radius'] ) {
			$radius     = max( 0, min( 50, (int) $args['border_radius'] ) );
			$css_vars[] = '--wrc-copy-radius:' . $radius . 'px';
		}

		$view_args = [
			'copy_target'     => $copy_target,
			'copy_value'      => $copy_value,
			'label'           => (string) $args['label'],
			'button_text'     => $button_text,
			'show_icon'       => $show_icon,
			'copied_text'     => $copied_text,
			'button_position' => $button_position,
			'inline_style'    => ! empty( $css_vars ) ? implode( ';', $css_vars ) . ';' : '',
		];

		ob_start();
		require WP_REFERRAL_CODE_PATH . 'public/partials/copy-ref-link-box.php';

		return (string) ob_get_clean();
	}
}
