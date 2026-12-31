<?php
/** Sistem Pengunjung (v1.17.0 KUNTUL EMAS) — laporan first-party TANPA PII.
 *  Data tabel visits: tanpa IP, tanpa UA mentah, sid pseudonim dirotasi
 *  harian. Variabel: v = visits_summary($days). Grafik SVG murni tanpa
 *  library (pola Roadmap #61). */
$devLbl = ['m' => '📱 Mobile', 't' => '💻 Tablet', 'd' => '🖥️ Desktop'];
$N   = count($v['series']);
$W   = 720; $H = 160; $PAD = 8;
/* v3.0.0 hardening: max() kosong bila belum ada kunjungan (DB segar) */
$maxPv = max(1, max(array_column($v['series'], 'pv') ?: [0]));
$maxU  = max(1, max(array_column($v['series'], 'u') ?: [0]));
$pt = function (int $i, int $val, int $max) use ($W, $H, $PAD, $N): array {
    $x = $PAD + $i * ($W - 2 * $PAD) / max(1, $N - 1);
    $y = $H - $PAD - ($max > 0 ? min(1, $val / $max) : 0) * ($H - 2 * $PAD);
    return [round($x, 1), round($y, 1)];
};
$pth = function (array $vals, int $max) use ($pt): string {
    $d = '';
    $i = 0;
    foreach ($vals as $val) {
        [$x, $y] = $pt($i++, (int)$val, $max);
        $d .= ($i === 1 ? "M{$x},{$y}" : " L{$x},{$y}");
    }
    return $d;
};
$pvVals = array_column($v['series'], 'pv');
$uVals  = array_column($v['series'], 'u');
/* Histogram jam tersibuk 24 bar (SVG) */
$hoursMap = [];
foreach ($v['hours'] as $h) {
    $hoursMap[sprintf('%02d', (int)$h['h'])] = (int)$h['n'];
}
$maxHour = max(1, max($hoursMap ?: [1]));
$HW = 720; $HH = 110;
$bw = ($HW - 16) / 24;
$rel = function (int $ts): string {
    $s = time() - $ts;
    if ($s < 15) { return 'baru saja'; }
    if ($s < 60) { return $s . ' dtk lalu'; }
    if ($s < 3600) { return intdiv($s, 60) . ' mnt lalu'; }
    return intdiv($s, 3600) . ' jam lalu';
};
?>
<h1 style="margin:0 0 4px">👥 Pengunjung — <?= $v['days'] ?> Hari Terakhir</h1>
<p class="muted" style="margin-top:0">Sistem pengunjung first-party (v1.17.0) <b>tanpa IP, tanpa UA mentah, tanpa cookie iklan</b> — hanya agregat halaman, perangkat, browser, bahasa, dan referrer. Pengunjung unik = ID pseudonim yang dirotasi setiap hari, sehingga tidak dapat dilacak lintas hari. Header Do Not Track dihormati. Bot (crawler) dicatat terpisah dan tidak dihitung sebagai pengunjung.</p>

<div class="stat-grid">
    <div class="stat-card"><span class="stat-num"><?= number_format($v['todayUniq']) ?></span><span class="stat-label">👥 Unik hari ini</span><small><?= number_format($v['todayPv']) ?> pageview · <?= number_format($v['todayBot']) ?> bot</small></div>
    <div class="stat-card"><span class="stat-num"><?= number_format($v['online']) ?></span><span class="stat-label">🔴 Online (5 menit)</span><small>pengunjung aktif sekarang</small></div>
    <div class="stat-card"><span class="stat-num"><?= number_format($v['uniq']) ?></span><span class="stat-label">👥 Unik <?= $v['days'] ?> hari</span><small><?= number_format($v['pv']) ?> pageview</small></div>
    <div class="stat-card"><span class="stat-num"><?= number_format($v['bots']) ?></span><span class="stat-label">🤖 Bot <?= $v['days'] ?> hari</span><small>crawler dihitung terpisah</small></div>
</div>

<div style="display:flex;gap:8px;margin-bottom:16px;align-items:center">
    <span class="muted small">Rentang:</span>
    <a class="btn btn-sm <?= $v['days'] === 7 ? 'btn-glow' : 'btn-outline' ?>" href="<?= u('/admin/pengunjung?d=7') ?>">7 hari</a>
    <a class="btn btn-sm <?= $v['days'] === 30 ? 'btn-glow' : 'btn-outline' ?>" href="<?= u('/admin/pengunjung?d=30') ?>">30 hari</a>
    <form method="get" action="<?= u('/admin/pengunjung') ?>" style="margin-left:auto">
        <input type="hidden" name="export" value="csv">
        <input type="hidden" name="d" value="<?= $v['days'] ?>">
        <button class="btn btn-outline btn-sm" type="submit">⬇ Export CSV</button>
    </form>
</div>

<div class="panel">
    <h2>📈 Tren Harian — Pageview vs Pengunjung Unik</h2>
    <div style="overflow-x:auto">
        <svg viewBox="0 0 <?= $W ?> <?= $H ?>" width="100%" height="<?= $H ?>" role="img" aria-label="Grafik pengunjung <?= $v['days'] ?> hari" style="min-width:520px">
            <g stroke="rgba(56,189,248,.14)" stroke-width="1">
                <?php for ($gy = 0; $gy < 4; $gy++): $yy = $PAD + $gy * ($H - 2 * $PAD) / 3; ?>
                <line x1="<?= $PAD ?>" y1="<?= $yy ?>" x2="<?= $W - $PAD ?>" y2="<?= $yy ?>"></line>
                <?php endfor; ?>
            </g>
            <path d="<?= $pth($pvVals, $maxPv) ?>" fill="none" stroke="#31d0e8" stroke-width="2.5" stroke-linejoin="round" stroke-linecap="round"></path>
            <path d="<?= $pth($uVals, $maxU) ?>" fill="none" stroke="#8b95f6" stroke-width="2.2" stroke-dasharray="6 3"></path>
        </svg>
    </div>
    <p class="muted small">
        <span style="color:#31d0e8">━ Pageview</span> ·
        <span style="color:#8b95f6">┄ Pengunjung unik</span>
        — puncak: <b><?= $maxPv ?></b> pageview / <b><?= $maxU ?></b> unik per hari
    </p>
</div>

<div class="dash-grid">
    <div class="panel">
        <h2>🏆 Halaman Terpopuler (<?= $v['days'] ?> hari)</h2>
        <?php if ($v['topPaths']): ?>
        <table class="a-table">
            <tr><th>Halaman</th><th>Pageview</th><th>Unik</th></tr>
            <?php foreach ($v['topPaths'] as $tp): ?>
            <tr>
                <td><a href="<?= e($tp['path']) ?>" target="_blank" rel="noopener"><?= e(mb_strimwidth((string)$tp['path'], 0, 46, '…')) ?></a></td>
                <td><?= number_format((int)$tp['n']) ?></td>
                <td><?= number_format((int)$tp['u']) ?></td>
            </tr>
            <?php endforeach; ?>
        </table>
        <?php else: ?>
        <p class="muted">Belum ada data — kunjungan nyata akan terkumpul otomatis sejak v1.17.0 aktif.</p>
        <?php endif; ?>
    </div>

    <div class="panel">
        <h2>🔗 Asal Kunjungan — Referrer Eksternal</h2>
        <?php if ($v['topRefs']): ?>
        <div class="bar-chart">
            <?php $maxRef = max(1, ...array_map(fn($r) => (int)$r['n'], $v['topRefs'])); ?>
            <?php foreach ($v['topRefs'] as $tr): ?>
            <div class="bar-row">
                <span class="bar-label"><?= e(mb_strimwidth((string)$tr['ref_host'], 0, 30)) ?></span>
                <div class="bar-track"><div class="bar-fill" style="width: <?= round((int)$tr['n'] / $maxRef * 100) ?>%"></div></div>
                <span class="bar-num"><?= number_format((int)$tr['n']) ?></span>
            </div>
            <?php endforeach; ?>
        </div>
        <?php else: ?>
        <p class="muted">Belum ada kunjungan dari situs lain — mayoritas pengunjung datang langsung.</p>
        <?php endif; ?>
    </div>
</div>

<div class="dash-grid">
    <div class="panel">
        <h2>📲 Perangkat & Browser (manusia)</h2>
        <div class="bar-chart">
            <?php $maxDev = max(1, ...array_map(fn($r) => (int)$r['n'], $v['devs'] ?: [['n' => 1]])); ?>
            <?php foreach ($v['devs'] as $dv): ?>
            <div class="bar-row">
                <span class="bar-label"><?= $devLbl[(string)$dv['dev']] ?? e((string)$dv['dev']) ?></span>
                <div class="bar-track"><div class="bar-fill" style="width: <?= round((int)$dv['n'] / $maxDev * 100) ?>%"></div></div>
                <span class="bar-num"><?= number_format((int)$dv['n']) ?></span>
            </div>
            <?php endforeach; ?>
            <?php foreach ($v['brs'] as $br): ?>
            <div class="bar-row">
                <span class="bar-label">🌐 <?= e((string)$br['br']) ?></span>
                <div class="bar-track"><div class="bar-fill" style="width: <?= round((int)$br['n'] / $maxDev * 100) ?>%;background:linear-gradient(90deg,#2fd47a,#31d0e8)"></div></div>
                <span class="bar-num"><?= number_format((int)$br['n']) ?></span>
            </div>
            <?php endforeach; ?>
        </div>
    </div>

    <div class="panel">
        <h2>🌍 Bahasa & Jam Tersibuk</h2>
        <div class="bar-chart">
            <?php $maxL = max(1, ...array_map(fn($r) => (int)$r['n'], $v['langs'] ?: [['n' => 1]])); ?>
            <?php foreach ($v['langs'] as $lg): ?>
            <div class="bar-row">
                <span class="bar-label"><?= strtoupper(e((string)$lg['lang'])) ?></span>
                <div class="bar-track"><div class="bar-fill" style="width: <?= round((int)$lg['n'] / $maxL * 100) ?>%"></div></div>
                <span class="bar-num"><?= number_format((int)$lg['n']) ?></span>
            </div>
            <?php endforeach; ?>
        </div>
        <div style="overflow-x:auto;margin-top:10px">
            <svg viewBox="0 0 <?= $HW ?> <?= $HH ?>" width="100%" height="<?= $HH ?>" role="img" aria-label="Kunjungan per jam" style="min-width:420px">
                <?php for ($i = 0; $i < 24; $i++):
                    $hk = sprintf('%02d', $i);
                    $nH = $hoursMap[$hk] ?? 0;
                    $bh = $nH > 0 ? max(3, round($nH / $maxHour * ($HH - 26))) : 2;
                    $bx = 8 + $i * $bw + 1; ?>
                <rect x="<?= round($bx, 1) ?>" y="<?= $HH - 14 - $bh ?>" width="<?= round($bw - 2, 1) ?>" height="<?= $bh ?>" rx="2" fill="<?= $nH > 0 ? '#31d0e8' : 'rgba(139,149,246,.25)' ?>">
                    <title><?= $hk ?>:00 — <?= number_format($nH) ?> pageview</title>
                </rect>
                <?php if ($i % 3 === 0): ?>
                <text x="<?= round($bx + $bw / 2 - 2, 1) ?>" y="<?= $HH - 2 ?>" font-size="9" fill="currentColor" opacity=".6"><?= $hk ?></text>
                <?php endif; ?>
                <?php endfor; ?>
            </svg>
        </div>
        <p class="muted small">Jam tersibuk: <b><?= sprintf('%02d:00', (int)array_search($maxHour, $hoursMap ?: ['00' => 1])) ?></b> WIB — zona Asia/Jakarta, mengikuti jam server.</p>
    </div>
</div>

<div class="panel">
    <h2>🔴 Pengunjung Aktif — 5 Menit Terakhir</h2>
    <?php if ($v['live']): ?>
    <table class="a-table">
        <tr><th>Halaman</th><th>Perangkat</th><th>Browser</th><th>Bahasa</th><th>Aktivitas</th></tr>
        <?php foreach ($v['live'] as $lv): ?>
        <tr>
            <td><a href="<?= e($lv['path']) ?>" target="_blank" rel="noopener"><?= e(mb_strimwidth((string)$lv['path'], 0, 52, '…')) ?></a></td>
            <td><?= $devLbl[(string)$lv['dev']] ?? e((string)$lv['dev']) ?></td>
            <td><?= e((string)$lv['br']) ?></td>
            <td><span class="pill"><?= e(strtoupper((string)$lv['lang'])) ?></span></td>
            <td class="muted small">🕐 <?= e(date('H:i:s', (int)$lv['ts'])) ?> — <?= e($rel((int)$lv['ts'])) ?></td>
        </tr>
        <?php endforeach; ?>
    </table>
    <p class="muted small">Tabel ini hanya halaman yang sedang dibuka — tanpa identitas, tanpa IP, tanpa riwayat antar-hari.</p>
    <?php else: ?>
    <p class="muted">Tidak ada pengunjung aktif dalam 5 menit terakhir. Data muncul otomatis saat ada kunjungan nyata.</p>
    <?php endif; ?>
</div>

<div class="panel">
    <h2>🧹 Retensi & Privasi</h2>
    <p class="muted small">Data kunjungan otomatis dihapus bila lebih tua dari <b>180 hari</b> (bisa dibersihkan manual di bawah). Tidak ada IP, tidak ada user-agent mentah, tidak ada identitas yang disimpan — sesuai kebijakan privasi SENTRA SAGARA KLIMA.</p>
    <form method="post" action="<?= u('/admin/pengunjung/bersihkan') ?>" onsubmit="return confirm('Hapus semua data pengunjung lebih tua dari 180 hari?')">
        <?= csrf_field() ?>
        <button class="btn btn-ghost btn-sm" type="submit">🧹 Bersihkan &gt; 180 hari</button>
    </form>
</div>
