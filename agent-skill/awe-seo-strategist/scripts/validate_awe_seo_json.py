#!/usr/bin/env python3
"""Zero-dependency validator for AWE SEO Bulk Apply JSON payloads."""

import argparse
import json
import re
import sys
from urllib.parse import urlparse

MAX_JSON_BYTES = 524288
MAX_ITEMS = 300
MAX_TITLE_HARD = 100
MAX_DESC_HARD = 220
MAX_ALT_HARD = 180

BAD_ALT_PREFIX_RE = re.compile(r"^\s*(?:image|picture|photo)\s+of\b", re.IGNORECASE)
RAW_FILENAME_RE = re.compile(
    r"^(?:img|dsc|pxl|screenshot|cropped)[_-]?[\w-]*$"
    r"|\b(?:img|dsc|pxl|screenshot|cropped)[_-]+\d[\w-]*\b"
    r"|\b[\w-]+\.(?:jpe?g|png|webp|gif|svg|avif)\b",
    re.IGNORECASE,
)
AUDIT_MARKER_RE = re.compile(r"SITE\s+AUDIT\s+JSON\s*:\s*", re.IGNORECASE)


def is_positive_int(value):
    return isinstance(value, int) and not isinstance(value, bool) and value > 0


def is_valid_http_url(url):
    if not isinstance(url, str):
        return False
    parsed = urlparse(url.strip())
    return parsed.scheme in ("http", "https") and bool(parsed.netloc)


def load_json_input(path, allow_prompt_wrapper=False):
    if path == "-":
        raw_text = sys.stdin.read()
        raw_bytes = raw_text.encode("utf-8")
    else:
        with open(path, "rb") as fh:
            raw_bytes = fh.read()
        raw_text = raw_bytes.decode("utf-8")

    byte_len = len(raw_bytes)
    stripped = raw_text.strip()

    if allow_prompt_wrapper and not stripped.startswith("{"):
        marker = AUDIT_MARKER_RE.search(stripped)
        if marker:
            stripped = stripped[marker.end():].strip()

    if stripped.startswith("```"):
        stripped = re.sub(r"^\s*```(?:json)?\s*", "", stripped, flags=re.IGNORECASE)
        stripped = re.sub(r"\s*```\s*$", "", stripped).strip()

    if allow_prompt_wrapper and not stripped.startswith("{"):
        first_brace = stripped.find("{")
        last_brace = stripped.rfind("}")
        if first_brace != -1 and last_brace > first_brace:
            stripped = stripped[first_brace : last_brace + 1]

    return json.loads(stripped), byte_len


def normalize_social_list(raw_profiles):
    if isinstance(raw_profiles, str):
        return [line.strip() for line in re.split(r"[\r\n]+", raw_profiles) if line.strip()]
    if isinstance(raw_profiles, list):
        return [str(item).strip() for item in raw_profiles if str(item).strip()]
    return []


def validate_site_settings(ss, audit, errors, warnings):
    if not isinstance(ss, dict):
        errors.append("site_settings must be a JSON object.")
        return

    home_title = ss.get("home_title")
    if home_title is not None:
        if not isinstance(home_title, str) or not home_title.strip():
            errors.append("site_settings.home_title must be a non-empty string.")
        else:
            ht_len = len(home_title.strip())
            if ht_len > MAX_TITLE_HARD:
                errors.append(f"site_settings.home_title exceeds hard cap of {MAX_TITLE_HARD} chars ({ht_len}).")
            elif ht_len < 50 or ht_len > 60:
                warnings.append(f"site_settings.home_title length is {ht_len} chars (target 50-60).")

    home_desc = ss.get("home_description")
    if home_desc is not None:
        if not isinstance(home_desc, str) or not home_desc.strip():
            errors.append("site_settings.home_description must be a non-empty string.")
        else:
            hd_len = len(home_desc.strip())
            if hd_len > MAX_DESC_HARD:
                errors.append(f"site_settings.home_description exceeds hard cap of {MAX_DESC_HARD} chars ({hd_len}).")
            elif hd_len < 130 or hd_len > 155:
                warnings.append(f"site_settings.home_description length is {hd_len} chars (target 130-155).")

    if "schema_type" in ss:
        st = ss.get("schema_type")
        if not isinstance(st, str) or st.strip().lower() not in ("person", "organization"):
            errors.append('site_settings.schema_type must be "person" or "organization".')

    if "schema_name" in ss:
        sn = ss.get("schema_name")
        if not isinstance(sn, str) or not sn.strip():
            errors.append("site_settings.schema_name must be a non-empty string.")
        elif len(sn.strip()) > MAX_TITLE_HARD:
            errors.append(f"site_settings.schema_name exceeds hard cap of {MAX_TITLE_HARD} chars.")

    if "social_profiles" in ss:
        profiles = ss.get("social_profiles")
        if not isinstance(profiles, list):
            errors.append("site_settings.social_profiles must be a JSON array.")
        else:
            seen_urls = set()
            verified_pool = set()
            if isinstance(audit, dict) and isinstance(audit.get("site"), dict):
                site_info = audit["site"]
                verified_pool.update(normalize_social_list(site_info.get("detected_social_links", [])))
                verified_pool.update(normalize_social_list(site_info.get("current_social_profiles", [])))

            for idx, raw_url in enumerate(profiles):
                if not is_valid_http_url(raw_url):
                    errors.append(f"site_settings.social_profiles[{idx}] is not a valid http/https URL: {raw_url!r}")
                    continue
                clean_url = raw_url.strip()
                norm_key = clean_url.lower()
                if norm_key in seen_urls:
                    errors.append(f"Duplicate URL in site_settings.social_profiles: {clean_url}")
                seen_urls.add(norm_key)
                if audit is not None and verified_pool and clean_url not in verified_pool:
                    warnings.append(
                        f"site_settings.social_profiles URL not found in audit JSON: {clean_url}"
                    )


def validate_posts(posts, audit, errors, warnings):
    if not isinstance(posts, list):
        errors.append("posts must be a JSON array.")
        return

    if len(posts) > MAX_ITEMS:
        errors.append(f"posts contains {len(posts)} items, exceeding the {MAX_ITEMS} item limit.")

    seen_ids = set()
    seen_titles = {}
    audit_post_ids = None
    if isinstance(audit, dict) and isinstance(audit.get("posts"), list):
        audit_post_ids = {p["id"] for p in audit["posts"] if isinstance(p, dict) and is_positive_int(p.get("id"))}

    for idx, row in enumerate(posts):
        if not isinstance(row, dict):
            errors.append(f"posts[{idx}] must be a JSON object.")
            continue

        pid = row.get("id")
        if not is_positive_int(pid):
            errors.append(f"posts[{idx}].id must be a positive integer (got {pid!r}).")
            continue

        if pid in seen_ids:
            errors.append(f"Duplicate post id {pid} in posts.")
        seen_ids.add(pid)

        if audit_post_ids is not None and pid not in audit_post_ids:
            errors.append(f"posts[{idx}].id ({pid}) does not exist in audit posts.")

        title = row.get("seo_title")
        if not isinstance(title, str) or not title.strip():
            errors.append(f"posts[{idx}] (id={pid}) is missing a non-empty seo_title.")
        else:
            clean_title = title.strip()
            t_len = len(clean_title)
            if t_len > MAX_TITLE_HARD:
                errors.append(f"posts[{idx}] (id={pid}) seo_title exceeds {MAX_TITLE_HARD} chars ({t_len}).")
            elif t_len < 50 or t_len > 60:
                warnings.append(f"posts[{idx}] (id={pid}) seo_title length is {t_len} chars (target 50-60).")

            title_key = clean_title.lower()
            if title_key in seen_titles:
                errors.append(
                    f"Duplicate seo_title between id={seen_titles[title_key]} and id={pid}: {clean_title!r}"
                )
            else:
                seen_titles[title_key] = pid

        desc = row.get("seo_description")
        if not isinstance(desc, str) or not desc.strip():
            errors.append(f"posts[{idx}] (id={pid}) is missing a non-empty seo_description.")
        else:
            clean_desc = desc.strip()
            d_len = len(clean_desc)
            if d_len > MAX_DESC_HARD:
                errors.append(f"posts[{idx}] (id={pid}) seo_description exceeds {MAX_DESC_HARD} chars ({d_len}).")
            elif d_len < 130 or d_len > 155:
                warnings.append(f"posts[{idx}] (id={pid}) seo_description length is {d_len} chars (target 130-155).")

    if audit_post_ids is not None:
        missing_ids = sorted(audit_post_ids - seen_ids)
        if missing_ids:
            warnings.append(f"Audit post IDs missing from output posts: {missing_ids}")


def validate_images(images, audit, errors, warnings):
    if not isinstance(images, list):
        errors.append("images must be a JSON array.")
        return

    if len(images) > MAX_ITEMS:
        errors.append(f"images contains {len(images)} items, exceeding the {MAX_ITEMS} item limit.")

    seen_ids = set()
    audit_image_ids = None
    if isinstance(audit, dict) and isinstance(audit.get("images"), list):
        audit_image_ids = {i["id"] for i in audit["images"] if isinstance(i, dict) and is_positive_int(i.get("id"))}

    for idx, row in enumerate(images):
        if not isinstance(row, dict):
            errors.append(f"images[{idx}] must be a JSON object.")
            continue

        iid = row.get("id")
        if not is_positive_int(iid):
            errors.append(f"images[{idx}].id must be a positive integer (got {iid!r}).")
            continue

        if iid in seen_ids:
            errors.append(f"Duplicate image id {iid} in images.")
        seen_ids.add(iid)

        if audit_image_ids is not None and iid not in audit_image_ids:
            errors.append(f"images[{idx}].id ({iid}) does not exist in audit images.")

        decorative = row.get("decorative", False)
        if "decorative" in row and not isinstance(decorative, bool):
            errors.append(f"images[{idx}] (id={iid}) decorative must be a boolean (true/false).")
            continue

        alt = row.get("alt_text")
        if decorative is True:
            if alt is not None and not isinstance(alt, str):
                errors.append(f"images[{idx}] (id={iid}) alt_text must be a string.")
            elif isinstance(alt, str) and alt.strip():
                warnings.append(
                    f'images[{idx}] (id={iid}) is marked decorative=true so alt_text should be empty "".'
                )
            continue

        if not isinstance(alt, str) or not alt.strip():
            errors.append(f"images[{idx}] (id={iid}) is missing a non-empty alt_text.")
            continue

        clean_alt = alt.strip()
        if len(clean_alt) > MAX_ALT_HARD:
            errors.append(f"images[{idx}] (id={iid}) alt_text exceeds {MAX_ALT_HARD} chars ({len(clean_alt)}).")
        if BAD_ALT_PREFIX_RE.match(clean_alt):
            errors.append(f'images[{idx}] (id={iid}) alt_text must not start with "Image of" / "Picture of" / "Photo of".')
        if RAW_FILENAME_RE.search(clean_alt):
            errors.append(f"images[{idx}] (id={iid}) alt_text looks like a raw filename: {clean_alt!r}")

        word_count = len(clean_alt.split())
        if word_count < 5 or word_count > 14:
            warnings.append(f"images[{idx}] (id={iid}) alt_text has {word_count} words (target 5-14).")

    if audit_image_ids is not None:
        missing_ids = sorted(audit_image_ids - seen_ids)
        if missing_ids:
            warnings.append(f"Audit image IDs missing from output images: {missing_ids}")


def validate_payload(data, byte_len, audit=None):
    errors = []
    warnings = []

    if byte_len > MAX_JSON_BYTES:
        errors.append(f"Payload byte size ({byte_len}) exceeds 512 KB ({MAX_JSON_BYTES} bytes) limit.")

    if not isinstance(data, dict):
        errors.append("Top-level JSON value must be an object.")
        return errors, warnings

    has_site = isinstance(data.get("site_settings"), dict) and len(data["site_settings"]) > 0
    has_posts = isinstance(data.get("posts"), list) and len(data["posts"]) > 0
    has_images = isinstance(data.get("images"), list) and len(data["images"]) > 0

    if not (has_site or has_posts or has_images):
        errors.append('At least one non-empty "site_settings", "posts", or "images" section is required.')

    if "site_settings" in data and data["site_settings"] is not None:
        validate_site_settings(data["site_settings"], audit, errors, warnings)
    if "posts" in data and data["posts"] is not None:
        validate_posts(data["posts"], audit, errors, warnings)
    if "images" in data and data["images"] is not None:
        validate_images(data["images"], audit, errors, warnings)

    return errors, warnings


def main():
    parser = argparse.ArgumentParser(
        description="Validate AWE SEO Bulk Apply JSON against plugin schema and SEO bounds."
    )
    parser.add_argument("output_json", help="Path to generated AWE SEO JSON file (or '-' for stdin).")
    parser.add_argument("--audit", help="Optional path to input Site Audit JSON for ID/social verification.")
    parser.add_argument("--strict", action="store_true", help="Exit non-zero if any warnings are present.")
    parser.add_argument("--json", action="store_true", help="Emit validation report as JSON.")
    args = parser.parse_args()

    try:
        data, byte_len = load_json_input(args.output_json)
    except Exception as exc:
        if args.json:
            print(json.dumps({"valid": False, "errors": [f"Failed to load output JSON: {exc}"], "warnings": []}))
        else:
            print(f"ERROR: Failed to load output JSON: {exc}", file=sys.stderr)
        return 1

    audit = None
    if args.audit:
        try:
            audit, _ = load_json_input(args.audit, allow_prompt_wrapper=True)
        except Exception as exc:
            if args.json:
                print(json.dumps({"valid": False, "errors": [f"Failed to load audit JSON: {exc}"], "warnings": []}))
            else:
                print(f"ERROR: Failed to load audit JSON: {exc}", file=sys.stderr)
            return 1

    errors, warnings = validate_payload(data, byte_len, audit=audit)
    passed = (len(errors) == 0) and (not args.strict or len(warnings) == 0)

    if args.json:
        print(
            json.dumps(
                {
                    "valid": passed,
                    "byte_size": byte_len,
                    "error_count": len(errors),
                    "warning_count": len(warnings),
                    "errors": errors,
                    "warnings": warnings,
                },
                indent=2,
            )
        )
    else:
        status = "PASS" if passed else "FAIL"
        print(f"AWE SEO Validation: {status} ({byte_len} bytes, {len(errors)} errors, {len(warnings)} warnings)")
        for err in errors:
            print(f"  [ERROR] {err}")
        for warn in warnings:
            print(f"  [WARN]  {warn}")

    return 0 if passed else 1


if __name__ == "__main__":
    sys.exit(main())
