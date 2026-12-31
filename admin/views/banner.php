<?php
/** Banner promo — daftar (Roadmap #69) */
$saklar = fn(array $b) => ((int)$b['active'] === 1
    ? '<span class="pill ok">Aktif</span>'
    : '<span class="pill off">Nonaktif</span>');
?>
<div class="panel">
    <div class="panel-head">
        <h2>📢 Banner Promo</h2>
        <div class="panel-actions">
            <a class="btn btn-glow btn-sm" href="<?= u('/admin/banner/baru') ?>">+ <?= e(t('a_add_new')) ?> Banner</a>
        </div>
    </div>
    <p class="muted small" style="margin:.4rem 0 0">Banner berperiode untuk beranda &amp; katalog. Aktif hanya pada rentang tanggal yang diisi (kosong = selalu tampil). (Roadmap #69)</p>
</div>

<table class="a-table">
    <thead>
    <tr><th>Judul</th><th>Posisi</th><th>Periode</th><th>Urutan</th><th>Status</th><th style="width:210px">Aksi</th></tr>
    </thead>
    <tbody>
    <?php foreach ($items as $b): ?>
    <tr>
        <td>
            <?php if (!empty($b['image'])): ?><img src="<?= e(image_url((string)$b['image'])) ?>" alt="" style="height:34px;border-radius:6px;margin-right:8px;vertical-align:middle"><?php endif; ?>
            <strong><?= e((string)$b['title']) ?></strong>
            <?php if (trim((string)$b['url']) !== ''): ?><div class="muted small"><?= e((string)$b['url']) ?></div><?php endif; ?>
        </td>
        <td><?= $b['place'] === 'katalog' ? 'Katalog' : 'Beranda' ?></td>
        <td class="muted small">
            <?= $b['start_at'] ? e(date('d M Y', strtotime((string)$b['start_at']))) : '—' ?>
            &nbsp;→&nbsp;
            <?= $b['end_at'] ? e(date('d M Y', strtotime((string)$b['end_at']))) : '∞' ?>
        </td>
        <td><?= (int)$b['sort'] ?></td>
        <td><?= $saklar($b) ?></td>
        <td>
            <a class="btn btn-sm" href="<?= u('/admin/banner/edit/' . (int)$b['id']) ?>">✏️ <?= e(t('a_edit')) ?></a>
            <form method="post" action="<?= u('/admin/banner/status') ?>" class="inline"><?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= (int)$b['id'] ?>">
                <button class="btn btn-sm" type="submit"><?= (int)$b['active'] === 1 ? '⏸' : '▶️' ?></button>
            </form>
            <form method="post" action="<?= u('/admin/banner/hapus/' . (int)$b['id']) ?>" class="inline a-confirm"><?= csrf_field() ?>
                <button class="btn btn-sm btn-danger" type="submit">🗑</button>
            </form>
        </td>
    </tr>
    <?php endforeach; ?>
    <?php if (!$items): ?>
    <tr><td colspan="6" class="muted">Belum ada banner — klik “+ Banner Baru”.</td></tr>
    <?php endif; ?>
    </tbody>
</table>
