<?php /** Riwayat mutasi stok — filter gudang & jenis (Roadmap #95 lanjutan)
 * Variabel: $moves, $branches, $fBranch, $fKind */ ?>
<div class="panel">
    <div class="panel-head">
        <h2>📜 Riwayat Mutasi Stok <span class="muted" style="font-size:13px"><?= count($moves) ?> entri (maks 100)</span></h2>
        <a class="btn btn-glow btn-sm" href="<?= u('/admin/gudang/transfer') ?>">+ Mutasi Baru</a>
    </div>

    <form method="get" action="<?= u('/admin/gudang/mutasi') ?>" class="inline-search" style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:10px">
        <select name="branch" style="max-width:220px">
            <option value="0">Semua gudang</option>
            <?php foreach ($branches as $br): ?>
            <option value="<?= (int)$br['id'] ?>" <?= $fBranch === (int)$br['id'] ? 'selected' : '' ?>><?= e($br['name']) ?></option>
            <?php endforeach; ?>
        </select>
        <select name="kind" style="max-width:180px">
            <option value="">Semua jenis</option>
            <option value="transfer" <?= $fKind === 'transfer' ? 'selected' : '' ?>>🔀 Transfer</option>
            <option value="masuk" <?= $fKind === 'masuk' ? 'selected' : '' ?>>📥 Masuk</option>
            <option value="keluar" <?= $fKind === 'keluar' ? 'selected' : '' ?>>📤 Keluar</option>
        </select>
        <button class="btn btn-ghost btn-sm" type="submit">🔍 Filter</button>
    </form>

    <?php if ($moves): ?>
    <div class="a-scroll">
        <table class="a-table">
            <thead><tr><th>#</th><th>Waktu</th><th>Produk</th><th>Jenis</th><th>Alur</th><th>Qty</th><th>Oleh</th><th>Catatan</th></tr></thead>
            <tbody>
            <?php foreach ($moves as $mv): ?>
            <tr>
                <td><small class="muted">#<?= (int)$mv['id'] ?></small></td>
                <td><small><?= e(date('d M Y H:i', strtotime((string)$mv['created_at']))) ?></small></td>
                <td><strong><?= e((string)$mv['sku']) ?></strong> <small class="muted"><?= e(excerpt_of((string)$mv['p_name'], 30)) ?></small></td>
                <td><?php $kindIco = ['transfer' => '🔀', 'masuk' => '📥', 'keluar' => '📤'][$mv['kind']] ?? '•'; ?><?= $kindIco ?> <?= e($mv['kind']) ?></td>
                <td>
                    <?php if ($mv['kind'] === 'transfer'): ?><?= e((string)$mv['from_name']) ?> → <?= e((string)$mv['to_name']) ?>
                    <?php elseif ($mv['kind'] === 'masuk'): ?>📥 ke <?= e((string)$mv['to_name']) ?>
                    <?php else: ?>📤 dari <?= e((string)$mv['from_name']) ?><?php endif; ?>
                </td>
                <td><strong><?= (int)$mv['qty'] ?></strong></td>
                <td><small><?= e((string)$mv['created_by']) ?></small></td>
                <td><small class="muted"><?= e(excerpt_of((string)($mv['note'] ?? ''), 50)) ?></small></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php else: ?>
    <p class="muted">Tidak ada mutasi untuk filter ini.</p>
    <?php endif; ?>
</div>
