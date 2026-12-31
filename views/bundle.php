<?php
/** Detail paket bundling (Roadmap #39) — komponen SKU + qty, CTA WhatsApp
 * Variabel: $bnd, $bItems, $bWa */
$bImg = $bnd['image'] ? image_url((string)$bnd['image']) : '/assets/img/placeholder.webp';
$totalQty = 0;
foreach ($bItems as $bi) {
    $totalQty += (int)$bi['item_qty'];
}
?>
<section class="section page-head">
    <div class="wrap">
        <nav class="crumbs" aria-label="Breadcrumb">
            <a href="<?= u('/') ?>"><?= e(t('home')) ?></a> ›
            <a href="<?= u('/bundling') ?>"><?= e(t('bundling_title')) ?></a>
            › <span><?= e(excerpt_of(tf($bnd, 'title'), 40)) ?></span>
        </nav>
    </div>
</section>

<section class="section product-detail">
    <div class="wrap pd-grid">
        <div class="pd-gallery reveal">
            <div class="pd-main-img">
                <img src="<?= e($bImg) ?>" alt="<?= e(tf($bnd, 'title')) ?> — paket bundling" width="600" height="450" fetchpriority="high" decoding="async">
            </div>
        </div>

        <div class="pd-info reveal">
            <div class="pd-topline">
                <span class="p-stock ok"><?= icon_svg('gift') ?> <?= e(t('bundling_title')) ?></span>
                <?php if (!empty($bnd['badge'])): ?><span class="p-badge b-hot"><?= e($bnd['badge']) ?></span><?php endif; ?>
            </div>
            <h1 class="pd-title"><?= e(tf($bnd, 'title')) ?></h1>
            <p class="pd-short"><?= e(tf($bnd, 'short')) ?></p>

            <div class="pd-quote-box">
                <span class="pd-quote-label"><?= icon_svg('tag') ?> <?= e(t('quote_note')) ?></span>
                <p class="pd-quote-sub"><?= e(t('bundle_quote_sub')) ?></p>
                <div class="pd-quote-wa">
                    <a class="btn btn-glow btn-lg magnetic" target="_blank" rel="noopener"
                       href="<?= e(wa_link(setting('wa_number'), $bWa, true)) ?>"><?= icon_svg('wa') ?> <?= e(t('bundle_btn_wa')) ?></a>
                    <a class="btn btn-outline btn-lg" href="tel:+<?= e(preg_replace('/\D/', '', setting('phone'))) ?>"><?= icon_svg('phone') ?> <?= e(t('btn_call')) ?></a>
                </div>
                <ul class="pd-quote-list">
                    <li><?= e(t('quote_b1')) ?></li>
                    <li><?= e(t('quote_b2')) ?></li>
                    <li><?= e(t('bundle_b3')) ?></li>
                </ul>
            </div>

            <dl class="pd-meta">
                <div><dt><?= icon_svg('box') ?> <?= e(t('bundle_items_l')) ?></dt><dd><?= count($bItems) ?> SKU · <?= (int)$totalQty ?> unit</dd></div>
                <div><dt><?= e(t('availability')) ?></dt><dd><?= e(t('bundle_ready')) ?></dd></div>
            </dl>
            <p class="pd-ship-note"><?= e(setting('shipping_note_' . current_lang())) ?></p>
        </div>
    </div>
</section>

<?php if ($bItems): ?>
<section class="section alt">
    <div class="wrap">
        <header class="sec-head reveal"><h2><?= e(t('bundle_components')) ?></h2></header>
        <div class="p-grid">
            <?php foreach ($bItems as $bi): $p = $bi; ?>
            <article class="p-card reveal tilt" itemscope itemtype="https://schema.org/Product">
                <a class="p-media" href="<?= u('/produk/' . $p['slug']) ?>">
                    <img src="<?= e(image_url(product_thumb($p))) ?>" alt="<?= e(tf($p, 'name')) ?> — komponen paket" loading="lazy" decoding="async" width="400" height="300" itemprop="image">
                    <span class="p-brand"><?= e($p['brand_name'] ?? '') ?></span>
                    <span class="p-badge b-new">×<?= (int)$p['item_qty'] ?></span>
                </a>
                <div class="p-body">
                    <h3 itemprop="name"><a href="<?= u('/produk/' . $p['slug']) ?>"><?= e(tf($p, 'name')) ?></a></h3>
                    <p class="p-short">SKU <strong><?= e((string)$p['sku']) ?></strong> · <?= e(excerpt_of(tf($p, 'short'), 60)) ?></p>
                    <div class="p-actions">
                        <a class="btn btn-ghost btn-sm" href="<?= u('/produk/' . $p['slug']) ?>"><?= e(t('read_more')) ?></a>
                    </div>
                </div>
            </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>
