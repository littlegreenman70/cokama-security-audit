<?php
/**
 * PHPUnit bootstrap.
 *
 * @package Cokama\SecurityAudit
 */

$cokama_sa_root = dirname( __DIR__ );

require_once $cokama_sa_root . '/vendor/autoload.php';

$cokama_sa_prefixed = $cokama_sa_root . '/vendor-prefixed/autoload.php';
if ( is_readable( $cokama_sa_prefixed ) ) {
	require_once $cokama_sa_prefixed;
}

$cokama_sa_suite = getenv( 'COKAMA_SA_TESTSUITE' );
if ( ! $cokama_sa_suite ) {
	$cokama_sa_suite = 'unit';
}

if ( 'integration' === $cokama_sa_suite ) {
	$cokama_sa_wp_tests = getenv( 'WP_TESTS_DIR' );
	if ( ! $cokama_sa_wp_tests ) {
		$cokama_sa_wp_tests = $cokama_sa_root . '/tests/wordpress/wordpress-tests-lib';
	}
	if ( ! is_readable( $cokama_sa_wp_tests . '/includes/functions.php' ) ) {
		fwrite( STDERR, "WP test suite not found at {$cokama_sa_wp_tests}. Run bin/install-wp-tests.sh first.\n" );
		exit( 1 );
	}
	require_once $cokama_sa_wp_tests . '/includes/functions.php';

	tests_add_filter(
		'muplugins_loaded',
		static function () use ( $cokama_sa_root ) {
			$plugin = $cokama_sa_root . '/cokama-security-audit.php';
			if ( is_readable( $plugin ) ) {
				require $plugin;
				// The plugin only boots in wp-admin, cron and WP-CLI; boot it for tests too.
				add_action(
					'init',
					static function () {
						\Cokama\SecurityAudit\Plugin::instance()->boot();
					},
					5
				);
			}
			$ex1         = dirname( $cokama_sa_root ) . '/cokama-tools-core/examples/cokama-example-one/cokama-example-one.php';
			$ex2         = dirname( $cokama_sa_root ) . '/cokama-tools-core/examples/cokama-example-two/cokama-example-two.php';
			$ex1_check   = dirname( $ex1 ) . '/vendor-prefixed/cokama/tools-core/src/Checks/Check.php';
			$ex2_check   = dirname( $ex2 ) . '/vendor-prefixed/cokama/tools-core/src/Checks/Check.php';
			if ( is_readable( $ex1 ) && is_readable( $ex1_check ) ) {
				require $ex1;
			}
			if ( is_readable( $ex2 ) && is_readable( $ex2_check ) ) {
				require $ex2;
			}
		}
	);

	require_once $cokama_sa_wp_tests . '/includes/bootstrap.php';
}
