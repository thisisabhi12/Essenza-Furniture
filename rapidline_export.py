#!/usr/bin/env python3
"""Resumable Rapidline WooCommerce product and image exporter."""
from __future__ import annotations

import argparse
import csv
import getpass
import json
import os
import re
import sys
import time
from pathlib import Path
from urllib.parse import urljoin, urlparse

from bs4 import BeautifulSoup
from playwright.sync_api import TimeoutError as PlaywrightTimeoutError
from playwright.sync_api import sync_playwright

BASE = "https://rapidline.com.au"
OUT = Path(__file__).resolve().parent / "rapidline_export"
IMAGE_DIR = OUT / "images"
AUTH_FILE = Path(__file__).resolve().parent / "auth.json"
DELAY = (0.3, 0.6)
CSV_COLUMNS = ["Type", "SKU", "Name", "Published", "Visibility in catalog", "Short description", "Description", "In stock?", "Weight (kg)", "Length (cm)", "Width (cm)", "Height (cm)", "Regular price", "Categories", "Shipping class", "Images", "Attribute 1 name", "Attribute 1 value(s)", "Attribute 1 visible", "Attribute 1 global", "Parent"]


def pause():
    import random
    time.sleep(random.uniform(*DELAY))


def clean(s: str) -> str:
    return re.sub(r"\s+", " ", s or "").strip()


def canonical(url: str) -> str:
    p = urlparse(url)
    return f"{p.scheme}://{p.netloc}{p.path.rstrip('/')}/"


def slug(url: str) -> str:
    return urlparse(url).path.rstrip("/").split("/")[-1] or "product"


def login(page, user: str, password: str):
    page.goto(BASE + "/account/", wait_until="domcontentloaded", timeout=60000)
    pause()
    if page.locator("a[href*='customer-logout'], a[href*='logout']").count():
        return
    user_fields = ["input#username", "input[name='username']", "input[name='log']", "input[type='email']"]
    pass_fields = ["input#password", "input[name='password']", "input[name='pwd']", "input[type='password']"]
    uf = next((s for s in user_fields if page.locator(s).count()), None)
    pf = next((s for s in pass_fields if page.locator(s).count()), None)
    if not uf or not pf:
        raise RuntimeError("Could not find the account login form at /account/. Inspect the page and update login selectors.")
    page.locator(uf).first.fill(user)
    page.locator(pf).first.fill(password)
    submit = page.locator("button[name='login'], input[name='login'], button[type='submit']").first
    submit.click()
    try:
        page.wait_for_load_state("domcontentloaded", timeout=20000)
    except PlaywrightTimeoutError:
        pass
    if page.locator("input[type='password']").count() and not page.locator("a[href*='customer-logout'], a[href*='logout']").count():
        raise RuntimeError("Login did not complete. Check credentials or complete any challenge in the visible browser, then rerun.")
    page.context.storage_state(path=str(AUTH_FILE))


def get_soup(page, url: str) -> BeautifulSoup:
    for attempt in range(4):
        try:
            page.goto(url, wait_until="domcontentloaded", timeout=60000)
            page.wait_for_timeout(600)
            return BeautifulSoup(page.content(), "html.parser")
        except Exception:
            if attempt == 3:
                raise
            time.sleep(2 ** attempt)
    raise RuntimeError(url)


def discover_categories(soup: BeautifulSoup):
    found = {}
    for a in soup.select("a[href]"):
        href = canonical(urljoin(BASE, a.get("href", "")))
        path = urlparse(href).path.lower()
        label = clean(a.get_text(" ", strip=True))
        if urlparse(href).netloc.endswith("rapidline.com.au") and "/product-category/" in path and label:
            found[href] = label
    return found


def category_products(page, start_url: str):
    queue, seen_pages, products = [start_url], set(), {}
    while queue:
        url = canonical(queue.pop(0))
        if url in seen_pages:
            continue
        seen_pages.add(url)
        soup = get_soup(page, url)
        for a in soup.select("a[href]"):
            href = canonical(urljoin(BASE, a.get("href", "")))
            path = urlparse(href).path.lower()
            if urlparse(href).netloc.endswith("rapidline.com.au") and re.search(r"/product/[^/]+/?$", path):
                products[href] = None
            if urlparse(href).netloc.endswith("rapidline.com.au") and ("/page/" in path or "paged=" in a.get("href", "")) and "/product-category/" in path:
                queue.append(href)
        for a in soup.select("a.next, a.next.page-numbers, .woocommerce-pagination a[href]"):
            if a.get("href"):
                queue.append(urljoin(BASE, a["href"]))
        pause()
    return list(products)


def html_fragment(node) -> str:
    if not node:
        return ""
    for bad in node.select("script, style, button, .woocommerce-product-gallery, .related, .upsells"):
        bad.decompose()
    return "".join(str(x) for x in node.contents).strip()


def get_text(node) -> str:
    return clean(node.get_text(" ", strip=True)) if node else ""


def variation_records(soup: BeautifulSoup):
    variations = []
    for node in soup.select("form.variations_form"):
        raw = node.get("data-product_variations")
        if raw:
            try:
                vals = json.loads(raw)
                for v in vals:
                    attrs = {clean(k.replace("attribute_", "")).replace("pa_", "").replace("-", " "): clean(str(value)) for k, value in v.get("attributes", {}).items() if value}
                    variations.append({"sku": clean(v.get("sku", "")), "price": clean(str(v.get("display_price", ""))), "attributes": attrs, "image": (v.get("image") or {}).get("full_src", "")})
            except (TypeError, json.JSONDecodeError):
                pass
        if variations:
            break
    if not variations:
        attrs = {}
        for select in soup.select("form.variations_form select[name]"):
            vals = [clean(o.get_text(" ", strip=True)) for o in select.select("option") if o.get("value")]
            if vals:
                attrs[clean(select.get("aria-label") or select.get("name", "Option")).replace("attribute_", "").replace("pa_", "").replace("-", " ")] = vals
        if attrs:
            variations.append({"sku": "", "price": "", "attributes": attrs, "image": ""})
    return variations


def product_data(page, url, cat_path):
    soup = get_soup(page, url)
    title = get_text(soup.select_one("h1.product_title, h1.entry-title, h1"))
    sku = ""
    sku_node = soup.select_one(".sku")
    if sku_node:
        sku = get_text(sku_node)
    if not sku:
        txt = get_text(soup.select_one(".product_meta"))
        m = re.search(r"SKU\s*:?\s*([A-Za-z0-9][A-Za-z0-9._/-]*)", txt, re.I)
        if m: sku = m.group(1)
    short_node = soup.select_one(".woocommerce-product-details__short-description")
    desc_nodes = soup.select(".woocommerce-Tabs-panel, #tab-description, #tab-additional_information, .woocommerce-product-details__description")
    if not desc_nodes:
        desc_nodes = [soup.select_one(".product .summary")]
    chunks = []
    for node in desc_nodes:
        if not node:
            continue
        for a in node.select("a[href]"):
            if re.search(r"\.(pdf|dwg|dxf|zip|step|stp)(?:\?|$)", a.get("href", ""), re.I):
                a.decompose()
        chunk = html_fragment(node)
        if chunk and chunk not in chunks:
            chunks.append(chunk)
    description = "\n".join(chunks)
    # Specification text commonly includes labeled dimensions in mm and weight in kg.
    specs = get_text(soup.select_one(".product"))
    def measure(label, unit):
        m = re.search(rf"{label}\s*:\s*\(?\s*{unit}\s*\)?\s*([\d.,]+)", specs, re.I)
        if not m: return ""
        n = float(m.group(1).replace(",", ""))
        return str(round(n / 10, 2)) if unit.lower() == "mm" else str(n)
    dims = {"length_cm": measure("Length", "mm"), "width_cm": measure("Width", "mm"), "height_cm": measure("Height", "mm"), "weight_kg": measure("Weight", "kg")}
    price = get_text(soup.select_one(".summary .price .amount, .summary .price"))
    price_match = re.search(r"\d+(?:[,.]\d{1,2})?", price.replace(",", ""))
    price = price_match.group(0) if price_match else ""
    images, seen = [], set()
    for im in soup.select(".woocommerce-product-gallery img, .woocommerce-product-gallery a[href], img.wp-post-image"):
        src = im.get("data-large_image") or im.get("data-src") or im.get("src") or im.get("href")
        if not src: continue
        src = urljoin(BASE, src)
        if re.search(r"\.(pdf|svg|gif)(?:\?|$)", src, re.I): continue
        src = re.sub(r"-\d+x\d+(?=\.(?:jpe?g|png|webp))", "", src, flags=re.I)
        if src not in seen: images.append(src); seen.add(src)
    variation = variation_records(soup)
    cats = [get_text(x) for x in soup.select(".product_meta .posted_in a") if get_text(x)]
    maincat = next((c for c in cats if c.lower() not in ("products", "uncategorized")), cat_path[0] if cat_path else "")
    subcat = next((c for c in cats if c != maincat), cat_path[-1] if len(cat_path)>1 else "")
    return {"sku": sku, "name": title, "canonical_url": canonical(url), "category": maincat, "subcategory": subcat, "category_path": ["Office Furniture"] + [x for x in (maincat, subcat) if x], "short_description": html_fragment(short_node), "description": description, "dimensions_weight": dims, "variations": variation, "price": price, "images": images, "local_images": []}


def download_images(context, record):
    IMAGE_DIR.mkdir(parents=True, exist_ok=True)
    key = re.sub(r"[^A-Za-z0-9._-]+", "_", record["sku"] or slug(record["canonical_url"])).strip("._") or "product"
    local = []
    urls = list(record["images"])
    urls += [v.get("image") for v in record["variations"] if v.get("image")]
    seen = set()
    for src in urls:
        if src in seen: continue
        seen.add(src)
        ext = Path(urlparse(src).path).suffix.lower()
        if ext not in (".jpg", ".jpeg", ".png", ".webp"): continue
        name = f"{key}_{len(local)+1}{ext}"
        dest = IMAGE_DIR / name
        if not dest.exists():
            for attempt in range(4):
                try:
                    resp = context.request.get(src, timeout=45000)
                    if resp.ok and resp.headers.get("content-type", "").lower().startswith("image/"):
                        dest.write_bytes(resp.body()); break
                    raise RuntimeError(f"Image HTTP {resp.status}: {src}")
                except Exception:
                    if attempt == 3: break
                    time.sleep(2 ** attempt)
            pause()
        if dest.exists(): local.append(name)
    record["local_images"] = local


def save(records):
    OUT.mkdir(parents=True, exist_ok=True)
    (OUT / "products_data.json").write_text(json.dumps(records, ensure_ascii=False, indent=2), encoding="utf-8")
    bysku = {r["sku"]: r for r in records if r["sku"]}
    with (OUT / "woocommerce_products.csv").open("w", newline="", encoding="utf-8-sig") as f:
        w = csv.DictWriter(f, fieldnames=CSV_COLUMNS); w.writeheader()
        for r in records:
            variations = r["variations"]
            attr_name = next(iter(variations[0]["attributes"]), "") if variations else ""
            attr_values = sorted({v for x in variations for k, vs in x["attributes"].items() for v in ([vs] if isinstance(vs, str) else vs) if k == attr_name}) if attr_name else []
            cats = ["Office Furniture"]
            if r["category"]: cats.append("Office Furniture > " + r["category"])
            if r["category"] and r["subcategory"]: cats.append("Office Furniture > " + r["category"] + " > " + r["subcategory"])
            common = {"Published": 1, "Visibility in catalog": "visible", "Short description": r["short_description"], "Description": r["description"], "In stock?": 1, "Weight (kg)": r["dimensions_weight"]["weight_kg"], "Length (cm)": r["dimensions_weight"]["length_cm"], "Width (cm)": r["dimensions_weight"]["width_cm"], "Height (cm)": r["dimensions_weight"]["height_cm"], "Regular price": r["price"], "Categories": ", ".join(cats), "Shipping class": "rapidline-warehouse", "Images": ", ".join(r["local_images"]), "Attribute 1 name": attr_name, "Attribute 1 value(s)": ", ".join(attr_values), "Attribute 1 visible": 1 if attr_name else "", "Attribute 1 global": 0 if attr_name else ""}
            w.writerow({**common, "Type": "variable" if variations else "simple", "SKU": r["sku"], "Name": r["name"], "Parent": ""})
            for v in variations:
                if not v.get("sku") and not v.get("attributes"): continue
                w.writerow({**common, "Type": "variation", "SKU": v.get("sku", ""), "Name": r["name"], "Regular price": v.get("price") or r["price"], "Images": "", "Attribute 1 name": next(iter(v.get("attributes", {})), attr_name), "Attribute 1 value(s)": ", ".join(v.get("attributes", {}).values()) if isinstance(next(iter(v.get("attributes", {}).values()), ""), list) else next(iter(v.get("attributes", {}).values()), ""), "Parent": r["sku"]})


def main():
    ap = argparse.ArgumentParser()
    ap.add_argument("--limit", type=int, default=0, help="stop after this many unique products (for a focused check)")
    ap.add_argument("--category", default="", help="category label substring; defaults to all categories")
    ap.add_argument("--headed", action="store_true", help="show browser during normal crawl")
    args = ap.parse_args()
    user = os.getenv("RAPIDLINE_USER") or input("RAPIDLINE_USER: ").strip()
    password = os.getenv("RAPIDLINE_PASS") or getpass.getpass("RAPIDLINE_PASS: ")
    OUT.mkdir(parents=True, exist_ok=True)
    records, urls_by_sku = [], {}
    checkpoint = OUT / "products_data.json"
    if checkpoint.exists():
        try: records = json.loads(checkpoint.read_text(encoding="utf-8"))
        except Exception: records = []
        urls_by_sku = {r.get("sku"): r for r in records if r.get("sku")}
    had_saved_auth = AUTH_FILE.exists()
    with sync_playwright() as p:
        browser = p.chromium.launch(headless=False)
        context = browser.new_context(storage_state=str(AUTH_FILE) if AUTH_FILE.exists() else None, accept_downloads=False)
        page = context.new_page()
        login(page, user, password)
        if not had_saved_auth:
            input("Verify the authenticated Rapidline page in the visible browser, then press Enter here to start the crawl... ")
        root = get_soup(page, BASE + "/products/")
        cats = discover_categories(root)
        if args.category:
            cats = {u: n for u, n in cats.items() if args.category.lower() in n.lower()}
        all_urls = {}
        for cu, label in cats.items():
            print(f"Category: {label}", flush=True)
            try:
                for u in category_products(page, cu): all_urls.setdefault(u, label)
            except Exception as e:
                print(f"Category error {cu}: {e}", file=sys.stderr)
            if args.limit and len(all_urls) >= args.limit: break
        print(f"Discovered {len(all_urls)} unique product URLs", flush=True)
        seen_urls = {x.get("canonical_url") for x in records if x.get("canonical_url")}
        done = 0
        for url, label in all_urls.items():
            if args.limit and done >= args.limit: break
            if canonical(url) in seen_urls: continue
            try:
                r = product_data(page, url, [label])
                if r["canonical_url"] in seen_urls: continue
                if r["sku"] and r["sku"] in urls_by_sku: continue
                download_images(context, r)
                records.append(r)
                seen_urls.add(r["canonical_url"])
                if r["sku"]: urls_by_sku[r["sku"]] = r
                done += 1
                print(f"[{done}] {r['sku'] or '-'} {r['name']} ({len(r['local_images'])} images)", flush=True)
                if done % 5 == 0: save(records)
                pause()
            except Exception as e:
                print(f"Product error {url}: {e}", file=sys.stderr)
        save(records)
        context.storage_state(path=str(AUTH_FILE))
        browser.close()
    print(f"Exported {len(records)} products to {OUT}")

if __name__ == "__main__":
    main()
