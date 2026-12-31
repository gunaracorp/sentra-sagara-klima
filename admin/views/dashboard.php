<?php /** Dashboard admin */ ?>
<div class="stat-grid">
    <div class="stat-card"><span class="stat-num"><?= $stats['products'] ?></span><span class="stat-label">📦 <?= e(t('a_products')) ?></span><small><?= $stats['published'] ?> publish</small></div>
    <div class="stat-card"><span class="stat-num"><?= $stats['articles'] ?></span><span class="stat-label">📰 <?= e(t('a_articles')) ?></span></div>
    <div class="stat-card"><span class="stat-num"><?= $stats['pages'] ?></span><span class="stat-label">📄 <?= e(t('a_pages')) ?></span></div>
    <div class="stat-card <?= $stats['unread'] ? 'attention' : '' ?>"><span class="stat-num"><?= $stats['unread'] ?></span><span class="stat-label">✉️ <?= e(t('a_unread_msgs')) ?></span></div>
    <div class="stat-card"><span class="stat-num"><?= number_format($visitToday['uniq']) ?></span><span class="stat-label">👥 Pengunjung Hari Ini</span><small><?= number_format($visitToday['pv']) ?> pageview · <span style="color:#e4573d">● <?= (int)$visitToday['online'] ?> online</span></small></div>
    <div class="stat-card"><span class="stat-num"><?= $stats['total_views'] ?></span><span class="stat-label">👁️ Total Views Produk</span></div>
    <div class="stat-card"><span class="stat-num"><?= $stats['brands'] ?></span><span class="stat-label">🏷️ <?= e(t('a_brands')) ?></span></div>
</div>

<div class="dash-grid">
    <div class="panel">
        <h2>📦 Produk Terpopuler</h2>
        <table class="a-table">
            <tr><th>Produk</th><th>Views</th><th>Sold</th></tr>
            <?php foreach ($stats['top_products'] as $tp): ?>
            <tr>
                <td><a href="<?= u('/admin/produk/edit/' . $tp['id']) ?>"><?= e($tp['name_id']) ?></a></td>
                <td><?= (int)$tp['views'] ?></td>
                <td><?= (int)$tp['sold'] ?></td>
            </tr>
            <?php endforeach; ?>
        </table>
    </div>

    <div class="panel">
        <h2>✉️ Pesan Terbaru</h2>
        <?php if ($stats['recent_msgs']): ?>
        <table class="a-table">
            <tr><th>Dari</th><th>Subjek</th><th>Status</th></tr>
            <?php foreach ($stats['recent_msgs'] as $rm): ?>
            <tr class="<?= $rm['is_read'] ? '' : 'unread' ?>">
                <td><?= e($rm['name']) ?></td>
                <td><a href="<?= u('/admin/pesan') ?>"><?= e(excerpt_of((string)$rm['subject'], 40)) ?></a></td>
                <td><?= $rm['is_read'] ? '✅' : '🆕' ?></td>
            </tr>
            <?php endforeach; ?>
        </table>
        <?php else: ?>
        <p class="muted">Belum ada pesan masuk.</p>
        <?php endif; ?>
    </div>

    <div class="panel">
        <h2>🗂️ Produk per Kategori</h2>
        <div class="bar-chart">
            <?php $maxN = max(1, ...array_map(fn($r) => (int)$r['n'], $byCat ?: [['n' => 1]])); ?>
            <?php foreach ($byCat as $bc): ?>
            <div class="bar-row">
                <span class="bar-label"><?= e($bc['name']) ?></span>
                <div class="bar-track"><div class="bar-fill" style="width: <?= round((int)$bc['n'] / $maxN * 100) ?>%"></div></div>
                <span class="bar-num"><?= (int)$bc['n'] ?></span>
            </div>
            <?php endforeach; ?>
        </div>
    </div>

    <div class="panel">
        <h2>📈 Tren 7 Hari <a class="btn btn-ghost btn-sm" style="float:right" href="<?= u('/admin/analitik') ?>">Analitik lengkap →</a></h2>
        <?php $trend = admin_trend_30();
             $last7 = array_slice($trend, -7, 7, true);
             /* BUG-10 fix v1.5.0: spread array_slice(..., true) membawa kunci string
                (tanggal) → PHP menganggapnya named parameter → max() 500.
                array_values() mengembalikan kunci numerik sebelum spread. */
             $maxPv = max(1, ...array_values(array_map(fn($r) => (int)$r['pv'], $last7))); ?>
        <div class="bar-chart" aria-label="Pageview 7 hari terakhir">
            <?php foreach ($last7 as $d => $r): ?>
            <div class="bar-row">
                <span class="bar-label"><?= e(date('d M', strtotime((string)$d))) ?></span>
                <div class="bar-track"><div class="bar-fill" style="width: <?= round((int)$r['pv'] / $maxPv * 100) ?>%"></div></div>
                <span class="bar-num"><?= (int)$r['pv'] ?></span>
            </div>
            <?php endforeach; ?>
        </div>
        <p class="muted small">👁️ <?= array_sum(array_map(fn($r) => (int)$r['pv'], $last7)) ?> pageview · ✉️ <?= array_sum(array_map(fn($r) => (int)$r['msg'], $last7)) ?> pesan · 🧭 <?= array_sum(array_map(fn($r) => (int)$r['e404'], $last7)) ?> 404 — minggu ini</p>
    </div>

    <div class="panel">
        <h2>🏬 Stok Gudang <a class="btn btn-ghost btn-sm" style="float:right" href="<?= u('/admin/gudang/transfer') ?>">Transfer →</a></h2>
        <?php if ($whSummary): ?>
        <table class="a-table">
            <tr><th><?= e(t('branch_name')) ?></th><th>Kode</th><th>SKU aktif</th><th>Total unit</th><th>Status</th></tr>
            <?php foreach ($whSummary as $ws): ?>
            <tr>
                <td><?= e($ws['name']) ?></td>
                <td><strong><?= e($ws['code']) ?></strong></td>
                <td><?= (int)$ws['n_sku'] ?></td>
                <td><strong><?= (int)$ws['total_qty'] ?></strong></td>
                <td><span class="pill <?= (int)$ws['active'] ? 'ok' : 'off' ?>"><?= (int)$ws['active'] ? '✅' : '⚪' ?></span></td>
            </tr>
            <?php endforeach; ?>
        </table>
        <p class="muted small">Total lintas gudang: <strong><?= array_sum(array_map(fn($ws) => (int)$ws['total_qty'], $whSummary)) ?> unit</strong> — diperbarui otomatis setiap mutasi stok.</p>
        <?php else: ?>
        <p class="muted">Belum ada data gudang — buka modul Gudang untuk menambah lokasi.</p>
        <?php endif; ?>
    </div>

    <div class="panel <?= $whLow ? 'attention' : '' ?>">
        <h2>⚠️ Stok Menipis (≤ 5 unit)</h2>
        <?php if ($whLow): ?>
        <table class="a-table">
            <tr><th>Produk</th><th>SKU</th><th>Total unit</th><th>Gudang</th></tr>
            <?php foreach ($whLow as $wl): ?>
            <tr>
                <td><a href="<?= u('/admin/produk/edit/' . $wl['id']) ?>"><?= e(excerpt_of((string)$wl['name_id'], 36)) ?></a></td>
                <td><small><?= e((string)$wl['sku']) ?></small></td>
                <td><strong style="color:<?= (int)$wl['total_qty'] === 0 ? '#ef7c7c' : '#f5b56b' ?>"><?= (int)$wl['total_qty'] ?></strong></td>
                <td><?= (int)$wl['n_branch'] ?> gudang</td>
            </tr>
            <?php endforeach; ?>
        </table>
        <p class="muted small">Perhatian otomatis: produk terbit dengan total stok gudang ≤ 5 unit — saatnya transfer/restock atau ubah status ketersediaan.</p>
        <?php else: ?>
        <p class="muted">Semua produk terbit masih punya stok aman. 👍</p>
        <?php endif; ?>
    </div>

    <div class="panel">
        <h2>⚡ Aksi Cepat</h2>
        <div class="quick-actions">
            <a class="btn btn-glow" href="<?= u('/admin/produk/baru') ?>">+ <?= e(t('a_products')) ?></a>
            <a class="btn btn-outline" href="<?= u('/admin/artikel/baru') ?>">+ <?= e(t('a_articles')) ?></a>
            <a class="btn btn-outline" href="<?= u('/admin/halaman/baru') ?>">+ <?= e(t('a_pages')) ?></a>
            <a class="btn btn-outline" href="<?= u('/admin/bundling/baru') ?>">+ 🎁 Paket Bundling</a>
            <a class="btn btn-outline" href="<?= u('/admin/pengaturan') ?>">⚙️ <?= e(t('a_settings')) ?></a>
            <a class="btn btn-outline" href="<?= u('/admin/backup') ?>">💾 <?= e(t('a_backup')) ?></a>
        </div>
    </div>
</div>
