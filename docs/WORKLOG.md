# WORKLOG — Diary Pembangunan SENTRA SAGARA KLIMA

## Sesi 2026-11-18 — Fase 0 → 6 (build penuh, satu tarikan napas)

### Fase 0 — Panen (hulu)
- Clone 3 repo sumber (read-only): `bmp` (242MB), `juragan-kompresor` (11MB), `komprenusa` (87MB).
- Temuan tambang: `db/custom.db` (SQLite) di masing-masing repo — bmp 120 produk + komprenusa 120 (identik) + juragan 31 produk kaya field HVAC (refrigerant, capacity, tier harga, kompatibilitas).
- Panen: **151 produk unik** (union dedupe by slug), 10 kategori, 42 merek, 47 artikel (41 dari TS group-a..h + 6 dari DB juragan), 13 testimoni, 8 FAQ, **158 kunci i18n ID/EN**, 42 logo + pustaka 58 file, **549 gambar dikonversi WebP** (26MB total).
- Script panen tersimpan sebagai artefak: `scripts/harvest.py` (bisa dijalankan ulang kapan pun).
- DONE = data ter-ekstrak 100% → `data/seed/*.json`, bisa di-seed ulang kapan pun.

### Fase 1 — Fondasi (inti CMS)
- Bootstrap: PDO dual-driver (SQLite default / MySQL via config), settings key-value, session secure (httponly+samesite), timezone Asia/Jakarta, log ke `data/logs/`.
- **Auto-install**: request pertama membuat 11 tabel + index (siap 20k row: index di category_id, brand_id, published, price, dst) + seed dari JSON.
- Helpers: e(), CSRF, money, slugify, markdown parser aman (escape-first), upload ter-validasi finfo, i18n, keranjang session, pagination.
- SEO engine: seo_head() builder + JSON-LD (Store/WebSite+SearchAction/Product+Offer+AggregateRating/Article/Breadcrumb/ItemList/FAQPage) + sitemap dinamis + robots + RSS.

### Fase 3 — Storefront (dibangun sebelum admin, urutan disesuaikan)
- 14 route publik: home, katalog, kategori, merek, landing kategori×merek (programmatic SEO), produk, artikel×2, tentang, kontak, keranjang, checkout, sukses, 404, maintenance.
- Filter facet: merek/kategori/harga + **spesifikasi dinamis** (key yang muncul ≥4 produk, ≤12 nilai unik) — replikasi "filter 110 varian" versi generik.
- Keranjang session → checkout → orders + order_items + auto-kurangi stok + kode SSK-YYMMDD-XXXX + WA deep-link.
- Tema **Aurora Glass**: aurora blob animasi, glass header sticky, scroll-reveal (IO), counter animasi, orb+snow float, marquee merek, card hover glow, wa-float pulse — semua CSS murni + app.js ~6KB. `prefers-reduced-motion` dihormati.

### Fase 2 — Admin CMS
- Auth: setup screen admin pertama (kalau tabel users kosong) → login password_hash + sleep(1) anti brute-force + session regenerate.
- **CRUD engine generik** (`admin/crud.php` + `admin/resources.php`): 8 resource (produk, kategori, merek, artikel, testimoni, FAQ, redirect, user) lewat definisi field — tipe: text/number/price/select/checkbox/slug/image/multiimage/kv/list/tiers/datetime/password + validasi unik (deteksi duplikat SKU/slug/email).
- Dashboard: revenue, pesanan, grafik bar 14 hari (CSS), low-stock, top-viewed, pesanan terbaru.
- Orders: filter status, detail, update status, **cetak invoice** (print CSS), tombol WA pelanggan.
- Import CSV: template download, upsert by SKU, laporan inserted/updated/skipped + error per baris. Export CSV semua produk.
- Media library (scan uploads/), Pesan CS (mark read), Pengaturan (identitas/kontak/SEO/transaksi/maintenance).

### Fase 5 — Smoke test (PHP 8.3 statis, cli-server)
Ditemukan & diperbaiki (semua via test nyata, bukan tebakan):
1. Parse error `"{$s = ...}"` di interpolasi string → dipisah variabel.
2. `strtotime(int)` fatal saat seed (publishedAt juragan berupa timestamp ms) → normalisasi ISO.
3. **/admin dilayani homepage**: PHP cli-server memetakan `/admin` → `SCRIPT_NAME=/admin/index.php`, resolver route mencuri prefix → base_url dir disanitasi (cli-server = root) + admin dipasang sebagai branch di front controller (juga memperbaiki production Apache!).
4. `admin_page()` didefinisikan di layout tapi dipanggil sebelum include → fatal redeclare/move: definisi dipindah ke `admin/index.php`.
5. `require` bootstrap dua kali (front + admin) → fatal redeclare → `require_once`.
6. **Kolom `images` hilang di tabel products** → semua produk tanpa gambar. Kolom ditambah + migrasi ringan `ALTER TABLE` idempotent + seed menyimpan images.
7. CSV import error `no column named images` — sama akar dengan #6.
8. Redirect `/admin` dobel (`/admin/admin`) — sama akar dengan #3.

Hasil akhir: **18/18 route 200**, alur nyata teruji: setup admin → login → dashboard → list produk → form edit → keranjang → checkout → order muncul di admin → import CSV 2 produk baru → halaman produk hasil import 200 → sitemap 213 URL → lang switch → 404.

### Fase 6 — Dokumentasi & rilis
- README.md, DEPLOY.md (cPanel step-by-step + SOP + troubleshooting), docs/DECISIONS.md, docs/LEARN.md.
- Commit checkpoint + push ke `github.com/gunaracorp/sentra-sagara-klima`.

### Di fase ini kamu bisa pelajari:
1. **Front controller pattern** — satu `index.php` menerima semua request dan memilihkan halaman; ini konsep yang dipakai Laravel/Filament juga, cuma di sini versi telanjangnya.
2. **Migrasi idempotent** — `ALTER TABLE` yang boleh gagal (kolom sudah ada) bikin schema berkembang tanpa merusak data lama.
3. **Debug dari bukti, bukan teori** — kasus `/admin` homepage butuh trace `SCRIPT_NAME` di log untuk ketemu; teori saja putar-putar.

---

## 2026-12-02 — v2.0 "GOD MODE TIER MAX" (Website Live + Aurora-2 + Super Tools)

### Keputusan database: MySQL (bukan Postgres)
Alasan: cPanel yang dipakai berbasis MySQL/MariaDB native (phpMyAdmin, backup cPanel,
cron, wizard user DB). PHP+PDO+MySQL adalah stack paling stabil di shared hosting;
Postgres di cPanel sering setengah-dukung dan tidak ada fitur yang kita butuhkan
dari sana (CTI/jsonb analytics bukan kebutuhan toko kompresor). Skema migrasi = Step 63 roadmap.

### Website LIVE (GitHub Pages)
- Branch `gh-pages` = situs live; `main` = CMS + generator (`tools/static-gen/`).
- 273 halaman pre-render; validasi otomatis: 0 link mati, 0 asset hilang, 0 path tanpa prefix.
- Link rewriter konten lama: 60+ URL struktur situs lama (`/insights/…`, `/produk/kategori/…`)
  dipetakan ke struktur baru; rute mati → katalog.
- 2 bug path gambar tertangkap sebelum rilis (tanpa prefix Pages) → fix satu titik (`with_prefix`).

### v2.0 — Aurora-2 Visual Engine (ringan, tanpa framework)
- Theme toggle dark/light via CSS variables (`html[data-theme=light]` override `:root`).
- Scroll progress bar, cursor spotlight (pointer:fine), kartu 3D tilt, tombol shine sweep,
  border conic berputar untuk kartu HOT, reveal staggered, typewriter rotasi, snowfall canvas
  hemat (pause saat tab hidden), View Transitions CSS, `prefers-reduced-motion` penuh.

### Super Tools (fitur unik di niche kompresor)
- `/kalkulator/`: BTU/PK/HP/TR + estimasi daya & biaya bulanan + konverter satuan + tabel refrigerant.
- `/bandingkan/`: pembanding 4 produk (tombol ⇄ di kartu & halaman produk).
- Command palette Ctrl+K: fuzzy search produk + halaman + aksi (data `data/pages.json`).
- `/merek/` A–Z (42 merek), `/faq/` + FAQPage schema, quick view modal, 404 v2 (search + terlaris).

### PWA
- manifest + ikon 192/512/maskable (PIL), service worker offline shell (precache aset inti,
  network-first HTML), prefetch saat hover.

### Pembelajaran
1. **Pre-render > render runtime untuk SEO**: 273 HTML statis lebih cepat & aman di hosting gratis.
2. **Prefix base URL** harus satu sumber kebenaran — validator harus mengecek SEMUA path absolut,
   bukan hanya yang ber-prefix (bug lolos validasi pertama).
3. **Animasi ringan**: transform/opacity saja, pause di background tab, hormati reduced-motion —
   "full futuristik tapi tetap 60fps di HP kentang".

## 2026-12-02 — Sprint 2 (Fase 4–5): Kedalaman Data + Kepercayaan → 36/99 step

### Halaman baru (semua dari data nyata, tanpa improvisasi)
- `/kompatibilitas/` — matriks AC↔kompresor dari field `compatible` (31 unit terverifikasi)
  + cross-reference merek×refrigerant dihitung otomatis dari specs. CTA "tanya CS" utk model yang tak ketemu.
- `/glosarium/` — 105 istilah HVAC (6 kategori) + pencarian instan & filter kategori (client-side).
- `/panduan/` — 8 panduan kategori (kompresor, AC split, refrigerant, spare part, chiller/VRF,
  mesin pendingin, evaporator/kondensor, oli & cairan): alat → langkah → tabel gejala/penyebab/tindakan → tip lapangan
  + 3 diagram wiring SVG edukatif (kapasitor, relay+overload, termostat) dgn disclaimer nameplate.

### Halaman produk (151 halaman)
- Tombol 🖨 "Cetak Datasheet" → print stylesheet khusus (bersih, hitam-putih, tanpa chrome situs) — datasheet PDF tanpa biaya generate.
- Sticky buy bar mobile: muncul via IntersectionObserver saat prod-cta keluar viewport; harga + keranjang + WA.
- Juga: nav & footer + toolkit strip home bertambah (8 kartu, ada kartu ⌘K yang membuka command palette).

### Validasi
- node --check JS ✓ · 280 halaman, sitemap 277 URL · 0 link mati · 0 path tanpa prefix ·
  smoke test: glosarium 105 item render, panduan 8 kartu, stickyBuy+Cetak muncul di produk contoh · screenshot kompatibilitas OK.

### Pembelajaran
1. **Data nyata > konten dibuat-buat**: matriks & cross-ref digenerate dari seed — update CMS otomatis ikut ter-update.
2. **Print CSS + visibility trick** (`[data-print-keep]`) lebih murah daripada generate 151 PDF statis.
3. Komit kecil, push sering — permintaan pemilik; deploy_ssk.sh jadi satu tombol.
