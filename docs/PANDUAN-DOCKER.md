# 🐳 Panduan Docker — Lingkungan Dev SENTRA SAGARA KLIMA (Roadmap #76)

> Satu perintah untuk punya lingkungan dev lengkap: **PHP 8.2 + Apache + mod_rewrite**, **MySQL 8**, dan **phpMyAdmin** — tanpa menginstall apa pun langsung ke komputer Anda.

## Prasyarat

- Docker Desktop (Windows/macOS) atau Docker Engine + Compose plugin (Linux).
- Port kosong: **8080** (web) dan **8081** (phpMyAdmin).

## Menjalankan

```bash
cd komprenusa
docker compose up -d --build
```

| Layanan | URL / akses | Keterangan |
|---|---|---|
| CMS | http://localhost:8080 | installer tampil saat `config.php` belum ada |
| phpMyAdmin | http://localhost:8081 | user `sagara` / password `sagara_dev` |
| MySQL | `localhost:3306` | db `sagara`, root password `sagara_root` |

## Installer pertama kali

1. Buka http://localhost:8080 → wizard installer tampil (PHP 8.2 lolos syarat).
2. Isi koneksi MySQL: **host `db`** (nama service, bukan `localhost`!), db `sagara`, user `sagara`, password `sagara_dev`.
3. Buat akun super admin → selesai, CMS siap.

Contoh `config.php` hasil installer (atau salin manual dari `config-sample.php`):

```php
'db' => [
    'driver' => 'mysql',
    'mysql'  => [
        'host' => 'db',          // penting: nama service di docker-compose
        'port' => 3306,
        'name' => 'sagara',
        'user' => 'sagara',
        'pass' => 'sagara_dev',
        'charset' => 'utf8mb4',
    ],
],
```

## Perintah harian

```bash
docker compose up -d         # nyalakan
docker compose down          # matikan (data MySQL tersimpan di volume dbdata)
docker compose down -v       # matikan + HAPUS data (mulai dari nol)
docker compose logs -f web   # lihat log PHP/Apache
docker compose exec web bash # masuk shell kontainer
docker compose exec web php tools/smoke_test.php --base=http://localhost
```

## Catatan

- **Repo live-mount**: semua edit file langsung terlihat di kontainer — tidak perlu rebuild (kecuali `docker/Dockerfile` / `docker/php.ini` berubah → `--build`).
- **Data SQLite mode demo**: bila Anda memilih driver `sqlite`, file tersimpan di `data/sagara.sqlite` di folder repo (sudah di-gitignore).
- **Password di file ini hanya untuk dev lokal** — jangan pernah dipakai di hosting produksi; produksi tetap lewat cPanel + secrets di luar webroot (Roadmap #74).
