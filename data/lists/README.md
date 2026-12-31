# Master List Kompresor — data/lists

Hasil katalogisasi kompresor AC **≥ Rp 5 juta** (30-12-2026). Dibuat dari `data/seed/products.json` + backup SQLite repo ini. **v3.0 (30-12-2026): 20.096 SKU.**

## File

| File | Isi |
|---|---|
| `Kompresor_NUSA_Master_List.xlsx` | **v1.0** — 1.118 baris data repo aktual: 502 kompresor ≥Rp 5jt (termahal→termurah), 89 SKU sudah upload (baris KUNING), 527 file galeri di repo yang belum di-wire ke katalog, statistik 40 merek |
| `Kompresor_NUSA_10K_SuperMeta.xlsx` | **v2.0** — 10.052 SKU dengan 30 kolom metadata (negara, GWP, kelas ASHRAE, tegangan, opsi, umur, harga/HP). F1 = 502 harga repo aktual; F2/F3/F4 = 9.550 estimasi seri dunia (scroll, semi-hermetik, screw, sentrifugal, rotary, EV) dikalibrasi kurva harga repo ±15% |
| `Kompresor_NUSA_20K_SuperMeta.xlsx` | **v3.0** — 20.096 SKU, 6 sheet (F1 Repo Aktual 502 SKU ready · F2 Scroll & Semi Piston · F3 Screw & Sentrifugal · F4 Rotary & Otomotif EV · F5 AC Gedung Chiller · F6 VRF & Rooftop), 30 kolom metadata |
| `seed/import/produk-20k-import.csv` | **CSV siap-import** dari workbook 20K — format persis `/admin/produk/import` v1.11.0 (20.096 baris, slug unik, 49 merek ter-map, specs JSON). Import sekali jalan lewat Admin → Produk → Import (mode *Replace*). Merek baru (Sabroe, Mayekawa MYCOM, Daikin Applied, Danfoss Turbocor, Frick, Dunham-Bush, Vilter, Fusheng, J&E Hall, Kobelco, GEA Bock) sudah ditambahkan ke `data/seed/brands.json` — jalankan reseed sekali agar merek masuk DB sebelum import |
| `kompresor_dataset.json` | Dataset v1 (katalog + orphan galeri) |
| `kompresor10k.json` | Dataset v2 — sumber workbook 10K (F1–F4 + kurva harga ter-fit) |

## Skrip generator (di `scripts/`)
- `extract_kompresor.py` — ekstrak katalog & status gambar dari repo
- `build_kompresor_workbook.py` — build workbook v1
- `gen_kompresor10k.py` — generate dataset 10K (kurva harga log-log per tipe, difit dari 463 titik harga aktual repo)
- `build_kompresor10k_workbook.py` — build workbook v2

> Catatan: skrip memakai path sandbox sesi pembuatan (`/tmp/komprenusa`, `data/`) — sesuaikan path saat dijalankan ulang. Baris KUNING di workbook = SKU yang gambarnya sudah ter-upload ke repo (standar 3 foto/SKU, lihat `docs/PANDUAN-IMAGE-AUTOPILOT.md`).

## Jujur soal harga
- Kolom sumber **REPO-AKTUAL** (F1) = harga katalog situs hari itu — dapat berubah.
- **SERI-ESTIMASI** (F2–F4) = estimasi pakar (±15%) untuk perencanaan belanja; WAJIB verifikasi datasheet & konfirmasi WA sebelum transaksi.
