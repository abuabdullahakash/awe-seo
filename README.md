# AWE SEO

Zero-bloat technical SEO engine for WordPress: custom meta titles & descriptions, auto-excerpts, **Auto Image `alt` Fallback**, **Zero-API-Key AI Auto-SEO** bulk optimizer, **Live Frontend DOM & DB Score**, **1-Click Yoast/Rank Math/AIOSEO Importer**, CPT XML Sitemap & virtual `robots.txt` control, Open Graph & Twitter Cards, valid JSON-LD `@graph` Schema, and a hardened 301/302 Redirect Manager with **0 KB frontend CSS/JS overhead**.

[![Download Plugin ZIP](https://img.shields.io/badge/Download%20Plugin%20ZIP-v1.6.0%20(1--Click%20Install)-2563eb?style=for-the-badge&logo=wordpress&logoColor=white)](https://github.com/abuabdullahakash/awe-seo/releases/latest/download/awe-seo.zip)
[![Live AI Skill on Agensi](https://img.shields.io/badge/AI%20Agent%20Skill-Live%20on%20Agensi-0f766e?style=for-the-badge)](https://www.agensi.io/skills/awe-seo-strategist-wordpress-1-click-bulk-seo-url-auditor)

[![CI](https://github.com/abuabdullahakash/awe-seo/actions/workflows/ci.yml/badge.svg)](https://github.com/abuabdullahakash/awe-seo/actions/workflows/ci.yml)
[![Release](https://img.shields.io/github/v/release/abuabdullahakash/awe-seo?label=release)](https://github.com/abuabdullahakash/awe-seo/releases/latest)
[![Downloads](https://img.shields.io/github/downloads/abuabdullahakash/awe-seo/total?label=downloads)](https://github.com/abuabdullahakash/awe-seo/releases)
![WordPress 5.8 - 7.2](https://img.shields.io/badge/WordPress-5.8%20--%207.2-21759b?logo=wordpress&logoColor=white)
![PHP 7.4 - 8.5](https://img.shields.io/badge/PHP-7.4%20--%208.5-777bb4?logo=php&logoColor=white)
![Frontend Assets 0 KB](https://img.shields.io/badge/Frontend%20CSS%2FJS-0%20KB-059669)
[![License: GPL v2+](https://img.shields.io/badge/License-GPLv2%2B-orange.svg)](LICENSE)

---

## Installation & Packages (100% Separate, Zero Bloat)

This repository maintains **two lightweight, independent packages** so WordPress sites never carry extra files:

| Package | Who Needs It | Size | How to Install |
|---|---|---|---|
| **1. AWE SEO WordPress Plugin** ([`awe-seo.zip`](https://github.com/abuabdullahakash/awe-seo/releases/latest/download/awe-seo.zip)) | Every WordPress site owner | `~60 KB` (`0 KB` frontend CSS/JS) | Download [`awe-seo.zip`](https://github.com/abuabdullahakash/awe-seo/releases/latest/download/awe-seo.zip) -> **WordPress Admin -> Plugins -> Add New -> Upload Plugin -> Install Now -> Activate**, then open **Settings -> AWE SEO**. |
| **2. AWE SEO Strategist Skill** ([`agent-skill/awe-seo-strategist/`](agent-skill/awe-seo-strategist/)) | Optional: users of Claude Code, Cursor, Codex, Antigravity, or Agensi | `~12 KB` (runs in your AI agent only) | Install directly from [Agensi Marketplace](https://www.agensi.io/skills/awe-seo-strategist-wordpress-1-click-bulk-seo-url-auditor) or copy `agent-skill/awe-seo-strategist/` into your local AI agent skills folder. Never loaded on your WordPress server. |

> **Clean Release Guarantee:** Both our automated GitHub Release builder and `.gitattributes` (`export-ignore`) exclude `/agent-skill` and `/.github` from WordPress plugin archives, keeping `awe-seo.zip` strictly pure PHP and admin-only assets.

---

## How to Use AWE SEO (Step-by-Step Plugin Guide)

After activating **AWE SEO**, go to **WordPress Admin -> Settings -> AWE SEO**. The interface is organized into 6 clean tabs plus an editor meta box:

| Tab / Area | What You Configure | Recommended Action |
|---|---|---|
| **1. General & Meta** | Title Separator, Homepage SEO Title & Description, Default OG Social Image (`1200x630` PNG/JPG recommended), Google & Bing Verification. | Set your Homepage Title (`50-60` chars), Meta Description (`130-155` chars), and a dedicated HTTPS `1200x630` Default OG Image. |
| **2. Schema & Social** | `Organization` or `Person` representation, Name, Logo/Avatar URL, and verified `sameAs` Social Profile URLs. | Pick `Person` for personal portfolios or `Organization` for businesses/agencies, then paste one HTTPS social URL per line (GitHub, LinkedIn, X, etc.). |
| **3. Indexing & Sitemap** | Archive `noindex` toggles (Search, Date, Author + `/wp-sitemap-users-1.xml`), Attachment 301 Redirect, Auto Image `alt` (with decorative skip), Smart Description Fallback, **Per-CPT Sitemap Exclusions**, **Virtual `robots.txt` Rules**, and Uninstall Data Retention. | Keep Search/Date `noindex` and Attachment Redirect enabled. Check **Noindex author archives** on single-author sites, exclude any private/redirect-only CPTs from `/wp-sitemap.xml`, and leave Uninstall Delete unchecked to keep SEO data safe during updates. |
| **4. 301 Redirects** | Loop-safe `301` (Permanent) and `302` (Temporary) URL redirect rules. | Add old moved/deleted paths (e.g. `/old-slug` -> `/new-slug`) and click **Save Redirects**. |
| **5. AI Auto-SEO** | **Zero-API-Key Bulk Optimizer**, **Before vs. After Diff Preview (Yoast/Rank Math/AIOSEO aware)**, **Per-Row Approve/Skip & Inline Editing**, **Deep Site Audit (Duplicates, Orphans & WooCommerce)**, **Pre-Batch 1-Click Rollback Log**, **Live Technical SEO Score (0-100)**, and **Live Frontend DOM Audit**. | Click **Scan Site & Generate AI Prompt**, optimize in any AI chat or with `/awe-seo-strategist`, paste JSON into Step 2, click **Preview Changes** (compare Before vs. After, edit titles/descriptions/alts inline, toggle Decorative, uncheck rows to skip), click **Apply Approved Changes (N)**, and run **Deep Site Audit** anytime to check up to 2,000 duplicate titles, potential orphan pages, and WooCommerce exact overlaps. |
| **6. Import / Migrate** | Non-destructive 1-click migration from **Yoast SEO**, **Rank Math SEO**, or **All in One SEO**. | If switching from another SEO plugin, click **Import from [Plugin]** to copy existing titles, descriptions, canonicals, and `noindex` flags cleanly without deleting your previous plugin's data. |
| **Post / Page / CPT Editor** | Per-post **AWE SEO** Meta Box with Live Google SERP Preview, character counters, custom Canonical URL, custom OG Image, and `noindex`/`nofollow` checkboxes. | Fine-tune high-priority landing pages, services, or articles anytime right below the WordPress editor. |

---

## Why AWE SEO Exists

Most WordPress SEO plugins bundle heavy React dashboards, cron jobs, upsell banners, custom database tables, and arbitrary "traffic-light" keyword scores that slow down wp-admin without improving rankings. **AWE SEO** focuses strictly on the technical signals that actually move indexing, CTR, and rich snippet eligibility:

- **0 KB Frontend Payload:** Enqueues zero stylesheets or scripts on visitor-facing pages.
- **Live Technical SEO Score + Browser DOM Audit:** Verifies 10 real database/config signals (0-100) plus a browser-based Live Frontend DOM check for homepage `<h1>` count, uncrawlable `#`/empty links, accessible icon labels, and `/wp-sitemap-users-1.xml` exposure.
- **1-Click Migration (Yoast, Rank Math & AIOSEO):** Non-destructively scans and imports existing SEO Titles, Meta Descriptions, Canonical URLs, and Noindex flags into AWE SEO with automatic template-tag resolution.
- **Per-CPT XML Sitemap Control & Virtual `robots.txt`:** Exclude any Custom Post Type from `/wp-sitemap.xml` with 1 click and append custom `robots.txt` rules safely via WordPress filters (zero disk edits).
- **Zero-API-Key AI Auto-SEO Bulk Engine (Full-Width 2-Column Workspace):** Scans real indexable Pages, Posts, CPTs, JetEngine text, social links, & Images (internal builder templates excluded automatically) and applies `site_settings` + `posts` + `images` in 1 click while displaying Live Score + editable Changes Preview side-by-side.
- **Before vs. After Diff Preview & Per-Row Approval:** Side-by-side preview comparing existing AWE SEO, Yoast SEO, Rank Math, or AIOSEO values (template tags resolved automatically) against proposed updates, with inline editing for titles, descriptions, and image alts plus individual Approve/Skip checkboxes.
- **On-Demand Deep Site Audit (Duplicates, Orphans & WooCommerce):** Fast prepared `$wpdb` duplicate SEO title detection across up to 2,000 published posts/products, potential orphan page checks across post content, Elementor templates, and navigation menus, plus informational exact category-vs-product title overlap warnings on WooCommerce stores (zero fake cannibalization scores).
- **WooCommerce Variant-Aware Alt Context:** When WooCommerce is active, automatically attaches variation attributes (color, size, material) to `product_variation` thumbnails inside the AI scan prompt.
- **Pre-Batch Snapshot & 1-Click Rollback Log:** Automatically stores a non-autoloaded snapshot of previous settings, post meta, and image alt/decorative flags before every bulk apply (last 5 batches), letting you restore any batch in 1 click without leaving orphaned meta rows behind.
- **Accessibility-Safe Decorative Image Skip & Inline Alt Editing:** Preserves empty `alt=""` on images marked with `role="presentation"`, `role="none"`, `aria-hidden="true"`, `data-decorative`, decorative classes, or `_awe_seo_decorative` meta, excludes them from alt-coverage penalties, and lets you edit proposed image alt text or toggle decorative mode right inside the preview table.
- **Auto Site Logo / Favicon Fallbacks & Safe Uninstall Retention:** Automatically uses your HTTPS WordPress Site Logo or 512px Favicon as fallback `og:image` and Schema Logo, and preserves all SEO metadata safely across deactivate/delete/reinstall cycles unless explicitly opted in.
- **Auto Image `alt` & Smart Description Fallbacks:** Automatically sets readable `alt` text on new uploads, fills empty informative `<img alt="">` attributes on singular content, and derives safe custom-field fallbacks when post editors are empty.
- **Per-Post / CPT Meta Box + Live Google SERP Preview:** Override title, description (with clean 155-character shortcode-stripped auto-excerpt fallback), canonical URL, OG image, and `noindex`/`nofollow`.
- **Open Graph & Twitter Cards:** Clean social previews for Google, LinkedIn, Facebook, X, and WhatsApp.
- **Validated JSON-LD `@graph` Schema:** Emits `Organization` or `Person`, `WebSite` (`SearchAction`), `WebPage`, `BlogPosting` (on posts), and `BreadcrumbList`, safely escaped against `</script>` injection.
- **301/302 Redirect Manager + Attachment Redirect:** Preserves link equity and prevents thin attachment 404/indexing bloat, with strict anti-loop and URL validation.
- **Auto-Conflict Guard:** Detects Yoast SEO, Rank Math, AIOSEO, SEOPress, Slim SEO, and The SEO Framework automatically and pauses duplicate `<head>`/`Schema`/`Sitemap` output if another SEO plugin is active.

---

## AI Agent Skill (`awe-seo-strategist`)

AWE SEO ships with an official, open-standard AI Agent Skill (`SKILL.md`) located in [`agent-skill/awe-seo-strategist/`](agent-skill/awe-seo-strategist/) and published live on **[Agensi Marketplace](https://www.agensi.io/skills/awe-seo-strategist-wordpress-1-click-bulk-seo-url-auditor)** for **Claude Code, Cursor, Codex, Antigravity, and Agensi**. It supports **two workflows** out of the box:

1. **Mode 1: WordPress + AWE SEO Plugin (1-Click Bulk Auto-SEO):** Turn your WordPress site scan into validated, non-duplicate SEO metadata and apply everything in 1 click.
2. **Mode 2: Any Website URL (Plugin-Free Audit):** Pass any live URL directly to your AI agent for an 8-point technical SEO audit and ready-to-use metadata fixes.

### Visual Workflow

```mermaid
flowchart TD
    Start["Install awe-seo-strategist Skill in Your AI Agent"] --> Choice{"Choose Workflow Mode"}

    Choice -->|"Mode 1: WordPress + AWE SEO"| WP1["1. WP Admin: Settings -> AWE SEO -> AI Auto-SEO"]
    WP1 --> WP2["2. Click Scan Site & Generate AI Prompt"]
    WP2 --> WP3["3. Copy Audit Prompt + Site JSON"]
    WP3 --> WP4["4. Mention /awe-seo-strategist in Agent & Paste Prompt"]
    WP4 --> WP5["5. Agent Analyzes Pages, CPTs, Images (+ Optional Live SERP Data)"]
    WP5 --> WP6["6. Agent Returns Strict Bulk Apply JSON"]
    WP6 --> WP7["7. Paste JSON in WP Admin -> Preview Changes -> Apply All"]
    WP7 --> Done1["Full WordPress Site SEO Updated in 1 Click"]

    Choice -->|"Mode 2: Any Website URL"| URL1["1. Mention /awe-seo-strategist + Target Website URL"]
    URL1 --> URL2["2. Agent Audits Meta, H1, Schema, OG, Crawlability & Sitemap"]
    URL2 --> Done2["Prioritized Technical Audit Report + Copy-Paste Meta Tags"]
```

### How to Use Step-by-Step

#### 1. Add the Skill to Your AI Agent
- **Agensi Marketplace (Fastest):** Install directly from [AWE SEO Strategist on Agensi](https://www.agensi.io/skills/awe-seo-strategist-wordpress-1-click-bulk-seo-url-auditor) to combine it with optional live keyword/SERP tools (such as DataForSEO or Google Search).
- **Claude Code / Cursor / Codex / Antigravity:** Copy the [`agent-skill/awe-seo-strategist/`](agent-skill/awe-seo-strategist/) folder into your agent's skills directory (for example `.claude/skills/awe-seo-strategist/` or global skills folder).

#### 2. Run Mode 1: WordPress 1-Click Auto-SEO (Recommended)

| Step | Where | Action |
|---|---|---|
| **1** | **WordPress Admin** | Install & activate **AWE SEO**, then open **Settings -> AWE SEO -> AI Auto-SEO**. |
| **2** | **WordPress Admin** | Choose **Missing / Empty SEO Only** (or **All Published**) and click **Scan Site & Generate AI Prompt**. |
| **3** | **WordPress Admin** | Click **Copy Prompt** to copy the compact Audit JSON containing your site info, posts/CPTs, and images. |
| **4** | **Your AI Agent** | Invoke `/awe-seo-strategist` (or mention the **AWE SEO Strategist** skill) and paste the copied prompt. |
| **5** | **Your AI Agent** | The agent generates non-duplicate `50-60` char titles, `130-155` char descriptions, verified Schema `sameAs`, and `5-14` word image `alt` texts in strict JSON format. |
| **6** | **WordPress Admin** | Paste the returned JSON into **Step 2**, click **Preview Changes**, verify the diff, and click **Apply All Changes**. |

> **Why Mode 1 works even on strict/free hosts:** Because AWE SEO exports your Site Audit JSON directly from WordPress, anti-bot or Cloudflare challenges never block the agent from reading your pages, CPTs, or JetEngine content.
>
> **Built-in Quality Guard:** The skill ships with a zero-dependency validator (`scripts/validate_awe_seo_json.py`) that verifies JSON byte limits, exact ID matching, zero duplicate titles, `50-60` / `130-155` char bounds, and descriptive `alt` text before output, plus dedicated SERP/Keyword and WordPress/Elementor SEO playbooks.

#### 3. Run Mode 2: Audit Any Live Website URL (No Plugin Needed)
Simply invoke the skill in your AI agent with any public URL:

```text
Use awe-seo-strategist to run a full technical SEO audit on https://example.com
```

The agent inspects live meta tags, `<h1>` structure, canonical/robots rules, Open Graph & Twitter Cards, JSON-LD Schema, uncrawlable links (`#`, empty `href`), image `alt` coverage, and XML sitemap hygiene, then outputs a prioritized fix checklist plus ready-to-use metadata.

---

## Architecture

```text
awe-seo/
├── awe-seo.php                      # Bootstrap, constants, activation defaults & conflict guard
├── uninstall.php                    # Safe data-retention uninstall handler
├── readme.txt                       # WordPress.org formatted readme
├── CHANGELOG.md                     # Release history
├── LICENSE                          # GNU GPLv2+
├── includes/
│   ├── class-settings.php           # Settings API, strict sanitization & 6-tab full-width admin UI
│   ├── class-meta-box.php           # Post/CPT SERP preview meta box & admin SEO column
│   ├── class-ai-assistant.php       # Zero-API-Key AI scan, prompt generator & bulk JSON apply
│   ├── class-importer.php           # Safe 1-click Yoast, Rank Math & AIOSEO metadata importer
│   ├── class-frontend.php           # <head> meta, auto image alt, canonical, wp_robots, OG & Twitter cards
│   ├── class-schema.php             # Schema.org JSON-LD @graph builder
│   ├── class-sitemap.php            # Core wp-sitemap.xml CPT/noindex/user filters & virtual robots.txt
│   └── class-redirects.php          # Safe 301/302 redirect engine & attachment redirects
├── assets/
│   ├── admin.css                    # Full-width modern admin UI styles only (0 KB frontend)
│   └── admin.js                     # Live SERP counter, Live DOM Audit, Importer & AI Auto-SEO UI
└── agent-skill/
    └── awe-seo-strategist/          # Official AI Agent Skill (Claude Code, Cursor, Codex, Agensi)
        ├── SKILL.md                 # Dual-mode SEO workflow (WordPress Bulk JSON + Live URL Audit)
        ├── scripts/
        │   └── validate_awe_seo_json.py   # Zero-dependency JSON schema & SEO bounds validator
        └── references/
            ├── awe-seo-json-schema.md     # Exact AWE SEO input/output JSON contract & parser caps
            ├── serp-keyword-playbook.md   # Optional DataForSEO/SERP cost-gated research workflow
            └── wordpress-seo-checklist.md # Real-world H1, link crawlability, aria-label & sitemap fixes
```

---

## Author & License

- **Author:** Abu Abdullah Akash ([Portfolio](https://akashwpdev.rf.gd/) · [GitHub](https://github.com/abuabdullahakash) · [LinkedIn](https://www.linkedin.com/in/akash-wpexpert) · [Agensi Creator Profile](https://www.agensi.io/creators/abu-abdullah-akash))
- **License:** [GPLv2 or later](LICENSE)
