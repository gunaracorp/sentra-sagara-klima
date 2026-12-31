<?php /** Modul Gudang — multi-gudang stok (Roadmap #95) */ ?>
<div class="panel">
    <div class="panel-head"><h2>🏬 <?= e(t('a_branches')) ?></h2></div>
    <p class="muted small"><?= e(t('branch_intro')) ?></p>

    <?php if ($items): ?>
    <div class="a-scroll">
        <table class="a-table">
            <thead>
            <tr>
                <th><?= e(t('branch_code')) ?></th>
                <th><?= e(t('branch_name')) ?></th>
                <th>Alamat</th>
                <th>SKU tercatat</th>
                <th>Status</th>
                <th><?= e(t('a_actions')) ?></th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($items as $br): ?>
            <tr>
                <td><strong><?= e($br['code']) ?></strong></td>
                <td><?= e($br['name']) ?></td>
                <td><?= e(excerpt_of((string)($br['address'] ?? ''), 60)) ?></td>
                <td><?= (int)$br['n_sku'] ?></td>
                <td><span class="pill <?= (int)$br['active'] ? 'ok' : 'off' ?>"><?= (int)$br['active'] ? '✅ aktif' : '⚪ nonaktif' ?></span></td>
                <td class="row-actions">
                    <button class="btn btn-ghost btn-sm" type="button" onclick="brEdit(<?= (int)$br['id'] ?>, '<?= e($br['code']) ?>', '<?= e($br['name']) ?>', '<?= e((string)($br['address'] ?? '')) ?>', <?= (int)$br['active'] ?>, <?= (int)$br['sort'] ?>)"><?= e(t('a_edit')) ?></button>
                    <form method="post" class="inline" action="<?= u('/admin/gudang/status/' . $br['id']) ?>">
                        <?= csrf_field() ?>
                        <button class="btn btn-ghost btn-sm" type="submit" title="Aktif/nonaktif"><?= (int)$br['active'] ? '⚪' : '✅' ?></button>
                    </form>
                    <form method="post" class="inline a-confirm" action="<?= u('/admin/gudang/hapus/' . $br['id']) ?>" data-confirm="Hapus gudang <?= e($br['name']) ?>? Stok produk per gudang ini ikut terhapus.">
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
    <p class="muted">Belum ada gudang. Tambahkan gudang pertama di bawah.</p>
    <?php endif; ?>

    <div class="panel" style="margin-top:14px">
        <h2 id="brFormTitle">+ <?= e(t('branch_add')) ?></h2>
        <form method="post" action="<?= u('/admin/gudang/simpan') ?>" class="a-form" id="brForm">
            <?= csrf_field() ?>
            <input type="hidden" name="id" id="brId" value="0">
            <div class="form-grid" style="grid-template-columns:repeat(auto-fit,minmax(180px,1fr))">
                <label><?= e(t('branch_code')) ?> *<input type="text" name="code" id="brCode" maxlength="20" placeholder="GLO" required></label>
                <label><?= e(t('branch_name')) ?> *<input type="text" name="name" id="brName" maxlength="120" placeholder="Gudang Glodok" required></label>
                <label>Alamat<input type="text" name="address" id="brAddr" maxlength="255"></label>
                <label>Urutan<input type="number" name="sort" id="brSort" value="0"></label>
            </div>
            <label class="check"><input type="checkbox" name="active" id="brActive" checked> Aktif (tampil di halaman produk)</label>
            <div class="form-actions" style="margin-top:10px">
                <button class="btn btn-glow btn-sm" type="submit">💾 <?= e(t('a_save')) ?></button>
                <button class="btn btn-ghost btn-sm" type="button" id="brReset" onclick="brReset()">Bersihkan</button>
            </div>
        </form>
    </div>
</div>
<script>
function brEdit(id, code, name, addr, active, sort) {
    document.getElementById('brId').value = id;
    document.getElementById('brCode').value = code;
    document.getElementById('brName').value = name;
    document.getElementById('brAddr').value = addr;
    document.getElementById('brActive').checked = !!active;
    document.getElementById('brSort').value = sort;
    document.getElementById('brFormTitle').textContent = '✏️ Edit gudang: ' + name;
    document.getElementById('brForm').scrollIntoView({ behavior: 'smooth' });
}
function brReset() {
    document.getElementById('brId').value = 0;
    document.getElementById('brCode').value = '';
    document.getElementById('brName').value = '';
    document.getElementById('brAddr').value = '';
    document.getElementById('brSort').value = 0;
    document.getElementById('brActive').checked = true;
    document.getElementById('brFormTitle').textContent = '+ <?= e(t('branch_add')) ?>';
}
</script>
