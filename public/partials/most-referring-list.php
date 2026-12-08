<?php
/**
 * Most referring users shortcode and block view.
 *
 * @var array $results   Query results of top referring users.
 * @var array $view_args Optional rendering arguments.
 * @package WP_Referral_Code
 */

if ( ! defined( 'WPINC' ) ) {
	die;
}

$wrc_view_args      = isset( $view_args ) && is_array( $view_args ) ? $view_args : [];
$wrc_display_field  = (string) ( $wrc_view_args['display_field'] ?? 'user_login' );
$wrc_show_rank      = ! empty( $wrc_view_args['show_rank'] );
$wrc_show_avatar    = ! empty( $wrc_view_args['show_avatar'] );
$wrc_avatar_size    = (int) ( $wrc_view_args['avatar_size'] ?? 32 );
$wrc_show_header    = isset( $wrc_view_args['show_header'] ) ? (bool) $wrc_view_args['show_header'] : true;
$wrc_is_striped     = ! empty( $wrc_view_args['is_striped'] );
$wrc_is_sample      = ! empty( $wrc_view_args['is_sample'] );
$wrc_rank_heading   = trim( (string) ( $wrc_view_args['rank_heading'] ?? '' ) );
$wrc_user_heading   = trim( (string) ( $wrc_view_args['user_heading'] ?? '' ) );
$wrc_count_heading  = trim( (string) ( $wrc_view_args['count_heading'] ?? '' ) );
$wrc_empty_override = trim( (string) ( $wrc_view_args['empty_message'] ?? '' ) );

$wrc_rank_heading  = '' !== $wrc_rank_heading ? $wrc_rank_heading : __( '#', 'wp-referral-code' );
$wrc_user_heading  = '' !== $wrc_user_heading ? $wrc_user_heading : __( 'User', 'wp-referral-code' );
$wrc_count_heading = '' !== $wrc_count_heading ? $wrc_count_heading : __( 'Count', 'wp-referral-code' );
$wrc_table_classes = $wrc_is_striped ? 'wrc-most-referring-table wrc-table-striped' : 'wrc-most-referring-table';
?>
<?php if ( ! empty( $results ) ) : ?>
<table class="<?php echo esc_attr( $wrc_table_classes ); ?>">
	<?php if ( $wrc_show_header ) : ?>
	<thead class="wrc-most-referring-thead">
	<tr>
		<?php if ( $wrc_show_rank ) : ?>
			<th class="wrc-most-referring-rank-col" scope="col"><?php echo esc_html( $wrc_rank_heading ); ?></th>
		<?php endif; ?>
		<th scope="col"><?php echo esc_html( $wrc_user_heading ); ?></th>
		<th scope="col"><?php echo esc_html( $wrc_count_heading ); ?></th>
	</tr>
	</thead>
	<?php endif; ?>
	<tbody class="wrc-most-referring-tbody">
	<?php
	$wrc_rank = 0;
	foreach ( $results as $wrc_result ) :
		if ( $wrc_is_sample ) {
			++$wrc_rank;
			$wrc_display_name = (string) ( $wrc_result[ $wrc_display_field ] ?? $wrc_result['user_login'] );
			$wrc_avatar_html  = $wrc_show_avatar ? WP_Referral_Code_Renderer::get_sample_avatar_html( $wrc_avatar_size ) : '';
		} else {
			$wrc_user = get_user_by( 'id', $wrc_result['id'] );
			if ( false === $wrc_user ) {
				continue;
			}
			++$wrc_rank;
			$wrc_base_label   = WP_Referral_Code_Renderer::format_user_display( $wrc_user, $wrc_display_field );
			$wrc_display_name = (string) apply_filters( 'wp_referral_code_most_referring_user_text', $wrc_base_label, $wrc_result['id'] );
			$wrc_avatar_html  = $wrc_show_avatar
				? (string) get_avatar( (int) $wrc_result['id'], $wrc_avatar_size, '', $wrc_user->display_name, [ 'class' => 'wrc-avatar' ] )
				: '';
		}
		?>
		<tr>
			<?php if ( $wrc_show_rank ) : ?>
				<td class="wrc-most-referring-rank-col"><?php echo esc_html( (string) $wrc_rank ); ?></td>
			<?php endif; ?>
			<td>
				<?php if ( $wrc_show_avatar ) : ?>
					<span class="wrc-most-referring-user-cell">
						<?php echo $wrc_avatar_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Safe output from get_avatar() or static SVG. ?>
						<span><?php echo esc_html( $wrc_display_name ); ?></span>
					</span>
				<?php else : ?>
					<?php echo esc_html( $wrc_display_name ); ?>
				<?php endif; ?>
			</td>
			<td><?php echo esc_html( (string) $wrc_result['counted'] ); ?></td>
		</tr>
	<?php endforeach; ?>
	</tbody>
</table>
<?php else : ?>
	<?php
	$wrc_default_empty = '' !== $wrc_empty_override ? $wrc_empty_override : __( 'No Referrals yet! be the first one.', 'wp-referral-code' );
	?>
	<p class="wrc-empty-most-referring-message">
		<?php echo esc_html( (string) apply_filters( 'wp_referral_code_empty_most_referring_message', $wrc_default_empty ) ); ?>
	</p>
<?php endif; ?>
