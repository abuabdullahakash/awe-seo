# WordPress, Elementor & Technical SEO Checklist

Real-world fixes for the technical issues that most commonly cap WordPress + Elementor sites below 100/100 in Google Lighthouse and Search Console—even after meta tags are optimized.

## 1. Heading Hierarchy (`<h1>` Verification)
- **Rule:** Every indexable page should have **exactly one visible `<h1>`** describing the primary page topic, with logical `<h2>`/`<h3>` subheadings below it.
- **Common Elementor Bug:** Hero headlines built with the Elementor Heading widget often default to `<h2>`, leaving `0` `<h1>` tags on the homepage.
- **Fix:** Edit the main hero headline widget → `Content` → `HTML Tag` → set to **`H1`** (do not use `<h1>` for navbar logos or decorative eyebrow labels).

## 2. Uncrawlable Links (`Links are not crawlable` in Lighthouse)
- **Elementor `Button` Widgets Used as Static Badges:** Leaving the `Link` field empty on an Elementor `Button` outputs `<a class="elementor-button" role="button">` with no `href`, which Google flags as uncrawlable.
  - **Fix:** Replace non-link skill/tag pills with an Elementor **`Heading`** widget (`HTML Tag: span` or `div`, `Width: Inline (auto)`) styled via Background/Border/Padding—or supply a real destination URL.
- **Placeholder `#` Links in Buttons & Menus:** Buttons (`Explore Service`, `View Case Study`) or dropdown parent menu items set to `#` or `javascript:void(0)` fail crawlability checks.
  - **Fix:** Replace `#` with a real URL (`/services/`), a valid matching section ID (`#about`), or in **JetEngine Listing Templates**, bind the button link to **Dynamic Tag → `Post URL` (Permalink)**.
- **Empty Footer Social Icons:** Social icon repeaters with blank URLs emit `<a target="_blank">` without `href`. Populate real HTTPS profile URLs or remove unused icons.

## 3. Accessible Icon Links (`Links do not have a discernible name`)
- **Icon-Only Links (Download, Arrow, Social):** `<a href="..."><i class="lucide icon-download"></i></a>` has zero accessible name for screen readers or Lighthouse.
  - **Fix:** Add `aria-label|Download Plugin` under Elementor `Advanced → Attributes` (or include `.screen-reader-text`), and remove duplicate icon links if a text CTA already links to the same target.
- **JetEngine Clickable Card Overlays:** Enabling `Make listing item clickable` injects an empty `<a class="jet-engine-listing-overlay-link"></a>`. If the card already has a clickable title and CTA button, disable the empty overlay link to keep DOM clean and accessibility at 100.

## 4. XML Sitemap Hygiene (`/wp-sitemap.xml`)
- **User/Author Sitemap Exposure:** WordPress core publishes `/wp-sitemap-users-1.xml` by default, leaking author login slugs and indexing thin author archives on single-author or portfolio sites.
- **Fix:** Disable the Users/Author sitemap in **Settings → AWE SEO → Indexing & Sitemap**.
- **Internal Builder Templates:** Ensure `elementor_library`, `jet-engine`, `jet-popup`, and internal CPTs are excluded from public sitemaps (`AWE SEO` excludes them automatically).

## 5. Social Share Cards (`og:image` & Schema `sameAs`)
- **Banner Sizing:** Avoid relying solely on square `512×512` `.webp` favicons for `og:image`; configure a dedicated **`1200×630` PNG or JPG** default social share image for crisp LinkedIn, Facebook, X, and WhatsApp cards.
- **Verified `sameAs`:** Populate Schema `Person` or `Organization` `sameAs` strictly with verified profile URLs (GitHub, LinkedIn, X, YouTube).

## 6. Anti-Bot / Free-Hosting Crawl Blocks
- Free hosts (such as InfinityFree `.rf.gd`) or strict Cloudflare challenges inject JS cookie redirects (`?i=1` → `?i=2`) that block automated external SEO scrapers and social link previews.
- **Why Mode 1 Bypasses This:** Exporting the Site Audit JSON from **AWE SEO** reads directly from WordPress inside wp-admin, bypassing external anti-bot blocks cleanly without guessing page content.
