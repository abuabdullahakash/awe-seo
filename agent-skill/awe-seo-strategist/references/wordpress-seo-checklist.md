# WordPress, Elementor, WooCommerce & Technical SEO Checklist

Real-world fixes for the technical issues that most commonly cap WordPress + Elementor + WooCommerce sites below 100/100 in Google Lighthouse and Search Console, even after meta tags are optimized.

## 1. Heading Hierarchy (`<h1>` Verification)
- **Rule:** Every indexable page should have **exactly one visible `<h1>`** describing the primary page topic, with logical `<h2>`/`<h3>` subheadings below it.
- **Common Elementor Bug:** Hero headlines built with the Elementor Heading widget often default to `<h2>`, leaving `0` `<h1>` tags on the homepage.
- **Fix:** Edit the main hero headline widget -> `Content` -> `HTML Tag` -> set to **`H1`** (do not use `<h1>` for navbar logos or decorative eyebrow labels).

## 2. Uncrawlable Links (`Links are not crawlable` in Lighthouse)
- **Elementor `Button` Widgets Used as Static Badges:** Leaving the `Link` field empty on an Elementor `Button` outputs `<a class="elementor-button" role="button">` with no `href`, which Google flags as uncrawlable.
  - **Fix:** Replace non-link skill/tag pills with an Elementor **`Heading`** widget (`HTML Tag: span` or `div`, `Width: Inline (auto)`) styled via Background/Border/Padding, or supply a real destination URL.
- **Placeholder `#` Links in Buttons & Menus:** Buttons (`Explore Service`, `View Case Study`) or dropdown parent menu items set to `#` or `javascript:void(0)` fail crawlability checks.
  - **Fix:** Replace `#` with a real URL (`/services/`), a valid matching section ID (`#about`), or in **JetEngine Listing Templates**, bind the button link to **Dynamic Tag -> `Post URL` (Permalink)**.
- **Empty Footer Social Icons:** Social icon repeaters with blank URLs emit `<a target="_blank">` without `href`. Populate real HTTPS profile URLs or remove unused icons.

## 3. Accessible Icon Links & Decorative Images
- **Icon-Only Links (Download, Arrow, Social):** `<a href="..."><i class="lucide icon-download"></i></a>` has zero accessible name for screen readers or Lighthouse.
  - **Fix:** Add `aria-label|Download Plugin` under Elementor `Advanced -> Attributes` (or include `.screen-reader-text`), and remove duplicate icon links if a text CTA already links to the same target.
- **JetEngine Clickable Card Overlays:** Enabling `Make listing item clickable` injects an empty `<a class="jet-engine-listing-overlay-link"></a>`. If the card already has a clickable title and CTA button, disable the empty overlay link to keep DOM clean and accessibility at 100.
- **Decorative Images (`alt=""` Preservation):** Spacers, dividers, background ornaments, and icons marked with `role="presentation"`, `role="none"`, or `aria-hidden="true"` should keep an empty `alt=""` so screen readers skip them cleanly. Never stuff keywords into decorative image alts.

## 4. Orphan Pages & Internal Linking
- **What Counts as a Potential Orphan:** Published indexable pages or products with `0` incoming internal links from post content, Elementor templates (`elementor_library`), or WordPress navigation menus.
- **Important Caveat:** Pages linked solely through dynamic JetEngine queries, JS widgets, or external landing-page campaigns can look like false-positive orphans. Always verify rendered navigation before deleting or redirecting a flagged page.
- **Fix:** Add contextual internal links from related hubs, service pages, blog posts, or footer/header menus (excluding intentional `noindex` utility pages like Thank You pages).

## 5. WooCommerce Duplicate Titles & Category Overlap
- **Duplicate Titles at Scale:** Stores with 500+ products frequently repeat template SEO titles across separate simple products (e.g., color/size split products). Audit custom `_awe_seo_title` values directly across all published items rather than relying on small 100-300 post samples.
- **Product Variations vs. Separate Products:** Standard WooCommerce `product_variation` items normally do not create standalone indexable URLs (the parent `product` page ranks). However, variation thumbnail images should still receive **variant-aware alt text** (color, size, material) rather than raw filenames.
- **Category vs. Product Exact Overlap:** Avoid giving a `product_cat` archive and an individual `product` the exact same normalized title. Keep category titles focused on collections/ranges and product titles focused on the specific SKU/model. True semantic cannibalization requires Google Search Console query data, so treat title-overlap checks strictly as informational.

## 6. XML Sitemap Hygiene (`/wp-sitemap.xml`)
- **User/Author Sitemap Exposure:** WordPress core publishes `/wp-sitemap-users-1.xml` by default, leaking author login slugs and indexing thin author archives on single-author or portfolio sites.
- **Fix:** Disable the Users/Author sitemap in **Settings -> AWE SEO -> Indexing & Sitemap**.
- **Internal Builder Templates:** Ensure `elementor_library`, `jet-engine`, `jet-popup`, and internal CPTs are excluded from public sitemaps (`AWE SEO` excludes them automatically).

## 7. Social Share Cards (`og:image` & Schema `sameAs`)
- **Banner Sizing:** Avoid relying solely on square `512x512` `.webp` favicons for `og:image`; configure a dedicated **`1200x630` PNG or JPG** default social share image for crisp LinkedIn, Facebook, X, and WhatsApp cards.
- **Verified `sameAs`:** Populate Schema `Person` or `Organization` `sameAs` strictly with verified profile URLs (GitHub, LinkedIn, X, YouTube).

## 8. Anti-Bot / Free-Hosting Crawl Blocks
- Free hosts (such as InfinityFree `.rf.gd`) or strict Cloudflare challenges inject JS cookie redirects (`?i=1` -> `?i=2`) that block automated external SEO scrapers and social link previews.
- **Why Mode 1 Bypasses This:** Exporting the Site Audit JSON from **AWE SEO** reads directly from WordPress inside wp-admin, bypassing external anti-bot blocks cleanly without guessing page content.
