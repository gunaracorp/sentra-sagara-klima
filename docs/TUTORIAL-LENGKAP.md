# 📖 TUTORIAL LENGKAP — SENTRA SAGARA KLIMA CMS

> Panduan paling lengkap: dari nol sampai website live di **sagaraklima.web.id**, termasuk cPanel, troubleshooting, pengelolaan konten 3 bahasa, backup, dan update kode via GitHub.
> Diperbarui: 10 Desember 2026 · berlaku untuk SENTRA SAGARA KLIMA CMS v1.0.0 «GARUDA NUSANTARA»

---

## 📑 Daftar Isi

1. [Persiapan (apa yang perlu ada)](#1-persiapan)
2. [Instalasi di Shared Hosting cPanel](#2-instalasi-di-shared-hosting-cpanel)
3. [Instalasi di Localhost (Laragon/XAMPP)](#3-instalasi-di-localhost)
4. [Menggunakan Admin CMS](#4-menggunakan-admin-cms)
5. [Mengelola Konten 3 Bahasa](#5-mengelola-konten-3-bahasa)
6. [SEO: Checklist Setelah Go-Live](#6-seo-checklist-setelah-go-live)
7. [Backup & Restore](#7-backup--restore)
8. [Update Kode dari GitHub](#8-update-kode-dari-github)
9. [Troubleshooting](#9-troubleshooting)
10. [Struktur Data & Penjelasan Teknis](#10-struktur-data--penjelasan-teknis)

---

## 1. Persiapan

### Yang perlu Anda punya

| Kebutuhan | Keterangan | Cara dapat |
|---|---|---|
| 🌐 **Domain** | `sagaraklima.web.id` (sudah dimiliki) | — |
| 🏠 **Hosting** | Shared hosting cPanel dengan **PHP 8.2** + **MySQL** | Niagahoster/Domaiq/Rumahweb/dll — paket termurah (bronze/starter) sudah cukup |
| 📦 **File CMS** | `sagara-cms-v1.0.0.zip` | Dari paket ini / rilis GitHub |
| 🔐 **Akun admin** | Email + password kuat (min. 8 karakter) | Anda tentukan sendiri saat instalasi |

### Cek PHP versi hosting

cPanel → cari **"Select PHP Version"** atau **"MultiPHP Manager"** → pilih **PHP 8.2** (8.1–8.3 juga lolos). Ekstensi yang wajib aktif (sudah default di hampir semua hosting): `pdo_mysql`, `mbstring`, `gd`. Installer akan mengecek semua ini di Langkah 1 dan memberi tahu kalau ada yang kurang.

---

## 2. Instalasi di Shared Hosting cPanel

### Langkah 2.1 — Buat Database MySQL

1. Login cPanel → cari menu **MySQL® Databases**.
2. Bagian *Create New Database* → isi nama, misal `sagara` → **Create Database**.
   - Nama final biasanya berprefix akun, contoh: `usercp_sagara` — **catat nama lengkapnya**.
3. Bagian *MySQL Users* → buat user, misal `sagara` + password kuat → **Create User**.
   - Catat user lengkap: `usercp_sagara`.
4. Bagian *Add User To Database* → pilih user & database → **Add** → centang **ALL PRIVILEGES** → **Make Changes**.

> 📋 Simpan 4 data ini (akan ditanya installer): **host** (`localhost`), **nama DB lengkap**, **user lengkap**, **password DB**.

### Langkah 2.2 — Upload File CMS

**Cara A — File Manager (paling mudah):**
1. cPanel → **File Manager** → masuk ke folder `public_html` (atau folder subdomain).
2. Upload `sagara-cms-v1.0.0.zip`.
3. Klik kanan ZIP → **Extract** → isi ZIP keluar langsung ke folder (pastikan `index.php` berada langsung di `public_html`, bukan di `public_html/sagara-cms/`).
4. Hapus ZIP setelah extract.

**Cara B — FTP (FileZilla):** host = FTP hosting Anda, upload semua isi folder `sagara-cms/` ke `public_html`.

### Langkah 2.3 — Jalankan Installer

1. Buka `https://sagaraklima.web.id/install.php` (browser akan otomatis diarahkan ke sini bila `config.php` belum ada).
2. **Langkah 1 — Persyaratan:** pastikan semua baris ✅ hijau → **Lanjut**.
3. **Langkah 2 — Database:** pilih **MySQL (Direkomendasikan)** → isi host/nama DB/user/password dari Langkah 2.1 → **Uji Koneksi & Lanjut**.
   - Sukses: langsung ke langkah 3. Gagal: baca pesan errornya — biasanya nama DB/user kurang prefix, atau password salah.
4. **Langkah 3 — Situs & Admin:**
   - Nama admin: `Admin SENTRA SAGARA KLIMA` (bebas)
   - Email admin: contoh `admin@sagaraklima.web.id` ← ini username login
   - Password: minimal 8 karakter, kombinasi huruf besar + angka + simbol
   - Kontak WhatsApp tim: **sudah terisi otomatis** (Gugun Gunara / Mr. Aceng Kurnia — 2 kontak resmi) — boleh diubah kapan saja nanti.
   - (Opsional) centang *"Hosting tanpa mod_rewrite"* bila nanti halaman seperti `/produk` gagal 404 — link otomatis berubah ke format kompatibel.
   - Klik **🚀 Jalankan Instalasi**.
5. **Langkah 4 — Selesai:** database terisi, admin dibuat, installer terkunci. Klik **Masuk ke Admin**.

### Langkah 2.4 — Verifikasi

| URL | Harus menampilkan |
|---|---|
| `https://sagaraklima.web.id/` | Beranda futuristik + 151 produk contoh |
| `https://sagaraklima.web.id/produk` | Katalog + filter |
| `https://sagaraklima.web.id/admin/` | Halaman login CMS |
| `https://sagaraklima.web.id/sitemap.xml` | Daftar URL sitemap |

> 🔒 **Keamanan:** setelah instalasi, `install.php` otomatis menolak dijalankan lagi. Untuk reset total: hapus `config.php` (database lama bisa dipakai ulang atau dibuat baru).

---

## 3. Instalasi di Localhost

**Laragon (rekomendasi) / XAMPP:**
1. Salin folder `sagara-cms` ke `C:\laragon\www\` (Laragon) atau `C:\xampp\htdocs\` (XAMPP).
2. Pastikan PHP 8.2 aktif (≥ 8.0 lolos, 8.2 = standar yang diuji).
3. Buka `http://localhost/sagara-cms/install.php`.
4. Di Langkah 2, MySQL lokal: host `localhost`, user `root`, password kosong (default XAMPP), buat dulu DB `sagara` via phpMyAdmin.
5. Selesai — admin di `http://localhost/sagara-cms/admin`.

**Tanpa Apache sama sekali (PHP saja):**
```bash
cd sagara-cms
php -S localhost:8000 router.php
# buka http://localhost:8000/install.php
```

**Mode tanpa database (demo cepat):** di Langkah 2 installer pilih **SQLite** — tidak perlu MySQL, data tersimpan di `data/sagara.sqlite`.

---

## 4. Menggunakan Admin CMS

Login di `https://sagaraklima.web.id/admin` dengan email + password yang dibuat saat instalasi.

### 4.1 Dashboard
Ringkasan: jumlah produk/artikel/halaman, **pesan belum dibaca** (kotak kuning), produk terpopuler, grafik produk per kategori, tombol aksi cepat.

### 4.2 Tambah / Edit Produk
1. **Produk → + Tambah Baru**.
2. Tab **🇮🇩 Indonesia**: nama*, ringkasan, deskripsi, keunggulan (satu per baris).
3. Tab **🇬🇧 English / 🇨🇳 中文**: isi versi bahasa lain — *boleh dikosongkan* (otomatis fallback ke Indonesia).
4. Harga & stok: harga (angka saja, tanpa titik), harga sebelum diskon (opsional → badge hemat muncul otomatis), stok (kosong = Pre-Order).
5. Klasifikasi: SKU, slug URL (kosongkan = dibuat otomatis), merek, kategori.
6. Spesifikasi: satu per baris format `Kunci = Nilai`, contoh:
   ```txt
   Kapasitas = 1 PK (9.500 BTU/h)
   Refrigerant = R32
   Teknologi = Inverter
   ```
7. Gambar: **upload** (otomatis jadi WebP ≤ 1600px) dan/atau tempel URL gambar (satu per baris; gambar pertama = cover).
8. SEO Meta: title & description khusus (kosong = otomatis dari nama+ringkasan).
9. Centang **Publish** (wajib agar tampil di situs), **Unggulan** untuk tampil di beranda. **Simpan**.

### 4.3 Artikel & Halaman
- **Artikel** ditulis dalam Markdown: `# Judul`, `## Subjudul`, `**tebal**`, `*miring*`, `- list`, `> kutipan`, `[teks](https://link)`.
- **Halaman** = halaman statis (Tentang Kami, dll). Centang *"Tampilkan di navigasi utama"* agar muncul di menu header.

### 4.4 Pesan Masuk
Setiap submission form kontak masuk di sini (badge angka di sidebar). Klik pesan → nomor pengirim jadi **link WhatsApp langsung** — balas satu klik. Tandai dibaca / hapus.

### 4.5 Pengaturan (penting!)
- **Identitas**: nama situs, tagline 3 bahasa, URL.
- **Kontak & alamat**: alamat Harco Glodok, telepon, email, jam operasional, query Google Maps.
- **WhatsApp team**: 3 pasang nama+nomor — otomatis jadi tombol di beranda, produk, dan kontak.
- **SEO & analytics**: GA4 ID (`G-XXXXXXX`), Meta Pixel, meta default 3 bahasa.
- **Statistik resmi**: tahun berdiri (2008), proyek (7439), provinsi (38) — dipakai di hero + JSON-LD.
- **Maintenance mode**: centang saat renovasi — publik melihat halaman maintenance, admin tetap bisa masuk.

### 4.6 Media, Pengguna, Redirect, Backup
- **Media**: galeri semua upload; URL file bisa dipakai di produk/artikel.
- **Pengguna**: tambah Editor (akses konten, tanpa pengaturan). Password min 8 karakter.
- **Redirect**: aturan 301 saat URL lama pindah — wajib saat migrasi dari website lama agar SEO tidak turun.
- **Backup**: klik **Export SQL** → file `.sql` terunduh (isi semua tabel + data). Simpan rutin!

---

## 5. Mengelola Konten 3 Bahasa

### Cara kerja fallback
Pengunjung berbahasa 中文 membaca halaman → sistem mengambil kolom `*_zh` → **bila kosong** → `*_en` → **masih kosong** → `*_id`. Jadi **tidak pernah ada halaman kosong** — Anda bisa menerjemahkan bertahap.

### Strategi penerjemahan yang disarankan
1. **Prioritas 1 (wajib 3 bahasa):** halaman Tentang Kami, Cara Pembelian, meta default — sudah terisi contoh.
2. **Prioritas 2:** nama & ringkasan produk unggulan — seed bawaan sudah diterjemahkan otomatis via kamus HVAC; periksa dan rapikan yang terasa kaku.
3. **Prioritas 3:** deskripsi panjang & artikel — bisa dikerjakan progresif; versi ID tetap tampil sebagai fallback.

### Mengubah teks UI (tombol, label menu, dsb.)
Edit file `lang/id.php`, `lang/en.php`, `lang/zh.php`. Contoh:
```php
'nav_products' => 'Produk',        // id.php
'nav_products' => 'Products',      // en.php
'nav_products' => '产品',           // zh.php
```
> ⚠️ File PHP — jangan hapus tanda kutip/koma. Backup dulu sebelum edit besar.

---

## 6. SEO: Checklist Setelah Go-Live

- [ ] **Google Search Console** → Add property → `https://sagaraklima.web.id` → verifikasi (HTML tag → tempel ID di Admin → Pengaturan, atau upload file).
- [ ] **Submit sitemap**: GSC → Sitemaps → isi `sitemap.xml` → Submit.
- [ ] **GA4**: buat property → salin Measurement ID `G-...` → Admin → Pengaturan → GA4 ID.
- [ ] **Aktifkan HTTPS** (SSL gratis di cPanel → SSL/TLS Status → Run AutoSSL). Setelah aktif, buka `.htaccess` dan **hapus tanda `#`** pada 2 baris *Force HTTPS*.
- [ ] **Speed test**: buka [pagespeed.web.dev](https://pagespeed.web.dev) — target mobile 85+ (situs ini ~1 CSS + ~1 JS, tanpa webfont eksternal).
- [ ] **Konten asli**: ganti deskripsi produk contoh dengan data harga/stok real Anda.
- [ ] **Bing Webmaster** (bonus): import otomatis dari GSC.
- [ ] **Google Business Profile**: daftarkan toko Harco Glodok — situs sudah punya JSON-LD `Store` lengkap dengan alamat & jam operasional.

---

## 7. Backup & Restore

### Backup rutin (disarankan mingguan)
1. **Data**: Admin → Backup → **Export SQL** → simpan file `.sql`.
2. **Upload gambar**: cPanel File Manager → compress folder `data/uploads/` → unduh.
3. Simpan 2 salinan (laptop + Google Drive/Dropbox) — prinsip 3-2-1.

### Restore
1. **Data**: phpMyAdmin → pilih database → tab **Import** → pilih file `.sql` hasil backup → Go.
   - Untuk mengosongkan dulu: cek semua tabel → *Drop* (⚠️ menghapus data lama permanen).
2. **Gambar**: extract `uploads.zip` kembali ke `data/uploads/`.

### Pindah hosting
1. Backup SQL + folder `data/uploads/` + `config.php` (untuk lihat kredensial lama).
2. Di hosting baru: buat DB + user (Langkah 2.1), upload CMS + restore.
3. Edit `config.php` → isi host/nama/user/pass yang baru. Selesai — tanpa install ulang.

---

## 8. Update Kode dari GitHub

Repo produksi: `github.com/gunaracorp/komprenusa`. **Aturan emas: kode boleh di-update, `config.php` dan folder `data/` TIDAK boleh tertimpa.**

### Cara aman (File Manager)
1. Download ZIP rilis terbaru → upload ke hosting → extract **di folder lain** (mis. `update_baru/`).
2. Copy file/folder berikut ke `public_html` (timpa file lama):
   `app/`, `views/`, `admin/`, `lang/`, `assets/`, `index.php`, `install.php`, `router.php`, `.htaccess`, `config-sample.php`.
3. **JANGAN** copy `config.php` milik hosting ke mana pun, dan **JANGAN** timpa folder `data/`.
4. Buka situs — `migrate_light()` otomatis menambahkan kolom baru bila ada. Selesai.

### Update via Git di terminal cPanel (jika tersedia SSH)
```bash
cd ~/public_html
git remote add origin https://github.com/gunaracorp/komprenusa.git   # sekali saja
git pull origin main          # kode update; data/ & config.php di .gitignore
```

---

## 9. Troubleshooting

| Gejala | Penyebab | Solusi |
|---|---|---|
| Halaman `/produk` **404** | mod_rewrite tidak aktif | Ulang instalasi dengan centang *"tanpa mod_rewrite"*, **atau** di `config.php` set `'force_no_rewrite' => true` |
| **500 Internal Server Error** | PHP versi lama / `.htaccess` tidak didukung | Cek PHP 8.2 (MultiPHP Manager); sementara nonaktifkan isi `.htaccess` blok `<IfModule mod_headers.c>` |
| Installer: *"Gagal menulis config.php"* | Permission folder | cPanel File Manager → folder situs → Permissions → **755** |
| **Koneksi MySQL gagal** | kredensial salah | Nama DB/user harus **lengkap dengan prefix cPanel** (`usercp_sagara`); cek lagi Langkah 2.1 |
| 中文 tampil **kotak/karakter aneh** | DB bukan utf8mb4 | Pastikan tabel charset `utf8mb4` (otomatis via installer); untuk DB manual: phpMyAdmin → Operations → Collation `utf8mb4_unicode_ci` |
| Gambar upload gagal | folder `data/` tidak writable | Permissions folder `data/` → **755** (rekursif) |
| Lupa password admin | — | phpMyAdmin → tabel `users` → edit baris admin → kolom `password_hash` isi: `$2y$10$DowVQHQiZzXSmDrDhE1wEeRPzAmWYqLZfjO1HqvLQeRKfNaFBGm9S` (= password `Sentra Sagara KlimaBaru2026!`, segera ganti lagi dari admin) |
| Situs blank putih | error PHP tersembunyi | Sementara di `config.php` set `'debug' => true`, refresh, baca error, kembalikan `false` |
| Email masuk jarang dibaca | — | Cek Admin → Pesan Masuk, bukan email server — semua pesan tersimpan di CMS |

---

## 10. Struktur Data & Penjelasan Teknis

### Tabel utama
| Tabel | Isi | Kolom multibahasa |
|---|---|---|
| `products` | 151 produk: harga, stok, spesifikasi JSON, gambar JSON | `name_/short_/desc_id/en/zh` |
| `articles` | 47 insight HVAC | `title_/excerpt_/content_id/en/zh` |
| `pages` | halaman CMS statis | `title_/content_id/en/zh` |
| `brands` / `categories` | 42 merek / 10 kategori | `desc_id/en/zh` (+ `name_id/en/zh`) |
| `settings` | key-value semua pengaturan | nilai string |
| `contact_messages` | inbox form kontak | `lang` (bahasa pengirim) |
| `redirects` | manager 301/302 | — |
| `audit_log` | jejak aktivitas admin | — |

### Alur request (storefront)
```txt
Browser → .htaccess → index.php
  → app/bootstrap.php  (config, session, DB, settings, i18n)
  → router: /produk/xxx → models (prepared statements)
  → views/layout.php   (head SEO + JSON-LD + header + footer)
  → sagara.css/js    (1 CSS + 1 JS, animasi via IntersectionObserver)
```

### Mode URL
| Mode | Format | Butuh |
|---|---|---|
| Pretty (default) | `/produk/daikin-ftkc25tvm4` | mod_rewrite |
| Kompatibel | `/index.php/produk/daikin-ftkc25tvm4` | tidak ada (PATH_INFO) |
| Dev lokal | `php -S localhost:8000 router.php` | PHP CLI |

### Seed ulang data contoh
File `data/seed/*.json` = sumber kebenaran. Untuk reset isi tabel konten ke seed awal: kosongkan tabel (`categories`, `brands`, `products`, `articles`, `pages`, `faqs`, `testimonials`) lalu jalankan sekali URL apa pun — schema men-*seed* ulang bila tabel kosong… *(sebenarnya seed hanya berjalan saat `install_schema()`; untuk seed ulang penuh, drop tabel tsb + hapus `data/sagara.sqlite`/reinstall — data manual Anda akan hilang, backup dulu!)*

---

<div align="center">
<sub><b>SENTRA SAGARA KLIMA</b> · Pusat Sparepart AC & Kompresor AC · Harco Glodok Lt.5 Blok F10, Jl. Hayam Wuruk, Jakarta Barat · WA 0813-1651-6524</sub>
</div>
