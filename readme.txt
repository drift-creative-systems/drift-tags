=== Drift Creative Systems: Tags – Tracking IDs & Verification ===
Contributors: driftcreativesystems
Tags: google analytics, google tag manager, meta pixel, site verification, consent mode
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 2.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Add Google Analytics 4, Google Tag Manager, Meta Pixel, Microsoft Clarity and site verification by ID. No theme edits, no code to paste.

== Description ==

Drift: Tags adds the most common tracking and verification tags to your site from one settings screen. Enter the ID a service gives you and the plugin adds that service's official tag to every front-end page. You don't need to edit theme files, and the tags stay in place when you change theme.

**Analytics and tracking**

* **Google Analytics 4**: your measurement ID (G-XXXXXXXXXX).
* **Google Tag Manager**: your container ID (GTM-XXXXXXX). The script goes in the head and the fallback goes straight after the opening body tag.
* **Meta Pixel**: your pixel ID. Tracks a PageView on every page.
* **Microsoft Clarity**: your project ID.

**Site verification**

* Google Search Console
* Bing Webmaster Tools
* Pinterest
* Facebook domain verification

Paste the verification meta tag a service gives you, or just its content value. Paste a whole tracking snippet and the plugin picks the ID out of it. Only the ID is saved.

**Consent**

Turn on Google Consent Mode v2 and the plugin sets analytics and ad storage to "denied" before the Google tags load. Your cookie consent tool then grants consent when a visitor accepts.

**IndexNow**

Turn on IndexNow and the plugin tells Bing, Yandex and other participating search engines when you publish, update or remove a page. It creates and serves the key file for you. Google doesn't use IndexNow. It's off by default.

Features:

* Every ID is checked when you save. A typo is rejected and your working ID is kept.
* The plugin doesn't accept HTML or JavaScript. It builds each tag itself from the ID you enter.
* Settings → Drift: Tags, available only to administrators.
* Nothing is added to the front end except the tags for the services you set up: no extra styles, credits or comments.
* Light: one option, loaded once per page.
* Everything is removed when you delete the plugin.

= Privacy =

The plugin doesn't track you or collect data. It only connects to an external service if you turn on IndexNow, which is off by default.

The services you turn on are a different matter. Visitors' browsers load them, and they can set cookies and collect visitor data. You're responsible for covering them in your privacy policy and, where the law requires it, for getting consent before they load, for example with a cookie consent plugin. See External services below.

= External services =

Drift: Tags only adds a service to your site when you enter an ID for it. When you do, each visitor's browser loads that service's script from the provider and sends it data about the visit. For IndexNow, which is optional, your server sends the data instead.

**Google Analytics 4 and Google Tag Manager** (Google LLC). Loads `gtag.js` or `gtm.js` from www.googletagmanager.com on every front-end page. The browser sends the page URL, referrer, browser and device details, IP address and Google cookie identifiers, plus anything your Tag Manager container is set up to collect.
[Google Terms of Service](https://policies.google.com/terms), [Google Privacy Policy](https://policies.google.com/privacy), [Google Analytics Terms](https://marketingplatform.google.com/about/analytics/terms/us/), [Tag Manager Use Policy](https://marketingplatform.google.com/about/analytics/tag-manager/use-policy/).

**Meta Pixel** (Meta Platforms, Inc.). Loads `fbevents.js` from connect.facebook.net on every front-end page and sends a PageView event to www.facebook.com. The data includes the page URL, referrer, browser details, IP address and Meta cookie identifiers.
[Meta Business Tools Terms](https://www.facebook.com/legal/terms/businesstools), [Meta Privacy Policy](https://www.facebook.com/privacy/policy/).

**Microsoft Clarity** (Microsoft Corporation). Loads the Clarity script from www.clarity.ms on every front-end page. It records how visitors use the page (clicks, scrolling, mouse movement), plus the page URL, browser and device details, IP address and Clarity cookie identifiers.
[Clarity Terms of Use](https://clarity.microsoft.com/terms), [Microsoft Privacy Statement](https://privacy.microsoft.com/privacystatement).

**Site verification** (Google, Microsoft Bing, Pinterest, Meta). The plugin adds a meta tag to your pages. The service reads it when it visits your site to confirm you own it. Visitors' browsers don't contact these services.

**IndexNow** (api.indexnow.org). Only if you turn it on: about a minute after you publish, update or remove public content, your server sends the addresses that changed, your site's host name and its IndexNow key to api.indexnow.org, which shares them with participating search engines. As with any WordPress request, your site's address, WordPress version and server IP address are sent too. No visitor data is sent. Nothing is sent from sites that discourage search engines or are marked as local, development or staging.
[IndexNow Terms](https://www.indexnow.org/terms), [Microsoft Privacy Statement](https://privacy.microsoft.com/privacystatement).

= For developers =

* `drift_tags_capability` (filter): the capability needed to see and save the settings. Default `manage_options`.
* `drift_tags_services` (filter): add, change or remove supported services. Each service has a `label`, a validation `pattern` and a `render` callback that builds its tag from the saved ID.
* `drift_tags_output` (filter): `( $html, $service_id, $location )`. Change a service's tag, or return an empty string to skip it, e.g. until a visitor has given consent.
* `drift_tags_indexnow_urls` (filter): `( $urls, $post )`. Change the addresses sent to IndexNow for a post, or return an empty array to leave it out.
* `drift_tags_settings_after_fields` (action): add fields to the settings form.

Source code, issues and pull requests: [github.com/drift-creative-systems/drift-tags](https://github.com/drift-creative-systems/drift-tags).

= Copyright =

Copyright © 2026 Drift Creative Systems Ltd

Drift Creative Systems Ltd. Registered in England and Wales, company number 17548220. Registered office: 167-169 Great Portland Street, 5th Floor, London W1W 5PF

== Installation ==

1. In your WordPress admin, go to Plugins → Add New, search for "Drift Creative Systems Tags", then install and activate it.
2. Go to Settings → Drift: Tags.
3. Enter the IDs for the services you use and click Save Changes.

== Frequently Asked Questions ==

= Can I paste my own code or another service's script? =

No. Drift: Tags supports only the services listed, by ID. That way nothing it adds to your site can break it or put it at risk.

= Should I use Google Analytics 4 and Google Tag Manager together? =

Usually not. If GA4 is already set up as a tag inside your Tag Manager container, enter only the container ID. Entering both counts page views twice. The settings screen warns you if both are filled in.

= The Tag Manager or Meta Pixel fallback doesn't appear =

The `<noscript>` fallbacks are printed after the opening `<body>` tag. That needs your theme to call `wp_body_open()`. All default themes and block themes do. The main scripts in the head work either way.

= Does Consent Mode block Meta Pixel and Clarity? =

No. Google Consent Mode applies to Google tags only. To hold back Meta Pixel or Clarity until consent, use a consent tool that blocks scripts automatically, or the `drift_tags_output` filter.

= IndexNow says the key file couldn't be read =

Open the key file link in Settings → Drift: Tags. You should see only the key. If you get an error, your server may be handling `.txt` files itself; ask your host to pass missing ones to WordPress. The key file needs a permalink structure other than Plain. If it opens for you, your host's bot protection may be blocking search engines.

= Should I use IndexNow with my SEO plugin? =

Use one or the other. Some SEO plugins and Cloudflare can already send IndexNow pings.

= Is anything added to wp-admin or the login page? =

No. Tags are added only to front-end pages that use your theme's `wp_head` and `wp_body_open` hooks.

= Does it work with caching plugins? =

Yes. After changing an ID, clear your page cache so visitors get the new version.

== Changelog ==

= 2.1.0 =
* New: IndexNow. Optionally tell Bing, Yandex and other participating search engines when content is published, updated or removed. Off by default.

= 2.0.0 =
* Rebuilt around IDs. Enter a Google Analytics 4, Google Tag Manager, Meta Pixel or Microsoft Clarity ID, or a Google, Bing, Pinterest or Facebook verification token, and the plugin builds the official tag.
* New: Google Consent Mode v2 defaults.
* Removed: the free-text Head, Body and Footer code fields. Code saved in 1.x is no longer printed. Re-enter your IDs after updating.
* Plugin name is now Drift Creative Systems: Tags – Tracking IDs & Verification.

= 1.0.3 =
* Plugin name on WordPress.org is now Drift Creative Systems: Tags – Header & Footer Code. The settings screen is still Settings → Drift: Tags.
* Plugin URI and Author URI updated.

= 1.0.2 =
* Plugin URI now points to the Drift: Tags product page.

= 1.0.1 =
* Copyright and company details on the settings screen footer and in the readme.

= 1.0.0 =
* First public release: Head, Body and Footer code with the WordPress code editor.

== Upgrade Notice ==

= 2.1.0 =
Adds optional IndexNow support, off by default. No changes to your existing tags.

= 2.0.0 =
The Head, Body and Footer code fields are gone. Code you saved in 1.x stops printing. Enter your IDs in Settings → Drift: Tags after updating.

= 1.0.3 =
New plugin name for WordPress.org. No changes to how the plugin works or your saved code.

= 1.0.2 =
Updates the plugin's web address. No changes to how the plugin works.

= 1.0.1 =
Adds copyright and company details. No changes to how the plugin works.

= 1.0.0 =
First public release.
