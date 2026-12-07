<?php
/**
 * General helper functions.
 *
 * @package    WP_Referral_Code
 * @subpackage WP_Referral_Code/includes/helpers
 */

if ( ! defined( 'WPINC' ) ) {
	die;
}

/**
 * Returns plugin options merged with defaults.
 *
 * @return array
 */
function wrc_get_options(): array {
	return WP_Referral_Code::get_options();
}

/**
 * Simple check for validating a URL, it must start with http:// or https://
 * and pass FILTER_VALIDATE_URL validation.
 *
 * @param string $url URL to check.
 *
 * @return bool
 */
function wrc_is_valid_url( string $url ): bool {
	if ( ! str_starts_with( $url, 'http://' ) && ! str_starts_with( $url, 'https://' ) ) {
		return false;
	}

	return false !== filter_var( $url, FILTER_VALIDATE_URL );
}

/**
 * Returns ref query holder: default is 'ref'.
 * URL example: https://domain.com/register/?ref=324rf4
 *
 * @return string
 */
function wrc_get_ref_code_query(): string {
	return (string) apply_filters( 'wp_referral_code', 'ref' );
}

/**
 * Sets ref code for all users. If refresh is true all users will get a new code;
 * if refresh is false only users who do not have one already will get a ref code.
 *
 * @param bool $refresh Whether to overwrite existing codes.
 * @param int  $length  Desired code length.
 *
 * @return void
 */
function wrc_set_ref_code_all_users( bool $refresh, int $length ): void {
	$user_ids  = get_users( [ 'fields' => 'ID' ] );
	$generator = Shalior_Referral_Code_Generator::get_instance();

	foreach ( $user_ids as $user_id ) {
		$user_id = (int) $user_id;
		if ( $refresh || ! metadata_exists( 'user', $user_id, WP_Refer_Code::META_REF_CODE ) ) {
			update_user_meta( $user_id, WP_Refer_Code::META_REF_CODE, $generator->get_ref_code( $length ) );
		}
	}
}

/**
 * Appends an invited user ID to a referrer's invite list meta.
 *
 * @param int $user_id     Invited user ID.
 * @param int $referrer_id Referrer user ID.
 *
 * @return void
 */
function wp_referral_code_add_user_to_referrer_invite_list( int $user_id, int $referrer_id ): void {
	$users_referred_by_referrer = get_user_meta( $referrer_id, WP_Refer_Code::META_INVITED_USERS, true );

	if ( ! is_array( $users_referred_by_referrer ) || empty( $users_referred_by_referrer ) ) {
		update_user_meta( $referrer_id, WP_Refer_Code::META_INVITED_USERS, [ $user_id ] );
		return;
	}

	$users_referred_by_referrer   = array_map( 'intval', $users_referred_by_referrer );
	$users_referred_by_referrer[] = $user_id;
	$users_referred_by_referrer   = array_values( array_unique( $users_referred_by_referrer ) );

	update_user_meta( $referrer_id, WP_Refer_Code::META_INVITED_USERS, $users_referred_by_referrer );
}

if ( ! function_exists( 'wp_referral_code_delete_relation' ) ) {
	/**
	 * Removes the referral relation between an invited user and their referrer.
	 *
	 * @param int $to_delete_user_id Invited user ID.
	 * @param int $referrer_id       Referrer user ID.
	 *
	 * @return void
	 */
	function wp_referral_code_delete_relation( int $to_delete_user_id, int $referrer_id ): void {
		$users_referred_by_referrer = get_user_meta( $referrer_id, WP_Refer_Code::META_INVITED_USERS, true );
		if ( ! is_array( $users_referred_by_referrer ) || empty( $users_referred_by_referrer ) ) {
			return;
		}

		$users_referred_by_referrer = array_map( 'intval', $users_referred_by_referrer );
		$users_referred_by_referrer = array_diff( $users_referred_by_referrer, [ $to_delete_user_id ] );
		$users_referred_by_referrer = array_values( array_unique( $users_referred_by_referrer ) );

		update_user_meta( $referrer_id, WP_Refer_Code::META_INVITED_USERS, $users_referred_by_referrer );
		delete_user_meta( $to_delete_user_id, WP_Refer_Code::META_REFERRER_ID );

		do_action( 'wp_referral_code_after_relation_deleted', $to_delete_user_id, $referrer_id );
	}
}

if ( ! function_exists( 'wrc_set_cookie' ) ) {
	/**
	 * Sets an HTTP-only cookie with SameSite=Lax.
	 *
	 * @param string     $name   Cookie name.
	 * @param string|int $value  Cookie value.
	 * @param int        $expire Expiration timestamp.
	 *
	 * @return void
	 */
	function wrc_set_cookie( string $name, $value, int $expire = 0 ): void {
		if ( ! headers_sent() ) {
			setcookie(
				$name,
				(string) $value,
				[
					'expires'  => $expire,
					'path'     => COOKIEPATH ? COOKIEPATH : '/',
					'domain'   => COOKIE_DOMAIN,
					'secure'   => is_ssl(),
					'httponly' => true,
					'samesite' => 'Lax',
				]
			);
		} elseif ( true === WP_DEBUG ) {
			// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped, WordPress.PHP.DevelopmentFunctions.error_log_trigger_error
			trigger_error( "{$name} cookie cannot be set headers already sent.", E_USER_NOTICE );
			// phpcs:enable
		}
	}
}
