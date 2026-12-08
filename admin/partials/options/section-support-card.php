<?php
/**
 * Support and review card partial for the settings page.
 *
 * @package WP_Referral_Code
 */

if ( ! defined( 'WPINC' ) ) {
	die;
}
?>
<div class="card wrc-support-card">
	<div class="wrc-support-card__body">
		<div class="wrc-support-card__text">
			<h2><?php esc_html_e( 'Enjoying WP Referral Code?', 'wp-referral-code' ); ?></h2>
			<p><?php esc_html_e( 'Leave a review on WordPress.org or browse the documentation for hooks and customization guides.', 'wp-referral-code' ); ?></p>
		</div>
		<div class="wrc-support-card__actions">
			<a
				href="https://wordpress.org/support/plugin/wp-referral-code/reviews/#new-post"
				target="_blank"
				rel="noopener noreferrer"
				class="button button-secondary"
			>
				<?php esc_html_e( 'Leave a Review', 'wp-referral-code' ); ?>
			</a>
			<a
				href="https://shalior.ir/wp-referral-code"
				target="_blank"
				rel="noopener noreferrer"
				class="button button-link"
			>
				<?php esc_html_e( 'Documentation & Support', 'wp-referral-code' ); ?>
			</a>
		</div>
	</div>
</div>
