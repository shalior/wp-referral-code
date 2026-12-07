<?php
/**
 * Handles capturing referral codes on user registration.
 *
 * @package    WP_Referral_Code
 * @subpackage WP_Referral_Code/includes
 */

if ( ! defined( 'WPINC' ) ) {
	die;
}

add_action( 'user_register', 'wp_referral_code_handle_new_registration', 20, 1 );

/**
 * Save referral data of newly registered user.
 *
 * @param int $user_id User's id.
 *
 * @return void
 */
function wp_referral_code_handle_new_registration( int $user_id ): void {
	$ref_code = '';
	if ( isset( $_COOKIE[ WP_Referral_Code::COOKIE_NAME ] ) ) {
		$ref_code = sanitize_text_field( wp_unslash( $_COOKIE[ WP_Referral_Code::COOKIE_NAME ] ) );
	}

	$ref_code = (string) apply_filters( 'wp_referral_code_new_user_ref_code', $ref_code, $user_id );

	$new_user_id = $user_id;

	// Make ref code for new user.
	$new_user_ref_code = new WP_Refer_Code( $new_user_id );

	// Exit if no ref code.
	if ( empty( $ref_code ) ) {
		return;
	}

	$referrer_user_id = WP_Refer_Code::get_user_id_by_ref_code( $ref_code );

	// Quit if the ref_code is invalid or self-referring.
	if ( false === $referrer_user_id || $referrer_user_id === $new_user_id ) {
		if ( isset( $_COOKIE[ WP_Referral_Code::COOKIE_NAME ] ) ) {
			wrc_set_cookie( WP_Referral_Code::COOKIE_NAME, '', time() - HOUR_IN_SECONDS );
			unset( $_COOKIE[ WP_Referral_Code::COOKIE_NAME ] );
		}

		return;
	}

	/**
	 * Fires before refer code related information are submitted on database.
	 * This action won't run if ref code doesn't exist.
	 *
	 * @param int           $new_user_id       ID of newly registered user.
	 * @param int           $referrer_user_id  ID of the user who referred newly registered user.
	 * @param string        $ref_code          Referral code of referrer.
	 * @param WP_Refer_Code $new_user_ref_code Referral code object of newly registered user.
	 */
	do_action( 'wp_referral_code_before_refer_submitted', $new_user_id, $referrer_user_id, $ref_code, $new_user_ref_code );

	if ( ! apply_filters( 'wp_referral_code_validate_submission', true, $new_user_id, $referrer_user_id, $ref_code, $new_user_ref_code ) ) {
		return;
	}

	// Set referrer as inviter of new user.
	update_user_meta( $new_user_id, WP_Refer_Code::META_REFERRER_ID, $referrer_user_id );

	// Adding new user to referrer invited list.
	wp_referral_code_add_user_to_referrer_invite_list( $new_user_id, $referrer_user_id );

	/**
	 * Fires after refer code related information are submitted on database.
	 * This action won't run if ref code doesn't exist.
	 *
	 * @param int           $new_user_id       ID of newly registered user.
	 * @param int           $referrer_user_id  ID of the user who referred newly registered user.
	 * @param string        $ref_code          Referral code of referrer.
	 * @param WP_Refer_Code $new_user_ref_code Referral code object of newly registered user.
	 */
	do_action( 'wp_referral_code_after_refer_submitted', $new_user_id, $referrer_user_id, $ref_code, $new_user_ref_code );

	// Remove cookie.
	if ( isset( $_COOKIE[ WP_Referral_Code::COOKIE_NAME ] ) ) {
		wrc_set_cookie( WP_Referral_Code::COOKIE_NAME, '', time() - HOUR_IN_SECONDS );
		unset( $_COOKIE[ WP_Referral_Code::COOKIE_NAME ] );
	}
}
