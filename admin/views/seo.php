<?php
/** SEO Center — perangkat SEO setara RankMath:
 *  skor on-page semua konten, verifikasi mesin pencari, robots.txt,
 *  ping sitemap, monitor 404. Khusus super admin. */
$f    = fn(bool $ok) => $ok ? '<span class="sc-ok">✔</span>' : '<span class="sc-bad">✘</span>';
$cls  = fn(int $s) => $s >= 80 ? 'ok' : ($s >= 50 ? 'mid' : 'bad');
$worst = function (array $sc): string {
    $fails = array_values(array_filter($sc['checks'], fn($c) => !$c[1]));
    if (!$fails) return '— semua pemeriksaan lolos —';
    return e(implode(' · ', array_column($fails, 0)));
};
$cntProdOk = count(array_filter($prodScores, fn($s) => $s['score'] >= 80));
$cntArtOk  = count(array_filter($artScores, fn($s) => $s['score'] >= 80));
$gsc  = e(setting('seo_gsc_verify'));
$bing = e(setting('seo_bing_verify'));
$yx   = e(setting('seo_yandex_verify'));
$rb   = e(setting('seo_robots_custom'));
$robotsActive = robots_txt();
?>
<h1 style="margin:0 0 4px">🚀 SEO Center</h1>
<p class="muted" style="margin-top:0">Perangkat SEO setara RankMath: skor on-page otomatis seluruh konten, verifikasi mesin pencari, kontrol robots.txt, ping sitemap, dan monitor 404 — semuanya dalam satu dashboard.</p>

<div class="form-grid">
    <div class="panel">
        <h2>📊 Skor SEO Produk — terburuk dulu (<?= $cntProdOk ?>/<?= count($prodScores) ?> sudah ≥ 80)</h2>
        <table class="seo-t">
            <tr><th>Produk</th><th>Skor</th><th>Perlu diperbaiki</th></tr>
            <?php foreach (array_slice($prodScores, 0, 15) as $s): ?>
            <tr>
                <td><a href="<?= u('/admin/produk/edit/' . $s['id']) ?>"><?= e(mb_strimwidth($s['name'] ?: $s['slug'], 0, 40, '…')) ?></a></td>
                <td><span class="score <?= $cls($s['score']) ?>"><?= $s['score'] ?></span></td>
                <td class="muted small"><?= $worst($s) ?></td>
            </tr>
            <?php endforeach; ?>
        </table>
    </div>

    <div class="panel">
        <h2>📰 Skor SEO Artikel — terburuk dulu (<?= $cntArtOk ?>/<?= count($artScores) ?> sudah ≥ 80)</h2>
        <table class="seo-t">
            <tr><th>Artikel</th><th>Skor</th><th>Perlu diperbaiki</th></tr>
            <?php foreach (array_slice($artScores, 0, 15) as $s): ?>
            <tr>
                <td><a href="<?= u('/admin/artikel/edit/' . $s['id']) ?>"><?= e(mb_strimwidth($s['name'] ?: $s['slug'], 0, 40, '…')) ?></a></td>
                <td><span class="score <?= $cls($s['score']) ?>"><?= $s['score'] ?></span></td>
                <td class="muted small"><?= $worst($s) ?></td>
            </tr>
            <?php endforeach; ?>
        </table>
    </div>

    <div class="panel">
        <h2>🔎 Verifikasi Mesin Pencari & Analytics</h2>
        <p class="muted">Ambil kode verifikasi dari Search Console / Bing Webmaster / Yandex, tempel di sini — meta tag otomatis muncul di semua halaman. GA4 & Pixel cukup di menu Pengaturan.</p>
        <form method="post" action="<?= u('/admin/seo/simpan') ?>" class="a-form">
            <?= csrf_field() ?>
            <label>Google Search Console (isi content)<input type="text" name="seo_gsc_verify" value="<?= $gsc ?>" placeholder="google-site-verification: ..."></label>
            <label>Bing Webmaster (msvalidate.01)<input type="text" name="seo_bing_verify" value="<?= $bing ?>" placeholder="..."></label>
            <label>Yandex Webmaster<input type="text" name="seo_yandex_verify" value="<?= $yx ?>" placeholder="..."></label>
            <label>robots.txt kustom (kosongkan = aturan bawaan cerdas)<textarea name="seo_robots_custom" rows="6" placeholder="User-agent: *&#10;Allow: /&#10;..."><?= $rb ?></textarea></label>
            <label>Crawl-delay detik (Roadmap #9 — kosong = tanpa delay, maks 30)<input type="number" name="seo_robots_delay" min="0" max="30" value="<?= e(setting('seo_robots_delay')) ?>" placeholder="mis. 5"></label>
            <label>Blokir scraper SEO agresif (Semrush/Ahrefs/MJ12 dll — Roadmap #9)
                <select name="seo_robots_block_scrapers">
                    <option value="1" <?= setting('seo_robots_block_scrapers') !== '0' ? 'selected' : '' ?>>Blokir (disarankan — hemat bandwidth hosting)</option>
                    <option value="0" <?= setting('seo_robots_block_scrapers') === '0' ? 'selected' : '' ?>>Izinkan semua</option>
                </select></label>
            <button class="btn btn-glow" type="submit">💾 Simpan Pengaturan SEO</button>
        </form>
        <details style="margin-top:10px"><summary class="muted">Lihat robots.txt aktif saat ini</summary>
            <pre class="seo-pre"><?= $robotsActive ?></pre>
        </details>
    </div>

    <div class="panel">
        <h2>📡 Sitemap & Ping Mesin Pencari</h2>
        <p class="muted">Sitemap <b><?= (int)$smFiles ?> berkas</b> otomatis (Roadmap #18): <a href="<?= u('/sitemap-index.xml') ?>" target="_blank">sitemap-index.xml</a> →
            <a href="<?= u('/sitemap.xml') ?>" target="_blank">sitemap.xml</a> (core), <a href="<?= u('/sitemap-produk-1.xml') ?>" target="_blank">sitemap-produk-1..N.xml</a> (5.000 SKU/berkas — siap 20.000+), dan
            <a href="<?= u('/sitemap-gambar.xml') ?>" target="_blank">sitemap-gambar.xml</a> (Google Images, #25). Setelah banyak konten baru, pingingkan mesin pencari:</p>
        <form method="post" action="<?= u('/admin/seo/ping') ?>"><?= csrf_field() ?>
            <button class="btn" type="submit">🔔 Ping Google + Bing</button>
        </form>
        <p class="muted small">Ganti <b>site_url</b> di Pengaturan agar ping & canonical memakai domain produksi.</p>
    </div>

    <div class="panel">
        <h2>🧭 Validator Hreflang &amp; Canonical (Roadmap #22)</h2>
        <p class="muted">Periksa 7 halaman kunci × 3 bahasa langsung dari domain aktif — bandingkan <code>&lt;link rel="canonical"&gt;</code> dan daftar hreflang dengan nilai yang seharusnya.</p>
        <p><a class="btn" href="<?= u('/admin/seo?validasi=1') ?>">⚡ Jalankan Validasi Sekarang</a></p>
        <?php if ($hrefReport !== null): ?>
        <p class="muted small">Domain uji: <code><?= e($hrefReport['base']) ?></code> —
            <?= $hrefReport['all_ok'] ? '<span class="sc-ok">✔ SEMUA OK</span>' : '<span class="sc-bad">✘ ada ketidakcocokan</span>' ?>
            (<?= count($hrefReport['rows']) ?> halaman diperiksa)</p>
        <table class="seo-t">
            <tr><th>Path</th><th>Bahasa</th><th>HTTP</th><th>Canonical</th><th>Hreflang</th></tr>
            <?php foreach ($hrefReport['rows'] as $rw): ?>
            <tr>
                <td><code><?= e((string)$rw['path']) ?></code></td>
                <td><?= e(strtoupper((string)$rw['lang'])) ?></td>
                <td><?= $rw['http_ok'] ? '<span class="sc-ok">✔</span>' : '<span class="sc-bad">✘</span>' ?></td>
                <td><?= $rw['canon_ok'] ? '<span class="sc-ok">✔</span>' : '<span class="sc-bad">✘ ' . e(mb_strimwidth((string)$rw['canon_actual'], 0, 44, '…')) . '</span>' ?></td>
                <td><?= $rw['alts_ok'] ? '<span class="sc-ok">✔ 4 pasang</span>' : '<span class="sc-bad">✘ ' . count($rw['alts_actual']) . '/4</span>' ?></td>
            </tr>
            <?php endforeach; ?>
        </table>
        <?php endif; ?>
    </div>

    <div class="panel">
        <h2>🕵️ Monitor 404 (<?= count($notfound) ?> URL teratas)</h2>
        <p class="muted">URL rusak yang dikunjungi pengunjung/bot. Perbaiki lewat menu Redirect (301) agar SEO tidak bocor.</p>
        <?php if (!$notfound): ?>
        <p class="muted">Belum ada log 404 — bersih! ✨</p>
        <?php else: ?>
        <table class="seo-t">
            <tr><th>Path</th><th>Hits</th><th>Terakhir</th><th>Referrer</th></tr>
            <?php foreach ($notfound as $n): ?>
            <tr>
                <td><code><?= e(mb_strimwidth((string)$n['path'], 0, 44, '…')) ?></code></td>
                <td><b><?= (int)$n['hits'] ?></b></td>
                <td class="muted small"><?= e(mb_strimwidth((string)$n['last_at'], 0, 19, '')) ?></td>
                <td class="muted small"><?= e(mb_strimwidth((string)$n['referrer'], 0, 30, '…')) ?: '—' ?></td>
            </tr>
            <?php endforeach; ?>
        </table>
        <form method="post" action="<?= u('/admin/seo/404-bersih') ?>" class="a-confirm" style="margin-top:8px"><?= csrf_field() ?>
            <button class="btn" type="submit">🧹 Bersihkan Log</button>
        </form>
        <?php endif; ?>
    </div>
</div>

<style>
.seo-t { width: 100%; border-collapse: collapse; font-size: .86rem; }
.seo-t td, .seo-t th { padding: 7px 8px; border-bottom: 1px solid rgba(148,163,184,.18); text-align: left; vertical-align: top; }
.seo-t a { color: #7dd3fc; }
.score { display: inline-block; min-width: 46px; text-align: center; border-radius: 9px; padding: 3px 7px; font-weight: 700; }
.score.ok { background: #052e16; color: #4ade80; }
.score.mid { background: #422006; color: #facc15; }
.score.bad { background: #450a0a; color: #f87171; }
.sc-ok { color: #4ade80; } .sc-bad { color: #f87171; }
.seo-pre { background: #0b1120; border: 1px solid rgba(148,163,184,.25); border-radius: 10px; padding: 10px; font-size: .78rem; overflow: auto; color: #93c5fd; }
.small { font-size: .74rem; }
</style>
