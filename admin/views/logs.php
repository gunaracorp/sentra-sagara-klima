<?php
/** Log error terpusat (Roadmap #79) — viewer data/logs/app.log (JSONL), khusus super admin. */
$events = $events ?? [];
?>
<h1 style="margin:0 0 4px">🧾 Log Error Terpusat</h1>
<p class="muted" style="margin-top:0">Semua error & exception tidak tertangani dicatat ke <code>data/logs/app.log</code> (JSON per baris) — Roadmap #79. 200 event terakhir:</p>

<form method="post" action="<?= u('/admin/logs') ?>" style="margin:10px 0"><?= csrf_field() ?>
    <button class="btn" type="submit">🧹 Bersihkan Log</button>
</form>

<div class="panel">
    <?php if (!$events): ?>
    <p class="muted">Log bersih — tidak ada error tercatat ✨</p>
    <?php else: ?>
    <table class="a-table">
        <tr><th>Waktu</th><th>Tipe</th><th>Pesan</th><th>Lokasi</th><th>URI</th></tr>
        <?php foreach ($events as $ev): ?>
        <tr>
            <td class="muted small"><?= e((string)$ev['ts']) ?></td>
            <td><code><?= e((string)$ev['type']) ?></code></td>
            <td class="small"><?= e(mb_strimwidth((string)$ev['msg'], 0, 90, '…')) ?></td>
            <td class="muted small"><?= e((string)$ev['file']) ?>:<?= (int)$ev['line'] ?></td>
            <td class="muted small"><?= e(mb_strimwidth((string)$ev['uri'], 0, 40, '…')) ?></td>
        </tr>
        <?php endforeach; ?>
    </table>
    <?php endif; ?>
</div>
