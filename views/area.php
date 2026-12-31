<?php
/**
 * Area layanan pengiriman — 38 provinsi + 514 kabupaten/kota (Roadmap data wilayah resmi).
 * Grid provinsi server-rendered (SEO); daftar kab/kota di-render klien dari /assets/data/wilayah.json.
 */
$provN = 38; $kabN = 514;
?>
<section class="section page-head">
    <div class="wrap">
        <nav class="crumbs"><a href="<?= u('/') ?>"><?= e(t('home')) ?></a> › <span><?= e(t('nav_area')) ?></span></nav>
        <h1 class="page-title reveal"><?= e(t('area_title')) ?></h1>
        <p class="page-sub reveal"><?= e(t('area_desc')) ?></p>
    </div>
</section>

<section class="section">
    <div class="wrap">
        <div class="area-stats reveal">
            <div class="stat-chip"><b>38</b><span><?= e(t('area_prov')) ?></span></div>
            <div class="stat-chip"><b>514</b><span><?= e(t('area_kab')) ?></span></div>
            <div class="stat-chip"><b>24 jam</b><span><?= e(t('area_respon')) ?></span></div>
        </div>

        <div class="area-search reveal">
            <input type="search" id="areaSearch" placeholder="<?= e(t('area_search')) ?>"
                   autocomplete="off" aria-label="<?= e(t('area_search')) ?>">
        </div>

        <div class="area-grid" id="areaGrid" data-empty="<?= e(t('area_notfound')) ?>">
            <?php for ($i = 0; $i < 38; $i++): ?>
            <div class="area-card skeleton" style="--d:<?= $i % 12 ?>"></div>
            <?php endfor; ?>
        </div>

        <p class="area-note reveal"><?= e(t('area_note')) ?></p>
    </div>
</section>

<script type="application/ld+json">
<?= json_encode([
    '@context'   => 'https://schema.org',
    '@type'      => 'BreadcrumbList',
    'itemListElement' => [
        ['@type' => 'ListItem', 'position' => 1, 'name' => t('home'), 'item' => base_url() . u('/')],
        ['@type' => 'ListItem', 'position' => 2, 'name' => t('area_title'), 'item' => base_url() . u('/area-layanan')],
    ],
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?>
</script>

<script>
/* Area layanan — muat JSON sekali, render klien; pencarian instan (t: area-layanan) */
(function () {
    var grid = document.getElementById('areaGrid'),
        inp  = document.getElementById('areaSearch'),
        DATA = null, open = {};
    function esc(s) { var d = document.createElement('div'); d.textContent = s; return d.innerHTML; }
    function render() {
        var q = (inp.value || '').trim().toLowerCase();
        var html = '', shown = 0;
        DATA.p.forEach(function (p, i) {
            var list = p.k;
            var matchProv = !q || p.n.toLowerCase().indexOf(q) >= 0;
            var hits = q ? list.filter(function (k) { return k.toLowerCase().indexOf(q) >= 0; }) : [];
            if (q && !matchProv && !hits.length) return;
            shown++;
            var isOpen = q ? true : !!open[i];
            html += '<div class="area-card' + (isOpen ? ' on' : '') + '" data-i="' + i + '">'
                 + '<button class="area-head" type="button" aria-expanded="' + isOpen + '">'
                 + '<span class="area-name">' + esc(p.n) + '</span>'
                 + '<span class="area-count">' + (q && hits.length ? hits.length : list.length) + '</span>'
                 + '</button>'
                 + '<div class="area-list">' + (q && hits.length ? hits : list)
                        .map(function (k) { return '<span class="area-item">' + esc(k) + '</span>'; }).join('')
                 + '</div></div>';
        });
        grid.innerHTML = shown ? html : '<p class="area-empty">' + esc(grid.dataset.empty) + '</p>';
        grid.querySelectorAll('.area-head').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var card = btn.parentElement, i = card.dataset.i;
                open[i] = !open[i];
                card.classList.toggle('on', !!open[i]);
                btn.setAttribute('aria-expanded', open[i] ? 'true' : 'false');
            });
        });
    }
    fetch((window.SSK && window.SSK.base || '') + '/assets/data/wilayah.json')
        .then(function (r) { return r.json(); })
        .then(function (d) { DATA = d; grid.classList.remove('loading'); render(); })
        .catch(function () { grid.innerHTML = ''; });
    var timer = null;
    inp.addEventListener('input', function () {
        clearTimeout(timer);
        timer = setTimeout(render, 120);
    });
})();
</script>
