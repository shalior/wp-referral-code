<?php
/**
 * Expiration time option field partial.
 *
 * @package WP_Referral_Code
 */

if ( ! defined( 'WPINC' ) ) {
	die;
}

$wrc_field_id        = $args['label_for'];
$wrc_expiration_time = (int) ( $option[ $wrc_field_id ] ?? WP_Referral_Code::DEFAULT_EXPIRATION_TIME );
?>
<input
	type="number"
	id="<?php echo esc_attr( $wrc_field_id ); ?>"
	class="small-text"
	name="wp_referral_code_options[<?php echo esc_attr( $wrc_field_id ); ?>]"
	value="<?php echo esc_attr( (string) $wrc_expiration_time ); ?>"
	min="1"
	step="1"
	required
>
<span class="wrc-input-unit"><?php esc_html_e( 'hours', 'wp-referral-code' ); ?></span>
<p class="description">
	<?php esc_html_e( 'How long the referral cookie lasts before sign-up. Referral codes themselves never expire.', 'wp-referral-code' ); ?>
</p>
