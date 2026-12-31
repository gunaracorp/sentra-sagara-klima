<?php /** Form paket bundling — identitas 3 bahasa + picker SKU dinamis (Roadmap #39)
 * Variabel: $row, $id, $skus (id, sku, name_id, name_en), $existingItems (product_id, qty, sku, name_id) */ ?>
<form method="post" action="<?= u('/admin/bundling/simpan') ?>" enctype="multipart/form-data" class="a-form">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= (int)$id ?>">

    <div class="panel">
        <div class="tabs" id="langTabs">
            <button class="tab on" type="button" data-tab="id"><?= e(t('a_tab_id')) ?></button>
            <button class="tab" type="button" data-tab="en"><?= e(t('a_tab_en')) ?></button>
            <button class="tab" type="button" data-tab="zh"><?= e(t('a_tab_zh')) ?></button>
        </div>
        <p class="muted tab-tip"><?= e(t('a_tab_tip')) ?></p>

        <div class="tab-pane on" data-pane="id">
            <label>Judul Paket (ID) *<input type="text" name="title_id" value="<?= e($row['title_id'] ?? '') ?>" required placeholder="Paket AC 1PK + Instalasi"></label>
            <label>Ringkasan (ID)<textarea name="short_id" rows="2"><?= e($row['short_id'] ?? '') ?></textarea></label>
        </div>
        <div class="tab-pane" data-pane="en">
            <label>Bundle Title (EN)<input type="text" name="title_en" value="<?= e($row['title_en'] ?? '') ?>"></label>
            <label>Summary (EN)<textarea name="short_en" rows="2"><?= e($row['short_en'] ?? '') ?></textarea></label>
        </div>
        <div class="tab-pane" data-pane="zh">
            <label>套餐标题（中文）<input type="text" name="title_zh" value="<?= e($row['title_zh'] ?? '') ?>"></label>
            <label>摘要（中文）<textarea name="short_zh" rows="2"><?= e($row['short_zh'] ?? '') ?></textarea></label>
        </div>
    </div>

    <div class="form-grid">
        <div class="panel">
            <h2>🗂️ Identitas</h2>
            <label>Slug (kosongkan = otomatis)<input type="text" name="slug" value="<?= e($row['slug'] ?? '') ?>"></label>
            <label>Badge (opsional)<input type="text" name="badge" value="<?= e($row['badge'] ?? '') ?>" placeholder="PAKET HEMAT"></label>
            <label>URL gambar (opsional)<input type="text" name="image" value="<?= e($row['image'] ?? '') ?>" placeholder="/data/uploads/..."></label>
            <label><?= e(t('a_upload')) ?><input type="file" name="image_upload" accept="image/*"></label>
            <?php if (!empty($row['image'])): ?>
            <div class="thumb-row"><img src="<?= e(image_url((string)$row['image'])) ?>" alt="" loading="lazy"></div>
            <?php endif; ?>
            <label>Urutan<input type="number" name="sort" value="<?= (int)($row['sort'] ?? 0) ?>"></label>
            <label class="check"><input type="checkbox" name="active" <?= (int)($row['active'] ?? 1) ? 'checked' : '' ?>> Aktif (tampil publik)</label>
        </div>

        <div class="panel">
            <h2>📦 Komponen Paket</h2>
            <p class="muted small">Ketik SKU di kolom pertama (saran muncul otomatis), isi jumlah, lalu <strong>+ baris</strong>.
                Minimal 1 SKU — paket tanpa komponen otomatis nonaktif.</p>
            <div id="biRows">
                <?php foreach ($existingItems as $ei): ?>
                <div class="row2 bi-row">
                    <input type="text" name="item_sku[]" list="skuList" value="<?= e((string)$ei['sku']) ?>" placeholder="SKU produk" style="min-width:0">
                    <input type="number" name="item_qty[]" value="<?= (int)$ei['qty'] ?>" min="1" max="999" title="Jumlah dalam paket" style="max-width:90px">
                    <button class="btn btn-danger btn-sm" type="button" onclick="biDel(this)">×</button>
                </div>
                <?php endforeach; ?>
                <?php if (!$existingItems): ?>
                <div class="row2 bi-row">
                    <input type="text" name="item_sku[]" list="skuList" placeholder="SKU produk" style="min-width:0">
                    <input type="number" name="item_qty[]" value="1" min="1" max="999" style="max-width:90px">
                    <button class="btn btn-danger btn-sm" type="button" onclick="biDel(this)">×</button>
                </div>
                <?php endif; ?>
            </div>
            <datalist id="skuList">
                <?php foreach ($skus as $s): ?>
                <option value="<?= e((string)$s['sku']) ?>"><?= e($s['name_id'] ?: (string)$s['name_en']) ?></option>
                <?php endforeach; ?>
            </datalist>
            <button class="btn btn-outline btn-sm" type="button" style="margin-top:8px" onclick="biAdd()">+ baris komponen</button>
        </div>
    </div>

    <div class="form-actions">
        <button class="btn btn-glow btn-lg" type="submit">💾 <?= e(t('a_save')) ?></button>
        <a class="btn btn-ghost" href="<?= u('/admin/bundling') ?>"><?= e(t('a_cancel')) ?></a>
    </div>
</form>
<script>
function biAdd() {
    const d = document.createElement('div');
    d.className = 'row2 bi-row';
    d.innerHTML = '<input type="text" name="item_sku[]" list="skuList" placeholder="SKU produk" style="min-width:0">' +
        '<input type="number" name="item_qty[]" value="1" min="1" max="999" style="max-width:90px">' +
        '<button class="btn btn-danger btn-sm" type="button" onclick="biDel(this)">×</button>';
    document.getElementById('biRows').appendChild(d);
}
function biDel(btn) {
    const rows = document.querySelectorAll('#biRows .bi-row');
    if (rows.length > 1) {
        btn.closest('.bi-row').remove();
    } else {
        btn.closest('.bi-row').querySelectorAll('input').forEach(i => i.value = i.type === 'number' ? 1 : '');
    }
}
</script>
