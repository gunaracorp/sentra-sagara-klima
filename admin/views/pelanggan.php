<?php
/** Portal reseller — daftar pelanggan (Roadmap #97).
 *  Approve/reject aktivasi akses portal; riwayat permintaan di detail. */
$stCls = ['pending' => 'p-st-pending', 'active' => 'p-st-active', 'rejected' => 'p-st-rejected'];
$stTxt = ['pending' => 'Menunggu', 'active' => 'Aktif', 'rejected' => 'Ditolak'];
?>
<h1 style="margin:0 0 4px">🤝 Reseller & Pelanggan Grosir</h1>
<p class="muted" style="margin-top:0">Portal pencatatan pelanggan grosir (Roadmap #97) — <b>tanpa harga publik</b>, penawaran tetap disusun sales via WhatsApp. Pendaftar baru berstatus <i>Menunggu</i> sampai Anda setujui.</p>

<div class="stat-grid">
    <div class="stat-card"><span class="stat-num"><?= count($items) ?></span><span class="stat-label">Pelanggan (terfilter)</span></div>
    <div class="stat-card"><span class="stat-num"><?= (int)($qStats['baru'] ?? 0) ?></span><span class="stat-label">Permintaan baru</span></div>
    <div class="stat-card"><span class="stat-num"><?= (int)($qStats['diproses'] ?? 0) ?></span><span class="stat-label">Sedang diproses</span></div>
    <div class="stat-card"><span class="stat-num"><?= (int)($qStats['selesai'] ?? 0) ?></span><span class="stat-label">Selesai</span></div>
</div>

<div class="panel">
    <form method="get" action="<?= u('/admin/pelanggan') ?>" style="display:flex;gap:10px;flex-wrap:wrap;margin-bottom:14px">
        <input type="search" name="q" value="<?= e($q) ?>" placeholder="Cari nama / perusahaan / email / telp…" style="flex:1;min-width:200px">
        <select name="status">
            <option value="">Semua status</option>
            <option value="pending" <?= $status === 'pending' ? 'selected' : '' ?>>Menunggu</option>
            <option value="active" <?= $status === 'active' ? 'selected' : '' ?>>Aktif</option>
            <option value="rejected" <?= $status === 'rejected' ? 'selected' : '' ?>>Ditolak</option>
        </select>
        <button class="btn btn-outline btn-sm" type="submit">🔍 Cari</button>
        <a class="btn btn-glow btn-sm" href="<?= u('/reseller') ?>" target="_blank" rel="noopener">🌐 Buka halaman publik</a>
    </form>

    <div style="overflow-x:auto">
    <table class="a-table" style="min-width:760px">
        <thead><tr>
            <th>#</th><th>Nama</th><th>Perusahaan</th><th>Kontak</th><th>Status</th><th>Permintaan</th><th>Terdaftar</th><th></th>
        </tr></thead>
        <tbody>
        <?php if (!$items): ?>
        <tr><td colspan="8" class="muted">Belum ada pelanggan<?= $q !== '' || $status !== '' ? ' yang cocok dengan filter' : '' ?> — bagikan tautan <?= u('/reseller') ?> ke calon reseller.</td></tr>
        <?php endif; ?>
        <?php foreach ($items as $c): ?>
        <tr>
            <td><?= (int)$c['id'] ?></td>
            <td><b><?= e($c['name']) ?></b></td>
            <td><?= e($c['company'] !== '' ? $c['company'] : '—') ?></td>
            <td class="muted small"><?= e($c['email']) ?><br><?= e($c['phone'] !== '' ? $c['phone'] : '') ?></td>
            <td><span class="p-status <?= $stCls[$c['status']] ?? '' ?>"><?= $stTxt[$c['status']] ?? e($c['status']) ?></span></td>
            <td><?= (int)$c['n_quotes'] ?></td>
            <td class="muted small"><?= e(substr((string)$c['created_at'], 0, 10)) ?></td>
            <td><a class="btn btn-sm btn-outline" href="<?= u('/admin/pelanggan/' . (int)$c['id']) ?>">Kelola →</a></td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
</div>
