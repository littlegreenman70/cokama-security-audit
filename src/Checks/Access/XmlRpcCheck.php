<?php
/**
 * XML-RPC password guessing endpoint.
 *
 * @package Cokama\SecurityAudit
 */

namespace Cokama\SecurityAudit\Checks\Access;

use Cokama\SecurityAudit\Checks\BaseCheck;
use Cokama\SecurityAudit\Support\Probe;
use Cokama\SecurityAudit\Vendor\Cokama\Core\Checks\Result;

/**
 * xmlrpc_enabled filter + a harmless system.listMethods request.
 */
final class XmlRpcCheck extends BaseCheck {

	/** @return string */
	public function id() {
		return 'xmlrpc';
	}

	/** @return string */
	public function label() {
		return __( 'XML-RPC', 'cokama-security-audit' );
	}

	/** @return string */
	public function group() {
		return 'access';
	}

	/** @return Result */
	public function run() {
		$why = __( 'xmlrpc.php is an old remote-publishing interface. Bots use it to try hundreds of passwords in a single request, which gets past many login limiters. Most sites no longer need it (the Jetpack plugin and some mobile apps are the main exceptions).', 'cokama-security-audit' );
		$fix = __( 'If you do not use Jetpack or a desktop/mobile publishing app, block xmlrpc.php. Most security plugins have a "Disable XML-RPC" switch, or your host can block it at the server.', 'cokama-security-audit' );

		if ( ! apply_filters( 'xmlrpc_enabled', true ) ) { // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- reading core's own setting.
			return $this->result( 'good', __( 'XML-RPC logins are switched off by a plugin or theme.', 'cokama-security-audit' ), $why, $this->no_action() );
		}

		$body     = '<?xml version="1.0"?><methodCall><methodName>system.listMethods</methodName><params></params></methodCall>';
		$response = Probe::fetch(
			site_url( 'xmlrpc.php' ),
			'POST',
			array(
				'body'    => $body,
				'headers' => array( 'Content-Type' => 'text/xml' ),
			)
		);

		if ( ! $response['reachable'] ) {
			return $this->result(
				'info',
				sprintf(
					/* translators: %s: error message */
					__( 'XML-RPC is switched on in WordPress, but we could not test whether the server blocks it (%s).', 'cokama-security-audit' ),
					$response['error']
				),
				$why,
				$fix
			);
		}
		if ( 200 === $response['code'] && false !== strpos( $response['body'], 'methodResponse' ) ) {
			$multicall = false !== strpos( $response['body'], 'system.multicall' );
			return $this->result(
				'recommended',
				$multicall
					? __( 'xmlrpc.php is open and accepts many login attempts in one request (system.multicall).', 'cokama-security-audit' )
					: __( 'xmlrpc.php is open to the public.', 'cokama-security-audit' ),
				$why,
				$fix,
				array( 'multicall' => $multicall )
			);
		}
		return $this->result( 'good', __( 'xmlrpc.php is blocked at the server.', 'cokama-security-audit' ), $why, $this->no_action(), array( 'http_code' => $response['code'] ) );
	}
}
