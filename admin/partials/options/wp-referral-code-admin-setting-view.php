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
<div class="wrap">
	<h1><?php echo esc_html( get_admin_page_title() ); ?></h1>
	<form action="options.php" method="post">
		<?php
		// output security fields for the registered setting.
		settings_fields( 'wp-referral-code' );
		// output setting sections and their fields.
		do_settings_sections( 'wp-referral-code' );
		// output save settings button.
		submit_button( __( 'Save Settings', 'wp-referral-code' ) );
		?>
	</form>

</div>

<div class="wrap wrc-shortcodes-table">
	<h1><?php esc_html_e( 'Available Shortcodes & Editor Blocks', 'wp-referral-code' ); ?></h1>
	<p class="description">
		<?php esc_html_e( 'Click any shortcode to copy it. Each shortcode also has a matching Block Editor block under the "WP Referral Code" category with live preview and visual customization controls.', 'wp-referral-code' ); ?>
	</p>
	<table>
		<thead>
		<tr>
			<th><?php esc_html_e( 'Shortcode', 'wp-referral-code' ); ?></th>
			<th><?php esc_html_e( 'Editor Block', 'wp-referral-code' ); ?></th>
			<th><?php esc_html_e( 'Description & Optional Attributes', 'wp-referral-code' ); ?></th>
		</tr>
		</thead>
		<tbody>
		<tr>
			<td class="wrc-shortcode">
				[wp-referral-code var="copy_ref_link"]
			</td>
			<td>
				<strong><?php esc_html_e( 'Copy Referral Link', 'wp-referral-code' ); ?></strong><br>
				<code>wp-referral-code/copy-ref-link</code>
			</td>
			<td>
				<?php esc_html_e( 'Displays a user-friendly box that allows the current user to easily copy their referral link or code.', 'wp-referral-code' ); ?><br>
				<small>
					<strong><?php esc_html_e( 'Options:', 'wp-referral-code' ); ?></strong>
					<code>copy_target</code> (ref_link|ref_code), <code>label</code>, <code>button_text</code>, <code>show_icon</code>, <code>copied_text</code>, <code>button_position</code> (right|left), <code>button_bg_color</code>, <code>button_text_color</code>, <code>input_bg_color</code>, <code>input_text_color</code>, <code>border_radius</code>, <code>logged_out_message</code>
				</small>
			</td>
		</tr>
		<tr>
			<td class="wrc-shortcode">
				[wp-referral-code var="ref_code"]
			</td>
			<td>
				<strong><?php esc_html_e( 'Referral Code', 'wp-referral-code' ); ?></strong><br>
				<code>wp-referral-code/ref-code</code>
			</td>
			<td>
				<?php esc_html_e( 'Displays the current user\'s unique referral code.', 'wp-referral-code' ); ?><br>
				<small>
					<strong><?php esc_html_e( 'Options:', 'wp-referral-code' ); ?></strong>
					<code>prefix</code>, <code>suffix</code>, <code>tag</code> (span|p|div|code|strong), <code>copy_on_click</code>, <code>copied_text</code>, <code>logged_out_message</code>
				</small>
			</td>
		</tr>

		<tr>
			<td class="wrc-shortcode">
				[wp-referral-code var="ref_link"]
			</td>
			<td>
				<strong><?php esc_html_e( 'Referral Link', 'wp-referral-code' ); ?></strong><br>
				<code>wp-referral-code/ref-link</code>
			</td>
			<td>
				<?php esc_html_e( 'Displays the referral link specific to the current user, including their referral code and registration URL.', 'wp-referral-code' ); ?><br>
				<small>
					<strong><?php esc_html_e( 'Options:', 'wp-referral-code' ); ?></strong>
					<code>as_link</code>, <code>link_text</code>, <code>open_in_new_tab</code>, <code>prefix</code>, <code>suffix</code>, <code>logged_out_message</code>
				</small>
			</td>
		</tr>

		<tr>
			<td class="wrc-shortcode">
				[wp-referral-code var="invited_count"]
			</td>
			<td>
				<strong><?php esc_html_e( 'Invited Users Count', 'wp-referral-code' ); ?></strong><br>
				<code>wp-referral-code/invited-count</code>
			</td>
			<td>
				<?php esc_html_e( 'Displays the number of users that the current user has successfully referred.', 'wp-referral-code' ); ?><br>
				<small>
					<strong><?php esc_html_e( 'Options:', 'wp-referral-code' ); ?></strong>
					<code>prefix</code>, <code>suffix</code>, <code>singular_label</code>, <code>plural_label</code>, <code>zero_text</code>, <code>logged_out_message</code>
				</small>
			</td>
		</tr>

		<tr>
			<td class="wrc-shortcode">
				[wp-referral-code var="invited_list"]
			</td>
			<td>
				<strong><?php esc_html_e( 'Invited Users List', 'wp-referral-code' ); ?></strong><br>
				<code>wp-referral-code/invited-list</code>
			</td>
			<td>
				<?php esc_html_e( 'Displays a list of users that the current user has successfully referred. Hooks remain supported for custom formatting.', 'wp-referral-code' ); ?><br>
				<small>
					<strong><?php esc_html_e( 'Options:', 'wp-referral-code' ); ?></strong>
					<code>list_style</code> (ul|ol), <code>display_field</code>, <code>show_avatar</code>, <code>avatar_size</code>, <code>show_date</code>, <code>limit</code>, <code>order</code> (asc|desc), <code>empty_message</code>, <code>logged_out_message</code>
				</small>
			</td>
		</tr>

		<tr>
			<td class="wrc-shortcode">
				[wp-referral-code var="most_referring_users"]
			</td>
			<td>
				<strong><?php esc_html_e( 'Top Referring Users', 'wp-referral-code' ); ?></strong><br>
				<code>wp-referral-code/most-referring-users</code>
			</td>
			<td>
				<?php esc_html_e( 'Displays a leaderboard table of the top referring users.', 'wp-referral-code' ); ?><br>
				<small>
					<strong><?php esc_html_e( 'Options:', 'wp-referral-code' ); ?></strong>
					<code>limit</code>, <code>display_field</code>, <code>show_rank</code>, <code>show_avatar</code>, <code>avatar_size</code>, <code>show_header</code>, <code>rank_heading</code>, <code>user_heading</code>, <code>count_heading</code>, <code>striped</code>, <code>show_to_guests</code>, <code>empty_message</code>, <code>logged_out_message</code>
				</small>
			</td>
		</tr>
		</tbody>
	</table>
</div>

<!-- Asking for review -->
<div class="wrap" style="border: 1px solid #ddd; background-color: #f9f9f9; padding: 20px;">
	<h3 style="margin-top: 0;"><?php esc_html_e( 'Enjoying the plugin?', 'wp-referral-code' ); ?></h3>
	<p><?php esc_html_e( 'Help me out by leaving a review on WordPress.org.', 'wp-referral-code' ); ?></p>
	<a href="https://wordpress.org/support/plugin/wp-referral-code/reviews/#new-post" target="_blank">
		<?php esc_html_e( 'Leave a review', 'wp-referral-code' ); ?>
	</a>
</div>


<div class="wrc-toast">
	<div class="wrc-toast-content">
		<?php esc_html_e( 'Copied to clipboard!', 'wp-referral-code' ); ?>
	</div>
</div>


<script>
	jQuery(document).ready(function () {
		jQuery('.wrc-shortcode').click(function () {
			var range = document.createRange();
			range.selectNode(jQuery(this)[0]);
			window.getSelection().removeAllRanges();
			window.getSelection().addRange(range);
			document.execCommand('copy');
			window.getSelection().removeAllRanges();

			let toast = jQuery('.wrc-toast');
			if (!toast.hasClass('show')) {
				toast.addClass('show');
				setTimeout(function () {
					toast.removeClass('show');
				}, 1300);
			}
		});
	});
</script>

<style>
	/* keyframes for fade in and out animation */
	@keyframes fadein {
		from {
			opacity: 0;
		}
		to {
			opacity: .85;
		}
	}

	@keyframes fadeout {
		from {
			opacity: .85;
		}
		to {
			opacity: 0;
		}
	}

	/* CSS code for toast */
	td.wrc-shortcode {
		padding: 1rem;
		font-weight: bold;
		cursor: pointer;
		font-family: monospace, serif, Arial, "Times New Roman", "Bitstream Charter", Times, serif;
	}

	.wrc-toast {
		visibility: hidden;
		min-width: 250px;
		margin-left: -125px;
		background-color: #0a4b83;
		color: #fff;
		text-align: center;
		border-radius: 2px;
		padding: .5rem 1rem;
		position: fixed;
		z-index: 1;
		left: 50%;
		bottom: 30px;
		font-size: 1rem;
		opacity: 0;
		transition: opacity 300ms;
	}

	.wrc-toast.show {
		visibility: visible;
		animation: fadein 0.5s ease, fadeout 0.5s ease 1.3s;
		opacity: .85;
	}

	.wrc-shortcodes-table table {
		border-collapse: collapse;
		width: 100%;
		max-width: 100%;
		overflow-x: auto;
		margin-top: 1rem;
	}

	.wrc-shortcodes-table th,
	.wrc-shortcodes-table td {
		border: 1px solid rgba(169, 169, 169, 0.91);
		padding: 8px;
		text-align: left;
	}

	.wrc-shortcodes-table th {
		background-color: #f5f5f5;
		font-weight: bold;
	}

	.wrc-shortcodes-table tr:nth-child(even) {
		background-color: #f2f2f2;
	}

	.wrc-shortcodes-table tr:hover {
		background-color: #ddd;
	}

	@media (max-width: 768px) {
		.wrc-shortcodes-table table {
			display: block;
			overflow-y: hidden;
			border: none;
		}

		.wrc-shortcodes-table thead {
			display: none;
		}

		.wrc-shortcodes-table tbody {
			display: block;
			width: auto;
			position: relative;
			overflow-x: auto;
			white-space: nowrap;
		}

		.wrc-shortcodes-table th,
		.wrc-shortcodes-table td {
			display: block;
			border: none;
			text-align: left;
		}

		.wrc-shortcodes-table td:before {
			content: attr(data-label);
			float: left;
			text-transform: uppercase;
			font-weight: bold;
			padding-right: 1em;
		}
	}

</style>
