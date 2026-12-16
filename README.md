![Drift Creative Systems](.github/banner.jpg)

# Drift: Tags

Free WordPress plugin by **Drift Creative Systems**. Add Google Analytics 4, Google Tag Manager, Meta Pixel and Microsoft Clarity by ID, plus site verification tokens for Google, Bing, Pinterest and Facebook. No theme edits, and no code to paste.

- WordPress.org name: **Drift Creative Systems: Tags – Tracking IDs & Verification**, slug and text domain `drift-creative-systems-tags`. Everywhere else (admin menu, site, repo) it's **Drift: Tags**. The main file stays `drift-tags.php` and the code prefixes stay `drift_tags_` / `drift-tags-`.
- 1.0.3 was rejected by WordPress.org (2026-11-30) because it let users insert arbitrary code. 2.0.0 accepts validated IDs only. **Never add a free-text code field back.**
- Licence: GPL-2.0-or-later
- Requires WordPress 6.0+, PHP 7.4+

The user-facing documentation is [readme.txt](readme.txt), which WordPress.org displays. This file is for developers.

## Features

| Service | Saved value | Head (`wp_head`, priority 1) | Body (`wp_body_open`, priority 1) |
|---|---|---|---|
| Consent Mode v2 | checkbox | `gtag('consent','default',…denied)`, first, only when GA4 or GTM is set | |
| Google / Bing / Pinterest / Facebook verification | token `[A-Za-z0-9_-]{8,100}` | `<meta>` | |
| Google Analytics 4 | `G-[A-Z0-9]{4,20}` | gtag.js | |
| Google Tag Manager | `GTM-[A-Z0-9]{4,20}` | gtm.js loader | `<noscript>` iframe |
| Meta Pixel | `\d{10,20}` | fbevents.js + PageView | `<noscript>` img |
| Microsoft Clarity | `[a-z0-9]{6,20}` | Clarity loader | |

- Every value is checked against the service's pattern on save (`drift_tags_parse_value()`) and again on output. Pasted snippets and meta tags go through the service's `extract` regex first, so only the ID is stored.
- Tags are built from fixed templates with `wp_get_script_tag()` / `wp_get_inline_script_tag()`. IDs pass through `esc_attr()`, `esc_url()` or `wp_json_encode()`.
- Settings → Drift: Tags. Saving needs `manage_options` (filterable).
- IDs and toggles are in one autoloaded option, `drift_tags_ids` (service ID => value, plus `consent_mode` and `indexnow`). `uninstall.php` removes it, the IndexNow options and the legacy 1.x `drift_tags_code` option, on every site in a multisite network.

### IndexNow (`includes/indexnow.php`)

- Off by default, and the only thing that makes a remote request. It must stay opt-in and disclosed in readme.txt.
- The key file is virtual: matched on `init` against `/{key}.txt` under the `home` option. It needs pretty permalinks, and a server that passes missing `.txt` files to WordPress.
- `wp_after_insert_post` and `before_delete_post` queue URLs (old and new). The `drift_tags_indexnow_send` cron event posts them a minute later, with up to three attempts.
- Options: `drift_tags_indexnow_key` (autoloaded), `drift_tags_indexnow_queue`, `drift_tags_indexnow_status`.
- Paused when `blog_public` is off or `wp_get_environment_type()` isn't `production`.

## Hooks

| Hook | Type | Purpose |
|---|---|---|
| `drift_tags_capability` | filter | Capability to view and save the settings screen. Default `manage_options` |
| `drift_tags_services` | filter | Add/change/remove services (`section`, `label`, `description`, `placeholder`, `pattern`, `extract`, `case`, `render`, `meta_name`) |
| `drift_tags_output` | filter | Change or skip (return `''`) a service's tag: `( $html, $service_id, $location )`. `$service_id` is `consent_mode` for the consent block |
| `drift_tags_indexnow_urls` | filter | Change or exclude (return `[]`) the URLs sent for a post: `( $urls, $post )` |
| `drift_tags_settings_after_fields` | action | Extra fields inside the settings form |

These are the extension points for a paid add-on, sold outside WordPress.org. Nothing in this plugin is gated. An add-on can register services; it must not reintroduce arbitrary code entry in this plugin's UI.

## Development

- Coding standard: `phpcs.xml.dist` (WordPress, prefixes `drift_tags` / `DRIFT_TAGS`).
- Run **Plugin Check** before every release. The PHPCS-based checks don't work in WordPress Playground (its filesystem can't `flock()`), so use a real install, e.g. WP-CLI with the SQLite drop-in:
  ```sh
  wp plugin install plugin-check --activate
  wp plugin check drift-creative-systems-tags --include-low-severity-errors --include-low-severity-warnings \
    --require=./wp-content/plugins/plugin-check/cli.php
  ```
  Check a copy built from `.distignore` in a folder named `drift-creative-systems-tags`, not the repo, so dev files don't trip the `file_type` check.
- Directory guidelines review: the `wp-plugin-directory-guidelines` Claude Code skill.

## Releasing

1. Bump the version in **three** places: the `Version:` header, `DRIFT_TAGS_VERSION` and `Stable tag:` in `readme.txt`. Add a changelog entry to both `readme.txt` and `CHANGELOG.md`.
2. Merge `develop` → `main`, then publish a GitHub release tagged `vX.Y.Z`.
3. `.github/workflows/release-zip.yml` checks the three versions match, builds `drift-creative-systems-tags.zip` from `.distignore` and attaches it to the release. If it didn't start, run it by hand: Actions → Release zip → Run workflow, with the tag.
4. Once approved on WordPress.org, set the repo variable `WPORG_DEPLOY=true` and the secrets `SVN_USERNAME` / `SVN_PASSWORD`. Releases then deploy to SVN automatically, and readme/asset changes on `main` sync on their own (`wporg-assets.yml`).

WordPress.org assets (icon, banners, screenshots) live in `.wordpress-org/`.

## Licence

GPL-2.0-or-later. See [LICENSE](LICENSE).

Copyright © 2026 Drift Creative Systems Ltd

Drift Creative Systems Ltd. Registered in England and Wales, company number 17548220. Registered office: 167-169 Great Portland Street, 5th Floor, London W1W 5PF
