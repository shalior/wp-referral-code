<?php
/**
 * Integration tests for WP Referral Code Gutenberg editor blocks.
 *
 * @package WP_Referral_Code
 */

class BlocksTest extends WP_UnitTestCase {

	public function tear_down() {
		unset( $_COOKIE['refer_code'] );
		wp_set_current_user( 0 );
		remove_all_filters( 'wp_referral_code_allow_sample_preview' );
		remove_all_filters( 'wp_referral_code_invited_user_text' );
		remove_all_filters( 'wp_referral_code_empty_list_message' );
		remove_all_filters( 'wp_referral_code_most_referring_user_text' );
		remove_all_filters( 'wp_referral_code_invited_limit_most_referring' );
		parent::tear_down();
	}

	public function test_block_category_is_registered(): void {
		$categories = apply_filters( 'block_categories_all', [], null );
		$slugs      = wp_list_pluck( $categories, 'slug' );

		$this->assertContains( WP_Referral_Code_Blocks::BLOCK_CATEGORY, $slugs );
	}

	public function test_all_six_blocks_are_registered(): void {
		$registry = WP_Block_Type_Registry::get_instance();
		$expected = [
			'wp-referral-code/ref-code',
			'wp-referral-code/ref-link',
			'wp-referral-code/invited-count',
			'wp-referral-code/invited-list',
			'wp-referral-code/most-referring-users',
			'wp-referral-code/copy-ref-link',
		];

		foreach ( $expected as $block_name ) {
			$this->assertTrue( $registry->is_registered( $block_name ), "Block {$block_name} should be registered." );
			$block_type = $registry->get_registered( $block_name );
			$this->assertSame( WP_Referral_Code_Blocks::BLOCK_CATEGORY, $block_type->category );
			$this->assertTrue( $block_type->is_dynamic(), "Block {$block_name} should be dynamic." );
		}
	}

	public function test_ref_code_block_renders_with_customizations(): void {
		$user_id = self::factory()->user->create();
		$ref     = new WP_Refer_Code( $user_id );
		wp_set_current_user( $user_id );

		$output = do_blocks(
			'<!-- wp:wp-referral-code/ref-code {"prefix":"My Code: ","tag":"code","copyOnClick":true,"copiedText":"Copied!","textAlign":"center"} /-->'
		);

		$this->assertStringContainsString( 'wp-block-wp-referral-code-ref-code', $output );
		$this->assertStringContainsString( 'has-text-align-center', $output );
		$this->assertStringContainsString( 'My Code: ', $output );
		$this->assertStringContainsString( 'wrc-copy-on-click', $output );
		$this->assertStringContainsString( $ref->get_ref_code(), $output );
	}

	public function test_ref_link_block_renders_clickable_link_by_default_and_plain_when_disabled(): void {
		$user_id = self::factory()->user->create();
		$ref     = new WP_Refer_Code( $user_id );
		wp_set_current_user( $user_id );

		$default_output = do_blocks( '<!-- wp:wp-referral-code/ref-link {"linkText":"Join Now","openInNewTab":true} /-->' );
		$this->assertStringContainsString( '<a class="wrc-ref-link"', $default_output );
		$this->assertStringContainsString( 'ref=' . $ref->get_ref_code(), $default_output );
		$this->assertStringContainsString( 'Join Now', $default_output );
		$this->assertStringContainsString( 'target="_blank"', $default_output );

		$plain_output = do_blocks( '<!-- wp:wp-referral-code/ref-link {"asLink":false} /-->' );
		$this->assertStringNotContainsString( '<a ', $plain_output );
		$this->assertStringContainsString( 'ref=' . $ref->get_ref_code(), $plain_output );
	}

	public function test_invited_count_block_renders_plural_and_zero_text(): void {
		$user_id = self::factory()->user->create();
		$ref     = new WP_Refer_Code( $user_id );
		wp_set_current_user( $user_id );

		$zero = do_blocks( '<!-- wp:wp-referral-code/invited-count {"zeroText":"Start inviting!"} /-->' );
		$this->assertStringContainsString( 'Start inviting!', $zero );

		$_COOKIE['refer_code'] = $ref->get_ref_code();
		self::factory()->user->create();

		$one = do_blocks( '<!-- wp:wp-referral-code/invited-count {"singularLabel":" referral","pluralLabel":" referrals"} /-->' );
		$this->assertStringContainsString( '1 referral', $one );
	}

	public function test_invited_list_block_renders_users_and_applies_existing_filters(): void {
		$referrer_id = self::factory()->user->create();
		$referrer    = new WP_Refer_Code( $referrer_id );
		wp_set_current_user( $referrer_id );

		$_COOKIE['refer_code'] = $referrer->get_ref_code();
		self::factory()->user->create( [ 'user_login' => 'block_invited_alpha' ] );

		add_filter(
			'wp_referral_code_invited_user_text',
			function ( string $text ): string {
				return 'USER:' . $text;
			}
		);

		$output = do_blocks( '<!-- wp:wp-referral-code/invited-list {"listStyle":"ol","showDate":true} /-->' );
		$this->assertStringContainsString( '<ol class="wrc-invited-users">', $output );
		$this->assertStringContainsString( 'USER:block_invited_alpha', $output );
		$this->assertStringContainsString( 'wrc-invited-user-date', $output );
	}

	public function test_most_referring_users_block_guest_visibility_and_table_options(): void {
		$referrer_id = self::factory()->user->create( [ 'user_login' => 'block_top_user' ] );
		$referrer    = new WP_Refer_Code( $referrer_id );

		$_COOKIE['refer_code'] = $referrer->get_ref_code();
		self::factory()->user->create();

		// Logged-out visitor sees leaderboard by default on block (showToGuests=true).
		wp_set_current_user( 0 );
		$public_output = do_blocks(
			'<!-- wp:wp-referral-code/most-referring-users {"showRank":true,"isStriped":true,"userHeading":"Referrer","countHeading":"Total"} /-->'
		);
		$this->assertStringContainsString( 'block_top_user', $public_output );
		$this->assertStringContainsString( 'wrc-table-striped', $public_output );
		$this->assertStringContainsString( 'Referrer', $public_output );
		$this->assertStringContainsString( 'Total', $public_output );

		// When showToGuests=false, guests see empty or loggedOutMessage.
		$restricted_output = do_blocks(
			'<!-- wp:wp-referral-code/most-referring-users {"showToGuests":false,"loggedOutMessage":"Members only"} /-->'
		);
		$this->assertStringNotContainsString( 'block_top_user', $restricted_output );
		$this->assertStringContainsString( 'Members only', $restricted_output );
	}

	public function test_copy_ref_link_block_renders_custom_styles_and_target(): void {
		$user_id = self::factory()->user->create();
		$ref     = new WP_Refer_Code( $user_id );
		wp_set_current_user( $user_id );

		$output = do_blocks(
			'<!-- wp:wp-referral-code/copy-ref-link {"copyTarget":"ref_code","label":"Share Code","buttonText":"Copy","buttonPosition":"left","buttonBgColor":"#2271b1","buttonTextColor":"#ffffff","borderRadius":10} /-->'
		);

		$this->assertStringContainsString( 'wp-block-wp-referral-code-copy-ref-link', $output );
		$this->assertStringContainsString( 'Share Code', $output );
		$this->assertStringContainsString( 'wrc-btn-left', $output );
		$this->assertStringContainsString( '--wrc-copy-btn-bg:#2271b1', $output );
		$this->assertStringContainsString( '--wrc-copy-radius:10px', $output );
		$this->assertStringContainsString( $ref->get_ref_code(), $output );
	}

	public function test_logged_out_blocks_hide_or_show_fallback_message(): void {
		wp_set_current_user( 0 );

		$hidden = do_blocks( '<!-- wp:wp-referral-code/ref-code /-->' );
		$this->assertSame( '', trim( $hidden ) );

		$with_message = do_blocks( '<!-- wp:wp-referral-code/copy-ref-link {"loggedOutMessage":"Log in to get your link"} /-->' );
		$this->assertStringContainsString( 'wrc-logged-out-message', $with_message );
		$this->assertStringContainsString( 'Log in to get your link', $with_message );
	}

	public function test_sample_preview_is_blocked_on_frontend_and_allowed_in_editor_context(): void {
		wp_set_current_user( 0 );

		// Frontend request with previewSampleData:true must NOT leak sample data.
		$frontend_output = do_blocks( '<!-- wp:wp-referral-code/invited-list {"previewSampleData":true} /-->' );
		$this->assertSame( '', trim( $frontend_output ) );
		$this->assertStringNotContainsString( 'alex_morgan', $frontend_output );

		// When authorized editor preview context is enabled, sample data renders.
		add_filter( 'wp_referral_code_allow_sample_preview', '__return_true' );
		$editor_output = do_blocks( '<!-- wp:wp-referral-code/invited-list {"previewSampleData":true,"displayField":"display_name","showAvatar":true} /-->' );
		$this->assertStringContainsString( 'Alex Morgan', $editor_output );
		$this->assertStringContainsString( 'wrc-sample-avatar', $editor_output );
	}
}
