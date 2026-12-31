# 🗄️ PANDUAN MYSQL & INSTALASI — SENTRA SAGARA KLIMA CMS

**Jawaban singkat untuk 3 pertanyaan Anda:**
1. **User ID & Password admin darimana?** → *Anda sendiri yang membuatnya* di Langkah 3 web installer (`install.php`). Tidak ada username/password rahasia di ZIP — password Anda disimpan ter-hash (`password_hash`) di tabel `users`, tidak pernah tertulis di file.
2. **Setting darimana?** → Setelah login ke `/admin/`, modul **Pengaturan** (nomor WhatsApp, alamat, logo, OG image, dsb.) tersimpan di tabel `settings` MySQL.
3. **Dari buat database MySQL ya?** → Benar. Database + user MySQL dibuat di **cPanel hosting** (Panduan langkah 2 di bawah), lalu kredensialnya diisi di Langkah 2 installer.

---

## Prasyarat hosting

| Butuh | Nilai |
|---|---|
| PHP | **8.2** (standar yang diuji; ekstensi `pdo_mysql`, `gd`, `mbstring`) |
| MySQL | 5.7+ / MariaDB 10.3+, charset `utf8mb4` (wajib untuk 中文) |
| Ruang | ± 64 MB (termasuk 1.058 gambar WebP) |
| Hosting | cPanel / direct admin / Apache shared hosting biasa |

## Langkah 1 — Upload CMS ke hosting

1. Unduh paket — pilih salah satu:
   - **Paket lengkap** `sagara-cms-v1.0.1.zip` (51,6 MB): [unduh dari Pages](https://gunaracorp.github.io/sentra-sagara-klima/unduh/sagara-cms-v1.0.1.zip) · [Release v1.0.1](https://github.com/gunaracorp/komprenusa/releases/tag/v1.0.1)
   - **Paket kecil** (bila koneksi putus / upload cPanel menolak file besar): `sagara-kode` (1,8 MB) + `sagara-gambar-1/2/3` (22,1 + 22,0 + 5,7 MB) dari folder [/unduh/](https://gunaracorp.github.io/sentra-sagara-klima/unduh/) — extract **kode dulu, lalu ketiga gambar, ke folder yang sama** → hasil identik byte-per-byte dengan paket lengkap (terverifikasi).
2. cPanel → **File Manager** → masuk ke `public_html/` (atau subdomain).
3. Upload ZIP → klik kanan → **Extract**.
4. Pastikan `index.php` berada tepat di root domain (`sagaraklima.web.id/index.php`).

> Alternatif: `git clone https://github.com/gunaracorp/komprenusa.git` di terminal hosting, lalu arahkan document root ke folder itu.

## Langkah 2 — Buat database MySQL di cPanel

1. cPanel → **MySQL® Databases**.
2. Kolom *Create New Database*: isi **`sagara_cms`** → **Create Database** → nama lengkap otomatis jadi `cpaneluser_sagara_cms` (prefix username cPanel) — **catat nama lengkapnya**.
3. Bagian *MySQL Users → Add New User*: user **`sagara_admin`** + **password kuat** (simpan!) → **Create User**.
4. *Add User To Database*: pilih user & database → **Add** → centang **ALL PRIVILEGES** → **Make Changes**.
5. Catat 3 nilai ini untuk installer Langkah 2:
   - **Nama database**: `cpaneluser_sagara_cms`
   - **User database**: `cpaneluser_sagara_admin`
   - **Password database**: (yang barusan Anda buat)
   - **Host**: `localhost` (standar cPanel)

> Tanpa MySQL? Installer menyediakan **Mode SQLite** (satu klik) — cocok untuk demo/offline, tanpa setup database sama sekali.

## Langkah 3 — Jalankan installer web (4 langkah)

Buka `https://sagaraklima.web.id/install.php`:

1. **Langkah 1** — cek persyaratan (semua harus hijau) → pilih bahasa → lanjut.
2. **Langkah 2** — pilih driver **MySQL**, isi host `localhost`, nama DB, user DB, password DB (dari Langkah 2) → **Uji koneksi**.
3. **Langkah 3** — info situs + kontak resmi (terisi otomatis: Harco Glodok Lt.5 Blok F10, WA, dsb.) → **di sini installer membuat 3 akun admin sekaligus** (satu password untuk ketiganya, sudah terisi otomatis di form):

   | Akun | Peran | Akses |
   |---|---|---|
   | `admin@sagaraklima.web.id` | **Super Admin** | Semua modul: Pengaturan, Pengguna, Backup, **SEO Center**, Redirect, dll. |
   | `info@sagaraklima.web.id` | **Editor** | Khusus tambah/edit **Produk** + Media (pola peran Editor WordPress) |
   | `cs@sagaraklima.web.id` | **Editor** | Khusus tambah/edit **Produk** + Media |

   > 🔒 **Catatan keamanan**: karena password ketiga akun terlihat di halaman installer, **wajib ganti password ketiganya** dari menu **Pengguna** setelah login pertama. Editor tidak bisa melihat modul apa pun di luar Produk & Media (menu + halaman langsung sama-sama dipagari).
4. **Langkah 4** — klik **Instalasi** → tabel dibuat otomatis + seed 151 produk, 42 merek, 47 artikel, 8 FAQ, 13 testimoni + 1.000+ gambar ter-seed → installer **terkunci otomatis** (config.php `installed => true`).

## Langkah 4 — Setelah live

- Login admin: `https://sagaraklima.web.id/admin/` (pakai akun Langkah 3).
- **SEO Center** (menu 🚀, khusus Super Admin): pantau skor SEO semua produk/artikel, pasang kode verifikasi Google Search Console/Bing/Yandex, sunting robots.txt, ping sitemap, dan pantau log 404 — setara fitur inti RankMath.
- Modul **Pengaturan**: ganti nomor WhatsApp penjualan, cek alamat & jam operasional.
- Modul **Produk**: harga/stok/gambar bisa diedit; gambar mengikuti standar `<sku>-<slug>-01-utama|02-detail|03-samping.webp` (lihat `docs/PANDUAN-IMAGE-AUTOPILOT.md`).
- **Backup**: cPanel → phpMyAdmin → Export database (periodik).

## Troubleshooting

| Gejala | Solusi |
|---|---|
| Link `/produk/...` 404 | config.php → `'force_no_rewrite' => true` (URL jadi `/index.php/produk/...`) |
| Halaman kosong / error 500 | config.php → `'debug' => true` sementara, catat error, kembalikan `false` |
| Teks 中文 rusak | pastikan DB & tabel `utf8mb4` (installer sudah otomatis) |
| Upload gambar gagal | cPanel → Select PHP Version → aktifkan `gd`; cek `upload_max_filesize` ≥ 8M |
| Lupa password admin | phpMyAdmin → tabel `users` → reset kolom `password` via tombol "lupa password" di halaman login admin |

## Demo tanpa hosting

Lihat tampilan CMS sekarang juga (snapshot statis dari CMS asli, 254 halaman):
**https://gunaracorp.github.io/sentra-sagara-klima/** — katalog, detail produk (galeri 3 foto), kategori, merek, artikel. Fitur dinamis (admin, search, WhatsApp order) hanya jalan di hosting.
