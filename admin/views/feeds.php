<?php // Admin: Feed Marketplace & Merchant — 4 toko dari 1 sumber data (v3.0.0)
/** @var int $rows @var string $base */ ?>
<div class="adm-head">
  <h1>🛒 Feed Marketplace &amp; Merchant</h1>
  <small class="dim">Semua feed dibuat langsung dari data produk aktif (<?= (int)$rows ?> produk) — selalu segar, tanpa sinkronisasi manual.</small>
</div>

<div class="panel">
  <p><b>Cara pakai (sekali per marketplace):</b> buka menu upload produk massal di tiap marketplace → tempel/arahkan URL feed di bawah → selesai. Perbarui harga/stok di CMS → feed ikut berubah otomatis.</p>
</div>

<?php
$feeds = [
    ['🛵 Tokopedia', '/feeds/tokopedia.tsv', 'TSV + BOM', 'Tokopedia Seller Center → Produk → Tambah Produk Massal → unduh template → unggah file feed ini. Kategori Tokopedia di kolom ke-2 sesuaikan dengan daftar kategori mereka.'],
    ['🧡 Shopee', '/feeds/shopee.csv', 'CSV + BOM', 'Shopee Seller Centre → Mass Upload → gunakan file ini sebagai sumber data / integrasi API pihak ketiga.'],
    ['🤎 Lazada', '/feeds/lazada.csv', 'CSV + BOM', 'Lazada Seller Center → Produk → Mass Upload / Import. Format kolom generik — sesuaikan mapping di Seller Center.'],
    ['🛒 Google Merchant Center', '/feeds/google-merchant.xml', 'RSS g: XML', 'Merchant Center → Products → Feeds → Scheduled fetch → isi URL ini (Google mengambil otomatis harian). Aktivasi butuh akun Merchant Center gratis.'],
];
foreach ($feeds as [$nama, $path, $fmt, $cara]):
    $url = e($base . $path);
    ?>
  <div class="panel">
    <h2 style="margin:0 0 4px"><?= $nama ?> <span class="pill"><?= $fmt ?></span></h2>
    <p class="dim" style="margin:0"><?= e($cara) ?></p>
    <p style="margin:8px 0 0"><code style="word-break:break-all;background:#eef2f7;padding:4px 8px;border-radius:6px;display:inline-block"><?= $url ?></code>
      <a class="btn btn-ghost btn-sm" href="<?= $url ?>" target="_blank">Buka</a></p>
  </div>
<?php endforeach; ?>

<div class="panel">
  <h2>⏰ Auto-check harian (step 78)</h2>
  <p class="dim">cron/feeds.php menguji keempat feed tiap hari (HTTP 200 + jumlah item) dan menotifikasi Telegram/email bila ada yang rusak. Pasang di cPanel:</p>
  <p><code>45 6 * * * php /home/USER/public_html/cron/feeds.php</code></p>
</div>
