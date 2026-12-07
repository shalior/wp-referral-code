<?php
/**
 * Register URL option field partial.
 *
 * @package WP_Referral_Code
 */

if ( ! defined( 'WPINC' ) ) {
	die;
}
?>
<input style="padding: .5em;"
	id="<?php echo esc_attr( $args['label_for'] ); ?>"
	class="large-text"
	name="wp_referral_code_options[<?php echo esc_attr( $args['label_for'] ); ?>]"
	value="<?php echo esc_url( $option[ $args['label_for'] ] ?? wp_registration_url() ); ?>">
