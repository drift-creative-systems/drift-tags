# Changelog

All notable changes to this project are documented here. The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and the project uses [Semantic Versioning](https://semver.org/).

## [2.1.0] - Unreleased

### Added
- IndexNow, off by default. Serves a generated key file at `/{key}.txt` and sends changed URLs to api.indexnow.org when public content is published, updated, unpublished, binned or deleted.
- Pings are queued and sent together by WP-Cron about a minute later. Connection errors, rate limits and server errors are retried twice. The settings screen shows the key file link and the last result.
- Nothing is sent for drafts, private or password-protected content, on sites that discourage search engines, or outside the `production` environment type.
- `drift_tags_indexnow_urls` filter for changing or excluding URLs.

### Changed
- Uninstall also removes the IndexNow key, queue, status and scheduled ping.

## [2.0.0] - 2026-12-10

WordPress.org rejected 1.0.3 because users could insert arbitrary code, and the directory doesn't accept new plugins that do that. 2.0.0 replaces the code fields with validated IDs.

### Added
- ID fields for Google Analytics 4, Google Tag Manager, Meta Pixel and Microsoft Clarity. The plugin builds each official tag from fixed templates, using `wp_get_script_tag()` / `wp_get_inline_script_tag()`.
- Verification token fields for Google Search Console, Bing, Pinterest and Facebook. Users can paste the full meta tag; only the `content` value is saved.
- Pasted tracking snippets are reduced to the ID they contain. Each value is checked against a strict pattern on save, and again on output. An invalid value shows a settings error and the previous value is kept.
- Google Consent Mode v2 default (denied) option, printed before the Google tags.
- `drift_tags_services` filter for registering services. A notice appears when both GA4 and GTM are set.
- readme.txt "External services" section covering Google, Meta and Microsoft.

### Changed
- WordPress.org name is now **Drift Creative Systems: Tags – Tracking IDs & Verification**. Slug, text domain, prefixes and settings page slug are unchanged.
- Settings are stored in a new option, `drift_tags_ids`.
- `drift_tags_output` now receives `( $html, $service_id, $location )`.
- Saving needs only the settings capability (`manage_options` by default). `unfiltered_html` is no longer needed, because no HTML is accepted.
- The settings screen is split into Analytics, Verification and Consent cards.
- Tested up to WordPress 7.2.

### Removed
- Free-text Head, Body and Footer code fields, the core code editor and `assets/admin.js`.
- `drift_tags_locations` filter.
- The old `drift_tags_code` option is no longer read. It's left in place and deleted on uninstall.

### Fixed
- The copyright year in the admin footer is a range once the year changes: 2026 now, 2026–2027 from next year.

## [1.0.3] - 2026-11-30

### Changed
- WordPress.org name changed to **Drift Creative Systems: Tags – Header & Footer Code**, slug and text domain `drift-creative-systems-tags`, because the directory review flags "Drift" on its own as a possible trademark clash (as it did for Drift: Wipe). The admin menu, code prefixes, the `drift_tags_code` option, the settings page slug and the main file (`drift-tags.php`) are unchanged.
- `Plugin URI` now points to the GitHub repository and `Author URI` to the WordPress.org profile. The WordPress.org URL checker can't reach driftcreativesystems.co.uk because the host's bot protection blocks it.
- Release workflows build and deploy under the new slug.

## [1.0.2] - 2026-11-19

### Changed
- `Plugin URI` header now points to the product page, https://driftcreativesystems.co.uk/apps/tags/.

## [1.0.1] - 2026-10-28

### Added
- Copyright and company details (Drift Creative Systems Ltd, company number, registered office) in the admin footer on Settings → Drift: Tags, the README, readme.txt and the main file header.

## [1.0.0] - 2026-10-22

First release as **Drift: Tags**, a free WordPress.org plugin by Drift Creative Systems. Based on Bonsai Code Injector 1.3.1, which carries on separately for Bonsai client sites. There is no data migration between the two.

### Added
- Footer location (`wp_footer`, priority 100) alongside Head and Body.
- Syntax-highlighted editing with core's code editor.
- `drift_tags_locations`, `drift_tags_output` and `drift_tags_settings_after_fields` hooks for add-ons.
- Saving needs `unfiltered_html` as well as the screen capability. Users without it get a read-only view, and a save attempt leaves the code unchanged rather than wiping it.
- `readme.txt`, `LICENSE` (GPLv2), `uninstall.php` (multisite aware), WordPress.org icon and banners, release workflow with optional SVN deploy.

### Changed
- Renamed to Drift: Tags: slug and text domain `drift-tags`, prefix `drift_tags_` / `DRIFT_TAGS_`.
- Settings moved to Settings → Drift: Tags, with the Drift monogram in indigo (`#6366f1`).
- Code is stored in one array option, `drift_tags_code`, instead of one option per field.
- Minimum PHP lowered to 7.4.
- No HTML comments around the printed code.

### Removed
- Plugin Update Checker and Composer. Updates come from WordPress.org.
- Bundled Bonsai Hub menu and suite installer.
