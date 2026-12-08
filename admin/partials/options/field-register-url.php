<?php
/**
 * Register URL option field partial.
 *
 * @package WP_Referral_Code
 */

if ( ! defined( 'WPINC' ) ) {
	die;
}

$wrc_field_id      = $args['label_for'];
$wrc_register_url  = $option[ $wrc_field_id ] ?? wp_registration_url();
$wrc_code_length   = max( 3, min( 10, (int) ( $option['code_length'] ?? WP_Referral_Code::DEFAULT_CODE_LENGTH ) ) );
$wrc_ref_query_var = wrc_get_ref_code_query();
$wrc_sample_code   = substr( 'a7x9k2m4p8', 0, $wrc_code_length );
$wrc_example_link  = add_query_arg( [ $wrc_ref_query_var => $wrc_sample_code ], $wrc_register_url );
?>
<input
	type="url"
	id="<?php echo esc_attr( $wrc_field_id ); ?>"
	class="regular-text code"
	name="wp_referral_code_options[<?php echo esc_attr( $wrc_field_id ); ?>]"
	value="<?php echo esc_url( $wrc_register_url ); ?>"
	placeholder="<?php echo esc_attr( wp_registration_url() ); ?>"
	required
>
<p class="description wrc-link-preview">
	<?php esc_html_e( 'Sign-up page used to build referral links, e.g.', 'wp-referral-code' ); ?>
	<code id="wrc-ref-link-preview" data-query-var="<?php echo esc_attr( $wrc_ref_query_var ); ?>"><?php echo esc_html( $wrc_example_link ); ?></code>
</p>
