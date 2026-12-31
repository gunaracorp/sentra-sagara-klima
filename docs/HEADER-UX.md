# SENTRA SAGARA KLIMA Signature Header — UX & Implementation Notes

## Tujuan

Header storefront harus ringkas, mudah dipindai, dan nyaman digunakan pada desktop, tablet, maupun ponsel. Navigasi mengelompokkan jalur katalog dan informasi tanpa menumpuk terlalu banyak tombol pada bar utama.

## Struktur desktop

1. Utility rail navy: tagline brand dan pintasan Area Kirim.
2. Bar utama: logo resmi, Beranda, mega-menu Katalog, Artikel, menu Informasi dinamis, dan Kontak.
3. Aksi kanan: pencarian katalog, keranjang, serta pemilih bahasa ID/EN/ZH.

Ikon favorit/love dan tombol WhatsApp tidak ditampilkan di area header. Fitur favorit pada kartu produk dan tombol WhatsApp di bagian konten situs tetap berfungsi.

Mega-menu Katalog menyediakan:
- Semua Produk — `/produk`
- Kategori — `/kategori`
- Merek — `/merek`
- Paket Bundling — `/bundling`
- Area Kirim — `/area-layanan`

## Tablet dan mobile

Di bawah 1280px navigasi desktop berubah menjadi tombol menu agar label tidak dipadatkan atau terpotong. Drawer berisi:
- Pencarian produk.
- Beranda, Artikel, dan Kontak.
- Dropdown accordion Katalog berisi Produk, Kategori, Merek, Bundling, dan Area Kirim.
- Dropdown accordion Informasi yang membaca halaman CMS dinamis.
- Keranjang dan pemilih bahasa ID/EN/ZH.

Pintasan favorit dan CTA WhatsApp tidak disediakan di header/drawer.

## Interaksi dan aksesibilitas

- Desktop memakai native `details/summary` sehingga menu bisa dibuka dengan keyboard.
- Dropdown desktop dan accordion mobile menggunakan perilaku single-open.
- Klik di luar dan Escape menutup dropdown; Escape mengembalikan fokus ke pemicu.
- Drawer mobile memakai `aria-modal` dan `aria-hidden`, fokus awal ke pencarian, focus trap dengan Tab/Shift+Tab, Escape, scrim, dan scroll lock.
- Semua link dan kontrol mempunyai focus-visible.
- Animasi dibatasi ketika `prefers-reduced-motion: reduce` aktif.
- Navigasi dasar tidak bergantung pada JavaScript; JavaScript mengelola perilaku single-open, penutupan, dan drawer.

## Kompatibilitas fitur

ID hook berikut dipertahankan karena dipakai oleh JavaScript storefront:
- Search autocomplete: `#dq`, `#suggest`
- Cart count: `#cartBadge`
- Mobile drawer: `#burger`, `#mobileNav`, `#navScrim`
- Sticky header: `#siteHeader`

Semua link mempertahankan helper URL, terjemahan, dan daftar halaman dinamis dari CMS. Fitur favorit produk dan CTA WhatsApp di konten halaman tidak termasuk dalam penghapusan ini.

## Breakpoints

- Desktop: mulai 1280px.
- Tablet: 981–1279px, nav desktop diganti drawer.
- Mobile: sampai 980px, pencarian dan quick actions berpindah ke drawer.
- Small mobile: sampai 420px, ukuran logo dan target kontrol disesuaikan.
- Drawer membatasi tinggi berdasarkan viewport dinamis dan menghormati safe-area bawah.

## QA sebelum/selepas rilis

- PHP lint seluruh repo.
- `node --check` source dan dist JavaScript.
- JSON validation dan CI regression checks.
- Pastikan header tidak mengandung tombol favorit maupun WhatsApp.
- Browser E2E pada lebar 1440, 1366, 1280, 1180, 1024, 820, 768, 390, dan 360px.
- Uji dropdown keyboard, klik luar, Escape, drawer focus trap, link close, scroll lock, language switch, autocomplete, dan cart badge.
- Pastikan screenshot desktop, tablet, mobile, drawer terbuka, dan state scrolled.
- Uji staging/live setelah deployment; jangan menyamakan lint CI dengan verifikasi tampilan visual.
