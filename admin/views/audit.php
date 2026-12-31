<?php
/** Audit Log Viewer (Roadmap #6) — filter pengguna/aksi/entitas/tanggal + pagination */
$f = fn(string $k) => e($_GET[$k] ?? '');
?>
<h1 style="margin:0 0 4px">🧭 Log Aktivitas (Audit)</h1>
<p class="muted" style="margin-top:0">Semua aksi admin/editor tercatat: login, simpan, hapus, duplikasi, pengaturan. Total <b><?= (int)$list['total'] ?></b> entri.</p>

<div class="panel">
    <form method="get" action="<?= u('/admin/audit') ?>" class="a-form" style="display:flex;gap:10px;flex-wrap:wrap;align-items:flex-end">
        <label style="flex:1;min-width:160px">Cari (nama / detail)
            <input type="search" name="q" value="<?= $f('q') ?>" placeholder="mis. admin@ / produk"></label>
        <label>Aksi
            <select name="aksi">
                <option value="">— semua —</option>
                <?php foreach ($aksiList as $ak): ?>
                <option value="<?= e($ak) ?>" <?= ($f('aksi')) === e($ak) ? 'selected' : '' ?>><?= e($ak) ?></option>
                <?php endforeach; ?>
            </select></label>
        <label>Entitas
            <select name="entitas">
                <option value="">— semua —</option>
                <?php foreach ($entitasList as $en): ?>
                <option value="<?= e($en) ?>" <?= ($f('entitas')) === e($en) ? 'selected' : '' ?>><?= e($en) ?></option>
                <?php endforeach; ?>
            </select></label>
        <label>Dari<input type="date" name="dari" value="<?= $f('dari') ?>"></label>
        <label>Sampai<input type="date" name="sampai" value="<?= $f('sampai') ?>"></label>
        <button class="btn btn-glow" type="submit">🔍 Filter</button>
        <a class="btn btn-ghost" href="<?= u('/admin/audit') ?>">Reset</a>
    </form>
</div>

<div class="panel">
    <div class="a-scroll">
        <table class="a-table">
            <thead>
            <tr><th>Waktu</th><th>Pengguna</th><th>Aksi</th><th>Entitas</th><th>#ID</th><th>Detail</th><th>IP</th></tr>
            </thead>
            <tbody>
            <?php if (!$list['items']): ?>
            <tr><td colspan="7" class="muted">Tidak ada entri untuk filter ini.</td></tr>
            <?php endif; ?>
            <?php foreach ($list['items'] as $it): ?>
            <tr>
                <td class="small"><?= e(date('d M Y H:i', strtotime((string)$it['created_at']))) ?></td>
                <td><?= e((string)$it['user_name']) ?></td>
                <td><span class="pill ok"><?= e((string)$it['action']) ?></span></td>
                <td><?= e((string)$it['entity']) ?></td>
                <td><?= $it['entity_id'] ? (int)$it['entity_id'] : '—' ?></td>
                <td class="small"><?= e((string)$it['detail']) ?></td>
                <td class="small muted"><?= e((string)$it['ip']) ?></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php if ($list['pages'] > 1): ?>
    <nav class="a-pagination">
        <?php for ($i = 1; $i <= min($list['pages'], 20); $i++): ?>
        <a class="pg <?= $i === $list['page'] ? 'on' : '' ?>"
           href="<?= u('/admin/audit', ['p' => $i, 'q' => $_GET['q'] ?? '', 'aksi' => $_GET['aksi'] ?? '', 'entitas' => $_GET['entitas'] ?? '', 'dari' => $_GET['dari'] ?? '', 'sampai' => $_GET['sampai'] ?? '']) ?>"><?= $i ?></a>
        <?php endfor; ?>
    </nav>
    <?php endif; ?>
</div>
