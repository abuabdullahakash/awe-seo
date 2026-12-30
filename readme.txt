=== AWE SEO ===
Contributors: abuabdullahakash
Tags: seo, meta tags, schema, open graph, redirects
Requires at least: 5.8
Tested up to: 7.2
Stable tag: 1.6.2
Requires PHP: 7.4
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Zero-bloat WordPress technical SEO with meta tags, Open Graph, JSON-LD Schema, XML sitemap hygiene, 301 redirects, and live DOM/DB audits.

== Description ==

AWE SEO delivers clean technical SEO without heavy admin bloat, arbitrary keyword scores, or frontend asset overhead (0 KB frontend CSS/JS).

= Features =
* **Title, Meta Description & Auto-Excerpts:** Full per-post/page/CPT controls with live Google SERP preview and clean 155-character fallback excerpts.
* **Live Frontend DOM Audit (Browser-Based):** Checks your live homepage right from the admin browser for a single `<h1>`, uncrawlable `#`/empty links, unnamed icon links, and `/wp-sitemap-users-1.xml` exposure (works even behind strict/free-host anti-bot cookies with 0 KB frontend load).
* **1-Click SEO Migration (Yoast, Rank Math & AIOSEO):** Non-destructively scans and imports existing SEO Titles, Meta Descriptions, Canonical URLs, and Noindex flags into AWE SEO without touching your previous plugin's data.
* **CPT XML Sitemap Exclusions & Virtual `robots.txt`:** Exclude any Custom Post Type from `/wp-sitemap.xml` with 1 click and safely append custom virtual `robots.txt` rules via WordPress filters (zero disk edits).
* **Live Technical SEO Health Score (0–100):** Real verifiable 10-point site health check covering HTTPS, indexing visibility, duplicate title detection, meta coverage, Schema, and image `alt` coverage.
* **Safe Reinstall Data Retention & Logo/Favicon Fallbacks:** Preserves all SEO settings, post meta, and 301 redirects by default if the plugin is deactivated or deleted (opt-in purge checkbox in settings), and automatically falls back to HTTPS Site Logo / 512px Site Icon for `og:image` and Schema Logo.
* **Zero-API-Key AI Auto-SEO Bulk Engine:** Scan real posts, CPTs, WooCommerce variation image context, and images into a copy-ready prompt for any AI chat assistant, compare Before vs. After (including Yoast, Rank Math, and AIOSEO values), edit titles/descriptions/alts inline, approve or skip rows individually, mark decorative images (`alt=""`), and apply approved changes in 1 click.
* **On-Demand Deep Site Audit (Duplicates, Orphans & WooCommerce):** Fast prepared `$wpdb` duplicate SEO title check across up to 2,000 published posts/products, potential orphan page scan across post content, Elementor templates, and navigation menus, plus informational exact category-vs-product title overlap warnings on WooCommerce stores (0 KB frontend load).
* **Pre-Batch Snapshot & 1-Click Rollback Log:** Automatically stores a non-autoloaded snapshot of previous SEO settings, post meta, and image alt/decorative flags before every bulk apply (last 5 batches) for instant 1-click rollback.
* **Accessibility-Safe Decorative Image Skip:** Automatically preserves empty `alt=""` on images marked with `role="presentation"`, `role="none"`, `aria-hidden="true"`, decorative classes, or `_awe_seo_decorative`, and excludes them from alt text penalties.
* **Auto Image `alt` & Smart Description Fallbacks:** Automatically assigns readable `alt` text from image filenames on upload, fills empty informative `<img>` `alt` tags in content, and reads safe custom meta fields when post editors are empty.
* **Canonical & Robots Hygiene:** Native `wp_robots` filtering, custom canonical URLs, and automatic `noindex` controls for search, date, and author archives.
* **Open Graph & Twitter Cards:** Automatic image, locale, title, description, and article timestamp metadata.
* **JSON-LD `@graph` Schema:** `WebSite`, `Organization` or `Person`, `WebPage`, `BlogPosting`, and `BreadcrumbList` schema with strict JSON escaping.
* **Core XML Sitemap Filtering:** Excludes `noindex` entries directly from WordPress core `/wp-sitemap.xml`.
* **301/302 Redirect Manager:** Loop-safe URL redirect manager plus optional 301 redirect for thin attachment pages.
* **Auto-Conflict Guard:** Safely pauses `<head>`, Schema, and Sitemap output when Yoast SEO, Rank Math, AIOSEO, SEOPress, Slim SEO, or The SEO Framework is active.

== Installation ==

1. Upload `awe-seo.zip` via **WordPress Admin > Plugins > Add New > Upload Plugin** and click **Install Now**.
2. Activate the plugin and configure **Settings > AWE SEO**.
3. Customize individual posts, pages, or custom post types using the **AWE SEO** meta box.

== Frequently Asked Questions ==

= Does AWE SEO load any CSS or JavaScript on the frontend? =
No. Public pages receive server-rendered `<head>` tags and JSON-LD Schema only (0 KB frontend CSS/JS).

= Does AWE SEO send site data to external servers? =
No. AWE SEO makes zero external HTTP requests and requires no API keys or external accounts.

= What happens to my SEO data if I deactivate or delete the plugin? =
All SEO settings, post meta, and 301 redirects are preserved by default so you can safely update or reinstall. Full cleanup only happens if you explicitly check the opt-in deletion box in `Indexing & Sitemap`.

= Can I migrate from Yoast SEO, Rank Math, or All in One SEO? =
Yes. Use `Settings > AWE SEO > Import / Migrate` to non-destructively copy titles, descriptions, canonical URLs, and noindex flags.

= Can I undo a bulk AI Auto-SEO batch or skip decorative images? =
Yes. Every bulk apply saves a non-autoloaded pre-batch snapshot (last 5 batches) with a 1-click Rollback button. You can also edit image alt text inline or mark images as decorative (`alt=""`) right inside the preview table, and AWE SEO automatically skips images with `role="presentation"`, `role="none"`, or `aria-hidden="true"`.

== Changelog ==

= 1.6.2 =
* UX: Made Author and Visit plugin site links on `plugins.php` open in a new tab (`target="_blank" rel="noopener noreferrer"`).

= 1.6.1 =
* Added missing `translators:` comments for all `sprintf()` gettext strings across `includes/class-ai-assistant.php` and `includes/class-settings.php` for clean WordPress.org Plugin Check (PCP) compliance.
* Moved `wp_unslash()` and `map_deep(..., 'sanitize_text_field')` directly to the `$_POST['awe_redirects']` input boundary in `includes/class-redirects.php`, removing redundant inner unslashing and `phpcs:ignore`.
* Inlined `$wpdb->prepare()` directly inside `$wpdb->get_results()` and `$wpdb->get_var()` calls in `includes/class-ai-assistant.php` and `includes/class-importer.php`.
* Removed unused `Domain Path: /languages` header from `awe-seo.php`.
* Switched `awe_seo_redirects` option autoload to `'yes'` so frontend requests avoid an extra DB query when no object cache is enabled.

= 1.6.0 =
* Added **Before vs. After Diff Preview** (`includes/class-ai-assistant.php`, `assets/admin.js`, `assets/admin.css`): Live Changes Preview now fetches existing AWE SEO, Yoast SEO, Rank Math, and AIOSEO titles/descriptions (with template tag resolution), current settings, and current image alt/decorative states right next to proposed values.
* Added **Page-by-Page Approve / Skip Checkboxes & Inline Post Editing**: check/uncheck any site setting, post, or image row (with Select All) and edit post SEO titles and meta descriptions inline with live character counts before clicking `Apply Approved Changes (N)`.
* Added **On-Demand Deep Site Audit Card** (`includes/class-ai-assistant.php`, `includes/class-settings.php`, `assets/admin.js`): runs a fast prepared `$wpdb` duplicate SEO title check across up to 2,000 published posts/products (also wired into the Health Score), detects potential orphan pages across post content, Elementor templates, and navigation menus, and flags exact WooCommerce category-vs-product title overlaps as an informational check (no fake cannibalization penalties).
* Added **WooCommerce Variant-Aware Alt Context**: when WooCommerce is active, attaches parent product name and variation attributes (color, size, material) to `product_variation` thumbnails in the AI audit prompt.

= 1.5.0 =
* Added **Accessibility-Safe Decorative Image Skip** (`includes/class-frontend.php`, `includes/class-ai-assistant.php`): preserves empty `alt=""` on images with `role="presentation"`, `role="none"`, `aria-hidden="true"`, `data-decorative`, decorative classes, or `_awe_seo_decorative` meta, and excludes decorative images from alt-coverage scans and score penalties.
* Added **Inline Image Alt Editing & Decorative Toggle** in the Live Changes Preview table (`assets/admin.js`, `assets/admin.css`): edit each proposed `alt_text` or mark it decorative before clicking Apply All Changes.
* Added **Pre-Batch Snapshot & 1-Click Rollback Log** (`includes/class-ai-assistant.php`, `includes/class-settings.php`, `assets/admin.js`): stores the last 5 bulk apply snapshots in a non-autoloaded option (`awe_seo_batch_history`) so any batch can be restored cleanly in 1 click (including deleting meta keys that did not exist prior to the batch).
* Updated `uninstall.php` to clean up `awe_seo_batch_history` and `_awe_seo_decorative` when opt-in data removal is enabled.

= 1.4.2 =
* Prepared for WordPress.org Plugin Directory compliance: reduced `readme.txt` tags to the 5-tag limit (Guideline 12) and shortened both `awe-seo.php` and `readme.txt` short descriptions under 150 characters with zero third-party brand names in the plugin header.
* Removed deprecated `load_plugin_textdomain()` hook (WordPress 4.6+ automatically loads directory translations).
* Switched JSON-LD `<script>` output in `includes/class-schema.php` to native `wp_print_inline_script_tag()` with `JSON_HEX_TAG` encoding (eliminating raw `<script>` echo and `phpcs:ignore`).
* Added Frequently Asked Questions and Upgrade Notice sections to `readme.txt`.

= 1.4.1 =
* Removed the `1460px` container cap so the AWE SEO admin workspace uses full screen width cleanly with zero right-side empty gap on wide displays.
* Balanced the `AI Auto-SEO` 2-column grid by placing **Live Frontend DOM Audit** under **Zero-API-Key AI Auto-SEO** on the left and **Live Technical SEO Score** + **Live Changes Preview** on the right, eliminating dead space below the left card.
* Polished radio pill selectors, color-coded score pills, full-width inputs, rounded buttons, and cleaner UI labels (removed legacy em-dashes).

= 1.4.0 =
* Added **Browser-Based Live Frontend DOM Audit** inside `AI Auto-SEO`: inspects live homepage `<h1>` count, uncrawlable links (`#`, empty, missing `href`, `javascript:`), accessible icon links, and `/wp-sitemap-users-1.xml` exposure with zero server loopback issues and 0 KB frontend load.
* Added **1-Click SEO Importer (`Import / Migrate` tab):** Non-destructively scans and migrates SEO Title, Meta Description, Canonical URL, and Noindex flags from **Yoast SEO**, **Rank Math SEO**, and **All in One SEO** with automatic template-tag resolution and optional overwrite protection.
* Added **Per-CPT XML Sitemap Exclusions** (`wp_sitemaps_post_types`) and a **Virtual `robots.txt` Custom Rules Editor** (`robots_txt` filter, zero filesystem writes) in `Indexing & Sitemap`.
* Upgraded the **Admin UI/UX** with modern 8pt card layouts, pill navigation tabs, accessible focus rings, quick XML Sitemap / `robots.txt` header shortcuts, and refined responsive grids (admin-only, 0 KB frontend assets).

= 1.3.1 =
* Hardened **Technical SEO Health Score** to eliminate vacuous freebies (empty titles score `0/10` instead of `10/10`), validate title/description SERP lengths (`30-65` / `110-165`), penalize raw camera filename alts (`IMG_1234`), and weight 80% of the score toward real on-page SEO quality and Schema/OG readiness.

= 1.3.0 =
* **Safe Data Retention on Uninstall (`uninstall.php`):** Preserves all SEO settings, post meta, and 301 redirects by default during plugin deactivate/delete/reinstall cycles unless `delete_data_on_uninstall` is explicitly checked.
* **Automatic Site Logo & 512px Favicon Fallback (`awe-seo.php`, `class-frontend.php`, `class-schema.php`):** Automatically falls back to WordPress Site Logo or 512px Site Icon (upgraded to `https://` on HTTPS sites) for `og:image`, `twitter:image`, and JSON-LD Schema Logo when fields are left blank.
* **Global `site_settings` in AI Auto-SEO (`class-ai-assistant.php`, `admin.js`):** Auto-detects verified social profile links across pages/templates, includes global `site_settings` in the AI prompt, and previews & saves Homepage Title/Description, Schema Type/Name, and Social Profiles alongside Posts and Images in 1 click.

= 1.2.0 =
* Added **Live Technical SEO Health Score (0–100)** evaluating 10 verifiable technical checks (HTTPS, visibility, conflict guard, homepage meta, HTTPS OG image, JSON-LD Schema, page/CPT coverage, zero duplicate titles, image alt coverage, and sitemap/archive hygiene) with AJAX refresh & live post-apply recalculation.
* Upgraded **AI Auto-SEO** to a responsive 2-column desktop workspace (`>= 1200px` side-by-side Live Score + Changes Preview on the right; stacked below on smaller viewports).
* Added `AWE_SEO::get_indexable_post_types()` to automatically exclude internal builder CPTs (`elementor_library`, `jet-engine`, `jet-popup`, etc.) from AI scans, health checks, and meta boxes.

= 1.1.0 =
* Added **Zero-API-Key AI Auto-SEO** tab (`Settings > AWE SEO > AI Auto-SEO`): scans Posts/Pages/CPTs/JetEngine text & missing image alts, generates a copyable AI prompt & downloadable Audit JSON, previews AI JSON safely in-browser, and bulk-applies updates via nonce + capability-verified AJAX.
* Added **Auto Image `alt` Fallback** (sets clean alt from filename on upload, fills missing `wp_get_attachment_image` alts, and populates empty `alt=""` inside singular `the_content`).
* Added **Smart Meta Description Fallback** safely extracting non-sensitive custom meta / site tagline when a page editor is empty.

= 1.0.0 =
* Initial release with Settings API UI, SERP Preview Meta Box, `<head>` SEO output, JSON-LD Schema `@graph`, core XML Sitemap filtering, Auto-Conflict Guard, and 301 Redirect Manager.

== Upgrade Notice ==

= 1.6.1 =
WordPress.org Plugin Check (PCP), security boundary, and frontend query polish: adds all translator comments, cleans redirect POST unslashing, inlines `$wpdb->prepare()`, removes unused `Domain Path`, and autoloads redirect rules to eliminate an extra frontend query.

= 1.6.0 =
Adds Before vs. After preview diffs (Yoast/Rank Math/AIOSEO aware), per-row Approve/Skip checkboxes with inline post editing, fast 2,000-item duplicate title checks, on-demand orphan page & WooCommerce overlap auditing, and WooCommerce variant alt context.

= 1.5.0 =
Adds accessibility-safe decorative image skipping, inline image alt editing inside Live Changes Preview, and non-autoloaded pre-batch snapshots with 1-click rollback (last 5 batches).

= 1.4.2 =
WordPress.org Plugin Directory compliance release: cleaner header/readme metadata, native `wp_print_inline_script_tag()` JSON-LD output with `JSON_HEX_TAG`, and removal of deprecated `load_plugin_textdomain()`.
