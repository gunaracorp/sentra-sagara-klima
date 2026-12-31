<?php
/** Riwayat revisi konten — artikel/halaman (Roadmap #56).
 * Variabel: revisi, entity ('article'|'page'), rid (id konten), judul */
$backKey = $entity === 'article' ? 'artikel' : 'halaman';
?>
<div class="panel">
    <div class="panel-head">
        <h2>🕓 Riwayat Revisi</h2>
        <div class="panel-actions">
            <a class="btn btn-ghost btn-sm" href="<?= u('/admin/' . $backKey . '/edit/' . $rid) ?>">← Kembali ke editor</a>
        </div>
    </div>
    <p class="muted small">Menampilkan <strong>5 snapshot terakhir</strong> sebelum setiap kali konten ini disimpan. Restore juga menyimpan snapshot keadaan saat ini, jadi tidak ada sejarah yang hilang.</p>
    <p style="margin:.6rem 0"><strong><?= e($judul !== '' ? $judul : ('#' . $rid)) ?></strong></p>
</div>

<table class="a-table">
    <thead>
    <tr><th>Waktu snapshot</th><th>Oleh</th><th style="width:220px">Aksi</th></tr>
    </thead>
    <tbody>
    <?php foreach ($revisi as $r): ?>
    <tr>
        <td><?= e(date('d M Y H:i', strtotime((string)$r['created_at']))) ?></td>
        <td><?= e((string)($r['created_by'] ?: '—')) ?></td>
        <td>
            <form method="post" action="<?= u('/admin/' . $backKey . '/restore/' . (int)$r['id']) ?>" class="inline"><?= csrf_field() ?>
                <button class="btn btn-sm" type="submit">↩️ Pulihkan revisi ini</button>
            </form>
        </td>
    </tr>
    <?php endforeach; ?>
    <?php if (!$revisi): ?>
    <tr><td colspan="3" class="muted">Belum ada revisi — snapshot dibuat otomatis setiap kali Anda menyimpan perubahan.</td></tr>
    <?php endif; ?>
    </tbody>
</table>
