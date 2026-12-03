<?php // Admin: REST API v1 — kelola API key (step 70)
/** @var array $keys */ ?>
<div class="adm-head">
  <h1>🔑 REST API v1</h1>
  <form method="post" class="adm-actions" style="gap:8px">
    <?= csrf_field() ?>
    <input type="hidden" name="act" value="gen">
    <input name="name" placeholder="Nama key (mis. Aplikasi Stok)" required>
    <button class="btn btn-primary">+ Generate Key</button>
  </form>
</div>
<div class="panel">
  <p class="dim">Autentikasi: header <code>X-API-Key</code> (atau <code>?key=</code> untuk testing). Key disimpan sebagai hash — plaintext hanya tampil <b>sekali</b> saat dibuat.</p>
  <p class="dim">Endpoint:
    <code>GET <?= e(url('/api/v1/products')) ?>?page=1&amp;per_page=25&amp;brand=daikin&amp;category=kompresor&amp;q=scroll</code> ·
    <code>GET …/api/v1/products/{slug}</code> ·
    <code>GET …/api/v1/brands</code> ·
    <code>GET …/api/v1/categories</code> ·
    <code>GET …/api/v1/articles</code>
  </p>
  <table class="tbl tbl-list">
    <thead><tr><th>Nama</th><th>Prefix</th><th>Status</th><th>Terakhir dipakai</th><th>Dibuat</th><th class="ta-r">Aksi</th></tr></thead>
    <tbody>
    <?php if (!$keys): ?>
      <tr><td colspan="6" class="dim ta-c">Belum ada API key — generate di atas.</td></tr>
    <?php endif; ?>
    <?php foreach ($keys as $k): ?>
      <tr>
        <td><?= e((string)$k['name']) ?></td>
        <td><code><?= e((string)$k['prefix']) ?>…</code></td>
        <td><span class="pill <?= $k['active'] ? 'pill-selesai' : 'pill-batal' ?>"><?= $k['active'] ? 'Aktif' : 'Nonaktif' ?></span></td>
        <td class="dim"><?= e((string)($k['last_used_at'] ?? '—')) ?></td>
        <td class="dim"><?= e(substr((string)$k['created_at'], 0, 16)) ?></td>
        <td class="ta-r nowrap">
          <?php if ($k['active']): ?>
            <form method="post" style="display:inline"><?= csrf_field() ?>
              <input type="hidden" name="act" value="revoke"><input type="hidden" name="kid" value="<?= (int)$k['id'] ?>">
              <button class="btn btn-ghost btn-sm">Revoke</button>
            </form>
          <?php endif; ?>
          <form method="post" style="display:inline" data-del-key="<?= (int)$k['id'] ?>"><?= csrf_field() ?>
            <input type="hidden" name="act" value="del"><input type="hidden" name="kid" value="<?= (int)$k['id'] ?>">
            <button class="btn btn-danger btn-sm">🗑</button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>
<script>
document.querySelectorAll('[data-del-key]').forEach(f => f.addEventListener('submit', e => {
  if (!confirm('Hapus API key ini permanen?')) e.preventDefault();
}));
</script>
