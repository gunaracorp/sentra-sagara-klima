# Keamanan Operasional SENTRA SAGARA KLIMA

## Pemberitahuan penting: skrip pemeliharaan lama

Versi lama `cek-sagara.php` dan `fix-sagara.php` pernah menggunakan satu kunci bersama yang tertanam di source code dan dipublikasikan pada repositori. Skrip perbaikan izin lama juga memiliki mode `purge` berbasis HTTP yang dapat menghapus direktori aplikasi dan data. Jangan gunakan salinan lama tersebut.

### Tindakan segera pada hosting yang pernah memasang skrip lama

1. Hapus salinan lama `fix-sagara.php` dan `cek-sagara.php` dari `public_html`/webroot. Jangan membuka URL keduanya.
2. Periksa access log cPanel untuk permintaan ke kedua nama file tersebut, terutama request yang membawa parameter pemeliharaan atau penghapusan.
3. Buat backup file dan database sebelum mengubah konfigurasi.
4. Sebagai tindakan pencegahan, rotasi password user MySQL dan password akun admin CMS; periksa pengguna, file, konfigurasi, log, dan backup yang tidak dikenal.
5. Revoke token GitHub atau credential lain yang pernah ditempel ke chat, issue, log, atau commit; buat credential baru melalui pengelola rahasia resmi.

### Perilaku aman pada versi yang diperbaiki

- `cek-sagara.php` hanya berjalan melalui PHP CLI. Pemeriksaan database, file seed, log, pencarian produk, dan seeding ulang tidak tersedia melalui HTTP.
- `fix-sagara.php` hanya berjalan melalui PHP CLI dan hanya menyinkronkan izin folder/file. Tidak ada mode purge, penghapusan, atau self-delete.
- `.htaccess` menolak akses HTTP langsung ke kedua skrip sebagai lapisan pertahanan tambahan.
- CI memeriksa bahwa skrip tetap CLI-only dan tidak membaca parameter HTTP.
- Jangan pernah menaruh PAT, password, API key, session cookie, atau file service-account di source code, dokumentasi publik, atau percakapan. Gunakan secret manager atau file konfigurasi di luar webroot.

### Cara menjalankan alat lokal

Dari direktori instalasi, melalui Terminal cPanel/SSH:

```bash
php cek-sagara.php
php cek-sagara.php --search="SKU-ATAU-NAMA"
php fix-sagara.php --yes
```

Seeding ulang mengubah database dan membutuhkan backup terlebih dahulu:

```bash
php cek-sagara.php --reseed --yes
```

### Batasan dan pelaporan

Dokumen ini bukan klaim bahwa semua kemungkinan kerentanan telah ditemukan. Lakukan audit berkala terhadap autentikasi, otorisasi, CSRF, upload, dependensi, backup/restore, konfigurasi hosting, dan access log. Catat setiap temuan dengan tingkat keparahan, bukti, dampak, perbaikan, dan hasil uji.
