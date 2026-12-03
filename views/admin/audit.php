<?php // Admin: audit log — siapa mengubah apa, kapan (step 67)
/** @var array $logs, string $fa */ ?>
<div class="adm-head"><h1>🔒 Audit Log</h1>
  <form class="adm-search" method="get" style="margin:0">
    <input type="hidden" name="p" value="audit">
    <input name="action" value="<?= e($fa) ?>" placeholder="Filter action (mis. login, bulk_, api_)">
    <button class="btn btn-ghost btn-sm">Filter</button>
  </form>
</div>
<div class="panel panel-flush">
<table class="tbl tbl-list">
  <thead><tr><th>Waktu</th><th>Pengguna</th><th>Action</th><th>Objek</th><th>Detail</th><th>IP</th></tr></thead>
  <tbody>
  <?php if (!$logs): ?>
    <tr><td colspan="6" class="dim ta-c">Belum ada aktivitas tercatat.</td></tr>
  <?php endif; ?>
  <?php foreach ($logs as $l): ?>
    <tr>
      <td class="nowrap dim"><?= e(substr((string)$l['created_at'], 0, 16)) ?></td>
      <td><?= e((string)$l['user_name']) ?></td>
      <td><code><?= e((string)$l['action']) ?></code></td>
      <td class="dim"><?= e((string)$l['entity']) ?><?= $l['entity_id'] ? ' #' . (int)$l['entity_id'] : '' ?></td>
      <td class="dim"><?= e(excerpt((string)$l['detail'], 80)) ?></td>
      <td class="dim nowrap"><?= e((string)$l['ip']) ?></td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>
</div>
<p class="dim" style="margin-top:8px">200 aktivitas terakhir ditampilkan. Tercatat otomatis: login (sukses/gagal/2FA), setup, CRUD & bulk produk, status pesanan, pengaturan, import, export, API key, backup.</p>
