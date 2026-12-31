<a id="atas"></a>
<div align="center">

<img src="assets/img/brand/icon-512.png" alt="SENTRA SAGARA KLIMA — Pusat Kompresor, AC & Spare Part HVAC" width="150" />

# SENTRA SAGARA KLIMA — CMS v4.0.0 «BIRU SAGARA»

**GOD MODE NEXUS** — *CMS PHP murni paling lengkap untuk toko kompresor, AC & spare part HVAC: 740 produk × 3 bahasa × 4 feed marketplace × asisten AI × PWA — jalan di shared hosting mana pun.*

[![Versi](https://img.shields.io/badge/versi-v4.0.0_BIRU_SAGARA-0B3FD6?style=for-the-badge&labelColor=0A1633)](#-yang-baru-di-v400-biru-sagara--satu-warna-satu-tema-tanpa-harga)
[![PHP](https://img.shields.io/badge/PHP-8.1%2B-777bb3?style=for-the-badge&logo=php&logoColor=white)](#persyaratan)
[![DB](https://img.shields.io/badge/DB-MySQL__atau_SQLite-4479a1?style=for-the-badge)](#-instalasi-5-menit)
[![Bahasa](https://img.shields.io/badge/i18n-ID_·_EN_·_中文-e4002b?style=for-the-badge)](#-tiga-bahasa)
[![AI](https://img.shields.io/badge/AI-Asisten_Sagara-0e7490?style=for-the-badge)](#-asisten-ai-sagara-god-mode)
[![Feed](https://img.shields.io/badge/Feed-4_Marketplace-b45309?style=for-the-badge)](#-feed-marketplace--merchant-center)
[![PWA](https://img.shields.io/badge/PWA-Offline_Ready-15803d?style=for-the-badge)](#-pwa--performa)

**🌐 Situs live (statis): [gunaracorp.github.io/sentra-sagara-klima](https://gunaracorp.github.io/sentra-sagara-klima/) · 🏪 Toko: Harco Glodok Lt.5 Blok F10, Jl. Hayam Wuruk, Jakarta Barat**

`0 dependensi composer` · `0 build step wajib` · `0 biaya bulanan` · `90 file PHP` · `1 CSS + 1 JS storefront` · `740 produk · 69 merek · 10 kategori` · `915 halaman statis siap deploy` · `Installer web 4 langkah`

**[🚀 Mulai](#-instalasi-5-menit) · [✨ Fitur](#fitur-dari-hulu-ke-hilir) · [🤖 AI](#-asisten-ai-sagara-god-mode) · [🛒 Feed](#-feed-marketplace--merchant-center) · [🛠️ Admin](#-admin-cms) · [🔐 Login Admin](#-login-admin) · [📈 SEO](#-seo-5-lapis) · [🚢 Deploy](#-deploy) · [📔 Worklog](docs/WORKLOG.md)**

</div>

---

> **SENTRA SAGARA KLIMA CMS v4.0.0** (mesin v3.0.0 «CENDRAWASIH EMAS») adalah hasil *upgrade* besar repo ini: **seluruh fitur KOMPRESA CMS v1.23.0 «JALAK EMAS»** (repo [gunaracorp/komprenusa](https://github.com/gunaracorp/komprenusa) — yang sebelumnya merupakan gabungan sempurna dari 3 repo lama termasuk repo ini) di-port penuh, **di-rebranding total menjadi identitas Sentra Sagara Klima**, lalu **digabung kembali dengan fitur eksklusif SSK v2.0** yang hanya ada di repo ini (asisten AI Sagara, feed marketplace 4 toko, generator statis GitHub Pages). Hasilnya satu basis kode terlengkap: mesin KOMPRESA + jiwa Sagara.

## 🎉 Yang baru di v4.0.0 «BIRU SAGARA» — SATU WARNA · SATU TEMA · TANPA HARGA

> Keputusan pemilik: **satu warna merek seumur hidup, satu tema terang (tanpa siang/malam — tema ganda selalu punya bagian yang "A jelas, B jelek"), dan tidak ada harga kompresor di situs publik — penawaran selalu lewat WhatsApp CS.**

| # | Perubahan | Detail |
|---|-----------|--------|
| 1 | **Warna merek tunggal: Biru Sagara `#0B3FD6`** | Safir laut jenuh (hue ±225°). Kontras 7,79:1 di putih (AA untuk teks normal & teks putih di tombol). Biru = bahasa warna kategori HVAC (52% dari 85 logo merek yang dijual biru/cyan — diukur dari `assets/logos`). Logo/favicon/ikon PWA/OG/splash dibuat ulang; bentuk snowflake dipertahankan. |
| 2 | **Satu tema terang** | Kanvas putih, teks navy `#0A1633` (17,9:1), aksen tunggal. Tombol tema, CSS `[data-theme]`, localStorage `ssk_theme`, dan aksi "Ganti tema" dihapus dari situs statis. Efek neon (aurora gelap, salju, cursor-glow, conic border) dihapus. |
| 3 | **Tanpa harga publik** | 18.965 kemunculan harga di 951 file → **0**. Kartu/produk/katalog/keranjang/pembanding/quick view/palette/saran pencarian, `data/products.json`, JSON-LD (`offers` dihapus), filter & sort harga, feed Google Merchant lama — semuanya diganti "Harga via WhatsApp" (`wa.me/62811330857`). Keranjang menjadi **Daftar Permintaan Penawaran**. |
| 4 | **Halaman legacy ikut bersih** | 94 halaman (`kota/`, `r/`, `glosarium/`, `panduan/`, `kompatibilitas/`, `refrigerant/`) di-patch otomatis saat build: tema, crit CSS, 414 kartu harga, 335 gambar rusak (`img/hero/*` → gambar produk nyata), judul ganda-escape, sisa nama merek lama. |
| 5 | **Gambar produk dibersihkan** | 465 gambar: pita keterangan biru `#0B82D1` + garis merah dan watermark "KOMPRESA" dihapus (aset sumber disinkron; generator tetap punya deteksi idempoten). |
| 6 | **Bug diperbaiki** | Testimoni tercetak sebagai dict Python; tag artikel berisi slug; badge kartu melebar jadi baris; 3 tombol kartu bertumpuk → satu baris; badge keranjang kosong; wordmark tanpa spasi; nav pecah 2 baris; header ponsel 210px → ringkas; installer gagal "UNIQUE constraint" saat email admin = default; hitungan "Tahun Pengalaman" mencetak tahun berdiri; "151 produk" → jumlah nyata; `34` vs `38` provinsi. |
| 7 | **CMS PHP ikut satu merek** | Token `:root` + 201 warna hard-coded `sagara.css`/`admin.css` dipetakan ke ramp Biru Sagara; aset `assets/img/brand/*` (ikon, logo, lencana, splash terang) dibuat ulang; manifest `#FFFFFF/#0B3FD6`; installer terang. Smoke test 21/21 lolos. |

## 🎉 Yang baru di v3.0.0 «CENDRAWASIH EMAS» — GOD MODE NEXUS

| # | Upgrade | Detail |
|---|---------|--------|
| 1 | **Mesin KOMPRESA CMS v1.23.0 penuh** | Admin monolit modern (25 halaman), bundling, banner, penjualan, pelanggan/reseller + portal reseller, gudang multi-cabang (stok, mutasi, transfer), analitik + heatmap-lite + pengunjung first-party, audit log + error log, backup, media manager (upload progress nyata, dedupe hash, regen WebP, perbaiki izin), redirects 301/302, form-builder, draf otomatis anti mati lampu, pencari produk global, SEO analyzer |
| 2 | **Rebranding total 1.000%** | Semua string UI/prose/seed (ribuan baris, 3 bahasa) → Sentra Sagara Klima; domain `sagaraklima.web.id`; tema warna **«AURORA OCEAN»** disarikan langsung dari ikon resmi SSK (cyan `#0e7490`, teal `#0891b2`, indigo `#312e81`, navy `#050b14`); aset brand baru (ikon, logo, og-cover, splash PWA ×7) dihasilkan dari ikon resmi gh-pages |
| 3 | **Asisten AI Sagara (port SSK v2.0 Fase 9)** | Widget chat ❄️ *Tanya Sagara AI* — rule engine lokal 100% (kalkulator m²→BTU→PK, pencarian produk pintar, info garansi/kirim) + **opsional LLM** kompatibel OpenAI dengan fallback otomatis; blok **«Rekomendasi Untukmu»** di beranda dari riwayat lihat (`localStorage`, tanpa PII); auto-generate deskripsi & meta dari spesifikasi |
| 4 | **Feed Marketplace 4 toko (port SSK v2.0 Fase 8)** | `/feeds/tokopedia.tsv`, `/feeds/shopee.csv`, `/feeds/lazada.csv`, `/feeds/google-merchant.xml` — dibuat live dari 740 produk; halaman admin **Feed Marketplace** + cron auto-check harian dengan notifikasi Telegram/email |
| 5 | **Landing programmatic SEO `/k/{kategori}/{merek}`** | Port dari SSK v2.0 — halaman long-tail otomatis kategori × merek (50 landing dalam build statis) |
| 6 | **Generator statis GitHub Pages 2× lebih besar** | `tools/static-gen/build_static.py` kini membaca seed trilingual (normalisasi otomatis) → **915 halaman HTML + sitemap 1.011 URL** (sebelumnya 277 halaman); CSS situs statis di-vendor self-contained di `tools/static-gen/` |
| 7 | **Katalog naik kelas** | 151 → **740 produk** (superset katalog SSK lama — 0 SKU hilang), 42 → **69 merek**, tetap 10 kategori + 47 artikel; deskripsi marketing trilingual di-semen ulang dengan brand baru |
| 8 | **Login admin resmi** | `admin@sagaraklima.web.id` — dibuat otomatis oleh installer **dan** oleh auto-install (tanpa installer); email editor diselaraskan (`info@`/`cs@sagaraklima.web.id`) |
| 9 | **Perbaikan & hardening** | `max()` kosong di laporan pengunjung (DB segar), alias SQL di query feed admin, migrasi kunci settings AI untuk DB lama, 0 sisa string lama (audit `kompresa` = 0) |

Riwayat detail per file: **[docs/WORKLOG.md](docs/WORKLOG.md)** · Riwayat rilis warisan: **[CHANGELOG.md](CHANGELOG.md)**

---

## 📑 Daftar Isi

| &nbsp; | &nbsp; | &nbsp; |
|:---|:---|:---|
| [⚙️ Persyaratan](#persyaratan) | [🚀 Instalasi 5 Menit](#-instalasi-5-menit) | [🔐 Login Admin](#-login-admin) |
| [✨ Fitur Hulu → Hilir](#fitur-dari-hulu-ke-hilir) | [🤖 Asisten AI Sagara](#-asisten-ai-sagara-god-mode) | [🛒 Feed Marketplace](#-feed-marketplace--merchant-center) |
| [🎬 Animasi & Interaksi](#-animasi--interaksi) | [🗂️ Peta Kode](#️-peta-kode) | [🌍 Tiga Bahasa](#-tiga-bahasa) |
| [📈 SEO 5 Lapis](#-seo-5-lapis) | [🎨 Design System](#-design-system-aurora-ocean) | [🛠️ Admin CMS](#-admin-cms) |
| [🔌 API Publik](#-api-publik) | [🔐 Keamanan](#-keamanan) | [🗄️ Database](#️-database) |
| [⚡ Performa & PWA](#-performa--pwa) | [🚢 Deploy](#-deploy) | [🐳 Docker Dev](#-docker-dev) |
| [🧪 Pengujian](#-pengujian) | [🗺️ Roadmap](#️-roadmap) | [📄 Lisensi](#-lisensi) |

---

## ⚙️ Persyaratan

| Item | Nilai | Catatan |
|---|---|---|
| **PHP** | **8.1+** (diuji 8.3) | Installer menolak < 8.0; seluruh repo di-lint `php -l` — 90/90 file OK |
| **Ekstensi** | `pdo_mysql` *atau* `pdo_sqlite`, `mbstring`, `gd` (WebP), `json`, `curl` (opsional) | Semua default di shared hosting umum |
| **Database** | MySQL 5.7+ / MariaDB 10.3+ (`utf8mb4`) **atau SQLite** | SQLite = mode demo/dev tanpa server DB |
| **Web server** | Apache + `mod_rewrite` | Tanpa mod_rewrite pun jalan: mode kompatibilitas `/index.php/produk` |
| **Disk** | ± 110 MB (1.300+ foto WebP, kode, arsip data legacy) | Folder `data/` writable (755) |

## 🚀 Instalasi 5 Menit

```txt
1. Upload ZIP ke hosting (cPanel → File Manager → Extract)
2. Buka  https://domainanda.com/install.php
3. Ikuti 4 langkah: cek server → MySQL/SQLite → akun admin → selesai
   (email & password admin sudah terisi default — cukup klik lanjut)
4. Admin  : https://domainanda.com/admin/
5. Situs  : https://domainanda.com/   ← 740 produk langsung tampil
```

**Yang dibuat otomatis:** 32 tabel (utf8mb4, siap 中文) · 740 produk · 69 merek · 10 kategori · 47 artikel · halaman CMS · FAQ · testimoni · akun **admin@sagaraklima.web.id** (super admin) + 2 editor (info@/cs@) · kontak WA resmi 2 CS · pengaturan SEO · `config.php` terkunci otomatis.

**Tanpa installer?** Bila `config.php` belum ada, CMS melakukan *auto-install* saat request pertama (SQLite + seed + akun admin default) — cocok untuk demo cepat: `php -S localhost:8000 router.php` lalu buka localhost:8000.

**Tanpa MySQL?** Pilih *mode SQLite* di langkah 2 — cocok untuk demo/hosting tanpa database.

## 🔐 Login Admin

> **Panel admin:** `/admin/` (atau `/index.php/admin/` di mode kompatibilitas)

| Akun | Email | Peran |
|---|---|---|
| **Super Admin** | `admin@sagaraklima.web.id` | akses penuh (25 halaman admin) |
| Editor Info | `info@sagaraklima.web.id` | tambah/edit produk + media |
| Editor CS | `cs@sagaraklima.web.id` | tambah/edit produk + media |

- Password ketiga akun = **password yang diisi di installer** (default terisi sama seperti KOMPRESA). **WAJIB diganti** dari menu **Pengguna** setelah login pertama di production — password default juga tertas di `app/schema.php` (auto-install) dan `install.php`.
- Keamanan yang sudah built-in: `password_hash()` bcrypt, CSRF token per form, login throttle anti brute-force, idle timeout sesi 60 menit, `session_regenerate_id` saat login, whitelist kunci settings, audit log semua aksi admin.

## ✨ Fitur Hulu → Hilir

### Storefront (toko publik)
| Halaman | Isi |
|---|---|
| **Beranda** | Hero aurora + counter animasi, promo strip, kategori, produk unggulan, **🎯 Rekomendasi Untukmu (AI)**, bundling, marquee merek, terlaris, diskon, artikel, testimoni, FAQ (+JSON-LD FAQPage) |
| **Katalog `/produk`** | Filter facet dinamis (merek, kategori, harga, ketersediaan, spesifikasi teknis: refrigerant, kapasitas, voltage…), sortir, pagination |
| **Produk** | Galeri multi-gambar, spesifikasi teknis, kompatibilitas model AC, tombol WhatsApp, produk terkait, riwayat lihat → rekomendasi personal |
| **Landing `/k/{kategori}/{merek}`** | Programmatic SEO — puluhan halaman long-tail otomatis |
| **Kategori & Merek** | Landing otomatis + deskripsi SEO + FAQ per kategori |
| **Bundling** | Paket produk siap jual + halaman detail bundle |
| **Bandingkan `/bandingkan`** | Pembanding maks 3 SKU (localStorage) |
| **Favorit `/favorit`** | Wishlist lokal (localStorage, tanpa akun) |
| **Insights `/artikel`** | 47 artikel HVAC (markdown), tag, kategori, terkait otomatis, RSS `feed.xml` |
| **Area `/area-layanan`** | Wilayah layanan kirim (data `assets/data/wilayah.json`) |
| **Reseller `/reseller`** | Program reseller + **portal reseller** (registrasi → persetujuan admin → harga khusus) |
| **Keranjang & Checkout** | Order tersimpan ke DB + invoice di admin + konfirmasi WhatsApp |
| **Kontak** | Form pesan (rate-limited) + 2 kontak WA resmi + peta |
| **Tentang** | Profil perusahaan trilingual + statistik |
| **Bilingual+** | UI ID/EN/中文 (`?lang=en` / `?lang=zh`), konten produk trilingual |

### Model transaksi
Harga tidak ditampilkan di storefront CMS (kebijakan grup — CTA WhatsApp quote) **kecuali** di feed marketplace & Google Merchant (harga wajib di sana). Keranjang berfungsi sebagai *quote cart*: order masuk ke admin → tim CS follow-up WhatsApp. (Situs statis gh-pages menampilkan harga — model retail.)

### SEO Engine (5 lapis)
- ✅ Meta title/description per halaman + template otomatis + SEO analyzer di admin
- ✅ Open Graph + Twitter Card (og-cover SSK)
- ✅ JSON-LD: `Store`, `WebSite`+SearchAction, `Product`+`Offer`+`AggregateRating`, `Article`, `BreadcrumbList`, `ItemList`, `FAQPage`
- ✅ `sitemap.xml` dinamis + `sitemap-index` + `sitemap-gambar.xml` + `robots.txt` + `llms.txt`
- ✅ Canonical + redirect manager 301/302 di admin + IndexNow key
- ✅ Gambar WebP + lazy loading + cache header + hreflang 3 bahasa

## 🤖 Asisten AI Sagara (God Mode)

| Kemampuan | Cara kerja |
|---|---|
| **Widget chat** ❄️ | Tombol melayang kiri-bawah setiap halaman storefront; panel chat dengan chip saran |
| **Kalkulator PK** | "AC untuk ruangan 24 m²" → hitung BTU (±600 BTU/m² tropis) → rekomendasi PK terdekat dari katalog |
| **Pencari produk** | Tokenisasi pesan → skor judul/SKU/merek/kategori/spesifikasi → kartu produk dalam chat |
| **Intent katalog** | chiller, kompresor, spare part, condensing unit, evaporator → jawaban pakar + produk |
| **Intent layanan** | garansi, retur, kirim, kontak, servis → jawaban dari settings toko |
| **LLM opsional** | Isi `ai_endpoint` + `ai_key` (kompatibel OpenAI) di Pengaturan → jawaban LLM dengan katalog sebagai konteks; gagal/absen → otomatis fallback ke rule engine |
| **Rekomendasi Untukmu** | Riwayat 20 produk terakhir lihat (localStorage) → blok beranda "🎯 Rekomendasi Untukmu" via `/api/recommend` |
| **Auto-generate konten** | `ai_generate_product()` menyusun deskripsi + meta title/description dari spesifikasi produk |

Semua endpoint AI: `POST /api/sagara` · `POST /api/recommend`. Nonaktifkan widget: Pengaturan → hilangkan centang *Asisten AI Sagara*.

## 🛒 Feed Marketplace & Merchant Center

1 sumber data (740 produk) → 4 feed live:

| Feed | URL | Format |
|---|---|---|
| Tokopedia | `/feeds/tokopedia.tsv` | TSV + BOM (template Seller Center) |
| Shopee | `/feeds/shopee.csv` | CSV + BOM |
| Lazada | `/feeds/lazada.csv` | CSV generik |
| Google Merchant | `/feeds/google-merchant.xml` | RSS `g:` XML |

Halaman **Admin → 🛒 Feed Marketplace** menampilkan URL siap tempel + panduan tiap marketplace. `cron/feeds.php` (cPanel cron harian) menguji keempat feed (HTTP 200 + isi > 300 byte) dan menotifikasi Telegram/email bila rusak; log di `data/logs/feed-check.log`.

## 🎬 Animasi & Interaksi

10 animasi `@keyframes` + 10 interaksi JS vanilla (scroll-reveal `IntersectionObserver`, orb drift, marquee, counter, tilt, drawer aksesibel, bottom-nav mobile, pencari global Ctrl+K di admin, heatmap-lite, live badge pengunjung) — semuanya hormat `prefers-reduced-motion` dan **progressive enhancement**: JS mati = konten tetap tampil (jaring pengaman insiden v1.21.x dipertahankan).

## 🗂️ Peta Kode

```
├── index.php              # Front controller (router utama, ±1.050 baris)
├── install.php            # Installer web 4 langkah (trilingual)
├── migrate.php            # Runner migrasi DB manual
├── router.php             # Dev server PHP built-in (rewrite simulasi)
├── config-sample.php      # Template config (installer menulis config.php)
├── app/
│   ├── bootstrap.php      # Konfig, DB, settings, helpers inti (SSK_VERSION…)
│   ├── schema.php         # 32 tabel + seeding resumable 740 produk
│   ├── migrations.php     # Migrasi versioned (jalan otomatis tiap request)
│   ├── models.php         # Katalog, artikel, visits, penjualan, reseller…
│   ├── helpers.php        # e(), t(), tf(), u(), money(), wa_*, upload, audit…
│   ├── seo.php            # SEO 5 lapis (sitemap, JSON-LD, hreflang, IndexNow)
│   ├── api.php            # REST API v1 publik (openapi.yaml)
│   └── sagara.php         # ★ v3.0.0: all_products_ssk + feed 4 marketplace + AI Sagara
├── admin/
│   ├── index.php          # Panel admin (±2.470 baris, 25 halaman)
│   ├── layout.php         # Sidebar + topbar + dark/light
│   └── views/             # dashboard, produk, gudang, penjualan, pelanggan,
│                          # banner, bundling, feeds★, analitik, heat,
│                          # pengunjung, seo, audit, logs, media, users, …
├── views/                 # Storefront (layout, home, catalog, product, cart,
│                          # bandingkan, favorit, bundling, area, reseller,
│                          # portal, kontak, tentang, artikel, 404…)
├── lang/                  # id.php · en.php · zh.php · installer.php
├── assets/
│   ├── css/sagara.css     # Design system «AURORA OCEAN» storefront
│   ├── css/admin.css      # Tema admin terang + gelap
│   ├── js/sagara.js       # Interaksi storefront (±1.000 baris)
│   ├── js/sagara-ai.js    # ★ Widget asisten AI Sagara (self-contained)
│   ├── dist/              # Hasil tools/minify.php
│   ├── img/               # 1.300+ foto produk WebP + brand SSK
│   ├── logos/             # 69 logo merek
│   └── data/wilayah.json  # 500+ wilayah layanan
├── data/
│   ├── seed/              # products/brands/categories/articles/faqs/…
│   └── logs/              # app.log (JSONL), php-error.log, feed-check.log
├── cron/                  # backup.php · feeds.php★ · report.php-style weekly
├── tools/
│   ├── smoke_test.php     # 21 cek pasca-deploy (semua lolos di v3.0.0)
│   ├── build-demo.php     # Snapshot statis 3 bahasa → folder gh-pages
│   ├── static-gen/        # ★ Generator statis GitHub Pages (915 halaman)
│   ├── minify.php · check_links.php · weekly_report.php · backup_cron.php
├── docker/                # Dockerfile + php.ini (dev)
├── docs/                  # WORKLOG · TUTORIAL-LENGKAP · PANDUAN-* · openapi.yaml
└── .cpanel/               # deploy.sh · autopull.sh · rollback.sh (Tier 1–3)
```

★ = baru di v3.0.0

## 🌍 Tiga Bahasa

UI + konten produk/artikel/FAQ/halaman dalam **Indonesia / English / 中文** — switch `?lang=en` / `?lang=zh`, terdeteksi otomatis, hreflang lengkap, `tf()` dengan rantai fallback `lang aktif → id → en → zh`. Sesi & URL subbahasa (`/en/…`) didukung (`sublang_urls`).

## 📈 SEO 5 Lapis

1. **On-page**: meta per halaman, template judul kategori, SEO analyzer (admin), breadcrumb.
2. **Structured data**: JSON-LD lengkap (Store/Product/Article/FAQ/ItemList/Breadcrumb) + `openingHours`.
3. **Sitemap**: `sitemap.xml` (dinamis, paginated `sitemap-produk-N.xml`), `sitemap-gambar.xml`, `feed.xml` RSS, `robots.txt`, `llms.txt`.
4. **Off-page teknis**: canonical, hreflang ×3, redirect manager, IndexNow key (`data/indexnow.key`), staging noindex otomatis (`app_env=staging`).
5. **Konten**: 47 artikel insights + landing `/k/` programmatic + FAQ per kategori.

## 🎨 Design System «SAGARA CAHAYA» (v4.0)

**Satu warna merek — Biru Sagara `#0B3FD6` — di atas kanvas putih, dengan tinta navy untuk teks.** Tidak ada tema gelap/terang: satu tema, diperiksa numerik (31/31 kombinasi kontras lulus WCAG 2.2 AA — lihat `docs/BRAND-COLOR.md`).

| Token | Nilai | Peran | Kontras di putih |
|---|---|---|---|
| `--acc` / `--cyan` / `--cyan-hi` (Primary) | `#0B3FD6` | Identitas, CTA, tautan | 7,79:1 |
| `--brand-deep` / `--acc3` | `#082B9C` | Hover, teks aksen kuat, ujung gradien satu-rona | 11,4:1 |
| `--brand-bright` | `#3D74FF` | Ikon/dekor/teks besar saja | 4,09:1 (≥3:1 non-teks) |
| `--heading` | `#0A1633` | Judul | 17,9:1 |
| `--txt` / `--text` | `#1E2A47` | Teks isi | 14,2:1 |
| `--dim` / `--text-dim` | `#526180` | Teks sekunder | 6,2:1 |
| `--brand-50` / `--brand-100` | `#EDF2FF` / `#D8E2FF` | Panel tint / border merek | dekoratif |
| `--line-strong` | `#7F8BA8` | Border input & tombol ghost | 3,4:1 (1.4.11) |
| `--wa` + `--wa-text` | `#25D366` + `#062D17` | Tombol WhatsApp (teks gelap, tepi `#1F7A47`) | 7,6:1 |
| Semantik | `#067647` / `#B54708` / `#D92D20` | sukses / peringatan / error (selalu dengan ikon+label) | 5,7 / 5,4 / 4,8:1 |

Aturan pakai: Biru Sagara = CTA, tautan, ikon aktif, strip merek; **tidak** untuk blok besar selain pita penawaran/kartu hero; hijau WhatsApp hanya untuk tombol WA; netral (putih/navy) ≥ 60% halaman. Font system (tanpa webfont), radius 16/10px.

## 🛠️ Admin CMS

| Modul | Isi |
|---|---|
| **Dashboard** | KPI (produk/artikel/halaman/pesan/pengunjung live), grafik 30 hari, produk terpopuler |
| **Produk** | CRUD + spesifikasi key-value + multi-upload gambar (progress XHR nyata, dedupe sha1, nama file SEO) + harga grosir tier + badge + SEO per produk + deteksi duplikat SKU/slug + import/export CSV + auto-generate deskripsi (AI) |
| **Kategori & Merek** | CRUD + logo + deskripsi trilingual + FAQ per kategori |
| **Artikel & Halaman** | Editor markdown + TOC + tag + draf otomatis (anti mati lampu) |
| **Bundling & Banner** | Paket produk + banner promosi |
| **Penjualan** | Order workflow (baru → dikonfirmasi → dikirim → selesai → batal) + invoice cetak + WA ke pelanggan |
| **Pelanggan / Reseller** | Database pelanggan + program reseller (persetujuan, harga khusus, portal) |
| **Gudang** | Multi-cabang: stok, mutasi, transfer antar gudang |
| **Feed Marketplace** ★ | URL 4 feed + panduan + cron check |
| **Analitik & Pengunjung & Heatmap** | Grafik funnel, konten top, kunjungan first-party tanpa PII, heatmap-lite scroll/klik |
| **SEO Center** | Meta default, redirect manager, IndexNow, analisis halaman |
| **Media** | Drag & drop, regen WebP, perbaiki izin file sekali klik, dedupe hash |
| **Pesan, Audit, Logs, Backup, Users, Redirect, Pengaturan** | Lengkap + dark/light + pencari global |

## 🔌 API Publik

REST v1 read-only (lihat `/api-docs` + `docs/openapi.yaml`): `/api/v1/produk.json`, `/api/v1/produk/{slug}.json`, `/api/v1/kategori.json`, `/api/v1/merek.json`, `/api/v1/search?q=…`. Tambahan v3.0.0: `POST /api/sagara` (chat AI), `POST /api/recommend` (rekomendasi personal), `/api/search`, `/api/heat`, `/api/kunjungan/live`.

## 🔐 Keamanan

- Password bcrypt (`password_hash`), CSRF per form, login throttle, idle timeout, `session_regenerate_id`.
- Upload: whitelist MIME/ekstensi, `is_uploaded_file`, folder `data/uploads` non-PHP (`data/uploads/.htaccess`), chmod 0644/0775 otomatis.
- SQL: PDO prepared statements 100%.
- Secrets opsional di luar webroot (`env_file` — pola `.env`).
- Staging mode → `X-Robots-Tag: noindex` otomatis + banner admin merah.
- **Catatan:** password admin default tertulis di installer/schema (permintaan pemilik, pola sama seperti repo KOMPRESA). **Ganti password setelah login pertama** dan aktifkan izin file hosting yang benar.

## 🗄️ Database

- **MySQL** utf8mb4 (production, cPanel) atau **SQLite** (demo/dev).
- 32 tabel; **migrasi versioned berjalan otomatis tiap request** — update Git tanpa install ulang.
- Seeding resumable anti-gagal (transaksi per 100 baris, resume bila terputus).
- Backup: Admin → 💾 Backup (unduh .sql/.sqlite.gz) + `cron/backup.php` + `data/backups/`.

## ⚡ Performa & PWA

- Storefront: 1 CSS + 1 JS + gambar WebP lazy — ringan di 3G.
- PWA: manifest dinamis (shortcut 3 kategori terpopuler), service worker cache-first (aset) / network-first (halaman), halaman offline, ikon & splash SSK lengkap.
- Admin: tema gelap/terang, panel instan tanpa reload.

## 🚢 Deploy

### cPanel (production)
1. Upload + extract → buka `install.php` → selesai.
2. Opsional autodeploy: `.cpanel/` (Tier 1 webhook, Tier 2 cron `autopull.sh` ≤15 menit, Tier 3 UAPI) — lihat `docs/PANDUAN-AUTODEPLOY-CPANEL.md`.
3. Pasang cron: `backup.php` (harian), `feeds.php` (feed check), `weekly_report.php`.
4. Pasang di cPanel Git remote repo ini; pull untuk update — migrasi DB jalan otomatis.

### GitHub Pages (situs statis live)
```bash
SSK_OUT=/tmp/static-out python3 tools/static-gen/build_static.py
# → 915 halaman + sitemap 1011 URL; salin ke worktree gh-pages, commit, push
```
Generator membaca `data/seed/*.json` (trilingual — dinormalisasi otomatis). Alternatif snapshot penuh 3 bahasa: `php tools/build-demo.php --target=/path/ghpages --base=https://gunaracorp.github.io/sentra-sagara-klima`.

### Docker (dev)
```bash
docker compose up   # PHP 8.2 + volume repo → http://localhost:8000
```

## 🧪 Pengujian

```bash
php -l <semua file>                     # 90/90 OK di v3.0.0
node --check assets/js/*.js             # syntax OK
php tools/smoke_test.php --base=https://domainmu.com   # 21 cek pasca-deploy
php tools/check_links.php               # audit link internal
python3 tools/static-gen/build_static.py  # build statis GH Pages
```

Bukti pengujian lengkap v3.0.0 (smoke test 21/21, login admin, AI chat, 4 feed, 915 halaman statis, screenshot): **[docs/WORKLOG.md](docs/WORKLOG.md)**.

## 🗺️ Roadmap

Lanjutan yang tercatat di warisan repo: mysql-only hardening staging, WA gateway storefront (Fonnte/Wablas), multi-bahasa ke-4, dsb. Lihat `docs/ROADMAP-99.md` + riwayat CHANGELOG.

## 📄 Lisensi

Kode: penggunaan internal **Sentra Sagara Klima / grup GunaraCorp**. Logo & merek dagang pihak ketiga milik pemiliknya masing-masing. Warisan kode: KOMPRESA CMS (bmp · komprenusa · sentra-sagara-klima).

---

<div align="center">

**SENTRA SAGARA KLIMA** ❄️ *Pusat Kompresor, AC & Spare Part HVAC*
Harco Glodok Lt.5 Blok F10, Jl. Hayam Wuruk, Jakarta Barat · WA 0813-1651-6524 (Gugun) · 0811-3308-57 (Dewi)

[⬆ Kembali ke atas](#atas)

</div>
