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

## 2026-12-02 — Sprint 3 (Fase 6 + Fase 3): Dominasi SEO & Performa → 45/99 step

### Sprint 3-A — Programmatic SEO (step 53, 54)
- 51 landing `/r/<refrigerant>/<merek>/` digenerate dari data specs nyata (R32/R410A/R404A/R134a/R22 × merek) + hub `/refrigerant/` (51 chip link).
- 38 landing `/kota/<provinsi>/` sesuai pemekaran 2022 (sebelumnya teks situs salah tulis "34 provinsi" → kini 38 dinamis) + hub `/kota/`. Konten faktual: tidak ada janji durasi/ongkir spesifik — estimasi via CS.
- Sitemap: 277 → 368 URL. All texts "34 provinsi" kini dinamis dari PROVINCES.

### Sprint 3-B — Schema, feed & struktur (step 57, 59, 60, 61, 62)
- SearchAction/sitelinks searchbox terverifikasi sudah aktif sejak v1 (57).
- `/feeds/google-merchant.xml` — 151 produk (harga, stok, brand, condition) siap untuk Merchant Center (61).
- IndexNow: key file `<key>.txt` di root + `indexnow_urls.txt` (11 URL) untuk auto-submit Bing/Yandex tiap deploy (62).
- Internal linking otomatis: 47/47 artikel — kemunculan pertama nama kategori/merek dalam paragraf → link internal; skip paragraf yang sudah punya <a> (59).
- Heading silo audit: normalizer otomatis (heading tidak boleh naik >1 level) → 371 halaman 0 pelanggaran; card-name h3→div, art-title h3→p, glos-sec/panduan/value-card h3/h4→h2 (60).

### Sprint 3-C — Performa (step 32, 33)
- Ternyata aset produk/kategori/hero SUDAH 100% WebP sejak v1 (597 file) — 32 terpenuhi alami; helper `pic()` `<picture>` adaptif ditambahkan untuk aset jpg/png baru.
- Critical CSS ±3KB inline `<style id="crit">` di semua halaman (hero/header tanpa FOUC) — screenshot verifikasi visual OK (33).
- Service worker bump v3-0 + precache /refrigerant/ & /kota/.

### Validasi
- 0 link mati · heading audit 0 pelanggaran · feed 151 item 88KB · crit CSS 1 per halaman · screenshot home OK.

### Catatan jujur
- Step 31/58 (Lighthouse/CWV) butuh audit Chrome/PSI nyata — optimasi manual sudah berjalan, angka menyusul.
- sameAs (57) menunggu URL sosial resmi; weight/dimension (56) menunggu data supplier; EN tree (55) sprint 4 dengan perhatian kualitas terjemahan.

## 2026-12-03 — Sprint 4 (Fase 7): CMS & MySQL siap cPanel → 53/99 step

### Yang ditemukan
- Repo ternyata sudah membawa CMS PHP lengkap dari proyek asal (front controller + admin panel + dual-driver SQLite/MySQL + i18n id/en) — Sprint 4 jadi UPGRADE, bukan bangun dari nol.

### 4-A — Fondasi (63, 64)
- Skema: tabel baru `audit_log` + `api_keys` (dual-driver, ikut auto-install).
- `audit_log()` helper (helpers.php) — tidak boleh mematahkan aplikasi (try/catch).
- Settings default baru: `2fa_enabled`, `backup_token`. `.env.example` + DEPLOY.md revisi (A–H).

### 4-B — Admin & API (65, 66, 67, 70)
- **Bulk edit generik** (list.php + dispatcher): publish/unpublish/unggulan/hapus via checkbox; form dinamis JS, CSRF, audit `bulk_*`.
- **2FA email opsional**: password benar → kode 6 digit via mail() → form verifikasi (views/admin/twofa.php); audit `login_2fa_*`; matikan via Pengaturan.
- **Audit viewer** `/admin?p=audit` + filter action; hook: login sukses/gagal/2FA, setup, logout, create/update/delete semua resource, bulk, status pesanan, settings, import, export, api key, backup.
- **REST API v1** (app/api.php + route `/api/v1`): products (pagination, filter brand/category/q, JSON-decode specs/images), detail, brands, categories, articles; auth `X-API-Key` (hash sha256, prefix identifikasi, last_used_at); kelola key di Admin → 🔑 API (generate/revoke/delete, plaintext sekali).

### 4-C — Export & backup (68, 69)
- Export CSV BOM UTF-8: per-resource (semua kolom) + pesanan lengkap dengan detail item.
- `cron/backup.php`: dump semua tabel → gzip (retensi 14) + `--images` zip uploads (retensi 7); CLI cron atau HTTP `?token=` (setting backup_token); audit 'backup'.

### Keterbatasan yang jujur
- PHP tidak tersedia di sandbox (php/dnf/yum kosong; static binary tidak didapat) → kode diuji via review sintaks manual menyeluruh, belum dieksekusi. Uji penuh (login, CRUD, bulk, 2FA, API, backup, MySQL) tinggal buka /admin di cPanel — auto-install menjalankan skema baru pada request pertama.
- Situs statis gh-pages tidak berubah → tidak ada redeploy.

### Files
- Baru: app/api.php, cron/backup.php, views/admin/{audit,api,twofa}.php, .env.example
- Ubah: app/{schema,bootstrap,helpers}.php, admin/index.php, index.php, views/admin/{layout,list,settings}.php, DEPLOY.md, ROADMAP, WORKLOG

## 2026-12-04 — Sprint 5 (Fase 8): Otomasi Bisnis → 60/99 step

### Sprint 5-A (74, 75, 80) — commit 85ff04b
- **Invoice seri otomatis (75)**: `create_order` menulis `invoice_no = INV-YYYYMMDD-00001` (id sebagai seri); halaman publik cetak `/invoice/{code}` (standalone print-HTML berlogo, auto-print) + link di admin order-detail.
- **Surat penawaran (74)**: `/penawaran` dari keranjang — nomor QTN, logo, berlaku 7 hari, tabel harga, catatan PPN/ongkir/grosir, CTA WA + tombol cetak PDF (browser print; PDF server-side menyusul bila butuh).
- **Email transaksional (80)**: `send_mail()` + template per status (baru/dikonfirmasi/dikirim/selesai=review/batal); dikirim saat checkout & saat admin ubah status; ter-audit `email_order`.

### Sprint 5-B (71, 73, 76, 82) — commit kedua
- **Reorder point (76)**: kolom `products.reorder_point` (migration ringan), field admin, dashboard stok kritis dinamis (`CASE`), notifikasi email+WA saat stok menembus batas setelah order.
- **WA gateway (73)**: `wa_gateway_send()` webhook POST kompatibel Fonnte/Wablas (Pengaturan → 🤖 Otomasi); notif pesanan baru + stok kritis + laporan.
- **Laporan mingguan (82)**: `cron/report.php` — penjualan 7 hari, terlaris, stok kritis → email + WA + arsip `data/reports/` retensi 12; cron/HTTP token (pakai backup_token).
- **Media manager v2 (71)**: resize otomatis ≤1600px saat upload (GD, skip gif/svg), tombol batch resize, saran alt-text dari nama file di media library.

### Fix penting pre-existing (bonus)
- **MySQL reserved `key`**: semua query settings kini pakai backtick `` `key` `` (SQLite & MySQL kompatibel) — jalur driver mysql kini konsisten.
- **Migration ringan di DB lama**: sebelumnya hanya jalan saat install() pertama; sekarang `migrate_light()` dipanggil setiap request dari bootstrap → kolom baru (reorder_point, invoice_no) otomatis ada di DB lama.
- `INSERT OR IGNORE` → fallback `INSERT IGNORE` (MySQL) di seeding settings.

### Keterbatasan yang jujur
- PHP runtime tak tersedia di sandbox → verifikasi via php-parser (20/20 file lolos) + review manual; email/WA/GD/cron diuji live di cPanel.
- PDF invoice/penawaran = cetak browser (print-optimized); server-side PDF menunggu kebutuhan nyata.
- Situs statis gh-pages tidak berubah → tanpa redeploy.

## 2026-12-04 — Sprint 6: GOD MODE Installer + Feed Marketplace + Tracking → 64/99, Fase 8 TUNTAS

### Sprint 6-A — GOD MODE Installer (bonus di luar step)
- `install.php`: wizard 3 langkah (syarat server → database → toko & admin), gaya WordPress 5-minute install.
  - SQLite = 0 database; MySQL cPanel = 1 database + 1 user (jawaban untuk pemilik toko).
  - God mode: **auto CREATE DATABASE** bila user punya hak, tulis config.php otomatis, schema 13 tabel + seed + akun admin + settings toko sekaligus, `install.lock` pengaman, deteksi "sudah terinstall".
- `PANDUAN-INSTALL.md`: jalur A (SQLite) & B (MySQL cPanel step-by-step), checklist pasca-install, troubleshooting, perbandingan vs WordPress.

### Sprint 6-B (77, 78)
- **Feed marketplace 1 sumber data (77)**: `/feeds/tokopedia.tsv` (BOM+TSV), `/feeds/shopee.csv`, `/feeds/lazada.csv`, `/feeds/google-merchant.xml` (RSS g:) — semua live dari produk aktif, selalu segar. Halaman Admin → 🛒 Feed Marketplace berisi URL + cara aktivasi tiap marketplace.
- **Auto-check harian (78)**: `cron/feeds.php` uji 4 feed (HTTP 200 + ukuran) → alert email/WA bila rusak; log `data/logs/feed-check.log`. Merchant Center cukup diset *scheduled fetch* sekali.

### Sprint 6-C (79, 81)
- **GA4 + Meta Pixel (79)**: field `ga4_id` & `meta_pixel_id` di Pengaturan → tag di-inject otomatis di layout; klik link WhatsApp dicatat sebagai `whatsapp_click` (gtag) & `WhatsAppClick` (fbq) — konversi terukur.
- **Retargeting dinamis (81)**: halaman produk mengirim `ViewContent`/`view_item` (content_ids=SKU, value=harga) → audiens remarketing Meta/Google siap dibuat.
- Nol impact saat ID kosong (tag tak dimuat sama sekali — tetap cepat).

### Verifikasi
- php-parser OK untuk semua file baru/ubah (installer, feeds, cron, layout, produk, settings, bootstrap).
- Tanpa PHP runtime di sandbox → uji live di cPanel (installer, feed URL, cron, tag tracking).

## 2026-12-04 — SEO ENGINE v2: Gabungan 3 Plugin WP Teratas (Rank Math + Yoast + AIOSEO), spesial kompresor besar

### Riset (jujur, dari pencarian web)
Konsensus 2025–26: **Rank Math #1** untuk kebanyakan situs (schema terlengkap, redirects, multi-keyword, versi gratis kaya) — elsner.com Dec 2026 & rankworker.com. **Yoast** terkuat di readability/metadata/image sitemap. **AIOSEO** terkuat di local SEO/OG product/sitemap. (Catatan: aioseo.com sendiri mengklaim #1 — bias vendor, diabaikan.)

### Fitur gabungan yang diimplementasikan (app/seo.php v2)
- **Rank Math-style**: Product schema diperkaya — `mpn` + `model` = kode model (mis. Bitzer CSH8573-720), `category`, `itemCondition`, `additionalProperty` (semua spesifikasi teknis: refrigerant, tegangan, daya, aplikasi...), `weight` QuantitativeValue KGM dari specs, `priceValidUntil` +1 tahun, meta keywords per produk.
- **Yoast-style**: robots `max-snippet:-1, max-image-preview:large, max-video-preview:-1`, image sitemap (6 gambar/produk + cover artikel), og:image width/height dari file, RSS alternate.
- **AIOSEO-style**: Local SEO — `openingHoursSpecification` (setting "Mo-Fr 08:00-17:00; Sa 08:00-14:00" di-parse), areaServed Indonesia, OG Product tags (`product:price/availability/brand/category/retailer_item_id`) + Twitter product data (Harga/Ketersediaan).
- **Google Merchant-ready (2024+ requirement)**: `hasMerchantReturnPolicy` (return_days dari Pengaturan, default 7 hari) + `shippingDetails` (shipping_flat IDR + deliveryTime) di tiap Offer — yang di WP butuh plugin tambahan.
- hreflang x-default + id-ID (siap EN step 55).
- Pengaturan baru: Jam Operasional, Retur (hari), Ongkir Flat — semua feed schema otomatis.

### Verifikasi
- php-parser OK ×4 file. Logika parser berat/jam/JSON-LD Bitzer CSH8573-720 diuji via mirror Python: weight 420 KGM ✓, 8 additionalProperty ✓, openingHours Mo-Fr/Sa ✓.

## 2026-12-04 — Sprint 7: Fase 9 AI GOD MODE (awal) → 67/99

### Step 83 — Asisten AI "Sagara"
- Widget chat storefront (`assets/js/sagara.js`, vanilla, mobile-first, hormat reduced-motion) + API `/api/sagara`.
- Rule engine lokal (`app/ai.php`): kalkulator luas→BTU→PK (±600 BTU/m², kelipatan 0,5), deteksi 16 merek kompresor, intent chiller/kompresor/spare part/condensing/evaporator, info harga/garansi/retur/kirim/kontak (dari settings), pencarian produk berbobot (nama+sku skor 3, specs skor 1).
- Nol biaya nol API. Opsi LLM: setting `ai_endpoint`+`ai_key`+`ai_model` (kompatibel OpenAI) — jawab LLM dengan konteks katalog 15 produk, gagal → otomatis fallback rule engine. Toggle `sagara_enabled`.
- Kartu produk di chat: gambar, brand, SKU, harga, link.

### Step 84 — Rekomendasi personal
- Riwayat lihat produk → localStorage (`ssk_viewed`, maks 20, dedup by SKU) via bridge `SSK_VIEW` di layout.
- Blok "🧠 Rekomendasi Untukmu" di home (hidden bila tanpa riwayat) ← `/api/recommend` POST skus → kartu `partials/product-card` riil (riwayat dulu, diisi produk satu kategori/merek/featured).

### Step 85 — Auto-generate deskripsi + meta
- Admin → editor produk → tombol "✨ Generate Draft Deskripsi + Meta" (`?p=product_gen`, CSRF + audit log).
- `ai_generate_product()`: 3 paragraf ID dari specs (kapasitas, refrigerant, tegangan, daya, aplikasi, suhu kerja, berat, kompatibilitas, garansi) + meta title ≤60 + meta description ≤158 dengan harga & stok. JS mengisi form (short_desc hanya bila kosong) — editor wajib review sebelum simpan.

### Verifikasi
- php-parser OK ×9 file + `node --check` sagara.js OK.
- Mirror Python: 24 m² → 14.000 BTU ≈ 1,5 PK ✓; API 422 bila pesan kosong/>500 char.
