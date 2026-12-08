# Changelog

All notable changes to **AWE SEO** are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [1.0.0] - 2026-12-09

### Added
- **Zero-Bloat `<head>` Engine (`includes/class-frontend.php`):** Document title separator/override, clean 155-char shortcode-stripped auto-excerpts, canonical control, `wp_robots` directives (`noindex`/`nofollow`/`max-image-preview:large`), Open Graph, Twitter Cards, and Google/Bing site verification meta tags.
- **Validated JSON-LD `@graph` (`includes/class-schema.php`):** `WebSite`, `Organization` or `Person` (with `sameAs` & logo), `WebPage`, `BlogPosting`, and `BreadcrumbList` with `</` script-breakout protection.
- **Core XML Sitemap Hygiene (`includes/class-sitemap.php`):** Excludes `_awe_seo_noindex = '1'` posts and optionally disables user sitemap provider.
- **Per-Post/CPT Meta Box (`includes/class-meta-box.php`):** Live Google SERP preview, character counters, canonical, OG image selector, robots toggles, and compact admin SEO status column.
- **301/302 Redirect Manager (`includes/class-redirects.php`):** Loop-safe, capability/nonce-verified redirect rules plus thin attachment page 301 redirects.
- **Auto-Conflict Guard (`awe-seo.php`):** Detects major third-party SEO plugins and pauses duplicate `<head>`/`Schema`/`Sitemap` output automatically.
