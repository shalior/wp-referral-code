<?php
/**
 * PHPUnit bootstrap file.
 *
 * @package WP_Referral_Code
 */

require_once __DIR__ . '/../vendor/autoload.php';

$_tests_dir = getenv( 'WP_TESTS_DIR' );

if ( ! $_tests_dir ) {
	$_tests_dir = rtrim( getenv( 'HOME' ) . '/tmp', '/\\' ) . '/wordpress-tests-lib';
}

// Forward custom PHPUnit Polyfills configuration to PHPUnit bootstrap file.
$_phpunit_polyfills_path = getenv( 'WP_TESTS_PHPUNIT_POLYFILLS_PATH' );
if ( false !== $_phpunit_polyfills_path ) {
	define( 'WP_TESTS_PHPUNIT_POLYFILLS_PATH', $_phpunit_polyfills_path );
}

if ( ! file_exists( "{$_tests_dir}/includes/functions.php" ) ) {
	echo "Could not find {$_tests_dir}/includes/functions.php, have you run bin/install-wp-tests.sh ?" . PHP_EOL; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	exit( 1 );
}

// Give access to tests_add_filter() function.
require_once "{$_tests_dir}/includes/functions.php";

/**
 * Pluggable cookie setter for CLI/PHPUnit runs where headers are already sent.
 * Records cookie writes in $GLOBALS['wrc_test_cookies'] for assertions.
 *
 * @param string     $name   Cookie name.
 * @param string|int $value  Cookie value.
 * @param int        $expire Expiration timestamp.
 *
 * @return void
 */
if ( ! function_exists( 'wrc_set_cookie' ) ) {
	function wrc_set_cookie( string $name, $value, int $expire = 0 ): void {
		if ( ! isset( $GLOBALS['wrc_test_cookies'] ) ) {
			$GLOBALS['wrc_test_cookies'] = [];
		}
		$GLOBALS['wrc_test_cookies'][ $name ] = [
			'value'  => (string) $value,
			'expire' => $expire,
		];
	}
}

/**
 * Manually load the plugin being tested.
 *
 * @return void
 */
function _manually_load_plugin(): void {
	global $wp_referral_code_options;
	require dirname( __FILE__, 2 ) . '/wp-referral-code.php';
}

tests_add_filter( 'muplugins_loaded', '_manually_load_plugin' );

// Start up the WP testing environment.
require "{$_tests_dir}/includes/bootstrap.php";
