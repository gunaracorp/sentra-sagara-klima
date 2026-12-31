<?php
/** Admin layout — sidebar futuristik + konten */
$fl    = aflash();
$ar    = $GLOBALS['__aroute'] ?? '/';
$navItems = [
    ['/', '📊', t('a_dashboard')],
    ['/produk', '📦', t('a_products')],
    ['/bundling', '🎁', 'Bundling'],
    ['/kategori', '🗂️', t('a_categories')],
    ['/merek', '🏷️', t('a_brands')],
    ['/artikel', '📰', t('a_articles')],
    ['/halaman', '📄', t('a_pages')],
    ['/faq', '❓', t('a_faqs')],
    ['/testimoni', '⭐', t('a_testimonials')],
    ['/pesan', '✉️', t('a_messages')],
    ['/banner', '📢', 'Banner'],
    ['/feeds', '🛒', 'Feed Marketplace'],
    ['/penjualan', '💰', 'Penjualan'],
    ['/pelanggan', '🤝', 'Reseller'],
    ['/gudang', '🏬', t('a_branches')],
    ['/analitik', '📈', 'Analitik'],
    ['/heat', '🔥', 'Heatmap'],
    ['/pengunjung', '👥', 'Pengunjung'],
    ['/seo', '🚀', 'SEO Center'],
    ['/audit', '🧭', 'Log Aktivitas'],
    ['/logs', '🧾', 'Log Error'],
    ['/media', '🖼️', t('a_media')],
    ['/users', '👥', t('a_users')],
    ['/redirect', '↪️', t('a_redirects')],
    ['/pengaturan', '⚙️', t('a_settings')],
    ['/backup', '💾', t('a_backup')],
];
/* Editor (info & cs) hanya melihat: Dashboard, Produk, Media */
if (($GLOBALS['__admin_role'] ?? 'admin') !== 'admin') {
    $navItems = array_values(array_filter($navItems, fn($it) => in_array($it[0], ['/', '/produk', '/media'], true)));
}
$unread = 0;
try {
    $unread = (int)db()->query('SELECT COUNT(*) n FROM contact_messages WHERE is_read = 0')->fetch()['n'];
} catch (Throwable) {
}
?>
<!DOCTYPE html>
<html lang="<?= e(current_lang()) ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title>Admin — <?= e(setting('site_name')) ?></title>
<link rel="icon" type="image/png" href="/assets/img/brand/favicon-64.png">
<script>
/* Tema diterapkan SEBELUM CSS dimuat (anti kedipan) — default: CERAH (v1.14.0). */
try { document.documentElement.dataset.theme = localStorage.getItem('sagaraTheme') || 'light'; }
catch (e) { document.documentElement.dataset.theme = 'light'; }
</script>
<link rel="stylesheet" href="/assets/css/admin.css?v=<?= SSK_ASSET_VER ?>">
</head>
<body class="admin-body">
<div class="aurora" aria-hidden="true"><span class="orb orb-1"></span><span class="orb orb-2"></span></div>

<?php /* Staging environment (Roadmap #72) — penanda jelas agar konten staging tak tertukar */ ?>
<?php if (SSK_APP_ENV === 'staging'): ?>
<div style="background:#7a1f1f;color:#fff;text-align:center;padding:8px 14px;font-weight:800;letter-spacing:.04em">
    🧪 STAGING — <?= e(SSK_VERSION) ?> · seluruh halaman noindex · JANGAN isi data produksi di sini
</div>
<?php endif; ?>

<div class="admin-shell">
    <aside class="a-sidebar" id="aSidebar">
        <div class="a-brand">
            <img src="/assets/img/brand/logo.png" alt="" width="36" height="36">
            <div><strong>SAGARA<b>KLIMA</b></strong><small>CMS <?= e(SSK_VERSION) ?> · God Mode Nexus</small></div>
        </div>
        <nav class="a-nav">
            <?php foreach ($navItems as $item): [$path, $icon, $label] = $item;
                $active = $path === '/' ? $ar === '/' : str_starts_with($ar, $path); ?>
            <a href="<?= u('/admin' . $path) ?>" class="<?= $active ? 'active' : '' ?>">
                <span class="ico"><?= $icon ?></span><?= e($label) ?>
                <?php if ($path === '/pesan' && $unread > 0): ?><span class="a-badge"><?= $unread ?></span><?php endif; ?>
            </a>
            <?php endforeach; ?>
        </nav>
        <div class="a-side-foot">
            <a href="<?= u('/') ?>" target="_blank">🌐 <?= e(t('a_view_site')) ?></a>
            <a href="<?= u('/admin/logout') ?>">🚪 <?= e(t('a_logout')) ?></a>
        </div>
    </aside>

    <div class="a-main">
        <header class="a-topbar">
            <button class="a-burger" id="aBurger" aria-label="Menu">☰</button>
            <h1><?= e(t('a_welcome')) ?>, <?= e($_SESSION['admin_name'] ?? 'Admin') ?> 👋</h1>
            <?php /* Pencari produk global (v1.16.0 BEO EMAS) — ketik nama/SKU di mana saja → jump-to-edit */ ?>
            <div class="q-top-wrap">
                <input id="qTop" class="q-top" type="search" autocomplete="off" spellcheck="false"
                       placeholder="⌕ Cari produk — nama / SKU…" aria-label="Cari produk">
                <div class="q-top-dd" id="qTopDD" hidden></div>
            </div>
            <div class="a-top-right">
                <button class="theme-toggle" id="themeToggle" type="button"
                        title="Ganti tema terang / gelap" aria-label="Ganti tema">
                    <span id="themeIco">☀️</span>
                </button>
                <span class="a-dot ok"></span> MySQL <?= e(db_driver() === 'mysql' ? 'connected' : 'SQLite mode') ?>
            </div>
        </header>

        <main class="a-content">
            <?php if ($fl): ?>
            <div class="flash <?= $fl['ok'] ? 'flash-ok' : 'flash-err' ?>"><?= e($fl['msg']) ?></div>
            <?php endif; ?>
            <?= $content ?>
        </main>

        <footer class="a-foot">
            <small>SENTRA SAGARA KLIMA CMS <?= e(SSK_VERSION . ' «' . SSK_CODENAME . '»') ?> — PHP <?= e(PHP_VERSION) ?></small>
        </footer>
    </div>
</div>

<script>
document.getElementById('aBurger').addEventListener('click', function () {
    document.getElementById('aSidebar').classList.toggle('open');
});
/* Toggle tema terang/gelap (v1.14.0 GARUDA EMAS) — preferensi diingat di localStorage */
(function () {
    var tg = document.getElementById('themeToggle');
    var ico = document.getElementById('themeIco');
    if (!tg) { return; }
    function paint() {
        var dark = document.documentElement.dataset.theme === 'dark';
        if (ico) { ico.textContent = dark ? '🌙' : '☀️'; }
        tg.title = dark ? 'Ganti ke tema terang' : 'Ganti ke tema gelap';
    }
    paint();
    tg.addEventListener('click', function () {
        var cur = document.documentElement.dataset.theme === 'dark' ? 'light' : 'dark';
        document.documentElement.dataset.theme = cur;
        try { localStorage.setItem('sagaraTheme', cur); } catch (e) { /* private mode */ }
        paint();
    });
})();
/* Pencari produk global (v1.16.0) — debounce fetch JSON, pilih → edit.
   Navigasi keyboard: ↑ ↓ pilih, Enter buka, Esc tutup. */
(function () {
    var box = document.getElementById('qTop');
    var dd = document.getElementById('qTopDD');
    if (!box || !dd) { return; }
    var urlApi = <?= json_encode(u('/admin/cari-produk')) ?>;
    var urlEdit = <?= json_encode(u('/admin/produk/edit/')) ?>;
    var urlLihat = <?= json_encode(u('/produk/')) ?>;
    var tCari = null, hasilCari = [], pilihCari = -1;

    function esc(s) {
        return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
        });
    }
    function statusPill(st) {
        var cls = st === 'live' ? 'ok' : (st === 'draft' ? 'err' : 'warn');
        var lbl = st === 'live' ? 'Live' : (st === 'draft' ? 'Draft' : 'Terjadwal');
        return '<span class="pill ' + cls + '">' + lbl + '</span>';
    }
    function renderCari() {
        if (!hasilCari.length) {
            dd.innerHTML = '<div class="q-empty">Tidak ada produk yang cocok.</div>';
        } else {
            dd.innerHTML = hasilCari.map(function (r, i) {
                var img = r.img ? '<img src="' + esc(r.img) + '" alt="" loading="lazy">' : '<span class="q-noimg">▦</span>';
                return '<a class="q-item' + (i === pilihCari ? ' on' : '') + '" data-id="' + r.id + '" href="' + urlEdit + r.id + '">' +
                    img + '<span class="q-meta"><b>' + esc(r.name) + '</b>' +
                    '<small>' + (r.sku ? esc(r.sku) + ' · ' : '') + '/produk/' + esc(r.slug) + '</small></span>' +
                    statusPill(r.status) + '</a>';
            }).join('');
        }
        dd.hidden = false;
    }
    function tutupCari() { dd.hidden = true; pilihCari = -1; }
    function cari() {
        var q = box.value.trim();
        if (q.length < 2) { tutupCari(); return; }
        fetch(urlApi + '?q=' + encodeURIComponent(q), { headers: { 'Accept': 'application/json' } })
            .then(function (r) { return r.json(); })
            .then(function (arr) {
                hasilCari = Array.isArray(arr) ? arr : [];
                pilihCari = -1;
                renderCari();
            })
            .catch(function () { tutupCari(); });
    }
    box.addEventListener('input', function () {
        if (tCari) { clearTimeout(tCari); }
        tCari = setTimeout(cari, 300);
    });
    box.addEventListener('focus', function () { if (box.value.trim().length >= 2) { cari(); } });
    box.addEventListener('keydown', function (ev) {
        if (ev.key === 'Escape') { tutupCari(); box.blur(); return; }
        if (dd.hidden || !hasilCari.length) { return; }
        if (ev.key === 'ArrowDown') { ev.preventDefault(); pilihCari = Math.min(pilihCari + 1, hasilCari.length - 1); renderCari(); }
        else if (ev.key === 'ArrowUp') { ev.preventDefault(); pilihCari = Math.max(pilihCari - 1, 0); renderCari(); }
        else if (ev.key === 'Enter') {
            ev.preventDefault();
            var it = hasilCari[Math.max(0, pilihCari)];
            if (it) { window.location.href = urlEdit + it.id; }
        } else if (ev.key === 'Tab' && hasilCari.length && pilihCari >= 0) {
            window.location.href = urlEdit + hasilCari[pilihCari].id;
        }
    });
    dd.addEventListener('click', function (ev) {
        var a = ev.target.closest('.q-item');
        if (a) { tutupCari(); }
        else if (ev.target.closest('.q-open-site')) {
            ev.preventDefault();
            var it2 = hasilCari[pilihCari >= 0 ? pilihCari : 0];
            if (it2) { window.open(urlLihat + it2.slug, '_blank'); }
        }
    });
    document.addEventListener('click', function (ev) {
        if (!ev.target.closest('.q-top-wrap')) { tutupCari(); }
    });
})();
document.querySelectorAll('.a-confirm').forEach(function (f) {
    f.addEventListener('submit', function (ev) {
        if (!confirm(<?= json_encode(t('a_confirm_delete')) ?>)) ev.preventDefault();
    });
});
</script>
<?php if (preg_match('~^/(produk|artikel|halaman)/(baru|edit)~', $ar)): ?>
<script src="/assets/js/seo-analyzer.js?v=<?= SSK_ASSET_VER ?>"></script>
<?php endif; ?>
<?php /* Tag chips satu-per-satu + slug ⚡ + guard form (v1.9.9) — semua form entitas */ ?>
<?php if (preg_match('~^/(produk|artikel|halaman|kategori|merek)/(baru|edit)~', $ar)): ?>
<script src="/assets/js/tag-chips.js?v=<?= SSK_ASSET_VER ?>"></script>
<?php endif; ?>
</body>
</html>
