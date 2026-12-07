<?php
/**
 * Per-user referral code model.
 *
 * @package    WP_Referral_Code
 * @subpackage WP_Referral_Code/includes
 */

if ( ! defined( 'WPINC' ) ) {
	die;
}

/**
 * This class is responsible for assigning ref code to user and
 * getting refer code related data.
 */
class WP_Refer_Code {

	public const META_REF_CODE      = 'wrc_ref_code';
	public const META_REFERRER_ID   = 'wrc_referrer_id';
	public const META_INVITED_USERS = 'wrc_invited_users';

	/**
	 * User's id.
	 *
	 * @var int
	 */
	private int $user_id;

	/**
	 * Holds user's refer code.
	 *
	 * @var string
	 */
	private string $ref_code;

	/**
	 * WP_Refer_Code constructor.
	 *
	 * @param int $user_id user id.
	 *
	 * @throws RuntimeException When invalid user id is given.
	 */
	public function __construct( int $user_id ) {
		if ( ! get_user_by( 'id', $user_id ) ) {
			throw new RuntimeException( esc_html( __( 'User not found.', 'wp-referral-code' ) ) );
		}

		$user_ref_code = get_user_meta( $user_id, self::META_REF_CODE, true );
		if ( empty( $user_ref_code ) ) {
			$user_ref_code = Shalior_Referral_Code_Generator::get_instance()->get_ref_code();
			update_user_meta( $user_id, self::META_REF_CODE, $user_ref_code );
		}

		$this->ref_code = (string) $user_ref_code;
		$this->user_id  = $user_id;
	}

	/**
	 * Search users for a refer code.
	 *
	 * @param string $ref_code Refer code.
	 *
	 * @return int|false
	 */
	public static function get_user_id_by_ref_code( string $ref_code ) {
		if ( '' === $ref_code ) {
			return false;
		}

		$users = get_users(
			[
				'meta_key'   => self::META_REF_CODE,
				'meta_value' => $ref_code,
				'fields'     => 'ID',
				'number'     => 1,
			]
		);

		return ! empty( $users ) ? (int) $users[0] : false;
	}

	/**
	 * Return refer code.
	 *
	 * @return string
	 */
	public function get_ref_code(): string {
		return $this->ref_code;
	}

	/**
	 * Sets a ref code if user doesn't have one already.
	 *
	 * @deprecated
	 * @param string $ref_code Refer code.
	 *
	 * @return void
	 */
	public function set_ref_code( string $ref_code ): void {
		$this->ref_code = $ref_code;
		if ( ! metadata_exists( 'user', $this->user_id, self::META_REF_CODE ) ) {
			update_user_meta( $this->user_id, self::META_REF_CODE, $ref_code );
		}
	}

	/**
	 * Updates user's refer code. Returns false on failure.
	 *
	 * @param string $ref_code New custom refer code.
	 *
	 * @return bool|int
	 */
	public function update_ref_code( string $ref_code ) {
		if ( metadata_exists( 'user', $this->user_id, self::META_REF_CODE ) ) {
			$updated = update_user_meta( $this->user_id, self::META_REF_CODE, $ref_code );
			if ( false !== $updated ) {
				$this->ref_code = $ref_code;
			}

			return $updated;
		}

		return false;
	}

	/**
	 * Return the id of user who referred this user, false if referred by no one.
	 *
	 * @return int|false
	 */
	public function get_referrer_id() {
		$referrer_id = get_user_meta( $this->user_id, self::META_REFERRER_ID, true );

		return empty( $referrer_id ) ? false : (int) $referrer_id;
	}

	/**
	 * Returns user's specific refer link.
	 *
	 * @return string
	 */
	public function get_ref_link(): string {
		$options      = WP_Referral_Code::get_options();
		$register_url = $options['register_url'] ?? wp_registration_url();
		$ref_link     = add_query_arg( [ wrc_get_ref_code_query() => $this->ref_code ], $register_url );

		return esc_url( $ref_link );
	}

	/**
	 * Returns array of user ids invited by this user.
	 *
	 * @param int|null $user_id User id.
	 *
	 * @return int[]
	 */
	public function get_invited_users_id( ?int $user_id = null ): array {
		$target_user_id = $user_id ?? $this->user_id;
		$invited        = get_user_meta( $target_user_id, self::META_INVITED_USERS, true );

		if ( ! is_array( $invited ) || empty( $invited ) ) {
			return [];
		}

		return array_map( 'intval', array_values( $invited ) );
	}
}
