<?php /** Backup + users list (gabung di satu tampilan backup) */ ?>
<div class="form-grid">
    <div class="panel">
        <h2>💾 <?= e(t('a_backup')) ?></h2>
        <p class="muted">Download dump SQL lengkap (semua tabel + data). Simpan rutin — restore via phpMyAdmin / import SQL.</p>
        <form method="post" action="<?= u('/admin/backup') ?>">
            <?= csrf_field() ?>
            <button class="btn btn-glow" type="submit">⬇️ <?= e(t('a_export')) ?></button>
        </form>
    </div>
    <div class="panel">
        <h2>🛡️ Tips Backup</h2>
        <ul class="muted" style="margin-left:18px">
            <li>Backup sebelum update besar / migrasi hosting.</li>
            <li>File berisi <code>INSERT</code> per baris — aman untuk phpMyAdmin (upload max ukuran cPanel).</li>
            <li>Struktur tabel bisa dibuat ulang dari <code>sql/sagara_schema.sql</code>.</li>
            <li>Game plan 3-2-1: 2 salinan lokal, 1 di cloud (Google Drive / Dropbox).</li>
        </ul>
    </div>
</div>
