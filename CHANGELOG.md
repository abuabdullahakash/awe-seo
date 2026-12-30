# Changelog

All notable changes to **AWE SEO** are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [1.6.2] - 2026-12-30

### Improved
- Updated `plugins.php` row meta filter so Author and Visit plugin site links open in a new tab (`target="_blank" rel="noopener noreferrer"`).

## [1.6.1] - 2026-12-30

### Fixed & Improved
- **WordPress.org Plugin Check (PCP) Compliance (`awe-seo.php`, `includes/class-ai-assistant.php`, `includes/class-settings.php`, `includes/class-importer.php`):** Added `/* translators: ... */` comments for all 15 placeholder gettext strings, removed the unused `Domain Path: /languages` header, and inlined `$wpdb->prepare()` calls directly inside `$wpdb->get_results()` and `$wpdb->get_var()`.
- **Input Unslashing Boundary (`includes/class-redirects.php`):** Applied `map_deep( wp_unslash( $_POST['awe_redirects'] ), 'sanitize_text_field' )` directly at the `handle_save()` boundary and removed redundant inner `wp_unslash()` calls and `phpcs:ignore`.
- **Frontend Performance (`awe-seo.php`, `includes/class-redirects.php`):** Changed `awe_seo_redirects` option autoload from `'no'` to `'yes'` so `maybe_redirect()` saves one DB query per frontend page load on sites without persistent object caching.

## [1.6.0] - 2026-12-29

### Added
- **Before vs. After Preview Diff (`includes/class-ai-assistant.php`, `assets/admin.js`, `assets/admin.css`):** Live Changes Preview loads current AWE SEO, Yoast SEO, Rank Math, and AIOSEO titles/descriptions (template variables resolved via `AWE_SEO_Importer::resolve_template_vars()`), global settings, and image alt/decorative states next to every proposed change.
- **Page-by-Page Approve / Skip Checkboxes & Inline Post Editing (`assets/admin.js`, `assets/admin.css`):** Added Select All + per-row approval checkboxes across settings, posts, and images, inline title/description editing with live character counters, and filtered `Apply Approved Changes (N)` submission.
- **Fast `$wpdb` Duplicate Title Check & On-Demand Deep Site Audit (`includes/class-ai-assistant.php`, `includes/class-settings.php`, `assets/admin.js`):** Scans up to 2,000 published posts/products for exact duplicate SEO titles via a single prepared `$wpdb` query, checks potential orphan pages across post content, Elementor templates (`elementor_library`), and WordPress navigation menus (`wp_get_nav_menus`), and reports informational exact WooCommerce `product_cat` vs. `product` title overlaps without fake cannibalization penalties.
- **WooCommerce Variant-Aware Alt Context (`includes/class-ai-assistant.php`):** Attaches parent product title and variation attributes (color, size, material) to `product_variation` thumbnails in the AI audit prompt when WooCommerce is active.
- **Companion Skill Update (`agent-skill/awe-seo-strategist/`):** Updated `SKILL.md`, `references/`, and `scripts/validate_awe_seo_json.py` to support `decorative: true` images, `variant_context`, orphan page hygiene, and WooCommerce title-overlap best practices.

## [1.5.0] - 2026-12-27

### Added
- **Accessibility-Safe Decorative Image Skip (`includes/class-frontend.php`, `includes/class-ai-assistant.php`):** Automatically skips `alt` fallback injection on images with `role="presentation"`, `role="none"`, `aria-hidden="true"`, `data-decorative`, `awe-decorative`/`decorative` classes, or `_awe_seo_decorative` post meta, and excludes decorative images from scan queues and Media Library alt-coverage penalties.
- **Inline Image Alt Editing & Decorative Toggle (`assets/admin.js`, `assets/admin.css`):** Live Changes Preview now renders editable text inputs and a `Decorative (alt="")` checkbox per image row, synced cleanly with the JSON payload before saving.
- **Pre-Batch Snapshot & 1-Click Rollback Log (`includes/class-ai-assistant.php`, `includes/class-settings.php`, `assets/admin.js`, `assets/admin.css`):** Stores non-autoloaded snapshots of previous global settings, post SEO meta, and image alt/decorative flags before every bulk apply (retaining the last 5 batches) with a 1-click Rollback action that restores prior values and removes meta keys that did not exist before the batch.

### Changed
- **Opt-In Uninstall Hygiene (`uninstall.php`):** Removes `awe_seo_batch_history` and `_awe_seo_decorative` only when the administrator enables `delete_data_on_uninstall`.

## [1.4.2] - 2026-12-25

### Changed
- **WordPress.org Directory Compliance (`awe-seo.php`, `readme.txt`):** Trimmed `readme.txt` tags from 6 to 5 (Guideline 12), shortened `awe-seo.php` `Description` (138 chars) and `readme.txt` short description (136 chars) below 150 chars with zero third-party brand names in the main header, and added `FAQ` + `Upgrade Notice` sections.
- **Native Translation & Schema Output (`awe-seo.php`, `includes/class-schema.php`):** Removed deprecated `load_plugin_textdomain()` call (auto-loaded since WP 4.6+) and switched JSON-LD output to `wp_print_inline_script_tag()` with `JSON_HEX_TAG`.

## [1.4.1] - 2026-12-25

### Improved
- **Full-Width Admin Layout (`assets/admin.css`):** Removed the `1460px` container cap so settings and AI Auto-SEO expand cleanly across wide displays with zero dead right-side gutter.
- **Balanced 2-Column AI Workspace (`includes/class-settings.php`, `assets/admin.css`):** Moved **Live Frontend DOM Audit** into the left column beneath **Zero-API-Key AI Auto-SEO**, balancing heights cleanly against **Live Technical SEO Score** + **Live Changes Preview** on the right.
- **Micro-UX Polish (`includes/class-settings.php`, `assets/admin.css`):** Added pill radio toggles, color-coded status score pills, full-width inputs, accessible focus states, and cleaner punctuation.

## [1.4.0] - 2026-12-25

### Added
- **Browser-Based Live Frontend DOM Audit (`includes/class-settings.php`, `assets/admin.js`):** Checks live homepage `<h1>` count, crawlable `<a>` links, accessible icon labels, and `/wp-sitemap-users-1.xml` exposure directly from the admin browser (strips `#wpadminbar` automatically and works cleanly behind free-host anti-bot cookies).
- **1-Click Yoast / Rank Math / AIOSEO Importer (`includes/class-importer.php`, `includes/class-settings.php`, `assets/admin.js`):** Non-destructive `Import / Migrate` tab that scans importable post counts using prepared SQL queries and imports titles, descriptions, canonicals, and noindex flags with safe placeholder variable resolution (`%%title%%`, `%title%`, `#post_title`).
- **Per-CPT Sitemap Exclusions & Virtual `robots.txt` (`includes/class-sitemap.php`, `includes/class-settings.php`):** Added `wp_sitemaps_post_types` exclusion checkboxes for any public post type and a safe `robots_txt` filter editor (zero disk file writes).

### Improved
- **Polished Admin UI/UX (`assets/admin.css`, `includes/class-settings.php`):** Modern SaaS-grade 8pt spacing grid, card-based settings panels, pill tab bar with accessible focus outlines, quick header shortcuts to `/wp-sitemap.xml` and `/robots.txt`, and responsive 3-column importer cards while keeping frontend CSS/JS strictly at `0 KB`.

## [1.3.1] - 2026-12-09

### Changed & Hardened
- **Strict Zero-Freebie Technical SEO Scoring (`includes/class-ai-assistant.php`):** Removed vacuous `10/10` credit when pages lack custom SEO titles, enforced SERP length validation (`30-65` title, `110-165` description), rejected raw filename alts (`IMG_1234`) in image alt scoring, capped fallback OG/Schema credit below explicit configuration, and rebalanced 80% of points onto real on-page & structured data quality.

## [1.3.0] - 2026-12-09

### Added
- **Global `site_settings` in AI Auto-SEO (`includes/class-ai-assistant.php`, `includes/class-settings.php`, `assets/admin.js`):** Added `detect_site_social_links()`, `"site_settings"` prompt generation, preview rows, and 1-click bulk apply for `home_title`, `home_description`, `schema_type`, `schema_name`, `social_profiles`, plus automatic logo/OG population.
- **Automatic Site Logo & 512px Favicon Fallbacks (`awe-seo.php`, `includes/class-frontend.php`, `includes/class-schema.php`):** Added `AWE_SEO::get_site_fallback_image_url()` and `AWE_SEO::normalize_scheme()` so HTTPS Site Logo / Favicon cleanly powers `og:image`, `twitter:image`, Schema Logo, and Health Score checks even before manual overrides.
- **Safe Reinstall Data Retention (`uninstall.php`, `includes/class-settings.php`):** All SEO settings, post meta, and 301 redirects are preserved by default when uninstalling/reinstalling unless the admin explicitly enables `delete_data_on_uninstall`.

## [1.2.0] - 2026-12-09

### Added
- **Live Technical SEO Health Score (`includes/class-ai-assistant.php`):** Added `compute_health_score()` and `wp_ajax_awe_seo_health_check` scoring 10 verifiable technical checks (`0–100`), refreshed on demand and automatically after Bulk Apply.
- **Responsive 2-Column AI Auto-SEO Workspace (`includes/class-settings.php`, `assets/admin.css`, `assets/admin.js`):** Moves the **Live Technical SEO Score** and **Live Changes Preview** into a sticky right-hand column on displays `>= 1200px`, stacking cleanly below on smaller viewports.

### Changed
- **Internal Builder Template Exclusion (`awe-seo.php`, `includes/class-meta-box.php`):** Added `AWE_SEO::get_indexable_post_types()` so `elementor_library`, `jet-engine`, `jet-popup`, and block templates are automatically excluded from AI scans, health checks, and SEO meta boxes.

## [1.1.0] - 2026-12-09

### Added
- **Zero-API-Key AI Auto-SEO Engine (`includes/class-ai-assistant.php`):** Added `AI Auto-SEO` tab in `Settings > AWE SEO` with scoped site scanning (Posts, Pages, CPTs, safe JetEngine meta excerpts, and missing image `alt`s), structured prompt & Audit JSON export, XSS-safe preview table, and 1-click bulk apply via nonce/capability-checked AJAX (`max 512 KB`, `300` items/request, HTML/tag sanitization).
- **Auto Image `alt` Fallback (`includes/class-frontend.php`):** Automatically populates clean human-readable `alt` text on media upload (`add_attachment`), `wp_get_attachment_image_attributes`, and missing/empty `<img>` `alt` attributes inside singular `the_content` without touching existing `alt` text.
- **Smart Meta Description Fallback (`awe-seo.php`, `includes/class-frontend.php`):** Extracts safe non-credential public custom meta text or `Title — Tagline` fallback for pages whose core post content is empty.

## [1.0.0] - 2026-12-09

### Added
- **Zero-Bloat `<head>` Engine (`includes/class-frontend.php`):** Document title separator/override, clean 155-char shortcode-stripped auto-excerpts, canonical control, `wp_robots` directives (`noindex`/`nofollow`/`max-image-preview:large`), Open Graph, Twitter Cards, and Google/Bing site verification meta tags.
- **Validated JSON-LD `@graph` (`includes/class-schema.php`):** `WebSite`, `Organization` or `Person` (with `sameAs` & logo), `WebPage`, `BlogPosting`, and `BreadcrumbList` with `</` script-breakout protection.
- **Core XML Sitemap Hygiene (`includes/class-sitemap.php`):** Excludes `_awe_seo_noindex = '1'` posts and optionally disables user sitemap provider.
- **Per-Post/CPT Meta Box (`includes/class-meta-box.php`):** Live Google SERP preview, character counters, canonical, OG image selector, robots toggles, and compact admin SEO status column.
- **301/302 Redirect Manager (`includes/class-redirects.php`):** Loop-safe, capability/nonce-verified redirect rules plus thin attachment page 301 redirects.
- **Auto-Conflict Guard (`awe-seo.php`):** Detects major third-party SEO plugins and pauses duplicate `<head>`/`Schema`/`Sitemap` output automatically.
