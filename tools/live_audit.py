#!/usr/bin/env python3
"""live_audit.py — audit seluruh URL sitemap di situs live GitHub Pages.
Pakai: python3 -I live_audit.py <base_url> <commit_sha> <laporan.json>
Memeriksa: status HTTP, harga "Rp <angka>", tombol tema di DOM, penanda js, versi aset lama,
Keunggulan produk rusak. Menulis ringkasan JSON."""
import collections, concurrent.futures as cf, json, re, sys, time, urllib.request

BASE, COMMIT, OUT = sys.argv[1], sys.argv[2], sys.argv[3]
sm = urllib.request.urlopen(BASE + "/sitemap.xml", timeout=30).read().decode()
urls = re.findall(r"<loc>([^<]+)</loc>", sm)


def chk(u):
    err = None
    for _ in range(3):
        try:
            r = urllib.request.urlopen(urllib.request.Request(u, headers={"Cache-Control": "no-cache"}), timeout=40)
            return u, r.status, r.read()
        except Exception as ex:  # noqa: BLE001 — dicoba ulang
            err = ex
    return u, getattr(err, "code", "ERR"), b""


t0 = time.time()
with cf.ThreadPoolExecutor(16) as ex:
    res = list(ex.map(chk, urls))

bad, prices, tog, nojs, old, featbad, nonhtml, html = [], [], [], [], [], [], 0, 0
for u, s, b in res:
    p = u.replace(BASE, "")
    head = b.lstrip()[:15].lower()
    if not (head.startswith(b"<!doctype") or head.startswith(b"<html")):
        nonhtml += 1
        if s != 200: bad.append((p, s))
        continue
    html += 1
    t = b.decode("utf-8", "replace")
    if s != 200: bad.append((p, s))
    n = len(re.findall(r'Rp\s?[\d][\d.,]{2,}', t))
    if n: prices.append((p, n))
    if re.search(r'<[^>]*class="[^"]*\btheme-toggle\b', t): tog.append(p)
    if "classList.add('js')" not in t: nojs.append(p)
    if re.search(r'\?v=[0-4]"', t): old.append(p)
    if re.search(r"✨ (id|en|zh)<", t): featbad.append(p)

print(f"sitemap: {len(urls)} URL | diaudit {len(res)} | HTML {html} | non-HTML {nonhtml} | waktu {time.time() - t0:.0f} dtk")
print("status != 200:", len(bad), bad[:8])
print("halaman HTML berharga (Rp <angka>):", len(prices), prices[:5])
print("tombol tema di DOM:", len(tog), tog[:5])
print("tanpa penanda js:", len(nojs), nojs[:5])
print("masih aset v<=4:", len(old), old[:5])
print("Keunggulan rusak (id/en/zh):", len(featbad), featbad[:5])
json.dump({"tanggal": time.strftime("%Y-%m-%d"), "commit_gh_pages": COMMIT, "url_sitemap": len(urls),
           "html": html, "non_html": nonhtml, "non_200": [list(x) for x in bad],
           "html_berharga": [list(x) for x in prices], "toggle_dom": tog, "tanpa_penanda_js": nojs,
           "aset_lama": old, "keunggulan_rusak": featbad},
          open(OUT, "w"), indent=1)
