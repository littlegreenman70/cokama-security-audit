<?php
/**
 * Optional weekly audit with one summary email (off by default).
 *
 * @package Cokama\SecurityAudit
 */

namespace Cokama\SecurityAudit\Support;

use Cokama\SecurityAudit\Plugin;
use Cokama\SecurityAudit\Vendor\Cokama\Core\Checks\Result;

/**
 * WP-Cron job.
 */
final class WeeklyEmail {

	const HOOK = 'cokama_sa_weekly_audit';

	/**
	 * Schedule or clear the weekly event.
	 *
	 * @param bool $enabled Whether the email is on.
	 * @return void
	 */
	public static function sync_schedule( $enabled ) {
		$next = wp_next_scheduled( self::HOOK );
		if ( $enabled && false === $next ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'weekly', self::HOOK );
		} elseif ( ! $enabled && false !== $next ) {
			wp_clear_scheduled_hook( self::HOOK );
		}
	}

	/**
	 * Cron callback: run every check, store results, maybe email.
	 *
	 * @return void
	 */
	public static function run() {
		$settings = Settings::get();
		if ( ! $settings['weekly_email'] ) {
			wp_clear_scheduled_hook( self::HOOK );
			return;
		}
		$core = Plugin::instance()->core();
		if ( null === $core ) {
			return;
		}
		$results = $core->checks_runner()->run_all();
		$stored  = array();
		foreach ( $results as $id => $result ) {
			$stored[ $id ] = $result->to_array();
		}
		ResultsCache::save( $stored );

		$message = self::compose( $results );
		if ( $settings['only_issues'] && '' === $message['issues'] ) {
			return;
		}
		wp_mail( Settings::recipient(), $message['subject'], $message['body'] );
	}

	/**
	 * Build the email. Pure apart from site name/URL lookups.
	 *
	 * @param array<string,Result> $results Results.
	 * @return array{subject:string,body:string,issues:string}
	 */
	public static function compose( array $results ) {
		$counts = array(
			'critical'    => array(),
			'recommended' => array(),
			'good'        => array(),
			'info'        => array(),
		);
		foreach ( $results as $result ) {
			$status              = isset( $counts[ $result->status() ] ) ? $result->status() : 'info';
			$counts[ $status ][] = $result->label() . ': ' . $result->description();
		}

		$site    = wp_specialchars_decode( (string) get_bloginfo( 'name' ), ENT_QUOTES );
		$issues  = '';
		$lines   = array();
		$lines[] = sprintf(
			/* translators: 1: critical count, 2: recommended count, 3: good count */
			__( 'Weekly security audit: %1$d critical, %2$d recommended, %3$d good.', 'cokama-security-audit' ),
			count( $counts['critical'] ),
			count( $counts['recommended'] ),
			count( $counts['good'] )
		);
		$lines[] = '';
		foreach ( array( 'critical', 'recommended' ) as $status ) {
			if ( empty( $counts[ $status ] ) ) {
				continue;
			}
			$heading = 'critical' === $status ? __( 'Critical', 'cokama-security-audit' ) : __( 'Recommended', 'cokama-security-audit' );
			$block   = $heading . "\n" . '- ' . implode( "\n- ", $counts[ $status ] ) . "\n";
			$issues .= $block;
			$lines[] = $block;
		}
		if ( '' === $issues ) {
			$lines[] = __( 'Nothing needs your attention this week.', 'cokama-security-audit' );
			$lines[] = '';
		}
		$lines[] = sprintf(
			/* translators: %s: admin URL */
			__( 'Full details and fixes: %s', 'cokama-security-audit' ),
			admin_url( 'admin.php?page=cokama-security-audit' )
		);
		$lines[] = '';
		$lines[] = __( 'You get this email because the weekly audit is switched on in Cokama Tools > Security Audit > Settings.', 'cokama-security-audit' );
		$lines[] = __( 'Need a hand fixing these? iWorks Ireland builds and looks after WordPress sites: https://cokama.com/contact-us', 'cokama-security-audit' );

		$subject = '' === $issues
			? sprintf(
				/* translators: %s: site name */
				__( '[%s] Weekly security audit: all clear', 'cokama-security-audit' ),
				$site
			)
			: sprintf(
				/* translators: 1: site name, 2: number of issues */
				__( '[%1$s] Weekly security audit: %2$d to look at', 'cokama-security-audit' ),
				$site,
				count( $counts['critical'] ) + count( $counts['recommended'] )
			);

		return array(
			'subject' => $subject,
			'body'    => implode( "\n", $lines ),
			'issues'  => $issues,
		);
	}
}
