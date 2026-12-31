# Changelog — SENTRA SAGARA KLIMA CMS

Format: [Keep a Changelog 1.1.0](https://keepachangelog.com/id/1.1.0/) · SemVer 2.0.0 · zona waktu Asia/Jakarta.

## [4.0.0] — 2026-12-31 (BIRU SAGARA) — SATU WARNA · SATU TEMA · TANPA HARGA

> Rebranding total: warna merek tunggal **Biru Sagara `#0B3FD6`**, **satu tema terang** (siang/malam dihapus), dan **kebijakan tanpa harga publik** (penawaran via WhatsApp CS). Berlaku di situs statis GitHub Pages (live) dan CMS PHP. Rincian per-sesi: [docs/WORKLOG.md](docs/WORKLOG.md) · panduan warna: [docs/BRAND-COLOR.md](docs/BRAND-COLOR.md).

### Added
- Tema «SAGARA CAHAYA»: token satu-rona (`static-style.css`), `static-crit.css` (critical CSS legacy), panel penawaran WhatsApp di halaman produk + sticky bar mobile, pita "Harga khusus teknisi/kontraktor" di beranda.
- `patch_legacy_html()` di generator: patch otomatis 94 halaman legacy setiap build (tema, harga → WhatsApp, JSON-LD tanpa `offers`, gambar rusak → gambar produk nyata, judul ganda-escape, nama merek/fitur lama, aset `?v=`).
- `strip_caption_bars()` + deteksi/penghapusan watermark lama pada gambar produk (idempoten — aset sumber kini sudah bersih).
- CMS: token `:root` Biru Sagara di `sagara.css`/`admin.css`/`install.css`; aset `assets/img/brand/*` (ikon 192/512 + maskable, apple-touch, favicon, logo, lencana, splash ×7 terang, avatar) dibuat ulang; manifest `#FFFFFF`/`#0B3FD6`; `tools/build_splash.php` terang + wordmark.
- `docs/BRAND-COLOR.md` — panduan warna merek (HEX/RGB/CMYK/HSL, aturan pakai, larangan, laporan kontras).

### Changed
- **BREAKING** Situs statis: seluruh harga dihapus (kartu, produk, katalog, keranjang, pembanding, quick view, palette, saran pencarian, `data/products.json`, JSON-LD `offers`); filter & sort harga dihapus; keranjang → Daftar Permintaan Penawaran (WA); kalkulator menampilkan watt/kWh (tanpa rupiah); `LEGACY_DIRS` tanpa `feeds` (feed Google Merchant lama memuat harga → dihapus dari deploy).
- **BREAKING** Tema siang/malam dihapus dari situs statis (tombol `#themeToggle`, `html[data-theme]`, `ssk_theme`, aksi palette).
- `assets/logo.svg`, `assets/favicon.svg`: snowflake putih di petak Biru Sagara (bentuk dipertahankan).
- Versi `SSK_VERSION 4.0.0`, `SSK_CODENAME 'BIRU SAGARA'`, cache SW `sagara-v4.0.0`, aset statis `?v=4`.
- Seed: 2 artikel dengan angka harga kompresor ditulis ulang (kebijakan tanpa harga); sisa "Juragan Kompresor"/fitur "Tanya Juragan/Diagnosa/Minta Penawaran" → SSK/WhatsApp; badge "Harga Juragan" → "Stok Ready"; tag artikel berisi slug → "Panduan".
- Copy: "Diskon Berjalan" dihapus; "Harga bersaing/grosir" → "penawaran via WhatsApp"; switch ID/EN mati di situs statis dihapus; metode pembayaran tanpa "Midtrans (segera)".

### Fixed
- Testimoni tercetak sebagai repr dict Python (konten trilingual dinormalisasi).
- Badge kartu melebar jadi baris penuh (`position: relative` dari aturan conic lama); 3 tombol kartu bertumpuk → satu baris `.card-tools`; badge keranjang kosong tetap tampil; wordmark "SENTRASAGARAKLIMA" tanpa spasi; nav pecah 2 baris; header ponsel terlalu tinggi; label filter berupa slug.
- 335 gambar rusak di halaman legacy (`assets/img/hero/*` tidak ada sejak v3.0.0) → gambar produk nyata; 146 judul legacy ganda-escape (`&amp;amp;`).
- CMS: installer gagal "UNIQUE constraint failed: users.email" bila email admin = email default seed → perbarui akun; hitungan "Tahun Pengalaman" mencetak tahun berdiri (2007) → dihitung dari `stat_year`; "151 Produk Siap Kirim" → jumlah produk nyata; `.btn-wa` lama gradasi dua rona dengan teks putih 2:1.
- Angka tidak konsisten: "34 provinsi" vs 38, "500+/25+" vs data nyata di halaman Tentang.

## [3.0.0] — 2026-12-31 (CENDRAWASIH EMAS) — GOD MODE NEXUS

> Upgrade terbesar dalam sejarah repo ini: **seluruh fitur KOMPRESA CMS v1.23.0 di-port penuh ke identitas SENTRA SAGARA KLIMA** + fitur eksklusif SSK (asisten AI, feed marketplace, generator statis) diport balik. Riwayat per-file: [docs/WORKLOG.md](docs/WORKLOG.md).

### Added — mesin KOMPRESA CMS penuh (port dari gunaracorp/komprenusa v1.23.0)
- Admin monolit 25 halaman (±2.470 baris): dashboard KPI + grafik, produk lengkap (spec dinamis, multi-upload XHR + dedupe hash + regen WebP + perbaiki izin, import/export CSV), kategori/merek trilingual, artikel & halaman markdown dengan draf otomatis, FAQ, testimoni, pesan, banner, bundling, penjualan (workflow order + invoice), pelanggan & reseller (+ portal reseller), gudang multi-cabang (stok/mutasi/transfer), analitik + funnel, pengunjung first-party, heatmap-lite, SEO center + redirect manager + IndexNow, audit log, error log, backup, users & role (super admin/editor), pengaturan whitelist + dark/light + pencari global.
- Storefront: bandingkan 3 SKU, favorit, bundling, area layanan (wilayah.json), reseller portal, 404 pintar, bottom-nav mobile, 3 bahasa penuh (ID/EN/中文), PWA (manifest dinamis, SW, offline), API v1 + OpenAPI + api-docs.
- Katalog: **740 produk (dari 151) · 69 merek (dari 42) · 47 artikel** — superset tanpa kehilangan SKU.
- Docker dev, deploy cPanel Tier 1–3, smoke test 21 cek, tools minify/check_links/weekly_report.

### Added — Asisten AI Sagara (port SSK v2.0 Fase 9)
- Widget chat ❄️ storefront dengan rule engine lokal: kalkulator luas→BTU→PK, pencarian produk pintar, intent katalog (chiller/kompresor/spare/condensing/evaporator), intent layanan (garansi/retur/kirim/kontak), fallback LLM opsional kompatibel OpenAI (settings `ai_endpoint/ai_key/ai_model`) dengan fallback otomatis.
- Blok beranda «🎯 Rekomendasi Untukmu» dari riwayat lihat (localStorage, tanpa PII) via `POST /api/recommend`.
- `ai_generate_product()`: auto-generate deskripsi + meta dari spesifikasi.
- Halaman Pengaturan: panel 🤖 Asisten AI; migrasi `202612310001-ssk-ai-defaults` untuk DB lama.

### Added — Feed Marketplace 4 toko (port SSK v2.0 Fase 8)
- `/feeds/tokopedia.tsv`, `/feeds/shopee.csv`, `/feeds/lazada.csv`, `/feeds/google-merchant.xml` — live dari 740 produk.
- Halaman admin 🛒 Feed Marketplace + `cron/feeds.php` (auto-check harian, notifikasi Telegram/email, log).

### Added — Landing programmatic SEO `/k/{kategori}/{merek}` (port SSK step 61)

### Changed — rebranding total & tema «AURORA OCEAN»
- 110 file, ±17.500 string: brand → **SENTRA SAGARA KLIMA**, domain → `sagaraklima.web.id`, WA #2 → **Ibu Dewi Indrayani (0811-3308-57)**, identitas 3 bahasa ditulis ulang. Audit sisa brand lama: **0**.
- Palet dari piksel ikon resmi SSK: cyan `#0e7490` / teal `#0891b2` / indigo `#312e81` / navy `#050b14`; aset brand baru (ikon set, logo, og-cover, splash ×7).
- Konstanta `KOMPRESA_*` → `SSK_*`; file aset/teknis rename (`sagara.css`, `sagara.js`, `sagara.min.*`, `cek-sagara.php`, `fix-sagara.php`); cache SW `sagara-v3.0.0`; localStorage keys baru.

### Added — Generator statis GitHub Pages 2× lebih besar
- `tools/static-gen/` port penuh + normalisasi seed trilingual → **1.009 halaman final (915 baru + 94 legacy dipulihkan via `SSK_LEGACY`), 50 landing, sitemap 1.011 URL** (dari 277 halaman); CSS situs statis di-vendor self-contained.

### Security — akun admin resmi
- `admin@sagaraklima.web.id` dibuat otomatis (installer default **dan** auto-install). Password default = password installer (pola sama seperti KOMPRESA) — **WAJIB diganti dari menu Pengguna setelah login pertama**.

### Fixed
- `max()` pada seri kunjungan kosong (admin pengunjung, DB segar).
- Alias SQL pada COUNT feed admin (`FROM products p`).
- Kolom kategori trilingual pada `all_products_ssk()` (`cname_id/en/zh`).
- Korupsi identifier akibat rebrand (window.KOMPRESA→SSK, env SSK_*, KOMPRESA_LANGS→SSK_LANGS, dsb.) — semua terdeteksi via lint & audit regex, diperbaiki 100%.

## [1.23.0] — 2026-12-31 (JALAK EMAS)

> Fase kritis (laporan pemilik): gambar & thumbnail upload masih tidak tampil, hapus gambar di Media "sulit", upload terasa instan tanpa proses. Rombakan menyeluruh jalur gambar CMS.

### Added — tombol 🛠 Perbaiki Izin File (perbaikan massal sekali klik)
- Endpoint baru `/admin/media/izin` (POST, CSRF): rekursif memindai `data/uploads` — folder → **755**, file → **644** — dan melaporkan jumlah yang diperbaiki di flash + audit log.
- **Ini perbaikan untuk semua file LAMA** yang terkunci (penyebab 403 di v1.22.0): gambar produk, thumbnail, seluruh folder upload — tanpa File Manager, tanpa Terminal, satu klik di panel 🖼️ Media.

### Fixed — Regenerasi WebP mengunci ulang izin (penyebab thumbnail rusak lagi)
- `/media/regen/{id}` dan bulk regen menulis ulang file WebP + thumbnail **tanpa chmod** → file hasil regen kembali 600/640 → 403. Kini setiap penulisan diakhiri `chmod 0644`. (Ini menjelaskan "thumbnail-nya pun tidak ada" setelah mencoba memperbaiki gambar.)

### Fixed — hapus gambar memunculkan DUA dialog konfirmasi bertumpuk
- Form hapus per-item di Media memakai handler global `.a-confirm` **dan** `onsubmit` inline → setiap 🗑 memunculkan 2 confirm berbeda; menjawab yang pertama lalu menolak yang kedua membuat pengguna menyangka hapus gagal. Kini satu konfirmasi saja (yang kontekstual: memperingatkan bila file dipakai N konten).

### Added — progress upload yang jujur
- 🖼️ Media Hub: upload kini memakai XHR + **progress bar byte nyata** (`upload.onprogress`): "Mengunggah… 64% (1.234/1.930 KB)" → "Memproses di server (WebP + thumbnail)…" → redirect ke flash hasil. Tanpa jeda palsu — file kecil memang selesai cepat, file besar terlihat berjalan. Tombol dinonaktifkan saat proses; kegagalan koneksi ditampilkan.
- Form produk: bila ada file yang menunggu upload saat tombol 💾 Simpan ditekan, tampil overlay "⏳ Mengunggah N gambar & menyimpan produk… jangan tutup halaman" (bar animasi indeterminate) — mencegah kesan "instan palsu" dan mencegah klik ganda. Alur native submit tidak diubah (draft, flash, workflow editor aman).

### Verification
- End-to-end lokal (sesi admin nyata): upload via XHR sukses + file 644; kunci file 600 → klik 🛠 Perbaiki Izin → kembali 644 + flash "N diperbaiki"; regen → file tetap 644; hapus per-item satu konfirmasi & file+baris terhapus; bulk hapus 2 file sekaligus; form produk dengan file tertunda menampilkan overlay lalu tersimpan; php -l & node --check seluruh repo OK.

## [1.22.0] — 2026-12-31 (MURAI EMAS)

> Laporan pemilik: **gambar produk hasil upload tidak muncul di storefront** (contoh `/produk/copeland-zr250kce-twd-522-20hp`) padahal Media Library berisi banyak gambar; plus permintaan **tolak upload gambar duplikat** dan **tolak produk duplikat**.

### Fixed — penyebab gambar upload 403 (root cause ditemukan via API publik + uji lokal)
- Diagnosa: API `/api/v1/produk/{slug}.json` situs live memperlihatkan galeri produk terisi 6 path `/data/uploads/products/202612/…webp`; file `.webp` di `/assets/img/products/` (bawaan repo) **tampil normal**, tetapi file hasil upload di `/data/uploads/` mendapat **HTTP 403** dari server.
- **Akar:** `image_save_upload()` tidak pernah `chmod` file/folder hasil tulis. Pada cPanel + PHP-FPM, PHP dan web server berjalan sebagai **user berbeda**; file baru mengikuti umask (600/640) → web server tidak boleh membaca → 403. Di panel admin gambar tampak normal karena admin membaca file lewat PHP (user yang sama) — itulah mengapa "sudah masuk galeri" tetapi tidak muncul di halaman produk.
- Perbaikan: `chmod 0775` eksplisit untuk folder upload + `chmod 0644` untuk **setiap file** yang ditulis (move_uploaded_file fallback, GD fallback JPG/PNG/GIF, WebP utama, thumbnail). Berlaku untuk semua jalur upload (produk, media, banner, bundling, merek, kategori, artikel, testimoni).
- **Aksi wajib pemilik sekali saja setelah deploy** (untuk file yang SUDAH ter-upload): File Manager → `data/uploads` → Permissions **755** rekursif, atau Terminal: `find data/uploads -type d -exec chmod 755 {} + ; find data/uploads -type f -exec chmod 644 {} +`.

### Added — anti gambar duplikat
- `media.hash` (sha1 konten file): kolom baru + migrasi `202612310002-media-hash` (backfill hash seluruh gambar terdaftar; `media_register_bulk` ikut mengisi hash).
- Upload file yang identik dengan gambar yang sudah ada di Media Library → **DITOLAK** dengan alasan eksplisit di flash admin: *"gambar identik sudah ada di Media Library: … (path) — pakai 🖼️ Pilih dari Media"*.
- Duplikat dalam satu batch upload (file sama dua kali) juga ditolak.
- Alasan penolakan upload kini selalu tampil spesifik di flash (dulu generik "format tidak dikenali").

### Added — anti produk duplikat
- `/admin/produk/simpan`: bila SKU sudah dipakai produk lain (case-insensitive), penyimpanan **ditolak** dengan pesan: nomor produk pemilik SKU + instruksi Edit/Ganti SKU. (Edit produk itu sendiri tidak dianggap duplikat; produk tanpa SKU tidak dicek.) Bulk import CSV tetap upsert seperti sebelumnya.

### Fixed — panel Media
- TypeError JS mematikan skrip halaman 🖼️ Media saat hasil pencarian kosong (`mediaGrid` hanya dirender bila ada item, JS memasang listener tanpa guard) — dulu tombol "Pilih semua"/pilih-banyak mati diam-diam di kondisi itu. Kini ber-guard; kondisi kosong diverifikasi bersih.

### Verification
- Uji end-to-end lokal (browser headless, sesi admin nyata): upload gambar → file 644 & tampil di halaman produk; upload file sama → ditolak dengan pesan "gambar identik sudah ada di Media Library"; simpan produk SKU yang sudah ada → ditolak dengan pesan produk #id; migrasi `media.hash` jalan + backfill; php -l & node --check seluruh repo OK.

## [1.21.4] — 2026-12-31 (KUCIAK EMAS IV)

> Pengerasan setelah insiden blank: memastikan kegagalan JavaScript **tidak akan pernah lagi** membuat halaman blank, dan guard regresi berhenti mengunci versi cache.

### Changed — jaring pengaman anti-blank (breaking-proof)
- **Mekanisme reveal dibalik (progressive enhancement)**: sebelumnya CSS menyembunyikan `.reveal` secara permanen (`opacity: 0`) dan menunggu JS menampilkannya → JS mati = halaman blank (insiden 1.21.0–1.21.3). Kini CSS tidak menyembunyikan apa pun; JS-lah yang sesaat menandai elemen dengan `.pre` sebelum observasi, lalu `.in` saat masuk viewport + **timer 2,5 detik** menjamin semua elemen tampak walau IntersectionObserver gagal, dan `try/catch` menampilkan semua bila observer error. **JS mati sebelum blok reveal = konten tetap tampil.**
- `assets/css/sagara.css` + `assets/dist/sagara.min.css`: `.reveal { opacity: 0 … }` → `.reveal { transition … }` + `.reveal.pre:not(.in) { opacity: 0 … }`.
- `assets/js/sagara.js` + `assets/dist/sagara.min.js`: blok reveal ditulis ulang dengan pola di atas.

### Fixed — CI
- `Lint` workflow gagal di 1.21.3 karena guard regresi mem-pin literal `sagara-v1.21.1` pada `assets/sw.js` — kenaikan versi cache yang sah dianggap error. Kini dipola `sagara-v[0-9]+` (versi bebas berubah).
- Guard baru yang persis mencegah kedua insiden terulang: (1) tolak `var headerDrops = $(` (pola `$` + `.forEach` penyebab blank), (2) tolak `.reveal { opacity: 0` permanen di CSS.

### Cache & deployment
- `SSK_VERSION`/`SSK_ASSET_VER` → **1.21.4**; SW `CACHE` → `sagara-v1.21.4`; `VERSION` → `v1.21.4 (KUCIAK EMAS IV)`.

### Verification
- **Simulasi JS mati total** (file `sagara.min.js` diblokir di browser headless): beranda tetap ter-render penuh, `opacity` hero = 1, `.reveal.pre:not(.in)` = 0 — **blank tidak mungkin terulang oleh kegagalan JS**.
- Mode JS normal: console bersih, semua `.reveal` tampil (`:not(.in)` = 0 setelah 2,5 dtk), animasi berjalan.
- `node --check` sagara.js/min.js/sw.js OK; `php -l` seluruh repo OK.

## [1.21.3] — 2026-12-31 (KUCIAK EMAS III)

> **Hotfix storefront** atas laporan pemilik: beranda tidak tampil dan banyak halaman blank sejak rilis header 1.21.x. Dua bug akar ditemukan dan diperbaiki.

### Fixed — penyebab halaman blank
- **TypeError JS fatal** di `assets/js/sagara.js` (dan dist `sagara.min.js`): `var headerDrops = $('.site-header .header-drop, .site-header .m-drop')` memakai helper `$` (= `querySelector`, mengembalikan **elemen tunggal**) lalu dipanggil `headerDrops.forEach` → `TypeError: headerDrops.forEach is not a function` → **seluruh IIFE JS mati sejak baris 28** → IntersectionObserver scroll-reveal tidak pernah terpasang → semua elemen `.reveal` (hero beranda, grid kategori, kartu produk, dst.) tetap `opacity: 0` → **halaman tampak kosong di bawah header**. Diperbaiki: `$` → `$$` (= `querySelectorAll` → array). Bug ini masuk pada komit "feat(header): improve dropdown and accessible mobile drawer" dan selamat dari recovery 1.21.1.
- **PHP warning "Undefined variable $langShort"** di `views/partials/header.php` baris 149 & 237: definisi `$langShort = ['id' => 'ID', 'en' => 'EN', 'zh' => '中文']` hilang saat header Signature ditulis ulang, padahal pemakaiannya tetap → warning tercetak ke dalam markup header (mode debug) dan tombol pilihan bahasa dirender **kosong** (production). Definisi dikembalikan di prolog header.

### Cache & deployment
- `SSK_VERSION`, `SSK_CODENAME`, dan `SSK_ASSET_VER` dinaikkan ke **1.21.3** → URL aset berubah (`?v=1.21.3`) sehingga browser pengunjung tidak lagi memakai JS rusak yang ter-cache.
- Service Worker cache dinaikkan ke `sagara-v1.21.3` → cache SW lama dihapus saat aktivasi.

### Verification
- Reproduksi sebelum fix (browser headless, konfigurasi identik production): beranda HTTP 200 namun konten di bawah header kosong; console `TypeError: headerDrops.forEach is not a function` (sagara.min.js).
- Sesudah fix: console bersih, beranda/katalog/produk/kontak ter-render penuh (screenshot), dropdown menu & drawer mobile berfungsi.
- `php -l` seluruh file PHP OK.

## [1.21.2] — 2026-12-31 (KUCIAK EMAS II)

> Patch kritis atas laporan pemilik: **saat mengedit produk, panel "Media Picker" muncul sendiri menutupi seluruh form dan tidak bisa ditutup**.

### Fixed
- **Benturan `[hidden]` vs `display:flex`**: CSS `.pick-modal { display: flex }` mengalahkan atribut HTML `hidden` (spesifisitas UA stylesheet lebih rendah) → modal Media Picker dirender TERUS-MENERUS di atas form edit produk (z-index 900, menutupi layar, tombol ✕ & Esc "tidak berfungsi" karena `hidden=true` tetap dirender). Kini `.pick-modal[hidden] { display: none !important; }` — modal hanya muncul saat tombol **🖼️ Pilih dari Media** diklik.
- **SyntaxError JS di form produk**: fungsi `esc()` Media Picker kehilangan cabang ternary (`String(s == null ? '')` tanpa `: s`) → seluruh skrip picker gagal parse → tombol picker mati. Diperbaiki; verifikasi `node --check` 7/7 inline script halaman edit parse bersih.

### Verification
- Reproduksi sebelum perbaikan (browser headless, halaman edit produk): `display:flex, z-index:900, lebar = viewport` — overlay menutupi form (screenshot tersimpan).
- Sesudah: form edit bersih (`display:none, lebar 0`); klik 🖼️ Pilih dari Media → modal terbuka dengan **24 gambar nyata** (library 482 gambar hasil Sinkron); klik gambar → path masuk galeri produk (textarea `images` berubah) + modal tertutup; Esc menutup; tanpa syntax error.
- Lint seluruh repo OK, node OK, guard keamanan + regresi header OK.

## [1.21.1] — 2026-12-31 (SIGNATURE RECOVERY)

> **Emergency recovery** setelah pemilik melaporkan beranda tampil putih setelah rilis header 1.21.0.

### Fixed — storefront availability
- Mengembalikan `views/partials/header.php` ke versi header stabil 1.19.1 yang menjadi dasar rilis 1.20.0.
- Mengembalikan hanya blok CSS header di `assets/css/sagara.css` dan hanya pengelola menu header di `assets/js/sagara.js` ke implementasi stabil tersebut.
- Membangun ulang `assets/dist/sagara.min.css` dan `assets/dist/sagara.min.js` dari source yang dipulihkan.
- Isi beranda, hero, section halaman, katalog, data produk, database, footer, dan modul bisnis lain tidak diubah oleh recovery ini.
- Ketentuan pemilik tetap berlaku: ikon favorit dan tombol WhatsApp tidak ditampilkan di header.

### Cache & deployment
- `SSK_VERSION` dan `SSK_ASSET_VER` dinaikkan ke 1.21.1.
- Service Worker cache dinaikkan ke `sagara-v1.21.1`.

### Verification & incident notes
- GitHub Actions cPanel autodeploy untuk merge 1.21.0 melaporkan workflow success, tetapi log UAPI menyatakan cPanel menolak trigger. Karena job bersifat non-fatal, status hijau tidak membuktikan file sudah terpasang di hosting; cron Tier 2 tetap mekanisme cadangan.
- Recovery dikirim melalui branch terpisah; PHP lint, JavaScript syntax, JSON, security regression dan header regression wajib lulus.
- Situs live tidak dapat diinspeksi dari browser audit pada sesi ini; pemulihan live hanya boleh dinyatakan setelah deploy hosting terkonfirmasi dan homepage diuji langsung.

## [1.21.0] — 2026-12-31 (NUSA SIGNATURE REFINED)

> Redesain menyeluruh header SENTRA SAGARA KLIMA untuk memberi hierarki yang lebih tenang, profesional, konsisten, dan mudah digunakan lintas perangkat.

### Changed — Brand header & navigation
- Mengganti utility strip lama dengan **Signature Information Ribbon**: identitas SENTRA SAGARA KLIMA tetap, sementara istilah produk inti bergerak perlahan sebagai elemen branding/informasi; gerakan berhenti saat hover dan dimatikan untuk `prefers-reduced-motion`.
- Menata ulang bar utama menjadi tiga zona: logo, navigasi inti, dan aksi pencarian/keranjang/bahasa.
- Menyatukan jalur katalog dan halaman CMS dinamis ke **satu mega-menu** dengan kolom Katalog, Kebutuhan & Pengiriman, serta Pusat Informasi. Panel diposisikan relatif terhadap bar header, bukan memakai offset kiri tetap.
- Menghapus dropdown Informasi desktop yang terpisah agar navigasi desktop hanya memiliki satu pusat dropdown yang konsisten.
- Mengubah navigasi tablet/mobile menjadi **side drawer** khusus dengan search, tautan inti, accordion Katalog/Informasi, keranjang, dan pemilih bahasa.
- Mempertahankan keputusan pemilik sebelumnya: tidak ada ikon favorit/love maupun tombol WhatsApp di header/drawer. Favorit kartu produk dan WhatsApp pada area konten tetap berada di luar lingkup perubahan.

### Interaction, responsive & accessibility
- Mengganti selector menu JavaScript menjadi `querySelectorAll` sehingga single-open berlaku untuk seluruh dropdown/accordion.
- Menambahkan penutupan klik-luar/Escape, focus trap, pengembalian fokus, `aria-expanded`, `aria-hidden`, dan `inert` pada side drawer.
- Label tombol menu mengikuti bahasa Indonesia/English/中文.
- Breakpoint disusun ulang: desktop mulai 1200px; tablet/mobile memakai side drawer; small mobile menyesuaikan logo, kontrol, dan lebar drawer.
- Menghormati safe-area dan `prefers-reduced-motion`; tidak menambahkan framework atau dependensi eksternal.

### Performance & compatibility
- CSS/JS dist dibangun ulang menggunakan algoritma `tools/minify.php`.
- `SSK_VERSION`, `SSK_ASSET_VER`, dan Service Worker cache dinaikkan ke 1.21.0 untuk memastikan aset header terbaru dimuat.
- Route Produk, Kategori, Merek, Bundling, Area Kirim, Artikel, Kontak, halaman CMS dinamis, pencarian autocomplete, keranjang, dan bahasa ID/EN/ZH tetap dipertahankan.

### Verification
- Regression guard CI memeriksa ribbon, satu mega-menu desktop, drawer, hook pencarian/keranjang, tidak adanya aksi favorit/WhatsApp di header, dan versi cache.
- PHP lint, JavaScript syntax check, JSON validation, maintenance-security checks, dan storefront-header checks dijalankan pada GitHub Actions.
- Autodeploy cPanel dijalankan setelah perubahan masuk ke `main`. Screenshot lintas viewport dan inspeksi visual live tidak diklaim jika tidak dijalankan.

## [1.20.0] — 2026-12-31 (KUCIAK EMAS)

> Perbaikan kritis atas laporan pemilik: **gambar produk yang diupload tidak muncul di halaman produk**, dan **Media Library tidak berfungsi** (kosong padahal ratusan gambar produk pernah diunggah). Dibangun ulang menjadi **Media Hub v3** kelas WordPress yang benar-benar berfungsi di shared hosting.

### Fixed — akar masalah gambar produk (direproduksi & teruji)
- **"Path hantu"**: bila folder upload tidak writable (izin/disk), upload dulu "sukses" tapi file tidak tertulis — path hantu tersimpan di DB, gambar diam-diam rusak di halaman produk, tanpa peringatan. Kini `image_save_upload()` memverifikasi `mkdir` + `is_file` + ukuran; kegagalan mengembalikan **alasan eksplisit** di flash admin (mis. "folder upload tidak writable — File Manager → Permissions → 755"), produk disimpan dengan placeholder yang jujur.
- Pesan alasan gagal **tidak pernah tertimpa** pesan placeholder (bug urutan — ditemukan di QA dan diperbaiki).
- **Sanitasi galeri**: entri bukan-path (sampah/token sisa) tidak pernah lagi masuk JSON `images` — wajib path `/…` atau URL http, ≤255 karakter.
- **Editor**: flash jelas — "⏳ Tersimpan sebagai DRAF — menunggu admin menerbitkan".

### Added — Media Hub v3 (front-CMS menyatu)
- **🔄 Sinkron dari Produk & Disk** (idempoten): SELURUH gambar galeri semua produk + file di `data/uploads/` yang belum tercatat otomatis masuk Media Library.
- **Auto-register**: gambar produk yang baru diupload langsung terdaftar (folder `produk`, judul "Nama Produk — gambar NN").
- **Upload multi** hingga 24 file (album + chip watermark).
- **Badge pemakaian** "📌 N" (produk + cover artikel + banner) via peta 3 query per halaman — cepat di 20K SKU. Konfirmasi hapus memuat jumlah pemakaian.
- **🖼️ Media Picker** di form produk: modal search + paging (`/admin/media/pilih`) → masuk galeri drag-reorder (maks 7, anti duplikat).
- Kartu: thumbnail 400px, 🔗 salin URL absolut, ↗ lihat penuh, metadata alt 3 bahasa, regenerasi WebP, aksi massal.
- Statistik storage (file + MB) + 🧹 Bersihkan Baris Yatim.

### Verification
- QA runtime SQLite (HTTP penuh): editor 6 gambar → 6 file + 6 thumb + 6 baris media; admin publish → halaman publik 200 dengan 6 URL gambar semuanya HTTP 200; folder 555 → flash "UPLOAD GAGAL: folder tidak writable…" + placeholder; sinkron idempoten; picker JSON 200; multi-upload 3 file; hapus terpakai → peringatan "dirujuk di 1 konten".
- Lint seluruh repo OK, node OK, guard keamanan + regresi header OK. `SSK_ASSET_VER` tetap 1.19.1 (tidak ada perubahan aset front — cache & sw.js Signature FLEX tidak disentuh). Hosting cPanel belum diuji dari sesi ini.

## [1.19.1] — 2026-12-31 (NUSA SIGNATURE FLEX)

> Penyempurnaan lanjutan SENTRA SAGARA KLIMA Signature: header lebih bersih, hirarki menu lebih jelas, dan dropdown yang nyaman digunakan pada tablet serta ponsel.

### Changed — Header & navigasi
- Ikon hati/favorit dan tombol WhatsApp di header desktop dihapus agar bar utama lebih ringan dan fokus.
- Pintasan favorit dan WhatsApp juga dihapus dari drawer mobile; keranjang dan pemilih bahasa tetap tersedia.
- Mega-menu Katalog dan dropdown Informasi desktop dipertahankan.
- Drawer tablet/mobile kini memiliki dropdown accordion Katalog (Produk, Kategori, Merek, Bundling, Area Kirim) dan Informasi (halaman CMS dinamis).
- Fitur favorit pada kartu produk dan tombol WhatsApp pada konten halaman tetap dipertahankan; yang dihapus hanya kontrol di area header/drawer.

### Accessibility & responsive behavior
- Accordion memakai native `details/summary`, sehingga tetap dapat dibuka dengan keyboard tanpa dependensi baru.
- Hanya satu dropdown header/accordion yang terbuka pada satu waktu; klik di luar dan Escape menutup menu.
- Target sentuh, focus-visible, drawer focus trap, scroll lock, safe-area dan reduced-motion tetap dijaga.

### Performance & compatibility
- CSS/JS dist dibangun ulang menggunakan algoritma `tools/minify.php`.
- Asset version dan Service Worker cache dinaikkan ke 1.19.1.
- Route katalog, halaman CMS dinamis, pencarian autocomplete, badge keranjang, dan bahasa ID/EN/ZH tetap dipertahankan.

### Verification
- CI regression guard diperbarui untuk memastikan ikon favorit dan CTA WhatsApp tidak muncul di header.
- Pemeriksaan PHP/JavaScript dan deployment otomatis dijalankan melalui GitHub Actions.
- Screenshot/browser visual lintas ukuran layar dan pemeriksaan live hosting tetap perlu dipastikan setelah deployment; tidak diklaim sudah dilakukan dari sesi ini.


## [1.19.0] — 2026-12-31 (NUSA SIGNATURE)

> Penyempurnaan besar navigasi storefront: identitas, hierarki katalog, keterbacaan desktop, dan pengalaman mobile dirancang sebagai satu sistem.

### Changed — Header & navigasi
- Utility rail tipis dengan tagline brand dan pintasan Area Kirim.
- Desktop nav disederhanakan menjadi Beranda, Katalog terkelompok, Artikel, Informasi (halaman dinamis), dan Kontak.
- Mega-menu Katalog menampilkan Produk, Kategori, Merek, Bundling, dan Area Kirim dengan penjelasan singkat dalam ID/EN/ZH.
- Pencarian, keranjang, favorit, bahasa, dan WhatsApp tetap tersedia; logo resmi tetap memakai aset WebP ringan.
- Tablet beralih ke drawer sebelum ruang navigasi terlalu sempit; mobile drawer menata menu utama, pintasan katalog, halaman CMS dinamis, keranjang/favorit, bahasa, dan WhatsApp.
- Header mengecil saat halaman digulir; palet biru-navy-hijau Sagara Klima dipertahankan.

### Accessibility & interaction
- Dropdown desktop memakai elemen native `details/summary`, dapat digunakan keyboard, menutup saat klik di luar dan Escape.
- Mobile drawer memakai `aria-modal`, `aria-hidden`, focus management, focus trap, Escape, scrim, dan scroll-lock.
- Reduced-motion dihormati; focus-visible dan target sentuh dipertahankan.

### Performance & compatibility
- CSS/JS dist dibangun ulang dengan pipeline `tools/minify.php`.
- Asset cache version dan Service Worker cache name dinaikkan ke 1.19.0 agar browser mengambil aset baru.
- Tidak ada framework atau dependensi baru.

### Verification
- Pemeriksaan sumber memastikan route katalog, halaman CMS dinamis, selector autocomplete, cart/favorite badges, dan WhatsApp dipertahankan.
- PHP lint, JavaScript syntax check, CI regression guard, browser visual tests di breakpoint, dan staging/live rendering harus lulus sebelum merge/deploy.


## 🔢 Catatan Penomoran (31-12-2026)

> Permintaan pemilik: "susun ulang, lengkapi kekosongan 1 ke 5, tidak boleh ada kekosongan atau kepalsuan."
> Dua tindakan transparan: **(1)** `v5.0.0–v5.2.0` disusun ulang menjadi `v1.14.0–v1.16.0` (kelanjutan alami v1.13.0 — tidak ada lonjakan mayor tanpa perubahan besar tambahan); **(2)** nomor `v1.9.1` yang terlewat dirapikan dengan menggeser `v1.9.2–v1.9.9 → v1.9.1–v1.9.8`, dan `v1.0.1` (IMAGE AUTOPILOT — nyata di git, sebelumnya tak masuk tabel) dilengkapi. **Tidak ada satu pun perubahan kode atau tanggal; commit git lama menyimpan nomor asli sebagai jejak audit.**

## [1.18.0] — 2026-12-31 (CENDERAWASIH EMAS)

> Redesain **header storefront** ke standar internasional + migrasi palet situs ke identitas warna asli logo Sagara Klima (atas laporan pemilik: header desktop tidak nyaman, warna lama tidak sesuai).

### Changed — Header baru (front)
- **Logo resmi Sagara Klima** (lockup horizontal dari master 2146×733, di-crop alpha-bbox + resize) sebagai aset header: `logo-sagara-klima.webp` **528×168, 34 KB** (dari PNG 1,4 MB — hemat 97%) + pasangan PNG, rasio display tetap via `width`/`height` (anti-CLS).
- Desktop: bar putih sticky 68px + `backdrop-blur` + bayangan saat scroll, nav **berikon** dengan pil aktif + garis bawah gradien, pencarian ringkas (placeholder pendek, fokus melebar + ring), chip keranjang/favorit 40px, segmented bahasa, **CTA WhatsApp hijau brand**.
- Mobile (≤980px): bar ramping 58px + `safe-area-inset`, drawer **penuh fitur** — search 48px, nav berikon dengan status aktif, keranjang/favorit, bahasa, CTA WhatsApp — plus **scrim**, tutup via **Esc/klik-luar/klik-tautan**, **scroll-lock**, tutup otomatis saat kembali ke desktop. Burger → animasi X.
- Breakpoint tunggal yang benar: nav utama tampil ≥981px (sebelumnya hilang sejak 1366px — akar "desktop terasa kosong"), skala mengecil di ≤1200px, ikon nav mundur di ≤1100px **agar label tidak pernah terpotong** (bug lama: "Cari produk, n…" & "Contact" terpotong).
- A11y: `focus-visible` seragam biru brand, `aria-expanded`/`aria-controls`, target sentuh ≥38px, `prefers-reduced-motion` tetap dihormati; bottom-nav ikut palet brand.

### Changed — Sistem warna (OMNIBRAND audit)
- Palet migrasi dari **ungu-indigo (#4f46e5)** ke **biru-hijau asli logo** — disarikan lewat **sampling piksel** master logo (bukan tebakan): navy `#0a2550`, biru `#0d47a1`/`#1976d2`, sky `#29a5f0`, hijau WA `#15803d`. Seluruh 58 referensi indigo (token `:root`, aurora, bayangan, shimmer, footer) diganti via token — seluruh halaman konsisten tanpa mengubah komponen satu per satu.
- Kontras WCAG diverifikasi: navy di putih **15,07:1**, nav idle **8,14:1**, link `#0f6bce` **5,23:1**, putih di `#0d47a1` **8,63:1**, putih di `#1976d2` **4,60:1**, putih di hijau WA `#15803d` **5,02:1** — semua lolos AA.

### Verification
- Screenshot runtime sebelum/sesudah pada 1440/1200/1024/820/768/390 + drawer terbuka + state scrolled (browser headless): nav tidak pernah overflow (`scrollWidth ≤ clientWidth`), drawer, scrim, bahasa EN/ID tampil benar.
- Lint seluruh repo OK (PHP 8.2.32), `node --check` OK, dist di-build ulang (`tools/minify.php`), guard keamanan OK.
- Halaman hero memakai gambar lencana lama (konten DB) — opsional diganti pemilik via Media Manager; di luar lingkup header.

## [1.17.0] — 2026-12-31 (KUNTUL EMAS)

> Fitur dua arah atas permintaan pemilik: tombol **Publish Sekarang** di CMS produk + **sistem pengunjung** first-party yang menyatu dari front hingga CMS.

### Added — CMS
- Tombol **🚀 Publish Sekarang** di form produk: satu klik menyimpan sekaligus menerbitkan — jadwal publikasi masa depan otomatis diganti waktu sekarang. Editor tetap dipaksa draft (workflow reviewer Roadmap #55).
- Toggle tayang cepat 🚀/⬇ per baris di daftar produk (terbitkan sekarang / tarik ke draf) — admin-only, CSRF, tercatat di audit log.

### Added — Sistem Pengunjung (front + CMS)
- Telemetri first-party **tanpa PII**: tidak ada IP, tanpa UA mentah (hanya kelas perangkat + keluarga browser), tanpa identitas apa pun. Cookie pseudonim acak di-hash dengan salt harian → tidak bisa menautkan kunjungan lintas hari (privacy by design).
- Pencatatan otomatis semua halaman publik; **bot dicatat terpisah** (`is_bot`) dan tidak dihitung sebagai pengunjung; header **Do Not Track dihormati**.
- Badge live di footer situs (🔴 orang online · 👥 pengunjung hari ini) via `/api/kunjungan/live` (noindex, cache 20 detik, refresh 60 detik) — bisa dimatikan via Pengaturan.
- Modul admin baru **👥 Pengunjung**: kartu hari ini/online/rentang, grafik SVG pageview vs pengunjung unik, halaman terpopuler, referrer eksternal, perangkat & browser, bahasa, histogram jam tersibuk (WIB), daftar pengunjung aktif 5 menit, export CSV, retensi otomatis 180 hari + bersihkan manual.
- Widget pengunjung di dashboard (unik hari ini + pageview + online).
- Tabel `visits` + index dibuat otomatis: instalasi baru langsung punya, DB lama di-upgrade oleh migration `202612310001-visits-pengunjung`.
- Toggle `visits_enabled` & `visits_live_badge` di Pengaturan → 🔒 Mode Situs.

### Changed
- `SSK_ASSET_VER` naik ke 1.17.0 — `assets/dist/sagara.min.css|js` di-build ulang via `tools/minify.php`.

### Verification
- PHP 8.2.32: lint seluruh repo OK. QA runtime SQLite (740 produk): login CSRF admin, dashboard, modul Pengunjung 7/30 hari, tombol publish tampil di form, toggle 2 arah (live↔draf, `published_at` diset waktu sekarang), simpan + `publish_now` mengabaikan jadwal 2027 (langsung terbit), simpan tanpa `publish_now` mempertahankan jadwal (terjadwal), pengunjung manusia tercatat (Chrome + referrer google), curl terdeteksi bot & dipisah, DNT dihormati (0 baris baru), editor: tombol disembunyikan + route 403, API live `{"ok":true,"online":1,"today":1,"pv":4}`.
- Jalur upgrade: DB era 1.16.2 + kode baru → tabel `visits` dibuat otomatis, ledger migrasi tercatat, 740 produk utuh.
- Hosting cPanel produksi belum diuji dari sesi ini.

## [1.16.2] — 2026-12-31 (PENGAWAL EMAS)

> Patch tindak lanjut GARDA EMAS: audit ulang menemukan sisa redaksi kunci lama di tiga berkas dan guard CI yang diam-diam tidak pernah menegakkan.

### Security
- Kunci maintenance lama yang masih tersisa dibersihkan tuntas dari `install.php` (tautan installer mengarah ke URL HTTP yang kini ditolak `.htaccess` — arahan yang mati), `docs/PANDUAN-AUTODEPLOY-CPANEL.md`, dan `PANDUAN-FIX-1.0.3.txt`.
- Arahan diagnostik yang menyuruh membuka skrip pemeliharaan lewat browser diganti instruksi CLI yang benar (`php cek-sagara.php [--reseed] --yes`) sesuai `docs/SECURITY.md`.
- `PANDUAN-FIX-1.0.3.txt` ditandai dokumen historis era v1.0.3.

### CI
- Memperbaiki guard regresi maintenance di `.github/workflows/lint.yml`: pola `! grep` di bawah `set -e` dikecualikan dari errexit sehingga pemeriksaan sebelumnya tidak pernah bisa gagal (false-pass — replikasi lokal membuktikan sisa kunci tetap lolos guard). Kini semua guard memakai `if … exit 1` yang benar-benar menegakkan.
- Pemindaian kunci lama diperluas menyeluruh ke seluruh repo (bukan daftar berkas terbatas).

### Verification
- Replikasi lokal seluruh langkah CI (PHP 8.2.32): lint 85/85 file PHP OK, `node --check` semua JS OK, JSON OK, guard OK.
- Uji runtime SQLite demo: auto-install schema + seeding sukses; homepage/produk/kontak 200, `/en/` `/zh/` 200, sitemap.xml & robots.txt 200, API JSON valid, `/admin/` 302 ke login.
- Uji negatif guard: menyisipkan kunci lama pada salinan repo → langkah CI gagal sebagaimana mestinya.
- Belum diuji di hosting cPanel produksi; rotasi kredensial hosting tetap tanggung jawab pemilik sesuai `docs/SECURITY.md`.

## [1.16.1] — 2026-12-31 (GARDA EMAS)

> Patch keamanan wajib setelah audit menemukan skrip maintenance lama memakai kunci bersama statis yang dipublikasikan, termasuk mode purge melalui HTTP.

### Security
- `cek-sagara.php` kini CLI-only; diagnostik database/log dan pencarian produk tidak tersedia melalui HTTP.
- `fix-sagara.php` kini CLI-only; mode purge/penghapusan jarak jauh dan self-delete dihapus. Pemulihan izin memerlukan flag `--yes`, melewati symlink dan `.git`, serta membatasi izin file sensitif.
- Kunci statis bersama dihapus dari kedua skrip dan petunjuk penggunaan publik.
- `.htaccess` menolak akses HTTP langsung ke kedua skrip sebagai defense-in-depth.
- Panduan cPanel diganti: pemulihan via File Manager atau Terminal, backup sebelum tindakan, dan rotasi kredensial bila skrip lama pernah dipasang.

### Documentation
- Menambahkan `docs/SECURITY.md` dan `docs/ROLE-ACTIVATION-SSK.md`.
- Memperbarui README, WORKLOG, ROADMAP-99 dan panduan cPanel.
- CI menambahkan pemeriksaan statis untuk memastikan skrip tetap CLI-only, tidak mengandung kunci lama, dan tidak menghidupkan operasi purge web.

### Verification
- Patch dibuat pada branch `security/lockdown-maintenance-scripts`.
- Pemeriksaan CI dijadwalkan pada push/PR. Belum mengklaim hasil CI atau uji hosting sebelum workflow dan verifikasi produksi benar-benar berjalan.

## [1.16.0] — 2026-12-31 (BEO EMAS)

> Rilis fitur produktivitas untuk pengelolaan katalog 20K SKU: **pencari produk global di topbar** — ketik dari halaman admin mana pun, langsung melompat ke halaman edit.

### Added — Pencari Produk Global (⌕ di topbar)
- Kotak pencari di topbar panel admin, aktif **dari halaman mana pun**: ketik nama / SKU / slug (≥2 huruf) → dropdown 8 kandidat terbaru dengan **pratinjau gambar, nama, SKU + slug, dan pill status** (Live / Draft / Terjadwal).
- Klik kandidat → langsung ke halaman edit produk. Navigasi keyboard: **↑ ↓** memilih, **Enter** membuka, **Esc** menutup; klik di luar menutup.
- Endpoint JSON baru `/admin/cari-produk` (query prepared, di balik sesi admin, respons JSON UTF-8).
- Desain mengikuti tema: putih di tema cerah, navy di tema gelap; disembunyikan otomatis di layar < 900 px (bottom-nav tetap).

### Docs — pembaruan menyeluruh (permintaan pemilik: "se detail kecil apa pun")
- **README.md**: ±32 detail usang dikoreksi — badge & seluruh penyebutan WhatsApp 3→2 akun, mermaid fitur/media, jumlah migrasi 17→18, admin.css "tema gelap khas" → tema cerah+toggle, foto 1.052→1.058, view 25→20+5, sitemap inline, modul Produk & Pengaturan + seksi Admin (tema, pencari global, Media Manager, draf otomatis, nama file SEO, import 30K), status.json contoh → v1.16.0, Pengujian + butir uji v5, Evolusi Merek + master list 20K, Roadmap chain era v5.
- **docs/WORKLOG.md**: 6 sesi yang belum tercatat kini lengkap (v1.11.0 → v1.16.0) dengan format resmi: permintaan pemilik, perubahan per file, bug diperbaiki, verifikasi.
- **docs/ROADMAP-99.md**: baris "Batch terakhir" kini era v5 (+ pelajaran bahwa fitur v5 berada di luar 99 langkah).
- **docs/DEPLOY-CPANEL.md**: jumlah foto 1.058. **cek-sagara.php**: label versi → v1.16.0. **CHANGELOG**: seksi [Unreleased] era lama → "[Diarkip — batch awal pra-1.0.0]".

### Verified (runtime)
- Endpoint JSON mengembalikan kandidat benar (uji `?q=copeland` → ZR250KCE + 8 kandidat); klik dropdown → `/admin/produk/edit/{id}`; 86 file PHP lint bersih; 25+ rute GET admin + handler simpan 200/302 tanpa warning.
## [1.15.0] — 2026-12-31 (KUCICA EMAS)

> Rilis perbaikan berturut-turut setelah 1.14.0 — tanpa lompatan: hasil audit ulang menyeluruh (25 rute GET admin + seluruh handler simpan + alur publik) di skala 20K SKU.

### Fixed
- **Urutan galeri melompat bila ada file ditolak server di tengah antrean**: token `{{upload:N}}` dulu dipetakan ke ordinal file yang LOLOS — satu file ditolak `finfo` (mis. PNG palsu) membuat file sesudahnya melompat melewati URL yang secara visual ada di depannya. Kini token dipetakan ke **index input** lewat `$GLOBALS['__upload_map']` — urutan visual yang disusun di editor selalu dipertahankan persis.
  - Bukti runtime: susunan `[URL, file-palsu-ditolak, MERAH]` → tersimpan `[URL, MERAH]` (dulu bisa `[MERAH, URL]`).
- Verifikasi menyeluruh 25 rute GET admin + 11 handler simpan (artikel, halaman, FAQ, testimoni, users, redirect, pengaturan, penjualan, banner, merek, kategori) + alur publik (keranjang, favorit, bandingkan, portal reseller, kontak): **semua 200/302, 0 warning** — bersih total.
## [1.14.0] — 2026-12-31 (GARUDA EMAS)

> Permintaan pemilik: "upgrade sampai versi 5, tema CMS yang cerah dan enak dipandang, dan setiap gambar yang diupload otomatis dinamai sesuai nama produk + sagaraklima agar SEO penuh." Lonjakan mayor: CMS kini berwajah baru — **terang secara default**, tetap punya mode gelap; **semua upload gambar produk otomatis bernama SEO**.

### Added — TEMA CERAH (default) + Mode Gelap
- **Palet terang profesional** untuk seluruh panel admin: kanvas putih bersih, sidebar putih, kartu ber-bayi lembut, aksen indigo-hijau; aurora & grid halus berganti tint lavender. Halo topbar, tabel, form, flash, pill, media manager, panel draf, dan halaman login semuanya ikut.
- **Toggle ☀️/🌙 di topbar** — preferensi diingat di `localStorage` dan diterapkan **sebelum CSS dimuat** (anti kedipan saat pindah halaman). Mode gelap klasik tidak hilang: satu klik kembali.
- **SEO Analyzer ikut tema** — panel latar gelap hardcoded kini memakai variabel CSS (putih di tema cerah, navy di gelap).
- Login & semua halaman admin default cerah; `color-scheme` diatur per tema (input/scrollbar native ikut).

### Added — NAMA FILE GAMBAR SEO OTOMATIS
- Upload gambar produk kini otomatis dinamai **`{slug-produk}-sagaraklima-01` … `-07`** — nama produk + merek toko masuk ke URL gambar (Google Image Search membaca nama file); tidak lagi `tanggal-randomhex`.
- Contoh nyata hasil runtime: `/data/uploads/products/202612/kompresor-gree-uji-seo-v5-sagaraklima-01.png` (di hosting ber-WebP → `.webp`).
- Unik tetap terjamin: nama bentrok (produk sama diupload ulang) otomatis diberi ekor hex pendek — **tidak ada file lama tertimpa**; batas 80 karakter; berlaku untuk semua jalur upload produk (browser, token `{{upload:N}}`, jalur fallback tanpa WebP + thumbnail `-thumb` ikut konsisten).

### Catatan rilis
- **Penomoran:** rilis ini semula diberi nomor `1.14.0`, lalu pada 31-12-2026 disusun ulang menjadi `1.14.0` (bersama `1.15.0→1.15.0`, `1.16.0→1.16.0`) demi kesinambungan penomoran — permintaan pemilik. Skema DB tidak berubah — upgrade aman, tanpa migrasi wajib.
## [1.13.0] — 2026-12-30 (KEPODANG JAWA)

> Permintaan pemilik: "kalau lagi upload produk terus mati lampu, bisa disimpan nggak?" — kini bisa: **draf otomatis di browser** ala WordPress (malah lebih). Sekaligus **perbaikan bug kritis** yang lolos dari uji curl v1.11.0: file galeri dari browser tidak pernah sampai server.

### Fixed — KRITIS
- **File galeri dari browser tidak pernah terkirim (v1.11.0)**: input file dikosongkan setelah pratinjau dibuat → token `{{upload:N}}` dikirim tanpa file → server membuangnya diam-diam → gambar hilang meski form terlihat normal. Uji curl v1.11.0 tidak menangkapnya karena mengirim file langsung lewat multipart, bukan lewat alur browser. Kini file yang menunggu upload **disinkronkan ke input file saat submit** via `DataTransfer`, urutannya persis urutan token (drag-reorder dihormati). Terverifikasi E2E browser asli: 2 file → tersimpan 2 gambar urut benar.
- **Server**: file sah yang tak dirujuk token mana pun kini ditambahkan di akhir galeri — file yang sudah ter-upload tidak pernah dibuang diam-diam.
- **Autosave: nilai `File` bocor ke draf** → `JSON.stringify` menyimpannya sebagai `{}` → pemulihan mencoba mengisi input file dengan objek → `TypeError` memutus pemulihan di tengah. Kini nilai non-string dibuang saat snapshot + tiap pengisian field dijaga try/catch + flag `saving` dijamin reset (`try/finally`).

### Added
- **Draf otomatis anti mati lampu** (localStorage, per produk):
  - Seluruh isian form + galeri (URL & pratinjau upload) + tag + stok gudang tersimpan otomatis: debounce 2,5 dtk saat mengetik, 0,8 dtk saat memilih, serta saat tab ditutup/berpindah (`pagehide`/`visibilitychange`).
  - Indikator kecil "💾 Draf otomatis tersimpan HH:MM:SS" di samping tombol Simpan.
  - Panel emas "**Draf otomatis ditemukan** — ↩ Pulihkan / Buang" muncul saat form dibuka ulang; memulihkan semua field **termasuk urutan galeri** (file yang belum sempat ter-upload ikut dipulihkan bila muat kuota browser; jika tidak, teks tetap selamat dan sisanya diberi tahu jelas).
  - Draf dibuang otomatis bila data server lebih baru, dan dihapus saat simpan berhasil — produk baru yang tersimpan membersihkan draf 'new'-nya sendiri (dicocokkan lewat judul).
  - Tag chips dibangun ulang lewat event `sagara:tags-reload` (pintu baru di tag-chips.js).
  - Batasan jujur: draf hidup di browser & komputer yang sama (localStorage), bukan lintas perangkat.
## [1.12.0] — 2026-12-30 (JALAK SUREN)

> Permintaan pemilik: "upgrade CMS full power, fix semua bug". Audit menyeluruh 86 file PHP + uji runtime semua alur di skala 20.840 SKU. Hasil: 6 bug dibereskan (termasuk kelas bug yang membuat nilai form diam-diam salah), 1 fitur admin baru, 0 perubahan skema DB.

### Fixed
- **±45 bacaan `$_POST` tanpa null-guard di seluruh handler admin** (produk, banner, merek, kategori, artikel, halaman, area, redirect, user). Dulu: field hilang (form terpotong `post_max_size`, klien parsial) → warning "Undefined array key" beruntun + beberapa nilai terisi diam-diam salah. Kini lewat helper baru `post_str()` / `post_int()` yang null-safe. Terverifikasi runtime: simpan produk/banner/merek/kategori dengan payload minimal → **302 bersih, 0 warning** (dulu 6–8 warning per simpan + header redirect gagal karena output warning).
- **Ternary double-read**: `availability` (produk) & `place` (banner) membaca `$_POST['x']` dua kali — cabang TRUE tanpa guard memicu warning saat field kosong.
- **Closure `$feats`** membaca `$_POST[$fld]` dinamis tanpa default — kini `?? ''`.
- **Slug kapital 404**: URL `/produk/Copeland-ZR250KCE-TWD-522-20HP` (kapital, tipikal tautan WhatsApp/UGC) dulu 404 karena slug DB selalu lowercase — kini di-**301** ke slug kanonik (helper `product_slug_by_nocase()`).

### Added
- **Filter status tayang di daftar produk admin** (Semua / ✅ Live / Draft / 🕒 Terjadwal) — mencari draft di tumpukan 20K SKU kini 1 klik. Query memakai syarat tayang yang identik dengan `pub_sql()`.

### Verified (runtime, skala 20.840 SKU)
- Semua 86 file PHP `php -l` bersih; 21 rute publik + 18 rute admin 200; sitemap inline 20.977 URL (0,6 s) + 5 chunk kompatibel; robots.txt utuh; API v1 JSON valid; form kontak end-to-end (anti-bot honeypot + time-trap tetap bekerja); dashboard admin 0,09 s; simpan produk 302 bersih dengan fallback placeholder.
## [1.11.0] — 2026-12-30 (ELANG JAWA)

> Laporan pemilik: produk Copeland ZR250KCE-TWD-522 20HP yang baru diupload manual **tidak muncul halamannya**. Akar masalah: simpan produk bisa gagal total (abort) hanya karena gambar tidak valid — semua data hilang tanpa jejak. Rilis ini membuat **simpan produk mustahil gagal diam-diam** + meluncurkan **Media Manager galeri ala WordPress (drag & drop, thumbnail, slot utama)**.

### Added
- **Media Manager galeri produk ala WordPress (lebih canggih)**:
  - Thumbnail visual per gambar (grid responsif), slot 1 berbadge **★ UTAMA** (otomatis jadi cover katalog, OG share & JSON-LD).
  - **Drag & drop reorder**: tarik thumbnail untuk mengatur urutan; indikator jatuh + mode geser ◀▶ untuk perangkat sentuh.
  - Upload dengan **pratinjau instan** (FileReader): klik, tarik file ke dropzone, atau **paste URL** langsung ke manager.
  - File yang belum di-upload dikirim sebagai token `{{upload:N}}` — server menyisipkan file hasil upload **persis sesuai urutan yang disusun di editor** (dulu urutan upload selalu didahulukan, hasil drag tidak dihormati).
  - Validasi klien: maks 7 gambar, maks 5 MB/file, format JPG/PNG/WebP/GIF — penolakan dijelaskan per file.
- **Status tayang sekilas di daftar produk admin**: pill **Live** / **Draft** / **Terjadwal** (menggantikan ✅/⚪) — produk draft tidak akan keliru lagi.
- **Diagnostik "Cari Produk — kenapa tidak tampil?"** di `cek-sagara.php`: cari slug/SKU/nama → verdict otomatis (belum tersimpan / draft / terjadwal / tayang OK) + jumlah draft & terjadwal di DB.
- **Produk unggulan tayang otomatis via migrasi data** (`202612300001-copeland-zr250kce-twd-522`): Copeland Scroll ZR250KCE-TWD-522 20PK 3 Phase R22 dengan **6 foto unit asli** ber-watermark (WebP 1600px, konvensi `sku-slug-01-utama.webp`). Upsert by slug — draf lama dari upload manual otomatis diperbarui & dipublikasikan tanpa menyentuh harga/riwayat. Dijalankan otomatis di DB live saat deploy.
- Import CSV produk naik kapasitas **2.000 → 30.000 baris** dengan commit per 500 — master list 20K SKU cukup **satu kali import**.

### Fixed
- **BUG UTAMA (produk tidak tampil)**: simpan produk di-abort bila gambar kosong/gagal upload → produk tidak pernah masuk DB → halaman 404. Kini **produk selalu tersimpan**; bila gambar tidak valid otomatis dipasang `placeholder.webp` + peringatan eksplisit di flash (penyebab per file ikut ditampilkan).
- **Upload gagal diam-diam**: `handle_image_uploads()` melompati file bermasalah tanpa catatan — kini setiap penolakan (melebihi 5 MB, format tak dikenal, error server) tercatat dan muncul di flash.
- **Layar putih 419**: `csrf_guard()` lama hanya `exit` — kini halaman ramah yang menjelaskan dua penyebab tersering: token kedaluwarsa, dan **total upload melebihi `post_max_size`** (ciri: semua field form hilang, bukan cuma gambar) + solusinya.
- Pesan import: bila error di tengah, baris yang sudah ter-commit (kelipatan 500) tetap tersimpan — tidak lagi menyesatkan "rollback penuh".

## [1.10.0] — 2026-12-30 (KAKATUA MALUKU)

> Permintaan pemilik: "bisa menambahkan 5 gambar tapi tidak wajib, wajibnya satu, harus bisa sampai 7". Galeri produk dibuat **fleksibel 1–7 gambar** (upload multiple sekaligus + URL per baris), plus penguatan metadata SEO & 3 perbaikan bug.

### Added
- **Galeri produk 1–7 gambar**:
  - Form admin: input file **multiple** (pilih 1–7 file sekaligus), penghitung slot & peringatan kelebihan di potong; pratinjau slot bernomor (slot 1 = cover).
  - Validasi simpan: **wajib minimal 1 gambar** (blok simpan bila kosong), **maksimal 7** (kelebihan otomatis dipotong + notifikasi flash).
  - Import CSV: kolom `images` JSON otomatis dipotong ke maks 7 slot.
- **Metadata SEO penuh (Open Graph / Twitter / JSON-LD)**:
  - OG multi-gambar: produk mengekspor hingga **4 gambar** (`og:image` berulang + `og:image:secure_url`), plus `og:image:alt`, `og:image:width/height`.
  - Twitter: `twitter:image:alt`.
  - Artikel: `article:published_time` & `article:modified_time`.
  - JSON-LD Product: properti `image` kini **seluruh galeri (maks 7)** — sebelumnya hanya gambar pertama; JSON-LD Article: `dateModified` memakai `updated_at`.

### Fixed
- **Bug URL ganda gambar eksternal**: `base_url() . image_url()` menghasilkan URL rusak (`https://sitehttps://…`) saat path gambar sudah berupa http(s) penuh — OG image, JSON-LD Product/Article, thumbnail video. Kini lewat helper baru `image_abs()`.
- **Upload multiple gagal diam-diam di field single**: `handle_image_upload()` selalu `null` bila dikirimi bentuk `name[]` (error berbentuk array ≠ `UPLOAD_ERR_OK`) — kini file pertama yang valid diproses.
- **`trim()` deprecated di PHP 8.1+**: elemen `images` null dari JSON dipanggil `trim(null)` — kini di-cast string lebih dulu.

### Changed
- Refactor upload: `image_save_upload()` (inti per-file, hardening identik: 5 MB, finfo, resize ≤1600px, watermark, WebP+thumb) dipisah dari wrapper single `handle_image_upload()` + baru `handle_image_uploads()` (multiple).


## [1.9.9] — 2026-12-24 (CENDRAWASIH EMAS)

> Permintaan pemilik: "tag itu bisa langsung ditambahkan 1 persatu". Input tag CSV mentah diganti **komponen Tag Chips** — tiap tag jadi chip ber-tombol × yang ditambah/dihapus satu per satu — plus 4 perbaikan tampilan publik yang ketemu saat audit visual.

### Added
- **Tag Chips satu-per-satu** (`assets/js/tag-chips.js` baru, dipakai form **produk** & **artikel**):
  - Enter / koma / Tab → tag langsung jadi chip ber-tombol **×**; Backspace di input kosong menghapus chip terakhir; × menghapus chip mana pun satu per satu.
  - Paste "inverter, hemat listrik, kantor" → otomatis pecah jadi 3 chip.
  - **Saran tag lama** (dropdown ↑↓ Enter) dari tabel `tags` — dan **baris "tag populer" 1-klik** di bawah input; chip yang sudah ada otomatis tidak ditawarkan lagi.
  - Duplikat ditolak (case-insensitive), batas **20 tag** sinkron dengan `tags_sync()` server — penghitung `n/20` + animasi shake saat mentok.
  - Nilai chip diterjemahkan ke `<input type="hidden" name="tags">` CSV → **backend `tags_sync()` & kolom `articles.tags` tidak berubah sama sekali** (nol migrasi, nol risiko).
- **Slug otomatis ⚡**: tombol "⚡ Slug" di form produk, artikel, halaman, kategori, merek — membuat slug dari judul ID; plus auto-isi bila slug kosong saat nama produk selesai diketik.
- **Guard "perubahan belum disimpan"**: semua form admin kini memperingatkan sebelum tab ditutup saat ada isian yang belum disimpan (perubahan chip tag juga terhitung).
- **Tombol "📋 Salin URL produk"** di panel QR — salin URL produk ke clipboard dengan toast konfirmasi (helper clipboard + fallback).

### Fixed (audit visual beranda/katalog/detail/admin di PHP 8.2 + SQLite)
- **Bar perbandingan produk teks putih di latar putih** — `.cmp-bar` lama `color:#fff` di atas `background:rgba(245,245,251,.94)` (tema terang) → angka & teks bar tak terbaca. Kini `color:var(--text)` + `.cmp-n` ungu primary.
- **Badge favorit tak presisi** — `.fav-badge` & `.bn-badge` punya `align-items/justify-content` tanpa `display:inline-flex` → angka badge tidak ter-center. Kini `display:inline-flex`.
- **Var `--text-muted` tidak pernah terdefinisi** — `.panel-lite p` (API docs) memakai var tak ada → fallback warna hitam mentah. Kini `var(--text-dim)`.
- **File `VERSION` bermut di v1.9.3** sejak v1.9.1 (badge README & konstanta sudah 1.9.8) → kini sinkron dengan rilis.
- `admin.css`: markup chip baru + gaya `.slug-row`, `.btn-slug`, toast `.a-toast`, animasi `tcPop/tcShake` — semuanya hormat `prefers-reduced-motion`.

### Changed
- `admin/layout.php` memuat `assets/js/tag-chips.js` pada route form produk/artikel/halaman/kategori/merek.
- Badge versi README + baris riwayat rilis + codename diperbarui ke **1.9.9 «CENDRAWASIH EMAS»**.

### Verified
- `php -l` bersih untuk seluruh repo (PHP 8.2.27) · runtime lokal (built-in server + SQLite seed): form produk & artikel merender chips dengan saran tag · tambah/hapus tag satu per satu, duplikat ditolak, CSV hidden terkirim → simpan produk tersinkron ke tabel `tags`/`product_tags` → kluster `/tag/{slug}` ter-update · dist CSS dibangun ulang lewat `tools/minify.php`.

## [1.9.8] — 2026-12-24 (PERKUTUT EMAS)

> Fix SEO kritis dari laporan Google Search Console: sitemap hanya memuat 127 URL padahal katalog 743 produk — **semua URL produk kini inline di `/sitemap.xml`** (total 874 URL) sehingga Google akhirnya membaca seluruh katalog.

### Fixed
- **739 URL produk hilang dari penemuan Google** (akar masalah): sejak Roadmap #18 produk dipecah ke `sitemap-produk-1..N.xml` (5.000 SKU/berkas), sedangkan `/sitemap.xml` yang di-submit di GSC hanya berisi URL core (home, kategori, merek, tag, artikel, halaman = ±127). Format `urlset` tidak bisa merujuk berkas lain → Google yang hanya memproses `/sitemap.xml` tidak pernah menemukan berkas produk. `app/seo.php::sitemap_xml()` kini **inline semua produk** (lastmod per produk dari `updated_at`, hreflang utuh) langsung di `/sitemap.xml`.

### Changed
- **Batas inline = 45.000 produk** (margin aman di bawah limit Google 50.000 URL / 50 MB) — di atas itu chunk `sitemap-produk-N` + `sitemap-index.xml` tetap menghandle (arsitektur #18 tidak hilang, kompatibel ke belakang).
- `robots.txt` kini juga mendeklarasikan `sitemap-gambar.xml` (sebelumnya hanya index + core) → image sitemap terdiscovery otomatis.

### Verified
- `php -l` bersih · runtime lokal: `/sitemap.xml` = **874 URL (127 core + 739 produk)**, 874/874 ber-lastmod, XML valid (ElementTree), 2.757 tag hreflang, ukuran 0,5 MB (limit 50 MB) · contoh URL produk dari sitemap → HTTP 200 · `/sitemap-produk-1.xml` (739 URL) & `/sitemap-index.xml` (3 berkas) tetap jalan · robots.txt memuat 3 baris Sitemap.
- Langkah pemilik di GSC: Peta Situs → submit ulang `/sitemap.xml` → "Halaman yang ditemukan" naik dari 127 → ±874.

## [1.9.7] — 2026-12-24 (MURAI EMAS)

> Kontak WhatsApp resmi dirampingkan menjadi **2 orang** (permintaan pemilik): nama kontak ke-3 dihapus seluruhnya dari sistem.

### Changed
- **Tim WA resmi kini 2 kontak**: Tn. H. Gugun Gunara, S.E. (Sales & Marketing) dan Mr. Aceng Kurnia (Teknisi & Support). Kontak ke-3 dihapus dari: default settings (`app/bootstrap.php`), form Pengaturan admin (field + whitelist), installer (field `s_wa_name_3`/`s_wa_number_3` + label `c3` yang ternyata tak pernah terdefinisi), widget WA melayang (`views/partials/wa-widget.php`), dan keranjang penawaran (`views/cart.php`).
- **Bonus hardening redirect**: isian "Dari"/"Ke" kosong atau "Dari" = `/` kini ditolak dengan pesan ramah (sebelumnya `from_path` kosong dinormalkan jadi `/` → redirect self-loop yang mematikan beranda). Pembaruan menindaklanjuti polusi data uji yang memicu 503/loop di dev lokal.
- **Migrasi `202612240002-wa-2-kontak`**: menghapus baris settings `wa_name_3`/`wa_number_3`/`wa_role_3` dari DB live saat deploy (cron cPanel ≤15 menit). Migrasi `202612240001` lama dirapikan agar tidak lagi menyebut kontak ke-3 (netral bagi DB yang sudah ter-migrasi; instalasi baru dijamin bersih oleh 0002).

### Verified
- `php -l` bersih (PHP 8.2.27) untuk 7 file yang berubah · runtime lokal: migrasi `202612240002-wa-2-kontak` tercatat jalan, beranda & halaman kontak & produk & cart = 200, widget WA merender **2 kontak** (nama & nomor kontak ke-3 = 0 kemunculan di HTML), admin → Pengaturan menampilkan 2 field WA tanpa fatal, admin POST pengaturan tetap tersimpan.

## [1.9.6] — 2026-12-24 (WALET EMAS)

> Audit CMS menyeluruh (permintaan pemilik: "tidak ada fitur yang tidak bisa diklik di dalam admin") — 2 bug nyata ditemukan & diperbaiki, semua rute & alur simpan diverifikasi runtime.

### Fixed
- **Simpan FAQ → 500** — form FAQ (form-generic) selalu merender input **Slug**, padahal tabel `faqs` tidak punya kolom `slug`. Begitu admin mengisi kolom itu, INSERT gagal: `table faqs has no column named slug` → halaman 500. Fix: input slug kini hanya tampil untuk entitas yang benar-benar punya kolom slug (kategori/artikel/halaman) **+ jaring pengaman di handler**: nilai simpan difilter terhadap kolom riil tabel (`getColumnMeta`), sehingga field form liar tidak pernah masuk SQL lagi.
- **Redirect duplikat → 500 mentah** — menambah redirect dengan `from_path` yang sudah terdaftar melempar `UNIQUE constraint failed: redirects.from_path` (halaman "500 — Terjadi kesalahan"). Fix: cek duplikat dulu → flash ramah «Redirect dari "…" sudah terdaftar — edit yang lama atau pakai path lain» + kembali ke daftar; plus catch terakhir di INSERT → semua kegagalan simpan kini jadi pesan flash, bukan 500.

### Verified (audit runtime penuh)
- **60+ rute GET admin** (24 modul menu + semua sub-rute baru/edit/riwayat/QR/label/import/export) → semua 200, tanpa fatal/warning.
- **12 alur POST** (simpan FAQ/kategori/merek/redirect/banner/bundling/users/gudang/pengaturan, bulk produk, kosongkan heatmap, bersihkan 404) → **12/12 OK** setelah fix; skenario asli kedua bug diverifikasi langsung: FAQ dengan slug terisi → 302 ✓; redirect duplikat → 302 + flash peringatan ✓.
- Audit JS admin: 4 handler `onclick` (biAdd/biDel/brEdit/brReset) semuanya terdefinisi; semua `getElementById` (bulkForm/bulkAction/bulkAll/qrLabelBatch) punya elemen nyata.

## [1.9.5] — 2026-12-24 (RAJAWALI EMAS)

> Pemilih 3 akun WhatsApp resmi untuk SEMUA CTA WA & penawaran, nama kontak digelar lengkap, dan janji garansi "ganti 2x lipat" dihapus karena terlalu berat.

### Added
- **Semua klik link wa.me membuka pemilih 3 akun resmi** — intercept di `views/partials/wa-widget.php`: CTA WhatsApp/penawaran mana pun (hero, halaman produk, bundling, tentang, kontak, dll.) tidak lagi langsung ke 1 nomor, tetapi **membuka panel widget WhatsApp berisi 3 kontak resmi**. Pesan asli CTA dipertahankan untuk tiap akun (mis. CTA produk "Halo SENTRA SAGARA KLIMA, saya tertarik produk: … (SKU …)" terkirim sama ke ketiganya). Pengecualian: link di dalam panel itu sendiri, keranjang penawaran (`#cartWaList` — sudah punya pemilih akunnya sendiri), dan link ber-atribut `data-wa-direct`.

### Changed
- **Nama kontak WA digelar lengkap** (permintaan pemilik): `wa_name_1` → **Tn. H. Gugun Gunara, S.E.**, `wa_name_2` → **Mr. Aceng Kurnia**. Default bootstrap di-update; migrasi `202612240001-wa-name-faq-original` menormalkan nilai DB yang masih bentuk pendek ('Gugun'/'Aceng') tanpa menimpa kustomisasi lain. *(Catatan v1.9.6: kontak ke-3 yang juga di-set migrasi ini kemudian dihapus seluruhnya.)*

### Removed
- **FAQ "Apakah semua produk di SENTRA SAGARA KLIMA original?" dihapus** dari DB live (migrasi) & seed `data/seed/faqs.json` — janji "kami ganti 2x lipat" dinilai terlalu berat/mengikat secara hukum (permintaan pemilik).

### Verification
- `php -l` bersih (PHP 8.2.27) · dist di-build ulang (CSS 72.557→66.539 B, JS 44.481→32.146 B) · server lokal PHP 8.2+SQLite: `/status.json` v1.9.4 «RAJAWALI EMAS», beranda 200, FAQ original = 0 (bagian FAQ & JSON-LD), nama-nama kontak muncul di beranda · uji browser: klik CTA WA produk → panel terbuka, kontak-kontak membawa pesan produk yang sama ke nomor masing-masing (6281316516524 / 628218211060).

## [1.9.4] — 2026-12-24 (UNGU BIRU)

> Fix tampilan menyeluruh: ikon SVG raksasa & layout kacau akibat aset dist usang akhirnya beres — dist kini di-build ulang dari source v1.9.2.

### Fixed
- **Akar masalah "icon tiba-tiba terlalu besar + tampilan berantakan"** — `assets/dist/sagara.min.css` yang diload browser masih tema lama «Deep Space Aurora» (navy gelap, tanpa sistem ikon `.ic` v1.9.1), sedangkan HTML/views sudah v1.9.2 «UNGU BIRU». Akibatnya semua ikon SVG dirender pada ukuran aslinya (ratusan px) dan warna/layout tidak cocok. **dist CSS + JS di-build ulang penuh** dari source dengan esbuild; `SSK_ASSET_VER` dinaikkan ke 1.9.4 untuk cache-busting.
- **Header terpotong di laptop 1367–1500px** — "Kontak" terpotong jadi "Kor…". Rentang adaptif diperluas ke 1600px: font/padding nav dirapatkan (0.86rem / 7px), lebar pencarian 132px, gap dirapatkan — seluruh 6 menu kini muat 1 baris penuh di 1440px.
- **Deskripsi produk menampilkan Markdown mentah** (`##`, `**bold**`) — `views/product.php` kini memakai helper `markdown()` (escape terjaga) + class `.markdown`, sama seperti artikel.
- **Kontras badge merek di foto produk** — `.p-brand` dari indigo-di-indigo → teks #E0E7FF di atas rgba(30,27,75,.82).
- **Label bottom-nav mobile membungkus 2 baris** — kunci terjemahan baru `nav_cart` (Keranjang / Cart / 清单) dipakai bottom-nav, bukan `cart_title` yang panjang.

### Docs & Changed
- **Standarisasi PHP 8.2** di seluruh repo: `docker/Dockerfile` (`php:8.2-apache`), `docs/PANDUAN-DOCKER.md`, `docs/DEPLOY-CPANEL.md`, `docs/PANDUAN-MYSQL-INSTALL.md`, `docs/TUTORIAL-LENGKAP.md`, `PANDUAN-DEPLOY-cPanel.txt` — CI lint.yml sudah 8.2. Verifikasi: **`php -l` 86/86 file di PHP 8.2.27 — semua OK**, scan fitur PHP 8.3+ (`json_validate`, `#[\Override]`, dll) bersih, smoke test 17/17 rute di server PHP 8.2 + SQLite, log error bersih.
- **README.md ditulis ulang penuh** dengan fakta terverifikasi dari DB & filesystem: v1.9.3 «ELANG EMAS», PHP 8.2, 739 produk · 58 merek · 10 kategori · 47 artikel · 32 tabel · 1.052 foto WebP · 85 logo · 325 kunci bahasa · 86 file PHP; tabel Design System «UNGU BIRU»; riwayat rilis v1.9.1–v1.9.3; seksi baru Persyaratan / Pengujian / Docker Dev; admin table lengkap 24 modul.
- **docs/WORKLOG.md** — entri sesi v1.9.1, v1.9.2, v1.9.3, dan sesi dokumentasi ditambahkan (sebelumnya hilang sejak v1.9.1).

## [1.9.3] — 2026-12-24 (UNGU BIRU)

> Footer standar internasional dengan band legal 4 entitas + branding penuh SENTRA SAGARA KLIMA (Sagara Klima) sejak 2007. Engine SEO per halaman diaudit penuh & dikonfirmasi aktif di semua rute.

### Added
- **Footer v1.9.2 «deep violet»** — kolom identitas + tautan + kontak + WhatsApp, lalu **band Legalitas & Kemitraan** berisi 4 kartu entitas: **PT Sentra Indoklima** (perusahaan induk — berkiprah sejak 2007; SENTRA SAGARA KLIMA/Sagara Klima adalah merek dagang anak usaha, NIB 1804230062249), **digiman.id** (PT Digital Bisnis Manajemen — pengembang website), **juraganwebsite.web.id** (hosting & domain), **pusatperizinan.com** (PT Top Konsultan Internasional — legalitas & perizinan). Semua warna lulus WCAG AA (7,7–16,0:1, dihitung).
- **Branding "Sagara Klima"** — JSON-LD Organization `alternateName`, llms.txt, dan teks footer kini konsisten menyebut SENTRA SAGARA KLIMA = Sagara Klima; meta description default 3 bahasa menyebut "anak usaha PT Sentra Indoklima … sejak 2007".
- **llms.txt kini memuat atribusi partner** (digiman.id, juraganwebsite.web.id, pusatperizinan.com) — membantu mesin pencari AI merujuk entitas dengan benar.

### Changed
- Default `stat_year` 2008 → **2007** + meta_default 3 bahasa (instalasi baru). Untuk situs yang SUDAH terpasang: ubah **Pengaturan → Berdiri Tahun = 2007** agar footer/JSON-LD konsisten.
- Footer menautkan /tentang-kami + /llms.txt di strip bawah.

### Verified (audit, tidak diubah)
- SEO per halaman SUDAK aktif di semua rute (title/description/canonical/OG/Twitter/hreflang+JSON-LD: Organization, WebSite+SearchAction, Product, Article, BreadcrumbList, FAQPage, ItemList, AboutPage) — 1 produk = 1 halaman dengan schema Product + gambar produk sebagai og:image.
- sitemap-index.xml + sitemap.xml + sitemap-produk-N.xml + sitemap-gambar.xml di-serve dinamis dengan hreflang; robots.txt membuka penuh 16 crawler AI (GPTBot, ClaudeBot, PerplexityBot, dll) + RSS.

## [1.9.2] — 2026-12-24 (UNGU BIRU)

> Rebrand visual menyeluruh: identitas **ungu-biru** (#4F46E5) pada **satu tema terang**; sistem ikon SVG anti-"?"; header standar internasional. Semua kontras kunci dihitung numerik (WCAG 2.2 AA lulus).

### Changed
- **Identitas warna baru** — storefront satu tema terang: primary #4F46E5 (hover #4338CA, deep #312E81), heading #1E1B4B, teks #1E293B, latar #F7F7FC, surface #FFFFFF, garis rgba(79,70,229,.14); tombol WhatsApp teal resmi #0F766E→#115E59 (putih 5,5:1); aksen emas hanya untuk badge diskon. 19 kombinasi kontras diuji — lulus AA.
- **Mode siang/malam dihapus** — tombol 🌙, JS localStorage `sagara_theme`, blok `html[data-theme="light"]`, dan meta theme-color dinamis dibersihkan; satu tema konsisten di semua halaman.
- **Header v2** — satu baris tanpa wrap: logo · nav · pencarian · keranjang/favorit (SVG) · bahasa ringkas ID/EN/中文 · WA. Nav penuh ≥1367px, burger di bawahnya; status aktif = garis gradien, bukan blob.

### Fixed
- **Ikon "??"/emoji rusak** — seluruh ikon UI (keranjang, favorit, bandingkan, WA, tag, why-us, sosial, 10 ikon kategori) kini SVG inline lewat `icon_svg()` / `category_icon()` baru di `app/helpers.php`; ikon kategori dipetakan dari **slug** sehingga kebal data emoji rusak di database.
- **Tombol kartu produk terpotong** — baris aksi diformat ulang: CTA WhatsApp lebar penuh 1 baris + "Baca Selengkapnya"/keranjang di baris kedua; ikon hati/bandingkan jadi tombol bulat bersih di atas foto.
- **Token CSS tak terdefinisi** — `--muted`, `--bg`, `--grad-text` dipakai halaman Tentang tanpa pernah didefinisikan (judul berisiko transparan/tak terlihat); kini didefinisikan di `:root`.
- **admin.css** — aksen cyan → ungu (panel admin tetap gelap, ikut identitas baru).

## [1.9.0] — 2026-12-18 (CAMAR EMAS)

> Batch 11 — Portal Reseller, Analitik & Staging: 4 langkah roadmap baru (#97 portal reseller tahap pencatatan, #67 heatmap-lite self-hosted, #62 GA4 ecommerce events, #72 staging environment) + 4 perbaikan yang ditemukan lewat pengujian runtime nyata (PHP 8.2 + SQLite sandbox, smoke test resmi 21/21 + uji fungsional 32/32 — semuanya hijau).

### Added
- **Portal reseller tahap pencatatan (Roadmap #97)** — TANPA harga publik sesuai kebijakan: tabel `customers` (status `pending/active/rejected`, aktivasi manual oleh admin) + `customer_quotes` (migrasi `202612180015-reseller`); halaman publik **/reseller** (tab login/daftar, honeypot + time-trap + CSRF, rate 5 gagal login/15 menit, pendaftar baru "menunggu verifikasi" dengan pesan jelas) dan **/reseller/portal** (profil, riwayat permintaan penawaran + status `baru→diproses→selesai` + catatan tim, form permintaan baru maks 10/hari, tombol chat WhatsApp follow-up); modul admin **🤝 Reseller** (daftar + pencarian + filter status + statistik permintaan, detail pelanggan: aktivasi/ditolak + catatan internal + ubah status permintaan + hapus permanen); robots `Disallow: /reseller/portal`; notifikasi Telegram opsional saat ada permintaan baru; i18n 55 kunci × 3 bahasa; sesi portal terpisah dari admin (`customer_id`, regenerasi id, idle 2 jam).
- **Heatmap-lite self-hosted (Roadmap #67)** — varian TANPA GA4 & TANPA PII (tidak ada IP/UA/cookie pelacak): modul JS merekam **milestone scroll 25/50/75/100%** + **zona klik x,y dalam % dokumen**, dikirim via `navigator.sendBeacon` (fallback `fetch keepalive`) ke **POST /api/heat** → tabel `heat_events` (migrasi `202612180014-heat-events`, tanpa IP); validasi ketat server (path absolut ≤190, val pola sesuai kind) + rate 60 event/jam/sesi + guard 20.000 event/hari + toggle **Pengaturan → 🔒 Mode Situs → "Heatmap-lite"** (default MATI); modul admin **🔥 Heatmap**: 4 kartu ringkasan (event, klik, rata-rata scroll, status rekaman), tabel **halaman terpanas** (event/klik/scroll%/terakhir, rentang 7/30 hari), daftar **zona klik terpanas** dengan bucket 5% (kolom A–T × baris 1–20), tombol bersihkan data > 90 hari.
- **GA4 ecommerce events (Roadmap #62)** — `view_item` (detail produk) & `view_item_list` (beranda featured/katalog) dikirim dari data route `window.SSK.ga` (server-side, akurat walau JS grid render ulang); event interaksi: **`contact_click`** pada semua tautan WhatsApp (pengganti `add_to_cart` karena tanpa checkout), **`search`** saat submit pencarian, **`generate_lead`** saat submit form kontak — semua **tanpa field harga** (kebijakan tanpa harga publik); hanya aktif saat `ga4_id` diisi (gtag sudah dimuat layout); dokumentasi toggle di Pengaturan → 📈 SEO & Analytics.
- **Staging environment (Roadmap #72)** — `.cpanel/deploy.sh` **v3**: argumen `--branch <b>` (checkout sebelum deploy), `--dest <dir>`, dan **`--staging`** (dest `~/staging` — tak pernah menyentuh `public_html`, blok `.htaccess` X-Robots-Tag noindex di-ensure idempoten dengan marker `SENTRA SAGARA KLIMA-STAGING-NOINDEX`, `config.php` staging disalin dari `~/config-staging.php` di luar repo agar kredensial tak masuk git); konfigurasi **`app_env`** baru (`config-sample.php`) → saat `staging`: header `X-Robots-Tag: noindex, nofollow` di seluruh respons + meta robots `noindex, nofollow` + banner merah "🧪 STAGING" di panel admin.

### Fixed
- **Portal reseller 500 (bug v1.9.0-dev, tertangkap uji runtime)**: rute `/reseller/*` memanggil `aback()` yang hanya ada di panel admin → `Call to undefined function` uncaught → registrasi/login portal selalu 500. Kini helper `rback()` di storefront `index.php` (15 pemanggilan diganti).
- **E_WARNING tiap buka /admin/heat (bug v1.9.0-dev)**: ternary `$days = in_array((int)($_GET['d'] ?? 7), [7,30]) ? (int)$_GET['d'] : 7` — cabang `true` tetap membaca `$_GET['d']` yang tidak ada saat URL tanpa `?d=`. Kini `$dRaw` dihitung sekali.
- **Staging selalu terbaca production (bug v1.9.0-dev)**: `define('SSK_APP_ENV', ...)` ditulis SEBELUM `config.php` dimuat → `$GLOBALS['SSK_CONFIG']` masih kosong → staging tak pernah aktif. Define dipindah setelah require config + override env_file.
- **Blok header staging ganda di bootstrap (bug v1.9.0-dev, tertangkap fatal)**: sisa blok `header('X-Robots-Tag…')` lama di atas file memakai konstanta sebelum didefinisikan → fatal `Undefined constant "SSK_APP_ENV"` di seluruh halaman. Blok usang dihapus (fatal tertangkap di menit pertama karena server sandbox 500 menyeluruh).

### Notes
- Roadmap: **87/99 selesai** (#62 #67 #72 #97 baru). Sisa 12: #7 #27 #83 #57 #58 #99 menunggu pihak eksternal (SMTP/service account/VAPID/kunci AI); #70 #90 #91 #92 #96 ⏸ TUNDA (kebijakan harga); #94 opsional berbayar.
- Uji runtime Batch 11: **32 kasus fungsional hijau** (portal reseller 14, heatmap 6, GA4 5, staging 4, keamanan/peran 3) — smoke test resmi **21/21** tetap hijau, lint 82 file PHP + node --check JS/SW bersih, 55 kunci bahasa baru tersinkron sempurna (317×3).
- Modul admin kini **24** (+🤝 Reseller, +🔥 Heatmap).

## [1.8.0] — 2026-12-18 (ALAP-ALAP EMAS)

> Batch 10 — Bundling & Gudang Lanjutan: 5 langkah roadmap baru (#39 bundling, #95-lanjutan transfer/mutasi stok, #52-lanjutan aksi massal media, #61-lanjutan widget stok gudang, #73 rollback 1-klik) + 4 perbaikan yang ditemukan lewat pengujian runtime nyata (smoke test resmi 21 poin + uji fungsional 41 kasus + uji siklus deploy/rollback 16 kasus — semuanya hijau).

### Added
- **Produk bundling (Roadmap #39)**: paket 2+ SKU sebagai kartu tersendiri — tabel `bundles` + `bundle_items` (qty per komponen), modul admin **🎁 Bundling** (CRUD penuh + picker SKU ber-datalist dengan baris dinamis + qty per komponen + upload gambar + badge), halaman publik **/bundling** (daftar) & **/bundling/{slug}** (detail: komponen SKU + qty, CTA WhatsApp dengan daftar paket otomatis via `bundle_wa_text()`), strip "Paket Bundling Hemat" di beranda, chip cross-sell "Tersedia juga dalam paket hemat" di detail produk komponen, semua masuk **sitemap** + hreflang 3 bahasa, i18n lengkap 15 kunci × 3 bahasa. Sesuai kebijakan: **tanpa harga publik** — penawaran paket tetap via WhatsApp.
- **Transfer stok antar gudang + riwayat mutasi (Roadmap #95 lanjutan)**: modul admin **🔀 Transfer & Mutasi** — transfer antar gudang (atomic: transaksi DB + validasi stok asal, upsert baris tujuan), mutasi **masuk** (barang datang/retur) & **keluar** (pemakaian/rusak), tabel `stock_moves` sebagai audit trail lengkap (SKU, alur gudang asal→tujuan, qty, jenis, catatan, operator, waktu), halaman **riwayat mutasi** 100 entri terakhir dengan filter gudang & jenis, widget "Mutasi Terbaru (10)" di form transfer, invalidasi cache ringkasan otomatis tiap mutasi.
- **Aksi massal media (Roadmap #52 lanjutan)**: panel pilih-banyak di library media — ☑ pilih semua / per file, **♻️ regenerasi WebP + thumbnail** massal, **📁 pindah album** massal (kosong = tanpa album), **🗑 hapus permanen** massal (file + thumbnail ikut) — semua dengan konfirmasi, jumlah terpilih realtime, dan pesan flash ringkasan; POST `/admin/media/bulk` dgn guard CSRF + audit log.
- **Widget stok gudang di dashboard (Roadmap #61 lanjutan)**: panel **🏬 Stok Gudang** (per gudang: SKU aktif + total unit + status, total lintas gudang) dan panel **⚠️ Stok Menipis ≤ 5 unit** (produk terbit dengan stok terendah, angka merah/kuning, tautan langsung ke form produk) — query hemat via `warehouse_summary()` cache 5 menit.
- **Rollback 1-klik (Roadmap #73)**: `.cpanel/deploy.sh` v2 kini **mengarsipkan rilis aktif** ke `~/sagara-releases/<timestamp>/` sebelum setiap deploy (retensi 5, tanpa config/data runtime) + `.cpanel/rollback.sh` baru — restore perintah tunggal (daftar arsip, `--ya` untuk terbaru, atau id spesifik), snapshot `pre-rollback` otomatis agar bisa maju lagi, penanda `.last-rollback.txt`, panduan lengkap di `docs/PANDUAN-AUTODEPLOY-CPANEL.md`. Teruji end-to-end di sandbox (2 deploy + rollback ×3 mode).

### Fixed
- **Detail paket kosong tanpa pesan (bug v1.8.0-dev, tertangkap uji runtime)**: `bundle_items_of()` & query form edit memakai `ORDER BY bi.id` — tabel `bundle_items` **tidak punya kolom id** (komposit) → exception diam-diam tertelan try/catch → halaman paket tampil tanpa komponen. Kini `ORDER BY bi.sort, bi.product_id`.
- **rollback.sh mati diam saat input ditutup (bug v1.8.0-dev)**: `read` mengembalikan gagal saat EOF → `set -euo pipefail` mematikan skrip sebelum opsi batal dievaluasi. Kini `read … || true` + inisialisasi eksplisit `pick=""`.
- **Skrip uji**: 3 asersi diperbaiki (flash admin muncul SETELAH redirect → uji kini ikut `-L`; POST media wajib menyertakan field `_csrf`; editor pakai token CSRF sendiri) — bukan bug aplikasi, tapi benar-benar diverifikasi perilaku sebenarnya.
- **Guard WebP tanpa dukungan**: lingkungan GD tanpa WebP kini diuji eksplisit untuk aksi massal — pesan ramah (bukan 500) dan file biarkan apa adanya, konsisten dengan guard regenerasi tunggal v1.7.0.

### Notes
- Roadmap: **53/99 selesai** (#39 #73 baru; #52 #61 #95 naik level). Item ⏸ TUNDA tetap menunggu kebijakan harga/checkout.
- Uji runtime Batch 10: **57 poin hijau** (41 fungsional + 16 deploy/rollback) — smoke test resmi 21/21 tetap hijau.
- Berikutnya (usulan Batch 11): #57 AI alt-text generator, #58 auto-translate draf, #62 GA4 ecommerce events, #97 portal reseller (tanpa harga publik — tahap pencatatan), #72 staging environment.

## [1.7.0] — 2026-12-18 (RANGKONG EMAS)

> Batch 9 — Ops & Alat: 5 langkah roadmap baru (#40 #52 #68 #76 #95) + 5 perbaikan yang ditemukan lewat pengujian runtime nyata (PHP 8.2 + SQLite di sandbox, smoke test resmi 21 poin + uji fungsional admin 27 kasus + verifikasi QR dengan decoder standar ZXing).

### Added
- **QR code per produk (Roadmap #40)**: generator QR Model 2 **murni-PHP** baru (`app/qrcode.php`) — mode byte UTF-8, versi 1–20, level ECC L/M/Q/H dengan boost otomatis, pemilihan mask otomatis via skor penalti standar ISO 18004, Reed–Solomon GF(2⁸/0x11D). **Kebenaran diverifikasi end-to-end dengan decoder ZXing: 8/8 kasus lolos** (termasuk 中文 UTF-8, lompatan versi 9→10, interleave multi-blok v15). Rute `/admin/produk/qr/{id}` menyajikan PNG (isi = URL produk), tombol ▦ unduh di daftar produk, panel QR + unduh + label di form produk, dan **lembar label cetak 88×50 mm** (`/admin/produk/qr-label?ids=…`, 2 kolom per A4, QR + SKU + nama + merek + chip SENTRA SAGARA KLIMA, siap label rak gudang) dengan tombol "🏷 Cetak label QR terpilih" untuk produk tercentang.
- **Media library v2 (Roadmap #52)**: kolom `media.folder` (album) + `media.alt_id/_en/_zh` (alt-text per bahasa). UI baru: **pencarian** (judul/path), **filter chip album** (termasuk "Tanpa album"), **edit metadata** per item (judul, album, alt-text 3 bahasa — dipakai pembaca layar & SEO gambar), **♻️ Regenerasi** WebP + thumbnail 400px per item, dan upload dengan **album** + **chip watermark SENTRA SAGARA KLIMA opsional** (badge kecil kanan-bawah). Pagination 48 item.
- **Laporan mingguan email (Roadmap #68)**: `tools/weekly_report.php` untuk cron Senin 08:00 — pesan kontak + belum dibaca, produk baru, skor SEO rata-rata, SKU habis/pre-order, konten terpopuler 7 hari, 404 terbanyak (bahan redirect), backup terakhir. Kirim via `mail()`; **salinan HTML selalu tersimpan** `data/logs/weekly-last.html` + JSON ringkasan; **fallback Telegram** bila mail tidak terkirim. Panduan cron di `docs/PANDUAN-OPS.md §7a`.
- **Docker dev environment (Roadmap #76)**: `docker/Dockerfile` (PHP 8.3-Apache + mod_rewrite + gd/webp + pdo_mysql + zip), `docker-compose.yml` (web + MySQL 8 + phpMyAdmin), `docker/php.ini`, dan panduan lengkap `docs/PANDUAN-DOCKER.md` (`docker compose up -d --build` → http://localhost:8080, host DB = `db`).
- **Multi-gudang stok (Roadmap #95)**: tabel `branches` + `product_stock` (migrasi `202612180010-multigudang`, seed **Gudang Glodok** & **Gudang Timur**). Modul admin **🏬 Gudang** (CRUD + toggle aktif + jumlah SKU tercatat; kode gudang duplikat ditolak dengan pesan ramah). Form produk menyediakan **input qty per gudang**; halaman produk publik menampilkan **"Stok per Gudang: Gudang Glodok (12 unit) · Gudang Timur (5 unit)"** — hanya gudang aktif, i18n 3 bahasa.
- Smoke test tak berubah (21 poin) — seluruh fitur baru diuji lewat suite fungsional khusus (27 kasus).

### Fixed
- **QR loss 1 codeword ECC (bug v1.7.0-dev)**: blok Reed–Solomon dibangun tanpa slot *pad* blok-pendek yang di-skip saat interleave → 1 codeword ECC hilang → kode tak terbaca. Konstruksi blok kini persis semantik ISO 18004 (`shortLen+1`, pad di indeks `shortLen-eccLen`) — terbukti terdekode ZXing `valid: True`.
- **Upload media 500 di SQLite (BUG-5, warisan v1.4)**: `prepare('INSERT IGNORE …')` di LUAR `try` melempar exception saat `prepare()` (SQLite memvalidasi sintaks pada prepare, bukan execute) → upload media selalu gagal di mode demo/SQLite. Prepare dipindah ke dalam `try` (pola `save_setting`).
- **Stok per gudang tak tersimpan (BUG-6, v1.7.0-dev)**: pola prepare-upfront yang sama di `product_stock_sync()` — kini prepare+execute berpasangan di dalam try dengan fallback `ON CONFLICT`.
- **Upload 500 fatal di hosting GD tanpa WebP (BUG-7, portabilitas)**: tanpa `imagewebp`, upload selalu fatal. Kini fallback elegan: simpan JPG/PNG/GIF asli; regenerasi WebP memberi pesan jelas alih-alih 500.
- **Kunci bahasa duplikat (BUG-8)**: blok `tag_label/tag_desc/banner_promo` v1.6.0 terduplikasi di `lang/id.php`, `lang/en.php`, `lang/zh.php` (duplicate array keys) — duplikat dihapus.

### Notes
- Roadmap: **48/99** selesai. Berikutnya (usulan Batch 10 — v1.8.0): #7 OTP email, #27 Search Console API, #39 bundling, #52 lanjutan (watermark massal), #57/#58 AI draf, #95 lanjutan (transfer stok antar gudang).
- Migrasi `202612180010-multigudang` + `202612180011-media-v2` dijalankan otomatis saat deploy; verifikasi via `php migrate.php --status`.
- Uji fungsional batch ini: **27/27 PASS** (login, produk baru + stok 2 gudang, storefront ID/EN/ZH, QR PNG + decode ZXing, label tunggal + batch, media upload folder+chip, metadata alt 3 bahasa, regen, pencarian/filter, modul Gudang CRUD + anti-duplikat, weekly report + arsip) + smoke test resmi **21/21** + fresh-install bersih (739 produk, 11 migrasi).
- **QR encoder diuji independen**: 8 kasus (URL pendek/panjang, WA text, 中文, boundary versi 10/11, v15 multi-blok) didekode ZXing dengan `valid=True`.

## [1.6.0] — 2026-12-18 (MERAK EMAS)

> Batch 8 — Konten Skala & Growth: 6 langkah roadmap baru (#37 #38 #56 #59 #69 #93) + 3 perbaikan yang ditemukan lewat pengujian runtime nyata (PHP 8.3.13 + SQLite, server `php -S router.php`, smoke test resmi 21 poin + uji fungsional admin 37 kasus).

### Added
- **Tag produk bebas (Roadmap #38)**: tabel `tags` + `product_tags` (many-to-many, maks 20 tag per produk). Field **Tag bebas (pisah koma)** di form produk admin — tag baru dibuat otomatis. Chip `#tag` di detail produk → halaman **kluster `/tag/{slug}`** (indexable, JSON-LD ItemList + breadcrumb) yang juga masuk **sitemap.xml**. Filter katalog `?tag=` berjalan lewat `EXISTS` anti-injeksi (slug dibersihkan `[^a-z0-9\-]`). Cache kluster otomatis di-invalidate saat tag produk berubah.
- **Riwayat konten / revisi (Roadmap #56)**: tabel `revisions` — **setiap simpan artikel/halaman otomatis menyimpan snapshot** keadaan sebelumnya (judul, excerpt, konten, meta, kategori — 3 bahasa), retensi **5 terakhir per konten**. Halaman **🕓 Riwayat Revisi** di editor dengan tombol **↩️ Pulihkan** 1-klik; restore juga menyimpan snapshot keadaan saat ini dulu, jadi tidak ada sejarah yang hilang.
- **Riwayat harga internal (Roadmap #37)**: tabel `price_history` — tercatat **hanya saat nilai harga berubah** (khusus admin, TIDAK pernah tampil publik, sesuai kebijakan tanpa harga). Panel **📉 Riwayat Harga** di form produk menampilkan **sparkline SVG** (maks 12 titik, tooltip tanggal+nominal) + ringkasan arah **naik/turun/tetap** sejak snapshot pertama. Produk lama otomatis dapat titik *baseline* harga semula sekali saja.
- **Banner promo manager (Roadmap #69)**: modul admin baru **📢 Banner** — gambar (upload/URL), judul/alt, tautan, posisi (**Beranda** di bawah hero / **Katalog** di atas grid), **periode mulai–selesai** (kosong = selalu aktif), urutan, toggle aktif/nonaktif. Periode di luar rentang otomatis disembunyikan; cache banner di-invalidate saat simpan/hapus/toggle.
- **Testimoni foto + rating agregat (Roadmap #59)**: kolom `testimonials.photo` — upload **foto pelanggan** (avatar bulat) di kartu testimoni beranda + gerbang moderasi **✅ Disetujui** di form admin. JSON-LD Organization kini membawa **`aggregateRating`** (rata-rata + jumlah testimoni disetujui) untuk rich result Google.
- **Notifikasi Telegram pesan kontak (Roadmap #93)**: setiap pesan kontak baru masuk → dikirim ke chat Telegram admin (format rapi: nama, kontak, subjek, cuplikan isi). Toggle **🔔 Notifikasi pesan kontak baru** di Pengaturan (default **aktif** saat token terisi; simpan eksplisit saat tidak dicentang — pola anti-bug maintenance v1.4.0).
- Smoke test resmi +2 pemeriksaan dinamis: **Landing tag** (slug pertama dari sitemap) & **Sitemap tag cluster** — hanya jalan bila sudah ada tag aktif.

### Fixed
- **Invalidasi cache palsu (bug v1.6.0-dev, tertangkap uji runtime)**: pola `cache_set($k, [], 1)` untuk "menghapus" cache malah mengembalikan **array kosong sebagai HIT valid** selama TTL berjalan → aggregateRating & kluster tag kosong sesaat. Kini ada helper **`cache_clear($key)`** (DELETE baris) dipakai di banner, agregat testimoni, dan kluster tag.
- **Riwayat harga tanpa titik awal (bug v1.6.0-dev)**: produk lama yang baru pertama kali diubah harganya hanya punya 1 titik → arah grafik selalu "tetap". Kini baseline harga semula disematkan otomatis (sekali) sebelum titik perubahan pertama.
- **Restore revisi salah target (bug v1.6.0-dev)**: `revision_get()` mengembalikan `id` tabel revisi, bukan ID konten — handler restore kini memakai metadata `__entity_id` dan membuang kunci `__rid/__entity_id/__when` sebelum UPDATE.

### Notes
- Roadmap: **43/99** selesai + 4 paket penjualan. Berikutnya (usulan): #40 QR per produk, #52 media library v2, #59 lanjutan (foto galeri), #68 laporan mingguan email, #76 docker dev, #95 multi-gudang.
- Migrasi 202612180005–202612180009 dijalankan otomatis saat deploy; verifikasi via `php migrate.php --status`.
- Uji fungsional batch ini: **37/37 PASS** (banner CRUD+toggle+periode, tag sync+landing+sitemap+filter, revisi capture+restore, riwayat harga baseline, testimoni+aggregateRating) + smoke test resmi 21/21.

## [1.5.0] — 2026-12-18 (NURI HIJAU)

> Batch katalog & integrasi: 11 langkah roadmap baru (#31 #32 #34 #35 #53 #54 #80 #84 #85 #89 #98) + 10 bugfix yang ditemukan lewat pengujian runtime nyata (server PHP 8.3 + SQLite + smoke test 21 poin + uji admin 6 poin).

### Added
- **Filter facet spesifikasi (Roadmap #31)**: katalog kini bisa difilter per **Tipe** (scroll/piston/screw/split…) dan **Refrigerant** (R32/R410A/R134a…) langsung dari kolom `specs` JSON — nilai facet dihitung dari data nyata dengan jumlah produk, di-cache 60 menit (siap 20.000+ SKU), tersedia di sidebar katalog + API (`?tipe=` `?ref=`).
- **Perbandingan produk (Roadmap #32)**: tombol ⚖ di setiap kartu produk (maks 3 SKU, localStorage) + bar mengambang "Bandingkan (n/3)" + halaman **/bandingkan** dengan tabel spesifikasi berdampingan (union semua kunci specs, badge stok, CTA WhatsApp per kolom). Tanpa harga, sesuai kebijakan.
- **Import/Export CSV produk (Roadmap #34)**: tombol ⬇ CSV / ⬆ Import di daftar produk admin. Export seluruh kolom inti (UTF-8 BOM, aman Excel); import mode **upsert** (perbarui slug yang ada) atau **replace** (hanya baru), validasi per baris, **satu transaksi penuh dengan rollback** bila error fatal, laporan baris ditolak, maks 2.000 baris. Khusus super admin.
- **Bulk edit produk (Roadmap #35)**: checkbox di daftar produk + panel aksi massal — publish/draft, set unggulan, ubah ketersediaan, pindah kategori/merek, hapus permanen (dengan konfirmasi). Khusus super admin; setiap aksi tercatat di audit log.
- **Jadwal publikasi (Roadmap #54)**: kolom `products.published_at` (artikel sudah punya) — produk/artikel dengan tanggal masa depan **belum tampil** di katalog, detail, related, beranda, autocomplete, sitemap (index/produk/gambar), RSS, dan API sampai waktunya tiba. Form admin menyediakan input `datetime-local`. Baris lama (NULL/kosong) = selalu tampil.
- **Migration system formal (Roadmap #80)**: tabel `migrations` sebagai ledger + `app/migrations.php` berisi 4 migrasi awal (baseline, jadwal publikasi + normalisasi tanggal artikel, kategori artikel, tabel api_rate). Dijalankan otomatis di bootstrap tiap request (idempoten) + CLI **`php migrate.php`** (`--status` untuk melihat saja).
- **API publik read-only v1 (Roadmap #89)**: `GET /api/v1/produk.json` (pagination + filter katalog + facet), `/api/v1/produk/{slug}.json` (detail + fitur + kompatibel), `/api/v1/kategori.json`, `/api/v1/merek.json`. **Rate limit 60 req/menit per IP** (HTTP 429 + Retry-After + header X-RateLimit-*), **kunci opsional** `X-API-Key`/`?key=` diatur di Pengaturan admin, CORS terbuka, cache 5 menit, tanpa harga.
- **Dokumentasi API (Roadmap #98)**: **/api-docs** (halaman manusia 3 bahasa) + **/openapi.yaml** (spec OpenAPI 3.1 lengkap: parameter, respons, error 401/404/429) + `docs/openapi.yaml` di repo.
- **TOC otomatis artikel (Roadmap #53)**: heading `##`/`###` di konten markdown kini diberi anchor id stabil; artikel dengan ≥3 heading mendapat kotak **Daftar Isi** yang bisa diklik. Plus **kategori artikel** (kolom `articles.cat`) dengan chip filter di halaman /artikel.
- **Splash iOS (Roadmap #84)**: 7 gambar `apple-touch-startup-image` per ukuran perangkat (iPhone SE–15 Pro Max + iPad Pro) dengan latar brand #0b1120 + logo, dibuat oleh `tools/build_splash.php` (GD, murni PHP).
- **PWA shortcuts dinamis (Roadmap #85)**: `/manifest.webmanifest` kini dinamis — shortcut mengikuti **3 kategori terpopuler 30 hari** (dari view_stats) dengan fallback kategori sort + cache 1 jam; file statis `/assets/manifest.webmanifest` tetap ada untuk demo.
- Pengaturan admin: field **Kunci API publik** + `robots.txt` kini Disallow `/api/`, `/bandingkan`, `/migrate.php`.

### Fixed
- **Dashboard admin 500 untuk SEMUA pengguna (bug v1.4.0)**: `max(1, ...array_slice($trend, -7, 7, true))` menyebarkan array berkunci string (tanggal) — PHP 8 menganggapnya named parameter (`max() does not accept unknown named parameters`). Kini dibungkus `array_values()`.
- **3 sitemap 500 (bug v1.5.0-dev, tertangkap smoke test)**: `pub_sql('p')` dipakai pada query tanpa alias (`FROM products`) → `no such column: p.published_at`. `pub_sql()` kini mendukung dipanggil tanpa alias.
- **Urutan artikel salah (bug lama)**: kolom `articles.published_at` campur format (seed = int timestamp, admin = ISO-8601) — `ORDER BY` varchar memberi urutan liar. Migrasi formal menormalkan semua nilai lama ke ISO + helper `art_ts()` dipakai di semua tampilan.
- **RSS pubDate salah (bug lama)**: `feed_xml()` memakai `time()` untuk artikel berformat ISO — tanggal RSS kini dari `strtotime()` nilai asli.
- **Smoke test gagal senyap (bug v1.3.0)**: mismatch status HTTP menaikkan `fail++` tanpa output — 3 sitemap 500 tak terlihat di laporan. Kini setiap gagal tercetak (`HTTP 500, harap 200`). Smoke test ditambah 6 pemeriksaan baru (API v1 ×3, api-docs, openapi, bandingkan) — total 21.
- **Bulk edit ids tidak terbaca (bug v1.5.0-dev)**: JS mengirim `ids` sebagai JSON string, handler meng-cast langsung ke array → 0 produk terpilih. Kini json_decode dulu (form array biasa tetap diterima).
- **Duplikat email user saat edit = 500 (bug lama)**: PDOException di UPDATE `/users/simpan` tidak tertangkap — kini flash "Email sudah dipakai pengguna lain".
- **Filter katalog `min`/`max` mati (dead code)**: parameter harga diteruskan antar view namun tak pernah dipakai query (kebijakan tanpa harga) — dihapus dari `$f` dan `buildUrl`.
- **Service worker manifest path**: precache kini menunjuk manifest dinamis `/manifest.webmanifest` (bukan `/assets/…`), cache name mengikuti rilis (sagara-v1.5.0).
- **Admin daftar artikel: tanggal non-numeric selalu tampil "hari ini"** — kini via `art_ts()`; baris tanpa tanggal tampil "—".

### Notes
- Roadmap: **37/99** selesai + 4 paket penjualan. Berikutnya (usulan): #37 riwayat harga, #38 tag produk, #40 QR per produk, #59 testimoni foto + aggregateRating, #68 laporan mingguan, #76 docker.
- Migrasi DB dijalankan otomatis saat deploy pertama v1.5.0; ops dapat memverifikasi via `php migrate.php --status`.

## [1.4.0] — 2026-12-18 (JALAK BALI)

> Batch keamanan & fondasi: Fase 1 Roadmap hampir tuntas, plus bugfix runtime yang ditemukan lewat pengujian nyata (server PHP + SQLite + smoke test 15 poin).

### Added
- **Viewer Log Aktivitas /audit (Roadmap #6)**: halaman admin dengan filter pencarian, aksi, entitas, rentang tanggal + pagination; aksi kini juga mencatat `duplicate` dan `logout-idle`. Khusus super admin (editor otomatis 403).
- **Session hardening admin (Roadmap #5)**: idle timeout 60 menit (atur via `admin_idle_minutes` di config) — sesi kedaluwarga dimusnahkan + catat `logout-idle` di audit; halaman login menampilkan pesan `?idle=1`. Cookie sesi kini juga `Secure` otomatis saat HTTPS (sudah) + regenerasi ID saat login (sudah) — kini lengkap.
- **Analitik internal (Roadmap #61 #64 #65 #66)**: tabel `view_stats (d, path, kind, hits)` + unique index — pageview & 404 agregat harian tanpa PII (UA internal SENTRA SAGARA KLIMA-CMS dikecualikan); halaman **/admin/analitik** dengan grafik SVG murni 30 hari (pageview/pesan/404), export CSV, konten terpopuler 7 hari, dan funnel internal katalog → detail → kontak; dashboard admin dapat panel tren 7 hari. URL 404 otomatis tidak dihitung pageview.
- **Status ketersediaan produk (Roadmap #33)**: kolom `products.availability` (`ready|preorder|habis`) + migrasi otomatis DB lama; badge 3 warna di kartu & detail produk, field di form admin, filter `?avail=` di katalog.
- **Duplikasi produk 1-klik (Roadmap #36)**: tombol ⧉ di daftar produk → salinan draft (`-COPY`) langsung ke form edit.
- **Dark mode storefront (Roadmap #46)**: toggle 🌙/☀️ di header + preferensi `prefers-color-scheme`, persist localStorage, tema terang penuh via token CSS `html[data-theme="light"]`, `theme-color` meta ikut berubah.
- **Halaman offline PWA (Roadmap #82)**: `assets/offline.html` trilingual + service worker kini fallback HTML network-first → cache → offline.
- **Zoom galeri produk (Roadmap #87)**: lightbox pinch-zoom murni JS/CSS (wheel, drag-pan, dblclick, dua-jari pinch, Esc).
- **Pull-to-refresh (Roadmap #88)**: indikator halus di mobile saat scroll di puncak halaman → refresh >70px.
- **UTM pada semua tombol WA (Roadmap #63)**: `wa_link($nomor, $teks, true)` menambah `utm_source=wa&utm_medium=web&utm_campaign=<route>` — kartu produk, detail, widget WA, bottom-nav, header.
- **robots.txt anti-bot (Roadmap #9)**: blokir 9 scraper SEO agresif (Semrush/Ahrefs/MJ12/DotBot/BlexBot/SerpstatBot/PetalBot/BUbiNG/SemrushBot-SA) — mesin pencari AI tetap dibuka penuh sesuai kebijakan; opsi `Crawl-delay` 0–30 detik dan toggle blokir dari SEO Center.
- **Hardening upload media (Roadmap #8)**: batas ukuran 5 MB; `data/uploads/.htaccess` mematikan PHP engine + menolak semua berkas skrip di folder upload.
- **Secrets management (Roadmap #74)**: `config.php` dapat menunjuk `env_file` di luar webroot (`SSK_DB_HOST/_PORT/_NAME/_USER/_PASS`, `SSK_DEBUG`) — kredensial tak pernah masuk repo.
- **Installer menolak PHP < 8.0 (Roadmap #75)**: halaman 503 mandiri 3 bahasa dengan petunjuk upgrade cPanel sebelum persyaratan ditampilkan.
- `/status.json` kini ikut memuat codename rilis.

### Fixed
- **`/en/` dan `/zh/` 404 (bug v1.1.0)**: routing subbahasa hanya aktif saat setting `sublang_urls = 1` — smoke test 15 poin pun gagal 2 poin. Kini prefix selalu diterima (setting hanya mengatur bentuk URL yang dihasilkan).
- **Maintenance mode tak bisa dimatikan dari UI (bug v1.0.x)**: checkbox tidak dicentang tidak dikirim browser dan handler hanya menyimpan kunci yang hadir di POST — nilai `1` menetap. Kini checkbox disimpan eksplisit `0` saat tidak dicentang, DAN handler Pengaturan memakai **whitelist** kunci (sebelumnya menyimpan *semua* kunci POST apa pun — risiko injeksi settings).
- **Smoke test berhenti prematur (bug v1.3.0)**: `break 2` di loop marker menghentikan seluruh pemeriksaan berikutnya begitu satu marker hilang — kini hanya pemeriksaan itu yang ditandai gagal.
- **Handler `/status.json` duplikat** di `index.php` (blok kedua tak pernah terjangkau — dead code) dihapus.
- **Service worker cache name usang** `sagara-v1.0.1` tidak pernah di-naikkan sejak v1.0.1 — kini mengikuti versi rilis (v1.4.0) agar aset baru ter-refresh.
- **404 terhitung sebagai pageview** di v1.4.0-dev: hook pageview pre-router mencatat URL mati — kini dikompensasi saat `not_found_404()`.

### Notes
- Roadmap: 26/99 selesai + 4 paket penjualan. Fase 1 tersisa #7 (OTP email — menunggu SMTP aktif di hosting), #27 menunggu service-account GSC, #70/#90–#92/#96 tetap ⏸ TUNDA kebijakan tanpa harga publik.

## [1.3.0] — 2026-12-17 (MURAI BATU)

### Added
- **Paket Penjualan (permintaan pemilik)** — modul admin **Penjualan**: **Surat Penawaran**, **Invoice**, dan **Faktur Jalan** siap-cetak PDF dengan penulis PDF murni-PHP sendiri (`app/pdf.php`, tanpa dependensi); nomor otomatis `KN-PEN/INV/SJ-YYYYMMDD-NNN`, baris item dinamis, **harga opsional** per kebijakan tanpa harga publik (baris tanpa harga = "sesuai kesepakatan"; faktur jalan selalu tanpa harga), status dokumen, tanda tangan, instruksi pembayaran dari Pengaturan (bank/rekening/a.n.), dan tombol kirim-teks WhatsApp per pelanggan. PDF hanya bisa di-stream oleh admin.
- **Backup database harian (Roadmap #4)**: `tools/backup_cron.php` — mysqldump|gzip dengan fallback dump PDO murni-PHP; SQLite via `VACUUM INTO`; retensi 7 hari. Panduan cron: `docs/PANDUAN-OPS.md`.
- **Smoke test post-deploy (Roadmap #71)**: `tools/smoke_test.php` — 15 pemeriksaan (3 bahasa, katalog, detail produk tombol WA, 4 sitemap, robots, feed, admin login, 404, manifest, SW) + endpoint baru **`/status.json`** (cek kesehatan DB ringan).
- **CI lint GitHub Actions (Roadmap #77)**: `.github/workflows/lint.yml` — `php -l` seluruh repo + `node --check` JS + validasi JSON di setiap push.
- **Uptime monitor (Roadmap #78)**: `scripts/uptime_monitor.py` — ping `/status.json` tiap 15 menit via cron, alert Telegram saat down ≥2× berturut-turut dan saat pulih.
- **Error log terpusat (Roadmap #79)**: handler error/exception/fatal global → `data/logs/app.log` (JSON per event) + viewer **/admin/logs** (super admin, tombol bersihkan).

### Notes
- Roadmap #42 (Invoice PDF otomatis) terpenuhi oleh modul Penjualan — invoice standalone; keranjang→WA draft order tetap seperti semula.

## [1.2.0] — 2026-12-17 (CENDERAWASIH)

> **🔒 Kebijakan produk dicatat (PT Sentra Indoklima):** situs TANPA harga publik & TANPA fitur checkout — fokus jualan kompresor AC & sparepart, semua penawaran langsung via WhatsApp. Kolom harga DB tetap hanya untuk internal admin. Item roadmap yang butuh harga publik (#70, #90, #91, #92, #96) ditunda (⏸).

### Added
- **Sitemap index siap 20.000 SKU (Roadmap #18)**: `sitemap.xml` kini berisi URL core, produk dipecah ke `sitemap-produk-1..N.xml` (5.000/berkas), ditambah `sitemap-index.xml`; robots.txt mengarah ke index; SEO Center menampilkan jumlah berkas.
- **Image sitemap (Roadmap #25)**: `sitemap-gambar.xml` dengan `image:loc` + `image:title` + `image:caption` untuk Google Images.
- **Schema LocalBusiness/Store penuh (Roadmap #23)**: `openingHoursSpecification` terstruktur (override via setting `business_hours_spec`), `priceRange` HANYA bila diisi eksplisit (kosong = tidak dikirim, sesuai kebijakan), `sameAs` + Tokopedia, `contactPoint` dobel dibersihkan.
- **Schema VideoObject per produk (Roadmap #24)**: kolom `video_url` + field di form produk + badge "Video Produk" di galeri + JSON-LD.
- **Validator hreflang & canonical (Roadmap #22)**: tombol di SEO Center mem-fetch 7 halaman kunci × 3 bahasa dari domain aktif dan membandingkan dengan nilai yang seharusnya — laporan tabel OK/✘.
- **Redirect manager upgrade (Roadmap #21)**: halaman Redirect khusus — uji URL langsung (lookup DB + HTTP status + Location), import CSV maks 500 baris (`from,to[,type]`, INSERT IGNORE aman duplikat), daftar log 404 teratas untuk dijadikan redirect cepat.
- **Template judul per kategori (Roadmap #29)**: kolom `title_pattern` + field admin; placeholder `{nama}` & `{site}`; judul final tanpa suffix ganda.
- **Auto-post artikel ke Telegram (Roadmap #30)**: notifikasi otomatis saat artikel transisi ke publish (token & chat ID di Pengaturan; kosong = nonaktif).
- **Broken-link checker internal (Roadmap #28)**: `php tools/check_links.php` — menelusuri sitemap-index, cek semua URL (curl_multi), laporan JSON ke `data/logs/`, siap cron mingguan.
- **Minify pipeline (Roadmap #13)**: `php tools/minify.php` menghasilkan `assets/dist/sagara.min.css|js`; layout otomatis memakai dist bila ada, fallback sumber utuh.
- **Thumbnail WebP 400px (Roadmap #14)**: upload gambar kini juga menyimpan `-thumb.webp` untuk grid; kartu produk memakai thumb bila tersedia.
- **Query cache beranda (Roadmap #17)**: statistik & 4 grid unggulan di-cache 10 menit via tabel `settings` — tekan beban DB saat trafik naik.

### Fixed
- `jsonld_organization()` memiliki kunci `contactPoint` ganda (PHP memakai yang terakhir) — dibersihkan; `sameAs` kini menyertakan Tokopedia.

## [1.1.0] — 2026-12-17 (ELANG)

### Added
- **Wishlist tanpa login `/favorit` (Roadmap #43)**: ikon ♥ di setiap kartu produk + tombol besar di detail; tersimpan di `localStorage` (maks 80 SKU) dengan badge di header; halaman `/favorit` 3 bahasa merender kartu dari `/api/produk?slugs=…` (mode dinamis) atau `assets/search-index.json` (demo statis) — tanpa login, tanpa cookie pelacak.
- **"Baru Dilihat" (Roadmap #44)**: carousel 6 produk terakhir dilihat di halaman detail (localStorage, dirender klien), otomatis tersembunyi bila riwayat kosong.
- **Bagikan produk & filter (Roadmap #49 & #86)**: tombol `navigator.share` di detail produk dengan fallback salin-tautan; tombol "Bagikan Filter Ini" di sidebar katalog menyalin URL filter aktif.
- **Skeleton loading grid (Roadmap #50)**: shimmer 12 kartu saat filter/pagination katalog berpindah — feedback instan tanpa layout shift.
- **Bottom navigation mobile (Roadmap #81)**: bar bawah Home · Produk · Keranjang · Favorit · WA (tampil < 901px), badge keranjang & favorit, widget WA dan tombol ke atas otomatis terangkat agar tidak bertumpuk.
- **Preload aset kritis (Roadmap #12)**: `preload` CSS + logo di semua halaman, gambar LCP beranda `fetchpriority="high"`.

### Fixed
- **Demo statis**: `search-index.json` kini memakai URL gambar absolut (autocomplete di GitHub Pages sebelumnya memuat gambar 404 root-relative), `window.SSK.lang` diset per bahasa (pencarian di `/en/` `/zh/` sebelumnya selalu memakai nama ID), RSS demo kini benar-benar tersedia (`feed.xml.html`), dan `og:url` bersih tanpa artefak `index.php`.

## [1.0.3] — 2026-12-17 (RAJAWAL)

### Fixed
- **Penyebab "produk 0 / situs kosong" setelah install (AKAR MASALAH)**: seeding 739 produk dijalankan sinkron tanpa `set_time_limit` dan tanpa transaksi — di shared hosting gampang timeout di tengah jalan. Setelah itu auto-install tidak pernah dipicu lagi (pemicunya hanya "tabel `settings` belum ada"), dan percobaan re-install otomatis berikutnya menabrak `slug UNIQUE` → exception tak tertangkap → halaman 500 permanen.
- **`app/schema.php` — `seed_data()` ditulis ulang menjadi RESUMABLE & anti-gagal**: `set_time_limit(0)` + memory 512M; `INSERT IGNORE` (MySQL) / `INSERT OR IGNORE` (SQLite) sehingga aman dijalankan ulang tanpa duplikat; transaksi dengan commit tiap 100 baris (progres tersimpan walau terputus); bagian yang sudah lengkap dilewati (cek COUNT) agar resume cepat; file seed hilang/JSON rusak dicatat ke log dan bagian lain tetap disemai; mengembalikan statistik (baris tersisip + jumlah final DB + daftar error).
- **`app/bootstrap.php` — self-heal seeding**: flag `seed_done` hanya diset bila SEMUA bagian seeding sukses; kalau belum, request pertama yang lewat otomatis melanjutkan seeding. `install_schema()` dan `migrate_light()` dibungkus try/catch supaya DB setengah terpasang tidak lagi memunculkan halaman 500. Versi dinaikkan ke 1.0.3.
- **`install.php` — halaman "Instalasi Berhasil" kini JUJUR**: menampilkan jumlah produk/merek/artikel terverifikasi dari database (bukan klaim). Kalau 0 produk, tampil peringatan kuning + tautan ke alat diagnostik berbasis shared secret statis (fitur lama ini kemudian dipensiunkan dan tidak boleh digunakan). Installer juga kini `set_time_limit(0)`.
- **Alat diagnostik baru `cek-sagara.php`** (saat itu memakai shared secret statis; mekanisme tersebut kini dipensiunkan dan tidak boleh digunakan).: status PHP/ekstensi, kelengkapan `data/seed/`, jumlah baris per tabel, 15 baris terakhir log error, dan tombol "Jalankan ulang seeding" (resumable, tanpa duplikat).

## [1.0.2] — 2026-12-17 (BUAYA LAUT)

### Fixed
- **cPanel "Permission denied" saat Extract**: bukan bug zip — folder sisa deployment lama tidak bisa ditimpa. Rilis kini menyertakan `PANDUAN-DEPLOY-cPanel.txt` (langkah hapus-dulu-lalu-extract via File Manager, tanpa SSH) + `reset-perms.sh` (sinkronisasi izin 755/644 + opsi `--fresh` reset database).
- **Kompatibilitas handler PHP**: blok `php_flag display_errors off` dihapus dari `.htaccess` (bisa memicu 500 pada PHP-FPM); `display_errors` sepenuhnya dikontrol via `ini_set` di `app/bootstrap.php` — aman untuk Apache mod_php, LiteSpeed, dan PHP-FPM sekaligus.
- **Audit PHP 8.2 selesai**: 45 file PHP di-lint di PHP 8.4 — tanpa `utf8_encode/decode`, tanpa interpolasi `${}` terdeprekasi, tanpa kelas (bebas dynamic properties), installer memvalidasi ekstensi `pdo_sqlite`/`pdo_mysql`/`mbstring`/`gd` sebelum lanjut.

## [1.0.1] — 2026-12-10 (IMAGE AUTOPILOT)

### Added
- **Image Autopilot — 1 SKU = 3 ilustrasi studio**: 453 file WebP baru (151 SKU × utama/detail/samping, 800×800) di `assets/img/products/<kategori>/`, standar nama `<sku>-<slug>-01-utama|02-detail|03-samping.webp`.
- Wiring katalog: kolom `images` seed berisi 3 gambar per SKU → galeri detail langsung 3 slot; manifest `data/seed/product-images-manifest.csv`.
- Chip SENTRA SAGARA KLIMA menggantikan badge lama + label "ilustrasi produk" pada gambar (alt text SEO + kejujuran visual).
- `docs/PANDUAN-IMAGE-AUTOPILOT.md`: alur GitHub → hosting, standar penamaan §8, cara mengganti ilustrasi dengan foto asli + log hak penggunaan.

### Changed
- Alt text kartu & galeri produk memuat qualifier "ilustrasi produk".

---

## [Diarkip — batch awal pra-1.0.0] (semua item sudah dirilis live; tidak ada yang tertunda)

### Added
- **Logo 42 merek lengkap** — unduh resmi (clearbit/Google/Commons/image-search), seragam (trim+resize, alpha), tile galeri putih; merek internal/niche pakai monogram premium seragam.
- **Area layanan pengiriman** (`/area-layanan`): 38 provinsi & 514 kabupaten/kota (pemetaan resmi 4 provinsi baru Papua), pencarian instan client-side, JSON-LD Breadcrumb, i18n penuh, masuk sitemap & footer.
- **Desain "Luxury Light"**: gradasi emas pada judul, tile logo putih premium, stagger reveal, shimmer tombol, garis nav emas, aurora hero transform-only — semua GPU-friendly dan hormati `prefers-reduced-motion`.
- **Demo static GitHub Pages**: snapshot 3 bahasa penuh (id root / en/ /zh/), canonical bersih tanpa `index.php`, FAQ kategori + JSON-LD, keranjang→WA, kontak→WA (mode static), autocomplete via `assets/search-index.json`.
- **Harga disembunyikan storefront — model penawaran WhatsApp (kebijakan PT Sentra Indoklima)**: semua tampilan harga, badge diskon, filter rentang harga, dan sortir termurah/termahal dihapus dari katalog/kartu/detail; JSON-LD Offer price turut dihapus; kolom harga tetap tersimpan untuk internal admin.
- **Widget WhatsApp mengambang** (`views/partials/wa-widget.php`): FAB pulse + panel kontak resmi (kini 2 kontak — Tn. H. Gugun Gunara, S.E. · Mr. Aceng Kurnia, sejak v1.9.6), pesan kontekstual per halaman & per bahasa (`wa_context_text()`), jam operasional; tampil di semua halaman storefront, dikecualikan saat print & tidak pernah di-cache service worker.
- **Company profile mewah `/tentang-kami`** (`views/tentang.php`): SENTRA SAGARA KLIMA sebagai anak usaha PT Sentra Indoklima — badge SK Kemenkumham AHU-028664.AH.01.30.Tahun 2023, NIB OSS-BKPM 1804230062249 (PMDN, 18 April 2023), struktur grup induk→anak, visi-misi, 6 layanan, 6 keunggulan, timeline 2008→2026, chip 42 merek, FAQ + JSON-LD AboutPage/FAQPage; `/halaman/tentang-kami` 301 ke `/tentang-kami`.
- **SEO mesin pencari & AI**: robots.txt membuka 14 crawler AI (GPTBot, OAI-SearchBot, ChatGPT-User, ClaudeBot, anthropic-ai, PerplexityBot/–User, Google-Extended, Applebot-Extended, CCBot, Bytespider, Meta-ExternalAgent, Amazonbot, YouBot, cohere-ai, Diffbot); `llms.txt` kaya (identitas grup, legalitas, rute, kebijakan atribusi); JSON-LD Organization + `parentOrganization` PT Sentra Indoklima (taxID NIB, alamat LTC Glodok), GeoCoordinates, ContactPoint 3 bahasa; meta robots `max-snippet:-1, max-image-preview:large` + geo region/ICBM di semua halaman.
- **Deskripsi produk full lengkap 3 bahasa**: seed diperkaya via `scripts/enrich_descriptions.py` — 151/151 SKU kini 743–1002 karakter (median 856) per bahasa dari data specs/features/kompatibilitas; fallback PHP otomatis mengisi DB lama yang desc-nya < 500 karakter saat migrate.
- **ROADMAP-99** (`docs/ROADMAP-99.md`): 99 langkah konkret (10 fase) menuju website terlengkap — batch 1 terealisasi: security headers, `/status.json`, lazy loading + CLS, gzip/cache, index DB tambahan, **PWA lite** (manifest + service worker cache-first + 4 icon installable).
- **PWA lite**: `assets/manifest.webmanifest` (name, theme #0b1120, shortcuts katalog/kontak), `assets/sw.js` (cache-first aset, network-first HTML, admin tak pernah di-cache), icon 192/512 + maskable dari logo, registrasi SW otomatis di layout (HTTPS only).
- **Health check** `/status.json`: versi CMS, status MySQL, PHP, timestamp — untuk monitoring uptime.
- **Index performa** (migrate otomatis DB lama): `contact_messages.created_at`, `products.updated_at`, `seo_404s.path`.
- **Image Autopilot v1.0.1 — 1 SKU = 3 Ilustrasi Studio**: 453 file WebP baru (151 SKU × utama/detail/samping, 800×800) di `assets/img/products/<kategori>/`, standar nama `<sku>-<slug>-01-utama|02-detail|03-samping.webp`, chip SENTRA SAGARA KLIMA menggantikan badge lama, banner biru + label "ilustrasi produk" di setiap gambar.
- Wiring katalog: kolom `images` seed kini berisi 3 gambar per SKU → galeri detail produk langsung menampilkan 3 slot; manifest `data/seed/product-images-manifest.csv`.
- `docs/PANDUAN-IMAGE-AUTOPILOT.md`: alur GitHub → hosting, standar penamaan §8, cara mengganti ilustrasi dengan foto asli + log hak penggunaan.

### Changed
- Alt text kartu & galeri produk memuat qualifier "ilustrasi produk" (SEO + kejujuran visual).

### Planned
- Modul keranjang + checkout sederhana (order → invoice → WhatsApp)
- Subbahasa URL opsional (`/en/produk/...`)
- Grafik dashboard 30 hari + export Excel

## [1.0.0] — 2026-12-10 · Codename «GARUDA NUSANTARA» 🦅

Rilis perdana. Gabungan & konversi dari tiga repositori sebelumnya (`bmp`, `komprenusa` Next.js dan `sentra-sagara-klima` PHP) menjadi CMS PHP + MySQL murni untuk shared hosting.

### Added
- **Storefront trilingual** (Indonesia / English / 中文): beranda futuristik, katalog dengan filter facet, detail produk, landing kategori × merek, artikel + markdown, halaman CMS, kontak, 404, maintenance mode.
- **Admin CMS 14 modul**: dashboard, produk, kategori, merek, artikel, halaman, FAQ, testimoni, pesan masuk, media (auto-WebP), pengguna, redirect 301/302, pengaturan, backup SQL.
- **Installer web 4 langkah** ala WordPress — cek persyaratan, uji koneksi MySQL (atau mode SQLite), akun admin, seed data otomatis; terkunci setelah instalasi.
- **SEO 5 lapis**: meta + canonical, Open Graph + Twitter Card, JSON-LD (Store/WebSite/Product/Article/Breadcrumb/FAQPage/ItemList), `sitemap.xml` dinamis dengan hreflang × 3 bahasa, `robots.txt`, RSS `feed.xml`, `llms.txt`.
- **i18n**: 230 kunci UI × 3 bahasa, kolom DB `*_id/_en/_zh` dengan rantai fallback `tf()`, switcher cookie 1 tahun, editor tab 3 bahasa.
- **Design system futuristik** "Deep Space Aurora": glassmorphism, aurora orbs, partikel canvas, scroll-reveal, counter, typing rotator, tilt 3D, magnetic button — vanilla JS ~7 KB, hormat `prefers-reduced-motion`.
- **Seed data**: 151 produk, 42 merek (logo terverifikasi dari komprenusa), 581 foto WebP, 47 artikel (6 flagship penuh 3 bahasa), 8 FAQ, 13 testimoni, 4 halaman CMS — rebrand penuh ke SENTRA SAGARA KLIMA via kamus domain HVAC.
- Keamanan: PDO prepared statements, CSRF token, XSS escaping, session hardening + throttle login, finfo upload validation, honeypot kontak, `.htaccess` proteksi file sensitif.
- Dokumentasi: README tier-max, TUTORIAL-LENGKAP.md, DEPLOY-CPANEL.md, GIT-PUSH.md.

[Unreleased]: https://github.com/gunaracorp/komprenusa/compare/v1.0.0...HEAD
[1.0.0]: https://github.com/gunaracorp/komprenusa/releases/tag/v1.0.0
