# PANDUAN OPS — SENTRA SAGARA KLIMA CMS v1.3.0+

Runbook operasional harian/mingguan untuk PT Sentra Indoklima. Semua perintah
dijalankan dari folder instalasi (contoh: `/home/<user>/sagara/`).

## 1. Backup database harian (Roadmap #4)

Cron cPanel → **Cron Jobs** → tambah (02:00 harian, retensi 7 hari):

```
0 2 * * *  php /home/<user>/sagara/tools/backup_cron.php >> /home/<user>/sagara/data/logs/backup.log 2>&1
```

- Hasil: `backups/sagara-mysql-YYYYMMDD-HHMMSS.sql.gz` (atau `sagara-sqlite-…gz`).
- Retensi 7 hari otomatis (berkas lebih lama dihapus).
- Uji coba manual: `php tools/backup_cron.php` lalu pastikan berkas > 0 byte.

**Restore**: gunphp dulu → `gunzip sagara-mysql-….sql.gz`, lalu import:
`mysql -u <user> -p <nama_db> < sagara-mysql-….sql`. Untuk SQLite, salin
berkas `.gz` hasil restore ke `data/sagara.sqlite` (matikan trafik dulu).

## 2. Smoke test setelah deploy (Roadmap #71)

```
php tools/smoke_test.php --base=https://sagaraklima.web.id
```

Memeriksa 15 titik: 3 bahasa, katalog, detail produk (tombol WA), 4 sitemap,
robots, feed, status.json, admin login, handler 404, manifest, service worker.
Exit `0` = sehat; exit `1` = ada kegagalan (tampilkan pesan rollback).

## 3. Uptime monitoring 15 menit (Roadmap #78)

1. Buat bot Telegram (@BotFather) → simpan token.
2. Ambil chat ID tujuan (kirim pesan ke bot dulu, cek via getUpdates).
3. Cron di hosting/host lain:

```
*/15 * * * *  UP_BASE=https://sagaraklima.web.id TG_BOT_TOKEN=123:ABC TG_CHAT_ID=-100xxxx \
             python3 /home/<user>/sagara/scripts/uptime_monitor.py >> /home/<user>/sagara/data/logs/uptime.log 2>&1
```

- Alert 🔴 dikirim saat gagal ≥ 2× berturut-turut; 🟢 saat pulih.
- Endpoint yang dipantau: `/status.json` (mengecek DB + PHP secara ringan).

## 4. Log error terpusat (Roadmap #79)

- Lokasi: `data/logs/app.log` — 1 JSON per event (ts, type, msg, file, uri).
- Viewer: **Admin → Log Error Terpusat** (`/admin/logs`, khusus super admin),
  tombol 🧹 untuk bersihkan. `php-error.log` tetap jadi log klasik PHP.

## 5. Broken-link checker mingguan (Roadmap #28)

```
0 3 * * 1  php /home/<user>/sagara/tools/check_links.php >> data/logs/linkcheck.log 2>&1
```

Menelusuri sitemap-index → semua URL → laporan `data/logs/broken-links-*.json`
(exit 1 bila ada 4xx/5xx). Perbaiki via **Redirect Manager**.

## 6. Minify sebelum rilis (Roadmap #13)

Setelah mengubah `assets/css/sagara.css` / `assets/js/sagara.js`:

```
php tools/minify.php
```

Layout otomatis memakai `assets/dist/*`; tanpa dist, sumber utuh tetap dipakai.

## 7. Daftar cron lengkap (ringkasan)

| Jadwal | Perintah | Fungsi |
| --- | --- | --- |
| `0 2 * * *` | `tools/backup_cron.php` | backup DB harian, retensi 7 hari |
| `*/15 * * * *` | `scripts/uptime_monitor.py` | uptime → alert Telegram |
| `0 8 * * 1` | `tools/weekly_report.php` | laporan mingguan email admin (Roadmap #68 — sejak v1.7.0) |
| `0 3 * * 1` | `tools/check_links.php` | broken-link mingguan |
| `0 4 1 * *` | `php tools/minify.php` | minify ulang tiap awal bulan (opsional) |

### 7a. Laporan mingguan email (Roadmap #68 — sejak v1.7.0)

Cron cPanel **Senin 08:00**:

```
0 8 * * 1  php /home/<user>/sagara/tools/weekly_report.php >> /home/<user>/sagara/data/logs/weekly.log 2>&1
```

Isi laporan 7 hari: pesan kontak (dengan hitungan belum dibaca), produk baru,
skor SEO rata-rata, SKU habis/pre-order, konten terpopuler, 404 terbanyak
(bahan redirect), dan backup terakhir.

- Penerima default = setting `email` (Pengaturan admin); override saat manual:
  `php tools/weekly_report.php --email=alamat@tujuan.com`
- Tanpa fungsi `mail()` di hosting? Salinan HTML selalu tersimpan di
  `data/logs/weekly-last.html` + ringkasan dikirim via Telegram (jika diatur).
- Uji manual: `php tools/weekly_report.php` lalu cek `data/logs/weekly-last.json`.

## 8. Keamanan dasar

- `config.php` & `backups/` di luar webroot bila memungkinkan; `.htaccess`
  sudah menutup `data/`, `config*`, `docs`, `tools`, `scripts`, `work`.
- Rotasi token GitHub & kredensial DB tiap rilis besar.
- Cek `/admin/logs` + `/status.json` setelah setiap deploy.

## 9. Secrets env-file (Roadmap #74 — sejak v1.4.0)

Pindahkan kredensial DB keluar dari webroot supaya tak pernah ada di repo/backup web:

1. Buat file di luar webroot, mis. `/home/USER/.sagara.env` (izin `600`):
   ```
   SSK_DB_HOST=localhost
   SSK_DB_NAME=usercp_sagara
   SSK_DB_USER=usercp_admin
   SSK_DB_PASS=rahasia-kuat
   SSK_DEBUG=false
   ```
2. Di `config.php`, set `'env_file' => '/home/USER/.sagara.env'`.
3. Bootstrap memuat file itu SEBELUM koneksi DB dibuat dan meng-override
   nilai mysql di config. `SSK_DEBUG` mengoverride flag debug.

## 10. Hardening sesi & upload (v1.4.0)

- **Idle timeout admin**: default 60 menit tanpa aktivitas → sesi dimusnahkan
  (tercatat `logout-idle` di /admin/audit). Ubah via `'admin_idle_minutes' => 60`
  di `config.php` (min 5 menit).
- **Upload**: maks 5 MB per gambar; `data/uploads/.htaccess` mematikan PHP
  engine — jangan hapus file itu saat menyalin folder ke hosting.

## 11. Analitik internal (v1.4.0)

- Pageview & 404 dicatat harian di tabel `view_stats` (tanpa PII, tanpa cookie).
- Lihat di `/admin/analitik` (grafik SVG, top konten, funnel) — export CSV
  tersedia. Dashboard admin menampilkan ringkasan 7 hari.
- UA yang mengandung `SENTRA SAGARA KLIMA-CMS/` (smoke test/validator) otomatis dikecualikan
  agar data tidak terpolusi oleh cron internal.
