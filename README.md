# AWE SEO

Zero-bloat technical SEO engine for WordPress — custom meta titles & descriptions, auto-excerpts, **Auto Image `alt` Fallback**, **Zero-API-Key AI Auto-SEO** bulk optimizer, Open Graph & Twitter Cards, valid JSON-LD `@graph` Schema, native XML Sitemap hygiene, and a hardened 301/302 Redirect Manager with **0 KB frontend CSS/JS overhead**.

[![Download Plugin ZIP](https://img.shields.io/badge/Download%20Plugin%20ZIP-v1.4.0%20(1--Click%20Install)-2563eb?style=for-the-badge&logo=wordpress&logoColor=white)](https://github.com/abuabdullahakash/awe-seo/releases/latest/download/awe-seo.zip)

[![CI](https://github.com/abuabdullahakash/awe-seo/actions/workflows/ci.yml/badge.svg)](https://github.com/abuabdullahakash/awe-seo/actions/workflows/ci.yml)
[![Release](https://img.shields.io/github/v/release/abuabdullahakash/awe-seo?label=release)](https://github.com/abuabdullahakash/awe-seo/releases/latest)
[![Downloads](https://img.shields.io/github/downloads/abuabdullahakash/awe-seo/total?label=downloads)](https://github.com/abuabdullahakash/awe-seo/releases)
![WordPress 5.8 - 7.2](https://img.shields.io/badge/WordPress-5.8%20--%207.2-21759b?logo=wordpress&logoColor=white)
![PHP 7.4 - 8.5](https://img.shields.io/badge/PHP-7.4%20--%208.5-777bb4?logo=php&logoColor=white)
![Frontend Assets 0 KB](https://img.shields.io/badge/Frontend%20CSS%2FJS-0%20KB-059669)
[![License: GPL v2+](https://img.shields.io/badge/License-GPLv2%2B-orange.svg)](LICENSE)

---

## Installation & Packages (100% Separate — Zero Bloat)

This repository maintains **two lightweight, independent packages** so WordPress sites never carry extra files:

| Package | Who Needs It | Size | How to Install |
|---|---|---|---|
| **1. AWE SEO WordPress Plugin** ([`awe-seo.zip`](https://github.com/abuabdullahakash/awe-seo/releases/latest/download/awe-seo.zip)) | Every WordPress site owner | `~52 KB` (`0 KB` frontend CSS/JS) | Download [`awe-seo.zip`](https://github.com/abuabdullahakash/awe-seo/releases/latest/download/awe-seo.zip) → **WordPress Admin → Plugins → Add New → Upload Plugin → Install Now → Activate**, then configure under **Settings → AWE SEO**. |
| **2. AWE SEO Strategist Skill** ([`agent-skill/awe-seo-strategist/`](agent-skill/awe-seo-strategist/)) | Optional — users of Claude Code, Cursor, Codex, Antigravity, or Agensi | `~12 KB` (runs in your AI agent only) | Copy `agent-skill/awe-seo-strategist/` into your local AI agent skills folder (or install from Agensi). Never loaded on your WordPress server. |

> **Clean Release Guarantee:** Both our automated GitHub Release builder and `.gitattributes` (`export-ignore`) exclude `/agent-skill` and `/.github` from WordPress plugin archives, keeping `awe-seo.zip` strictly pure PHP/admin assets.

---

## Why AWE SEO Exists

Most WordPress SEO plugins bundle heavy React dashboards, cron jobs, upsell banners, custom database tables, and arbitrary "traffic-light" keyword scores that slow down wp-admin without improving rankings. **AWE SEO** focuses strictly on the technical signals that actually move indexing, CTR, and rich snippet eligibility:

- **0 KB Frontend Payload:** Enqueues zero stylesheets or scripts on visitor-facing pages.
- **Live Technical SEO Score + Browser DOM Audit:** Verifies 10 real database/config signals (0-100) plus a browser-based Live Frontend DOM check for homepage `<h1>` count, uncrawlable `#`/empty links, accessible icon labels, and `/wp-sitemap-users-1.xml` exposure.
- **1-Click Migration (Yoast, Rank Math & AIOSEO):** Non-destructively scans and imports existing SEO Titles, Meta Descriptions, Canonical URLs, and Noindex flags into AWE SEO with automatic template-tag resolution.
- **Per-CPT XML Sitemap Control & Virtual `robots.txt`:** Exclude any Custom Post Type from `/wp-sitemap.xml` with 1 click and append custom `robots.txt` rules safely via WordPress filters (zero disk edits).
- **Zero-API-Key AI Auto-SEO Bulk Engine (Responsive 2-Column Workspace):** Scans real indexable Pages, Posts, CPTs, JetEngine text, social links, & Images (automatically excluding internal builder templates) on the left and applies `site_settings` + `posts` + `images` in 1 click while displaying Live Score + Changes Preview side-by-side on wide screens.
- **Auto Site Logo / Favicon Fallbacks & Safe Uninstall Retention:** Automatically uses your HTTPS WordPress Site Logo or 512px Favicon as fallback `og:image` and Schema Logo, and preserves all SEO metadata safely across deactivate/delete/reinstall cycles unless explicitly opted in.
- **Auto Image `alt` & Smart Description Fallbacks:** Automatically sets readable `alt` text on new uploads, fills empty `<img alt="">` attributes on singular content, and derives safe custom-field fallbacks when post editors are empty.
- **Per-Post / CPT Meta Box + Live Google SERP Preview:** Override title, description (with clean 155-character shortcode-stripped auto-excerpt fallback), canonical URL, OG image, and `noindex`/`nofollow`.
- **Open Graph & Twitter Cards:** Clean social previews for Google, LinkedIn, Facebook, X, and WhatsApp.
- **Validated JSON-LD `@graph` Schema:** Emits `Organization` or `Person`, `WebSite` (`SearchAction`), `WebPage`, `BlogPosting` (on posts), and `BreadcrumbList` — safe from `</script>` injection.
- **Native XML Sitemap Hygiene (`/wp-sitemap.xml`):** Automatically excludes `noindex` content and optionally hides author archives.
- **301/302 Redirect Manager + Attachment Redirect:** Preserves link equity and prevents thin attachment 404/indexing bloat, with strict anti-loop and URL validation.
- **Auto-Conflict Guard:** Detects Yoast SEO, Rank Math, AIOSEO, SEOPress, Slim SEO, and The SEO Framework automatically and pauses duplicate `<head>`/`Schema`/`Sitemap` output if another SEO plugin is active.

---

## AI Agent Skill (`awe-seo-strategist`)

AWE SEO ships with an official, open-standard AI Agent Skill (`SKILL.md`) located in [`agent-skill/awe-seo-strategist/`](agent-skill/awe-seo-strategist/) for **Claude Code, Cursor, Codex, Antigravity, and Agensi**. It supports **two workflows** out of the box:

1. **Mode 1 — WordPress + AWE SEO Plugin (1-Click Bulk Auto-SEO):** Turn your WordPress site scan into validated, non-duplicate SEO metadata and apply everything in 1 click.
2. **Mode 2 — Any Website URL (Plugin-Free Audit):** Pass any live URL directly to your AI agent for an 8-point technical SEO audit and ready-to-use metadata fixes.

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
- **Claude Code / Cursor / Codex / Antigravity:** Copy the [`agent-skill/awe-seo-strategist/`](agent-skill/awe-seo-strategist/) folder into your agent's skills directory (for example `.claude/skills/awe-seo-strategist/` or global skills folder).
- **Agensi Marketplace:** Install `awe-seo-strategist` directly in your agent environment to combine it with optional live keyword/SERP tools (such as DataForSEO or Google Search).

#### 2. Run Mode 1 — WordPress 1-Click Auto-SEO (Recommended)

| Step | Where | Action |
|---|---|---|
| **1** | **WordPress Admin** | Install & activate **AWE SEO**, then open **Settings → AWE SEO → AI Auto-SEO**. |
| **2** | **WordPress Admin** | Choose **Missing / Empty SEO Only** (or **All Published**) and click **Scan Site & Generate AI Prompt**. |
| **3** | **WordPress Admin** | Click **Copy Prompt** to copy the compact Audit JSON containing your site info, posts/CPTs, and images. |
| **4** | **Your AI Agent** | Invoke `/awe-seo-strategist` (or mention the **AWE SEO Strategist** skill) and paste the copied prompt. |
| **5** | **Your AI Agent** | The agent generates non-duplicate `50–60` char titles, `130–155` char descriptions, verified Schema `sameAs`, and `5–14` word image `alt` texts in strict JSON format. |
| **6** | **WordPress Admin** | Paste the returned JSON into **Step 2**, click **Preview Changes**, verify the diff, and click **Apply All Changes**. |

> **Why Mode 1 works even on strict/free hosts:** Because AWE SEO exports your Site Audit JSON directly from WordPress, anti-bot or Cloudflare challenges never block the agent from reading your pages, CPTs, or JetEngine content.
>
> **Built-in Quality Guard:** The skill ships with a zero-dependency validator (`scripts/validate_awe_seo_json.py`) that verifies JSON byte limits, exact ID matching, zero duplicate titles, `50–60` / `130–155` char bounds, and descriptive `alt` text before output, plus dedicated SERP/Keyword and WordPress/Elementor SEO playbooks.

#### 3. Run Mode 2 — Audit Any Live Website URL (No Plugin Needed)
Simply invoke the skill in your AI agent with any public URL:

```text
Use awe-seo-strategist to run a full technical SEO audit on https://example.com
```

The agent inspects live meta tags, `<h1>` structure, canonical/robots rules, Open Graph & Twitter Cards, JSON-LD Schema, uncrawlable links (`#`, empty `href`), image `alt` coverage, and XML sitemap hygiene — then outputs a prioritized fix checklist plus ready-to-use metadata.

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
│   ├── class-settings.php           # Settings API, strict sanitization & 6-tab modern admin UI
│   ├── class-meta-box.php           # Post/CPT SERP preview meta box & admin SEO column
│   ├── class-ai-assistant.php       # Zero-API-Key AI scan, prompt generator & bulk JSON apply
│   ├── class-importer.php           # Safe 1-click Yoast, Rank Math & AIOSEO metadata importer
│   ├── class-frontend.php           # <head> meta, auto image alt, canonical, wp_robots, OG & Twitter cards
│   ├── class-schema.php             # Schema.org JSON-LD @graph builder
│   ├── class-sitemap.php            # Core wp-sitemap.xml CPT/noindex/user filters & virtual robots.txt
│   └── class-redirects.php          # Safe 301/302 redirect engine & attachment redirects
├── assets/
│   ├── admin.css                    # Editor & Settings page styles only (admin-only)
│   └── admin.js                     # Live SERP counter, WP Media picker & redirect table UI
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

- **Author:** Abu Abdullah Akash ([Portfolio](https://akashwpdev.rf.gd/) · [GitHub](https://github.com/abuabdullahakash) · [LinkedIn](https://www.linkedin.com/in/akash-wpexpert))
- **License:** [GPLv2 or later](LICENSE)
