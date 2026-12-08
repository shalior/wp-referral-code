<?php
/**
 * Invited users list shortcode and block view.
 *
 * @var int[] $invited_users List of invited user IDs.
 * @var array $view_args     Optional rendering arguments.
 * @package WP_Referral_Code
 */

if ( ! defined( 'WPINC' ) ) {
	die;
}

$wrc_view_args      = isset( $view_args ) && is_array( $view_args ) ? $view_args : [];
$wrc_list_tag       = ( 'ol' === ( $wrc_view_args['list_style'] ?? 'ul' ) ) ? 'ol' : 'ul';
$wrc_display_field  = (string) ( $wrc_view_args['display_field'] ?? 'user_login' );
$wrc_show_avatar    = ! empty( $wrc_view_args['show_avatar'] );
$wrc_avatar_size    = (int) ( $wrc_view_args['avatar_size'] ?? 32 );
$wrc_show_date      = ! empty( $wrc_view_args['show_date'] );
$wrc_empty_override = trim( (string) ( $wrc_view_args['empty_message'] ?? '' ) );
$wrc_is_sample      = ! empty( $wrc_view_args['is_sample'] );
$wrc_sample_entries = isset( $wrc_view_args['sample_entries'] ) && is_array( $wrc_view_args['sample_entries'] ) ? $wrc_view_args['sample_entries'] : [];
$wrc_list_classes   = $wrc_show_avatar ? 'wrc-invited-users wrc-has-avatars' : 'wrc-invited-users';
$wrc_date_format    = (string) get_option( 'date_format' );

if ( $wrc_is_sample && ! empty( $wrc_sample_entries ) ) :
	?>
	<<?php echo esc_html( $wrc_list_tag ); ?> class="<?php echo esc_attr( $wrc_list_classes ); ?>">
		<?php foreach ( $wrc_sample_entries as $wrc_sample_user ) : ?>
			<?php
			$wrc_sample_name = $wrc_sample_user[ $wrc_display_field ] ?? $wrc_sample_user['user_login'];
			?>
			<li class="wrc-invited-user-item" id="wrc-invited-user-<?php echo esc_attr( (string) $wrc_sample_user['id'] ); ?>">
				<?php if ( $wrc_show_avatar ) : ?>
					<?php echo WP_Referral_Code_Renderer::get_sample_avatar_html( $wrc_avatar_size ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static safe SVG markup. ?>
				<?php endif; ?>
				<span class="wrc-invited-user-name"><?php echo esc_html( (string) $wrc_sample_name ); ?></span>
				<?php if ( $wrc_show_date && ! empty( $wrc_sample_user['registered'] ) ) : ?>
					<span class="wrc-invited-user-date"><?php echo esc_html( wp_date( $wrc_date_format, strtotime( (string) $wrc_sample_user['registered'] ) ) ); ?></span>
				<?php endif; ?>
			</li>
		<?php endforeach; ?>
	</<?php echo esc_html( $wrc_list_tag ); ?>>
<?php elseif ( ! empty( $invited_users ) ) : ?>
	<<?php echo esc_html( $wrc_list_tag ); ?> class="<?php echo esc_attr( $wrc_list_classes ); ?>">
		<?php foreach ( $invited_users as $wrc_invited_user_id ) : ?>
			<?php
			$wrc_user = get_user_by( 'id', $wrc_invited_user_id );
			if ( false !== $wrc_user ) :
				$wrc_display_value = WP_Referral_Code_Renderer::format_user_display( $wrc_user, $wrc_display_field );
				$wrc_filtered_text = apply_filters( 'wp_referral_code_invited_user_text', $wrc_display_value, $wrc_invited_user_id );
				?>
				<li class="wrc-invited-user-item" id="wrc-invited-user-<?php echo esc_attr( (string) $wrc_invited_user_id ); ?>">
					<?php if ( $wrc_show_avatar ) : ?>
						<?php echo get_avatar( $wrc_invited_user_id, $wrc_avatar_size, '', $wrc_user->display_name, [ 'class' => 'wrc-avatar' ] ); ?>
					<?php endif; ?>
					<span class="wrc-invited-user-name"><?php echo esc_html( (string) $wrc_filtered_text ); ?></span>
					<?php if ( $wrc_show_date && ! empty( $wrc_user->user_registered ) ) : ?>
						<span class="wrc-invited-user-date"><?php echo esc_html( wp_date( $wrc_date_format, strtotime( (string) $wrc_user->user_registered ) ) ); ?></span>
					<?php endif; ?>
				</li>
			<?php endif; ?>
		<?php endforeach; ?>
	</<?php echo esc_html( $wrc_list_tag ); ?>>
<?php else : ?>
	<?php
	$wrc_default_empty = '' !== $wrc_empty_override ? $wrc_empty_override : __( 'You have invited no one yet!', 'wp-referral-code' );
	?>
	<p class="wrc-empty-invite-list-message">
		<?php echo esc_html( (string) apply_filters( 'wp_referral_code_empty_list_message', $wrc_default_empty, get_current_user_id() ) ); ?>
	</p>
<?php endif; ?>
