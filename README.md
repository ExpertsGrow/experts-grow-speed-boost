<p align="center">
  <img src=".github/images/banner.svg" alt="Experts Grow Speed Boost for WordPress" width="100%">
</p>

<p align="center">
  <a href="https://wordpress.org/plugins/experts-grow-speed-boost/"><img alt="WordPress.org plugin" src="https://img.shields.io/badge/WordPress.org-plugin-21759b?style=flat-square&logo=wordpress&logoColor=white"></a>
  <a href="LICENSE"><img alt="License: GPL v2 or later" src="https://img.shields.io/badge/license-GPL--2.0--or--later-1E3A2B?style=flat-square"></a>
  <img alt="WordPress 6.0+" src="https://img.shields.io/badge/WordPress-6.0%2B-21759b?style=flat-square">
  <img alt="PHP 7.4+" src="https://img.shields.io/badge/PHP-7.4%2B-777bb4?style=flat-square">
  <img alt="Version 1.0.0" src="https://img.shields.io/badge/version-1.0.0-E8582C?style=flat-square">
</p>

<p align="center">
  <b>One simple dashboard to measure your WordPress speed, switch off front-end bloat and clean your database.</b><br>
  No tracking. No ads. No upsells. No account.
</p>

<p align="center">
  <a href="https://wordpress.org/plugins/experts-grow-speed-boost/"><b>Get it on WordPress.org</b></a> &nbsp;·&nbsp;
  <a href="https://expertsgrow.com/wordpress-speed-plugin/"><b>Plugin page</b></a> &nbsp;·&nbsp;
  <a href="https://github.com/ExpertsGrow/experts-grow-speed-boost/releases/latest"><b>Download the zip</b></a>
</p>

---

## What it does

| 📊 Dashboard | ⚡ Boost | 🧹 Database cleanup |
|---|---|---|
| Run a Google PageSpeed Insights test for any page, on mobile or desktop. See Performance, Accessibility, Best Practices and SEO scores, lab metrics and real-user Core Web Vitals. | Switch off common front-end bloat with simple toggles. **Every option is off by default**, so installing the plugin changes nothing until you choose. | Remove old revisions, auto drafts, trashed posts, spam and expired transients. Each action asks first and runs in batches of 500. |

### Dashboard

- PageSpeed Insights test for any URL on your site, mobile or desktop.
- Scores for **Performance, Accessibility, Best Practices and SEO**.
- Lab metrics: **FCP, LCP, TBT, CLS and Speed Index**.
- **Real-user Core Web Vitals** (Chrome UX Report) when Google has data for the URL.
- Top opportunities and diagnostics, plus a history of your last 20 tests.
- A quick **health check**: PHP version, HTTPS, page cache, object cache, memory limit and debug mode.

### Boost

All options are **off by default**. Turn them on one at a time and test your site after each change.

| Option | What it removes or changes |
|---|---|
| Emoji scripts | Removes the emoji detection script and styles |
| Embeds | Removes the embed script |
| jQuery Migrate | Removes it on the front end |
| Dashicons | Removes them for logged-out visitors |
| Block library CSS | Removes it on classic themes |
| Page head clean-up | Generator, RSD, WLW, shortlink, feed and REST links |
| XML-RPC and pingbacks | Disables XML-RPC and self-pingbacks |
| Version query strings | Removes `?ver=` from CSS and JS files |
| Defer JavaScript | Defers front-end scripts (experimental, with an exclude list) |
| Heartbeat API | Control how often it runs |
| Post revisions | Limit how many are stored |
| Resource hints | Add preconnect and dns-prefetch for domains you choose |

### Database cleanup

Post revisions · old auto drafts · trashed posts · spam comments · trashed comments · expired transients.

Each action asks for confirmation. Nothing runs on its own.

## Installation

**From WordPress.org** (recommended)

1. In WordPress go to **Plugins → Add New** and search for **Experts Grow Speed Boost**.
2. Click **Install Now**, then **Activate**.
3. Open **Speed Boost** in the admin menu.

**From GitHub**

1. Download `experts-grow-speed-boost.zip` from the [latest release](https://github.com/ExpertsGrow/experts-grow-speed-boost/releases/latest).
2. In WordPress go to **Plugins → Add New → Upload Plugin**, choose the zip and activate it.

> The green **Code → Download ZIP** button on GitHub gives a folder named `experts-grow-speed-boost-main`. Use the release zip instead so the plugin folder has the correct name.

## Good to know

- **It does not replace a caching plugin.** Use it together with page caching and optimized images.
- **If something breaks, turn the last option off.** Defer JavaScript and jQuery Migrate can conflict with older themes and plugins.
- **Clear your cache** after you change options.
- **Uninstalling** removes only the plugin settings, test history and cached results. Your content is never touched.

## Privacy and external service

The Dashboard connects to the [Google PageSpeed Insights API](https://developers.google.com/speed/docs/insights/v5/get-started) **only when an administrator clicks "Run test"**.

- Data sent: the URL of the page to test and, if you add one, your Google API key.
- Nothing else is sent, and nothing is loaded from third-party servers.
- An API key is optional. The test works without one, but Google may limit shared requests. A free key from the Google Cloud console avoids that.

Google: [Terms of Service](https://developers.google.com/terms) · [Privacy Policy](https://policies.google.com/privacy)

## Requirements

| | |
|---|---|
| WordPress | 6.0 or later (tested up to 7.1) |
| PHP | 7.4 or later |

## Project layout

```text
experts-grow-speed-boost/
├── experts-grow-speed-boost.php     Plugin bootstrap
├── uninstall.php                    Removes settings, history and cached results
├── includes/
│   ├── class-egsb-settings.php      Options and sanitising
│   ├── class-egsb-optimizer.php     Front-end Boost options
│   ├── class-egsb-psi.php           PageSpeed Insights requests
│   ├── class-egsb-cleaner.php       Database cleanup (batched)
│   └── class-egsb-admin.php         Admin screens
└── assets/                          Admin CSS and JavaScript
```

## Contributing

Bug reports and ideas are welcome. Please [open an issue](https://github.com/ExpertsGrow/experts-grow-speed-boost/issues) and include your WordPress and PHP versions, your theme, and the options you had switched on.

Pull requests are welcome too. Please keep changes small and follow the [WordPress coding standards](https://developer.wordpress.org/coding-standards/wordpress-coding-standards/php/).

## License

GPL-2.0-or-later. See [LICENSE](LICENSE).

---

<p align="center">
  Made by <a href="https://expertsgrow.com"><b>Experts Grow</b></a>, a web and growth agency in Multan, Pakistan.<br>
  Want hands-on help with speed? See our <a href="https://expertsgrow.com/services/wordpress-speed-optimization/">WordPress speed optimization service</a>.
</p>
