<?php
/**
 * Copy link shortcode and block view.
 *
 * @var WP_Refer_Code|null $ref_code  Optional referral code model instance.
 * @var array              $view_args Optional rendering arguments.
 * @package                WP_Referral_Code
 */

if ( ! defined( 'WPINC' ) ) {
	die;
}

$wrc_view_args = isset( $view_args ) && is_array( $view_args ) ? $view_args : [];

$wrc_copy_target     = $wrc_view_args['copy_target'] ?? 'ref_link';
$wrc_copy_value      = $wrc_view_args['copy_value'] ?? ( isset( $ref_code ) && $ref_code instanceof WP_Refer_Code ? $ref_code->get_ref_link() : '' );
$wrc_label           = (string) ( $wrc_view_args['label'] ?? '' );
$wrc_button_text     = (string) ( $wrc_view_args['button_text'] ?? '' );
$wrc_show_icon       = isset( $wrc_view_args['show_icon'] ) ? (bool) $wrc_view_args['show_icon'] : true;
$wrc_copied_text     = (string) ( $wrc_view_args['copied_text'] ?? __( 'Copied!', 'wp-referral-code' ) );
$wrc_button_position = ( 'left' === ( $wrc_view_args['button_position'] ?? 'right' ) ) ? 'left' : 'right';
$wrc_inline_style    = (string) ( $wrc_view_args['inline_style'] ?? '' );

$wrc_escaped_value = 'ref_code' === $wrc_copy_target ? esc_attr( $wrc_copy_value ) : esc_url( $wrc_copy_value );
$wrc_group_dir     = 'left' === $wrc_button_position ? 'ltr' : 'rtl';
$wrc_group_class   = 'left' === $wrc_button_position ? 'input-group wrc-btn-left' : 'input-group wrc-btn-right';
$wrc_input_id      = wp_unique_id( 'wrc-copy-input-' );
$wrc_aria_label    = '' !== trim( $wrc_button_text )
	? $wrc_button_text
	: ( 'ref_code' === $wrc_copy_target ? __( 'Copy referral code', 'wp-referral-code' ) : __( 'Copy referral link', 'wp-referral-code' ) );
?>
<div class="wprc-copy-link"<?php echo '' !== $wrc_inline_style ? ' style="' . esc_attr( $wrc_inline_style ) . '"' : ''; ?>>
	<?php if ( '' !== trim( $wrc_label ) ) : ?>
		<label class="wrc-copy-link-label" for="<?php echo esc_attr( $wrc_input_id ); ?>">
			<?php echo esc_html( $wrc_label ); ?>
		</label>
	<?php endif; ?>
	<div class="<?php echo esc_attr( $wrc_group_class ); ?>" dir="<?php echo esc_attr( $wrc_group_dir ); ?>">
		<span class="input-group-button">
			<button
				type="button"
				class="btn-copy"
				data-clipboard-text="<?php echo $wrc_escaped_value; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above via esc_url/esc_attr. ?>"
				data-copied-text="<?php echo esc_attr( $wrc_copied_text ); ?>"
				aria-label="<?php echo esc_attr( $wrc_aria_label ); ?>"
			>
				<?php if ( $wrc_show_icon ) : ?>
					<svg aria-hidden="true" focusable="false" fill="currentColor" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 115.77 122.88"><g><path fill-rule="evenodd" clip-rule="evenodd" d="M89.62,13.96v7.73h12.19h0.01v0.02c3.85,0.01,7.34,1.57,9.86,4.1c2.5,2.51,4.06,5.98,4.07,9.82h0.02v0.02 v73.27v0.01h-0.02c-0.01,3.84-1.57,7.33-4.1,9.86c-2.51,2.5-5.98,4.06-9.82,4.07v0.02h-0.02h-61.7H40.1v-0.02 c-3.84-0.01-7.34-1.57-9.86-4.1c-2.5-2.51-4.06-5.98-4.07-9.82h-0.02v-0.02V92.51H13.96h-0.01v-0.02c-3.84-0.01-7.34-1.57-9.86-4.1 c-2.5-2.51-4.06-5.98-4.07-9.82H0v-0.02V13.96v-0.01h0.02c0.01-3.85,1.58-7.34,4.1-9.86c2.51-2.5,5.98-4.06,9.82-4.07V0h0.02h61.7 h0.01v0.02c3.85,0.01,7.34,1.57,9.86,4.1c2.5,2.51,4.06,5.98,4.07,9.82h0.02V13.96L89.62,13.96z M79.04,21.69v-7.73v-0.02h0.02 c0-0.91-0.39-1.75-1.01-2.37c-0.61-0.61-1.46-1-2.37-1v0.02h-0.01h-61.7h-0.02v-0.02c-0.91,0-1.75,0.39-2.37,1.01 c-0.61,0.61-1,1.46-1,2.37h0.02v0.01v64.59v0.02h-0.02c0,0.91,0.39,1.75,1.01,2.37c0.61,0.61,1.46,1,2.37,1v-0.02h0.01h12.19V35.65 v-0.01h0.02c0.01-3.85,1.58-7.34,4.1-9.86c2.51-2.5,5.98-4.06,9.82-4.07v-0.02h0.02H79.04L79.04,21.69z M105.18,108.92V35.65v-0.02 h0.02c0-0.91-0.39-1.75-1.01-2.37c-0.61-0.61-1.46-1-2.37-1v0.02h-0.01h-61.7h-0.02v-0.02c-0.91,0-1.75,0.39-2.37,1.01 c-0.61,0.61-1,1.46-1,2.37h0.02v0.01v73.27v0.02h-0.02c0,0.91,0.39,1.75,1.01,2.37c0.61,0.61,1.46,1,2.37,1v-0.02h0.01h61.7h0.02 v0.02c0.91,0,1.75-0.39,2.37-1.01c0.61-0.61,1-1.46,1-2.37h-0.02V108.92L105.18,108.92z"/></g></svg>
				<?php endif; ?>
				<?php if ( '' !== trim( $wrc_button_text ) ) : ?>
					<span class="wrc-btn-copy-text"><?php echo esc_html( $wrc_button_text ); ?></span>
				<?php endif; ?>
			</button>
		</span>
		<div class="tooltip">
			<span class="tooltiptext" aria-live="polite"><?php echo esc_html( $wrc_copied_text ); ?></span>
			<input
				id="<?php echo esc_attr( $wrc_input_id ); ?>"
				class="copy-ref-link-input"
				readonly
				type="text"
				value="<?php echo $wrc_escaped_value; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above via esc_url/esc_attr. ?>"
				aria-label="<?php echo esc_attr( '' !== trim( $wrc_label ) ? $wrc_label : $wrc_aria_label ); ?>"
			>
		</div>
	</div>
</div>
