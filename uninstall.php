<?php
/**
 * Uninstall cleanup for Cokama Security Audit.
 *
 * @package Cokama\SecurityAudit
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

global $wpdb;

wp_clear_scheduled_hook( 'cokama_sa_weekly_audit' );

$cokama_sa_prefix = 'cokama_sa_';

// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
$cokama_sa_options = $wpdb->get_col(
	$wpdb->prepare(
		"SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s",
		$wpdb->esc_like( $cokama_sa_prefix ) . '%'
	)
);

if ( is_array( $cokama_sa_options ) ) {
	foreach ( $cokama_sa_options as $cokama_sa_option ) {
		delete_option( $cokama_sa_option );
	}
}

// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
$cokama_sa_transients = $wpdb->get_col(
	$wpdb->prepare(
		"SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
		$wpdb->esc_like( '_transient_' . $cokama_sa_prefix ) . '%',
		$wpdb->esc_like( '_transient_timeout_' . $cokama_sa_prefix ) . '%'
	)
);

if ( is_array( $cokama_sa_transients ) ) {
	foreach ( $cokama_sa_transients as $cokama_sa_transient_option ) {
		if ( 0 === strpos( $cokama_sa_transient_option, '_transient_timeout_' ) ) {
			$cokama_sa_key = substr( $cokama_sa_transient_option, strlen( '_transient_timeout_' ) );
			delete_transient( $cokama_sa_key );
			continue;
		}
		if ( 0 === strpos( $cokama_sa_transient_option, '_transient_' ) ) {
			$cokama_sa_key = substr( $cokama_sa_transient_option, strlen( '_transient_' ) );
			delete_transient( $cokama_sa_key );
		}
	}
}

if ( is_multisite() ) {
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
	$cokama_sa_site_options = $wpdb->get_col(
		$wpdb->prepare(
			"SELECT meta_key FROM {$wpdb->sitemeta} WHERE meta_key LIKE %s",
			$wpdb->esc_like( $cokama_sa_prefix ) . '%'
		)
	);
	if ( is_array( $cokama_sa_site_options ) ) {
		foreach ( $cokama_sa_site_options as $cokama_sa_site_option ) {
			delete_site_option( $cokama_sa_site_option );
		}
	}
}
