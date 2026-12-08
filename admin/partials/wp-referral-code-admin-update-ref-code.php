<?php
/**
 * Admin user-edit page view: Update referral code row.
 *
 * @var WP_Refer_Code $ref_code Class instance.
 * @package WP_Referral_Code
 */

if ( ! defined( 'WPINC' ) ) {
	die;
}
?>
<tr>
	<th scope="row">
		<label for="wrc_new_ref_code"><?php esc_html_e( 'Referral Code', 'wp-referral-code' ); ?></label>
	</th>
	<td>
		<input
			type="text"
			id="wrc_new_ref_code"
			name="wrc_new_ref_code"
			class="regular-text code wrc-ref-code-input"
			placeholder="<?php esc_attr_e( 'Referral code', 'wp-referral-code' ); ?>"
			value="<?php echo esc_attr( $ref_code->get_ref_code() ); ?>"
		>
		<p class="description">
			<?php esc_html_e( 'Must be unique across all users. Changes are saved when you update the profile.', 'wp-referral-code' ); ?>
		</p>
	</td>
</tr>
