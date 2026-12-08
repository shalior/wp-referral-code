<?php
/**
 * Select2 user search field partial.
 *
 * @var int $user_id Target user ID.
 * @package WP_Referral_Code
 */

if ( ! defined( 'WPINC' ) ) {
	die;
}
?>
<select
	id="wrc-search-user-select"
	class="wrc-search-user"
	data-user-id="<?php echo esc_attr( (string) $user_id ); ?>"
>
	<option value="-1"><?php esc_html_e( 'Search for a user', 'wp-referral-code' ); ?></option>
</select>
