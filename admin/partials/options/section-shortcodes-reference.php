<?php
/**
 * Shortcodes and Editor Blocks reference section partial.
 *
 * @package WP_Referral_Code
 */

if ( ! defined( 'WPINC' ) ) {
	die;
}
?>
<section class="wrc-shortcodes-section" aria-labelledby="wrc-shortcodes-heading">
	<h2 id="wrc-shortcodes-heading"><?php esc_html_e( 'Shortcodes & Editor Blocks', 'wp-referral-code' ); ?></h2>
	<p class="description">
		<?php esc_html_e( 'Click any row to copy its shortcode. Each also has a matching Block Editor block under "WP Referral Code".', 'wp-referral-code' ); ?>
	</p>

	<table class="widefat striped wrc-shortcodes-table">
		<thead>
			<tr>
				<th scope="col" class="wrc-col-shortcode"><?php esc_html_e( 'Shortcode', 'wp-referral-code' ); ?></th>
				<th scope="col" class="wrc-col-block"><?php esc_html_e( 'Editor Block', 'wp-referral-code' ); ?></th>
				<th scope="col" class="wrc-col-description"><?php esc_html_e( 'Description & Attributes', 'wp-referral-code' ); ?></th>
			</tr>
		</thead>
		<tbody>
			<?php foreach ( $shortcodes_reference as $wrc_item ) : ?>
				<?php $wrc_attr_count = count( $wrc_item['attributes'] ); ?>
				<tr
					class="wrc-shortcode-row"
					data-shortcode="<?php echo esc_attr( $wrc_item['shortcode'] ); ?>"
					title="<?php esc_attr_e( 'Click row to copy shortcode', 'wp-referral-code' ); ?>"
				>
					<td class="wrc-col-shortcode" data-colname="<?php esc_attr_e( 'Shortcode', 'wp-referral-code' ); ?>">
						<div class="wrc-shortcode-cell">
							<code class="wrc-shortcode" tabindex="0"><?php echo esc_html( $wrc_item['shortcode'] ); ?></code>
							<span class="wrc-copied-badge" aria-hidden="true"></span>
						</div>
					</td>
					<td class="wrc-col-block" data-colname="<?php esc_attr_e( 'Editor Block', 'wp-referral-code' ); ?>">
						<strong class="wrc-block-title"><?php echo esc_html( $wrc_item['block_title'] ); ?></strong>
						<code class="wrc-block-name"><?php echo esc_html( $wrc_item['block_name'] ); ?></code>
					</td>
					<td class="wrc-col-description" data-colname="<?php esc_attr_e( 'Description & Attributes', 'wp-referral-code' ); ?>">
						<p class="wrc-shortcode-desc"><?php echo esc_html( $wrc_item['description'] ); ?></p>
						<?php if ( $wrc_attr_count > 0 ) : ?>
							<details class="wrc-attributes-details">
								<summary>
									<?php
									printf(
										/* translators: %d: number of optional shortcode attributes. */
										esc_html( _n( 'Optional attribute (%d)', 'Optional attributes (%d)', $wrc_attr_count, 'wp-referral-code' ) ),
										(int) $wrc_attr_count
									);
									?>
								</summary>
								<div class="wrc-attributes-list">
									<?php foreach ( $wrc_item['attributes'] as $wrc_attribute ) : ?>
										<code><?php echo esc_html( $wrc_attribute ); ?></code>
									<?php endforeach; ?>
								</div>
							</details>
						<?php endif; ?>
					</td>
				</tr>
			<?php endforeach; ?>
		</tbody>
	</table>
</section>
