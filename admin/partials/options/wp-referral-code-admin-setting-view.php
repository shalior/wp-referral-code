<?php
/**
 * Admin settings page view.
 *
 * @package WP_Referral_Code
 */

if ( ! defined( 'WPINC' ) ) {
	die;
}
?>
<div class="wrap wrc-settings-wrap">
	<h1><?php echo esc_html( get_admin_page_title() ); ?></h1>

	<form action="options.php" method="post">
		<?php
		settings_fields( 'wp-referral-code' );
		do_settings_sections( 'wp-referral-code' );
		submit_button();
		?>
	</form>

	<hr class="wrc-settings-divider">

	<?php
	require WP_REFERRAL_CODE_PATH . 'admin/partials/options/section-shortcodes-reference.php';
	require WP_REFERRAL_CODE_PATH . 'admin/partials/options/section-support-card.php';
	?>
</div>
