<?php
/** Katalog produk — filter facet + grid + pagination
 * Variabel: $f (filter), $items, $total, $pages, $page, $cats, $brands, $cat?, $brand?
 */
/* $cat & $brand opsional — hanya diisi route /kategori/<slug> dan /merek/<slug>.
   Tanpa default ini, closure use() di bawah memicu "Undefined variable"
   di semua halaman /produk (audit runtime 2026-12-11). */
$cat   = $cat ?? null;
$brand = $brand ?? null;
$tag   = $tag ?? null;   /* Roadmap #38 — landing /tag/<slug> */
$facets = $facets ?? ['tipe' => [], 'refrigerant' => []];
$title = !empty($cat) ? tf($cat, 'name') : (!empty($brand) ? $brand['name'] : (!empty($tag) ? 'Koleksi ' . $tag['name'] : t('catalog_title')));
$buildUrl = function (array $extra = []) use ($f, $cat, $brand, $tag): string {
    $q = array_filter([
        'q'        => $f['q'] ?? '',
        'kategori' => $f['kategori'] ?? ($cat['slug'] ?? ''),
        'merek'    => $f['merek'] ?? ($brand['slug'] ?? ''),
        'tag'      => $f['tag'] ?? ($tag['slug'] ?? ''),
        'avail'    => $f['avail'] ?? '',
        'tipe'     => $f['tipe'] ?? '',
        'ref'      => $f['ref'] ?? '',
        'sort'     => $f['sort'] ?? 'terbaru',
        'p'        => $extra['p'] ?? '',
        'lang'     => current_lang() !== 'id' ? current_lang() : '',
    ], fn($v) => $v !== '' && $v !== null);
    if (!empty($extra['unset'])) {
        foreach ($extra['unset'] as $un) {
            unset($q[$un]);
        }
    }
    return u('/produk', $q);
};
?>
<section class="section page-head">
    <div class="wrap">
        <nav class="crumbs" aria-label="Breadcrumb">
            <a href="<?= u('/') ?>"><?= e(t('home')) ?></a> ›
            <a href="<?= u('/produk') ?>"><?= e(t('nav_products')) ?></a>
            <?php if (!empty($cat) || !empty($brand) || !empty($tag)): ?> › <span><?= e($title) ?></span><?php endif; ?>
        </nav>
        <h1 class="page-title reveal"><?= e($title) ?></h1>
        <?php if (!empty($cat) && tf($cat, 'desc')): ?><p class="page-sub reveal"><?= e(tf($cat, 'desc')) ?></p><?php endif; ?>
        <?php if (!empty($brand) && tf($brand, 'desc')): ?><p class="page-sub reveal"><?= e(tf($brand, 'desc')) ?></p><?php endif; ?>
        <?php if (!empty($tag)): ?><p class="page-sub reveal"><?= e(t('tag_desc')) ?></p><?php endif; ?>
        <p class="show-count"><?= e(sprintf(t('showing'), count($items), $total)) ?></p>
    </div>
</section>

<section class="section catalog">
    <div class="wrap catalog-grid">
        <!-- Filter sidebar -->
        <aside class="filter-box reveal" id="filterBox">
            <form method="get" action="<?= u('/produk') ?>" id="filterForm">
                <?php if (current_lang() !== 'id'): ?><input type="hidden" name="lang" value="<?= e(current_lang()) ?>"><?php endif; ?>
                <div class="f-group">
                    <label for="fq"><?= e(t('nav_search')) ?></label>
                    <input id="fq" type="search" name="q" value="<?= e($f['q'] ?? '') ?>" placeholder="<?= e(t('search_placeholder')) ?>">
                </div>

                <div class="f-group">
                    <label><?= e(t('filter_category')) ?></label>
                    <div class="f-chips">
                        <a class="chip <?= empty($cat) && empty($f['kategori']) ? 'on' : '' ?>" href="<?= $buildUrl(['unset' => ['kategori', 'p']]) ?>"><?= e(t('filter_all')) ?></a>
                        <?php foreach ($cats as $c): ?>
                        <a class="chip <?= ($f['kategori'] ?? '') === $c['slug'] ? 'on' : '' ?>" href="<?= u('/kategori/' . $c['slug']) ?>"><?= e(tf($c, 'name')) ?></a>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="f-group">
                    <label><?= e(t('filter_brand')) ?></label>
                    <select name="merek" id="fmerek" onchange="this.form.submit()">
                        <option value=""><?= e(t('filter_all')) ?></option>
                        <?php foreach ($brands as $b): ?>
                        <option value="<?= e($b['slug']) ?>" <?= ($f['merek'] ?? '') === $b['slug'] ? 'selected' : '' ?>><?= e($b['name']) ?> (<?= (int)$b['product_count'] ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="f-group">
                    <label><?= e(t('filter_availability')) ?></label>
                    <select name="avail" onchange="this.form.submit()">
                        <option value=""><?= e(t('filter_all')) ?></option>
                        <option value="ready" <?= ($f['avail'] ?? '') === 'ready' ? 'selected' : '' ?>><?= e(t('avail_ready')) ?></option>
                        <option value="preorder" <?= ($f['avail'] ?? '') === 'preorder' ? 'selected' : '' ?>><?= e(t('avail_preorder')) ?></option>
                        <option value="habis" <?= ($f['avail'] ?? '') === 'habis' ? 'selected' : '' ?>><?= e(t('avail_out')) ?></option>
                    </select>
                </div>

                <?php /* Facet spesifikasi (Roadmap #31): tipe & refrigerant dari kolom specs */ ?>
                <?php if (!empty($facets['tipe'])): ?>
                <div class="f-group">
                    <label><?= e(t('facet_tipe')) ?></label>
                    <select name="tipe" onchange="this.form.submit()">
                        <option value=""><?= e(t('filter_all')) ?></option>
                        <?php foreach ($facets['tipe'] as $tv => $tn): ?>
                        <option value="<?= e((string)$tv) ?>" <?= ($f['tipe'] ?? '') === (string)$tv ? 'selected' : '' ?>><?= e((string)$tv) ?> (<?= (int)$tn ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <?php endif; ?>
                <?php if (!empty($facets['refrigerant'])): ?>
                <div class="f-group">
                    <label><?= e(t('facet_refrigerant')) ?></label>
                    <select name="ref" onchange="this.form.submit()">
                        <option value=""><?= e(t('filter_all')) ?></option>
                        <?php foreach ($facets['refrigerant'] as $rv => $rn): ?>
                        <option value="<?= e((string)$rv) ?>" <?= ($f['ref'] ?? '') === (string)$rv ? 'selected' : '' ?>><?= e((string)$rv) ?> (<?= (int)$rn ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <?php endif; ?>

                <div class="f-group">
                    <label><?= e(t('filter_sort')) ?></label>
                    <select name="sort" onchange="this.form.submit()">
                        <?php foreach (sort_options() as $k => $label): ?>
                        <option value="<?= e($k) ?>" <?= ($f['sort'] ?? '') === $k ? 'selected' : '' ?>><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <button class="btn btn-glow btn-block" type="submit"><?= e(t('filter_apply')) ?></button>
                <a class="btn btn-ghost btn-block" href="<?= u('/produk') ?>"><?= e(t('filter_reset')) ?></a>
                <button class="btn btn-ghost btn-block" type="button" data-share
                        data-ok="<?= e(t('share_copied')) ?>"><?= icon_svg('share') ?> <?= e(t('share_filter')) ?></button>
            </form>
        </aside>

        <!-- Grid produk -->
        <div class="catalog-main">
            <?php /* Banner promo posisi katalog (Roadmap #69) */ $kbanners = banners_active('katalog', 2); if ($kbanners): ?>
            <div class="banner-strip">
                <?php foreach ($kbanners as $bn): ?>
                <a class="banner-card" href="<?= e((string)$bn['url'] !== '' ? u((string)$bn['url']) : u('/produk')) ?>">
                    <?php if (!empty($bn['image'])): ?><img src="<?= e(image_url((string)$bn['image'])) ?>" alt="<?= e((string)$bn['title']) ?>" loading="lazy" decoding="async" width="1200" height="220"><?php endif; ?>
                    <span class="banner-t"><?= e((string)$bn['title']) ?></span>
                </a>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
            <?php if ($items): ?>
            <div class="p-grid">
                <?php foreach ($items as $p) {
                    require SSK_ROOT . '/views/partials/product-card.php';
                } ?>
            </div>
            <?php if ($pages > 1): ?>
            <nav class="pagination" aria-label="Pagination">
                <?php for ($i = 1; $i <= $pages; $i++): ?>
                <a class="pg <?= $i === $page ? 'on' : '' ?>" href="<?= $buildUrl(['p' => $i]) ?>"><?= $i ?></a>
                <?php endfor; ?>
            </nav>
            <?php endif; ?>
            <?php else: ?>
            <div class="empty-state reveal">
                <span class="empty-icon"><?= icon_svg('search') ?></span>
                <p><?= e(t('no_results')) ?></p>
                <a class="btn btn-outline" href="<?= u('/produk') ?>"><?= e(t('filter_reset')) ?></a>
            </div>
            <?php endif; ?>
            <div class="p-grid grid-skeleton" id="gridSkeleton" hidden aria-hidden="true">
                <?php for ($i = 0; $i < 12; $i++): ?>
                <div class="sk-card"><div class="sk-img"></div><div class="sk-ln w80"></div><div class="sk-ln w60"></div><div class="sk-ln w40"></div></div>
                <?php endfor; ?>
            </div>
        </div>
    </div>
</section>

<?php /* FAQ per kategori + JSON-LD FAQPage (Roadmap #60) */ if (!empty($kfaqs)): ?>
<section class="section alt" id="faq-kategori">
    <div class="wrap narrow">
        <header class="sec-head reveal">
            <h2><?= e(t('sec_faq')) ?></h2>
        </header>
        <div class="faq-list">
            <?php foreach ($kfaqs as $i => $fq): ?>
            <details class="faq-item reveal" <?= $i === 0 ? 'open' : '' ?>>
                <summary><?= e(tf($fq, 'question')) ?><span class="faq-x">+</span></summary>
                <div class="faq-a"><p><?= e(tf($fq, 'answer')) ?></p></div>
            </details>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>
