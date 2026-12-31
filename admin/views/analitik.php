<?php
/** Analitik internal (Roadmap #61 #64 #65 #66) — grafik SVG 30 hari, top konten, funnel.
 *  Data: tabel view_stats (pageview & 404 harian, tanpa PII) + contact_messages. */
$maxPv = max(1, max(array_column($trend, 'pv')));
$max404 = max(1, max(array_column($trend, 'e404')));
$maxMsg = max(1, max(array_column($trend, 'msg')));

/* Sumbu SVG: 720 × 160 px, 30 titik */
$W = 720; $H = 160; $PAD = 8;
$pt = function (int $i, int $v, int $max) use ($W, $H, $PAD): array {
    $x = $PAD + $i * ($W - 2 * $PAD) / 29;
    $y = $H - $PAD - ($max > 0 ? min(1, $v / $max) : 0) * ($H - 2 * $PAD);
    return [round($x, 1), round($y, 1)];
};
$path = function (array $vals, int $max) use ($pt): string {
    $d = '';
    $i = 0;
    foreach ($vals as $v) {
        [$x, $y] = $pt($i++, (int)$v, $max);
        $d .= ($i === 1 ? "M{$x},{$y}" : " L{$x},{$y}");
    }
    return $d;
};
$pvVals = array_column($trend, 'pv');
$msgVals = array_column($trend, 'msg');
$e404Vals = array_column($trend, 'e404');
$sumPv = array_sum($pvVals); $sumMsg = array_sum($msgVals); $sum404 = array_sum($e404Vals);
?>
<h1 style="margin:0 0 4px">📈 Analitik Internal — 30 Hari Terakhir</h1>
<p class="muted" style="margin-top:0">Pageview, pesan masuk, dan 404 harian — agregat tanpa PII dari tabel <code>view_stats</code> (Roadmap #64). Grafik SVG murni tanpa library (Roadmap #61).</p>

<div class="stat-grid">
    <div class="stat-card"><span class="stat-num"><?= number_format($sumPv) ?></span><span class="stat-label">👁️ Pageview 30 hari</span></div>
    <div class="stat-card"><span class="stat-num"><?= number_format($sumMsg) ?></span><span class="stat-label">✉️ Pesan masuk 30 hari</span></div>
    <div class="stat-card"><span class="stat-num"><?= number_format($sum404) ?></span><span class="stat-label">🧭 404 (30 hari)</span></div>
</div>

<div class="panel">
    <h2>📉 Tren Harian (30 hari)</h2>
    <div style="overflow-x:auto">
        <svg viewBox="0 0 <?= $W ?> <?= $H ?>" width="100%" height="<?= $H ?>" role="img" aria-label="Grafik tren 30 hari" style="min-width:520px">
            <g stroke="rgba(56,189,248,.14)" stroke-width="1">
                <?php for ($gy = 0; $gy < 4; $gy++): $yy = $PAD + $gy * ($H - 2 * $PAD) / 3; ?>
                <line x1="<?= $PAD ?>" y1="<?= $yy ?>" x2="<?= $W - $PAD ?>" y2="<?= $yy ?>"></line>
                <?php endfor; ?>
            </g>
            <path d="<?= $path($pvVals, $maxPv) ?>" fill="none" stroke="#31d0e8" stroke-width="2.5" stroke-linejoin="round" stroke-linecap="round"></path>
            <path d="<?= $path($msgVals, $maxMsg) ?>" fill="none" stroke="#2fd47a" stroke-width="2" stroke-dasharray="5 3"></path>
            <path d="<?= $path($e404Vals, $max404) ?>" fill="none" stroke="#ffc233" stroke-width="1.6" stroke-dasharray="2 3"></path>
        </svg>
    </div>
    <p class="muted small">
        <span style="color:#31d0e8">━ Pageview</span> ·
        <span style="color:#2fd47a">━ Pesan</span> ·
        <span style="color:#ffc233">┄ 404</span>
        — puncak pageview/hari: <b><?= $maxPv ?></b>
    </p>
    <form method="get" action="<?= u('/admin/analitik') ?>" style="margin-top:8px">
        <input type="hidden" name="export" value="csv">
        <button class="btn btn-outline" type="submit">⬇ Export CSV 30 hari</button>
    </form>
</div>

<div class="dash-grid">
    <div class="panel">
        <h2>🏆 Konten Terpopuler (7 hari)</h2>
        <?php if ($top): ?>
        <table class="a-table">
            <tr><th>Halaman</th><th>Views</th></tr>
            <?php foreach ($top as $t): ?>
            <tr>
                <td><a href="<?= e($t['path']) ?>" target="_blank"><?= e(mb_strimwidth((string)$t['path'], 0, 46, '…')) ?></a></td>
                <td><?= (int)$t['n'] ?></td>
            </tr>
            <?php endforeach; ?>
        </table>
        <?php else: ?>
        <p class="muted">Data belum cukup — pengukuran baru aktif sejak v1.4.0, tunggu kunjungan nyata.</p>
        <?php endif; ?>
    </div>

    <div class="panel">
        <h2>🧪 Funnel Internal (7 hari)</h2>
        <p class="muted small">Perkiraan alur minat dari pageview: katalog → detail produk → kontak/CTA.</p>
        <?php $maxF = max(1, $funnel['katalog'], $funnel['produk'], $funnel['kontak']); ?>
        <?php foreach (['katalog' => '📦 Katalog (/produk)', 'produk' => '🔍 Detail produk (/produk/…)', 'kontak' => '✉️ Kontak (/kontak)'] as $k => $lbl): ?>
        <div class="bar-row">
            <span class="bar-label"><?= $lbl ?></span>
            <div class="bar-track"><div class="bar-fill" style="width: <?= round($funnel[$k] / $maxF * 100) ?>%"></div></div>
            <span class="bar-num"><?= number_format($funnel[$k]) ?></span>
        </div>
        <?php endforeach; ?>
        <p class="muted small">Konversi katalog → detail: <?= $funnel['katalog'] > 0 ? round($funnel['produk'] / $funnel['katalog'] * 100) : 0 ?>% · detail → kontak: <?= $funnel['produk'] > 0 ? round($funnel['kontak'] / $funnel['produk'] * 100) : 0 ?>%</p>
    </div>
</div>
