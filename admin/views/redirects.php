<?php
/**
 * SENTRA SAGARA KLIMA CMS — Redirect Manager (Roadmap #21)
 * Uji URL langsung · Import CSV (maks 500) · Log 404 jadi redirect 1-klik.
 * Buat/hapus 1 redirect tetap lewat form generik (/redirect/baru, /redirect/hapus).
 */
$test = $test ?? null;
?>
<h1 style="margin:0 0 4px">↪️ Redirect Manager</h1>
<p class="muted" style="margin-top:0">Uji URL langsung, import massal dari CSV, dan ubah log 404 menjadi redirect — semua untuk menjaga SEO saat struktur URL berubah (Roadmap #21).</p>

<div class="form-grid">
    <div class="panel">
        <h2>🧪 Uji URL Langsung</h2>
        <form method="get" action="<?= u('/admin/redirect') ?>" class="a-form">
            <label>Path yang diuji<input type="text" name="test" value="<?= e((string)($test['from'] ?? '')) ?>" placeholder="/produk-lama atau /kategori/lama"></label>
            <button class="btn btn-glow" type="submit">Cek Sekarang</button>
        </form>
        <?php if ($test): ?>
        <table class="seo-t" style="margin-top:10px">
            <tr><th>Pemeriksaan</th><th>Hasil</th></tr>
            <tr><td>Redirect di database</td>
                <td><?= $test['db'] ? '✔ ' . e((string)$test['db']['type']) . ' → <code>' . e((string)$test['db']['to_path']) . '</code>' : '<span class="sc-bad">✘ tidak terdaftar</span>' ?></td></tr>
            <tr><td>Respons HTTP server</td>
                <td><?= $test['http'] ? '<code>' . e((string)$test['http']) . '</code>' : '— tidak terjangkau (cek domain/site_url)' ?></td></tr>
            <tr><td>Header Location</td>
                <td><?= $test['loc'] ? '<code>' . e((string)$test['loc']) . '</code>' : '—' ?></td></tr>
        </table>
        <?php endif; ?>
    </div>

    <div class="panel">
        <h2>📥 Import CSV (maks 500 baris)</h2>
        <p class="muted small">Format per baris: <code>from_path,to_path[,301|302]</code> — baris diawali <code>#</code> diabaikan; duplikat otomatis dilewati.</p>
        <form method="post" action="<?= u('/admin/redirect/import') ?>" class="a-form">
            <?= csrf_field() ?>
            <textarea name="csv" rows="8" placeholder="/produk-ac-lama,/produk/ac-baru
/katalog-split,/kategori/ac-split,301"># komentar</textarea>
            <button class="btn btn-glow" type="submit">📥 Import Sekarang</button>
        </form>
    </div>

    <div class="panel">
        <h2>🕵️ Dari Log 404 (<?= count($notfound) ?> teratas)</h2>
        <p class="muted small">URL yang sering 404 layak diarahkan. Klik "Buat Redirect" lalu isi tujuannya.</p>
        <?php if (!$notfound): ?>
        <p class="muted">Log 404 kosong — bersih! ✨</p>
        <?php else: ?>
        <table class="seo-t">
            <tr><th>Path</th><th>Hits</th><th></th></tr>
            <?php foreach ($notfound as $n): ?>
            <tr>
                <td><code><?= e(mb_strimwidth((string)$n['path'], 0, 40, '…')) ?></code></td>
                <td><b><?= (int)$n['hits'] ?></b></td>
                <td><a class="btn btn-sm" href="<?= u('/admin/redirect/baru') ?>?dari=<?= urlencode((string)$n['path']) ?>">➕ Buat Redirect</a></td>
            </tr>
            <?php endforeach; ?>
        </table>
        <?php endif; ?>
    </div>

    <div class="panel">
        <h2>📋 Daftar Redirect (<?= count($items) ?>)</h2>
        <?php if (!$items): ?>
        <p class="muted">Belum ada redirect terdaftar.</p>
        <?php else: ?>
        <table class="seo-t">
            <tr><th>Dari</th><th>Ke</th><th>Tipe</th><th></th></tr>
            <?php foreach ($items as $it): ?>
            <tr>
                <td><code><?= e((string)$it['from_path']) ?></code></td>
                <td><code><?= e((string)$it['to_path']) ?></code></td>
                <td><?= (int)$it['type'] ?></td>
                <td>
                    <a class="btn btn-sm" href="<?= u('/admin/redirect/test?test=' . urlencode((string)$it['from_path'])) ?>">🧪</a>
                    <form method="post" action="<?= u('/admin/redirect/hapus/' . (int)$it['id']) ?>" class="a-confirm" style="display:inline"><?= csrf_field() ?>
                        <button class="btn btn-sm" type="submit">🗑</button>
                    </form>
                </td>
            </tr>
            <?php endforeach; ?>
        </table>
        <?php endif; ?>
        <p style="margin-top:10px"><a class="btn btn-glow" href="<?= u('/admin/redirect/baru') ?>">➕ Redirect Baru</a></p>
    </div>
</div>
