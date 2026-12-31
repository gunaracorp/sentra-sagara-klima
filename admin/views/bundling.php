<?php /** Modul Bundling — paket 2+ SKU (Roadmap #39) */ ?>
<div class="panel">
    <div class="panel-head">
        <h2>🎁 Paket Bundling <span class="muted" style="font-size:13px"><?= count($items) ?> paket</span></h2>
        <a class="btn btn-glow btn-sm" href="<?= u('/admin/bundling/baru') ?>">+ Paket Baru</a>
    </div>
    <p class="muted small">Paket menggabungkan 2+ SKU menjadi satu tawaran (contoh: unit AC + braket + pipa instalasi).
        Sesuai kebijakan: <strong>tanpa harga publik</strong> — penawaran paket via WhatsApp dengan daftar komponen otomatis.
        Paket aktif tampil di <code>/bundling</code>, beranda, dan detail produk komponen.</p>

    <?php if ($items): ?>
    <div class="a-scroll">
        <table class="a-table">
            <thead>
            <tr>
                <th>Paket</th>
                <th>Badge</th>
                <th>Komponen</th>
                <th>Urutan</th>
                <th>Status</th>
                <th><?= e(t('a_actions')) ?></th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($items as $bn): ?>
            <tr>
                <td>
                    <strong><?= e(tf($bn, 'title')) ?></strong><br>
                    <small class="muted"><?= e($bn['slug']) ?></small>
                </td>
                <td><?= $bn['badge'] ? '<span class="pill ok">' . e($bn['badge']) . '</span>' : '<span class="muted">—</span>' ?></td>
                <td><?= (int)$bn['n_items'] ?> SKU</td>
                <td><?= (int)$bn['sort'] ?></td>
                <td><span class="pill <?= (int)$bn['active'] ? 'ok' : 'off' ?>"><?= (int)$bn['active'] ? '✅ aktif' : '⚪ nonaktif' ?></span></td>
                <td class="row-actions">
                    <a class="btn btn-ghost btn-sm" href="<?= u('/admin/bundling/edit/' . $bn['id']) ?>"><?= e(t('a_edit')) ?></a>
                    <form method="post" class="inline" action="<?= u('/admin/bundling/status/' . $bn['id']) ?>">
                        <?= csrf_field() ?>
                        <button class="btn btn-ghost btn-sm" type="submit" title="Aktif/nonaktif"><?= (int)$bn['active'] ? '⚪' : '✅' ?></button>
                    </form>
                    <a class="btn btn-ghost btn-sm" target="_blank" href="<?= u('/bundling/' . $bn['slug']) ?>" title="Lihat halaman publik">🌐</a>
                    <form method="post" class="inline a-confirm" action="<?= u('/admin/bundling/hapus/' . $bn['id']) ?>" data-confirm="Hapus paket <?= e(tf($bn, 'title')) ?>? Komponen ikut terlepas (produk tidak terhapus).">
                        <?= csrf_field() ?>
                        <button class="btn btn-danger btn-sm" type="submit">🗑</button>
                    </form>
                </td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php else: ?>
    <p class="muted">Belum ada paket. Buat paket pertama — pilih 2+ SKU jadi satu tawaran hemat.</p>
    <?php endif; ?>
</div>
