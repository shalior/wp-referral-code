<?php
/**
 * Shortcode handler for [wp-referral-code].
 *
 * @package    WP_Referral_Code
 * @subpackage WP_Referral_Code/public
 */

if ( ! defined( 'WPINC' ) ) {
	die;
}

/**
 * Renders [wp-referral-code] shortcode output based on the `var` attribute.
 *
 * @param array|string $atts Shortcode attributes.
 *
 * @return string
 */
function wp_referral_code_user_param( $atts = [] ): string {
	global $wpdb;

	// Nothing for not logged-in users.
	if ( ! is_user_logged_in() ) {
		return '';
	}

	$atts = shortcode_atts(
		[ 'var' => '' ],
		is_array( $atts ) ? $atts : [],
		'wp-referral-code'
	);

	$para     = (string) $atts['var'];
	$user_id  = get_current_user_id();
	$ref_code = new WP_Refer_Code( $user_id );

	switch ( $para ) {
		case 'ref_code': // [wp-referral-code var="ref_code"]
			return $ref_code->get_ref_code();

		case 'ref_link': // [wp-referral-code var="ref_link"]
			return $ref_code->get_ref_link();

		case 'invited_count': // [wp-referral-code var="invited_count"]
			return (string) count( $ref_code->get_invited_users_id() );

		case 'most_referring_users': // [wp-referral-code var="most_referring_users"]
			$limit = (int) apply_filters( 'wp_referral_code_invited_limit_most_referring', 10 );

			$results = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT COUNT(meta_value) as counted, meta_value as id FROM {$wpdb->usermeta} WHERE meta_key = %s AND meta_value IS NOT NULL AND meta_value != '' GROUP BY meta_value ORDER BY counted DESC LIMIT %d",
					WP_Refer_Code::META_REFERRER_ID,
					$limit
				),
				ARRAY_A
			);

			ob_start();
			require WP_REFERRAL_CODE_PATH . 'public/partials/most-referring-list.php';

			return (string) ob_get_clean();

		case 'invited_list': // [wp-referral-code var="invited_list"]
			$invited_users = $ref_code->get_invited_users_id();
			ob_start();
			require WP_REFERRAL_CODE_PATH . 'public/partials/invited-list.php';

			return (string) ob_get_clean();

		case 'copy_ref_link': // [wp-referral-code var="copy_ref_link"]
			wp_enqueue_script( 'jquery' );
			wp_enqueue_script( 'clipboard' );
			wp_enqueue_script(
				'wrc-copy-ref-link',
				plugin_dir_url( __FILE__ ) . 'js/wp-referral-code-public.js',
				[ 'jquery', 'clipboard' ],
				WP_REFERRAL_CODE_VERSION,
				true
			);
			wp_enqueue_style(
				'wrc-copy-ref-link-styles',
				plugin_dir_url( __FILE__ ) . 'css/wp-referral-code-copy-link.css',
				[],
				WP_REFERRAL_CODE_VERSION
			);

			ob_start();
			require WP_REFERRAL_CODE_PATH . 'public/partials/copy-ref-link-box.php';

			return (string) ob_get_clean();
	}

	return '';
}

/**
 * Registers the [wp-referral-code] shortcode.
 *
 * @return void
 */
function wp_referral_code_user_param_shortcodes_init(): void {
	add_shortcode( 'wp-referral-code', 'wp_referral_code_user_param' );
}

add_action( 'init', 'wp_referral_code_user_param_shortcodes_init' );
