<?php
/**
 * Show referral info columns option field partial.
 *
 * @package WP_Referral_Code
 */

if ( ! defined( 'WPINC' ) ) {
	die;
}
?>
<label for="<?php echo esc_attr( $args['label_for'] ); ?>"></label>
<input type="checkbox"
	id="<?php echo esc_attr( $args['label_for'] ); ?>"
	name="wp_referral_code_options[<?php echo esc_attr( $args['label_for'] ); ?>]"
	value="1" <?php checked( $option[ $args['label_for'] ] ?? 0, 1 ); ?>>
<br>
<small class="helper-text"><?php esc_html_e( 'Check this box to show referral info columns in the users table.', 'wp-referral-code' ); ?></small>
