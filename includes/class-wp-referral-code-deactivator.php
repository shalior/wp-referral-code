<?php
/**
 * Fired during plugin deactivation.
 *
 * @link       http://shalior.ir/wp-referal-code
 * @since      1.0.0
 *
 * @package    WP_Referral_Code
 * @subpackage WP_Referral_Code/includes
 * @author     Shalior <contact@shalior.ir>
 */

if ( ! defined( 'WPINC' ) ) {
	die;
}

/**
 * Plugin deactivation handler.
 */
class WP_Referral_Code_Deactivator {

	/**
	 * Runs on plugin deactivation.
	 *
	 * @since    1.0.0
	 * @return   void
	 */
	public static function deactivate(): void {
	}
}
