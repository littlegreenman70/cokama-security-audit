# Decisions

| Date (Europe/Dublin) | Decision | Reason |
|----------------------|----------|--------|
| 2026-12-01 | Rename to Cokama Security Audit 1.2.21 (`cokama-security-audit`). | wordpress.org pending review: iWorks.ie overlaps another publisher. |
| 2026-11-26 | Prefix `iwiesa` / `IWIESA`, namespace `IWorksIE\SecurityAudit`, Strauss prefix `IWorksIE\SecurityAudit\Vendor\` | Build plan §3 (per-plugin short prefix "sa"). |
| 2026-11-26 | Plugin code targets PHP 7.4 syntax from the start; PHPCompatibilityWP `7.4-` in PHPCS; smoke-tested on real PHP 7.4, 8.1, 8.2, 8.3, 8.4 | Cormac: base the code on an earlier PHP version and test it. |
| 2026-11-26 | Exposure checks only probe files that exist on disk, then require a content signature | Guessing URLs causes false positives (soft 404s) and noise; competitors' false positives are a top complaint. |
| 2026-11-26 | Files in backup-plugin folders (updraft, ai1wm-backups, …) are reported only when actually downloadable | Those folders are protected on purpose; flagging them as "blocked" would nag every backup-plugin user. |
| 2026-11-26 | Probes: no cookies, no redirects, first 8 KB only (`Range` + `limit_response_size`), 6 s timeout, max 15 probes / 15 s per check | Proves exposure like a visitor, stays inside a 30 s PHP limit on shared hosts. |
| 2026-11-26 | Plugin boots only in wp-admin, AJAX, cron and WP-CLI | "Zero background load" positioning: nothing on the front end. |
| 2026-11-26 | No Site Health bridge | Several checks make HTTP requests, which would run every time Site Health loads; also core's bridge uses one shared `iworks-tools` debug-info key, so a second plugin would overwrite Health Check's section. |
| 2026-11-26 | Weekly email is off by default; "only when something needs attention" is on by default | Competitors are criticised for alert floods. |
| 2026-11-26 | WordPress.org lookups only for plugins listed in `update_plugins` with a `w.org/` id; cached 3 days; disclosed under "External services" in readme | Premium/custom plugins would return false "not found"; wordpress.org guidelines require disclosure. |
| 2026-11-26 | Closed plugin with reason `security-issue` = Critical; other closures and 2-year-stale plugins = Recommended | Severity should match risk. |
| 2026-11-26 | Core update on the same branch (6.8.1 → 6.8.3) = Critical; only a newer major available = Recommended | Same-branch releases are security fixes; majors are optional for a while. |
| 2026-11-26 | Five or more pending plugin/theme updates = Critical, otherwise Recommended | Outdated plugins are the most common way in. |
| 2026-11-26 | `display_errors` is read from `ini_get_all()` global value | WordPress forces display_errors off during AJAX, where checks run, so `ini_get()` always said "off". |
| 2026-11-26 | Local/development environment type downgrades debug display and HTTPS findings to Info | Cormac's www.iworks.new would otherwise be all red for expected dev settings. |
| 2026-11-26 | Inactive themes: allow one spare default "Twenty*" theme | WordPress recommends keeping a fallback theme. |
| 2026-11-26 | Login protection is detected by plugin folder list (filterable: `iwiesa_login_protection_plugins`) | No reliable API to detect 2FA; host-level protection can't be seen, and the result says so. |
| 2026-11-26 | Banner/icon/screenshots not included yet | Same as Health Check: artwork pending; real screenshots to be taken from www.iworks.new before submission. |

| 2026-11-27 | Smoke harness sets `AUTOMATIC_UPDATER_DISABLED` and `WP_AUTO_UPDATE_CORE` false, clears `.maintenance` / `auto_updater.lock` | WP 6.5.15 smoke was returning HTTP 503 on admin tabs after the first page while core tried to auto-update. |
| 2026-11-27 | `bin/install-wp-tests.sh` resolves X.Y to latest X.Y.Z + matching tags/ suite | Same tag-matching fix as the other plugins; keeps future pin jobs safe. |

### 2026-11-28 plurals / final pass
- Plural sweep: no new count-plus-noun strings needed. Included in suite collision + all-together live check.


### 2026-11-29 pre-submission / 1.2.18
- Version set to 1.2.18 across header, constant, Stable tag, pot and changelog (Cormac's chosen submission version).
- Main plugin file and uninstall.php keep the ABSPATH direct-access guard. PSR-4 class files under src/ do not: exiting when ABSPATH is undefined breaks Composer autoload and Brain Monkey unit tests before WordPress loads. CatcherBase.php (SMTP) keeps its existing guard because it is a non-class bootstrap-style file.
- Lint (WPCS + PHPCompatibilityWP 7.4) and PHPStan clean. Security sweep found no new issues beyond previously documented base64/unserialize/innerHTML uses.

### 2026-11-29 pre-submission / 1.2.19
- Version set to 1.2.19 across header, constant, Stable tag, pot and changelog for this release pass.

| 2026-11-29 | Pass `site_page_url` and `service_line` into tools-core 1.2.0 footer. | Links each plugin screen to its live iworks.ie /wp-tools/ page with UTM. |
| 2026-11-30 | Stay on 1.2.19 after phpcs array-arrow fix | Whitespace only; Plugin Check already clean; no functional change. |
| 2026-12-12 | Stay on 1.2.21 for Prompt 21 pre-submit | Brief: no version bump. |
| 2026-12-12 | Probe `sslverify` true, matching Security Headers | wordpress.org expects TLS verification; drop `https_local_ssl_verify` default false and the phpcs ignore. |
| 2026-12-12 | Split changelog 1.2.21 (sanitising + TLS) from 1.2.20 (rename) | 1.2.20 shipped the rename; 1.2.21 should list only this release. |
| 2026-12-12 | Tested up to 7.2 | wordpress.org current major is 7.x; brief asked 7.2. Local www.iworks.new is 7.1.5. |
| 2026-12-12 | Readme and weekly email use "iWorks Ireland" | Matches Author header and sibling plugins. |

## Prompt 15: translation pass (2026-12-15)

- Shipped draft translations for de_DE, fr_FR, es_ES, it_IT and nl_NL; Irish (ga_IE) excluded for v1. Every .po header carries `X-Generator: Cokama draft` and a translator comment asking for a native speaker review.
- Core text domain is the literal `cokama-tools-core` in `cokama-tools-core` source; the build/Strauss post-step rewrites it to the plugin slug in bundled `vendor-prefixed`, so the plugin POT includes core strings and core strings translate under the plugin domain.
- Free wordpress.org plugins do not call `load_plugin_textdomain()`; `Domain Path: /languages` is kept. JavaScript uses `wp.i18n`, `wp_set_script_translations()` and `wp i18n make-json --no-purge`.
- `bin/check-i18n.sh` skips `build/` artifacts so prebuilt bundles are not scanned as source.
- Version stays 1.2.21, Stable tag unchanged. No zip built or replaced, no SVN commit and no wordpress.org submission in this prompt.
