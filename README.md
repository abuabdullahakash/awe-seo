# AWE SEO

Zero-bloat technical SEO engine for WordPress — custom meta titles & descriptions, auto-excerpts, Open Graph & Twitter Cards, valid JSON-LD `@graph` Schema, native XML Sitemap hygiene, and a hardened 301/302 Redirect Manager with **0 KB frontend CSS/JS overhead**.

[![Download Plugin ZIP](https://img.shields.io/badge/Download%20Plugin%20ZIP-v1.0.0%20(1--Click%20Install)-2563eb?style=for-the-badge&logo=wordpress&logoColor=white)](https://github.com/abuabdullahakash/awe-seo/releases/latest/download/awe-seo.zip)

[![CI](https://github.com/abuabdullahakash/awe-seo/actions/workflows/ci.yml/badge.svg)](https://github.com/abuabdullahakash/awe-seo/actions/workflows/ci.yml)
[![Release](https://img.shields.io/github/v/release/abuabdullahakash/awe-seo?label=release)](https://github.com/abuabdullahakash/awe-seo/releases/latest)
[![Downloads](https://img.shields.io/github/downloads/abuabdullahakash/awe-seo/total?label=downloads)](https://github.com/abuabdullahakash/awe-seo/releases)
![WordPress 5.8 - 7.2](https://img.shields.io/badge/WordPress-5.8%20--%207.2-21759b?logo=wordpress&logoColor=white)
![PHP 7.4 - 8.5](https://img.shields.io/badge/PHP-7.4%20--%208.5-777bb4?logo=php&logoColor=white)
![Frontend Assets 0 KB](https://img.shields.io/badge/Frontend%20CSS%2FJS-0%20KB-059669)
[![License: GPL v2+](https://img.shields.io/badge/License-GPLv2%2B-orange.svg)](LICENSE)

---

## Why AWE SEO Exists

Most WordPress SEO plugins bundle heavy React dashboards, cron jobs, upsell banners, custom database tables, and arbitrary "traffic-light" keyword scores that slow down wp-admin without improving rankings. **AWE SEO** focuses strictly on the technical signals that actually move indexing, CTR, and rich snippet eligibility:

- **0 KB Frontend Payload:** Enqueues zero stylesheets or scripts on visitor-facing pages.
- **Per-Post / CPT Meta Box + Live Google SERP Preview:** Override title, description (with clean 155-character shortcode-stripped auto-excerpt fallback), canonical URL, OG image, and `noindex`/`nofollow`.
- **Open Graph & Twitter Cards:** Clean social previews for Google, LinkedIn, Facebook, X, and WhatsApp.
- **Validated JSON-LD `@graph` Schema:** Emits `Organization` or `Person`, `WebSite` (`SearchAction`), `WebPage`, `BlogPosting` (on posts), and `BreadcrumbList` — safe from `</script>` injection.
- **Native XML Sitemap Hygiene (`/wp-sitemap.xml`):** Automatically excludes `noindex` content and optionally hides author archives.
- **301/302 Redirect Manager + Attachment Redirect:** Preserves link equity and prevents thin attachment 404/indexing bloat, with strict anti-loop and URL validation.
- **Auto-Conflict Guard:** Detects Yoast SEO, Rank Math, AIOSEO, SEOPress, Slim SEO, and The SEO Framework automatically and pauses duplicate `<head>`/`Schema`/`Sitemap` output if another SEO plugin is active.

---

## Architecture

```text
awe-seo/
├── awe-seo.php                      # Bootstrap, constants, activation defaults & conflict guard
├── uninstall.php                    # Clean option & post_meta removal on plugin delete
├── readme.txt                       # WordPress.org formatted readme
├── CHANGELOG.md                     # Release history
├── LICENSE                          # GNU GPLv2+
├── includes/
│   ├── class-settings.php           # Settings API, strict sanitization & 4-tab admin UI
│   ├── class-meta-box.php           # Post/CPT SERP preview meta box & admin SEO column
│   ├── class-frontend.php           # <head> meta, canonical, wp_robots, OG & Twitter cards
│   ├── class-schema.php             # Schema.org JSON-LD @graph builder
│   ├── class-sitemap.php            # Core wp-sitemap.xml noindex/user exclusion filters
│   └── class-redirects.php          # Safe 301/302 redirect engine & attachment redirects
└── assets/
    ├── admin.css                    # Editor & Settings page styles only (admin-only)
    └── admin.js                     # Live SERP counter, WP Media picker & redirect table UI
```

---

## Author & License

- **Author:** Abu Abdullah Akash ([GitHub](https://github.com/abuabdullahakash) · [LinkedIn](https://www.linkedin.com/in/akash-wpexpert))
- **License:** [GPLv2 or later](LICENSE)
