<?php
/** Form banner promo (Roadmap #69). Variabel: row, id */
$v = fn(string $f, string $d = '') => e((string)($row[$f] ?? $d));
$sAt = !empty($row['start_at']) ? date('Y-m-d\TH:i', strtotime((string)$row['start_at'])) : '';
$eAt = !empty($row['end_at']) ? date('Y-m-d\TH:i', strtotime((string)$row['end_at'])) : '';
?>
<form method="post" action="<?= u('/admin/banner/simpan') ?>" enctype="multipart/form-data" class="a-form">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= (int)$id ?>">

    <div class="form-grid">
        <div class="panel">
            <h2>🖼️ Konten Banner</h2>
            <label>Judul / Alt-text<input type="text" name="title" value="<?= $v('title') ?>" placeholder="Promo Servis Juli — Gratis Cek Freon" required></label>
            <?php if (!empty($row['image'])): ?>
            <div class="thumb-row"><img src="<?= e(image_url((string)$row['image'])) ?>" alt="" style="max-height:90px;border-radius:8px"></div>
            <?php endif; ?>
            <label>Gambar (upload)<input type="file" name="image_upload" accept="image/*"></label>
            <label>Gambar (URL)<input type="text" name="image" value="<?= $v('image') ?>" placeholder="/data/uploads/promo.webp"></label>
            <label>Tautan saat diklik<input type="text" name="url" value="<?= $v('url') ?>" placeholder="/produk atau /kontak"></label>
        </div>
        <div class="panel">
            <h2>⚙️ Tampil &amp; Periode</h2>
            <label>Posisi
                <select name="place">
                    <option value="home" <?= ($row['place'] ?? 'home') === 'home' ? 'selected' : '' ?>>Beranda (strip hero)</option>
                    <option value="katalog" <?= ($row['place'] ?? '') === 'katalog' ? 'selected' : '' ?>>Katalog (atas grid)</option>
                </select>
            </label>
            <label>Mulai tampil (opsional)<input type="datetime-local" name="start_at" value="<?= e($sAt) ?>"></label>
            <label>Berhenti tampil (opsional)<input type="datetime-local" name="end_at" value="<?= e($eAt) ?>"></label>
            <p class="muted small">Kosongkan keduanya = banner selalu aktif. Di luar periode banner otomatis disembunyikan (cache 10 menit).</p>
            <label>Urutan<input type="number" name="sort" value="<?= (int)($row['sort'] ?? 0) ?>"></label>
            <label class="check"><input type="checkbox" name="active" <?= (int)($row['active'] ?? 1) ? 'checked' : '' ?>> Aktifkan banner</label>
        </div>
    </div>

    <div class="form-actions">
        <button class="btn btn-glow btn-lg" type="submit">💾 <?= e(t('a_save')) ?></button>
        <a class="btn btn-ghost" href="<?= u('/admin/banner') ?>"><?= e(t('a_cancel')) ?></a>
    </div>
</form>
