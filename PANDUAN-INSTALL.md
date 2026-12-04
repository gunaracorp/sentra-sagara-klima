# 🚀 Panduan Install — SENTRA SAGARA KLIMA

> **Jawaban singkat pertanyaan paling sering: cukup SATU database MySQL (plus satu user database).**
> Semua tabel (13 tabel: produk, pesanan, artikel, settings, audit, dst.) **dibuat otomatis** oleh
> installer — kamu tidak perlu membuat tabel manual satu pun, persis seperti install WordPress.

Ada dua jalur. Pilih **satu**:

| | Jalur A — SQLite | Jalur B — MySQL cPanel |
|---|---|---|
| Database yang dibuat manual | **0** (tidak perlu!) | **1** database + **1** user |
| Cocok untuk | Hampir semua shared hosting; paling mudah | Kalau mau kelola data via phpMyAdmin / aplikasi lain |
| Backup | Salin 1 file | Export via phpMyAdmin / cron otomatis |

---

## Jalur A — SQLite (rekomendasi, paling cepat ~5 menit)

1. **Upload semua file** repo ke `public_html/` (File Manager → upload ZIP → extract, atau git clone).
2. Buka **`https://domainmu.com/install.php`**.
3. Langkah 1 — cek syarat server (semua otomatis, tidak ada yang perlu diisi).
4. Langkah 2 — pilih **SQLite** → klik **Uji Koneksi & Lanjut**.
5. Langkah 3 — isi nama toko + **email & password admin** → klik **🚀 Pasang Sekarang**.
6. Selesai! Buka `/` (toko) dan `/admin` (dasbor). File `config.php`, semua tabel, data awal
   katalog, dan akun admin sudah ditulis otomatis. File `install.lock` muncul sebagai pengaman.

## Jalur B — MySQL cPanel (step-by-step)

### B1. Buat 1 database + 1 user (60 detik)

1. cPanel → **MySQL® Database Wizard**.
2. **Step 1 — Create Database**: isi mis. `klima` → jadi `cpaneluser_klima` (prefix otomatis).
3. **Step 2 — Create Users**: buat user + password kuat → jadi `cpaneluser_klima`.
4. **Step 3 — Privileges**: centang **ALL PRIVILEGES**.
5. Catat: nama database, nama user, password. *Itu saja — tidak perlu database kedua atau lebih.*
   (Produk, pesanan, artikel, media — semuanya tinggal tabel di 1 database yang sama.)

### B2. Upload file

Upload seluruh isi repo ke `public_html/` (lihat Jalur A langkah 1). Pastikan folder
`data/` dan `uploads/` ada dan bisa ditulis (biasanya sudah 755; kalau error, set 775).

### B3. Jalankan installer

1. Buka `https://domainmu.com/install.php`.
2. Langkah 2 — pilih **MySQL cPanel**, isi: Host `localhost`, Port `3306`, nama database/user
   (lengkap dengan prefix `cpaneluser_`), password. Klik **Uji Koneksi & Lanjut**.
   - Database belum dibuat? **Tidak apa** — installer otomatis menjalankan `CREATE DATABASE`
     bila user punya haknya (kalau dibuat lewat Wizard di B1, langsung lolos).
3. Langkah 3 — isi toko + admin → **🚀 Pasang Sekarang**.
4. Selesai: 13 tabel dibuat di MySQL-mu, terlihat di phpMyAdmin. Data awal katalog ikut ter-seed.

## Setelah install (checklist 10 menit terakhir)

- [ ] Admin → **Pengaturan** → isi WhatsApp toko + **WA Gateway** (Fonnte/Wablas) → order masuk
      otomatis ke WA CS; isi **Email notifikasi** agar order + stok kritis masuk email.
- [ ] cPanel → **Cron Jobs** (panduan lengkap di `DEPLOY.md`):
      `php /home/USER/public_html/cron/backup.php` (harian) dan
      `php /home/USER/public_html/cron/report.php` (Senin pagi).
- [ ] Aktifkan SSL (AutoSSL cPanel / Cloudflare) → buka blok paksa-HTTPS di `.htaccess`.
- [ ] Opsional tapi disarankan: hapus `install.php` dari server (sudah terkunci oleh
      `install.lock`, jadi ini hanya extra safety).

## Troubleshooting

| Gejala | Penyebab umum | Solusi |
|---|---|---|
| "Koneksi MySQL gagal" | Nama db/user lupa prefix `cpaneluser_` | Salin persis dari cPanel (jangan tebak) |
| "Access denied for user" | User belum di-ALL PRIVILEGES ke db itu | Ulangi Wizard step 3, centang semua |
| Wizard merah di `config.php dapat ditulis` | Permission file | File Manager → chmod 644, folder 755–775 |
| Halaman blank setelah install | Error PHP | Lihat `data/logs/php-error.log` (folder `data/`) |
| Gambar tak bisa diupload | `uploads/` tak bisa ditulis | chmod 775 + pastikan owner benar |
| Install ulang dari nol | — | Hapus `install.lock` (SQLite: + `data/klima.sqlite`), buka lagi `install.php` |

## Bedanya dengan WordPress (kenapa ini "lebih canggih")

- **Nol plugin**: SEO (silo, schema, hreflang-ready), invoice, penawaran, email transaksional,
  WA gateway, laporan mingguan, backup — sudah built-in, tanpa install tambahan.
- **Auto-migration**: upgrade versi → kolom baru otomatis ditambahkan saat request pertama
  (tidak ada "update database" manual).
- **Dua driver**: pindah SQLite↔MySQL cukup lewat installer — kode sama persis.
- Cron laporan/backup siap pakai, tidak perlu plugin scheduler.
