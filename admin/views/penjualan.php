<?php
/** Penjualan — daftar dokumen: Surat Penawaran, Invoice, Faktur Jalan.
 *  PDF di-stream hanya untuk admin; nomor WA pelanggan → 1-klik kirim teks. */
$fjenis  = $fjenis ?? '';
$fstatus = $fstatus ?? '';
$docs    = $docs ?? [];
$badge = fn(string $j) => ['penawaran' => '🧾 Penawaran', 'invoice' => '💰 Invoice', 'faktur' => '🚚 Faktur Jalan'][$j] ?? $j;
?>
<h1 style="margin:0 0 4px">💰 Penjualan</h1>
<p class="muted" style="margin-top:0">Surat Penawaran, Invoice, dan Faktur Jalan siap-cetak PDF untuk tim sales — dokumen per-pelanggan, bukan halaman publik (harga tetap tidak ditampilkan di website).</p>

<form method="get" action="<?= u('/admin/penjualan') ?>" class="a-form" style="display:flex;gap:10px;flex-wrap:wrap;align-items:end;margin-bottom:10px">
    <label>Jenis
        <select name="jenis">
            <option value="">Semua</option>
            <option value="penawaran" <?= $fjenis === 'penawaran' ? 'selected' : '' ?>>Penawaran</option>
            <option value="invoice" <?= $fjenis === 'invoice' ? 'selected' : '' ?>>Invoice</option>
            <option value="faktur" <?= $fjenis === 'faktur' ? 'selected' : '' ?>>Faktur Jalan</option>
        </select>
    </label>
    <label>Status
        <select name="status">
            <option value="">Semua</option>
            <?php foreach (['draft', 'terkirim', 'disepakati', 'batal', 'terbit', 'lunas', 'dikirim'] as $s): ?>
            <option value="<?= $s ?>" <?= $fstatus === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option>
            <?php endforeach; ?>
        </select>
    </label>
    <button class="btn" type="submit">Filter</button>
    <a class="btn btn-glow" href="<?= u('/admin/penjualan/baru') ?>" style="margin-left:auto">➕ Dokumen Baru</a>
</form>

<div class="panel">
    <?php if (!$docs): ?>
    <p class="muted">Belum ada dokumen. Mulai dari <a href="<?= u('/admin/penjualan/baru?jenis=penawaran') ?>">Surat Penawaran</a>.</p>
    <?php else: ?>
    <table class="a-table">
        <tr><th>Nomor</th><th>Jenis</th><th>Tanggal</th><th>Pelanggan</th><th>Nilai</th><th>Status</th><th style="width:150px">Aksi</th></tr>
        <?php foreach ($docs as $d): ?>
        <?php
        $items = doc_items($d);
        $total = doc_total($items);
        $ph    = preg_replace('/\D/', '', (string)$d['customer_phone']);
        if (str_starts_with($ph, '0')) {
            $ph = '62' . substr($ph, 1);
        }
        $lbl = $d['jenis'] === 'invoice' ? 'Invoice' : ($d['jenis'] === 'faktur' ? 'Surat Jalan' : 'Surat Penawaran');
        $waTxt = rawurlencode("Halo {$d['customer']}, kami dari PT Sentra Indoklima. Berikut {$lbl} {$d['nomor']} ({$d['tanggal']}) sebesar " . ($total !== null ? rupiah($total) : 'penawaran final menyusul') . ". Berkas PDF siap kami kirim. Terima kasih 🙏");
        ?>
        <tr>
            <td><code><?= e((string)$d['nomor']) ?></code></td>
            <td><?= $badge((string)$d['jenis']) ?></td>
            <td><?= e((string)$d['tanggal']) ?></td>
            <td><?= e(mb_strimwidth((string)$d['customer'], 0, 28, '…')) ?></td>
            <td><?= $total !== null ? '<b>' . e(rupiah($total)) . '</b>' : '<span class="muted">—</span>' ?></td>
            <td>
                <form method="post" action="<?= u('/admin/penjualan/status') ?>" style="display:flex;gap:6px"><?= csrf_field() ?>
                    <input type="hidden" name="id" value="<?= (int)$d['id'] ?>">
                    <select name="status" class="sm">
                        <?php foreach (['draft', 'terkirim', 'disepakati', 'batal', 'terbit', 'lunas', 'dikirim'] as $s): ?>
                        <option value="<?= $s ?>" <?= $d['status'] === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <button class="btn btn-sm" type="submit">✓</button>
                </form>
            </td>
            <td style="white-space:nowrap">
                <a class="btn btn-sm" href="<?= u('/admin/penjualan/pdf/' . (int)$d['id']) ?>" target="_blank" title="Buka PDF">📄</a>
                <a class="btn btn-sm" href="<?= u('/admin/penjualan/edit/' . (int)$d['id']) ?>" title="Edit">✏️</a>
                <?php if ($ph !== ''): ?>
                <a class="btn btn-sm" href="https://wa.me/<?= e($ph) ?>?text=<?= $waTxt ?>" target="_blank" title="Kirim teks WA">💬</a>
                <?php endif; ?>
                <form method="post" action="<?= u('/admin/penjualan/hapus/' . (int)$d['id']) ?>" class="a-confirm" style="display:inline"><?= csrf_field() ?>
                    <button class="btn btn-sm" type="submit" title="Hapus">🗑</button>
                </form>
            </td>
        </tr>
        <?php endforeach; ?>
    </table>
    <?php endif; ?>
</div>
