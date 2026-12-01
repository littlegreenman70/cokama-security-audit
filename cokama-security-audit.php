<?php
/**
 * Plugin Name:       Cokama Security Audit
 * Plugin URI:        https://iworks.ie/wp-tools/security-audit/
 * Description:       A read-only security audit: finds exposed backups and config files, risky settings and abandoned plugins, then explains each fix in plain English. Not a firewall, so no background load.
 * Version:           1.2.20
 * Requires at least: 6.5
 * Requires PHP:      7.4
 * Author:            iWorks Ireland
 * Author URI:        https://iworks.ie/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       cokama-security-audit
 * Domain Path:       /languages
 *
 * @package Cokama\SecurityAudit
 */

defined( 'ABSPATH' ) || exit;

define( 'COKAMA_SA_VERSION', '1.2.20' );
define( 'COKAMA_SA_FILE', __FILE__ );
define( 'COKAMA_SA_PATH', plugin_dir_path( __FILE__ ) );
define( 'COKAMA_SA_URL', plugin_dir_url( __FILE__ ) );
define( 'COKAMA_SA_MIN_PHP', '7.4' );
define( 'COKAMA_SA_MIN_WP', '6.5' );

/**
 * Admin notice when requirements are not met.
 *
 * @param string $message Notice text.
 * @return void
 */
function cokama_sa_requirements_notice( $message ) {
	add_action(
		'admin_notices',
		static function () use ( $message ) {
			echo '<div class="notice notice-error"><p>' . esc_html( $message ) . '</p></div>';
		}
	);
}

if ( version_compare( PHP_VERSION, COKAMA_SA_MIN_PHP, '<' ) ) {
	cokama_sa_requirements_notice(
		sprintf(
			/* translators: 1: required PHP version, 2: current PHP version */
			__( 'Cokama Security Audit requires PHP %1$s or higher. This site is running PHP %2$s.', 'cokama-security-audit' ),
			COKAMA_SA_MIN_PHP,
			PHP_VERSION
		)
	);
	return;
}

global $wp_version;
if ( isset( $wp_version ) && version_compare( $wp_version, COKAMA_SA_MIN_WP, '<' ) ) {
	cokama_sa_requirements_notice(
		sprintf(
			/* translators: 1: required WordPress version, 2: current WordPress version */
			__( 'Cokama Security Audit requires WordPress %1$s or higher. This site is running WordPress %2$s.', 'cokama-security-audit' ),
			COKAMA_SA_MIN_WP,
			$wp_version
		)
	);
	return;
}

$cokama_sa_prefixed = COKAMA_SA_PATH . 'vendor-prefixed/autoload.php';
if ( ! is_readable( $cokama_sa_prefixed ) ) {
	cokama_sa_requirements_notice(
		__( 'Cokama Security Audit is missing its vendor-prefixed library. Run composer install, or install the release zip from wordpress.org.', 'cokama-security-audit' )
	);
	return;
}
require_once $cokama_sa_prefixed;

$cokama_sa_autoload = COKAMA_SA_PATH . 'vendor/autoload.php';
if ( is_readable( $cokama_sa_autoload ) ) {
	require_once $cokama_sa_autoload;
} else {
	spl_autoload_register(
		static function ( $class_name ) {
			$prefix = 'Cokama\\SecurityAudit\\';
			if ( 0 !== strpos( $class_name, $prefix ) ) {
				return;
			}
			$relative = substr( $class_name, strlen( $prefix ) );
			$file     = COKAMA_SA_PATH . 'src/' . str_replace( '\\', '/', $relative ) . '.php';
			if ( is_readable( $file ) ) {
				require_once $file;
			}
		}
	);
}

add_action(
	'plugins_loaded',
	static function () {
		if ( ! class_exists( '\Cokama\SecurityAudit\Vendor\Cokama\Core\Core' ) ) {
			cokama_sa_requirements_notice(
				__( 'Cokama Security Audit could not load its shared tools library.', 'cokama-security-audit' )
			);
			return;
		}
		// Nothing runs on the front end: boot only for wp-admin, AJAX, cron (weekly email) and WP-CLI.
		if ( ! is_admin() && ! wp_doing_cron() && ! ( defined( 'WP_CLI' ) && WP_CLI ) ) {
			return;
		}
		// Boot after init so __() / translate() are not called too early (WP 6.7+).
		add_action(
			'init',
			static function () {
				\Cokama\SecurityAudit\Plugin::instance()->boot();
			},
			5
		);
	},
	5
);

register_deactivation_hook(
	__FILE__,
	static function () {
		wp_clear_scheduled_hook( 'cokama_sa_weekly_audit' );
	}
);
