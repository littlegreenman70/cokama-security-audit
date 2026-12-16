<?php
/**
 * Plugin-specific AJAX endpoints.
 *
 * @package Cokama\SecurityAudit
 */

namespace Cokama\SecurityAudit\Admin;

use Cokama\SecurityAudit\Support\ResultsCache;
use Cokama\SecurityAudit\Vendor\Cokama\Core\Checks\Result;
use Cokama\SecurityAudit\Vendor\Cokama\Core\Core;
use Cokama\SecurityAudit\Vendor\Cokama\Core\Strings;

/**
 * Run one check (results stored server-side) and stamp the run time.
 */
final class Ajax {

	/**
	 * @var Core
	 */
	private $core;

	/**
	 * @param Core $core Core.
	 */
	public function __construct( Core $core ) {
		$this->core = $core;
	}

	/**
	 * @return void
	 */
	public function hooks() {
		// Priority 5 so this runs (and exits) before core's generic cokama_sa_run_check handler.
		add_action( 'wp_ajax_cokama_sa_run_check', array( $this, 'run_check' ), 5 );
		add_action( 'wp_ajax_cokama_sa_finish_audit', array( $this, 'finish_audit' ) );
	}

	/**
	 * @return void
	 */
	public function run_check() {
		check_ajax_referer( 'cokama_sa_checks', 'nonce' );
		if ( ! current_user_can( (string) $this->core->config( 'capability' ) ) ) {
			wp_send_json_error( array( 'message' => 'forbidden' ), 403 );
		}

		$id    = isset( $_POST['check_id'] ) ? sanitize_key( wp_unslash( (string) $_POST['check_id'] ) ) : '';
		$check = $this->core->checks()->get( $id );
		if ( null === $check ) {
			wp_send_json_error( array( 'message' => 'unknown_check' ), 404 );
		}

		try {
			$result = $check->run();
		} catch ( \Throwable $e ) {
			$result = Result::critical(
				$check->label(),
				Strings::get( 'check_failed', array( 'message' => $e->getMessage() ) )
			);
		}

		$payload = $result->to_array();
		ResultsCache::save_one( $id, $payload );
		wp_send_json_success( ResultsCache::sanitize_result( $payload ) );
	}

	/**
	 * Stamp "last audited" after a full run. Accepts no results from the browser.
	 *
	 * @return void
	 */
	public function finish_audit() {
		check_ajax_referer( 'cokama_sa_checks', 'nonce' );
		if ( ! current_user_can( (string) $this->core->config( 'capability' ) ) ) {
			wp_send_json_error( array( 'message' => 'forbidden' ), 403 );
		}
		ResultsCache::touch();
		wp_send_json_success( array( 'last_checked' => ResultsCache::last_checked_label() ) );
	}
}
