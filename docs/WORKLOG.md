# 📔 WORKLOG — SENTRA SAGARA KLIMA CMS

> **Aturan resmi (permintaan pemilik):** setiap perubahan — sekecil apa pun — WAJIB dicatat di sini. Satu entri per sesi kerja, berisi: tanggal, versi, daftar perubahan per file, bukti pengujian, dan hasil verifikasi. Dipakai bersama CHANGELOG.md (fokus rilis) dan docs/ROADMAP-99.md (status langkah).

> **Warisan kode (lineage).** Basis kode v3.0.0 adalah **KOMPRESA CMS v1.23.0 «JALAK EMAS»** dari repo [gunaracorp/komprenusa](https://github.com/gunaracorp/komprenusa) — yang sendiri merupakan gabungan sempurna dari 3 repo lama grup GunaraCorp (`bmp`, `komprenusa`, `sentra-sagara-klima`). Riwayat sesi kerja lengkap era KOMPRESA (v1.0.0 → v1.23.0, sesi I–XX, termasuk insiden blank v1.21.x dan perbaikan izin upload v1.22–1.23) terdokumentasi di WORKLOG repo komprenusa dan CHANGELOG.md repo ini. Mulai sesi di bawah, worklog ini menjadi catatan resmi **repo sentra-sagara-klima**.

---

## Sesi 2026-12-31 (I) — v3.0.0 «CENDRAWASIH EMAS» — GOD MODE NEXUS

**Permintaan pemilik:** *upgrade sentra sagara klima — masukan semua fitur yang ada di repo kompresa (komprenusa) tapi untuk sentra sagara; buatkan admin login dengan email/password seperti yang ada di kompresa; update ke repo sentra-sagara-klima; perubahan harus detail tercatat di worklog + README terbaru super detail; update juga situs GitHub Pages.*

### Keputusan arsitektur (mengapa pendekatan ini)

- Audit kedua repo menunjukkan **keduanya berbeda garis evolusi**: `komprenusa` = KOMPRESA CMS v1.23.0 (admin monolit 2.444 baris, 32 tabel, gudang/penjualan/pelanggan/banner/portal/bundling/compare/favorit/area/PWA/PDF/QR/3 bahasa — ±13.600 baris kode inti), sedangkan `sentra-sagara-klima/main` = SSK v2.0 (arsitektur `routes/`, admin resources, AI God Mode Fase 9, feed marketplace Fase 8, static-gen gh-pages, 151 produk).
- Verifikasi data: **katalog komprenusa adalah superset katalog SSK** — 739 SKU ⊇ 150 SKU SSK (0 SKU sagara-only), 69 merek ⊇ 42, kategori identik 10, artikel identik 47. Tidak perlu konversi data.
- Keputusan: **basis = KOMPRESA CMS v1.23.0**, rebranding total ke identitas SSK, **port balik 3 fitur eksklusif SSK** (asisten AI Sagara, feed marketplace + cron check, static-gen gh-pages + landing `/k/`), admin login default resmi SSK. Semua fitur kedua garis kini ada di satu basis.

### Perubahan per file

**A. Rebranding mekanis terverifikasi (skrip `rebrand_ssk.py`, 20 aturan terurut):**
- 110 file teks disentuh: `KOMPRESA` → `SENTRA SAGARA KLIMA` (17.267× termasuk deskripsi marketing trilingual di seed), `KOMPRESA CMS` → `SENTRA SAGARA KLIMA CMS` (96×), `KompresorNusa/Kompresor Nusa` → `Sagara Klima` (70×), `kompresornusa.web.id` → `sagaraklima.web.id` (65×), `kompresa.sqlite` → `sagara.sqlite` (24×), konstanta `KOMPRESA_*` → `SSK_*` (133×), `kompresa_sess` → `sagara_sess`, SW cache `kompresa-v…` → `sagara-v3.0.0`, key localStorage (`sagara_cart_v1`, `sagara_fav_v1`, `sagara_recent_v1`, `sagara_cmp_v1`), prefix fungsi/log `sagara_*` (45×), URL Pages `gunaracorp.github.io/komprenusa` → `…/sentra-sagara-klima` (7×).
- **Audit tuntas: 0 sisa `kompresa/kompresornusa`** di seluruh file teks (grep python rekursif).
- **Perbaikan korupsi identifier akibat replace** (ditemukan & diperbaiki 100%): `window.KOMPRESA` → `window.SSK` (views/layout.php, assets/js/sagara.js, dist, build-demo.php), `$GLOBALS['KOMPRESA_CONFIG'/'__…_CONFIG_MISSING']` → `SSK_CONFIG`/`__SSK_CONFIG_MISSING` (app/bootstrap.php), env `KOMPRESA_REWRITE/_DOCKER/_DB_*/_DEBUG/_APP_ENV` → `SSK_*` (router.php, docker-compose.yml, config-sample.php, docs), `KOMPRESA_LANGS` → `SSK_LANGS` (app/seo.php, bootstrap — 2 parse error terdeteksi `php -l` dan dibereskan), dokumen `docs/ROLE-ACTIVATION-KOMPRESA.md` di-rename → `ROLE-ACTIVATION-SSK.md`, teks brand split (`KOMPRES<b>A</b>`) di sidebar admin & footer storefront → `SAGARA<b>KLIMA</b>`.
- Rename file: `assets/css/kompresa.css` → `sagara.css`, `assets/js/kompresa.js` → `sagara.js`, `assets/dist/kompresa.min.*` → `sagara.min.*`, `cek-kompresa.php` → `cek-sagara.php`, `fix-kompresa.php` → `fix-sagara.php` (+ semua referensi).

**B. Identitas & konten (`identity_ssk.py`, edit terarah):**
- `app/bootstrap.php` — tagline 3 bahasa → «Pusat Kompresor, AC & Spare Part HVAC» / «Compressor, AC & HVAC Parts Center» / 「空调压缩机与暖通配件中心」; `seo_suffix` & meta default id/en/zh ditulis ulang (kini menyebut Harco Glodok; klaim entitas hukum spesifik KOMPRESA tidak dibawa apa adanya pada meta); **WA #2 resmi SSK**: nama `Mr. Aceng Kurnia`/`628218211060` → `Ibu Dewi Indrayani`/`62811330857` (sesuai situs live SSK; WA #1 Gugun Gunara tetap).
- `lang/id.php`, `lang/en.php`, `lang/zh.php` — hero title baru, footer_about ditulis ulang (tanpa klaim trademark yang tidak dapat diverifikasi untuk brand SSK), facet label «Kompressor» → «Kompresor».
- `install.php` — default WA #2 → Dewi Indrayani; email editor default `info@/cs@sagaraklima.web.id`; email super admin default `admin@sagaraklima.web.id`; **password admin default terisi** (sama dengan pola KOMPRESA — permintaan pemilik).
- `app/schema.php` — **akun admin resmi dibuat saat auto-install**: INSERT users `Admin SENTRA SAGARA KLIMA / admin@sagaraklima.web.id / password_hash(default) / role admin` bila belum ada (sekali, idempoten); catatan keamanan WAJIB ganti password.
- `app/migrations.php` — target normalisasi nama WA #2 → `Ibu Dewi Indrayani`; **migrasi baru `202612310001-ssk-ai-defaults`**: insert kunci settings `sagara_enabled/ai_endpoint/ai_key/ai_model` (INSERT OR IGNORE, fallback MySQL INSERT IGNORE) agar DB lama ikut punya kunci v3.0.0.
- `data/seed/*.json` — poles prosa: «di SENTRA SAGARA KLIMA» → «di Sentra Sagara Klima» (heading «Kenapa pilih …?» tetap brand-shout).

**C. Tema «AURORA OCEAN» (`theme_ssk.py`) — sampling piksel ikon resmi SSK (Pillow):**
- `assets/css/sagara.css` — bg tinted cyan (`#f5fafc/#eef5f8/#e6f0f4`), line rgba(14,116,144,…), `--cyan #155e75`, `--cyan-hi #0e7490` (kontras 4,6:1), heading `#0c4a6e`, grad `#0891b2→#155e75→#312e81`, grad-text cyan, glow `#22d3ee`, shadow ocean.
- `assets/css/admin.css` — bg navy `#050b14/#0a1626`, panel `#0c2136`, line cyan, aksen `#67e8f9/#22d3ee`, grad cyan→teal→indigo, orb-1 teal `#0e7490`, orb-2 indigo `#312e81`, aurora radial cyan.

**D. Aset brand baru (`brand_ssk.py` + ikon resmi gh-pages):**
- `assets/img/brand/` — icon-192/512, icon-maskable-192/512, apple-touch-icon 180, favicon-64 (dari ikon resmi SSK gh-pages); logo.png/webp, logo-sagara-klima.png/webp, lencana.png/webp (dari icon-512); avatar.svg ← favicon.svg resmi; **og-cover.jpg 1200×630 baru** (navy aurora + orb teal/indigo + snowflake); **splash PWA ×7 ukuran iPhone/iPad** baru. File lama `logo-kompresornusa.*` dihapus.
- `assets/favicon.svg` + `assets/logo.svg` (root) ← SVG resmi SSK.

**E. Port fitur eksklusif SSK:**
- **`app/sagara.php` (BARU, 396 baris)** — modul Sagara: (1) `all_products_ssk()` — katalog ternormalisasi (join brand/kategori, resolusi trilingual `tf`, decode specs/images) dengan static cache; (2) feed marketplace lengkap — `feed_rows()`, `feed_clean()`, `feed_csv()` (BOM UTF-8), `feed_tokopedia_tsv()`, `feed_shopee_csv()`, `feed_lazada_csv()`, `feed_merchant_xml()` (g:id/title/desc/link/image/price/condition/availability/brand/product_type); (3) AI God Mode — `ai_tokenize()`, `ai_search_products()` (skor judul 3×/hay 1×), `ai_product_card()`, `ai_pk_from_area()` (m²→BTU 600/m²→PK kelipatan 0,5), `ai_llm()` (OpenAI-compatible, timeout 15 s, fallback), `sagara_reply()` (intent m²→PK, 16 merek andalan, intent katalog & layanan, fallback pencarian), `ai_recommend_html()` (dari SKU riwayat → isi kategori/merek sama → render partial product-card), `ai_generate_product()` (deskripsi+meta dari specs). Adaptasi dari SSK main: `url()`→`u()`, resolver nama via `tf`, kolom kategori trilingual (`cname_id/en/zh` — fix bug «no such column: c.name»).
- `app/bootstrap.php` — require `app/sagara.php`; default settings +4 kunci AI (`sagara_enabled='1'`, `ai_endpoint`, `ai_key`, `ai_model`).
- `index.php` — routes baru: `POST /api/sagara` (validasi 1–500 karakter, JSON), `POST /api/recommend` (maks 12 SKU), `GET /feeds/{tokopedia.tsv|shopee.csv|lazada.csv|google-merchant.xml}` (Content-Type benar, noindex); **case landing `/k/{kategori}/{merek}`** (port step 61) — katalog terfilter kategori×merek, heading gabungan, breadcrumb + itemlist JSON-LD, noindex bila 0 hasil/halaman > 1.
- `assets/js/sagara-ai.js` (BARU, port dari SSK main) — riwayat lihat `ssk_viewed` (localStorage 20 item), blok `#ssk-recs` + fetch `/api/recommend`, widget chat lengkap (CSS inline, panel aksesibel aria, chips saran, render kartu produk, error handling → arahkan ke WA).
- `views/layout.php` — enqueue `sagara-ai.js?v=SSK_ASSET_VER` bila `sagara_enabled` aktif + `window.SSK_BASE`.
- `views/home.php` — section **🎯 Rekomendasi Untukmu** (`#ssk-recs` hidden → diisi JS) sebelum DEALS.
- `views/product.php` — `window.SSK_VIEW` inline (sku/name/img/url) untuk riwayat lihat.
- Semantik toggle: `setting('sagara_enabled','1') !== '0'` di layout & home → widget default ON juga untuk DB yang sudah ada.
- **`admin/views/feeds.php` (BARU)** — halaman Feed Marketplace: 4 panel URL feed (auto `base_url()`), panduan tiap marketplace, petunjuk cron.
- `admin/index.php` — route `/feeds` (COUNT produk published — fix alias SQL `FROM products p`); whitelist settings +`sagara_enabled/ai_endpoint/ai_key/ai_model`; toggle `sagara_enabled` eksplisit (pola checkbox).
- `admin/layout.php` — nav item 🛒 **Feed Marketplace** (admin-only); brand sidebar → `SAGARA KLIMA · CMS 3.0.0 · God Mode Nexus`.
- `admin/views/settings.php` — panel **🤖 Asisten AI Sagara** (checkbox widget + endpoint + key + model + penjelasan).
- **`cron/feeds.php` (BARU)** — auto-check 4 feed harian (HTTP 200 + >300 byte) → log `data/logs/feed-check.log`, notifikasi `tg_notify()` + `mail()`, audit `feeds_check`; token HTTP via `backup_token` (adaptasi dari SSK main: send_mail/wa_gateway → tg_notify+mail sesuai helper yang ada).
- `tools/static-gen/` (port dari SSK main + adaptasi): `build_static.py` + `staticgen.py` + `static-app.js` + `static-v2.js`; **patch trilingual**: `tid()` + `load()` normalisasi (products: name/short→short_desc/desc→description + meta default; brands/categories: name+desc; articles: title/excerpt/content; faqs: q/a→question/answer), resolusi `_brand_name` dari slug ke display name, **CSS situs statis di-vendor** (`static-style.css`, `static-v2.css`) — generator kini self-contained (tidak lagi membaca aset CMS yang desainnya berubah); `copy_assets()` menyalin dari `BASE_DIR`.
- `data/indexnow.key` — dipertahankan (port dari SSK main).

**F. Versi & branding rilis:**
- `app/bootstrap.php` — `SSK_VERSION '3.0.0'`, `SSK_CODENAME 'CENDRAWASIH EMAS'`, `SSK_ASSET_VER '3.0.0'`; `VERSION` → `v3.0.0 (CENDRAWASIH EMAS) — GOD MODE NEXUS`; `assets/sw.js` CACHE `sagara-v3.0.0`; README.md ditulis ulang total (GOD MODE NEXUS: fitur, peta kode, AI, feed, login admin, deploy, hardening); CHANGELOG.md entri [3.0.0]; halaman admin footer versi mengikuti konstanta.

**G. Perbaikan bug (ditemukan saat verifikasi, diperbaiki di sesi yang sama):**
1. `app/seo.php` + `app/bootstrap.php` — parse error konstanta `…_LANGS` (korupsi rebrand) → `SSK_LANGS`; `php -l` 90/90 OK setelahnya.
2. `admin/views/pengunjung.php` — `max()` pada array kosong (DB segar tanpa kunjungan) → `max(... ?: [0])` (hardening).
3. `admin/index.php` — query COUNT feed tanpa alias (`FROM products WHERE p.published_at…`) → `FROM products p` (fix 500 `/admin/feeds`).
4. `app/sagara.php` — kolom kategori trilingual (`c.name` tidak ada) → `cname_id/en/zh` + rantai fallback (fix 500 feed HTTP).
5. `views/layout.php` — enqueue widget yang salah target: file `sagara.js` di tree adalah hasil rename `kompresa.js` (front app), bukan widget AI → widget AI di-port sebagai **`sagara-ai.js`** (nama bebas tabrakan) dan enqueue diperbaiki.
6. Kunci settings AI untuk DB pra-v3.0.0 → migrasi `202612310001-ssk-ai-defaults` (juga mengatasi widget tak muncul di DB demo lama).

### Bukti pengujian (semua dijalankan nyata di sesi ini)

- **Lint**: `php -l` seluruh repo **90/90 file OK** (PHP 8.3.14 static binary; ekstensi pdo_sqlite, gd, mbstring aktif); `node --check` untuk `sagara.js`, `sagara-ai.js`, `tag-chips.js`, `seo-analyzer.js`, `sw.js`, `dist/sagara.min.js` — semua OK; `python3 -c ast.parse` build_static.py OK.
- **Boot end-to-end**: `php -S 127.0.0.1:8088 router.php` + SQLite segar → auto-install + seeding **740 produk / 69 merek / 47 artikel / 3 users (admin@sagaraklima.web.id + 2 editor)** — `/status.json` → `{"service":"SENTRA SAGARA KLIMA CMS","version":"3.0.0","codename":"CENDRAWASIH EMAS","database":"ok"}`.
- **Smoke test resmi repo** (`tools/smoke_test.php --base=http://127.0.0.1:8088`): **21/21 LOLOS** (Home ID/EN/ZH, Katalog, Detail produk, sitemap ×4, robots, feed.xml, status.json, Admin login, 404, PWA manifest, SW, API produk/kategori/404, API docs, OpenAPI, Bandingkan).
- **Suite halaman HTTP (semua 200)**: `/`, `/produk`, `/produk/daikin-ftkc25tvm4`, `/kategori/kompresor`, `/merek/bitzer`, **`/k/kompresor/bitzer`** (95 KB), `/artikel`, `/bandingkan`, `/favorit`, `/bundling`, `/reseller`, `/kontak`, `/tentang-kami`, `/area-layanan`, `/keranjang`, `/llms.txt`, `/openapi.yaml`, `/api/v1/produk.json`, `/api/v1/kategori.json`, `/assets/js/sagara-ai.js`. `/reseller/portal` 302 (redirect normal ke alur reseller).
- **Feed marketplace (HTTP 200)**: tokopedia.tsv 170.475 B (741 baris), shopee.csv 170.691 B, lazada.csv 178.272 B, google-merchant.xml 406.934 B (740 item).
- **AI (HTTP + browser nyata)**: `POST /api/sagara {"message":"kompresor bitzer"}` → reply + **4 produk**; uji browser headless (agent-browser): widget ❄️ tampil, chip «Kompresor Bitzer» dikirim → jawaban + **4 kartu produk Bitzer nyata dengan thumbnail** (Bitzer Screw CSH8573-720 40HP, 6GE-30Y 10HP, 6H-25.2 15HP, 4PC-10.2). `POST /api/recommend` → 4 kartu (13,7 KB HTML). `ai_generate_product()` → meta title/description valid.
- **Admin (browser nyata + curl)**: login `admin@sagaraklima.web.id` + password default → 302 → dashboard 200; **22 halaman admin diuji 200** (dashboard, feeds, pengunjung, analitik, heat, logs, audit, media, banner, bundling, gudang, gudang/transfer, pelanggan, penjualan, redirect, seo, backup, pengaturan, produk, users, …); panel 🤖 AI terverifikasi ada di Pengaturan; halaman Feed Marketplace render URL 4 feed + 740 produk.
- **Visual (screenshot headless)**: storefront beranda (hero «Pusat Kompresor AC & Spare Part HVAC», logo snowflake SSK, switch ID/EN/中文, WA float), admin login (ikon + brand SSK), admin dashboard (KPI 740/47/4/69 + sidebar SAGARAKLIMA), admin feeds, widget chat AI + kartu produk — semua tema «AURORA OCEAN» konsisten, console bersih.
- **Generator statis GH Pages**: `SSK_OUT=/tmp/... python3 tools/static-gen/build_static.py` → **DONE: 915 halaman HTML, 50 landing programmatic, sitemap 1.011 URL**; preview HTTP (subpath `/sentra-sagara-klima/`) beres: beranda + detail produk (harga, stok, keranjang, breadcrumb, Chat CS) tampil utuh dengan CSS static-style.css ter-vendor.

### Verifikasi dan batasan

- Verifikasi dilakukan di lingkungan lokal (SQLite + PHP built-in server 8.3.14 + browser headless), bukan di hosting live cPanel — kepastian penuh baru sah setelah deploy pemilik dan smoke test di domain.
- Feed marketplace & cron check memakai `curl` ekstensi PHP — tersedia di semua hosting standar; di sandbox diuji lewat HTTP server lokal.
- `data/lists/` (arsip workbook legacy KompresorNUSA, ±11 MB) dipertahankan apa adanya sebagai arsip sumber — tidak dipakai runtime.
- Password admin default tertulis di repo (permintaan eksplisit pemilik, pola sama seperti KOMPRESA) — **pemilik WAJIB mengganti password di modul Pengguna + menjaga izin folder** setelah deploy.
- Situs gh-pages lama tetap online sampai push gh-pages baru (dikerjakan di sesi yang sama, lihat entri berikut).

---

## Sesi 2026-12-31 (II) — v3.0.0 lanjutan: deploy main + gh-pages 915 halaman

**Langkah deploy (dikerjakan tepat setelah sesi I, repositori pemilik):**

1. **Branch `main`** — commit tunggal besar «v3.0.0 CENDRAWASIH EMAS — GOD MODE NEXUS» berisi seluruh perubahan sesi I (pesan commit merinci modul). Push ke `github.com/gunaracorp/sentra-sagara-klima`.
2. **Branch `gh-pages`** (situs live) — dibangun ulang dari `tools/static-gen/build_static.py`: **915 halaman** (naik dari 277), sitemap 1.011 URL, 50 landing `/k/`, katalog 740 produk, ikon/og-cover/splash SSK baru, manifest + sw + feed.xml + llms.txt + verification file dipertahankan. Commit `3f8af64` + push.
   - **Insiden kecil & pemulihan (tercatat apa adanya):** push pertama menghapus halaman legacy (`r/` refrigerant, `kota/`, `glosarium/`, `panduan/`, `kompatibilitas/`) karena env `SSK_LEGACY` tidak diset — generator menulis "INFO: SSK_LEGACY tidak diset". Diregenerasi dengan `SSK_LEGACY=<checkout gh-pages 9e1b8a0>` → **total final 1.009 halaman** (94 hal legacy dipulihkan + patch kontak CS lama→Dewi Indrayani otomatis oleh generator); push pemulihan `d862795`. **Nol URL lama yang mati.** Pelajaran: `SSK_LEGACY` wajib diset saat regenerasi gh-pages.
3. Commit follow-up docs di `main`: koreksi angka deploy pada WORKLOG (entri ini).

### Verifikasi deploy

- Push `main` a315566 & `gh-pages` 3f8af64→d862795 sukses (non-fast-forward ditolak = tidak ada; kredensial token pemilik).
- Situs live https://gunaracorp.github.io/sentra-sagara-klima diperbarui otomatis oleh GitHub Pages (cache Pages bisa butuh ±1–10 menit; pemilik disarankan hard refresh).

### Batasan

- GitHub Actions workflows warisan (`.github/workflows/lint.yml`, `cpanel-deploy.yml`) milik line KOMPRESA — belum ada di tree v3.0.0 ini (bisa di-port mengikuti kebutuhan pemilik; tidak memblokir apa pun).
- `tools/build-demo.php` (snapshot statis 3 bahasa penuh CMS) port-in penuh & sudah direbrand URL Pages-nya; belum dijalankan di sesi ini (static-gen python dipakai untuk gh-pages karena itu pipeline resmi repo ini).

---

## Sesi 2026-12-31 (III) — v4.0.0 «BIRU SAGARA»: satu warna, satu tema (tanpa siang/malam), tanpa harga publik

**Arahan pemilik (diterima apa adanya):** (1) hapus mode siang/malam — tema ganda selalu punya bagian halaman yang tidak terperiksa ("A jelas, B jelek") → cukup satu warna cerah sebagai branding permanen; (2) pilihkan warna yang cerah, hidup, mewah, cocok untuk jualan kompresor; (3) hapus **semua** harga — penawaran lewat WhatsApp CS (aturan pemilik: harga kompresor tidak boleh ditampilkan); (4) perbaiki semua bug; (5) push ke GitHub.

**Keputusan warna (berbasis hitungan, bukan selera):** **Biru Sagara `#0B3FD6`** (safir laut, hue ±225°). Analisis 85 logo merek yang dijual (`assets/logos`): biru 38% + cyan/teal 14% = 52% → biru adalah bahasa warna kategori; kontras 7,79:1 di putih (paling terang yang aman untuk teks); chroma OKLab ≈ 0,23 vs cyan lama `#22D3EE` ≈ 0,13 (≈2× lebih "hidup" secara perseptual); cyan/aqua ditolak (warna lama yang dianggap tidak cocok + tren + gagal kontras), ungu ditolak (lemah semantik untuk pendingin/laut). Panduan lengkap: `docs/BRAND-COLOR.md`.

**A. Situs statis GitHub Pages (live) — `tools/static-gen/` (main 29c5861, gh-pages 0035792):**
- `static-style.css`, `static-v2.css` ditulis ulang: satu tema terang, token satu-rona, efek aurora/salju/cursor-glow/conic dihapus; `static-crit.css` baru (critical CSS legacy terang).
- `static-app.js`, `static-v2.js`: logika tema & `ssk_theme` dihapus; harga dihapus dari katalog (filter/sort/kartu), keranjang → **Daftar Permintaan Penawaran** (WA), pembanding, quick view, palette (aksi WA menggantikan "Ganti tema"), saran pencarian; kalkulator tanpa rupiah (watt/kWh).
- `build_static.py` + `staticgen.py`: panel penawaran WA + sticky bar mobile di halaman produk; pita harga teknisi/kontraktor menggantikan "Diskon Berjalan"; JSON-LD tanpa `offers`; `data/products.json` tanpa harga; manifest/sw.js/ikon/OG/manifest merek baru; aset `?v=4`; `LEGACY_DIRS` tanpa `feeds`; `patch_legacy_html()` + `strip_caption_bars()`.
- Seed: testimoni trilingual dinormalisasi (bug dict), tag slug → "Panduan", 2 artikel dengan angka harga kompresor ditulis ulang, sisa "Juragan Kompresor"/fitur lama → SSK/WA, badge "Harga Juragan" → "Stok Ready".
- **Angka audit (nyata):** sebelum 18.965 kemunculan "Rp <angka>" di 951 file → **0**; referensi tema 1.009 file → **0**; 94 halaman legacy di-patch (414 kartu harga → WA, 335 gambar rusak `img/hero/*` → gambar produk nyata, 146 judul `&amp;amp;`, 213 label "+ Keranjang"); 465/1.058 gambar produk dibersihkan dari pita `#0B82D1` + watermark "KOMPRESA" (sin ke aset sumber; generator tetap idempoten). Build: **1.009 halaman**, sitemap 1.011 URL (nol URL yang hilang; `/feeds/google-merchant.xml` dihapus secara sengaja karena memuat 151 harga).

**B. CMS PHP (main) — samakan merek:**
- `sagara.css`/`admin.css`: 201 + 85 warna hard-coded dipetakan ke ramp Biru Sagara (rona 160–300° → satu rona; hijau WA/merah/oranye/emas/netral tidak disentuh) + blok token `:root` baru di akhir file; `install.css` ditulis ulang terang; `.btn-wa` admin `--grad` satu-rona; `manifest.webmanifest` `#FFFFFF/#0B3FD6` (deskripsi 740/69); `sw.js` `sagara-v4.0.0`.
- `assets/img/brand/*` dibuat ulang (ikon, maskable, apple-touch, favicon, logo, lencana, splash ×7 terang, avatar.svg); `tools/build_splash.php` terang + wordmark; `assets/logo.svg`/`favicon.svg` snowflake putih di petak Biru Sagara.
- Versi `4.0.0 «BIRU SAGARA»` (`app/bootstrap.php`, `VERSION`, README, CHANGELOG).
- Bug diperbaiki: installer "UNIQUE constraint failed: users.email" saat email admin = default seed (→ perbarui akun), audit log "v1.0.3 installed" (→ `SSK_VERSION`); hitungan hero "Tahun Pengalaman" mencetak tahun berdiri 2007 (→ dihitung dari `stat_year`), "151 Produk Siap Kirim" (→ `COUNT(*) products`).

**Bukti pengujian (semua dijalankan nyata di sesi ini)**
- Audit output statis (`audit_site.py`): harga 0 · field harga struktural 0 · referensi tema 0.
- Kontras WCAG (`contrast_report.py`): **31/31 kombinasi lulus** (teks normal ≥4,5:1, batas UI ≥3:1). Dua kegagalan awal (border UI di latar alt 2,87:1 → `#7F8BA8`; batas tombol WA 1,98:1 → tepi `#1F7A47`) diperbaiki lalu dihitung ulang.
- Browser headless (agent-browser) desktop 1366 px + ponsel: beranda, katalog, produk, keranjang, kalkulator, legacy kota/r/glosarium, 20 jenis halaman → **0 error JS**. Ditemukan & diperbaiki lewat render nyata: flag kartu melebar, 3 tombol bertumpuk, testimoni dict, tag slug, badge kosong, wordmark tanpa spasi, nav 2 baris, header ponsel 210 px, label filter slug, error `items is not defined` di filter (dikoreksi sebelum deploy).
- CMS: `php -l` seluruh file PHP **OK 0 gagal** (PHP 8.3.14 static binary); installer 3 langkah sukses (302 → step 4); `tools/smoke_test.php` **21/21 LOLOS**; login admin → 302 → dashboard, 12 halaman admin 200; render storefront + login admin terverifikasi biru.
- `node --check` JS statis OK; `ast.parse` generator OK.

**Batasan & hal yang belum (jujur)**
- Kontras diuji pada pasangan token, bukan setiap piksel halaman; uji A/B konversi belum ada (hipotesis — lihat `docs/BRAND-COLOR.md` §7).
- Tanpa `offers`/harga: Product schema tidak lagi memenuhi syarat merchant listing Google (harga wajib) — konsekuusi SEO yang disadari dari aturan tanpa harga.
- Terjemahan EN/ZH seed CMS banyak bermutu rendah (campur bahasa, mis. "Guide Ganti AC Compressor") — **belum diperbaiki** (pekerjaan terjemahan terpisah; situs statis hanya memakai `id` sehingga tidak terdampak).
- CMS PHP **masih menampilkan harga** di storefront/keranjang/feed marketplace (aturan tanpa harga diterapkan di situs live GitHub Pages; bila aturan berlaku juga di hosting, perlu keputusan terpisah karena menyentuh pesanan/invoice/feed yang wajib harga).
- Sakelar dark/light **admin** dipertahankan (alat internal); tema siang/malam yang dihapus adalah milik situs publik.
- Tahun berdiri tidak konsisten antar-properti (CMS `stat_year` 2007 vs teks halaman Tentang 2008 vs situs statis "15 tahun") — pemilik perlu menetapkan satu angka.
- Token GitHub dipakai hanya untuk push; disarankan pemilik **mencabut/rotate** token tersebut karena sudah pernah ditempel di obrolan.

**Lanjutan sesi yang sama — temuan dari verifikasi situs LIVE (setelah deploy) & perbaikannya**

| Temuan di live | Sebab | Perbaikan | Commit |
|---|---|---|---|
| Bagian "Keunggulan" di 739 halaman produk mencetak `✨ id / en / zh` | `build_static.py` mengiterasi dict trilingual `features` sebagai kunci | ambil daftar `"id"` | gh-pages `5ddec30`, main `6776a0e` |
| Versi aset menumpuk `?v=4?v=4` di 94 halaman legacy saat build diulang | `patch_legacy_html` menambah `?v=` di atas URL yang sudah berversi (tidak idempoten; sumber legacy kini = hasil build sendiri) | regex normalisasi: lepas semua `?v=N`, pasang versi sekarang | main `6776a0e` |
| Konten ber-efek reveal beresiko tak terlihat bila JS mati/gagal muat (tidak ada jatuh-cadangan) | `.reveal{opacity:0}` berlaku tanpa syarat | `.reveal` tersembunyi hanya bila `<html>` ber-`js` (skrip inline di `<head>`); `prefers-reduced-motion` tetap | gh-pages `f0545ee`, main `e3083a9` (aset naik ke **v5**, SW `ssk-v5`) |
| 5 URL 404 di sitemap: `/r/{r22,r32,r134a,r404a,r410a}/` | tercantum di `LEGACY_SITEMAP_URLS` sejak v3 tetapi tidak pernah dibangun (tidak ada di riwayat gh-pages) | dibangun sebagai halaman induk refrigeran (nama kimia ASHRAE, kartu merek → `r/<ref>/<merek>/`, produk ber-spesifikasi refrigeran tsb, CTA WA) | gh-pages `07f8a1b`, main `27c254f` |

**Bukti akhir di live (commit gh-pages `07f8a1b`, audit seluruh sitemap dengan `tools/live_audit.py`, 16 utas):** 1.011/1.011 URL **200** · 0 halaman ber-harga "Rp <angka>" · 0 tombol tema di DOM · 0 aset versi lama · 0 "Keunggulan" rusak. Render browser sungguhan ke live (desktop 1366 px, ponsel 390 px): beranda, katalog, produk, hub refrigeran, legacy kota/glosarium — **0 error JS**, tanpa scroll horizontal di ponsel (header 116 px), menu ponsel membuka 10 tautan, bilah sticky "Harga via WA" tidak menutupi footer, reveal 58/58 elemen muncul saat scroll. Idempotensi: dua build berturut-turut menghasilkan output identik byte-per-byte.

**Uji yang sengaja tidak dilakukan / batas:** A/B konversi warna (tidak ada trafik/instrumen); uji kontras adalah hitungan token, bukan pemindaian piksel; screenshot headless (font sandbox) bukan render perangkat nyata.

**Penutup sesi — sentuhan UX ponsel dari render nyata (gh-pages `d2cfad7`, main `a7b8d8b`, aset **v6** / SW `ssk-v6`):**
- Tombol WA melayang di ponsel kini tampil setelah mulai scroll (> 320 px) — sebelumnya menutupi baris statistik hero saat muat awal (dan berpotensi menutupi CTA di layar pendek); di halaman produk ia naik di atas bilah sticky "Harga via WA" (`body.sticky-on`). Tanpa JS tombol tetap terlihat.
- Formula cari di header bisa menyusut (`min-width:0`) → overflow horizontal 10 px di layar 320 px hilang (diuji: beranda, katalog, produk, legacy kota, hub, kalkulator, FAQ, artikel, merek, bandingkan — lebar dokumen = 320).
- `.sec-head` membungkus rapi di layar sempit.
- Audit live ulang (`tools/live_audit.py`, commit `d2cfad7`): 1.011/1.011 URL 200 · 0 harga · 0 tombol tema · 0 Keunggulan rusak · aset v6.
- Workflow GitHub untuk setiap push `main`: **Lint = success**, **cPanel Autodeploy = success** (isinya memicu deployment ke hosting; kondisi akhir di hosting tidak bisa diverifikasi dari sini — `sagaraklima.web.id` menjawab halaman tantangan JS/WAF).
