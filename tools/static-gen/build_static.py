#!/usr/bin/env python3
"""build_static.py — Generator situs statis SENTRA SAGARA KLIMA untuk GitHub Pages.
Semua halaman pre-render (SEO penuh), katalog & keranjang hidup via JS client-side."""
import json, os, re, shutil, sys
from datetime import datetime, timedelta, timezone
from collections import defaultdict

BASE_DIR = os.path.dirname(os.path.abspath(__file__))           # tools/static-gen
REPO_ROOT = os.path.abspath(os.path.join(BASE_DIR, "..", ".."))  # root repo
OUT = os.environ.get("SSK_OUT") or os.path.join(os.path.dirname(REPO_ROOT), "static-build")
sys.path.insert(0, BASE_DIR)
from staticgen import (BASE, PREFIX, SITE_NAME, TAGLINE, SITE_DESC, CS_CONTACTS, WA_MAIN, BRAND_HEX,
                       e, slugify, excerpt, md, norm_date, url, u, asset, wa_link, wa_quote,
                       breadcrumb_ld, product_ld, article_ld, org_ld, website_ld, faq_ld,
                       itemlist_ld, seo_head, stars, ASSET_VER)
from urllib.parse import quote as _urlquote

VER = ASSET_VER   # versi aset (cache-busting CSS/JS/logo untuk pengunjung lama)

SRC = REPO_ROOT
SEED = f"{SRC}/data/seed"
IMG = f"{SRC}/assets"

# Halaman programmatic legacy (Sprint 2/3-A) yang builder aslinya tidak lagi ada di repo.
# Di-deploy ulang dari checkout gh-pages sebelumnya (env SSK_LEGACY) supaya semua URL lama
# tetap hidup — lalu di-patch otomatis: tema tunggal terang, tombol tema dihapus, harga →
# WhatsApp, JSON-LD tanpa offers, sisa nama merek lama, dan aset berversi.
# ("feeds" tidak lagi disalin: feed Google Merchant lama memuat harga — bertentangan
# dengan kebijakan tanpa harga publik.)
LEGACY_DIRS = ["kota", "glosarium", "panduan", "refrigerant", "r", "kompatibilitas"]
# Refrigeran legacy: halaman merek r/<ref>/<merek>/ berasal dari checkout lama; halaman induk
# r/<ref>/ TIDAK pernah ada di gh-pages lama padahal sudah masuk sitemap (5 URL 404 sejak v3)
# → kini dibangun sungguhan oleh build_refrigerant_hub().
REFRIGERANTS = ("r22", "r32", "r134a", "r404a", "r410a")
REFRIGERANT_BRANDS = {
    "r134a": ("berkat-mandiri", "bitzer", "carlyle", "carrier", "copeland", "daikin", "danfoss",
              "frascold", "kulthorn-kirby", "mcquay", "refcomp", "tecumseh", "trane"),
    "r22": ("bitzer", "carlyle", "copeland", "danfoss", "mitsubishi-electric", "refcomp", "sanyo"),
    "r32": ("changhong", "daikin", "fujitsu-general", "gree", "highly", "lg", "midea", "mitsubishi",
            "panasonic", "samsung", "sharp"),
    "r404a": ("berkat-mandiri", "bitzer", "copeland", "daikin", "danfoss", "embraco", "frascold", "refcomp"),
    "r410a": ("berkat-mandiri", "copeland", "daikin", "danfoss", "gmcc", "gree", "hitachi", "mitsubishi",
              "panasonic", "samsung", "toshiba", "trane"),
}
# Nama kimia menurut penandaan ASHRAE (fakta umum, bukan klaim produk)
REFRIGERANT_CHEM = {"r22": "HCFC-22 (chlorodifluoromethane)", "r32": "HFC-32 (difluoromethane)",
                    "r134a": "HFC-134a (1,1,1,2-tetrafluoroethane)",
                    "r404a": "campuran HFC (R-125 / R-143a / R-134a)", "r410a": "campuran HFC (R-32 / R-125, 50/50)"}
LEGACY_SITEMAP_URLS = (
    ["kota/", "glosarium/", "panduan/", "refrigerant/", "kompatibilitas/"]
    + [f"kota/{p}/" for p in (
        "aceh", "bali", "banten", "bengkulu", "di-yogyakarta", "dki-jakarta", "gorontalo", "jambi",
        "jawa-barat", "jawa-tengah", "jawa-timur", "kalimantan-barat", "kalimantan-selatan",
        "kalimantan-tengah", "kalimantan-timur", "kalimantan-utara", "kepulauan-bangka-belitung",
        "kepulauan-riau", "lampung", "maluku", "maluku-utara", "nusa-tenggara-barat",
        "nusa-tenggara-timur", "papua", "papua-barat", "papua-barat-daya", "papua-pegunungan",
        "papua-selatan", "papua-tengah", "riau", "sulawesi-barat", "sulawesi-selatan",
        "sulawesi-tengah", "sulawesi-tenggara", "sulawesi-utara", "sumatera-barat",
        "sumatera-selatan", "sumatera-utara")]
    + [f"r/{g}/" for g in REFRIGERANTS]
    + [f"r/{g}/{b}/" for g, bs in REFRIGERANT_BRANDS.items() for b in bs]
)

def tid(v):
    """v3.0.0: field trilingual {id,en,zh} → string bahasa utama (id→en→zh)."""
    if isinstance(v, dict):
        return v.get("id") or v.get("en") or v.get("zh") or ""
    return v or ""

def load(name):
    """Muat seed + normalisasi format trilingual CMS v3 → format flat generator."""
    with open(f"{SEED}/{name}.json", encoding="utf-8") as f:
        data = json.load(f)
    if name == "products":
        for p in data:
            p["name"] = tid(p.get("name"))
            p["short_desc"] = tid(p.get("short"))
            p["description"] = tid(p.get("desc"))
            p["meta_title"] = p.get("meta_title") or ""
            p["meta_description"] = p.get("meta_description") or ""
            p["tiers"] = p.get("tiers") or []
    elif name in ("brands", "categories"):
        for x in data:
            x["name"] = tid(x.get("name"))
            x["description"] = tid(x.get("desc"))
    elif name == "articles":
        for a in data:
            a["title"] = tid(a.get("title"))
            a["excerpt"] = tid(a.get("excerpt"))
            a["content"] = tid(a.get("content"))
    elif name == "faqs":
        for q in data:
            q["question"] = tid(q.get("question") or q.get("q"))
            q["answer"] = tid(q.get("answer") or q.get("a"))
    elif name == "testimonials":
        # fix bug: konten trilingual {id,en,zh} sebelumnya tercetak sebagai repr dict
        for t in data:
            t["content"] = tid(t.get("content"))
            t["name"] = tid(t.get("name")); t["role"] = tid(t.get("role"))
    return data

def clean_tags(a):
    """Tag artikel yang ternyata slug (mengandung '-' / terlalu panjang) → 'Panduan'."""
    out = []
    for t in (a.get("tags") or "").split(","):
        t = t.strip()
        out.append(t if t and len(t) <= 24 and "-" not in t else "Panduan")
    return out or ["Panduan"]

products = load("products"); brands = load("brands"); categories = load("categories")
articles = load("articles"); testimonials = load("testimonials"); faqs = load("faqs")

for a in articles: a["published_at"] = norm_date(a.get("published_at"))
articles.sort(key=lambda a: a["published_at"], reverse=True)

def with_prefix(p):
    """GitHub Pages melayani situs di subpath — semua path gambar wajib ber-prefix."""
    if p and not str(p).startswith("http"):
        return PREFIX + str(p) if str(p).startswith("/") else PREFIX + "/" + str(p)
    return p

for p in products: p["images"] = [with_prefix(i) for i in p["images"]]
for c in categories: c["image"] = with_prefix(c.get("image"))
for b in brands: b["logo"] = with_prefix(b.get("logo"))
for a in articles: a["cover"] = with_prefix(a.get("cover"))
for p in products:
    p["_brand_name"] = p.get("brand", "")
    p["_brand_slug"] = slugify(p.get("brand", ""))
    p["_cat_slug"] = p.get("category", "")
    p["_cat_name"] = next((c["name"] for c in categories if c["slug"] == p.get("category")), "")
brands = [b for b in brands if any(p["_brand_slug"] == b["slug"] for p in products)]
brand_by_slug = {b["slug"]: b for b in brands}
# v3.0.0: seed trilingual menyimpan brand sebagai slug — resolusi ke nama display
for p in products:
    b = brand_by_slug.get(p["_brand_slug"])
    if b:
        p["_brand_name"] = b["name"]
cat_by_slug = {c["slug"]: c for c in categories}
articles_by_slug = {a["slug"]: a for a in articles}
product_slugs = {p["slug"] for p in products}

def fix_links(html):
    """Rewrite link internal bawaan konten lama ke struktur baru + prefix Pages."""
    def repl(m):
        href = m.group(1)
        if href.startswith(("http", "#", "mailto:", "tel:", "https://wa.me")): return m.group(0)
        path = href.split("#")[0]
        frag = "#" + href.split("#")[1] if "#" in href else ""
        parts = path.split("?"); p, q = parts[0], ("?" + parts[1] if len(parts) > 1 else "")
        p = p.rstrip("/")
        if p.startswith("/insights/"):
            slug = p.rsplit("/", 1)[-1]
            newp = (PREFIX + "/artikel/" + slug + "/") if slug in articles_by_slug else (PREFIX + "/artikel/")
        elif p.startswith("/produk/kategori/"):
            x = p.rsplit("/", 1)[-1]
            newp = (PREFIX + "/kategori/" + x + "/") if x in cat_by_slug else (PREFIX + "/katalog/?cat=" + x)
        elif p.startswith("/produk/"):
            slug = p.rsplit("/", 1)[-1]
            newp = (PREFIX + "/produk/" + slug + "/") if slug in product_slugs else (PREFIX + "/katalog/?q=" + slug)
        elif p.startswith(("/kategori/", "/merek/", "/k/")):
            newp = PREFIX + p + "/"
        elif p.lstrip("/") in ("ai-katalog", "quote", "compare", "admin", "faq", "kontak-kami"):
            newp = PREFIX + "/katalog/"
        elif p.startswith("/"):
            newp = PREFIX + p
        else:
            return m.group(0)
        return 'href="' + newp + q + frag + '"'
    return re.sub(r'href="([^"]*)"', repl, html)

def md2(text):
    return fix_links(md(text))
related_cache = None

def related(p, n=8):
    scored = []
    for c in products:
        if c["slug"] == p["slug"]: continue
        s = 0
        if c["_cat_slug"] == p["_cat_slug"]: s += 2
        if c["_brand_slug"] == p["_brand_slug"]: s += 2
        for k, v in p["specs"].items():
            if c["specs"].get(k) == v: s += 1
        if s: scored.append((s, c))
    scored.sort(key=lambda x: -x[0])
    return [c for _, c in scored[:n]]

def products_of(cat=None, brand=None):
    return [p for p in products
            if (cat is None or p["_cat_slug"] == cat) and (brand is None or p["_brand_slug"] == brand)]

# ---------------- Komponen UI ----------------

def nav_html():
    cats = categories[:4]
    items = "".join(f'<a href="{u("kategori/" + c["slug"])}">{e(c["name"])}</a>' for c in cats)
    return f'''<nav class="nav wrap" id="nav" aria-label="Navigasi utama">
    <a href="{u("katalog")}">Katalog</a><a href="{u("kalkulator")}">Kalkulator</a>{items}
    <a href="{u("artikel")}">Insights</a>
    <a href="{u("merek")}">Merek</a>
    <a href="{u("tentang")}">Tentang</a>
    <a href="{u("kontak")}" class="nav-cta">Konsultasi Gratis</a>
  </nav>'''

def wa_float():
    return (f'<a class="wa-float" href="{e(wa_link("Halo, saya mau konsultasi produk HVAC."))}" target="_blank" rel="noopener" aria-label="Chat WhatsApp">'
            '<svg viewBox="0 0 32 32" width="28" height="28" aria-hidden="true"><path fill="currentColor" d="M16 3C9.4 3 4 8.3 4 14.9c0 2.6.8 5 2.3 7L4.5 28l6.3-1.7c1.6.9 3.4 1.3 5.2 1.3 6.6 0 12-5.3 12-11.9S22.6 3 16 3zm6.9 16.6c-.3.8-1.5 1.5-2.1 1.6-.5.1-1.2.1-1.9-.1-.5-.1-1.1-.3-1.9-.7-3.3-1.4-5.4-4.8-5.6-5s-.8-1.1-.8-2.1.5-1.5.7-1.7c.2-.2.5-.3.6-.3h.5c.2 0 .4-.1.6.4s.7 1.7.8 1.8c0 .1.1.3 0 .4-.3.7-.7.9-.5 1.2.8 1.3 1.7 2 3.1 2.7.2.1.4.1.5-.1s.6-.7.8-.9c.2-.2.3-.2.5-.1l2.1 1c.2.1.4.2.4.3.1.1.1.6-.3 1.6z"/></svg>'
            '<span>Chat CS</span></a>')

def layout(*, title, desc, canonical, content, jsonlds=(), og_type="website", og_image=None, robots="index, follow", page_id=""):
    head = seo_head(title, desc, canonical, og_type=og_type, og_image=og_image, robots=robots, jsonlds=jsonlds)
    return f'''<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<script>document.documentElement.classList.add('js')</script>
{head}<link rel="manifest" href="{asset("manifest.json")}">
<link rel="stylesheet" href="{asset("assets/css/style.css")}?v={VER}">
<link rel="stylesheet" href="{asset("assets/css/v2.css")}?v={VER}">
</head>
<body data-page="{page_id}">
<div id="progressBar" class="progress-bar" aria-hidden="true"></div>
<div class="aurora" aria-hidden="true"><span class="a1"></span><span class="a2"></span><span class="a3"></span></div>
<a class="skip" href="#main">Langsung ke konten</a>
<div class="topbar" role="note">🚚 Pengiriman Seluruh Indonesia &nbsp;•&nbsp; ✅ Garansi Resmi &nbsp;•&nbsp; 💬 Penawaran via WhatsApp &nbsp;•&nbsp; 🏆 {len(products)} Produk HVAC Siap Kirim</div>
<header class="hdr">
  <div class="wrap hdr-in">
    <a class="logo" href="{u("")}" aria-label="Beranda {SITE_NAME}">
      <img src="{asset("assets/logo.svg")}?v={VER}" alt="Logo {SITE_NAME}" width="42" height="42">
      <span class="logo-txt">SENTRA <em>SAGARA</em> KLIMA</span>
    </a>
    <form class="search" action="{u("katalog")}" role="search" autocomplete="off" data-search>
      <svg class="ic" viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"><path fill="none" stroke="currentColor" stroke-width="2" d="M11 19a8 8 0 1 1 0-16 8 8 0 0 1 0 16zm10 2-4.35-4.35"/></svg>
      <input type="search" name="q" placeholder="Cari kompresor, spare part, refrigerant…" value="" aria-label="Cari produk" data-search-input>
      <button type="submit" aria-label="Cari">Cari</button>
      <div class="sugg" id="sugg" hidden></div>
    </form>
    <div class="hdr-act">
      <button class="icon-btn" id="paletteBtn" aria-label="Pencarian cepat (Ctrl+K)" title="Pencarian cepat — Ctrl+K"><b style="font-size:15px">⌘</b></button>
      <a class="icon-btn" href="{u("keranjang")}" aria-label="Daftar permintaan penawaran" title="Daftar permintaan penawaran">
        <svg class="ic" viewBox="0 0 24 24" width="20" height="20" aria-hidden="true"><path fill="none" stroke="currentColor" stroke-width="2" d="M6 6h15l-1.5 9h-12z M6 6 5 3H2m4 18a1 1 0 1 0 0-2 1 1 0 0 0 0 2zm12 0a1 1 0 1 0 0-2 1 1 0 0 0 0 2z"/></svg>
        <span class="badge" data-cart-badge></span>
      </a>
      <button class="icon-btn nav-toggle" aria-label="Buka menu" aria-expanded="false" aria-controls="nav">
        <svg class="ic" viewBox="0 0 24 24" width="20" height="20" aria-hidden="true"><path stroke="currentColor" stroke-width="2" d="M3 6h18M3 12h18M3 18h18"/></svg>
      </button>
    </div>
  </div>
  {nav_html()}
</header>
<main id="main">
{content}
</main>
<footer class="ftr">
  <div class="wrap ftr-in">
    <div class="ftr-col ftr-brand">
      <a class="logo" href="{u("")}"><img src="{asset("assets/logo.svg")}?v={VER}" alt="" width="36" height="36"><span class="logo-txt">SENTRA <em>SAGARA</em> KLIMA</span></a>
      <p>{e(TAGLINE)}. Produk original dengan garansi resmi, dikirim ke seluruh Indonesia.</p>
    </div>
    <div class="ftr-col"><h4>Kategori</h4><ul>
      {"".join(f'<li><a href="{u("kategori/" + c["slug"])}">{e(c["name"])}</a></li>' for c in categories[:7])}
    </ul></div>
    <div class="ftr-col"><h4>Perusahaan</h4><ul>
      <li><a href="{u("tentang")}">Tentang Kami</a></li><li><a href="{u("artikel")}">Insights &amp; Panduan</a></li>
      <li><a href="{u("kontak")}">Kontak &amp; Konsultasi</a></li><li><a href="{u("katalog?sort=popular")}">Produk Terlaris</a></li>
      <li><a href="{u("kalkulator")}">Kalkulator BTU/PK</a></li><li><a href="{u("bandingkan")}">Pembanding Produk</a></li>
      <li><a href="{u("merek")}">Merek A–Z</a></li><li><a href="{u("faq")}">Pusat FAQ</a></li>
    </ul></div>
    <div class="ftr-col"><h4>Hubungi Kami</h4><ul class="ftr-contact">
      {"".join(f'<li>💬 <a href="{e(wa_link("Halo, saya mau tanya produk.", c["wa"]))}" rel="noopener">WhatsApp {e(c["display"])}</a> — {e(c["name"])}</li>' for c in CS_CONTACTS)}
      <li>🚚 Kirim ke 38 provinsi</li>
    </ul>
    <p class="pay">Pembayaran dikonfirmasi CS saat pemesanan • Transfer bank • QRIS • COD</p>
    </div>
  </div>
  <div class="wrap ftr-legal">
    <span>© 2026 {SITE_NAME} — Semua hak dilindungi.</span>
    <span><a href="{url("sitemap.xml")}">Sitemap</a> · <a href="{url("feed.xml")}">RSS</a></span>
  </div>
</footer>
{wa_float()}
<div class="cmdk" id="cmdk" hidden role="dialog" aria-modal="true" aria-label="Pencarian cepat">
  <div class="cmdk-backdrop"></div>
  <div class="cmdk-panel">
    <div class="cmdk-head"><svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"><path fill="none" stroke="currentColor" stroke-width="2" d="M11 19a8 8 0 1 1 0-16 8 8 0 0 1 0 16zm10 2-4.35-4.35"/></svg><input id="cmdkInput" placeholder="Cari produk, merek, artikel, aksi…" autocomplete="off" aria-label="Ketik untuk mencari"><kbd>ESC</kbd></div>
    <div class="cmdk-list" id="cmdkList"></div>
    <div class="cmdk-foot"><span>↑↓ navigasi</span><span>↵ buka</span><span>Ctrl+K toggle</span></div>
  </div>
</div>
<div class="cmp-bar" id="cmpBar" hidden></div>
<div class="qv-modal" id="qvModal" hidden><div class="qv-backdrop"></div><div class="qv-panel"><button class="qv-close" aria-label="Tutup">✕</button><div id="qvBody"></div></div></div>
<div class="toast" id="toast" role="status" aria-live="polite"></div>
<script src="{asset("assets/js/static-app.js")}?v={VER}" defer></script>
<script src="{asset("assets/js/static-v2.js")}?v={VER}" defer></script>
</body>
</html>'''

def card(p):
    """Kartu produk v4.0 — tanpa angka harga; penawaran lewat WhatsApp."""
    flag = ""
    if p.get("badge"): flag = f'<span class="flag flag-hot">{e(p["badge"])}</span>'
    elif p.get("is_new"): flag = '<span class="flag flag-new">Baru</span>'
    return f'''<article class="card reveal">
  <a class="card-img" href="{u("produk/" + p["slug"])}" tabindex="-1" aria-hidden="true"><img src="{e(p["images"][0])}" alt="{e(p["name"])}" loading="lazy" width="400" height="300"></a>
  {flag}
  <div class="card-body">
    <span class="card-brand">{e(p["_brand_name"])}</span>
    <h3 class="card-name"><a href="{u("produk/" + p["slug"])}">{e(p["name"])}</a></h3>
    {stars(p.get("rating"))}
    <div class="card-price"><a class="price-wa" href="{e(wa_quote(p["name"]))}" target="_blank" rel="noopener">Harga via WhatsApp →</a></div>
    <button type="button" class="btn btn-ghost btn-sm card-add" data-add-cart data-id="{p["slug"]}" data-name="{e(p["name"])}" data-img="{e(p["images"][0])}">＋ Minta Penawaran</button>
  </div>
</article>'''


def grid(items, cls="grid grid-4"):
    return f'<div class="{cls}">{"".join(card(p) for p in items)}</div>'

def crumbs_nav(crumbs):
    n = len(crumbs); out = []
    for i, (label, href) in enumerate(crumbs, 1):
        if i < n and href: out.append(f'<a href="{e(href)}">{e(label)}</a><span>›</span>')
        else: out.append(f"<b>{e(label)}</b>")
    return f'<nav class="crumbs" aria-label="Breadcrumb">{"".join(out)}</nav>'

def page_head(title, crumbs, sub=""):
    return (f'<section class="page-head"><div class="wrap">{crumbs_nav(crumbs)}<h1>{e(title)}</h1>'
            + (f'<p class="page-sub">{e(sub)}</p>' if sub else "") + "</div></section>")

def art_card(a):
    tag = e(clean_tags(a)[0])
    dt = datetime.fromisoformat(a["published_at"]).strftime("%d %b %Y") if a.get("published_at") else ""
    cover = f'<img src="{e(a["cover"])}" alt="" loading="lazy" width="400" height="220">' if a.get("cover") else ""
    return f'''<a class="art-card reveal" href="{u("artikel/" + a["slug"])}">{cover}
  <span class="art-tag">{tag}</span><h3>{e(a["title"])}</h3>
  <p>{e(excerpt(a.get("excerpt") or a.get("content"), 120))}</p>
  <small>{dt} · {int(a.get("read_time") or 6)} menit baca</small></a>'''

# ================= PAGE BUILDERS =================

def build_home():
    featured = [p for p in products if p.get("featured")][:8]
    popular = sorted(products, key=lambda p: (p.get("sold") or 0, p.get("views") or 0), reverse=True)[:8]
    n_brands = len(brands)
    cats_html = "".join(
        f'<a class="cat-card reveal" href="{u("kategori/" + c["slug"])}">'
        + (f'<img src="{e(c["image"])}" alt="{e(c["name"])}" loading="lazy" width="120" height="120">' if c.get("image") else "")
        + f'<strong>{e(c["name"])}</strong><span>{len(products_of(c["slug"]))} produk</span></a>'
        for c in categories)
    mq = "".join(f'<a class="mq-item" href="{u("merek/" + b["slug"])}">'
                 + (f'<img src="{e(b["logo"])}" alt="{e(b["name"])}" loading="lazy" height="22">&nbsp;' if b.get("logo") else "")
                 + e(b["name"]) + "</a>" for b in brands)
    mq_full = mq + mq  # loop marquee 2×
    faq_html = "".join(f'<details class="faq-item reveal"><summary>{e(f["question"])}</summary><p>{e(f["answer"])}</p></details>' for f in faqs)
    tst_html = "".join(
        f'<figure class="tst reveal">{stars(t.get("rating"))}<blockquote>{e(excerpt(t["content"], 220))}</blockquote>'
        f'<figcaption><strong>{e(t["name"])}</strong><span>{e(t.get("role") or "Pelanggan")}</span></figcaption></figure>'
        for t in testimonials[:3])
    art_html = "".join(art_card(a) for a in articles[:3])
    content = f'''
<section class="hero"><div class="wrap hero-in">
  <div class="hero-copy">
    <span class="hero-badge reveal">❄️ Distributor HVAC Terpercaya — Garansi Resmi</span>
    <h1 class="reveal">Kompresor &amp; Sistem <span class="grad">Pendingin</span> Terlengkap Indonesia</h1>
    <p class="reveal">Kompresor AC, spare part, refrigerant, hingga chiller industri — {len(products)} produk dari {n_brands} merek dunia. Penawaran cepat via WhatsApp, stok siap kirim, dan konsultasi teknis gratis dari tim kami.</p>
    <div class="hero-cta reveal"><a class="btn btn-primary btn-lg" href="{u("katalog")}">Jelajahi Katalog</a><a class="btn btn-wa btn-lg" href="{e(wa_quote("kompresor AC / spare part HVAC yang saya butuhkan."))}" target="_blank" rel="noopener">💬 Minta Harga via WhatsApp</a></div>
    <p class="type-rot-wrap reveal">✨ <span id="typeRot"></span><span class="type-caret" aria-hidden="true"></span></p>
    <dl class="hero-stats reveal">
      <div><dt data-count="{len(products)}">0</dt><dd>Produk Aktif</dd></div>
      <div><dt data-count="{n_brands}">0</dt><dd>Merek Dunia</dd></div>
      <div><dt data-count="38">0</dt><dd>Provinsi Terjangkau</dd></div>
      <div><dt data-count="15">0</dt><dd>Tahun Pengalaman</dd></div>
    </dl>
  </div>
  <div class="hero-visual reveal" aria-hidden="true">
    <div class="orb orb-1"></div><div class="orb orb-2"></div>
    <div class="snow">❄</div><div class="snow s2">❅</div><div class="snow s3">❆</div>
    <div class="hero-card"><span class="hc-chip">BTU / PK / TR</span><span class="hc-chip hc-c2">R32 · R410A · R134a</span><span class="hc-chip hc-c3">Scroll · Rotary · Piston · Screw</span><span class="hc-chip hc-c4">-40°C s/d +15°C</span></div>
  </div>
</div></section>
<section class="sec"><div class="wrap"><header class="sec-head reveal"><h2>Pilih Kategori</h2><a class="sec-more" href="{u("katalog")}">Lihat semua →</a></header><div class="cat-grid">{cats_html}</div></div></section>
<section class="sec"><div class="wrap"><header class="sec-head reveal"><h2>Toolkit Super ⚡</h2><span class="sec-more">fitur unggulan kami</span></header><div class="tool-strip">
  <a class="tool-card reveal" href="{u("kalkulator")}"><span class="tc-ic">🧮</span><span><b>Kalkulator BTU/PK</b><span>Hitung kebutuhan AC ruanganmu</span></span></a>
  <a class="tool-card reveal" href="{u("bandingkan")}"><span class="tc-ic">⇄</span><span><b>Bandingkan 4 Produk</b><span>Spesifikasi berdampingan</span></span></a>
  <a class="tool-card reveal" href="{u("merek")}"><span class="tc-ic">🔖</span><span><b>Merek A–Z</b><span>{n_brands} merek dunia satu pintu</span></span></a>
  <a class="tool-card reveal" href="{u("faq")}"><span class="tc-ic">❓</span><span><b>Pusat FAQ</b><span>Jawaban cepat &amp; akurat</span></span></a>
</div></div></section>
<section class="sec sec-alt"><div class="wrap"><header class="sec-head reveal"><h2>Produk Unggulan</h2><a class="sec-more" href="{u("katalog")}">Semua →</a></header>{grid(featured)}</div></section>
<section class="marquee" aria-label="Merek yang kami sediakan"><div class="marquee-track">{mq_full}</div></section>
<section class="sec"><div class="wrap"><header class="sec-head reveal"><h2>Terlaris Minggu Ini 🔥</h2><a class="sec-more" href="{u("katalog")}">Semua →</a></header>{grid(popular)}</div></section>
<section class="sec"><div class="wrap"><div class="quote-band reveal">
  <div><h2>Harga Khusus Teknisi, Kontraktor &amp; Proyek</h2><p>Kirim daftar kebutuhan Anda — CS kami balas dengan penawaran resmi (grosir &amp; proyek) di jam kerja 08.00–17.00 WIB. Cepat, jujur, tanpa drama.</p></div>
  <a class="btn quote-band-btn" href="{e(wa_quote("Halo, saya mau minta penawaran harga teknisi/kontraktor."))}" target="_blank" rel="noopener">💬 Chat WhatsApp {e(CS_CONTACTS[0]["display"])}</a>
</div></div></section>
<section class="sec"><div class="wrap"><header class="sec-head reveal"><h2>Insights &amp; Panduan Teknis</h2><a class="sec-more" href="{u("artikel")}">Semua artikel →</a></header><div class="art-grid grid-3">{art_html}</div></div></section>
<section class="sec sec-alt"><div class="wrap"><header class="sec-head reveal"><h2>Kata Mereka</h2></header><div class="tst-grid grid-3">{tst_html}</div></div></section>
<section class="sec"><div class="wrap wrap-narrow"><header class="sec-head reveal"><h2>Pertanyaan Umum</h2></header><div class="faq">{faq_html}</div></div></section>'''
    html = layout(title=f"Kompresor AC, Spare Part & Refrigerant Terlengkap", desc=SITE_DESC,
                  canonical=BASE + "/", content=content,
                  jsonlds=[org_ld(), website_ld(), faq_ld(faqs[:6])], page_id="home")
    write("index.html", html)

def build_katalog():
    # Pre-render 24 produk pertama (SEO) + filter facet dihitung client-side (katalog.js)
    initial = "".join(card(p) for p in products[:24])
    content = page_head("Katalog Produk", [("Beranda", u("")), ("Katalog", None)],
                        f"{len(products)} produk — filter merek, kategori, dan spesifikasi teknis. Harga & stok via WhatsApp CS.") + f'''
<section class="sec"><div class="wrap catalog">
  <aside class="filters" id="filters" aria-label="Filter produk"><div class="dim" style="padding:10px">Memuat filter…</div></aside>
  <div class="catalog-main">
    <div class="cat-toolbar"><span class="count-pill" id="countPill">{len(products)} produk</span>
      <form class="sortform" data-sort-form><label>Urutkan
        <select id="sortSel"><option value="">Terbaru</option><option value="popular">Terlaris</option>
        <option value="name_asc">Nama A–Z</option><option value="name_desc">Nama Z–A</option>
        <option value="rating">Rating tertinggi</option></select></label></form></div>
    <div id="gridWrap" class="grid grid-3 catalog-grid">{initial}</div>
    <div id="emptyBox" class="empty" hidden><span class="empty-ic">❄️</span><h2>Belum ada produk yang cocok</h2><p>Coba longgarkan filter atau cari dengan kata kunci lain.</p><a class="btn btn-primary" href="{u("katalog")}">Reset pencarian</a></div>
    <nav class="pager" id="pager" hidden></nav>
  </div>
</div></section>'''
    html = layout(title="Katalog Produk — Kompresor, AC & Spare Part",
                  desc=f"Telusuri {len(products)} produk: kompresor AC, spare part, refrigerant, dan aksesoris. Filter merek, kategori, dan spesifikasi teknis — minta penawaran via WhatsApp.",
                  canonical=url("katalog"), content=content, jsonlds=[itemlist_ld("Katalog Produk", products)], page_id="katalog")
    write("katalog/index.html", html)

def build_category(c):
    items = products_of(c["slug"])
    content = page_head(c["name"], [("Beranda", u("")), ("Katalog", u("katalog")), (c["name"], None)],
                        c.get("description") or f"Koleksi {c['name'].lower()} lengkap dengan garansi resmi — penawaran via WhatsApp. {len(items)} produk tersedia.") + \
        f'<section class="sec"><div class="wrap">{grid(items, "grid grid-3 catalog-grid")}</div></section>'
    html = layout(title=f"{c['name']} — Kategori Produk",
                  desc=c.get("description") or f"Koleksi {c['name'].lower()} lengkap: {len(items)} produk dengan garansi resmi dan kirim ke seluruh Indonesia.",
                  canonical=url("kategori/" + c["slug"]), content=content,
                  jsonlds=[breadcrumb_ld([("Beranda", BASE + "/"), (c["name"], url("kategori/" + c["slug"]))]),
                           itemlist_ld("Kategori " + c["name"], items)], og_image=(c.get("image") or None))
    write(f"kategori/{c['slug']}/index.html", html)

def build_brand(b):
    items = products_of(brand=b["slug"])
    logo = f'<img src="{e(b["logo"])}" alt="Logo {e(b["name"])}" width="72" height="72">' if b.get("logo") else ""
    content = f'''<section class="page-head brand-hero"><div class="wrap brand-hero-in reveal">{logo}
  <div><h1>{e(b["name"])}</h1><p>{e(b.get("description") or f"Produk resmi {b['name']} — tersedia {len(items)} item dengan garansi resmi distributor.")}</p></div>
</div></section><section class="sec"><div class="wrap">{grid(items, "grid grid-3 catalog-grid")}</div></section>'''
    html = layout(title=f"Produk {b['name']}",
                  desc=b.get("description") or f"Produk resmi {b['name']} — {len(items)} item tersedia: kompresor, spare part, dan aksesoris dengan garansi resmi distributor.",
                  canonical=url("merek/" + b["slug"]), content=content,
                  jsonlds=[breadcrumb_ld([("Beranda", BASE + "/"), (b["name"], url("merek/" + b["slug"]))]),
                           itemlist_ld("Produk " + b["name"], items)],
                  og_image=(b.get("logo") or None))
    write(f"merek/{b['slug']}/index.html", html)

def build_landing(cat_slug, brand_slug, items):
    c, b = cat_by_slug[cat_slug], brand_by_slug[brand_slug]
    heading = f"{c['name']} {b['name']}"
    content = page_head(heading, [("Beranda", u("")), ("Katalog", u("katalog")), (c["name"], u("kategori/" + c["slug"])),
                                  (b["name"], u("merek/" + b["slug"]))],
                        f"{len(items)} produk — spesifikasi lengkap, penawaran grosir via WhatsApp, garansi resmi") + \
        f'<section class="sec"><div class="wrap">{grid(items, "grid grid-3 catalog-grid")}</div></section>'
    html = layout(title=f"{heading} — Spesifikasi Lengkap & Penawaran",
                  desc=f"Koleksi {heading.lower()} terlengkap: {len(items)} produk dengan spesifikasi teknis, penawaran grosir via WhatsApp, dan garansi resmi. Kirim ke seluruh Indonesia.",
                  canonical=url(f"k/{cat_slug}/{brand_slug}"), content=content,
                  jsonlds=[breadcrumb_ld([("Beranda", BASE + "/"), (c["name"], url("kategori/" + c["slug"])),
                                          (b["name"], url("merek/" + b["slug"]))]), itemlist_ld(heading, items)])
    write(f"k/{cat_slug}/{brand_slug}/index.html", html)

HUB_MAX = 48   # batas kartu produk per halaman hub refrigeran (halaman tetap ringan)

def build_refrigerant_hubs():
    """Halaman induk r/<ref>/ — tadinya 5 URL 404 di sitemap sejak v3 (tidak pernah dibangun).
   Isi: nama kimia (penandaan ASHRAE), tautan ke halaman merek r/<ref>/<merek>/ yang sudah ada,
   dan produk yang spesifikasinya mencantumkan refrigeran tsb (tanpa harga — via WhatsApp)."""
    def bname(sl):
        b = brand_by_slug.get(sl)
        return b["name"] if b else sl.replace("-", " ").title()
    for ref in REFRIGERANTS:
        code = ref.upper()
        pat = re.compile(r"R\s?-?\s?" + re.escape(ref[1:]) + r"(?![0-9])", re.I)
        items = [p for p in products if any(pat.search(str(v)) for k, v in (p.get("specs") or {}).items()
                                            if "refriger" in k.lower())]
        items.sort(key=lambda p: (-(p.get("sold") or 0), -(p.get("rating") or 0)))
        slugs = REFRIGERANT_BRANDS.get(ref, ())
        cards = ""
        for sl in slugs:
            logo = (brand_by_slug.get(sl) or {}).get("logo")
            cards += (f'<a class="cat-card reveal" href="{u(f"r/{ref}/{sl}/")}">'
                      + (f'<img src="{e(logo)}" alt="Logo {e(bname(sl))}" loading="lazy" width="76" height="76">' if logo else "")
                      + f'<strong>{e(bname(sl))}</strong><span>Kompresor &amp; unit {code}</span></a>')
        sub = (f"{REFRIGERANT_CHEM.get(ref, 'Refrigeran ' + code)}. {len(slugs)} merek dan {len(items)} produk "
               f"dengan spesifikasi {code} — penawaran cepat via WhatsApp, garansi resmi, kirim ke seluruh Indonesia.")
        shown = items[:HUB_MAX]
        more = (f'<p class="page-sub reveal" style="margin-top:10px">Menampilkan {len(shown)} dari {len(items)} produk '
                f'(urut terlaris). <a href="{u("katalog")}">Lihat katalog lengkap →</a></p>') if len(items) > HUB_MAX else ""
        content = page_head(f"Refrigeran {code} — Merek & Produk",
                            [("Beranda", u("")), ("Refrigerant", u("refrigerant")), (f"Refrigeran {code}", None)], sub) + \
            f'<section class="sec"><div class="wrap"><header class="sec-head reveal"><h2>Merek untuk {code}</h2><span class="sec-more">{len(slugs)} halaman merek</span></header><div class="cat-grid">{cards}</div></div></section>' + \
            f'<section class="sec sec-alt"><div class="wrap"><header class="sec-head reveal"><h2>Produk dengan Spesifikasi {code}</h2><a class="sec-more" href="{u("katalog")}">Semua →</a></header>{grid(shown, "grid grid-4")}{more}</div></section>' + \
            f'<section class="sec"><div class="wrap"><div class="art-cta reveal"><strong>Butuh rekomendasi {code} untuk unit Anda?</strong>' \
            f'<a class="btn btn-wa" href="{e(wa_quote(f"kompresor / unit dengan refrigeran {code}."))}" target="_blank" rel="noopener">💬 Minta Penawaran via WhatsApp</a></div></div></section>'
        html = layout(title=f"Refrigeran {code} — Merek, Kompresor & Unit",
                      desc=f"{len(slugs)} merek dan {len(items)} produk dengan spesifikasi {code}: kompresor, unit AC, dan spare part — penawaran via WhatsApp, garansi resmi.",
                      canonical=url(f"r/{ref}/"), content=content,
                      jsonlds=[breadcrumb_ld([("Beranda", BASE + "/"), ("Refrigerant", url("refrigerant")),
                                              (f"Refrigeran {code}", url(f"r/{ref}/"))]),
                               itemlist_ld(f"Produk refrigeran {code}", shown)])
        write(f"r/{ref}/index.html", html)

def build_product(p):
    """Halaman produk v4.0 — panel penawaran WhatsApp (tanpa angka harga) + daftar permintaan."""
    rel = related(p)
    wa_text = f"Halo, saya mau minta penawaran harga:\n{p['name']}\nSKU: {p.get('sku') or '-'}\n{url('produk/' + p['slug'])}"
    wa_href = e(wa_link(wa_text))
    specs_html = ""
    if p["specs"]:
        rows = "".join(f'<tr><th>{e(k.replace("-", " ").replace("_", " ").title())}</th><td>{e(v)}</td></tr>'
                       for k, v in p["specs"].items())
        specs_html = f'<div class="prod-specs reveal"><h2>Spesifikasi Teknis</h2><table class="spec-table">{rows}</table></div>'
    desc_html = f'<div class="prod-desc reveal"><h2>Deskripsi Produk</h2><div class="prose">{md2(p.get("description"))}</div></div>' if p.get("description") else ""
    feat_html = ""
    if p.get("features"):
        # data trilingual {"id": [...], "en": [...], "zh": [...]} → situs memakai "id"
        f_src = p["features"]
        feats = f_src.get("id") if isinstance(f_src, dict) else f_src
        if not feats and isinstance(f_src, dict) and f_src:
            feats = next(v for v in f_src.values() if isinstance(v, list))
        feats = feats or []
        feat_html = '<section class="sec"><div class="wrap"><h2 class="reveal">Keunggulan</h2><ul class="feat-grid">' + \
            "".join(f'<li class="reveal">✨ {e(f)}</li>' for f in feats) + "</ul></div></section>"
    comp_html = ""
    if p.get("compatible"):
        comp_html = '<section class="sec"><div class="wrap"><h2 class="reveal">Kompatibel Untuk Model AC</h2><div class="compat reveal">' + \
            "".join(f'<span class="compat-chip">{e(c)}</span>' for c in p["compatible"]) + "</div></div></section>"
    rel_html = f'<section class="sec sec-alt"><div class="wrap"><header class="sec-head"><h2>Produk Terkait</h2></header>{grid(rel)}</div></section>' if rel else ""
    thumbs = "".join(f'<button type="button" class="thumb{" on" if i == 0 else ""}" data-src="{e(im)}" aria-label="Gambar {i+1}"><img src="{e(im)}" alt="Gambar {i+1}" loading="lazy" width="120" height="90"></button>'
                     for i, im in enumerate(p["images"]))
    stock = ""
    if p.get("stock") is not None:
        cls = "ok" if p["stock"] > 5 else ("low" if p["stock"] > 0 else "out")
        txt = f"✔ Stok {p['stock']} {e(p.get('unit') or 'unit')}" if p["stock"] > 0 else "✕ Stok habis — pre-order via CS"
        stock = f'<span class="stock {cls}">{txt}</span>'
    else:
        stock = '<span class="stock ok">✔ Tersedia (cek stok via CS)</span>'
    crumbs = [("Beranda", u("")), ("Katalog", u("katalog"))]
    if p["_cat_slug"]: crumbs.append((p["_cat_name"], u("kategori/" + p["_cat_slug"])))
    crumbs.append((p["_brand_name"], u("merek/" + p["_brand_slug"]) if p["_brand_slug"] else None))
    crumbs.append((p["name"], None))
    content = f'''<section class="page-head"><div class="wrap">{crumbs_nav(crumbs)}</div></section>
<section class="sec prod"><div class="wrap prod-in">
  <div class="prod-gallery reveal">
    <div class="prod-main"><img id="prodMain" src="{e(p["images"][0])}" alt="{e(p["name"])}" width="800" height="600">{f'<span class="flag flag-hot">{e(p["badge"])}</span>' if p.get("badge") else ""}</div>
    {f'<div class="prod-thumbs" role="group" aria-label="Gambar produk">{thumbs}</div>' if len(p["images"]) > 1 else ""}
    <p class="img-note">📷 Foto ilustrasi produk — spesifikasi mengikuti data teknis resmi.</p>
  </div>
  <div class="prod-info">
    <span class="card-brand reveal">{e(p["_brand_name"])}{f' · SKU {e(p["sku"])}' if p.get('sku') else ''}</span>
    <h1 class="reveal">{e(p["name"])}</h1>
    {stars(p.get("rating"))}
    <div class="prod-price reveal"><div class="qb-txt"><strong>Harga &amp; penawaran via WhatsApp</strong><span>CS balas di jam kerja 08.00–17.00 WIB — harga teknisi, grosir &amp; proyek tersedia</span></div>{stock}</div>
    {f'<p class="prod-short reveal">{e(p["short_desc"])}</p>' if p.get('short_desc') else ''}
    <div class="prod-cta reveal" id="prodCta">
      <a class="btn btn-wa btn-lg" href="{wa_href}" target="_blank" rel="noopener">💬 Minta Harga via WhatsApp</a>
      <div class="addform"><div class="qty"><button type="button" data-step="-1" aria-label="Kurangi">−</button><input type="number" id="qtyIn" value="{max(1, int(p.get('min_order') or 1))}" min="1" inputmode="numeric" aria-label="Jumlah"><button type="button" data-step="1" aria-label="Tambah">+</button></div>
      <button type="button" class="btn btn-ghost" data-add-cart data-id="{p["slug"]}" data-name="{e(p["name"])}" data-img="{e(p["images"][0])}" data-qty-from="qtyIn">＋ Masukkan daftar permintaan</button></div>
    </div>
    {f'<p class="warranty reveal">🛡️ {e(p["warranty"])}</p>' if p.get('warranty') else ''}
    <ul class="assure reveal"><li>✅ 100% Original</li><li>🚚 Kirim ke seluruh Indonesia</li><li>🧾 Faktur resmi</li><li>🔧 Bisa bantu konsultasi teknis</li></ul>
  </div>
</div></section>
{f'<section class="sec sec-alt"><div class="wrap prod-detail">{desc_html}{specs_html}</div></section>' if (desc_html or specs_html) else ''}
{feat_html}{comp_html}{rel_html}
<div class="sticky-buy" id="stickyBuy" hidden><div class="sb-info"><img src="{e(p["images"][0])}" alt=""><b>{e(p["name"])}</b></div><div class="sb-act"><a class="btn btn-wa btn-sm" href="{wa_href}" target="_blank" rel="noopener">💬 Harga via WA</a></div></div>'''
    html = layout(title=p.get("meta_title") or p["name"],
                  desc=p.get("meta_description") or excerpt(p.get("short_desc") or p.get("description"), 158),
                  canonical=url("produk/" + p["slug"]), content=content,
                  jsonlds=[product_ld(p), breadcrumb_ld([(l, h) for l, h in crumbs if h])],
                  og_type="product", og_image=p["images"][0])
    write(f"produk/{p['slug']}/index.html", html)


def build_articles():
    list_html = "".join(art_card(a) for a in articles)
    content = page_head("Insights & Panduan HVAC", [("Beranda", u("")), ("Insights", None)],
                        "Panduan teknis, tips memilih kompresor, dan insight industri pendinginan — ditulis tim teknis kami.") + \
        f'<section class="sec"><div class="wrap"><div class="art-grid grid-3">{list_html}</div></div></section>'
    html = layout(title="Insights & Panduan HVAC",
                  desc="Panduan teknis, tips memilih kompresor, perawatan AC, dan insight industri pendinginan dari tim teknis kami.",
                  canonical=url("artikel"), content=content, jsonlds=[website_ld()])
    write("artikel/index.html", html)
    for a in articles:
        rel = [x for x in articles if x["slug"] != a["slug"] and x.get("tags") == a.get("tags")][:3] or articles[:3]
        rel_html = ""
        if rel:
            rel_html = '<aside class="art-rel reveal"><h2>Artikel Terkait</h2><ul>' + \
                "".join(f'<li><a href="{u("artikel/" + r["slug"])}">{e(r["title"])}</a></li>' for r in rel) + "</ul></aside>"
        cover = f'<img class="art-cover reveal" src="{e(a["cover"])}" alt="{e(a["title"])}" width="900" height="460">' if a.get("cover") else ""
        tags = clean_tags(a)
        tags_html = '<div class="art-tags">' + "".join(f'<span class="art-tag">{e(t)}</span>' for t in tags[:3]) + "</div>" if a.get("tags") else ""
        dt = datetime.fromisoformat(a["published_at"]).strftime("%d %B %Y")
        content = f'''<section class="page-head"><div class="wrap">{crumbs_nav([("Beranda", u("")), ("Insights", u("artikel")), (excerpt(a["title"], 42), None)])}</div></section>
<article class="sec art-single wrap-narrow">
  <header class="art-head reveal">{tags_html}<h1>{e(a["title"])}</h1>
  <p class="art-meta">✍️ {e(a.get("author") or "Tim " + SITE_NAME)} · 🗓 {dt} · ⏱ {int(a.get("read_time") or 6)} menit baca</p></header>
  {cover}
  {f'<p class="art-lede reveal">{e(a["excerpt"])}</p>' if a.get('excerpt') else ''}
  <div class="prose reveal">{md2(a.get("content"))}</div>
  <div class="art-cta reveal"><strong>Butuh bantuan memilih produk?</strong>
    <a class="btn btn-wa" href="{e(wa_link(f"Halo, saya baru baca artikel: {a['title']}"))}" target="_blank" rel="noopener">💬 Konsultasi via WhatsApp</a></div>
  {rel_html}
</article>'''
        html = layout(title=a.get("meta_title") or a["title"],
                      desc=a.get("meta_description") or excerpt(a.get("excerpt") or a.get("content"), 158),
                      canonical=url("artikel/" + a["slug"]), content=content,
                      jsonlds=[article_ld(a)], og_type="article", og_image=(a.get("cover") or None))
        write(f"artikel/{a['slug']}/index.html", html)

def build_statics():
    stats = [(f"{len(products)}", "Produk & Spare Part"), (str(len(brands)), "Merek Dunia"), ("38", "Provinsi Terjangkau"), ("15", "Tahun Pengalaman")]
    stats_html = "".join(f'<div><dt>{e(n)}</dt><dd>{e(l)}</dd></div>' for n, l in stats)
    faq_html = "".join(f'<details class="faq-item reveal"><summary>{e(f["question"])}</summary><p>{e(f["answer"])}</p></details>' for f in faqs[:6])
    cs_html = "".join(
        f'<li><span>💬</span><div><strong>{e(c["name"])}</strong><a href="{e(wa_link("Halo, saya mau konsultasi kebutuhan kompresor/AC.", c["wa"]))}" target="_blank" rel="noopener">WhatsApp {e(c["display"])} →</a><small>Respons tercepat, jam kerja 08.00–17.00 WIB</small></div></li>'
        for c in CS_CONTACTS)
    about_content = f'''
<section class="page-head"><div class="wrap">{crumbs_nav([("Beranda", u("")), ("Tentang", None)])}<h1>Tentang {SITE_NAME}</h1><p class="page-sub">{e(TAGLINE)}</p></div></section>
<section class="sec"><div class="wrap wrap-narrow about">
  <p class="lede reveal">Kami percaya: sistem pendingin yang sehat adalah tulang punggung bisnis — dari warung es yang mengandalkan freezer, hotel dengan ratusan kamar ber-AC, sampai cold storage yang menjaga hasil panen tetap segar. {SITE_NAME} hadir agar setiap teknisi, pemilik usaha, dan proyek HVAC di Indonesia bisa mendapat komponen original dengan penawaran jujur via WhatsApp, tanpa drama.</p>
  <p class="reveal">Kami mendistribusikan kompresor AC dan refrigerasi, spare part, refrigerant, alat ukur, hingga aksesorial instalasi dari merek-merek dunia — Daikin, Panasonic, Bitzer, Copeland, Danfoss, dan puluhan merek lainnya. Semua produk melewati kurasi: hanya unit yang kami berani garansi. Tim teknis kami siap membantu menentukan kapasitas, refrigerant, dan komponen pengganti yang tepat — gratis, sebelum kamu belanja.</p>
  <dl class="stats reveal">{stats_html}</dl>
  <div class="values">
    <div class="value-card reveal"><span>🎯</span><h3>Produk Original</h3><p>Semua unit bergaransi resmi distributor — bukan imitasi, bukan KW.</p></div>
    <div class="value-card reveal"><span>⚡</span><h3>Kirim Cepat</h3><p>Stok siap kirim ke 38 provinsi dengan packing kayu untuk unit berat.</p></div>
    <div class="value-card reveal"><span>🤝</span><h3>Konsultasi Gratis</h3><p>Tim teknis membantu pilih kapasitas &amp; refrigerant yang tepat sebelum order.</p></div>
    <div class="value-card reveal"><span>🧾</span><h3>Penawaran Jujur</h3><p>Harga teknisi, grosir &amp; proyek dikirim CS via WhatsApp — cepat dan transparan.</p></div>
  </div>
  <h2 class="reveal">Pertanyaan yang Sering Diajukan</h2><div class="faq">{faq_html}</div>
</div></section>'''
    html = layout(title="Tentang Kami", desc=f"Profil {SITE_NAME} — {TAGLINE}. Komitmen kami: produk original, garansi resmi, dan layanan teknis yang bisa diandalkan.",
                  canonical=url("tentang"), content=about_content, jsonlds=[org_ld()])
    write("tentang/index.html", html)

    contact_content = f'''
<section class="page-head"><div class="wrap">{crumbs_nav([("Beranda", u("")), ("Kontak", None)])}<h1>Kontak &amp; Konsultasi</h1><p class="page-sub">Ceritakan kebutuhanmu — tim teknis kami bantu pilih produk yang tepat, gratis.</p></div></section>
<section class="sec"><div class="wrap contact">
  <div class="contact-info reveal"><h2>Saluran Kami</h2><ul class="contact-list">{cs_html}
    <li><span>🚚</span><div><strong>Pengiriman</strong><p>Seluruh Indonesia (JNE, J&amp;T, SiCepat, kargo)</p></div></li></ul>
    <a class="btn btn-wa" href="{e(wa_link("Halo, saya mau konsultasi kebutuhan kompresor/AC."))}" target="_blank" rel="noopener">💬 Chat WhatsApp Sekarang</a></div>
  <div class="contact-form reveal"><h2>Cepat &amp; Praktis</h2>
    <p>Butuh penawaran harga grosir, cek stok, atau konsultasi teknis? Langsung chat WhatsApp CS kami — dilayani jam kerja 08.00–17.00 WIB, respons rata-rata di bawah 15 menit.</p>
    <ul class="dim"><li>✅ Konsultasi pilih kapasitas &amp; refrigerant — gratis</li><li>✅ Penawaran resmi untuk proyek &amp; kontraktor</li><li>✅ Cek kompatibilitas spare part dengan model AC-mu</li><li>✅ Bantuan tracking pengiriman</li></ul>
    <p><b>Tim CS:</b><br>{"".join(e(c["name"]) + " — " + e(c["display"]) + "<br>" for c in CS_CONTACTS)}</p></div>
</div></section>'''
    html = layout(title="Kontak & Konsultasi", desc=f"Hubungi tim {SITE_NAME} untuk konsultasi teknis, cek stok, dan penawaran harga. WhatsApp CS tersedia.",
                  canonical=url("kontak"), content=contact_content, jsonlds=[org_ld()])
    write("kontak/index.html", html)

    cart_content = f'''
<section class="page-head"><div class="wrap">{crumbs_nav([("Beranda", u("")), ("Permintaan Penawaran", None)])}<h1>📋 Daftar Permintaan Penawaran</h1></div></section>
<section class="sec"><div class="wrap">
  <div id="cartBox" class="cart-table"><p class="dim">Memuat keranjang…</p></div>
</div></section>'''
    html = layout(title="Daftar Permintaan Penawaran", desc="Susun daftar produk, lalu kirim ke CS via WhatsApp untuk minta penawaran harga — cepat, gratis, dan dibantu langsung tim kami.",
                  canonical=url("keranjang"), content=cart_content, robots="noindex, follow", page_id="cart")
    write("keranjang/index.html", html)

    popular404 = sorted(products, key=lambda p: (p.get("sold") or 0), reverse=True)[:8]
    content = f'''<section class="sec"><div class="wrap wrap-narrow"><div class="empty">
<span class="empty-ic">🛰️</span><h1>404 — Halaman Tidak Ditemukan</h1>
<p>Halaman yang kamu cari sudah pindah, dihapus, atau alamatnya salah. Cari produknya di sini, atau telusuri katalog.</p>
<form class="search" action="{u("katalog")}" role="search" style="max-width:420px;margin:14px auto">
  <input type="search" name="q" placeholder="Cari produk…" aria-label="Cari produk">
  <button type="submit">Cari</button></form>
<div class="empty-cta"><a class="btn btn-primary" href="{u("katalog")}">Buka Katalog</a><a class="btn btn-ghost" href="{u("")}">Beranda</a></div>
</div></div></section>
<section class="sec"><div class="wrap"><header class="sec-head"><h2>🔥 Yang Paling Dicari</h2></header>{grid(popular404)}</div></section>'''
    html = layout(title="Halaman tidak ditemukan", desc="Halaman tidak ditemukan — jelajahi katalog produk kami.",
                  canonical=url("404"), content=content, robots="noindex, follow")
    write("404.html", html)

REF_TABLE = [
    ("R22 (HCFC)", "Fase-out global • pengganti: R407C / R410A / R32", "Piston & scroll lama", "Rendah — dikontrol peraturan Montreal"),
    ("R32 (HFC)", "WAJIB untuk unit inverter baru, efisiensi tinggi", "Rotary & scroll inverter", "Sedang — GWP ±675"),
    ("R410A (HFC)", "Generasi split sebelum R32, tekanan tinggi", "Scroll & rotary", "Sedang"),
    ("R134a (HFC)", "Chiller, showcase, mobil", "Screw, piston, scroll", "Sedang"),
    ("R404A (HFC)", "Freezer & chiller komersial", "Piston & scroll", "Tinggi — fase-down HFC"),
    ("R290 (Propana)", "Eco-friendly, muatan kecil, cek lokal regulasi", "Rotary & piston R290-ready", "Sangat rendah"),
]

def build_kalkulator():
    ref_rows = "".join(
        f'<tr><td>{a}</td><td>{b}</td><td>{c}</td><td>{d}</td></tr>' for a, b, c, d in REF_TABLE)
    content = page_head("Kalkulator AC — BTU, PK, HP & TR",
                        [("Beranda", u("")), ("Toolkit", None), ("Kalkulator", None)],
                        "Hitung kebutuhan pendinginan ruanganmu dalam hitungan detik — lengkap dengan estimasi daya & energi listrik.") + f'''
<section class="sec"><div class="wrap">
<div class="calc-grid">
  <form class="calc-form reveal" id="calcForm">
    <h2 style="margin-top:0">📐 Data Ruangan</h2>
    <label for="calcArea">Luas ruangan (m²) *</label>
    <input type="number" id="calcArea" min="1" max="500" value="16" inputmode="decimal" required>
    <div class="calc-row">
      <div><label for="calcHeight">Tinggi plafon (m)</label>
      <input type="number" id="calcHeight" min="2" max="6" step="0.1" value="2.8"></div>
      <div><label for="calcPeople">Jumlah orang (umum)</label>
      <input type="number" id="calcPeople" min="0" max="60" value="2"></div>
    </div>
    <div class="calc-row">
      <div><label for="calcWatt">Total watt peralatan panas (TV, PC, dll)</label>
      <input type="number" id="calcWatt" min="0" max="5000" value="250"></div>
      <div><label for="calcSun">Paparan matahari</label>
      <select id="calcSun"><option value="1">Minimal ( menghadap utara / naungan )</option><option value="1.1" selected>Sedang ( sore )</option><option value="1.2">Berat ( siang penuh / kaca besar )</option></select></div>
    </div>
    <label for="calcType">Jenis ruangan</label>
    <select id="calcType"><option value="1">Kamar tidur</option><option value="1.05" selected>Ruang tamu / keluarga</option><option value="1.1">Kantor</option><option value="1.15">Dapur / warung</option><option value="1.3">Toko / ruang server / produksi</option></select>
    <button type="submit" class="btn btn-primary" style="width:100%;margin-top:18px">🧮 Hitung Sekarang</button>
    <p class="dim" style="font-size:12.5px;margin:12px 0 0">Rumus mengikuti standar HVAC umum di Indonesia: ±550 BTU per m² + faktor koreksi. Hasil = estimasi awal yang baik untuk 90% kebutuhan.</p>
  </form>
  <div class="calc-result reveal"><div id="calcOut"><div class="calc-hero"><p class="big">Siap dihitung 📐</p></div></div></div>
</div>
<div class="conv-box reveal">
  <h2 style="margin-top:0">🔄 Konverter Satuan Pendinginan</h2>
  <div class="calc-row">
    <input type="number" id="convIn" value="1" min="0" inputmode="decimal" aria-label="Nilai">
    <select id="convUnit"><option>BTU</option><option selected>PK</option><option>HP</option><option>TR</option><option>kW</option></select>
    <span class="dim">=</span>
  </div>
  <div class="conv-out" id="convOut"></div>
  <p class="dim" style="font-size:12.5px;margin:10px 0 0">Catatan praktik lapangan: 1 PK ≈ 1 HP ≈ 9.000 BTU/h dan 1 TR = 12.000 BTU/h. Untuk spesifikasi resmi, selalu ikut label unit.</p>
</div>
<section class="sec sec-alt" style="margin-top:26px"><div class="wrap" style="padding:0">
  <h2 class="reveal">❄️ Cross-Reference Refrigerant &amp; Kompresor</h2>
  <div style="overflow-x:auto;border:1px solid var(--line);border-radius:var(--r)"><table class="ref-table">
    <thead><tr><th>Refrigerant</th><th>Catatan Penggunaan</th><th>Tipe Kompresor Umum</th><th>Dampak Lingkungan</th></tr></thead>
    <tbody>{ref_rows}</tbody></table></div>
  <p class="dim" style="font-size:13px">⚠️ Penggantian refrigerant harus sesuai desain kompresor &amp; unit — konsultasikan ke teknisi/CS kami sebelum ganti gas.</p>
  <div class="calc-cta"><a class="btn btn-primary" href="{u("faq")}">Baca FAQ →</a><a class="btn btn-ghost" href="{u("katalog")}">Lihat Katalog</a></div>
</div></section>
</div></section>'''
    html = layout(title="Kalkulator AC — Hitung Kebutuhan BTU, PK, HP & TR",
                  desc="Kalkulator BTU/PK/HP/TR gratis: hitung kebutuhan AC berdasarkan luas ruangan, plafon, orang, dan matahari + konverter satuan dan tabel refrigerant.",
                  canonical=url("kalkulator"), content=content,
                  jsonlds=[breadcrumb_ld([("Beranda", BASE + "/"), ("Kalkulator AC", url("kalkulator"))])], page_id="kalkulator")
    write("kalkulator/index.html", html)

def build_faq():
    faq_html = "".join(f'<details class="faq-item reveal"><summary>{e(f["question"])}</summary><p>{e(f["answer"])}</p></details>' for f in faqs)
    content = page_head("Pusat FAQ — Pertanyaan yang Sering Diajukan",
                        [("Beranda", u("")), ("FAQ", None)],
                        "Semua yang perlu kamu tahu sebelum dan sesudah membeli kompresor &amp; spare part di " + SITE_NAME + ".") + \
        f'<section class="sec"><div class="wrap wrap-narrow"><div class="faq">{faq_html}</div>' + \
        f'''<div class="art-cta reveal" style="margin-top:26px"><strong>Masih ada pertanyaan?</strong>
        <a class="btn btn-wa" href="{e(wa_link("Halo, saya ada pertanyaan seputar produk HVAC."))}" target="_blank" rel="noopener">💬 Tanya Langsung ke CS</a></div></div></section>'''
    html = layout(title="Pusat FAQ — Tanya Jawab Kompresor & AC",
                  desc=f"Kumpulan pertanyaan umum: garansi, pengiriman, cara pilih kompresor, kompatibilitas spare part, dan layanan {SITE_NAME}.",
                  canonical=url("faq"), content=content, jsonlds=[faq_ld(faqs)])
    write("faq/index.html", html)

def build_merek_index():
    cards = []
    for b in sorted(brands, key=lambda x: x["name"].lower()):
        n = len(products_of(brand=b["slug"]))
        ic = f'<img src="{e(b["logo"])}" alt="Logo {e(b["name"])}" loading="lazy">' if b.get("logo") else f'<span class="az-ic">{e(b["name"][:1].upper())}</span>'
        cards.append(f'<a class="az-card reveal" href="{u("merek/" + b["slug"])}">{ic}<span><b>{e(b["name"])}</b><span>{n} produk</span></span></a>')
    content = page_head("Semua Merek A–Z", [("Beranda", u("")), ("Merek", None)],
                        f"{len(brands)} merek dunia — dari Daikin, Panasonic, Bitzer, Copeland hingga Danfoss — satu pintu.") + \
        f'<section class="sec"><div class="wrap"><div class="az-grid">{"".join(cards)}</div></div></section>'
    html = layout(title="Semua Merek A–Z — Distributor Resmi",
                  desc=f"Indeks {len(brands)} merek kompresor, AC, dan spare part yang tersedia di {SITE_NAME} beserta jumlah produk dan halaman masing-masing.",
                  canonical=url("merek"), content=content,
                  jsonlds=[breadcrumb_ld([("Beranda", BASE + "/"), ("Merek A–Z", url("merek"))])])
    write("merek/index.html", html)

def build_bandingkan():
    content = page_head("Pembanding Produk — Spesifikasi Berdampingan",
                        [("Beranda", u("")), ("Toolkit", None), ("Bandingkan", None)],
                        "Pilih hingga 4 produk lewat tombol ⇄ di katalog atau halaman produk, lalu bandingkan spesifikasinya di sini.") + \
        f'<section class="sec"><div class="wrap"><div id="cmpBox"><p class="dim">Memuat pembanding…</p></div></div></section>'
    html = layout(title="Pembanding Produk", desc="Bandingkan hingga 4 produk kompresor/AC berdampingan: spesifikasi teknis lengkap, lalu minta penawaran via WhatsApp.",
                  canonical=url("bandingkan"), content=content, robots="noindex, follow", page_id="bandingkan")
    write("bandingkan/index.html", html)

def build_seo_files():
    urls = [("", "daily", "1.0"), ("katalog/", "daily", "0.9"), ("artikel/", "weekly", "0.7"),
            ("kalkulator/", "weekly", "0.8"), ("faq/", "weekly", "0.7"), ("merek/", "weekly", "0.7"),
            ("tentang/", "monthly", "0.5"), ("kontak/", "monthly", "0.5")]
    for c in categories: urls.append((f"kategori/{c['slug']}/", "weekly", "0.9"))
    for b in brands: urls.append((f"merek/{b['slug']}/", "weekly", "0.8"))
    for pair in landing_pairs: urls.append((f"k/{pair[0]}/{pair[1]}/", "monthly", "0.6"))
    for p in products: urls.append((f"produk/{p['slug']}/", "weekly", "0.8"))
    for a in articles: urls.append((f"artikel/{a['slug']}/", "monthly", "0.6"))
    # Halaman programmatic legacy (Sprint 2/3-A) yang tetap dipertahankan di gh-pages
    for lu in LEGACY_SITEMAP_URLS: urls.append((lu, "monthly", "0.5"))
    xml = ['<?xml version="1.0" encoding="UTF-8"?>', '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">']
    for path, freq, pri in urls:
        xml.append(f"<url><loc>{e(url(path))}</loc><changefreq>{freq}</changefreq><priority>{pri}</priority></url>")
    xml.append("</urlset>")
    write("sitemap.xml", "\n".join(xml))
    write("robots.txt", f"User-agent: *\nAllow: /\nDisallow: /data/\n\nSitemap: {url('sitemap.xml')}\n")
    # IndexNow key file (verifikasi Bing) — dari data/indexnow.key
    key_path = os.path.join(SRC, "data", "indexnow.key")
    if os.path.isfile(key_path):
        idx_key = open(key_path, encoding="utf-8").read().strip()
        if idx_key:
            write(f"{idx_key}.txt", idx_key)
    # RSS
    wib = timezone(timedelta(hours=7))
    items = ""
    for a in articles[:20]:
        dt = datetime.fromisoformat(a["published_at"]).astimezone(wib).strftime("%a, %d %b %Y %H:%M:%S +0700")
        items += (f"<item><title>{e(a['title'])}</title><link>{e(url('artikel/' + a['slug']))}</link>"
                  f"<guid>{e(url('artikel/' + a['slug']))}</guid><pubDate>{dt}</pubDate>"
                  f"<description>{e(excerpt(a.get('excerpt') or a.get('content'), 260))}</description></item>\n")
    feed = (f'<?xml version="1.0" encoding="UTF-8"?>\n<rss version="2.0"><channel><title>{e(SITE_NAME)}</title>'
            f'<link>{e(BASE + "/")}</link><description>{e(TAGLINE)}</description><language>id</language>\n{items}</channel></rss>')
    write("feed.xml", feed)
    # products.json untuk katalog client-side
    slim = [{"id": p["slug"], "name": p["name"], "brand": p["_brand_slug"], "brandName": p["_brand_name"],
             "cat": p["_cat_slug"], "catName": p["_cat_name"],
             "rating": p.get("rating"), "reviews": p.get("reviews") or 0, "sold": p.get("sold") or 0,
             "img": p["images"][0], "badge": p.get("badge"), "isNew": bool(p.get("is_new")),
             "specs": {k: v for k, v in p["specs"].items()},
             "url": u("produk/" + p["slug"])} for p in products]
    write("data/products.json", json.dumps(slim, ensure_ascii=False, separators=(",", ":")))
    # pages.json untuk command palette
    pages = [{"t": "Beranda", "u": u(""), "k": "Halaman"},
             {"t": "Katalog Produk", "u": u("katalog"), "k": "Halaman"},
             {"t": "Kalkulator BTU/PK/HP/TR", "u": u("kalkulator"), "k": "Halaman"},
             {"t": "Pembanding Produk", "u": u("bandingkan"), "k": "Halaman"},
             {"t": "Pusat FAQ", "u": u("faq"), "k": "Halaman"},
             {"t": "Semua Merek A–Z", "u": u("merek"), "k": "Halaman"},
             {"t": "Tentang Kami", "u": u("tentang"), "k": "Halaman"},
             {"t": "Kontak & Konsultasi", "u": u("kontak"), "k": "Halaman"}]
    for c in categories: pages.append({"t": c["name"], "u": u("kategori/" + c["slug"]), "k": "Kategori"})
    for b in brands: pages.append({"t": b["name"], "u": u("merek/" + b["slug"]), "k": "Merek"})
    for a in articles: pages.append({"t": a["title"], "u": u("artikel/" + a["slug"]), "k": "Artikel"})
    write("data/pages.json", json.dumps(pages, ensure_ascii=False, separators=(",", ":")))
    # PWA: manifest + service worker
    write("manifest.json", json.dumps({
        "name": "SENTRA SAGARA KLIMA", "short_name": "SSK Klima",
        "description": SITE_DESC,
        "start_url": PREFIX + "/", "scope": PREFIX + "/", "display": "standalone",
        "background_color": "#ffffff", "theme_color": BRAND_HEX, "lang": "id",
        "icons": [
            {"src": PREFIX + "/assets/icon-192.png", "sizes": "192x192", "type": "image/png", "purpose": "any"},
            {"src": PREFIX + "/assets/icon-512.png", "sizes": "512x512", "type": "image/png", "purpose": "any"},
            {"src": PREFIX + "/assets/icon-maskable-512.png", "sizes": "512x512", "type": "image/png", "purpose": "maskable"}
        ]}, ensure_ascii=False, indent=1))
    write("sw.js", """const V='ssk-v__VER__';const P='/sentra-sagara-klima';
const CORE=[P+'/',P+'/katalog/',P+'/kalkulator/',P+'/faq/',P+'/artikel/',
P+'/assets/css/style.css?v=__VER__',P+'/assets/css/v2.css?v=__VER__',P+'/assets/js/static-app.js?v=__VER__',P+'/assets/js/static-v2.js?v=__VER__',
P+'/assets/logo.svg?v=__VER__',P+'/assets/favicon.svg?v=__VER__',P+'/data/products.json',P+'/data/pages.json'];
self.addEventListener('install',e=>{e.waitUntil(caches.open(V).then(c=>c.addAll(CORE)).then(()=>self.skipWaiting()))});
self.addEventListener('activate',e=>{e.waitUntil(caches.keys().then(ks=>Promise.all(ks.filter(k=>k!==V).map(k=>caches.delete(k)))).then(()=>self.clients.claim()))});
self.addEventListener('fetch',e=>{
 const r=e.request; if(r.method!=='GET')return;
 const u=new URL(r.url); if(u.origin!==location.origin)return;
 if(r.mode==='navigate'||u.pathname.endsWith('/')){
   e.respondWith(fetch(r).then(res=>{const cp=res.clone();caches.open(V).then(c=>c.put(r,cp));return res})
     .catch(()=>caches.match(r).then(m=>m||caches.match(P+'/'))));
   return;
 }
 if(u.pathname.includes('/assets/')||u.pathname.includes('/data/')){
   e.respondWith(caches.match(r).then(m=>{
     const f=fetch(r).then(res=>{const cp=res.clone();caches.open(V).then(c=>c.put(r,cp));return res}).catch(()=>m);
     return m||f;
   }));
 }
});""".replace("__VER__", VER))
    write(".nojekyll", "")

_BAR_BLUE, _BAR_RED = (11, 130, 209), (229, 0, 44)   # biru/garis pita keterangan bawaan lama

def _near(c, t, tol): return all(abs(a - b) <= tol for a, b in zip(c, t))

def _caption_crop_y(px, w, h):
    """Deteksi pita keterangan bawaan (biru #0B82D1 + garis merah) di bawah gambar produk
    lama. Return baris potong (keep rows < y) atau None bila tidak ada pita."""
    if not all(_near(px[x, h - 2], _BAR_BLUE, 14) for x in (4, w // 2, w - 5)):
        return None
    y = h - 1
    while y > 0 and _near(px[4, y], _BAR_BLUE, 40):
        y -= 1
    for _ in range(10):                       # garis merah + baris transisi
        c = px[4, y - 1] if y > 0 else None
        if c is None or not (c[0] > c[1] + 40 and c[0] > 80):
            break
        y -= 1
    return y if 40 <= h - y <= 220 else None

def _badge_box(px, w, h):
    """Deteksi watermark petak biru "KOMPRESA" (merek lama) di pojok kanan atas."""
    x0, y0, x1, y1 = int(w * .55), 0, w, int(h * .16)
    pts = [(x, y) for y in range(y0, y1, 2) for x in range(x0, x1, 2) if _near(px[x, y], _BAR_BLUE, 22)]
    if len(pts) < 60:
        return None
    xs, ys = [p[0] for p in pts], [p[1] for p in pts]
    return max(0, min(xs) - 6), max(0, min(ys) - 6), min(w, max(xs) + 7), min(h, max(ys) + 7)

def _fill_badge(rgb, box):
    """Tutup area watermark dengan warna latar sekitar (rata-rata kiri & bawah)."""
    px = rgb.load(); w, h = rgb.size
    x0, y0, x1, y1 = box
    for y in range(y0, y1):
        left = px[max(0, x0 - 5), y]
        for x in range(x0, x1):
            below = px[x, min(h - 1, y1 + 4)]
            px[x, y] = tuple((a + b) // 2 for a, b in zip(left, below))

def strip_caption_bars(src, dst):
    """Salin gambar produk ke output statis; pita keterangan & watermark merek lama
    ("KOMPRESA") dibersihkan di output saja — aset sumber di repo tidak diubah."""
    try:
        from PIL import Image
    except ImportError:
        shutil.copytree(src, dst, dirs_exist_ok=True); return
    os.makedirs(dst, exist_ok=True); n = m = tot = 0
    for root, _, files in os.walk(src):
        rel = os.path.relpath(root, src); out_dir = os.path.join(dst, rel); os.makedirs(out_dir, exist_ok=True)
        for fn in files:
            sp, dp = os.path.join(root, fn), os.path.join(out_dir, fn); tot += 1
            if not fn.lower().endswith(".webp"):
                shutil.copy2(sp, dp); continue
            im = Image.open(sp)
            if im.format != "WEBP" or im.width < 300:
                shutil.copy2(sp, dp); continue
            rgb = im.convert("RGB"); px = rgb.load()
            y = _caption_crop_y(px, rgb.width, rgb.height); box = _badge_box(px, rgb.width, rgb.height)
            if y is None and box is None:
                shutil.copy2(sp, dp); continue
            if y is not None:
                rgb = rgb.crop((0, 0, rgb.width, y)); n += 1
            if box is not None:
                _fill_badge(rgb, box); m += 1
            rgb.save(dp, "WEBP", quality=88, method=4)
    print(f"IMG: pita keterangan dipotong {n} · watermark lama dihapus {m} (dari {tot} gambar)")

def copy_assets():
    dst = f"{OUT}/assets"
    strip_caption_bars(f"{IMG}/img", f"{dst}/img")
    shutil.copytree(f"{IMG}/logos", f"{dst}/logos", dirs_exist_ok=True)
    shutil.copy(f"{IMG}/logo.svg", f"{dst}/logo.svg")
    shutil.copy(f"{IMG}/favicon.svg", f"{dst}/favicon.svg")
    os.makedirs(f"{dst}/css", exist_ok=True); os.makedirs(f"{dst}/js", exist_ok=True)
    # v3.0.0: css situs statis di-vendor di tools/static-gen/ — self-contained,
    # tidak lagi tergantung aset CMS (yang kini desain "AURORA OCEAN" sendiri).
    shutil.copy(os.path.join(BASE_DIR, "static-style.css"), f"{dst}/css/style.css")
    shutil.copy(os.path.join(BASE_DIR, "static-v2.css"), f"{dst}/css/v2.css")
    shutil.copy(os.path.join(BASE_DIR, "static-app.js"), f"{dst}/js/static-app.js")
    shutil.copy(os.path.join(BASE_DIR, "static-v2.js"), f"{dst}/js/static-v2.js")

def make_og_image():
    """OG 1200x630 — kanvas putih, kartu Biru Sagara dengan snowflake putih, strip merek."""
    try:
        from PIL import Image, ImageDraw, ImageFont
    except ImportError:
        print("WARN: PIL tidak tersedia — assets/og.jpg dilewati")
        return
    import math
    w, h = 1200, 630
    NAVY, BLUE, DEEP, TINT = (10, 22, 51), (11, 63, 214), (8, 43, 156), (237, 242, 255)
    im = Image.new("RGB", (w, h), "#ffffff")
    dr = ImageDraw.Draw(im)
    dr.rounded_rectangle([820, 60, 1130, 570], radius=52, fill=DEEP)
    dr.rounded_rectangle([842, 82, 1108, 548], radius=40, fill=BLUE)
    cx, cy, r = 975, 315, 150
    for ang in range(0, 360, 60):
        a = math.radians(ang)
        ca, sa = math.cos(a), math.sin(a)
        dr.line([cx - r * ca, cy - r * sa, cx + r * ca, cy + r * sa], fill="#ffffff", width=14)
        for t in (0.55, 0.8):
            bx, by = cx + r * t * ca, cy + r * t * sa
            for da in (30, -30):
                aa = a + math.radians(da)
                dr.line([bx, by, bx + r * 0.22 * math.cos(aa), by + r * 0.22 * math.sin(aa)], fill="#ffffff", width=8)
    dr.ellipse([cx - 22, cy - 22, cx + 22, cy + 22], fill="#ffffff")
    try:
        fb = ImageFont.truetype("/usr/share/fonts/truetype/dejavu/DejaVuSans-Bold.ttf", 92)
        fs = ImageFont.truetype("/usr/share/fonts/truetype/dejavu/DejaVuSans.ttf", 34)
        fm = ImageFont.truetype("/usr/share/fonts/truetype/dejavu/DejaVuSans-Bold.ttf", 30)
    except Exception:
        fb = fs = fm = ImageFont.load_default()
    dr.text((80, 120), "SENTRA", font=fs, fill=NAVY)
    dr.text((80, 158), "SAGARA KLIMA", font=fb, fill=BLUE)
    dr.text((80, 290), "Kompresor AC, Spare Part", font=fm, fill=NAVY)
    dr.text((80, 330), "& Refrigerant HVAC", font=fm, fill=NAVY)
    dr.rounded_rectangle([80, 400, 760, 452], radius=26, fill=TINT)
    dr.text((104, 410), f"{len(products)} produk · {len(brands)} merek · garansi resmi", font=fs, fill=BLUE)
    dr.rectangle([0, h - 16, w, h], fill=BLUE)
    im.save(f"{OUT}/assets/og.jpg", "JPEG", quality=88)

def make_icons():
    """Ikon PWA: petak Biru Sagara + snowflake putih (192/512, maskable, apple-touch)."""
    import math
    try:
        from PIL import Image, ImageDraw
    except ImportError:
        print("WARN: PIL tidak tersedia — ikon PWA dilewati")
        return
    BLUE = (11, 63, 214)

    def snowflake(dr, cx, cy, r, w):
        for ang in range(0, 360, 60):
            a = math.radians(ang)
            ca, sa = math.cos(a), math.sin(a)
            x2, y2 = cx + r * ca, cy + r * sa
            dr.line([cx - r * ca, cy - r * sa, x2, y2], fill="#ffffff", width=w)
            for t in (0.55, 0.8):
                bx, by = cx + r * t * ca, cy + r * t * sa
                for da in (30, -30):
                    aa = a + math.radians(da)
                    dr.line([bx, by, bx + r * 0.22 * math.cos(aa), by + r * 0.22 * math.sin(aa)], fill="#ffffff", width=max(2, w - 3))
        dr.ellipse([cx - w * .9, cy - w * .9, cx + w * .9, cy + w * .9], fill="#ffffff")

    for size, kind, name in [(512, "round", "icon-512.png"), (192, "round", "icon-192.png"),
                             (512, "mask", "icon-maskable-512.png"), (180, "square", "apple-touch-icon.png")]:
        radius = {"round": int(size * .24), "mask": 0, "square": 0}[kind]
        im = Image.new("RGBA", (size, size), (0, 0, 0, 0))
        dr = ImageDraw.Draw(im)
        if kind == "square":
            im.paste(BLUE + (255,), (0, 0, size, size))
        else:
            dr.rounded_rectangle([0, 0, size - 1, size - 1], radius=radius, fill=BLUE + (255,))
        r = size * (0.30 if kind == "mask" else 0.36)
        snowflake(dr, size // 2, size // 2, r, max(4, size // 44))
        im.save(f"{OUT}/assets/{name}", "PNG")
    shutil.copy(f"{OUT}/assets/apple-touch-icon.png", f"{OUT}/apple-touch-icon.png")

def write(path, content):
    full = os.path.join(OUT, path)
    os.makedirs(os.path.dirname(full), exist_ok=True)
    with open(full, "w", encoding="utf-8") as f:
        f.write(content)

CRIT_CSS = open(os.path.join(BASE_DIR, "static-crit.css"), encoding="utf-8").read().strip()
# slug produk → gambar utama, dan gambar pembanding untuk aset lama yang hilang
PRODUCT_IMG = {p["slug"]: p["images"][0] for p in products if p.get("images")}
def _fb(*words):
    for p in products:
        nm = p["name"].lower()
        if all(w in nm for w in words) and p.get("images"): return p["images"][0]
    return next(iter(PRODUCT_IMG.values()), "")
FALLBACK_IMG = {"rotary": _fb("rotary"), "scroll": _fb("scroll"), "inverter": _fb("inverter"), "piston": _fb("piston")}
ASSET_REPL = [("/assets/css/style.css", "/assets/css/style.css?v=" + VER), ("/assets/css/v2.css", "/assets/css/v2.css?v=" + VER),
              ("/assets/js/static-app.js", "/assets/js/static-app.js?v=" + VER), ("/assets/js/static-v2.js", "/assets/js/static-v2.js?v=" + VER),
              ("/assets/logo.svg", "/assets/logo.svg?v=" + VER), ("/assets/favicon.svg", "/assets/favicon.svg?v=" + VER)]
# Versi aset dibuat idempoten: lepas semua ?v=N yang sudah menempel, lalu pasang versi sekarang.
# (Sumber legacy boleh berupa output build sebelumnya yang sudah di-patch — tidak lagi menumpuk ?v=4?v=4.)
ASSET_URL_RX = re.compile(r'(/assets/(?:css/(?:style|v2)\.css|js/static-(?:app|v2)\.js|(?:logo|favicon)\.svg))(?:\?v=\d+)*(?=[\'"])')
# Nama merek/fitur lama (sebelum "Juragan" → SSK) yang masih tertinggal di halaman legacy
STALE_REPL = [("Juragan Kompresor", SITE_NAME), ("Harga Juragan", "Stok Ready"),
              ("SENTRA<em>SAGARA</em>KLIMA", "SENTRA <em>SAGARA</em> KLIMA"),
              ("— Harga &amp; Spesifikasi", "— Spesifikasi &amp; Penawaran"),   # judul lama legacy r/ (tanpa harga)
              ("Chat Tanya Juragan (AI) di kanan bawah — gratis, 24 jam", "Chat CS kami via WhatsApp — gratis, direspons di jam kerja")]

def _strip_offers(obj):
    """Hapus offers/price dari JSON-LD (kebijakan tanpa harga publik)."""
    if isinstance(obj, dict):
        for k in ("offers", "price", "priceCurrency", "lowPrice", "highPrice"):
            obj.pop(k, None)
        for v in obj.values(): _strip_offers(v)
    elif isinstance(obj, list):
        for v in obj: _strip_offers(v)

def patch_legacy_html(txt: str):
    """SATU tema terang + tanpa harga untuk halaman legacy (kota/, r/, glosarium/, …)."""
    stat = {"theme": 0, "crit": 0, "price": 0, "ld": 0}
    n0 = len(txt)
    txt = re.sub(r'<button class="icon-btn theme-toggle"[\s\S]*?</button>\s*', "", txt)
    txt = re.sub(r'<canvas id="snowCanvas"[^>]*></canvas>\s*', "", txt)
    txt = re.sub(r'<div class="cursor-glow"[^>]*></div>\s*', "", txt)
    txt = re.sub(r'<span class="lang">[\s\S]*?</span>\s*', "", txt)          # switch ID/EN lama (tidak berfungsi di situs statis)
    txt = txt.replace('<p class="pay">Transfer Bank • QRIS • COD • Midtrans <small>(segera)</small></p>',
                      '<p class="pay">Pembayaran dikonfirmasi CS saat pemesanan • Transfer bank • QRIS • COD</p>')
    if '<meta name="theme-color" content="#050b14">' in txt:
        txt = txt.replace('<meta name="theme-color" content="#050b14">', f'<meta name="theme-color" content="{BRAND_HEX}">'); stat["theme"] += 1
    txt, k = re.subn(r'<style id="crit">[\s\S]*?</style>', lambda m: '<style id="crit">' + CRIT_CSS + '</style>', txt)
    stat["crit"] += k

    def fix_ld(m):
        try:
            obj = json.loads(m.group(2))
        except ValueError:
            return m.group(0)
        if isinstance(obj, dict) and "offers" in obj: stat["ld"] += 1
        _strip_offers(obj)
        return m.group(1) + json.dumps(obj, ensure_ascii=False, separators=(",", ":")) + m.group(3)
    txt = re.sub(r'(<script type="application/ld\+json">)([\s\S]*?)(</script>)', fix_ld, txt)

    def fix_card(m):
        nonlocal txt
        card = m.group(0)
        nm = re.search(r'class="card-name"[^>]*>(?:\s*<a[^>]*>)?\s*([^<]+?)\s*(?:</a>)?\s*(?:</div>|</h3>|</h2>)', card)
        name = nm.group(1).strip() if nm else ""
        # fix bug lama: gambar kartu legacy menunjuk aset yang tidak ada (img/hero/*) → gambar produk nyata
        did = re.search(r'data-id="([^"]+)"', card)
        real = PRODUCT_IMG.get(did.group(1)) if did else None
        if real:
            card = re.sub(r'src="/sentra-sagara-klima/assets/img/hero/[^"]+"', lambda mm: 'src="' + real + '"', card)
        card = card.replace("+ Keranjang", "＋ Minta Penawaran")
        href = f"https://wa.me/{WA_MAIN}?text=" + _urlquote("Halo, saya mau minta penawaran harga:\n" + name)
        card, k = re.subn(r'<div class="card-price">[\s\S]*?</div>',
                          lambda mm: f'<div class="card-price"><a class="price-wa" href="{e(href)}" target="_blank" rel="noopener">Harga via WhatsApp →</a></div>', card)
        stat["price"] += k
        card = re.sub(r'\sdata-price="[^"]*"', "", card)
        card = re.sub(r'<span class="flag flag-disc">[^<]*</span>\s*', "", card)
        return card
    txt = re.sub(r'<article\b[\s\S]*?</article>', fix_card, txt)
    # gambar di luar kartu yang menunjuk aset lama → gambar produk pembanding yang ada
    for kind in ("rotary", "scroll", "inverter", "piston"):
        old_src = f'/sentra-sagara-klima/assets/img/hero/product-{kind}.webp'
        if old_src in txt and FALLBACK_IMG[kind]:
            txt = txt.replace(old_src, FALLBACK_IMG[kind]); stat["img"] = stat.get("img", 0) + txt.count(FALLBACK_IMG[kind])
    txt = txt.replace("&amp;amp;", "&amp;")
    txt = txt.replace("💬 Konsultasi Teknis Gratis &nbsp;•&nbsp; 🏆 150+ Produk HVAC Siap Kirim",
                      f"💬 Penawaran via WhatsApp &nbsp;•&nbsp; 🏆 {len(products)} Produk HVAC Siap Kirim")
    txt = ASSET_URL_RX.sub(lambda m: m.group(1) + "?v=" + VER, txt)
    if "<head>" in txt and "classList.add('js')" not in txt:       # jatuh-cadangan tanpa JS (idempoten)
        txt = txt.replace("<head>", "<head><script>document.documentElement.classList.add('js')</script>", 1)
    stat["bytes"] = len(txt) - n0
    return txt, stat

def preserve_legacy() -> int:
    """Salin halaman legacy (Sprint 2/3-A) dari checkout gh-pages sebelumnya (env SSK_LEGACY),
    lalu patch: satu tema terang, tanpa harga/JSON-LD offers, kontak CS & nama merek terbaru,
    dan aset berversi — di seluruh output (bukan aset)."""
    src_root = os.environ.get("SSK_LEGACY")
    copied = 0
    if src_root and os.path.isdir(src_root):
        for dname in LEGACY_DIRS:
            s = os.path.join(src_root, dname)
            if not os.path.isdir(s):
                continue
            shutil.copytree(s, os.path.join(OUT, dname), dirs_exist_ok=True)
            copied += sum(len(f) for _, _, fs in os.walk(os.path.join(OUT, dname)) for f in fs)
    else:
        print("INFO: env SSK_LEGACY tidak diset — halaman legacy tidak diikutsertakan")
    repl = [("Acep Sihabudin", CS_CONTACTS[0]["name"]),
            ("6281220030092", CS_CONTACTS[0]["wa"]),
            ("+62 812-2003-0092", CS_CONTACTS[0]["display"]),
            ("+6281220030092", "+" + CS_CONTACTS[0]["wa"]),
            ("Kirim ke 34 provinsi", "Kirim ke 38 provinsi"),
            ("34 Provinsi Terjangkau", "38 Provinsi Terjangkau"),
            ('data-count="34"', 'data-count="34"'.replace("34", "38"))] + STALE_REPL
    n_patch = 0; tot = {"theme": 0, "crit": 0, "price": 0, "ld": 0}; n_legacy = 0
    for root, _, files in os.walk(OUT):
        if os.path.join(OUT, "assets") + os.sep in root + os.sep:
            continue
        rel = os.path.relpath(root, OUT)
        for fn in files:
            if not fn.endswith((".html", ".xml", ".txt", ".json")):
                continue
            fp = os.path.join(root, fn)
            with open(fp, encoding="utf-8") as f:
                txt = f.read()
            new = txt
            is_hub = rel.replace(os.sep, "/") in {f"r/{g}" for g in REFRIGERANTS} and fn == "index.html"
            if fn.endswith(".html") and rel.split(os.sep)[0] in LEGACY_DIRS and not is_hub:   # hub r/<ref>/ dibangun baru, bukan legacy
                new, st = patch_legacy_html(new); n_legacy += 1
                for k in tot: tot[k] += st[k]
            for a, b in repl:
                if a in new:
                    n_patch += new.count(a)
                    new = new.replace(a, b)
            if new != txt:
                with open(fp, "w", encoding="utf-8") as f:
                    f.write(new)
    if n_patch:
        print(f"PATCH: {n_patch} referensi kontak/provinsi/nama lama diganti")
    print(f"LEGACY: {n_legacy} halaman di-patch — tema {tot['theme']} · crit {tot['crit']} · harga kartu {tot['price']} · JSON-LD offers {tot['ld']}")
    return copied

# ================= MAIN =================
landing_pairs = []
def main():
    global landing_pairs
    if os.path.exists(OUT): shutil.rmtree(OUT)
    os.makedirs(OUT)
    # pasangan kategori × merek dengan >= 3 produk
    groups = defaultdict(list)
    for p in products:
        if p["_cat_slug"] and p["_brand_slug"]:
            groups[(p["_cat_slug"], p["_brand_slug"])].append(p)
    landing_pairs = [k for k, v in groups.items() if len(v) >= 3]

    build_home()
    build_katalog()
    for c in categories: build_category(c)
    for b in brands: build_brand(b)
    for cs, bs in landing_pairs: build_landing(cs, bs, groups[(cs, bs)])
    for p in products: build_product(p)
    build_articles()
    build_statics()
    build_kalkulator()
    build_faq()
    build_merek_index()
    build_refrigerant_hubs()
    build_bandingkan()
    build_seo_files()
    copy_assets()
    make_og_image()
    make_icons()
    preserve_legacy()

    n_pages = sum(1 for r, _, fs in os.walk(OUT) for f in fs if f.endswith(".html"))
    print(f"DONE: {n_pages} halaman HTML, {len(landing_pairs)} landing programmatic, sitemap {8 + len(categories) + len(brands) + len(landing_pairs) + len(products) + len(articles) + len(LEGACY_SITEMAP_URLS)} URL")

if __name__ == "__main__":
    main()

