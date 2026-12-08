<?php
/**
 * Show referral info columns option field partial.
 *
 * @package WP_Referral_Code
 */

if ( ! defined( 'WPINC' ) ) {
	die;
}

$wrc_field_id = $args['label_for'];
?>
<fieldset>
	<legend class="screen-reader-text">
		<span><?php esc_html_e( 'Users Table Columns', 'wp-referral-code' ); ?></span>
	</legend>
	<label for="<?php echo esc_attr( $wrc_field_id ); ?>">
		<input
			type="checkbox"
			id="<?php echo esc_attr( $wrc_field_id ); ?>"
			name="wp_referral_code_options[<?php echo esc_attr( $wrc_field_id ); ?>]"
			value="1"
			<?php checked( (string) ( $option[ $wrc_field_id ] ?? '0' ), '1' ); ?>
		>
		<?php esc_html_e( 'Show "Referred by" and sortable "Invited users count" columns on the Users screen', 'wp-referral-code' ); ?>
	</label>
</fieldset>
