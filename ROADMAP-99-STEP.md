# 🗺️ ROADMAP 99 STEP — SSK v.2 "GOD MODE TIER MAX"

> **SENTRA SAGARA KLIMA — jalan menuju Super App Kompresor #1 di dunia.**
> Prinsip: setiap step harus (1) ringan di shared hosting, (2) mempercepat user, (3) menambah kepercayaan.
> Legend: ✅ sudah jalan di produksi · 🔜 next sprint · 🔮 backlog strategis

---

## ⚡ FASE 1 — AURORA-2 VISUAL ENGINE (Step 1–12)
*Full futuristik, full animasi, nol framework — CSS + vanilla JS murni.*

1. ✅ **Scroll progress bar** gradient di atas halaman (komposisi cyan→teal→indigo).
2. ✅ **Cursor spotlight** glow mengikuti pointer (desktop `pointer:fine` saja, hemat mobile).
3. ✅ **Kartu 3D tilt** saat hover — `transform` GPU, reset halus saat leave.
4. ✅ **Tombol magnetik + shine sweep** — efek kilau menyapu saat hover CTA utama.
5. ✅ **Conic-gradient border berputar** untuk kartu produk bertanda HOT.
6. ✅ **Reveal staggered** — kartu berurutan muncul berjenjang (delay bertingkat).
7. ✅ **Hero v2** — grid floor perspektif + aurora parallax + orb glow + snow drift.
8. ✅ **Typewriter rotasi** value prop ("Original Bergaransi" → "Kirim 34 Provinsi" → "Harga Grosir").
9. ✅ **Snowfall canvas hemat** — ±35 partikel, `rAF`, pause saat tab hidden, off di mobile kecil.
10. ✅ **View Transitions API** antar halaman (`@view-transition {navigation:auto}` + fallback aman).
11. ✅ **Dark/Light theme toggle** — CSS variables, tersimpan di localStorage, default dark.
12. ✅ **`prefers-reduced-motion` penuh** — semua animasi dimatikan rapi untuk yang membutuhkan.

## 🧰 FASE 2 — SUPER TOOLS SUITE (Step 13–24)
*Fitur yang tidak ada di toko kompresor manapun di Indonesia.*

13. ✅ **Kalkulator BTU/PK/HP/TR** interaktif — luas ruang, plafon, orang, matahari, peralatan.
14. ✅ **Estimasi daya listrik & biaya bulanan** dari hasil BTU (asumsi EER, jam pakai, tarif).
15. ✅ **Konverter satuan** BTU ↔ PK ↔ HP ↔ TR ↔ kW dua arah instan.
16. ✅ **Tabel cross-reference refrigerant** R22/R32/R410A/R290 + aturan kompatibilitas kompresor.
17. ✅ **Pembanding produk 4-way** (`/bandingkan/`) — tabel spesifikasi berdampingan, pilih via tombol ⇄.
18. ✅ **Quick view modal** di katalog — spesifikasi inti tanpa pindah halaman.
19. ✅ **Command Palette Ctrl+K** — fuzzy search produk + halaman + artikel + aksi cepat.
20. ✅ **Indeks Merek A–Z** (`/merek/`) — 42 merek dengan logo, jumlah produk, deskripsi.
21. ✅ **Pusat FAQ** (`/faq/`) + FAQPage JSON-LD untuk rich result Google.
22. ✅ **Fuzzy search** tahan typo di palette (subsequence + skor kemiripan).
23. 🔜 **Riwayat & favorit pencarian** lokal — chip "terakhir dicari" di katalog.
24. 🔜 **Kalkulator panjang pipa & tambahan charge refrigerant** (per meter, per diameter).

## 🚀 FASE 3 — PWA & PERFORMA (Step 25–34)
*Cepat itu fitur. Offline itu kemewahan.*

25. ✅ **Web App Manifest** + ikon 192/512/maskable — bisa di-install ke layar HP.
26. ✅ **Service worker offline shell** — cache-first untuk aset, network-first untuk HTML.
27. ✅ **Fallback offline** — halaman tetap terbuka tanpa internet (aset inti precache).
28. ✅ **Preload `products.json`** di katalog — filter & search nyaris instan.
29. ✅ **Lazyload + dimensioned images** — nol layout shift (CLS ≈ 0) sejak v1.
30. ✅ **Prefetch saat hover** — link produk dipra-muat, navigasi terasa "instan".
31. 🔜 **Audit Lighthouse ≥95** (Performance/SEO/A11y) — butuh audit Chrome nyata; optimasi manual sudah jalan (critical CSS, WebP, prefetch).
32. ✅ **WebP adaptif** — semua aset produk/kategori/hero 100% WebP (597 file); helper `<picture>` adaptif untuk aset jpg/png baru.
33. ✅ **Critical CSS inline** — ±3KB di `<style id="crit">` tiap halaman: hero & header tampil sebelum stylesheet utama (anti-FOUC).
34. 🔜 **CDN/edge image transform** saat pindah hosting (resize on-the-fly).

## 📊 FASE 4 — KEDALAMAN DATA PRODUK (Step 35–44)
*Konten terdalam = mesin SEO + alasan memilih kita.*

35. 🔜 Lengkapi **spesifikasi teknis 100%** untuk 151 produk (field admin v2 — saat ini 129/151 via seed).
36. ✅ **Datasheet per produk** — tombol 🖨 Cetak/PDF di semua 151 halaman produk (print stylesheet bersih).
37. ✅ **Matriks kompatibilitas** model AC ↔ kompresor pengganti — `/kompatibilitas/` dari data nyata 31 unit.
38. ✅ **Cross-reference merek ↔ refrigerant** — tabel otomatis dari spesifikasi produk.
39. ✅ **Glosarium HVAC 105 istilah** — `/glosarium/` + pencarian & filter kategori client-side.
40. ✅ **Panduan instalasi & troubleshooting** — `/panduan/` 8 kategori: alat, langkah, tabel gejala→penyebab→tindakan.
41. ✅ **Diagram wiring** SVG ringan — kapasitor, relay+overload, termostat (edukatif, rujuk nameplate).
42. 🔜 **Video review** produk prioritas (embed YouTube, lazy facade) — butuh aset video dari kamu.
43. 🔜 **Foto 3 sudut** untuk 30 produk terlaris (studio sederhana cukup) — butuh aset foto.
44. 🔜 **Berat unit** (kg) di semua produk — butuh data berat dari supplier.

## 🤝 FASE 5 — KEPERCAYAAN & KONVERSI (Step 45–52)
*Orang beli dari tempat yang mereka percaya.*

45. 🔜 **Testimoni asli + foto** pelanggan (kumpulkan via WA setiap order selesai).
46. 🔜 **Galeri proyek** — studi kasus instalasi (toko, hotel, cold storage).
47. 🔜 **Halaman sertifikat & keagenan** — bukti distributor resmi per merek.
48. 🔜 **Garansi checker** — input nomor serial → status garansi (butuh CMS online).
49. ✅ **CTA WhatsApp context-aware** — setiap tombol membawa nama produk/halaman ke chat CS.
50. ✅ **Sticky add-to-cart bar** di mobile pada halaman produk (muncul saat CTA utama keluar layar).
51. 🔜 **Promo strip timer** (flash sale harian, sekali muncul per sesi).
52. 🔜 **Badge stok real-time** setelah CMS terhubung MySQL di hosting.

## 🏆 FASE 6 — DOMINASI SEO (Step 53–62)
*Menang Google = menang pasar.*

53. ✅ **Programmatic landing refrigerant × merek** — 51 halaman `/r/<ref>/<merek>/` + hub `/refrigerant/` (dari data specs nyata).
54. ✅ **Landing provinsi** — 38 halaman `/kota/<provinsi>/` (pemekaran 2022) + hub `/kota/`, konten faktual tanpa janji durasi.
55. 🔜 **Versi EN penuh + hreflang** — pohon halaman English paralel (Sprint 4 — kualitas terjemahan harus dijaga).
56. 🔜 **Schema Product diperkaya** — weight/dimension menunggu data supplier; shippingDetails menyusul.
57. ✅ **Sitelinks searchbox** — SearchAction WebSite schema aktif sejak v1 (sameAs menunggu URL sosial resmi).
58. 🔜 **Core Web Vitals hijau semua** (LCP < 2s, INP < 200ms) — verifikasi via PSI/Lighthouse.
59. ✅ **Internal linking otomatis** — 47/47 artikel: kemunculan pertama kategori/merek → link internal (aman, 1 link per paragraf).
60. ✅ **Audit silo heading** — normalisasi otomatis: 371 halaman = 0 pelanggaran (1 h1, tanpa skip level).
61. ✅ **Google Merchant feed** — `/feeds/google-merchant.xml` 151 produk siap; aktivasi tinggal akun Merchant Center.
62. ✅ **IndexNow** — key `d438f5ac…txt` + auto-submit 11 URL inti (Bing/Yandex) tiap deploy.

## 🗄️ FASE 7 — CMS & MYSQL DI cPANEL (Step 63–72)
*Backend online di shared hosting kamu.*

63. ✅ **Migrasi SQLite → MySQL/MariaDB** — dual-driver sejak v1: `install()` otomatis buat skema InnoDB utf8mb4 saat driver `mysql` (uji live saat hosting aktif).
64. ✅ **PDO DSN cPanel** — config env-driven + `.env.example` + panduan lengkap di DEPLOY.md.
65. ✅ **Admin CRUD v2** — bulk edit generik (publish/unpublish/unggulan/hapus) + export CSV per resource; keyboard-first menyusul.
66. ✅ **Auth v2** — role admin di skema + **2FA email 6 digit** opsional (Pengaturan → Keamanan).
67. ✅ **Audit log** — tabel + helper + viewer `/admin?p=audit`: login, CRUD, bulk, status pesanan, settings, import/export, API key, backup.
68. ✅ **Import/export Excel** — CSV BOM UTF-8 per resource + pesanan lengkap dgn detail item; gambar ikut via backup `--images` (zip).
69. ✅ **Backup otomatis** — `cron/backup.php`: dump SQL gz retensi 14 (+7 zip gambar), via CLI cron atau token HTTP.
70. ✅ **REST API v1** — `/api/v1/products(+{slug})/brands/categories/articles`, pagination+filter, auth `X-API-Key` (hash), kelola key di Admin → API.
71. ✅ **Media manager v2** — resize otomatis ≤1600px saat upload (GD, skip gif/svg) + tombol batch resize + saran alt-text di media library.
72. 🔜 **Subdomain staging** (uji.ssk…) — menunggu akses cPanel; panduan bisa mengikuti DEPLOY.md.

## 🤖 FASE 8 — OTOMASI BISNIS (Step 73–82)
*Website yang bekerja sendiri saat kamu tidur.*

73. ✅ **WA gateway otomatis** — order baru & stok kritis & laporan → webhook POST kompatibel Fonnte/Wablas (Pengaturan → Otomasi); fallback WA deep-link tetap ada.
74. ✅ **Quotation builder** — `/penawaran` dari keranjang: nomor QTN, logo, berlaku 7 hari, CWA konfirmasi; PDF via cetak browser (print-optimized).
75. ✅ **Invoice otomatis** bernomor seri `INV-YYYYMMDD-00001` + arsip di DB + halaman publik `/invoice/{kode}` siap cetak.
76. ✅ **Manajemen stok** — kolom reorder point per produk + dashboard stok kritis dinamis + notifikasi email/WA saat stok menembus batas.
77. ✅ **Feed marketplace** — `/feeds/tokopedia.tsv` · `/feeds/shopee.csv` · `/feeds/lazada.csv` dari satu sumber data produk aktif (BOM UTF-8, siap upload Seller Center).
78. ✅ **Google Merchant Center auto-feed** — feed XML live dari DB (selalu segar; Merchant Center tinggal *scheduled fetch*) + `cron/feeds.php` health-check harian 4 feed dengan alert email/WA.
79. ✅ **GA4 + Meta pixel** — field khusus di Pengaturan (G-… / Pixel ID) + auto-inject tag + konversi `whatsapp_click` (gtag & fbq).
80. ✅ **Email transaksional** — order diterima (customer), status dikonfirmasi/dikirim/selesai (follow-up review)/batal — semua via status change di admin, ter-audit.
81. ✅ **Audience retargeting** — event `ViewContent`/`view_item` dinamis per halaman produk (SKU, harga) → audiens Meta/Google siap diiklankan.
82. ✅ **Laporan mingguan otomatis** — `cron/report.php`: penjualan, terlaris, stok kritis → email/WA + arsip `data/reports/` (retensi 12).

## 🧠 FASE 9 — AI GOD MODE (Step 83–92)
*Lapisan kecerdasan yang membuat kompetitor kalah jauh.*

83. ✅ **Asisten AI "Sagara"** — widget chat storefront: hitung PK dari luas ruangan, deteksi merek (Bitzer/Copeland/dst), intent harga/garansi/kirim/retur/kontak, pencarian produk — rule engine lokal nol-biaya + opsi LLM kompatibel OpenAI via Pengaturan.
84. ✅ **Rekomendasi personal** — riwayat lihat disimpan di localStorage → blok "Rekomendasi Untukmu" di home via `/api/recommend` (kartu produk riil dari katalog).
85. ✅ **Auto-generate deskripsi + meta** — tombol "✨ Generate Draft" di editor produk: deskripsi 3 paragraf + meta title/description dari specs (kapasitas, refrigerant, tegangan, aplikasi, garansi) — editor review sebelum simpan.
86. 🔜 **Vision AI** — foto pelat kompresor → identifikasi model & stok pengganti.
87. 🔜 **Pencarian suara** (Web Speech API, Bahasa Indonesia).
88. 🔜 **Price intelligence** — pantau harga kompetitor per SKU kunci.
89. 🔜 **Prediksi permintaan** per merek/kategori (time series sederhana).
90. 🔜 **AI QA artikel** — cek fakta/spesifikasi sebelum publish.
91. 🔜 **Parafrasa ID→EN** otomatis untuk Fase 55.
92. 🔜 **Semantic vector search** — "AC ruangan 3×3 paling dingin" → produk benar.

## 👑 FASE 10 — WORLD-CLASS LAUNCH (Step 93–99)
*Finishing kelas dunia.*

93. 🔜 **Custom domain** (mis. ssk-klima.com) + SSL — di cPanel/Cloudflare.
94. 🔜 **CDN global + edge cache** untuk aset & halaman.
95. 🔜 **Monitoring uptime + error tracking** (alert ke WA/email).
96. 🔜 **Aksesibilitas WCAG AA penuh** — kontras, fokus, ARIA menyeluruh.
97. 🔜 **Security hardening CMS** — CSP, rate limit, WAF cPanel, header keamanan.
98. 🔜 **Pentest ringan** + perbaikan temuan sebelum go-live besar.
99. 👑 **RILIS v3 "SSK SUPER APP"** — press kit, kampanye launch, pameran trade HVAC.

---

### 📈 Kondisi Saat Ini (2026-12-04, setelah Sprint 7)
- **Terpenuhi: 67/99 step** (F1 penuh · F2 hampir · F3 9/10 · F4 6/10 · F5 2/8 · F6 6/10 · F7 8/10 · F8 10/10 · **F9 3/10**).
- Sprint 6 hasil: GOD MODE installer + PANDUAN-INSTALL.md + feed marketplace 4 toko + cron auto-check + GA4/pixel/konversi WA + retargeting dinamis + SEO ENGINE v2 (gabungan Rank Math+Yoast+AIOSEO, schema kompresor industri penuh).
- Sprint 7 hasil: asisten AI Sagara (83), rekomendasi personal (84), auto-generate deskripsi+meta (85) — semua rule engine lokal nol biaya, opsi LLM via Pengaturan.
- Sprint 8 kandidat: Fase 9 lanjut (87 pencarian suara, 89 prediksi permintaan, 88 price intelligence) & Fase 6 sisa (55 EN+hreflang).
- Step 31/58 perlu audit PSI nyata; 42/43/44/56 menunggu aset & data supplier; 72 staging menunggu cPanel; Sagara/rekomendasi diuji live di hosting.
- Fase 7 = momen pindah hosting: CMS admin online dengan **MySQL** (keputusan teknis lihat `docs/DECISIONS.md`).
- Step 42/43/44 menunggu aset nyata dari pemilik (video, foto sudut, berat unit) — tidak diimprovisasi.
