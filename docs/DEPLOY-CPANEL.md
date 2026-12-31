# 🚢 DEPLOY SHARED HOSTING cPanel — SENTRA SAGARA KLIMA CMS

> Ringkasan operasional 15 menit. Penjelasan tiap langkah + troubleshooting: lihat [TUTORIAL-LENGKAP.md](TUTORIAL-LENGKAP.md).

## Checklist Cepat

```txt
□ 1. Buat database   : cPanel → MySQL® Databases → DB + user + ALL PRIVILEGES
□ 2. Upload          : File Manager → public_html → upload ZIP → Extract
□ 3. Installer       : buka https://domainanda.com/install.php → 4 langkah
□ 4. Verifikasi      : situs tampil, /admin bisa login, /sitemap.xml ada
□ 5. SSL             : cPanel → SSL/TLS Status → Run AutoSSL → aktifkan Force HTTPS di .htaccess
□ 6. GSC + GA4       : submit sitemap, tempel GA4 ID di Pengaturan
□ 7. Isi data asli   : edit harga/stok produk, cek nomor WA di Pengaturan
□ 8. Backup pertama  : Admin → Backup → Export SQL
```

## Persyaratan Server

| Item | Minimum | Cek di |
|---|---|---|
| PHP | **8.2** — standar yang diuji & disarankan (installer menolak < 8.0) | cPanel → Select PHP Version |
| Ekstensi | `pdo_mysql`, `mbstring`, `gd` | sama |
| MySQL / MariaDB | 5.7+ / 10.3+ (charset `utf8mb4`) | MySQL® Databases |
| Disk | ~64 MB (1.058 gambar WebP + kode) | — |
| Writable | folder `data/` (chmod 755) | File Manager |

## Struktur Akhir di public_html

```txt
public_html/
├── index.php · install.php · router.php · config.php (hasil installer)
├── .htaccess
├── app/ · lang/ · views/ · admin/ · assets/ · docs/
└── data/            ← writable (uploads, logs, backup) — diblok dari web
```

## Setelah Go-Live

1. **Hapus** instalasi percobaan: produk contoh boleh dipertahankan sebagai contoh tampilan, tapi edit harga/stok nyata lewat Admin → Produk (atau hapus + import data asli).
2. **Ganti password admin** default Anda bila lemah — Admin → Pengguna.
3. **Redirect situs lama** (jika ada): Admin → Redirect → aturan 301 per URL lama → URL baru.
4. **Monitoring**: cPanel → Metrics → Awstats untuk traffic awal; GA4 untuk detail.
