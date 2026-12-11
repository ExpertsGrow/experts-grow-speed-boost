=== Experts Grow Speed Boost ===
Contributors: kitmeer
Tags: performance, speed, optimization, core web vitals, cleanup
Requires at least: 6.0
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Test your site with PageSpeed Insights, turn off common front-end bloat and clean your database, all from one simple dashboard.

== Description ==

Experts Grow Speed Boost gives you a single place to measure and improve the speed of your WordPress site. It has no tracking, no ads, no upsells and needs no account.

**Dashboard**

* Run a Google PageSpeed Insights test for any page of your site, on mobile or desktop.
* See Performance, Accessibility, Best Practices and SEO scores.
* See lab metrics (FCP, LCP, TBT, CLS, Speed Index) and real-user Core Web Vitals data when Google has it.
* See the top opportunities and diagnostics, and a history of your last tests.
* A quick health check for PHP version, HTTPS, caching, object cache, memory limit and debug mode.

**Boost (all options are off by default)**

* Disable emoji scripts.
* Disable the embed script.
* Remove jQuery Migrate on the front end.
* Remove Dashicons for logged-out visitors.
* Remove block library CSS on classic themes.
* Remove generator, RSD, WLW, shortlink, feed and REST links from the page head.
* Disable XML-RPC and self-pingbacks.
* Remove version query strings from CSS and JS files.
* Defer front-end JavaScript (experimental, with an exclude list).
* Control the Heartbeat API.
* Limit stored post revisions.
* Add preconnect and dns-prefetch hints for domains you choose.

**Database cleanup**

Remove post revisions, old auto drafts, trashed posts, spam and trashed comments, and expired transients. Each action asks for confirmation and runs in batches of 500 items.

This plugin does not replace a page caching plugin. For the best results, use it together with caching and optimized images.

= About the author =

Speed Boost is made by [Experts Grow](https://expertsgrow.com/), a team that builds and maintains WordPress, WooCommerce and Shopify websites and works on speed, SEO and automation. The plugin is free and works fully without any paid service. If you would like hands-on help, see the [Experts Grow services](https://expertsgrow.com/services/).

= External service =

The Dashboard tab connects to the Google PageSpeed Insights API (https://www.googleapis.com/pagespeedonline/v5/runPagespeed) to test a page. A request is made only when an administrator clicks "Run test". The data sent is the URL of the page to test and, if you add one, your Google API key. No other data is sent. The service is provided by Google: [Terms of Service](https://developers.google.com/terms), [Privacy Policy](https://policies.google.com/privacy).

No other external services are used and nothing is loaded from third-party servers.

== Installation ==

1. Upload the `experts-grow-speed-boost` folder to the `/wp-content/plugins/` directory, or install the plugin through the Plugins screen.
2. Activate the plugin.
3. Open **Speed Boost** in the admin menu.

== Frequently Asked Questions ==

= Does it slow down my site? =

No. The admin screens load their files only on the plugin page. On the front end the plugin only removes things, and every option is off by default.

= Do I need a Google API key? =

No. The test works without a key, but Google may limit shared requests. A free key from the Google Cloud console avoids that.

= Why did something break after I turned an option on? =

Turn that option off again. Features like "Defer front-end JavaScript" and "Remove jQuery Migrate" can conflict with older themes or plugins. Enable one option at a time.

= Does it work with caching plugins? =

Yes. Clear your cache after changing options.

= What data is removed when I uninstall it? =

Only the plugin settings, test history and cached test results. Your content is never touched by uninstalling.

== Changelog ==

= 1.0.0 =
* First release.

== Upgrade Notice ==

= 1.0.0 =
First release.
