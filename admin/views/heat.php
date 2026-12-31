<?php
/** Heatmap-lite report (Roadmap #67) — halaman terpanas dari telemetri
 *  first-party tanpa PII (tabel heat_events). Aktif via Pengaturan. */
$t = $heat['totals'] ?? ['events' => 0, 'clicks' => 0, 'avg_scroll' => 0.0];
$pages = $heat['pages'] ?? [];
$zones = $heat['zones'] ?? [];
/* Bucket zona 5% → label kolom×baris (mis. 12,35 → kolom C, baris G) */
$zoneLabel = function (string $val): string {
    [$x, $y] = array_map('intval', explode(',', $val));
    $col = chr(65 + intdiv($x, 5));            /* A..T (20 kolom) */
    $row = intdiv($y, 5) + 1;                  /* 1..20 */
    return $col . $row;
};
?>
<h1 style="margin:0 0 4px">🔥 Heatmap — Halaman Terpanas</h1>
<p class="muted" style="margin-top:0">Telemetri first-party <b>tanpa IP, tanpa cookie, tanpa UA</b> (Roadmap #67): depth scroll per milestone (25/50/75/100%) + zona klik. Aktifkan via Pengaturan → 🔒 Mode Situs → “Heatmap-lite”.</p>

<div class="heat-cards">
    <div class="heat-card"><b><?= number_format($t['events']) ?></b><span>Event (<?= $days ?> hari)</span></div>
    <div class="heat-card"><b><?= number_format($t['clicks']) ?></b><span>Total klik tercatat</span></div>
    <div class="heat-card"><b><?= $t['avg_scroll'] ?>%</b><span>Rata-rata scroll depth</span></div>
    <div class="heat-card"><b><?= setting('heat_enabled') === '1' ? 'AKTIF' : 'MATI' ?></b><span>Status perekaman</span></div>
</div>

<div style="display:flex;gap:8px;margin-bottom:16px;align-items:center">
    <span class="muted small">Rentang:</span>
    <a class="btn btn-sm <?= $days === 7 ? 'btn-glow' : 'btn-outline' ?>" href="<?= u('/admin/heat?d=7') ?>">7 hari</a>
    <a class="btn btn-sm <?= $days === 30 ? 'btn-glow' : 'btn-outline' ?>" href="<?= u('/admin/heat?d=30') ?>">30 hari</a>
    <form method="post" action="<?= u('/admin/heat/kosongkan') ?>" style="margin-left:auto"
          onsubmit="return confirm('Hapus data heatmap lebih tua dari 90 hari?')">
        <?= csrf_field() ?>
        <button class="btn btn-sm btn-ghost" type="submit">🧹 Bersihkan &gt; 90 hari</button>
    </form>
</div>

<?php if (!$pages): ?>
<div class="panel">
    <p class="muted" style="margin:6px 0">Belum ada data heatmap dalam rentang <?= $days ?> hari.
    <?php if (setting('heat_enabled') !== '1'): ?>Perekaman masih <b>MATI</b> — aktifkan dulu di Pengaturan.<?php else: ?>Data akan terkumpul seiring kunjungan pengunjung.<?php endif; ?></p>
</div>
<?php else: ?>

<div class="panel">
    <h2>📄 Halaman Terpanas</h2>
    <div style="overflow-x:auto">
    <table class="a-table" style="min-width:640px">
        <thead><tr>
            <th>Halaman</th><th>Event</th><th>Klik</th><th>Rata-rata Scroll</th><th>Terakhir</th>
        </tr></thead>
        <tbody>
        <?php foreach ($pages as $pg): ?>
        <tr>
            <td><a href="<?= u($pg['path']) ?>" target="_blank" rel="noopener"><?= e($pg['path']) ?></a></td>
            <td><?= number_format((int)$pg['events']) ?></td>
            <td><?= number_format((int)$pg['clicks']) ?></td>
            <td><?= $pg['avg_scroll'] !== null ? round((float)$pg['avg_scroll']) . '%' : '—' ?></td>
            <td class="muted small"><?= e(substr((string)$pg['last_at'], 0, 16)) ?></td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
</div>

<div class="panel">
    <h2>🎯 Zona Klik Terpanas (bucket 5% — kolom A–T × baris 1–20)</h2>
    <p class="muted small" style="margin-top:0">Kolom = 5% lebar dokumen, baris = 5% tinggi dokumen. Klik di area yang sama pada halaman yang sama digabung.</p>
    <div>
        <?php foreach ($zones as $z): ?>
        <span class="heat-zone" title="<?= e($z['path']) ?> → x,y <?= e($z['val']) ?>%"><?= e($z['path']) ?> · <b><?= e($zoneLabel((string)$z['val'])) ?></b> ×<?= (int)$z['n'] ?></span>
        <?php endforeach; ?>
    </div>
</div>
<?php endif; ?>
