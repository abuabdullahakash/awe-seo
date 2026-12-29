# SERP & Keyword Enrichment Playbook

Use this playbook when optimizing either **Mode 1** (WordPress Audit JSON) or **Mode 2** (Live URL Audit) alongside external SEO tools (such as DataForSEO, Google Search, or competitor/backlink tools on Agensi or MCP).

## 1. Cost-Approval Gate (Mandatory Before Metered Tool Calls)

External SEO APIs (DataForSEO, Google SERP scrapers, backlink lookups) charge per call on the user's account.

Before invoking any metered SEO tool:
1. Check whether external SEO tools are actually connected in the current session.
2. State the exact minimal tool calls you plan to run (for example: *"I can run 2 Google SERP / keyword volume checks on your primary service and homepage keywords before writing the JSON. Proceed, or keep this offline/free?"*).
3. Wait for approval if the environment requires per-call confirmation, **or** proceed immediately with zero-cost offline optimization if the user declines or no metered tools exist.

Never block, fail, or stall waiting for paid APIs when the user prefers zero-cost execution.

## 2. High-Value Query Prioritization

When approved to spend API credits, keep calls lean:
- **Homepage & Core Service Pages First:** Research the 1-3 highest-intent commercial keywords (for example, `custom wordpress plugin developer`, `elementor ecommerce development`).
- **One Primary Keyword Family per URL:** Assign distinct search intent to each page so `Home`, `About`, `Services`, and CPT detail pages never compete for the same SERP query.
- **Skip Low-Value Utility Pages:** Do not spend keyword API credits on `Contact`, privacy policy, or individual media `alt` entries.

## 3. Turning SERP Data into High-CTR Titles & Descriptions

1. **Match Search Intent:** Inspect the top 3-5 ranking titles for the target query, noting whether Google rewards service-led, portfolio-led, or comparison-led framing.
2. **Front-Load Primary Keyword + Value:** Place the primary keyword in the first half of the `50-60` char `seo_title`, followed by a differentiator or brand (`| Brand Name`).
3. **Avoid Keyword Stuffing:** Write natural `130-155` char `seo_description` snippets featuring concrete proof already present in the Audit JSON (for example, feature specs, tech stack, location, or compliance status).
4. **Never Invent Metrics:** Only include numbers, metrics, or claims verified in the Audit JSON or live tool response.
