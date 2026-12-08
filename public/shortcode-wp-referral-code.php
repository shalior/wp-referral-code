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
	$atts = shortcode_atts(
		[
			'var'                => '',
			'logged_out_message' => '',
			'prefix'             => '',
			'suffix'             => '',
			'tag'                => '',
			'copy_on_click'      => 'false',
			'copied_text'        => '',
			'as_link'            => 'false',
			'link_text'          => '',
			'open_in_new_tab'    => 'false',
			'singular_label'     => '',
			'plural_label'       => '',
			'zero_text'          => '',
			'list_style'         => 'ul',
			'display_field'      => 'user_login',
			'show_avatar'        => 'false',
			'avatar_size'        => 32,
			'show_date'          => 'false',
			'limit'              => 0,
			'order'              => 'asc',
			'empty_message'      => '',
			'show_rank'          => 'false',
			'show_header'        => 'true',
			'rank_heading'       => '',
			'user_heading'       => '',
			'count_heading'      => '',
			'striped'            => 'false',
			'show_to_guests'     => 'false',
			'copy_target'        => 'ref_link',
			'label'              => '',
			'button_text'        => '',
			'show_icon'          => 'true',
			'button_position'    => 'right',
			'button_bg_color'    => '',
			'button_text_color'  => '',
			'input_bg_color'     => '',
			'input_text_color'   => '',
			'border_radius'      => '',
		],
		is_array( $atts ) ? $atts : [],
		'wp-referral-code'
	);

	$para = (string) $atts['var'];

	switch ( $para ) {
		case 'ref_code':
			return WP_Referral_Code_Renderer::render_ref_code(
				[
					'prefix'             => $atts['prefix'],
					'suffix'             => $atts['suffix'],
					'tag'                => $atts['tag'],
					'copy_on_click'      => $atts['copy_on_click'],
					'copied_text'        => $atts['copied_text'],
					'logged_out_message' => $atts['logged_out_message'],
				]
			);

		case 'ref_link':
			return WP_Referral_Code_Renderer::render_ref_link(
				[
					'as_link'            => $atts['as_link'],
					'link_text'          => $atts['link_text'],
					'open_in_new_tab'    => $atts['open_in_new_tab'],
					'prefix'             => $atts['prefix'],
					'suffix'             => $atts['suffix'],
					'logged_out_message' => $atts['logged_out_message'],
				]
			);

		case 'invited_count':
			return WP_Referral_Code_Renderer::render_invited_count(
				[
					'prefix'             => $atts['prefix'],
					'suffix'             => $atts['suffix'],
					'singular_label'     => $atts['singular_label'],
					'plural_label'       => $atts['plural_label'],
					'zero_text'          => $atts['zero_text'],
					'logged_out_message' => $atts['logged_out_message'],
				]
			);

		case 'most_referring_users':
			return WP_Referral_Code_Renderer::render_most_referring_users(
				[
					'limit'              => $atts['limit'],
					'display_field'      => $atts['display_field'],
					'show_rank'          => $atts['show_rank'],
					'show_avatar'        => $atts['show_avatar'],
					'avatar_size'        => $atts['avatar_size'],
					'show_header'        => $atts['show_header'],
					'rank_heading'       => $atts['rank_heading'],
					'user_heading'       => $atts['user_heading'],
					'count_heading'      => $atts['count_heading'],
					'is_striped'         => $atts['striped'],
					'empty_message'      => $atts['empty_message'],
					'show_to_guests'     => $atts['show_to_guests'],
					'logged_out_message' => $atts['logged_out_message'],
				]
			);

		case 'invited_list':
			return WP_Referral_Code_Renderer::render_invited_list(
				[
					'list_style'         => $atts['list_style'],
					'display_field'      => $atts['display_field'],
					'show_avatar'        => $atts['show_avatar'],
					'avatar_size'        => $atts['avatar_size'],
					'show_date'          => $atts['show_date'],
					'limit'              => $atts['limit'],
					'order'              => $atts['order'],
					'empty_message'      => $atts['empty_message'],
					'logged_out_message' => $atts['logged_out_message'],
				]
			);

		case 'copy_ref_link':
			return WP_Referral_Code_Renderer::render_copy_ref_link(
				[
					'copy_target'        => $atts['copy_target'],
					'label'              => $atts['label'],
					'button_text'        => $atts['button_text'],
					'show_icon'          => $atts['show_icon'],
					'copied_text'        => $atts['copied_text'],
					'button_position'    => $atts['button_position'],
					'button_bg_color'    => $atts['button_bg_color'],
					'button_text_color'  => $atts['button_text_color'],
					'input_bg_color'     => $atts['input_bg_color'],
					'input_text_color'   => $atts['input_text_color'],
					'border_radius'      => $atts['border_radius'],
					'logged_out_message' => $atts['logged_out_message'],
				]
			);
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
