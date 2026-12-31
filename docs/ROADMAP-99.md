# 🗺️ ROADMAP-99 — Menuju Website Terlengkap

> **Visi:** menjadikan **sagaraklima.web.id** website sparepart AC & kompresor paling lengkap, tercepat, paling aman, dan paling mudah dipesan di Indonesia.
>
> **Cara pakai:** setiap langkah punya nomor, target file, dan status. ✅ = sudah live · ⬜ = belum. Status diperbarui di setiap rilis + CHANGELOG. Eksekusi per batch di setiap sesi kerja, diuji runtime sebelum push.
>
> **Batch terakhir — v1.14.0–v1.16.0 (2026-12-30/31):** v1.16.0 «BEO EMAS» pencari produk global topbar; v1.15.0 «KUCICA EMAS» fix urutan galeri; v1.14.0 «GARUDA EMAS» tema cerah admin + nama file gambar SEO; v1.13.0 «KEPODANG JAWA» draf otomatis anti mati lampu; v1.12.0 «JALAK SUREN» audit 20K SKU; v1.11.0 «ELANG JAWA» Media Manager drag & drop — fitur permintaan pemilik di luar 99 langkah → **87/99 selesai (12 belum; batch keamanan v1.16.1 dicatat sebagai hardening lintas-fase, bukan menambah angka selesai palsu).**
> **Batch terakhir dari Roadmap-99 — v1.9.0 «CAMAR EMAS» (2026-12-18):** #62, #67, #97, #72. Bugfix: rute portal memanggil `aback()` milik admin → 500, ternary `$_GET['d']` tanpa guard, define `SSK_APP_ENV` sebelum config dimuat (staging selalu production), blok header staging usang ganda di bootstrap. Uji: smoke 21/21 + fungsional 32/32.
>
> **Batch sebelumnya — v1.8.0 «ALAP-ALAP EMAS» (2026-12-18):** #39, #73 + lanjutan #52/#61/#95 → 83/99. Bugfix: detail paket kosong (ORDER BY kolom id yang tidak ada di bundle_items), rollback.sh mati diam saat stdin EOF, 3 asersi skrip uji.
>
> **Batch lebih awal — v1.6.0 «MERAK EMAS» (2026-12-18):** #37, #38, #56, #59, #69, #93. Bugfix: invalidasi cache palsu (cache_set [] dianggap HIT), riwayat harga tanpa baseline, restore revisi salah target (id revisi ≠ id konten).
>
> **Baseline (v1.0.1 «GARUDA NUSANTARA»):** CMS PHP+MySQL trilingual, 151 produk × 3 gambar WebP, 42 merek, 47 artikel, SEO Center ala RankMath, 3 peran admin, autodeploy cPanel 3-tier, snapshot demo 276 halaman.

> **🔒 KEBIJAKAN PRODUK (dicatat 2026-12-17 — PT Sentra Indoklima):** website **TANPA harga publik & TANPA fitur checkout/pembayaran** — fokus jualan kompresor AC & sparepart; semua penawaran langsung via **WhatsApp**. Kolom harga di DB hanya untuk internal admin. Item roadmap yang membutuhkan harga publik ditandai **⏸ TUNDA** dan baru diaktifkan bila kebijakan berubah. Dokumen penjualan (penawaran/invoice/faktur jalan) dibuat per-pelanggan oleh sales — harga hanya di dalam dokumen, tidak pernah tampil di website.

---

## FASE 1 — Fondasi & Keamanan (1–10)

- [x] **1. Security headers penuh** — X-Frame-Options, nosniff, Referrer-Policy, Permissions-Policy, XSS-Protection via `.htaccess`. *(live sejak v1.0.0)*
- [x] **2. Rate-limit form kontak** — maks 3 kirim/jam per sesi+IP, tabel `contact_rate`; pesan khusus saat kena limit. *(admin/index.php blok pesan)*
- [x] **3. Honey-pot anti-spam** — field tersembunyi `website_hp` + cek waktu-submit < 3 detik → buang diam-diam. *(form kontak + handler)*
- [x] **4. Backup database terjadwal** — cron cPanel harian 02:00 → `mysqldump | gzip` ke `backups/` (di luar webroot), retensi 7 hari, script `scripts/backup_db.sh`. *(+ panduan cron di docs)* *(live sejak v1.3.0 — tools/backup_cron.php + docs/PANDUAN-OPS.md, retensi 7 hari)*
- [x] **5. Session hardening** — cookie `Secure`, `HttpOnly`, `SameSite=Lax`, `session.cookie_lifetime` admin 1 jam idle logout. *(app/bootstrap.php session_init)* *(live sejak v1.4.0 — idle timeout 60 menit via `admin_idle_minutes`, `logout-idle` tercatat di audit, cookie Secure otomatis saat HTTPS)*
- [x] **6. Viewer Log Aktivitas** — halaman admin `/audit`: filter per pengguna/aksi/tanggal, tabel `audit` yang sudah ada. *(admin/views/audit.php baru)* *(live sejak v1.4.0 — filter aksi/entitas/tanggal + pagination, super admin)*
- [ ] **7. OTP email opsional super admin** — kode 6 digit via `mail()` saat login dari perangkat baru, simpan hash sementara. *(login.php + helpers)* *(menunggu SMTP/mail() aktif di hosting)*
- [x] **8. Hardening upload media** — validasi MIME nyata `finfo_file`, batas ukuran, nama file slug-hex, blokir PHP di folder media. *(admin media handler + .htaccess uploads)* *(live sejak v1.4.0 — maks 5 MB + data/uploads/.htaccess engine off)*
- [x] **9. robots.txt anti-bot jahat** — disallow AI scraper agresif + opsi crawl-delay dari SEO Center. *(app/seo.php robots_txt)* *(live sejak v1.4.0 — 9 scraper SEO diblokir, mesin AI tetap dibuka sesuai kebijakan, Crawl-delay 0–30 dtk dari SEO Center)*
- [x] **10. Health check `/status.json`** — JSON versi CMS, status MySQL, PHP, timestamp; `X-Robots-Tag: noindex`. *(index.php)*

## FASE 2 — Performa (11–20)

- [x] **11. Lazy loading semua gambar** — `loading="lazy"` di galeri, grid, marquee merek, cover artikel; hero/LCP tetap eager. *(views/* + app/helpers.php)*
- [x] **12. Preload aset kritis** — `preload` logo + CSS utama + font, `fetchpriority="high"` gambar LCP beranda. *(views/layout.php head)* *(live sejak v1.1.0)*
- [x] **13. Minify pipeline CSS/JS** — build script → `assets/dist/*.min.css|js` + hash versi, fallback ke sumber bila dist tak ada. *(scripts/minify.py + layout)* *(live sejak v1.2.0)*
- [x] **14. WebP otomatis saat upload** — konversi GD ke WebP kualitas 82 + thumbnail 400px untuk grid. *(admin media handler)* *(live sejak v1.2.0 — + thumbnail 400px)*
- [x] **15. Cache header aset statis** — gambar/WebP 6 bulan, CSS/JS 1 minggu via `mod_expires`. *(.htaccess)*
- [x] **16. Index performa tambahan** — `contact_messages.created_at`, `products.updated_at`, `seo_404s.path` (migrate otomatis DB lama). *(app/schema.php)*
- [x] **17. Query cache beranda** — counter statistik & produk unggulan di-cache 10 menit ke tabel `settings` (cache_key, TTL). *(app/models.php)* *(live sejak v1.2.0)*
- [x] **18. Sitemap index siap 20.000 produk** — pecah `sitemap-produk-1..N.xml` (5.000 URL/berkas) + `sitemap-index.xml`; SEO Center tampilkan jumlah berkas. *(app/seo.php)* *(live sejak v1.2.0)*
- [x] **19. Kompresi gzip** — `mod_deflate` untuk HTML/CSS/JS/JSON/XML/SVG. *(.htaccess)*
- [x] **20. CLS nol** — semua `<img>` berdimensi `width`/`height` eksplisit + `decoding="async"`, gambar utama produk `fetchpriority="high"`. *(views + helpers)*

## FASE 3 — SEO Lanjutan (21–30)

- [x] **21. Redirect manager upgrade** — tabel redirect → uji URL langsung, import CSV 500 baris, sumber: log 404 SEO Center 1-klik buat redirect. *(admin redirect + app seo)* *(live sejak v1.2.0)*
- [x] **22. Validator hreflang otomatis** — SEO Center cek canonical/hreflang 3 bahasa per halaman utama, laporan table. *(app/seo.php + views/seo.php)* *(live sejak v1.2.0)*
- [x] **23. Schema LocalBusiness penuh** — geo koordinat, openingHoursSpecification, priceRange, sameAs sosial. *(app/seo.php jsonld_organization)* *(live sejak v1.2.0 — priceRange opsional, default kosong)*
- [x] **24. Schema VideoObject** — field URL video per produk (opsional) → JSON-LD + badge di galeri. *(schema + product.php + seo.php)* *(live sejak v1.2.0)*
- [x] **25. Image sitemap** — `sitemap-gambar.xml` (image:loc + title + caption) untuk Google Images. *(app/seo.php)* *(live sejak v1.2.0)*
- [x] **26. Breadcrumb UI terlihat** — nav breadcrumb visual di detail produk/artikel/kategori + schema sudah ada. *(views/partials/breadcrumb.php baru)*
- [ ] **27. Integrasi Search Console API** *(butuh kredensial service account Google dari Anda — tunggu file JSON)* — import klik/impresi/CTR 30 hari → widget dashboard admin. *(service account JSON di config luar repo)*
- [x] **28. Broken-link checker internal** — crawler sederhana menelusuri sitemap, laporkan 4xx/5xx ke SEO Center mingguan. *(scripts/check_links.php via cron)* *(live sejak v1.2.0 — tools/check_links.php)*
- [x] **29. Template title per kategori** — pola `%kata_kunci% | %kategori% SENTRA SAGARA KLIMA` diatur per kategori di admin. *(settings + seo_title)* *(live sejak v1.2.0)*
- [x] **30. Auto-post artikel baru ke kanal** — webhook Telegram/FeedBurner saat artikel dipublikasikan. *(hook di simpan artikel)* *(live sejak v1.2.0 — Telegram)*

## FASE 4 — Katalog & Produk (31–40)

- [x] **31. Filter spesifikasi (facets)** — filter kapasitas PK, tipe (piston/scroll/screw), voltase dari kolom `specs` JSON. *(katalog.php + models)* *(live sejak v1.5.0 — facet Tipe & Refrigerant dari data nyata + hitungan, cache 60 menit, filter ?tipe= ?ref=)*
- [x] **32. Perbandingan produk** — pilih 2–3 produk → tabel spesifikasi berdampingan. *(views/compare.php baru)* *(live sejak v1.5.0 — tombol ⚖ di kartu, bar mengambang, /bandingkan via API v1, maks 3 SKU)*
- [x] **33. Status ketersediaan** — In Stock / Tersedia Kirim / Pre-Order / Habis per SKU + badge warna. *(schema + views)* *(live sejak v1.4.0 — kolom availability: ready|preorder|habis + filter katalog ?avail=)*
- [x] **34. Import/Export CSV produk** — format 20.000 SKU: validasi per baris, preview, rollback transaksi. *(admin/tools.php baru)* *(live sejak v1.5.0 — /admin/produk/export + /import, upsert/replace, transaksi + laporan baris ditolak, khusus super admin)*
- [x] **35. Bulk edit harga & stok** — centang banyak produk → ubah harga/kategori/published sekali aksi. *(admin/produk list)* *(live sejak v1.5.0 — checkbox + panel aksi massal: publish/draft/featured/ketersediaan/kategori/merek/hapus; tanpa harga sesuai kebijakan)*
- [x] **36. Duplikasi produk 1-klik** — copy SKU+ "-copy", tanpa gambar, langsung ke form edit. *(admin/produk/duplikat)* *(live sejak v1.4.0 — tombol ⧉ di daftar produk, salinan langsung draft)*
- [x] **37. Riwayat harga** — setiap perubahan harga tercatat `price_history` → grafik kecil di detail admin + "harga terakhir naik/turun". *(schema + admin)* *(live sejak v1.6.0 — hanya saat nilai berubah, baseline otomatis utk produk lama, sparkline SVG + arah di form produk; internal admin, tanpa harga publik sesuai kebijakan)*
- [x] **38. Tag produk bebas** — many-to-many `product_tags`, filter di katalog, cluster di sitemap. *(schema + views)* *(live sejak v1.6.0 — tabel tags + product_tags, field pisah koma di form produk, chips di detail, kluster /tag/{slug} indexable + JSON-LD, masuk sitemap.xml, filter ?tag= anti-injeksi)*
- [x] **39. Produk bundling** — paket 2+ SKU harga khusus, tampil sebagai kartu sendiri + SKU komponen. *(schema bundles + views)* *(live sejak v1.8.0 — tabel bundles/bundle_items qty per komponen, admin 🎁 CRUD + picker SKU datalist, /bundling + /bundling/{slug} + strip beranda + cross-sell di produk + sitemap; TANPA harga publik sesuai kebijakan, penawaran paket via WA dgn daftar SKU otomatis)*
- [x] **40. QR code per produk** — PNG QR (pure PHP) → PDF katalog cetak / label rak gudang. *(admin/produk/qr)* *(live sejak v1.7.0 — generator QR murni-PHP app/qrcode.php (ver 1–20, auto ECC+mask, diverifikasi ZXing 8/8), /admin/produk/qr/{id} PNG isi URL produk, lembar label cetak 88×50 mm 2 kolom per A4 + label batch dari checkbox)*

## FASE 5 — Konversi & UX (41–50)

- [x] **41. Keranjang + checkout ke WhatsApp** — tambah produk → draft order rapi (tabel item, total) → kirim via WA kontak resmi (2 kontak sejak v1.9.6). *(views/cart.php + localStorage)*
- [x] **42. Invoice PDF otomatis** — nomor invoice KN-YYYYMMDD-XXX per draft order, unduh PDF (PHP murni). *(helpers/invoice.php)* *(live sejak v1.3.0 — modul Penjualan: penawaran/invoice/faktur jalan PDF murni PHP)*
- [x] **43. Wishlist tanpa login** — ikon hati per produk, tersimpan localStorage, halaman `/favorit`. *(js + views/favorit.php)* *(live sejak v1.1.0)*
- [x] **44. "Baru dilihat"** — carousel 6 produk terakhir dilihat di detail produk. *(js + partial)* *(live sejak v1.1.0)*
- [x] **45. PWA lite** — manifest + service worker (cache-first aset, network-first HTML, admin bebas cache) + 4 icon installable + shortcuts. *(assets/manifest.webmanifest, assets/sw.js)*
- [x] **46. Dark mode storefront** — toggle `data-theme` + prefers-color-scheme, persist localStorage. *(css vars + sagara.js)* *(live sejak v1.4.0 — tema terang penuh via token CSS, theme-color meta ikut berubah)*
- [x] **47. Widget WA sadar jam** — widget mengambang kontak resmi (2 kontak sejak v1.9.6, role berbeda), pesan kontekstual per halaman & per bahasa, jam operasional tampil; form callback menyusul di v2. *(views/partials/wa-widget.php)*
- [x] **48. Autocomplete pencarian** — debounce 250ms → JSON 8 produk + 3 kategori, keyboard navigasi. *(api endpoint kecil + sagara.js)*
- [x] **49. Share filter katalog** — tombol salin URL filter + tombol share native per produk. *(katalog + product.php)* *(live sejak v1.1.0)*
- [x] **50. Skeleton loading grid** — placeholder shimmer saat pindah halaman/filter. *(css + js kecil)* *(live sejak v1.1.0)*

## FASE 6 — Konten & Bahasa (51–60)

- [x] **51. URL subbahasa `/en/` `/zh/`** — routing path-lang opsional (default tetap `?lang=`), canonical & hreflang mengikuti. *(index.php router + seo.php)*
- [x] **52. Media library upgrade** — folder album, alt-text per bahasa, pencarian, regenerasi watermark chip SENTRA SAGARA KLIMA. *(admin/media v2)* *(live sejak v1.7.0; v1.8.0 — AKSI MASSAL: pilih-banyak → ♻️ regenerasi WebP+thumb massal, 📁 pindah album massal, 🗑 hapus permanen massal + ☑ pilih semua dgn konfirmasi & audit)*
- [x] **53. Kategori artikel + TOC otomatis** — kategori artikel, daftar isi dari heading `##` artikel panjang. *(schema + article.php)* *(live sejak v1.5.0 — kolom articles.cat + filter chip /artikel?cat= + TOC otomatis ≥3 heading dengan anchor h-slug)*
- [x] **54. Jadwal publikasi** — `published_at` masa depan tampil hanya setelah waktunya (cek saat render + cron). *(models + seo)* *(live sejak v1.5.0 — kolom products.published_at + artikel; katalog/detail/sitemap/feed/API semuanya menunggu jadwal; form datetime-local di admin)*
- [x] **55. Workflow editor → reviewer** — editor (info@/cs@) simpan = draft, hanya super admin yang bisa Publish. *(kolom status + guard admin/index.php)*
- [x] **56. Revisi konten** — snapshot 5 terakhir per artikel/halaman, restore 1-klik. *(schema revisions + admin)* *(live sejak v1.6.0 — snapshot otomatis sebelum tiap simpan (judul/excerpt/konten/meta 3 bahasa), halaman Riwayat Revisi, restore juga menyimpan keadaan saat ini dulu)*
- [ ] **57. AI alt-text generator** — deskripsi produk → alt-text 3 bahasa via SDK AI (opsional API key), tombol di form produk. *(admin + z-ai sdk)*
- [ ] **58. Auto-translate draf** — terjemahan mesin ID→EN/ZH sebagai draf untuk editor sunting. *(admin tombol + API)*
- [x] **59. Testimoni foto & rating agregat** — upload foto pelanggan, rating rata-rata tampil di schema Product (aggregateRating). *(schema + views)* *(live sejak v1.6.0 — kolom testimonials.photo + upload di admin + avatar bulat di beranda + gerbang moderasi approved; aggregateRating di JSON-LD Organization)*
- [x] **60. FAQ per kategori** — FAQ terikat kategori → JSON-LD FAQPage di landing kategori. *(schema faqs.category_id)*

## FASE 7 — Analitik & Growth (61–70)

- [x] **61. Dashboard grafik 30 hari** — grafik SVG tanpa library: pesan masuk, produk dilihat, 404; export CSV/Excel. *(admin/views/dashboard v2)* *(live sejak v1.4.0 — /admin/analitik: SVG 30 hari 3 seri + export CSV + funnel; v1.8.0 — widget dashboard 🏬 Stok Gudang per lokasi + ⚠️ Stok Menipis ≤5 unit dgn cache 5 menit)*
- [x] **62. GA4 ecommerce events** — `view_item`, `add_to_cart`, `contact_click` per produk. *(js + gtag)* *(live sejak v1.9.0 — `view_item`/`view_item_list` dari data route (beranda/katalog/detail, tanpa field harga sesuai kebijakan) + `contact_click` semua tombol WA + `search` + `generate_lead`; hanya aktif saat `ga4_id` diisi — add_to_cart diganti contact_click karena tanpa checkout)*
- [x] **63. UTM builder WA** — tiap tombol WA membawa `utm_source=wa&utm_campaign=produk-<sku>`. *(helpers wa_link)* *(live sejak v1.4.0 — utm_source=wa&utm_medium=web&utm_campaign=<route> di semua tombol WA)*
- [x] **64. Pageview agregat harian** — tabel `view_stats(date, path, hits)` ringan, tanpa PII. *(schema + hook render)* *(live sejak v1.4.0 — d/path/kind/hits + unique index, UA internal dikecualikan, 404 tak dihitung pageview)*
- [x] **65. Widget konten top** — 10 produk/artikel terpopuler 7 hari di dashboard. *(models)* *(live sejak v1.4.0 — panel konten terpopuler di /admin/analitik)*
- [x] **66. Funnel internal** — katalog → detail → klik WA dihitung dari view_stats. *(sql di dashboard)* *(live sejak v1.4.0 — funnel katalog → detail → kontak + rasio konversi, perkiraan dari pageview)*
- [x] **67. Heatmap-lite** — scroll depth & klik area dari event GA4 → laporan halaman terpanas. *(js + GA4 report manual)* *(live sejak v1.9.0 — varian self-hosted TANPA GA4 & tanpa PII: beacon `/api/heat` (sendBeacon) → tabel `heat_events` (path, milestone scroll 25/50/75/100, zona klik x,y %) → modul admin 🔥 Heatmap: halaman terpanas, rata-rata scroll, zona klik bucket 5% (kolom A–T × baris 1–20), retensi 90 hari; toggle di Pengaturan, rate 60 event/jam/sesi + guard 20rb/hari)*
- [x] **68. Laporan mingguan email** — cron Senin 08:00: ringkasan pesan, produk baru, skor SEO rata-rata ke email admin. *(scripts/weekly_report.php)* *(live sejak v1.7.0 — tools/weekly_report.php: pesan+unread, produk baru, skor SEO, SKU habis/preorder, top konten, 404 teratas, backup terakhir; salinan data/logs/weekly-last.html + fallback Telegram; panduan PANDUAN-OPS §7a)*
- [x] **69. Banner promo manager** — banner home/katalog: gambar, periode, halaman target, urutan. *(schema banners + admin + home)* *(live sejak v1.6.0 — modul admin Banner: upload/URL, posisi beranda/katalog, periode mulai–selesai otomatis, urutan, toggle aktif; cache 10 menit + invalidasi)*
- [ ] **70. Countdown promo** — `compare_at` + deadline → timer di kartu produk & detail. *(js kecil + schema promo_until)* *(⏸ TUNDA — butuh harga publik; kebijakan tanpa harga/checkout)*

## FASE 8 — DevOps & Infrastruktur (71–80)

- [x] **71. Post-deploy smoke test otomatis** — deploy.sh menjalankan curl 5 URL kunci (home, katalog, 1 produk, /status.json, admin login) → rollback pesan bila gagal. *(scripts/smoke_test.sh)* *(live sejak v1.3.0 — tools/smoke_test.php 15 pemeriksaan + /status.json)*
- [x] **72. Staging environment** — subdomain staging + deploy branch `staging`, DB terpisah, noindex otomatis. *(deploy.sh --branch + .htaccess noindex)* *(live sejak v1.9.0 — deploy.sh v3: `--branch B`, `--dest D`, `--staging` (dest ~/staging, tak pernah menyentuh public_html, ensure blok .htaccess X-Robots-Tag noindex idempoten, config staging diambil dari ~/config-staging.php di luar repo) + `app_env` di config → header noindex + meta robots + banner merah admin)*
- [x] **73. Rollback 1-klik** — arsip release sebelumnya di hosting `releases/`, symlink switch, restore perintah tunggal. *(scripts/deploy.sh v2)* *(live sejak v1.8.0 — deploy.sh v2 arsipkan public_html → ~/sagara-releases/<ts>/ (retensi 5, config & data runtime dikecualikan) + .cpanel/rollback.sh (--ya / by-id / interaktif) + snapshot pre-rollback; teruji 16 kasus sandbox)*
- [x] **74. Secrets management** — kredensial DB di file di luar webroot (env-style), config.php hanya loader. *(bootstrap baca env file)* *(live sejak v1.4.0 — opsi `env_file` di config: SSK_DB_HOST/_PORT/_NAME/_USER/_PASS + SSK_DEBUG)*
- [x] **75. Installer menolak PHP < 8.0** — halaman persyaratan keluar awal dengan petunjuk upgrade Select PHP Version. *(install.php step 1)* *(live sejak v1.4.0 — 503 mandiri 3 bahasa sebelum step 1)*
- [x] **76. Docker dev environment** — docker-compose PHP 8.3 + MySQL + phpMyAdmin, volume repo. *(docker/ baru)* *(live sejak v1.7.0 — docker/Dockerfile php:8.3-apache + mod_rewrite + gd/webp, docker-compose.yml web+db+pma, docker/php.ini, docs/PANDUAN-DOCKER.md)*
- [x] **77. CI GitHub Actions lint** — `php -l` seluruh repo + node --check JS + JSON validasi di setiap push. *(.github/workflows/lint.yml)* *(live sejak v1.3.0 — php -l + node --check + JSON)*
- [x] **78. Monitoring uptime** — cron ping `/status.json` tiap 15 menit → email/Telegram alert saat down. *(scripts/uptime_monitor.py)* *(live sejak v1.3.0 — scripts/uptime_monitor.py + alert Telegram; aktif setelah cron dipasang di hosting)*
- [x] **79. Error log terpusat** — handler Throwable → `data/logs/app.log` berisi JSON per event + viewer admin (khusus super admin). *(bootstrap shutdown + admin)* *(live sejak v1.3.0 — data/logs/app.log JSONL + viewer /admin/logs)*
- [x] **80. Migration system formal** — tabel `migrations` versi, jalankan berurutan, `php migrate.php` CLI. *(app/migrations.php)* *(live sejak v1.5.0 — 4 migrasi awal, auto-run di bootstrap + CLI migrate.php --status, idempoten)*

## FASE 9 — Mobile & PWA Lanjutan (81–88)

- [x] **81. Bottom nav mobile** — bar bawah: Home · Katalog · WA · Favorit · Admin, aktif saat scroll. *(partials/bottom-nav.php + css)* *(live sejak v1.1.0)*
- [x] **82. Halaman offline** — fallback cache service worker: "Kamu offline — katalog terakhir tetap bisa dilihat". *(assets/offline.html + sw.js)* *(live sejak v1.4.0 — offline.html trilingual + SW fallback HTML→cache→offline)*
- [ ] **83. Web push notification** — promo/stok masuk (opsional, butuh VAPID key + consent). *(sw push + admin kirim)*
- [x] **84. Adaptive icon + splash** — icon maskable sudah ada → tambah splash iOS `apple-touch-startup-image` per ukuran. *(layout head)* *(live sejak v1.5.0 — 7 splash per perangkat via tools/build_splash.php, latar brand #0b1120)*
- [x] **85. PWA shortcuts dinamis** — shortcuts manifest mengikuti 3 kategori terpopuler. *(script build manifest)* *(live sejak v1.5.0 — /manifest.webmanifest dinamis dari view_stats 30 hari + fallback, cache 1 jam)*
- [x] **86. Native share per produk** — `navigator.share()` dengan fallback copy-link. *(product.php + js)* *(live sejak v1.1.0)*
- [x] **87. Zoom galeri produk** — lightbox pinch-zoom murni CSS/JS tanpa library. *(product.php + css)* *(live sejak v1.4.0 — wheel/drag/dblclick/pinch-dua-jari + Esc)*
- [x] **88. Pull-to-refresh** — indikator halus di mobile untuk katalog. *(js kecil)* *(live sejak v1.4.0 — indikator di puncak halaman, refresh >70px, hormat reduced-motion)*

## FASE 10 — Ekosistem & Integrasi (89–99)

- [x] **89. API publik read-only** — `/api/produk.json`, `/api/kategori.json`, `/api/merek.json` + rate limit 60/menit + kunci opsional. *(index.php router + json endpoint)* *(live sejak v1.5.0 — /api/v1/produk.json + detail + kategori + merek; rate limit 60/menit/IP tabel api_rate; kunci X-API-Key opsional dari Pengaturan; tanpa harga)*
- [ ] **90. Webhook order** — POST draft order ke Google Sheets/Zapier endpoint kustom. *(hook cart)* *(⏸ TUNDA — butuh harga publik; kebijakan tanpa harga/checkout)*
- [ ] **91. Feed marketplace** — CSV produk siap Tokopedia/Shopee (nama, harga, stok, berat, gambar). *(admin/tools export)* *(⏸ TUNDA — butuh harga publik; kebijakan tanpa harga/checkout)*
- [ ] **92. Google Merchant Center feed** — XML produk dengan harga, ketersediaan, kategori Google, gtin bila ada. *(app/feed_merchant.php)* *(⏸ TUNDA — butuh harga publik; kebijakan tanpa harga/checkout)*
- [x] **93. Telegram bot notifikasi** — pesan baru masuk → chat admin via Bot API (token di Pengaturan). *(helpers + settings)* *(live sejak v1.6.0 — pesan kontak baru dikirim rapi ke chat admin; toggle 🔔 di Pengaturan, default aktif saat token terisi)*
- [ ] **94. WhatsApp Business gateway** — integrasi click-to-chat tracking + template pesan per bahasa di Pengaturan. *(opsional berbayar)*
- [x] **95. Multi-gudang stok** — stok per lokasi (Glodok, gudang timur) → tampil di detail produk. *(schema stock_branches)* *(live sejak v1.7.0 — tabel branches + product_stock, seed Gudang Glodok & Gudang Timur, modul admin Gudang CRUD+toggle, qty per gudang di form produk, tampil "Gudang Glodok (12 unit) · Gudang Timur (5 unit)" di detail, i18n 3 bahasa; v1.8.0 — 🔀 transfer antar gudang atomic + mutasi masuk/keluar + tabel stock_moves audit trail + halaman riwayat dgn filter gudang/jenis)*
- [ ] **96. Harga grosir bertingkat** — min qty 5/10/50 → harga khusus otomatis di kartu & WA draft. *(schema price_tiers)* *(⏸ TUNDA — butuh harga publik; kebijakan tanpa harga/checkout)*
- [x] **97. Portal reseller** — login customer level harga khusus + riwayat order. *(schema customers + auth ringan)* *(live sejak v1.9.0 — tahap pencatatan TANPA harga publik: tabel `customers` (status pending/aktif/ditolak, approve manual admin) + `customer_quotes`; halaman publik /reseller (registrasi/login, honeypot + time-trap + CSRF, rate 5 gagal/15 menit) & /reseller/portal (profil, riwayat permintaan, kirim permintaan penawaran maks 10/hari, tautan WA follow-up); modul admin 🤝 Reseller (list + filter, aktivasi, detail, ubah status permintaan baru→diproses→selesai + catatan); robots Disallow /reseller/portal; notifikasi Telegram opsional)*
- [x] **98. Dokumentasi API OpenAPI** — spec YAML endpoint publik + halaman `/api-docs` statis. *(docs/openapi.yaml)* *(live sejak v1.5.0 — OpenAPI 3.1 lengkap + /openapi.yaml + /api-docs 3 bahasa)*
- [ ] **99. SENTRA SAGARA KLIMA Copilot (AI admin)** — asisten di dashboard: tanya stok, buat draf deskripsi 3 bahasa, ide promo, ringkas pesan pelanggan. *(admin widget + z-ai sdk)*

---

## 📌 Prioritas Batch Berikutnya (rekomendasi)

### Patch keamanan v1.16.1 — GARDA EMAS
Audit 31-12-2026 menemukan dua alat maintenance lama berisiko: `cek-sagara.php` dan `fix-sagara.php` memakai kunci bersama statis yang tercantum di repo; `fix-sagara.php` menyediakan penghapusan massal berbasis HTTP. Perbaikan dilakukan di branch `security/lockdown-maintenance-scripts`: keduanya CLI-only, tidak ada purge web, `.htaccess` deny, dokumentasi dirotasi, CI guard ditambahkan. Ini **bukan klaim audit keamanan menyeluruh**. Pemilik hosting tetap harus menghapus salinan skrip lama, memeriksa access log, dan merotasi kredensial bila file pernah aktif.

### Peta evolusi versi menuju v5.0.0

Nomor di bawah adalah **gerbang dan sasaran desain**, bukan janji bahwa setiap angka minor harus dirilis atau dipaksakan ke produksi. Setiap rilis hanya diterbitkan setelah fitur nyata, tes, dokumentasi, dan prosedur upgrade siap.

| Generasi | Sasaran rilis | Hasil yang harus dibuktikan |
|---|---|---|
| Stabilitas 1.x | v1.17.x | Audit endpoint/otorisasi, uji backup-restore, regression suite, hardening upload/session/CSRF, browser E2E media & autosave, observability, rollback drill. |
| CMS workflow 1.x | v1.18.x | Preview konten, revision diff/restore, capability granular, workflow editor-reviewer-publisher, Media Library metadata/alt text, import dry-run dan audit log. |
| Skala 1.x | v1.19.x | Profil query untuk 20K–100K SKU, indeks terukur, invalidasi cache, API contract tests, validasi OpenAPI, SEO/accessibility/load tests. |
| CMS modular | v2.0.0 | Modular monolith dengan batas domain dan kontrak module/hook yang stabil; migration compatibility, installer/upgrade path, dokumentasi developer dan operator. |
| Polesan editor | v2.1.x–v2.2.x | Editor blok/template terstruktur, reusable content patterns, preview dan workflow editorial yang konsisten; media lifecycle dan metadata. |
| Data & produk HVAC | v2.3.x–v2.4.x | Model atribut teknis kompresor/sparepart yang tervalidasi, OEM references, compatibility graph, data provenance, impor bertahap dan quality checks. |
| API & integrasi | v2.5.x–v2.6.x | API versi stabil, webhooks bertanda tangan, idempotency, retry/outbox ringan, cache/search yang dapat diukur; integrasi bersifat opsional untuk shared hosting. |
| Omnichannel & otomasi | v2.7.x–v2.9.x | Integrasi resmi berbasis consent, automation rules, multi-channel content, reseller workflow, stabilization dan upgrade rehearsals. |
| Ekosistem | v3.0.0 | Extension/plugin contracts berversi, permission scopes, compatibility matrix, developer SDK/docs, marketplace belum wajib. |
| Integrasi lanjut | v3.1.x–v3.9.x | Konektor modular, event integrations, API lifecycle, data sync, queue adapter opsional, observability & governance. |
| Kanal fleksibel | v4.0.0 | Headless/omnichannel menjadi opsi melalui API—bukan kewajiban; frontend/storefront saat ini tetap didukung. |
| Otomasi adaptif | v4.1.x–v4.9.x | AI assist opt-in, approval gates, auditability, data portability, resilience, privacy/security controls dan migrasi antarkanal. |
| Platform matang | v5.0.0 | Kebijakan LTS, kontrak data/API stabil, upgrade dan rollback teruji, disaster recovery drill, security regression suite, dokumentasi lengkap dan kompatibilitas yang dibuktikan. |

**Aturan SemVer:** patch untuk perbaikan kompatibel; minor untuk fitur kompatibel; major hanya untuk perubahan kontrak/arsitektur yang benar-benar memerlukan migrasi atau perubahan cara integrasi. Jangan membuat rilis kosong hanya agar cepat sampai v5.

### Gerbang sebelum v2.0.0
- **v1.17.x — reliability & security baseline:** threat model, audit seluruh endpoint admin/API, CSRF + authorization matrix, pengujian restore backup, migrasi data fixture, browser E2E pada alur media/autosave, dan security regression suite.
- **v1.18.x — CMS workflow polish:** capability granular, revision diff/restore, media library metadata, editor preview, import/export dry-run dan audit trail.
- **v1.19.x — performance & interoperability:** query profiling pada dataset 20K+, API contract tests, OpenAPI validation, sitemap/SEO regression, accessibility checks, dan load test terukur.
- **v2.0.0 — generasi CMS modular:** hanya setelah kontrak modul, upgrade path, migrasi, tes regresi, dokumentasi operator, dan kompatibilitas hosting dibuktikan. Tidak otomatis karena nomor roadmap.
- Fitur AI, push, dan WhatsApp Business bukan prioritas sebelum keamanan, recovery, dan reliability lulus.

1. **Fokus segera:** v1.17.x security & reliability baseline; selesaikan pengujian backup/restore, authorization matrix, endpoint audit, dan E2E media/autosave.
2. **Menunggu pihak eksternal:** #7 OTP (SMTP hosting), #27 Search Console API (service account JSON), #83 Web Push (VAPID), #57/#58/#99 AI (SDK + kunci). Aktifkan hanya setelah secret management, consent, dan biaya operasional jelas.
3. **⏸ TUNDA sampai kebijakan harga berubah:** #70, #90, #91, #92, #96.

> Setiap batch: backup → branch → implement → lint + unit/integration/E2E test → review diff → PR → CI lulus → staging → smoke + rollback drill → persetujuan deploy produksi. Jangan deploy otomatis perubahan schema/data tanpa gerbang persetujuan.

## PAKET PENJUALAN — permintaan pemilik (di luar 99; dicatat 2026-12-17)

- [x] **J1. Surat Penawaran PDF** — nomor KN-PEN-YYYYMMDD-NNN, item dinamis, harga opsional ("sesuai kesepakatan"), masa berlaku, catatan, ttd. *(admin/penjualan + app/docs_pdf.php — live sejak v1.3.0)*
- [x] **J2. Invoice PDF** — nomor KN-INV-…, referensi PO, grand total, instruksi bank dari Pengaturan, watermark DRAFT saat status draft. *(idem — live sejak v1.3.0)*
- [x] **J3. Faktur Jalan (Surat Jalan) PDF** — nomor KN-SJ-…, blok pengirim/penerima, tanpa harga, ttd penerima & pengirim, kolom kondisi barang. *(idem — live sejak v1.3.0)*
