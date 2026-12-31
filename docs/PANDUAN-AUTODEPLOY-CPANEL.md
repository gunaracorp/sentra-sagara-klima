# PANDUAN AUTODEPLOY — GitHub → cPanel (SENTRA SAGARA KLIMA CMS)

> Status repo: **pull deployment** (di-clone dari GitHub di cPanel).
> Setelah `.cpanel.yml` ada di repo, mesin deploy cPanel siap bekerja —
> tinggal memilih cara pemicunya (3 tier di bawah, saling melengkapi).

---

## Tier 0 — Aktivasi pertama (WAJIB, sekali saja, ± 1 menit)

Deploy butuh file `.cpanel.yml` sudah ada di repo **di dalam cPanel**.
File ini baru ditambahkan ke GitHub, jadi:

1. cPanel → **Git Version Control** → repo kamu → **Manage**.
2. Tab **Pull or Deploy** → klik **Update from Remote** (menarik commit terbaru dari GitHub).
3. Klik **Deploy HEAD Commit** → pesan sukses = CMS ter-copy ke `public_html`.

**Verifikasi:** File Manager → `public_html/.last-deploy.txt` berisi catatan
`SENTRA SAGARA KLIMA deploy ... | commit xxxx`. Setelah ini, Tier 1/2 bisa jalan.

> Catatan aman: deploy **tidak pernah** menyentuh `config.php`, database
> SQLite, `data/uploads/`, dan `data/logs/` — instalasi produksi kamu tetap utuh.

## Tier 1 — Deploy manual (tombol hijau)

Setiap kali ingin deploy langsung tanpa menunggu: **Update from Remote** → **Deploy HEAD Commit**. Selesai.

## Tier 2 — Autodeploy berkala (cron, ± 2 menit setup)

cPanel → **Cron Jobs** → Add New Cron Job → pilih *Once Per 15 Minutes* →
Command (ganti sesuai **Repository Path** yang tertera di Git Version Control):

```
/bin/bash /home/USER/repositories/komprenusa/.cpanel/autopull.sh
```

Cara kerja: tiap 15 menit cek GitHub → ada commit baru → tarik + deploy otomatis;
sudah sinkron → skip. Email notifikasi cron bisa diaktifkan di halaman yang sama.

## Tier 3 — Autodeploy INSTAN (GitHub Actions, ± 3 menit setup)

Setiap push ke `main` langsung memicu deploy tanpa menunggu cron.
File workflow sudah ada: `.github/workflows/cpanel-deploy.yml`.
Isi 4 secret di GitHub repo → **Settings → Secrets and variables → Actions → New repository secret**:

| Secret | Isi | Contoh |
|---|---|---|
| `CPANEL_HOST` | Domain hosting (port cPanel 2083 aktif) | `sagaraklima.web.id` |
| `CPANEL_USER` | Username login cPanel | `gunara` |
| `CPANEL_TOKEN` | cPanel → **Security → Manage API Tokens** → Create (simpan token!) | `PSH1XK...` |
| `CPANEL_REPO_ROOT` | Repository Path lengkap dari Git Version Control | `/home/USER/repositories/komprenusa` |

Jika port cPanel bukan 2083, sesuaikan angka port di workflow file.
Secret belum diisi? Workflow **skip dengan aman** — tidak error, cron Tier 2 tetap jalan.
Uji manual: tab **Actions** → pilih *cPanel Autodeploy* → **Run workflow**.

> **⚠️ Catatan riil (2026-12-24):** di hosting aktif, **WAF anti-bot** (halaman
> *"One moment, please..."*) menantang semua request dari luar — termasuk call
> UAPI `:2083` dari runner GitHub — sehingga job *cPanel Autodeploy* bisa merah
> dengan pesan *"cPanel menolak trigger deploy"*. **Ini bukan kegagalan deploy:**
> cron **Tier 2 (`autopull.sh`)** berjalan DI DALAM server (tidak kena WAF) dan
> terbukti men-deploy tiap push ≤ 15 menit (dipastikan lewat `/status.json` yang
> menunjukkan versi terbaru + PHP 8.2 live). Workflow kini `continue-on-error`
> dengan pesan jelas; yang diandalkan adalah Tier 2.

---

---

## Rollback 1-klik (BARU v1.8.0 — Roadmap #73)

Mulai v1.8.0, **setiap deploy otomatis mengarsipkan** isi `public_html` yang sedang aktif ke
`~/sagara-releases/<YYYYMMDD-HHMMSS>/` (retensi 5 rilis terakhir). `config.php`, database,
`data/uploads/`, `data/logs/` dan `data/backup/` **tidak pernah ikut diarsip/dipulihkan** —
instalasi produksi selalu utuh.

Kembali ke rilis sebelumnya — satu perintah di Terminal cPanel:

```bash
/bin/bash ~/repositories/komprenusa/.cpanel/rollback.sh          # daftar arsip, pilih nomor
/bin/bash ~/repositories/komprenusa/.cpanel/rollback.sh --ya     # langsung restore TERBARU
/bin/bash ~/repositories/komprenusa/.cpanel/rollback.sh 20261218-101500   # restore rilis spesifik
```

Yang terjadi saat rollback:
1. Keadaan `public_html` **saat ini** disimpan dulu sebagai arsip `…-pre-rollback` (bisa maju lagi nanti).
2. Isi arsip terpilih disalin balik ke `public_html` (tanpa menyentuh config & data).
3. Penanda `public_html/.last-rollback.txt` dibuat.
4. **Uji sehat**: buka `https://domain-anda/status.json` — pastikan `"database":"ok"`.
5. Selesai rollback, klik **Update from Remote** tanpa *Deploy* jika tidak ingin GitHub menimpa lagi (cron Tier 2 bisa menimpa kembali — matikan sementara bila perlu investigasi).

## Staging environment (BARU v1.9.0 — Roadmap #72)

Mulai v1.9.0, `deploy.sh` **v3** punya 3 mode baru — produksi (default) tidak berubah perilaku:

```bash
cd ~/repositories/komprenusa/.cpanel

# 1) Deploy dari branch tertentu (mis. uji fitur sebelum masuk main)
./deploy.sh --branch staging

# 2) Deploy ke folder lain
./deploy.sh --dest ~/preview

# 3) MODE STAGING LENGKAP — rekomendasi
./deploy.sh --staging
```

Apa yang dilakukan `--staging`:
1. Destinasi otomatis `~/staging` (tidak pernah menyentuh `public_html`, rollback produksi tidak tersentuh).
2. Blok `SENTRA SAGARA KLIMA-STAGING-NOINDEX` di-ensure di `.htaccess` staging → **seluruh halaman staging `noindex`** di level server.
3. Bila `~/config-staging.php` ada (di luar repo, buatan Anda), disalin menjadi `config.php` staging → **DB terpisah dari produksi**.
4. Lalu arahkan subdomain staging (mis. `staging.sagaraklima.web.id`) ke folder `~/staging` dari cPanel → Subdomains / Domain.

**Langkah sekali saja — buat config staging:**
1. Duplikat `config.php` produksi → simpan sebagai `~/config-staging.php` (di luar webroot, tidak masuk git).
2. Di file itu: isi kredensial **database staging** (buat DB baru di cPanel → MySQL Databases) dan tambahkan `'app_env' => 'staging',`.

Efek `app_env = staging` di sisi aplikasi (lapis kedua, tanpa bergantung .htaccess):
- Header `X-Robots-Tag: noindex, nofollow` di semua respons.
- Meta robots `noindex, nofollow` di seluruh halaman.
- Banner merah **🧪 STAGING** di panel admin — anti tertukar dengan produksi.

Uji: buka `https://staging.domain-anda/status.json` → `"version":"1.9.0"`, dan periksa header `X-Robots-Tag` via DevTools → Network.

---

## Lampiran — apa saja yang di-deploy & dilindungi

- **Di-deploy**: `index.php`, `install.php`, `.htaccess`, `app/`, `admin/`, `assets/`, `data/` (termasuk `data/seed/` untuk installer), `lang/`, `views/`, `router.php` (mode cp-fallback tanpa rsync juga menyertakan `views/` + `router.php` sejak v1.9.1).
- **Dilindungi (tidak pernah ditimpa/hapus)**: `config.php`, `data/sagara.sqlite*`, `data/uploads/`, `data/logs/`, `data/backup/`, `.git/`.
- **Tidak di-deploy** (tidak relevan/berisiko di produksi): `docs/`, `.github/`, `.cpanel/`, `backups/` (backup DB tetap di repo, tidak ikut ke webroot).
- **Tanda deploy sukses**: file tersembunyi `public_html/.last-deploy.txt`.

## Lampiran — troubleshooting

| Gejala | Penyebab umum | Solusi |
|---|---|---|
| Tombol Deploy tidak muncul | `.cpanel.yml` belum ada di clone cPanel | Jalankan Tier 0 langkah 2 dulu |
| Deploy gagal `rsync` tidak ada | Hosting tanpa rsync | Otomatis pindah ke mode `cp-fallback` (lihat log deploy di cPanel) |
| Halaman error 500 setelah deploy | `config.php` belum ada (CMS belum di-install) | Buka `install.php` dulu, atau pakai mode SQLite |
| Cron tidak jalan | Path salah / Repository Path berubah | Salin ulang Repository Path dari Git Version Control |
| Actions gagal `cPanel menolak trigger` | Token expired / Repo Root salah / port bukan 2083 | Buat token baru, cek Repository Path & port |

### Produk tidak muncul / 0 produk setelah deploy

Produk **bukan file** — produk adalah baris di database MySQL. File yang di-upload/deploy
hanyalah "mesinnya"; isi 739 produk disemai ke database oleh **`install.php`** (installer web)
dari `data/seed/products.json`. Website hidup tapi 0 produk = installer belum sukses dijalankan
di hosting, atau file seed hilang saat upload manual lama.

Diagnosa via Terminal cPanel/SSH (sejak v1.16.1 alat ini CLI-only — akses HTTP ditolak `.htaccess`):

```
php cek-sagara.php
php cek-sagara.php --reseed --yes
```

| Hasil di layar cek-sagara | Arti | Solusi |
|---|---|---|
| Koneksi DB gagal / Access denied | `config.php` salah kredensial | Perbaiki `config.php` via File Manager (user/pass MySQL cPanel) |
| File seed `HILANG ❌` | Folder `data/seed/` tidak lengkap di public_html | Deploy ulang lewat Git (repo berisi 9 file seed) |
| `0 produk di database` | DB kosong / seeding gagal | `php cek-sagara.php --reseed --yes` (aman, tanpa duplikat) |
| Semua ✅ tapi homepage kosong | Cache/URL base salah | Hard-refresh (Ctrl+Shift+R); cek `base_url` di `config.php` |

Kedua skrip (`cek-sagara.php`, `fix-sagara.php`) tidak bisa dibuka lewat browser dan tidak menyimpan kunci apa pun, jadi tidak wajib dihapus dari hosting — boleh dihapus via File Manager bila diinginkan. Rincian keamanan: `docs/SECURITY.md`.
