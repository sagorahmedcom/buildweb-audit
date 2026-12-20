=== BuildWeb Audit ===
Contributors: sagorahmed
Tags: audit, performance, security, seo, health
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 0.2.2
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Audits your site across 14 areas. An AI agent can read the findings and apply fixes that you approve.

== Description ==

BuildWeb Audit runs 139 checks across environment, database, performance, Web Vitals, search, content, media, forms, plugins, security, accessibility, privacy, operations and WooCommerce. Every score traces back to named findings.

Every fix needs your approval on the Approvals screen. Fixes are previewed and can be undone.

On WordPress 6.9 and later the audit is available to agents through the Abilities API. It is also available over REST (`buildweb-audit/v1`) and WP-CLI (`wp bwa`).

= The limit of the approval guarantee =

No BuildWeb Audit ability, REST route or command can approve a fix. A site that also runs a general code execution tool (for example a plugin offering PHP execution, WP-CLI access or SFTP) can write to the database directly, and no plugin can prevent that. On such a site the approval step is a workflow the agent is expected to respect, not a barrier it cannot pass.

= External requests =

No telemetry is sent.

On by default:

* Requests to your own site's front end, to check the pages visitors see.
* api.wordpress.org, to look up when each active plugin was last released. The plugin slug is sent. If api.wordpress.org is unreachable, update checks and these lookups are skipped.
* In the GitHub build only: api.github.com/repos/sagorahmedcom/buildweb-audit/releases/latest, to check for updates, cached for 12 hours.

Off until you turn them on in Settings:

* Google PageSpeed Insights (www.googleapis.com/pagespeedonline/v5): sends the page URL and your API key.
* WPScan (wpscan.com/api/v3): sends plugin slugs and your API token.
* DNS lookups of your domain's SPF and DMARC records.

== Frequently Asked Questions ==

= Does it change my site on its own? =

No. An audit writes only to the plugin's own database tables.

= Does it work on Multisite? =

Not in this version. Network activation is refused.

== Changelog ==

= 0.2.2 =
* Simpler Overview: a plain verdict and the three things to do first, with scores one click away. Issues are worded in everyday language, with technical details folded.

= 0.2.1 =
* "Check again" on Dashboard → Updates now asks GitHub instead of using the cached answer.

= 0.2.0 =
* New dashboard built with React: score tiles, "Fix these first", and redesigned Issues, Approvals, History and Settings screens. Source is in ui/; build with npm run build.

= 0.1.0 =
* First version.
