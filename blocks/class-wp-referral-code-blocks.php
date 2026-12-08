<?php
/**
 * Gutenberg block registration and dynamic render callbacks.
 *
 * @package    WP_Referral_Code
 * @subpackage WP_Referral_Code/blocks
 */

if ( ! defined( 'WPINC' ) ) {
	die;
}

/**
 * Registers all WP Referral Code dynamic editor blocks.
 */
class WP_Referral_Code_Blocks {

	/**
	 * Block category slug.
	 *
	 * @var string
	 */
	public const BLOCK_CATEGORY = 'wp-referral-code';

	/**
	 * Registers WordPress hooks for block category and block types.
	 */
	public function __construct() {
		add_filter( 'block_categories_all', [ $this, 'register_block_category' ], 10, 2 );
		add_action( 'init', [ $this, 'register_blocks' ] );
	}

	/**
	 * Adds the WP Referral Code block category to the block inserter.
	 *
	 * @param array                   $categories Existing block categories.
	 * @param WP_Block_Editor_Context $context    Block editor context.
	 *
	 * @return array
	 */
	public function register_block_category( array $categories, $context ): array { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed
		foreach ( $categories as $category ) {
			if ( isset( $category['slug'] ) && self::BLOCK_CATEGORY === $category['slug'] ) {
				return $categories;
			}
		}

		array_unshift(
			$categories,
			[
				'slug'  => self::BLOCK_CATEGORY,
				'title' => __( 'WP Referral Code', 'wp-referral-code' ),
				'icon'  => 'share',
			]
		);

		return $categories;
	}

	/**
	 * Registers all six dynamic blocks from their compiled block.json directories.
	 *
	 * Uses render_callback instead of block.json's render field to retain
	 * WordPress 6.0 compatibility.
	 *
	 * @return void
	 */
	public function register_blocks(): void {
		$blocks = [
			'ref-code'             => [ $this, 'render_ref_code_block' ],
			'ref-link'             => [ $this, 'render_ref_link_block' ],
			'invited-count'        => [ $this, 'render_invited_count_block' ],
			'invited-list'         => [ $this, 'render_invited_list_block' ],
			'most-referring-users' => [ $this, 'render_most_referring_users_block' ],
			'copy-ref-link'        => [ $this, 'render_copy_ref_link_block' ],
		];

		foreach ( $blocks as $slug => $callback ) {
			$block_dir = WP_REFERRAL_CODE_PATH . 'blocks/build/' . $slug;
			if ( ! file_exists( $block_dir . '/block.json' ) ) {
				continue;
			}

			register_block_type(
				$block_dir,
				[
					'render_callback' => $callback,
				]
			);
		}
	}

	/**
	 * Wraps rendered block HTML with WordPress block wrapper attributes.
	 *
	 * @param string $html       Inner rendered HTML.
	 * @param array  $attributes Block attributes.
	 * @param string $empty_hint Editor-only placeholder text if output is empty.
	 *
	 * @return string
	 */
	private function wrap_block_output( string $html, array $attributes, string $empty_hint = '' ): string {
		$is_editor_preview = defined( 'REST_REQUEST' ) && REST_REQUEST && current_user_can( 'edit_posts' );

		if ( '' === $html ) {
			if ( ! $is_editor_preview ) {
				return '';
			}

			$hint = '' !== $empty_hint
				? $empty_hint
				: __( 'This block is hidden for logged-out visitors unless a fallback message is configured.', 'wp-referral-code' );

			$html = '<div class="wrc-block-editor-placeholder">' . esc_html( $hint ) . '</div>';
		}

		$extra = [];
		if ( ! empty( $attributes['textAlign'] ) ) {
			$allowed_align = [ 'left', 'center', 'right' ];
			$align         = (string) $attributes['textAlign'];
			if ( in_array( $align, $allowed_align, true ) ) {
				$extra['class'] = 'has-text-align-' . $align;
			}
		}

		$wrapper_attributes = get_block_wrapper_attributes( $extra );

		return sprintf( '<div %1$s>%2$s</div>', $wrapper_attributes, $html );
	}

	/**
	 * Renders the Referral Code block.
	 *
	 * @param array $attributes Block attributes.
	 *
	 * @return string
	 */
	public function render_ref_code_block( array $attributes ): string {
		$html = WP_Referral_Code_Renderer::render_ref_code(
			[
				'prefix'              => $attributes['prefix'] ?? '',
				'suffix'              => $attributes['suffix'] ?? '',
				'tag'                 => $attributes['tag'] ?? 'span',
				'copy_on_click'       => $attributes['copyOnClick'] ?? false,
				'copied_text'         => $attributes['copiedText'] ?? '',
				'logged_out_message'  => $attributes['loggedOutMessage'] ?? '',
				'preview_sample_data' => $attributes['previewSampleData'] ?? false,
			]
		);

		return $this->wrap_block_output( $html, $attributes );
	}

	/**
	 * Renders the Referral Link block.
	 *
	 * @param array $attributes Block attributes.
	 *
	 * @return string
	 */
	public function render_ref_link_block( array $attributes ): string {
		$html = WP_Referral_Code_Renderer::render_ref_link(
			[
				'as_link'             => $attributes['asLink'] ?? true,
				'link_text'           => $attributes['linkText'] ?? '',
				'open_in_new_tab'     => $attributes['openInNewTab'] ?? false,
				'prefix'              => $attributes['prefix'] ?? '',
				'suffix'              => $attributes['suffix'] ?? '',
				'logged_out_message'  => $attributes['loggedOutMessage'] ?? '',
				'preview_sample_data' => $attributes['previewSampleData'] ?? false,
			]
		);

		return $this->wrap_block_output( $html, $attributes );
	}

	/**
	 * Renders the Invited Users Count block.
	 *
	 * @param array $attributes Block attributes.
	 *
	 * @return string
	 */
	public function render_invited_count_block( array $attributes ): string {
		$html = WP_Referral_Code_Renderer::render_invited_count(
			[
				'prefix'              => $attributes['prefix'] ?? '',
				'suffix'              => $attributes['suffix'] ?? '',
				'singular_label'      => $attributes['singularLabel'] ?? '',
				'plural_label'        => $attributes['pluralLabel'] ?? '',
				'zero_text'           => $attributes['zeroText'] ?? '',
				'logged_out_message'  => $attributes['loggedOutMessage'] ?? '',
				'preview_sample_data' => $attributes['previewSampleData'] ?? false,
			]
		);

		return $this->wrap_block_output( $html, $attributes );
	}

	/**
	 * Renders the Invited Users List block.
	 *
	 * @param array $attributes Block attributes.
	 *
	 * @return string
	 */
	public function render_invited_list_block( array $attributes ): string {
		$html = WP_Referral_Code_Renderer::render_invited_list(
			[
				'list_style'          => $attributes['listStyle'] ?? 'ul',
				'display_field'       => $attributes['displayField'] ?? 'user_login',
				'show_avatar'         => $attributes['showAvatar'] ?? false,
				'avatar_size'         => $attributes['avatarSize'] ?? 32,
				'show_date'           => $attributes['showDate'] ?? false,
				'limit'               => $attributes['limit'] ?? 0,
				'order'               => $attributes['order'] ?? 'asc',
				'empty_message'       => $attributes['emptyMessage'] ?? '',
				'logged_out_message'  => $attributes['loggedOutMessage'] ?? '',
				'preview_sample_data' => $attributes['previewSampleData'] ?? false,
			]
		);

		return $this->wrap_block_output( $html, $attributes );
	}

	/**
	 * Renders the Top Referring Users block.
	 *
	 * @param array $attributes Block attributes.
	 *
	 * @return string
	 */
	public function render_most_referring_users_block( array $attributes ): string {
		$html = WP_Referral_Code_Renderer::render_most_referring_users(
			[
				'limit'               => $attributes['limit'] ?? 10,
				'display_field'       => $attributes['displayField'] ?? 'user_login',
				'show_rank'           => $attributes['showRank'] ?? false,
				'show_avatar'         => $attributes['showAvatar'] ?? false,
				'avatar_size'         => $attributes['avatarSize'] ?? 32,
				'show_header'         => $attributes['showHeader'] ?? true,
				'rank_heading'        => $attributes['rankHeading'] ?? '',
				'user_heading'        => $attributes['userHeading'] ?? '',
				'count_heading'       => $attributes['countHeading'] ?? '',
				'is_striped'          => $attributes['isStriped'] ?? false,
				'empty_message'       => $attributes['emptyMessage'] ?? '',
				'show_to_guests'      => $attributes['showToGuests'] ?? true,
				'logged_out_message'  => $attributes['loggedOutMessage'] ?? '',
				'preview_sample_data' => $attributes['previewSampleData'] ?? false,
			]
		);

		return $this->wrap_block_output( $html, $attributes );
	}

	/**
	 * Renders the Copy Referral Link block.
	 *
	 * @param array $attributes Block attributes.
	 *
	 * @return string
	 */
	public function render_copy_ref_link_block( array $attributes ): string {
		$html = WP_Referral_Code_Renderer::render_copy_ref_link(
			[
				'copy_target'         => $attributes['copyTarget'] ?? 'ref_link',
				'label'               => $attributes['label'] ?? '',
				'button_text'         => $attributes['buttonText'] ?? '',
				'show_icon'           => $attributes['showIcon'] ?? true,
				'copied_text'         => $attributes['copiedText'] ?? '',
				'button_position'     => $attributes['buttonPosition'] ?? 'right',
				'button_bg_color'     => $attributes['buttonBgColor'] ?? '',
				'button_text_color'   => $attributes['buttonTextColor'] ?? '',
				'input_bg_color'      => $attributes['inputBgColor'] ?? '',
				'input_text_color'    => $attributes['inputTextColor'] ?? '',
				'border_radius'       => $attributes['borderRadius'] ?? 3,
				'logged_out_message'  => $attributes['loggedOutMessage'] ?? '',
				'preview_sample_data' => $attributes['previewSampleData'] ?? false,
			]
		);

		return $this->wrap_block_output( $html, $attributes );
	}
}
