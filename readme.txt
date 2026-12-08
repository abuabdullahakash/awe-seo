=== AWE SEO ===
Contributors: abuabdullahakash
Tags: seo, meta tags, schema, open graph, redirects, sitemap
Requires at least: 5.8
Tested up to: 7.2
Stable tag: 1.1.0
Requires PHP: 7.4
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Zero-bloat technical SEO engine for WordPress with custom meta titles/descriptions, Open Graph, JSON-LD Schema, core XML Sitemap hygiene, and 301 redirects.

== Description ==

AWE SEO delivers clean technical SEO without heavy admin bloat, arbitrary keyword scores, or frontend asset overhead (0 KB frontend CSS/JS).

= Features =
* **Title, Meta Description & Auto-Excerpts:** Full per-post/page/CPT controls with live Google SERP preview and clean 155-character fallback excerpts.
* **Zero-API-Key AI Auto-SEO Bulk Engine:** Scan posts, CPTs, and images with missing SEO into a copy-ready prompt for any AI chat assistant, preview changes safely, and apply in bulk with 1 click.
* **Auto Image `alt` & Smart Description Fallbacks:** Automatically assigns readable `alt` text from image filenames on upload, fills empty `<img>` `alt` tags in content, and reads safe custom meta fields when post editors are empty.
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

== Changelog ==

= 1.1.0 =
* Added **Zero-API-Key AI Auto-SEO** tab (`Settings > AWE SEO > AI Auto-SEO`): scans Posts/Pages/CPTs/JetEngine text & missing image alts, generates a copyable AI prompt & downloadable Audit JSON, previews AI JSON safely in-browser, and bulk-applies updates via nonce + capability-verified AJAX.
* Added **Auto Image `alt` Fallback** (sets clean alt from filename on upload, fills missing `wp_get_attachment_image` alts, and populates empty `alt=""` inside singular `the_content`).
* Added **Smart Meta Description Fallback** safely extracting non-sensitive custom meta / site tagline when a page editor is empty.

= 1.0.0 =
* Initial release with Settings API UI, SERP Preview Meta Box, `<head>` SEO output, JSON-LD Schema `@graph`, core XML Sitemap filtering, Auto-Conflict Guard, and 301 Redirect Manager.
