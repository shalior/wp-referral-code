<?php
/**
 * Code length option field partial.
 *
 * @package WP_Referral_Code
 */

if ( ! defined( 'WPINC' ) ) {
	die;
}

$wrc_field_id    = $args['label_for'];
$wrc_code_length = (int) ( $option[ $wrc_field_id ] ?? WP_Referral_Code::DEFAULT_CODE_LENGTH );
?>
<fieldset>
	<legend class="screen-reader-text">
		<span><?php esc_html_e( 'Referral Code Length', 'wp-referral-code' ); ?></span>
	</legend>
	<input
		type="number"
		id="<?php echo esc_attr( $wrc_field_id ); ?>"
		class="small-text"
		name="wp_referral_code_options[<?php echo esc_attr( $wrc_field_id ); ?>]"
		value="<?php echo esc_attr( (string) $wrc_code_length ); ?>"
		min="3"
		max="10"
		step="1"
		required
	>
	<span class="wrc-input-unit"><?php esc_html_e( 'characters', 'wp-referral-code' ); ?></span>
	<p class="description">
		<?php esc_html_e( '3–10 characters. Applies to new codes only unless reset below.', 'wp-referral-code' ); ?>
	</p>

	<div class="wrc-field-suboption">
		<label for="reset_existing_codes">
			<input
				type="checkbox"
				id="reset_existing_codes"
				name="wp_referral_code_options[reset_existing_codes]"
				value="1"
			>
			<?php esc_html_e( 'Reset referral codes for all existing users', 'wp-referral-code' ); ?>
		</label>
		<p class="description">
			<?php esc_html_e( 'Regenerates all existing codes on save and invalidates previously shared links.', 'wp-referral-code' ); ?>
		</p>
	</div>
</fieldset>
