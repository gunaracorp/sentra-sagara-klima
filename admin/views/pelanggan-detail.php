<?php
/** Portal reseller — detail pelanggan: aktivasi, catatan, riwayat permintaan,
 *  ubah status permintaan (baru → diproses → selesai) + follow-up WhatsApp. */
$stCls   = ['pending' => 'p-st-pending', 'active' => 'p-st-active', 'rejected' => 'p-st-rejected'];
$stTxt   = ['pending' => 'Menunggu', 'active' => 'Aktif', 'rejected' => 'Ditolak'];
$qCls    = ['baru' => 'p-st-baru', 'diproses' => 'p-st-diproses', 'selesai' => 'p-st-selesai'];
$qTxt    = ['baru' => 'Baru', 'diproses' => 'Diproses', 'selesai' => 'Selesai'];
$waPhone = preg_replace('/\D/', '', (string)$cust['phone']);
?>
<h1 style="margin:0 0 4px">🤝 <?= e($cust['name']) ?> <?= $cust['company'] !== '' ? '— ' . e($cust['company']) : '' ?></h1>
<p class="muted" style="margin-top:0">Pelanggan #<?= (int)$cust['id'] ?> · terdaftar <?= e(substr((string)$cust['created_at'], 0, 10)) ?>
   · login terakhir <?= $cust['last_login'] ? e(substr((string)$cust['last_login'], 0, 16)) : 'belum pernah' ?></p>

<div class="form-grid">
    <div class="panel">
        <h2>👤 Profil & Status</h2>
        <p style="margin:4px 0">✉️ <?= e($cust['email']) ?><br>📞 <?= e($cust['phone'] !== '' ? $cust['phone'] : '—') ?>
           <?= $waPhone ? ' · <a class="btn btn-sm btn-wa" target="_blank" rel="noopener" href="' . e(wa_link($waPhone, 'Halo ' . $cust['name'] . ', dari SENTRA SAGARA KLIMA — terkait permintaan penawaran Anda.')) . '">🟢 Chat WA</a>' : '' ?></p>
        <p><span class="p-status <?= $stCls[$cust['status']] ?? '' ?>"><?= $stTxt[$cust['status']] ?? e($cust['status']) ?></span></p>

        <form method="post" action="<?= u('/admin/pelanggan/status/' . (int)$cust['id']) ?>">
            <?= csrf_field() ?>
            <label>Status akses portal
                <select name="status">
                    <option value="active" <?= $cust['status'] === 'active' ? 'selected' : '' ?>>Aktif — boleh login & kirim permintaan</option>
                    <option value="pending" <?= $cust['status'] === 'pending' ? 'selected' : '' ?>>Menunggu — belum bisa login</option>
                    <option value="rejected" <?= $cust['status'] === 'rejected' ? 'selected' : '' ?>>Ditolak</option>
                </select>
            </label>
            <label>Catatan internal (terlihat admin saja)
                <input type="text" name="note" value="<?= e($cust['note']) ?>" maxlength="500">
            </label>
            <button class="btn btn-glow btn-sm" type="submit">💾 Simpan Status</button>
        </form>

        <form method="post" action="<?= u('/admin/pelanggan/hapus/' . (int)$cust['id']) ?>" style="margin-top:10px"
              onsubmit="return confirm('Hapus pelanggan ini BESERTA semua permintaannya? Tindakan ini tidak bisa dibatalkan.')">
            <?= csrf_field() ?>
            <button class="btn btn-sm btn-ghost" type="submit">🗑 Hapus Pelanggan</button>
        </form>
    </div>

    <div class="panel">
        <h2>🗂️ Riwayat Permintaan Penawaran (<?= count($quotes) ?>)</h2>
        <?php if (!$quotes): ?>
        <p class="muted" style="margin:6px 0">Belum ada permintaan dari pelanggan ini.</p>
        <?php else: ?>
        <div style="overflow-x:auto">
        <table class="a-table" style="min-width:640px">
            <thead><tr>
                <th>#</th><th>Subjek & Pesan</th><th>Status</th><th>Catatan Admin</th><th>Tanggal</th><th>Aksi</th>
            </tr></thead>
            <tbody>
            <?php foreach ($quotes as $q): ?>
            <tr>
                <td><?= (int)$q['id'] ?></td>
                <td>
                    <b><?= e($q['subject'] !== '' ? $q['subject'] : '(tanpa subjek)') ?></b>
                    <div class="muted small" style="white-space:pre-line"><?= e(mb_substr($q['message'], 0, 400)) ?></div>
                </td>
                <td><span class="p-status <?= $qCls[$q['status']] ?? '' ?>"><?= $qTxt[$q['status']] ?? e($q['status']) ?></span></td>
                <td class="muted small"><?= e($q['admin_note'] !== '' ? $q['admin_note'] : '—') ?></td>
                <td class="muted small"><?= e(substr((string)$q['created_at'], 0, 16)) ?></td>
                <td>
                    <form method="post" action="<?= u('/admin/pelanggan/quote/' . (int)$q['id']) ?>">
                        <?= csrf_field() ?>
                        <select name="status" class="sm">
                            <?php foreach (['baru', 'diproses', 'selesai'] as $qs): ?>
                            <option value="<?= $qs ?>" <?= $q['status'] === $qs ? 'selected' : '' ?>><?= $qTxt[$qs] ?></option>
                            <?php endforeach; ?>
                        </select>
                        <input type="text" name="admin_note" class="sm" placeholder="catatan…" maxlength="500" value="<?= e($q['admin_note']) ?>">
                        <button class="btn btn-sm btn-outline" type="submit">💾</button>
                    </form>
                </td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div>
        <?php endif; ?>
    </div>
</div>

<p style="margin-top:16px"><a class="btn btn-outline btn-sm" href="<?= u('/admin/pelanggan') ?>">← Kembali ke daftar</a></p>
