<?php
/**
 * Fill WordPress users table with referral stats.
 *
 * @package    WP_Referral_Code
 * @subpackage WP_Referral_Code/admin
 */

if ( ! defined( 'WPINC' ) ) {
	die;
}

/**
 * Adds referral columns and sorting to the admin Users list table.
 */
class WP_Referral_Code_Users_Columns {

	/**
	 * Singleton instance.
	 *
	 * @var self|null
	 */
	private static ?self $instance = null;

	/**
	 * Constructor.
	 */
	public function __construct() {
		if ( ! is_admin() ) {
			return;
		}

		$options = WP_Referral_Code::get_options();
		if ( empty( $options['show_referral_info_columns'] ) ) {
			return;
		}

		add_action( 'load-users.php', [ $this, 'load_users_table' ] );
	}

	/**
	 * Returns singleton instance.
	 *
	 * @return WP_Referral_Code_Users_Columns
	 */
	public static function get_instance(): self {
		self::$instance ??= new self();

		return self::$instance;
	}

	/**
	 * Hooks columns and sorting callbacks on the Users admin screen.
	 *
	 * @return void
	 */
	public function load_users_table(): void {
		add_filter( 'manage_users_columns', [ $this, 'add_invite_count_col' ], 100, 1 );
		add_filter( 'manage_users_columns', [ $this, 'add_invited_by_col' ], 100, 1 );

		add_filter( 'manage_users_custom_column', [ $this, 'fill_cells' ], 100, 3 );
		add_filter( 'manage_users_sortable_columns', [ $this, 'register_invite_count_as_sortable' ] );
		add_action( 'pre_user_query', [ $this, 'sort_by_invite_count' ] );
	}

	/**
	 * Adds the Referred by column.
	 *
	 * @param array $cols Columns array.
	 *
	 * @return array
	 */
	public function add_invited_by_col( array $cols ): array {
		$cols['invited_by'] = __( 'Referred by', 'wp-referral-code' );

		return $cols;
	}

	/**
	 * Adds the Invited users count column.
	 *
	 * @param array $cols Columns array.
	 *
	 * @return array
	 */
	public function add_invite_count_col( array $cols ): array {
		$cols['invited_users_count'] = __( 'Invited users count', 'wp-referral-code' );

		return $cols;
	}

	/**
	 * Populates custom referral columns for each user row.
	 *
	 * @param string $value    Current cell value.
	 * @param string $col_name Column key.
	 * @param int    $user_id  Row user ID.
	 *
	 * @return string
	 */
	public function fill_cells( string $value, string $col_name, int $user_id ): string {
		if ( 'invited_users_count' === $col_name ) {
			$ref_code = new WP_Refer_Code( $user_id );

			return esc_html( (string) count( $ref_code->get_invited_users_id() ) );
		}

		if ( 'invited_by' === $col_name ) {
			$referrer_id = ( new WP_Refer_Code( $user_id ) )->get_referrer_id();
			if ( empty( $referrer_id ) ) {
				return '';
			}

			$referrer = get_userdata( $referrer_id );
			if ( ! $referrer instanceof WP_User ) {
				return '';
			}

			$referrer_username = esc_html( $referrer->user_login );
			if ( current_user_can( 'edit_user', $referrer_id ) ) {
				$request_uri = isset( $_SERVER['REQUEST_URI'] )
					? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) )
					: '';
				$edit_link   = esc_url( add_query_arg( 'wp_http_referer', rawurlencode( $request_uri ), get_edit_user_link( $referrer_id ) ) );
				$edit        = "<strong><a href=\"{$edit_link}\">{$referrer_username}</a></strong>";
			} else {
				$edit = "<strong>{$referrer_username}</strong>";
			}

			return $edit;
		}

		return $value;
	}

	/**
	 * Registers invited_users_count as a sortable column.
	 *
	 * @param array $sortable_columns Sortable columns array.
	 *
	 * @return array
	 */
	public function register_invite_count_as_sortable( array $sortable_columns ): array {
		$sortable_columns['invited_users_count'] = 'invited_users_count';
		return $sortable_columns;
	}

	/**
	 * Modifies WP_User_Query SQL to sort users by invited user count.
	 *
	 * @param WP_User_Query $query User query object.
	 *
	 * @return void
	 */
	public function sort_by_invite_count( WP_User_Query $query ): void {
		if ( ! is_admin() || 'invited_users_count' !== $query->get( 'orderby' ) ) {
			return;
		}

		global $wpdb;

		$order = 'ASC' === strtoupper( (string) $query->get( 'order' ) ) ? 'ASC' : 'DESC';

		$subquery = $wpdb->prepare(
			"SELECT CAST(meta_value AS UNSIGNED) AS referrer_id, COUNT(*) AS invited_count FROM {$wpdb->usermeta} WHERE meta_key = %s AND meta_value != '' GROUP BY CAST(meta_value AS UNSIGNED)",
			WP_Refer_Code::META_REFERRER_ID
		);

		$query->query_from   .= " LEFT JOIN ({$subquery}) AS wrc_counts ON {$wpdb->users}.ID = wrc_counts.referrer_id";
		$query->query_orderby = "ORDER BY COALESCE(wrc_counts.invited_count, 0) {$order}, {$wpdb->users}.ID {$order}";
	}
}

WP_Referral_Code_Users_Columns::get_instance();
