<?php
/**
 * Admin user-edit page view: Referral link, referrer, and invited users rows.
 *
 * @var WP_Refer_Code $ref_code Class instance.
 * @var int           $user_id  User's ID.
 * @package WP_Referral_Code
 */

if ( ! defined( 'WPINC' ) ) {
	die;
}

$wrc_referrer_id       = $ref_code->get_referrer_id();
$wrc_referrer          = ! empty( $wrc_referrer_id ) ? get_userdata( (int) $wrc_referrer_id ) : false;
$wrc_invited_users_ids = $ref_code->get_invited_users_id();
$wrc_ref_link          = $ref_code->get_ref_link();

$wrc_invited_users = [];
foreach ( $wrc_invited_users_ids as $wrc_invited_user_id ) {
	$wrc_invited_user = get_userdata( (int) $wrc_invited_user_id );
	if ( $wrc_invited_user instanceof WP_User ) {
		$wrc_invited_users[] = $wrc_invited_user;
	}
}
?>
<tr>
	<th scope="row"><?php esc_html_e( 'Referral Link', 'wp-referral-code' ); ?></th>
	<td>
		<div class="wrc-ref-link-row">
			<code class="wrc-ref-link-code">
				<a href="<?php echo esc_url( $wrc_ref_link ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html( $wrc_ref_link ); ?></a>
			</code>
			<button
				type="button"
				class="button button-secondary button-small wrc-copy-ref-link"
				data-copy-text="<?php echo esc_attr( $wrc_ref_link ); ?>"
			>
				<?php esc_html_e( 'Copy', 'wp-referral-code' ); ?>
			</button>
		</div>
	</td>
</tr>

<tr>
	<th scope="row"><?php esc_html_e( 'Referred By', 'wp-referral-code' ); ?></th>
	<td>
		<?php if ( $wrc_referrer instanceof WP_User ) : ?>
			<?php
			$wrc_referrer_name  = Shalior_Grs_User_Edit::format_user_name( $wrc_referrer );
			$wrc_referrer_login = (string) $wrc_referrer->user_login;
			$wrc_referrer_url   = admin_url( 'user-edit.php?user_id=' . (int) $wrc_referrer->ID . '#wp-referral-code-user-edit' );
			?>
			<a href="<?php echo esc_url( $wrc_referrer_url ); ?>" class="wrc-user-link">
				<strong><?php echo esc_html( $wrc_referrer_name ); ?></strong>
			</a>
			<?php if ( $wrc_referrer_name !== $wrc_referrer_login ) : ?>
				<span class="wrc-user-handle"><?php echo esc_html( '@' . $wrc_referrer_login ); ?></span>
			<?php endif; ?>
		<?php else : ?>
			<span class="wrc-muted"><?php esc_html_e( 'None', 'wp-referral-code' ); ?></span>
		<?php endif; ?>
	</td>
</tr>

<tr>
	<th scope="row"><?php esc_html_e( 'Invited Users', 'wp-referral-code' ); ?></th>
	<td>
		<div class="wrc-invited-users-wrap">
			<ul class="wrc-invited-users-list wp-referral-code-invited-users"<?php echo empty( $wrc_invited_users ) ? ' hidden' : ''; ?>>
				<?php foreach ( $wrc_invited_users as $wrc_invited_user ) : ?>
					<?php
					$wrc_invited_id    = (int) $wrc_invited_user->ID;
					$wrc_invited_name  = Shalior_Grs_User_Edit::format_user_name( $wrc_invited_user );
					$wrc_invited_login = (string) $wrc_invited_user->user_login;
					$wrc_invited_url   = admin_url( 'user-edit.php?user_id=' . $wrc_invited_id . '#wp-referral-code-user-edit' );
					?>
					<li class="wrc-invited-user-row invited-user-item item" id="wrc-invited-user-<?php echo esc_attr( (string) $wrc_invited_id ); ?>">
						<span class="wrc-invited-user-info">
							<a href="<?php echo esc_url( $wrc_invited_url ); ?>" class="wrc-user-link"><?php echo esc_html( $wrc_invited_name ); ?></a>
							<?php if ( $wrc_invited_name !== $wrc_invited_login ) : ?>
								<span class="wrc-user-handle"><?php echo esc_html( '@' . $wrc_invited_login ); ?></span>
							<?php endif; ?>
						</span>
						<button
							type="button"
							class="button-link button-link-delete wrc-remove-relation delete-permanently"
							data-referrer-id="<?php echo esc_attr( (string) $user_id ); ?>"
							data-user-id="<?php echo esc_attr( (string) $wrc_invited_id ); ?>"
						>
							<?php esc_html_e( 'Remove', 'wp-referral-code' ); ?>
						</button>
					</li>
				<?php endforeach; ?>
			</ul>

			<p class="wrc-empty-state"<?php echo ! empty( $wrc_invited_users ) ? ' hidden' : ''; ?>>
				<?php esc_html_e( 'No invited users yet.', 'wp-referral-code' ); ?>
			</p>

			<div class="wrc-add-relation-controls">
				<label for="wrc-search-user-select" class="screen-reader-text">
					<?php esc_html_e( 'Add an invited user', 'wp-referral-code' ); ?>
				</label>
				<?php require WP_REFERRAL_CODE_PATH . 'admin/partials/user-select-search.php'; ?>
				<button
					type="button"
					id="wrc-add-rel-button"
					data-referrer-id="<?php echo esc_attr( (string) $user_id ); ?>"
					class="wrc-add-relation button button-secondary add"
					disabled
				>
					<?php esc_html_e( 'Add User', 'wp-referral-code' ); ?>
				</button>
			</div>
			<p class="description">
				<?php esc_html_e( 'Manually link an existing user who does not already have a referrer.', 'wp-referral-code' ); ?>
			</p>
		</div>
	</td>
</tr>
