<?php
/**
 * Admin user search AJAX handler for Select2.
 *
 * @package    WP_Referral_Code
 * @subpackage WP_Referral_Code/admin
 */

if ( ! defined( 'WPINC' ) ) {
	die;
}

/**
 * Edit user screen class.
 *
 * @access public
 */
final class Shalior_Search_User {

	/**
	 * Singleton instance.
	 *
	 * @var self|null
	 */
	private static ?self $instance = null;

	/**
	 * Sets up needed actions/filters for the admin to initialize.
	 *
	 * @return void
	 * @since  1.0.0
	 * @access public
	 */
	public function __construct() {
		if ( ! is_admin() ) {
			return;
		}

		// Only run our customization on the 'user-edit.php' and 'profile.php' pages in the admin.
		add_action( 'load-user-edit.php', [ $this, 'load_user_edit' ] );
		add_action( 'load-profile.php', [ $this, 'load_user_edit' ] );
		add_action( 'wp_ajax_wp_referral_code_search_user_select2', [ $this, 'ajax_search_user' ] );
	}

	/**
	 * Adds actions/filters on load.
	 *
	 * @return void
	 * @since  1.0.0
	 * @access public
	 */
	public function load_user_edit(): void {
		if ( ! current_user_can( 'promote_users' ) ) {
			return;
		}

		wp_enqueue_script( 'select2', WP_REFERRAL_CODE_URI . 'admin/js/select2.full.min.js', [ 'jquery' ], WP_REFERRAL_CODE_VERSION, true );
		wp_enqueue_style( 'select2', WP_REFERRAL_CODE_URI . 'admin/css/select2.min.css', [], WP_REFERRAL_CODE_VERSION, 'all' );
	}

	/**
	 * Handles Select2 AJAX user search requests.
	 *
	 * @return void
	 */
	public function ajax_search_user(): void {
		check_ajax_referer( 'wp_referral_code_search_user_select2', 'nonce' );

		$data     = wp_unslash( $_REQUEST );
		$page     = isset( $data['page'] ) ? max( 1, absint( $data['page'] ) ) : 1;
		$per_page = 10;
		$user_id  = isset( $data['user_id'] ) ? absint( $data['user_id'] ) : 0;

		if ( ! current_user_can( 'promote_users' ) || ! current_user_can( 'edit_user', $user_id ) ) {
			wp_send_json_error(
				[ 'error' => __( 'Unauthorized request.', 'wp-referral-code' ) ],
				403
			);
		}

		$excludes = get_user_by( 'id', $user_id )
			? ( new WP_Refer_Code( $user_id ) )->get_invited_users_id()
			: [];

		$search = isset( $data['term'] ) ? '*' . sanitize_text_field( $data['term'] ) . '*' : '';

		$users_query = new WP_User_Query(
			[
				'exclude'        => $excludes,
				'search'         => $search,
				'search_columns' => [ 'user_login', 'user_url', 'user_email', 'user_nicename', 'display_name' ],
				'orderby'        => 'user_registered',
				'order'          => 'DESC',
				'fields'         => [ 'ID', 'user_login', 'user_email', 'display_name' ],
				'paged'          => $page,
				'number'         => $per_page,
				'count_total'    => true,
			]
		);

		$users = array_map(
			static function ( object $user ): array {
				$text = '(' . $user->ID . ') ' . $user->display_name . ' (' . $user->user_login . ')';

				return [
					'id'   => $user->ID,
					'text' => esc_html( apply_filters( 'wp_referral_code_search_user_select2_text', $text, $user ) ),
				];
			},
			$users_query->get_results()
		);

		$total_count = $users_query->get_total();

		wp_send_json(
			[
				'total'      => $total_count,
				'results'    => $users,
				'pagination' => [
					'more' => $total_count > ( $page * $per_page ),
				],
			]
		);
	}

	/**
	 * Returns the instance.
	 *
	 * @return Shalior_Search_User
	 * @since  1.0.0
	 * @access public
	 */
	public static function get_instance(): self {
		self::$instance ??= new self();

		return self::$instance;
	}
}

Shalior_Search_User::get_instance();
