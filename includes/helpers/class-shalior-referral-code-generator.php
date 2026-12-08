<?php
/**
 * Referral code generator.
 *
 * @package    WP_Referral_Code
 * @subpackage WP_Referral_Code/includes/helpers
 */

if ( ! defined( 'WPINC' ) ) {
	die;
}

/**
 * Handles creating referral codes.
 */
class Shalior_Referral_Code_Generator {

	/**
	 * Singleton instance.
	 *
	 * @var self|null
	 */
	private static ?self $instance = null;

	/**
	 * Get an instance of class.
	 *
	 * @return Shalior_Referral_Code_Generator
	 * @deprecated Use get_instance instead.
	 */
	public static function getInstance(): self {
		return self::get_instance();
	}

	/**
	 * Get singleton instance.
	 *
	 * @return Shalior_Referral_Code_Generator
	 */
	public static function get_instance(): self {
		self::$instance ??= new self();

		return self::$instance;
	}

	/**
	 * Generates a duplication-safe ref code.
	 *
	 * @param int|null $length Desired code length.
	 *
	 * @return string
	 */
	public function get_ref_code( ?int $length = null ): string {
		$options     = WP_Referral_Code::get_options();
		$code_length = ( null !== $length && $length > 0 )
			? $length
			: (int) ( $options['code_length'] ?? WP_Referral_Code::DEFAULT_CODE_LENGTH );

		do {
			$ref_code = $this->generate_ref_code( $code_length );
		} while ( ! $this->is_unique( $ref_code ) );

		return $ref_code;
	}

	/**
	 * Generate a random string for refer codes.
	 *
	 * @param int $length Code length.
	 *
	 * @return string
	 */
	private function generate_ref_code( int $length ): string {
		$length   = max( 1, $length );
		$code     = '';
		$code_len = 0;

		try {
			while ( $code_len < $length ) {
				$bytes    = random_bytes( max( $length, 8 ) );
				$encoded  = base64_encode( $bytes ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode
				$stripped = strtolower( str_replace( [ '=', '+', '/' ], '', $encoded ) );
				$code    .= $stripped;
				$code_len = strlen( $code );
			}
		} catch ( Exception $exception ) {
			return strtolower( wp_generate_password( $length, false, false ) );
		}

		return substr( $code, 0, $length );
	}

	/**
	 * Check whether a referral code is not yet assigned to any user.
	 *
	 * @param string $ref_code Referral code.
	 *
	 * @return bool
	 */
	private function is_unique( string $ref_code ): bool {
		$users = get_users(
			[
				'meta_key'     => WP_Refer_Code::META_REF_CODE,
				'meta_value'   => $ref_code,
				'meta_compare' => '=',
				'fields'       => 'ID',
				'number'       => 1,
			]
		);

		return empty( $users );
	}
}
