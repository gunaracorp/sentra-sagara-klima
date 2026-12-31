<?php /** Transfer stok antar gudang + mutasi masuk/keluar (Roadmap #95 lanjutan)
 * Variabel: $branches, $moves */ ?>
<div class="panel">
    <div class="panel-head">
        <h2>🔀 Transfer & Mutasi Stok</h2>
        <a class="btn btn-ghost btn-sm" href="<?= u('/admin/gudang/mutasi') ?>">📜 Riwayat lengkap →</a>
    </div>
    <p class="muted small">Transfer memindahkan stok antar gudang (asal berkurang, tujuan bertambah).
        <strong>Masuk</strong> untuk barang datang / retur, <strong>keluar</strong> untuk pemakaian internal / rusak —
        semuanya tercatat di riwayat mutasi dengan nama operator.</p>

    <form method="post" action="<?= u('/admin/gudang/transfer') ?>" class="a-form">
        <?= csrf_field() ?>
        <div class="form-grid" style="grid-template-columns:repeat(auto-fit,minmax(200px,1fr))">
            <label style="grid-column:1/-1">SKU produk *<input type="text" name="sku" list="trSkuList" required placeholder="Ketik SKU — saran muncul otomatis"></label>
            <label>Jenis mutasi
                <select name="kind" id="trKind">
                    <option value="transfer">🔀 Transfer antar gudang</option>
                    <option value="masuk">📥 Masuk (barang datang/retur)</option>
                    <option value="keluar">📤 Keluar (pemakaian/rusak)</option>
                </select></label>
            <label>Gudang asal / lokasi *
                <select name="from_branch" required>
                    <?php foreach ($branches as $br): ?>
                    <option value="<?= (int)$br['id'] ?>"><?= e($br['name']) ?> (<?= e($br['code']) ?>)</option>
                    <?php endforeach; ?>
                </select></label>
            <label id="trToWrap">Gudang tujuan *
                <select name="to_branch">
                    <?php foreach ($branches as $br): ?>
                    <option value="<?= (int)$br['id'] ?>"><?= e($br['name']) ?> (<?= e($br['code']) ?>)</option>
                    <?php endforeach; ?>
                </select></label>
            <label>Jumlah (unit) *<input type="number" name="qty" min="1" max="999999" required></label>
            <label style="grid-column:1/-1">Catatan (opsional)<input type="text" name="note" maxlength="255" placeholder="Contoh: kirim order #INV-1234 / barang datang PO-88"></label>
        </div>
        <datalist id="trSkuList">
            <?php try { $trSkus = db()->query('SELECT sku, name_id FROM products WHERE published = 1 AND sku != "" ORDER BY sku LIMIT 2000')->fetchAll();
                foreach ($trSkus as $ts2): ?><option value="<?= e((string)$ts2['sku']) ?>"><?= e((string)$ts2['name_id']) ?></option><?php endforeach;
            } catch (Throwable) {} ?>
        </datalist>
        <div class="form-actions" style="margin-top:10px">
            <button class="btn btn-glow btn-sm" type="submit">💾 Catat Mutasi</button>
        </div>
    </form>
</div>

<div class="panel" style="margin-top:14px">
    <h2>🕘 Mutasi Terbaru (10)</h2>
    <?php if ($moves): ?>
    <div class="a-scroll">
        <table class="a-table">
            <thead><tr><th>Waktu</th><th>Produk</th><th>Jenis</th><th>Alur</th><th>Qty</th><th>Oleh</th><th>Catatan</th></tr></thead>
            <tbody>
            <?php foreach ($moves as $mv): ?>
            <tr>
                <td><small><?= e(date('d M H:i', strtotime((string)$mv['created_at']))) ?></small></td>
                <td><strong><?= e((string)$mv['sku']) ?></strong> <small class="muted"><?= e(excerpt_of((string)$mv['p_name'], 30)) ?></small></td>
                <td><?php $kindIco = ['transfer' => '🔀', 'masuk' => '📥', 'keluar' => '📤'][$mv['kind']] ?? '•'; ?><?= $kindIco ?> <?= e($mv['kind']) ?></td>
                <td>
                    <?php if ($mv['kind'] === 'transfer'): ?><?= e((string)$mv['from_name']) ?> → <?= e((string)$mv['to_name']) ?>
                    <?php elseif ($mv['kind'] === 'masuk'): ?>📥 ke <?= e((string)$mv['to_name']) ?>
                    <?php else: ?>📤 dari <?= e((string)$mv['from_name']) ?><?php endif; ?>
                </td>
                <td><strong><?= (int)$mv['qty'] ?></strong></td>
                <td><small><?= e((string)$mv['created_by']) ?></small></td>
                <td><small class="muted"><?= e(excerpt_of((string)($mv['note'] ?? ''), 40)) ?></small></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php else: ?>
    <p class="muted">Belum ada mutasi tercatat.</p>
    <?php endif; ?>
</div>
<script>
/* Gudang tujuan disembunyikan utk mutasi masuk/keluar — hanya transfer yang butuh */
const trKind = document.getElementById('trKind');
const trToWrap = document.getElementById('trToWrap');
function trSync() { trToWrap.style.display = trKind.value === 'transfer' ? '' : 'none'; }
trKind.addEventListener('change', trSync);
trSync();
</script>
