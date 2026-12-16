<?php
/**
 * Plugin bootstrap.
 *
 * @package Cokama\SecurityAudit
 */

namespace Cokama\SecurityAudit;

use Cokama\SecurityAudit\Admin\Ajax;
use Cokama\SecurityAudit\Admin\Screens;
use Cokama\SecurityAudit\Checks\Access\AdminUsernameCheck;
use Cokama\SecurityAudit\Checks\Access\LoginProtectionCheck;
use Cokama\SecurityAudit\Checks\Access\UserEnumerationCheck;
use Cokama\SecurityAudit\Checks\Access\XmlRpcCheck;
use Cokama\SecurityAudit\Checks\Config\AutoUpdatesCheck;
use Cokama\SecurityAudit\Checks\Config\DebugDisplayCheck;
use Cokama\SecurityAudit\Checks\Config\DirectoryListingCheck;
use Cokama\SecurityAudit\Checks\Config\FileEditorCheck;
use Cokama\SecurityAudit\Checks\Config\HttpsCheck;
use Cokama\SecurityAudit\Checks\Config\RegistrationCheck;
use Cokama\SecurityAudit\Checks\Config\SecurityKeysCheck;
use Cokama\SecurityAudit\Checks\Exposure\BackupFilesCheck;
use Cokama\SecurityAudit\Checks\Exposure\LogFilesCheck;
use Cokama\SecurityAudit\Checks\Exposure\SecretFilesCheck;
use Cokama\SecurityAudit\Checks\Exposure\VersionControlCheck;
use Cokama\SecurityAudit\Checks\Server\FilePermissionsCheck;
use Cokama\SecurityAudit\Checks\Server\SecurityHeadersCheck;
use Cokama\SecurityAudit\Checks\Software\AbandonedPluginsCheck;
use Cokama\SecurityAudit\Checks\Software\CoreUpdatesCheck;
use Cokama\SecurityAudit\Checks\Software\ExtensionUpdatesCheck;
use Cokama\SecurityAudit\Checks\Software\InactiveCodeCheck;
use Cokama\SecurityAudit\Checks\Software\PhpVersionCheck;
use Cokama\SecurityAudit\Cli\Command;
use Cokama\SecurityAudit\Support\Settings;
use Cokama\SecurityAudit\Support\WeeklyEmail;
use Cokama\SecurityAudit\Vendor\Cokama\Core\Core;

/**
 * Singleton plugin entry.
 */
final class Plugin {

	/**
	 * @var self|null
	 */
	private static $instance = null;

	/**
	 * @var Core|null
	 */
	private $core = null;

	/**
	 * @return self
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * @return Core|null
	 */
	public function core() {
		return $this->core;
	}

	/**
	 * Boot core, checks, menu, AJAX, settings and the optional weekly email.
	 *
	 * @return void
	 */
	public function boot() {
		if ( null !== $this->core ) {
			return;
		}

		$cap = is_multisite() ? 'manage_network_options' : 'manage_options';

		$this->core = Core::boot(
			array(
				'plugin_file'   => COKAMA_SA_FILE,
				'slug'          => 'cokama-security-audit',
				'prefix'        => 'cokama_sa',
				'name'          => __( 'Security Audit', 'cokama-security-audit' ),
				'version'       => COKAMA_SA_VERSION,
				'text_domain'   => 'cokama-security-audit',
				'capability'    => $cap,
				'wporg_url'     => 'https://wordpress.org/plugins/cokama-security-audit/',
				'description'   => __( 'Finds exposed backups and config files, risky settings and abandoned plugins, with plain-English fixes.', 'cokama-security-audit' ),
				'icon'          => 'dashicons-shield',
				'tagline'       => __( 'An audit, not a firewall: runs only when you ask and never changes your site.', 'cokama-security-audit' ),
				'site_page_url' => 'https://cokama.com/plugins/security-audit/',
				'service_line'  => __( 'Want these weak spots closed for you? iWorks Ireland can fix them and keep them fixed on a yearly plan →', 'cokama-security-audit' ),
			)
		);

		foreach ( self::checks() as $check ) {
			$this->core->checks()->add( $check );
		}

		$screens = new Screens( $this->core );
		$this->core->menu()->add_submenu(
			__( 'Security Audit', 'cokama-security-audit' ),
			__( 'Security Audit', 'cokama-security-audit' ),
			'cokama-security-audit',
			array( $screens, 'render' )
		);

		$ajax = new Ajax( $this->core );
		$ajax->hooks();

		Settings::hooks( $cap );
		add_action( WeeklyEmail::HOOK, array( WeeklyEmail::class, 'run' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		Command::register();
	}

	/**
	 * Plugin JS/CSS on our screen only.
	 *
	 * @param string $hook Hook suffix.
	 * @return void
	 */
	public function enqueue_assets( $hook ) {
		if ( null === $this->core || false === strpos( (string) $hook, 'cokama-security-audit' ) ) {
			return;
		}
		wp_enqueue_script(
			'cokama-sa-admin',
			COKAMA_SA_URL . 'assets/js/admin.js',
			array( 'cokama_sa-iwt-core', 'wp-i18n' ),
			COKAMA_SA_VERSION,
			true
		);
		wp_set_script_translations( 'cokama-sa-admin', 'cokama-security-audit', COKAMA_SA_PATH . 'languages' );
		wp_localize_script(
			'cokama-sa-admin',
			'cokama_saAdmin',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'strings' => array(
					/* translators: 1: current check number, 2: total checks */
					'progress' => __( 'Checking {current} of {total}…', 'cokama-security-audit' ),
					'failed'   => __( 'This check could not run. Try again.', 'cokama-security-audit' ),
					'runAudit' => __( 'Run audit', 'cokama-security-audit' ),
				),
			)
		);
		wp_enqueue_style(
			'cokama-sa-admin',
			COKAMA_SA_URL . 'assets/css/admin.css',
			array( 'cokama_sa-iwt-core' ),
			COKAMA_SA_VERSION
		);
	}

	/**
	 * All checks, in display order (cheap local checks first, network checks last).
	 *
	 * @return array<int,\Cokama\SecurityAudit\Checks\BaseCheck>
	 */
	public static function checks() {
		return array(
			new CoreUpdatesCheck(),
			new ExtensionUpdatesCheck(),
			new PhpVersionCheck(),
			new InactiveCodeCheck(),
			new DebugDisplayCheck(),
			new FileEditorCheck(),
			new SecurityKeysCheck(),
			new HttpsCheck(),
			new RegistrationCheck(),
			new AutoUpdatesCheck(),
			new AdminUsernameCheck(),
			new LoginProtectionCheck(),
			new FilePermissionsCheck(),
			new SecretFilesCheck(),
			new BackupFilesCheck(),
			new VersionControlCheck(),
			new LogFilesCheck(),
			new DirectoryListingCheck(),
			new UserEnumerationCheck(),
			new XmlRpcCheck(),
			new SecurityHeadersCheck(),
			new AbandonedPluginsCheck(),
		);
	}
}
