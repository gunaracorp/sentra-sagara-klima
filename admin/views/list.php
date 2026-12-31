<?php
/** List generik admin. Variabel: entity, title, items, cols, total/page/pages, search */
$editUrl = fn(int $id) => u('/admin/' . $entity . '/edit/' . $id);
$isProd = $entity === 'produk';
?>
<div class="panel">
    <div class="panel-head">
        <h2><?= e($title) ?></h2>
        <div class="panel-actions">
            <?php if ($isProd): ?>
            <a class="btn btn-ghost btn-sm" href="<?= u('/admin/produk/export') ?>" title="Unduh CSV seluruh produk (Roadmap #34)">⬇ CSV</a>
            <a class="btn btn-ghost btn-sm" href="<?= u('/admin/produk/import') ?>" title="Import CSV produk (Roadmap #34)">⬆ Import</a>
            <?php endif; ?>
            <?php if ($isProd): /* Filter status tayang (v1.12.0) */ ?>
            <form method="get" class="inline-search" action="<?= u('/admin/produk') ?>">
                <select name="status" onchange="this.form.submit()" style="padding:6px 10px;border-radius:8px;background:rgba(13,34,62,.8);color:var(--text);border:1px solid var(--line);font-size:.82rem">
                    <option value="all" <?= ($statusFilter ?? 'all') === 'all' ? 'selected' : '' ?>>Semua status</option>
                    <option value="live" <?= ($statusFilter ?? '') === 'live' ? 'selected' : '' ?>>✅ Live</option>
                    <option value="draft" <?= ($statusFilter ?? '') === 'draft' ? 'selected' : '' ?>>Draft</option>
                    <option value="scheduled" <?= ($statusFilter ?? '') === 'scheduled' ? 'selected' : '' ?>>🕒 Terjadwal</option>
                </select>
                <input type="search" name="q" value="<?= e($search ?? '') ?>" placeholder="Cari nama/SKU…">
                <button class="btn btn-ghost btn-sm" type="submit">🔍</button>
            </form>
            <?php elseif (isset($pages) && $pages > 1): ?>
            <form method="get" class="inline-search" action="<?= u('/admin/' . $entity) ?>">
                <input type="search" name="q" value="<?= e($search ?? '') ?>" placeholder="Cari…">
                <button class="btn btn-ghost btn-sm" type="submit">🔍</button>
            </form>
            <?php endif; ?>
            <a class="btn btn-glow btn-sm" href="<?= u('/admin/' . $entity . '/baru') ?>">+ <?= e(t('a_add_new')) ?></a>
        </div>
    </div>

    <div class="a-scroll">
        <table class="a-table">
            <thead>
            <tr>
                <th>#</th>
                <?php if ($isProd): ?><th><input type="checkbox" id="bulkAll" title="Pilih semua"></th><?php endif; ?>
                <?php foreach ($cols as $c): ?><th><?= e($c[1]) ?></th><?php endforeach; ?>
                <th><?= e(t('a_actions')) ?></th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($items as $it): ?>
            <tr>
                <td><?= (int)$it['id'] ?></td>
                <?php if ($isProd): ?><td><input type="checkbox" class="bulk-check" value="<?= (int)$it['id'] ?>"></td><?php endif; ?>
                <?php foreach ($cols as $c): $v = $it[$c[0]] ?? '';
                    $fmt = $c[2] ?? ''; ?>
                <td>
                    <?php if ($fmt === 'money'): ?>
                    <?= e(money((int)$v)) ?>
                    <?php elseif ($fmt === 'pub'): ?>
                    <?php /* v1.11.0 — status tayang sekilas: Live / Draft / Terjadwal */
                        $sched = trim((string)($it['published_at'] ?? '')) !== '' && (strtotime($it['published_at']) ?: 0) > time(); ?>
                    <?php if (!(int)$v): ?><span class="pill err">Draft</span>
                    <?php elseif ($sched): ?><span class="pill warn">Terjadwal</span>
                    <?php else: ?><span class="pill ok">Live</span><?php endif; ?>
                    <?php elseif ($fmt === 'bool'): ?>
                    <span class="pill <?= $v ? 'ok' : 'off' ?>"><?= $v ? '✅' : '⚪' ?></span>
                    <?php elseif ($fmt === 'cat'): ?>
                    <span class="pill ok"><?= e(($catmap[(int)$v] ?? '') !== '' ? ($catmap[(int)$v] ?? '') : '🌐 Global') ?></span>
                    <?php elseif ($fmt === 'date'): ?>
                    <?php /* BUG-4 fix v1.5.0: nilai non-numeric dulu selalu ditampilkan waktu sekarang; kosong = garis */ ?>
                    <?= trim((string)$v) === '' ? '—' : e(date('d M Y', art_ts($v))) ?>
                    <?php else: ?>
                    <?= e(excerpt_of((string)$v, 60)) ?>
                    <?php endif; ?>
                </td>
                <?php endforeach; ?>
                <td class="row-actions">
                    <a class="btn btn-ghost btn-sm" href="<?= $editUrl((int)$it['id']) ?>"><?= e(t('a_edit')) ?></a>
                    <?php if ($entity === 'produk'): ?>
                    <?php /* 🚀/⬇ Toggle tayang cepat (v1.17.0) — terbitkan sekarang / tarik ke draf */ ?>
                    <?php if (($GLOBALS['__admin_role'] ?? '') !== 'editor'): ?>
                    <form method="post" class="inline" action="<?= u('/admin/produk/publish/' . (int)$it['id']) ?>"
                          title="<?= (int)($it['published'] ?? 0) ? 'Tarik ke draf' : '🚀 Publish sekarang' ?>">
                        <?= csrf_field() ?>
                        <button class="btn btn-ghost btn-sm" type="submit"><?= (int)($it['published'] ?? 0) ? '⬇' : '🚀' ?></button>
                    </form>
                    <?php endif; ?>
                    <a class="btn btn-ghost btn-sm" target="_blank" href="<?= u('/produk/' . $it['slug']) ?>">↗</a>
                    <a class="btn btn-ghost btn-sm" href="<?= u('/admin/produk/qr/' . $it['id']) ?>" download="qr-<?= e($it['sku'] ?: 'produk-' . $it['id']) ?>.png" title="Unduh QR PNG (Roadmap #40)">▦</a>
                    <a class="btn btn-ghost btn-sm" target="_blank" href="<?= u('/admin/produk/qr-label/' . $it['id']) ?>" title="Cetak label QR 88×50 mm (Roadmap #40)">🏷</a>
                    <form method="post" class="inline" action="<?= u('/admin/produk/duplikat/' . $it['id']) ?>" title="<?= e(t('a_duplicate')) ?>">
                        <?= csrf_field() ?>
                        <button class="btn btn-ghost btn-sm" type="submit">⧉</button>
                    </form>
                    <?php endif; ?>
                    <form method="post" class="inline a-confirm" action="<?= u('/admin/' . $entity . '/hapus/' . $it['id']) ?>">
                        <?= csrf_field() ?>
                        <button class="btn btn-danger btn-sm" type="submit">🗑</button>
                    </form>
                </td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <?php if (($pages ?? 1) > 1): ?>
    <nav class="a-pagination">
        <?php for ($i = 1; $i <= $pages; $i++): ?>
        <a class="pg <?= $i === $page ? 'on' : '' ?>" href="<?= u('/admin/' . $entity, ['p' => $i, 'q' => $search ?? '']) ?>"><?= $i ?></a>
        <?php endfor; ?>
    </nav>
    <?php endif; ?>

    <?php if ($isProd): ?>
    <?php /* Bulk edit produk (Roadmap #35) — form terpisah, id dikumpulkan JS dari checkbox */ ?>
    <form method="post" id="bulkForm" action="<?= u('/admin/produk/bulk') ?>" style="margin-top:14px;border-top:1px solid rgba(255,255,255,.12);padding-top:14px">
        <?= csrf_field() ?>
        <input type="hidden" name="ids" id="bulkIds">
        <div class="form-grid" style="grid-template-columns:repeat(auto-fit,minmax(160px,1fr))">
            <label>Aksi
                <select name="bulk_action" id="bulkAction">
                    <option value="">— pilih aksi —</option>
                    <option value="publish">Publish</option>
                    <option value="draft">Jadikan draft</option>
                    <option value="featured">Set unggulan</option>
                    <option value="unfeatured">Cabut unggulan</option>
                    <option value="availability">Set ketersediaan</option>
                    <option value="category">Pindah kategori</option>
                    <option value="brand">Pindah merek</option>
                    <option value="delete">Hapus permanen</option>
                </select>
            </label>
            <label>Ketersediaan
                <select name="bulk_avail">
                    <option value="ready">Ready</option>
                    <option value="preorder">Pre-Order</option>
                    <option value="habis">Habis</option>
                </select>
            </label>
            <label>Kategori
                <select name="bulk_category">
                    <option value="">—</option>
                    <?php foreach ($bulkCats ?? [] as $bc): ?>
                    <option value="<?= (int)$bc['id'] ?>"><?= e($bc['name_id']) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>Merek
                <select name="bulk_brand">
                    <option value="">—</option>
                    <?php foreach ($bulkBrands ?? [] as $bb): ?>
                    <option value="<?= (int)$bb['id'] ?>"><?= e($bb['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label style="align-self:end">
                <button class="btn btn-glow btn-sm" type="submit" data-bulk-confirm>⚡ Jalankan aksi massal</button>
            </label>
        </div>
        <p class="muted small">Centang produk di tabel lalu pilih aksi. Hapus permanen minta konfirmasi.</p>
    </form>
    <?php /* Label QR batch (Roadmap #40) — buka lembar label utk produk tercentang */ ?>
    <div style="margin-top:8px"><a class="btn btn-ghost btn-sm" id="qrLabelBatch" target="_blank" href="<?= u('/admin/produk/qr-label') ?>">🏷 Cetak label QR terpilih</a></div>
    <script>
    (function () {
        var lb = document.getElementById('qrLabelBatch');
        if (!lb) return;
        lb.addEventListener('click', function (ev) {
            var ids = Array.prototype.slice.call(document.querySelectorAll('.bulk-check'))
                .filter(function (c) { return c.checked; }).map(function (c) { return c.value; });
            if (!ids.length) { ev.preventDefault(); alert('Centang minimal 1 produk utk label QR.'); return; }
            lb.href = <?= json_encode(u('/admin/produk/qr-label')) ?> + '?ids=' + ids.join(',');
        });
    })();
    </script>
    <script>
    (function () {
        var form = document.getElementById('bulkForm');
        if (!form) return;
        var all = document.getElementById('bulkAll');
        var checks = Array.prototype.slice.call(document.querySelectorAll('.bulk-check'));
        if (all) all.addEventListener('change', function () {
            checks.forEach(function (c) { c.checked = all.checked; });
        });
        form.addEventListener('submit', function (ev) {
            var ids = checks.filter(function (c) { return c.checked; }).map(function (c) { return c.value; });
            if (!ids.length) { ev.preventDefault(); alert('Centang minimal 1 produk.'); return; }
            var act = document.getElementById('bulkAction').value;
            if (!act) { ev.preventDefault(); alert('Pilih aksi terlebih dulu.'); return; }
            if (act === 'delete' && !confirm('HAPUS PERMANEN ' + ids.length + ' produk? Tidak bisa dibatalkan.')) { ev.preventDefault(); return; }
            form.querySelector('#bulkIds').value = JSON.stringify(ids);
        });
    })();
    </script>
    <?php endif; ?>
</div>
