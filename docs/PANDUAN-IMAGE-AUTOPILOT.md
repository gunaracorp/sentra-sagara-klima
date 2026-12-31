# 🖼️ PANDUAN IMAGE AUTOPILOT — SENTRA SAGARA KLIMA CMS

**Prinsip: GitHub (`gunaracorp/komprenusa`) adalah penyimpanan master semua gambar produk. Hosting cukup menarik dari repo — upload gambar = commit ke repo ini.**

---

## 1. Standar visual: 1 SKU = 3 Foto

| Slot | File | Fungsi |
|---|---|---|
| 01 | `<sku>-<slug>-01-utama.webp` | Hero katalog — produk utuh, banner nama + merek |
| 02 | `<sku>-<slug>-02-detail.webp` | Detail fisik — label, terminal, sambungan |
| 03 | `<sku>-<slug>-03-samping.webp` | Samping/aplikasi — chip spesifikasi (tipe, refrigeran, tegangan) |

- Lokasi: `assets/img/products/<kategori>/` (contoh: `assets/img/products/kompresor/`)
- Semua huruf kecil, pemisah tanda hubung, tanpa spasi/karakter khusus (standar §8 OMNIMASTER).
- Ukuran 800×800 WebP (rasio 1:1, konsisten katalog).
- Saat ini seluruh 453 gambar = **ilustrasi studio** (render + badge SENTRA SAGARA KLIMA) dan **dilabeli "ilustrasi produk"** — jujur bagi pembeli; foto asli unit mengikuti begitu tersedia.

## 2. Cara mengganti ilustrasi dengan FOTO ASLI (dianjurkan, Prioritas 1)

1. Foto unit asli Anda (HP/kamera) → salin ke folder kategori dengan **nama yang sama persis** (timpa file ilustrasi).
2. Orientasi tegak, latar bersih; 3 jepretan berbeda (depan/detail/samping).
3. Jalankan ulang manifest agar log mutakhir:
   ```bash
   python3 scripts/build_product_images.py   # generator tidak menimpa foto asli yang Anda taruh manual
   ```
   > Catatan: skrip menimpa hasil generator. Jika sudah memasang foto asli, backup dulu atau jalankan generator hanya untuk SKU tertentu.
4. Commit + push → hosting (installer/kron pull) otomatis memakai foto baru. Tidak perlu ubah `products.json` — path sudah ter-wiring.

## 3. Hak penggunaan (wajib)

- Foto asli milik sendiri = Prioritas 1 (paling aman).
- Foto produsen (Copeland, Danfoss, GMCC, Bitzer…) = wajib izin tertulis sebelum dipublikasikan; catat di `KOMPRESOR-NUSA-ASSETS/MANIFEST/license_log.csv`.
- Dilarang memakai foto penjual lain dari marketplace tanpa izin.

## 4. Arsitektur alur

```
Sagara Klima (foto HP) ──► repo GitHub assets/img/products/<kategori>/
        │                              │
        ▼                              ▼
scripts/build_product_images.py   hosting sagaraklima.web.id (installer CMS / git pull)
        │                              ▲
        ▼                              │
data/seed/products.json (images 3 slot) + product-images-manifest.csv
```

- **DAM lokal**: `download/KOMPRESOR-NUSA-ASSETS/` (ORIGINALS-BACKUP, MANIFEST, LICENSE-RECORDS) — salinan kerja & log hak.
- **Manifest**: `data/seed/product-images-manifest.csv` (SKU, nama, kategori, 3 file, base, jenis, status, waktu).

## 5. Audit cepat

```bash
find assets/img/products -name "*-0[123]-*.webp" | wc -l   # harus 453 (151×3)
python3 -c "import json;d=json.load(open('data/seed/products.json'));print(sum(1 for p in d if len(p['images'])==3),'/ 151 SKU ber-galeri 3')"
```

## 6. Domain

`sagaraklima.web.id` masih parkir DNSCloud (origin belum diset). Setelah hosting siap: ikuti `docs/DEPLOY-CPANEL.md`, jalankan installer web 4 langkah → seed otomatis memuat 151 produk + 453 gambar ini.
