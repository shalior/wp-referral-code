<?php
/**
 * Expiration time option field partial.
 *
 * @package WP_Referral_Code
 */

if ( ! defined( 'WPINC' ) ) {
	die;
}
?>
<!-- Refer code Expiration time -->

<label for="<?php echo esc_attr( $args['label_for'] ); ?>"></label>
<input style="padding: .3em;"
	type="number"
	id="<?php echo esc_attr( $args['label_for'] ); ?>"
	name="wp_referral_code_options[<?php echo esc_attr( $args['label_for'] ); ?>]"
	value="<?php echo esc_attr( $option[ $args['label_for'] ] ?? WP_Referral_Code::DEFAULT_EXPIRATION_TIME ); ?>">
<br>

<small><?php esc_html_e( 'referral codes are permanent, this option is about plugin\'s cookies expiration time, just skip this if you don\'t know what a browser cookie is', 'wp-referral-code' ); ?></small>

<!-- Refer code Expiration time -->
