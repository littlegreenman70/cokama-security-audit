<?php
/**
 * Probe request arguments.
 *
 * @package Cokama\SecurityAudit
 */

namespace Cokama\SecurityAudit\Tests\Unit;

use Brain\Monkey;
use Brain\Monkey\Functions;
use Cokama\SecurityAudit\Support\Probe;
use PHPUnit\Framework\TestCase;

/**
 * @covers \Cokama\SecurityAudit\Support\Probe
 */
final class ProbeTest extends TestCase {

	protected function setUp(): void {
		parent::setUp();
		Monkey\setUp();
		Functions\when( 'home_url' )->justReturn( 'https://example.test/' );
		Functions\when( 'apply_filters' )->alias(
			static function ( $hook, $value ) {
				unset( $hook );
				return $value;
			}
		);
	}

	protected function tearDown(): void {
		Monkey\tearDown();
		parent::tearDown();
	}

	public function test_sslverify_defaults_to_true() {
		$seen = null;
		Functions\when( 'wp_remote_request' )->alias(
			static function ( $url, $args ) use ( &$seen ) {
				unset( $url );
				$seen = $args;
				return array(
					'response' => array( 'code' => 404 ),
					'body'     => '',
					'headers'  => array(),
				);
			}
		);
		Functions\when( 'is_wp_error' )->justReturn( false );
		Functions\when( 'wp_remote_retrieve_headers' )->justReturn( array() );
		Functions\when( 'wp_remote_retrieve_body' )->justReturn( '' );
		Functions\when( 'wp_remote_retrieve_response_code' )->justReturn( 404 );

		Probe::fetch( 'https://example.test/wp-config.php.bak' );

		$this->assertTrue( is_array( $seen ) && ! empty( $seen['sslverify'] ) );
	}
}
