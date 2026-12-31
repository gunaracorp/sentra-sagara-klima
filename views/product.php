<?php
/** Detail produk — galeri, spesifikasi, WhatsApp order, related
 * Variabel: $p, $related, $waText
 */
$imgs   = json_decode((string)($p['images'] ?? ''), true) ?: [];
/* SSK AI God Mode (step 84) — data untuk riwayat lihat + rekomendasi personal */
$__imgFirst = json_decode((string)($p['images'] ?? ''), true) ?: [];
$__sskView = ['sku' => (string)$p['sku'], 'name' => tf($p, 'name'),
    'img' => image_url($__imgFirst[0] ?? '/assets/img/placeholder.webp'),
    'url' => u('/produk/' . $p['slug'])];
echo '<script>window.SSK_VIEW=' . json_encode($__sskView, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) . ';window.SSK_BASE=' . json_encode(base_url()) . ';</script>';
$imgs   = array_map(fn($i) => image_url($i), $imgs);
if (!$imgs) {
    $imgs = ['/assets/img/placeholder.webp'];
}
$specs   = product_specs($p);
$feats   = product_features($p);
$comp    = json_decode((string)($p['compatible'] ?? ''), true) ?: [];
$ptags   = $ptags ?? [];   /* Roadmap #38 */
$stockBr = $stockBr ?? []; /* Roadmap #95 — stok per gudang aktif */
/* Status ketersediaan (Roadmap #33) */
$avail   = (string)($p['availability'] ?? '') ?: 'ready';
$availL  = ['ready' => t('avail_ready'), 'preorder' => t('avail_preorder'), 'habis' => t('avail_out')][$avail] ?? t('avail_ready');
?>
<section class="section page-head">
    <div class="wrap">
        <nav class="crumbs" aria-label="Breadcrumb">
            <a href="<?= u('/') ?>"><?= e(t('home')) ?></a> ›
            <a href="<?= u('/produk') ?>"><?= e(t('nav_products')) ?></a>
            <?php if (!empty($p['category_slug'])): ?> › <a href="<?= u('/kategori/' . $p['category_slug']) ?>"><?= e(tf($p, 'category_name')) ?></a><?php endif; ?>
            › <span><?= e(excerpt_of(tf($p, 'name'), 40)) ?></span>
        </nav>
    </div>
</section>

<section class="section product-detail">
    <div class="wrap pd-grid">
        <div class="pd-gallery reveal">
            <div class="pd-main-img" id="pdMain">
                <img src="<?= e($imgs[0]) ?>" alt="<?= e(tf($p, 'name')) ?> — ilustrasi produk" width="600" height="450" id="pdImgMain" fetchpriority="high" decoding="async">
                <button class="pd-zoom-btn" id="pdZoomBtn" type="button" aria-label="<?= e(t('zoom_open')) ?>" title="<?= e(t('zoom_open')) ?>"><?= icon_svg('zoom') ?></button>
            </div>
            <?php if (!empty($p['video_url'])): ?>
            <a class="pd-video-badge" href="<?= e($p['video_url']) ?>" target="_blank" rel="noopener">▶ <?= e(t('video_badge')) ?></a>
            <?php endif; ?>
            <?php if (count($imgs) > 1): ?>
            <div class="pd-thumbs">
                <?php foreach ($imgs as $i => $im): ?>
                <button class="pd-thumb <?= $i === 0 ? 'on' : '' ?>" data-src="<?= e($im) ?>" aria-label="Gambar <?= $i + 1 ?>">
                    <img src="<?= e($im) ?>" alt="<?= e(tf($p, 'name')) ?> — gambar <?= $i + 1 ?>" loading="lazy" decoding="async" width="80" height="60">
                </button>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>

        <div class="pd-info reveal">
            <div class="pd-topline">
                <a class="pd-brand-link" href="<?= u('/merek/' . ($p['brand_slug'] ?? '')) ?>">
                    <?php if (!empty($p['brand_logo'])): ?><img src="<?= e(image_url($p['brand_logo'])) ?>" alt="<?= e($p['brand_name']) ?>" width="60" height="30" loading="lazy"><?php endif; ?>
                    <span><?= e($p['brand_name'] ?? '') ?></span>
                </a>
                <span class="p-stock <?= $avail === 'ready' ? 'ok' : ($avail === 'habis' ? 'no' : 'pre') ?>"><?= e($availL) ?></span>
            </div>
            <h1 class="pd-title"><?= e(tf($p, 'name')) ?></h1>
            <p class="pd-short"><?= e(tf($p, 'short')) ?></p>

            <div class="pd-quote-box">
                <span class="pd-quote-label"><?= icon_svg('tag') ?> <?= e(t('quote_note')) ?></span>
                <p class="pd-quote-sub"><?= e(t('quote_sub')) ?></p>
                <div class="pd-quote-wa">
                    <a class="btn btn-glow btn-lg magnetic" target="_blank" rel="noopener"
                       href="<?= e(wa_link(setting('wa_number'), $waText, true)) ?>"><?= icon_svg('wa') ?> <?= e(t('btn_wa_order')) ?></a>
                    <button class="btn btn-outline btn-lg" type="button" data-add
                            data-sku="<?= e($p['sku']) ?>" data-slug="<?= e($p['slug']) ?>"
                            data-name="<?= e(tf($p, 'name')) ?>" data-img="<?= e($imgs[0]) ?>"
                            data-ok="<?= e(t('cart_added')) ?>"><?= icon_svg('cart') ?> <?= e(t('cart_add')) ?></button>
                    <a class="btn btn-outline btn-lg" href="tel:+<?= e(preg_replace('/\D/', '', setting('phone'))) ?>"><?= icon_svg('phone') ?> <?= e(t('btn_call')) ?></a>
                    <button class="btn btn-outline btn-lg" type="button" data-fav data-toggle
                            data-sku="<?= e($p['sku']) ?>" data-slug="<?= e($p['slug']) ?>"
                            data-name="<?= e(tf($p, 'name')) ?>" data-img="<?= e($imgs[0]) ?>"
                            data-brand="<?= e($p['brand_name'] ?? '') ?>"
                            data-on="<?= e(t('fav_remove')) ?>" data-off="<?= e(t('fav_add')) ?>">
                        <span class="fav-lbl"><?= e(t('fav_add')) ?></span></button>
                    <button class="btn btn-outline btn-lg" type="button" data-share
                            data-url="<?= e(base_url() . u('/produk/' . $p['slug'])) ?>"
                            data-title="<?= e(tf($p, 'name')) ?>"
                            data-ok="<?= e(t('share_copied')) ?>"><?= icon_svg('share') ?> <?= e(t('share_copy')) ?></button>
                </div>
                <ul class="pd-quote-list">
                    <li><?= e(t('quote_b1')) ?></li>
                    <li><?= e(t('quote_b2')) ?></li>
                    <li><?= e(t('quote_b3')) ?></li>
                </ul>
            </div>

            <dl class="pd-meta">
                <?php if (!empty($p['sku'])): ?><div><dt><?= e(t('sku')) ?></dt><dd><?= e($p['sku']) ?></dd></div><?php endif; ?>
                <?php if (!empty($p['warranty'])): ?><div><dt><?= e(t('warranty')) ?></dt><dd><?= e($p['warranty']) ?></dd></div><?php endif; ?>
                <div><dt><?= e(t('availability')) ?></dt><dd><?= e($availL) ?></dd></div>
                <div><dt><?= e(t('min_order')) ?></dt><dd><?= (int)$p['min_order'] ?> <?= e(t('unit_' . ($p['unit'] ?: 'unit'))) ?></dd></div>
                <?php if ($stockBr): ?>
                <div><dt><?= icon_svg('building') ?> <?= e(t('stock_branch')) ?></dt><dd class="pd-branches">
                    <?php $sbOut = []; foreach ($stockBr as $sb) {
                        $sbOut[] = e($sb['name']) . ' (' . ($sb['qty'] > 0 ? e((string)$sb['qty']) : '0') . ' ' . e(t('unit_' . ($p['unit'] ?: 'unit'))) . ')';
                    } ?>
                    <?= implode(' · ', $sbOut) ?>
                </dd></div>
                <?php endif; ?>
                <?php if (!empty($p['category_name_id'])): ?>
                <div><dt><?= e(t('category')) ?></dt><dd><a href="<?= u('/kategori/' . $p['category_slug']) ?>"><?= e(tf($p, 'category_name')) ?></a></dd></div>
                <?php endif; ?>
            </dl>
            <p class="pd-ship-note"><?= e(setting('shipping_note_' . current_lang())) ?></p>
            <?php /* Paket bundling yang memuat produk ini (Roadmap #39) — cross-sell hemat */ if (!empty($pdBundles)): ?>
            <div class="pd-bundles">
                <span class="pd-tags-l"><?= icon_svg('gift') ?> <?= e(t('bundle_cross_title')) ?>:</span>
                <?php foreach ($pdBundles as $pb): ?>
                <a class="chip chip-bundle" href="<?= u('/bundling/' . $pb['slug']) ?>">
                    <?= icon_svg('gift') ?> <?= e(tf($pb, 'title')) ?> · <?= e(sprintf(t('bundle_n_items'), (int)$pb['n_items'])) ?>
                </a>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
            <?php /* Tag produk bebas (Roadmap #38) — chip → kluster /tag/<slug> */ if ($ptags): ?>
            <div class="pd-tags">
                <span class="pd-tags-l"><?= e(t('tag_label')) ?>:</span>
                <?php foreach ($ptags as $tg): ?>
                <a class="chip" href="<?= u('/tag/' . $tg['slug']) ?>">#<?= e($tg['name']) ?></a>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<?php if ($feats || $specs || tf($p, 'desc')): ?>
<section class="section alt">
    <div class="wrap pd-cols">
        <div class="pd-desc reveal">
            <h2><?= e(t('description')) ?></h2>
            <div class="markdown"><?= markdown(tf($p, 'desc')) ?></div>
            <?php if ($feats): ?>
            <h2><?= e(t('features')) ?></h2>
            <ul class="feat-list">
                <?php foreach ($feats as $ft): ?><li><?= e((string)$ft) ?></li><?php endforeach; ?>
            </ul>
            <?php endif; ?>
        </div>
        <?php if ($specs): ?>
        <div class="pd-specs reveal">
            <h2><?= e(t('spec')) ?></h2>
            <table class="spec-table">
                <?php foreach ($specs as $k => $v): ?>
                <tr><th><?= e((string)$k) ?></th><td><?= e((string)$v) ?></td></tr>
                <?php endforeach; ?>
            </table>
            <?php if ($comp): ?>
            <h2><?= e(t('compatible')) ?></h2>
            <div class="comp-chips">
                <?php foreach ($comp as $cm): ?><span class="chip"><?= e((string)$cm) ?></span><?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>
        <?php endif; ?>
    </div>
</section>
<?php endif; ?>

<?php /* Baru dilihat (Roadmap #44) — dirender klien dari localStorage */ ?>
<section class="section" id="recentSec" hidden>
    <div class="wrap">
        <header class="sec-head reveal"><h2><?= e(t('recent_title')) ?></h2></header>
        <div class="p-grid" id="recentWrap"
             data-sku="<?= e($p['sku']) ?>" data-slug="<?= e($p['slug']) ?>"
             data-name="<?= e(tf($p, 'name')) ?>" data-img="<?= e($imgs[0]) ?>"
             data-brand="<?= e($p['brand_name'] ?? '') ?>"></div>
    </div>
</section>

<?php if ($related): ?>
<section class="section">
    <div class="wrap">
        <header class="sec-head reveal"><h2><?= e(t('related')) ?></h2></header>
        <div class="p-grid">
            <?php foreach ($related as $p) {
                require SSK_ROOT . '/views/partials/product-card.php';
            } ?>
        </div>
    </div>
</section>
<?php endif; ?>

<div class="pd-lightbox" id="pdLightbox" hidden aria-modal="true" role="dialog" aria-label="<?= e(t('zoom_open')) ?>">
    <button class="pdl-close" type="button" aria-label="Tutup">×</button>
    <div class="pdl-stage"><img id="pdlImg" src="" alt=""></div>
    <p class="pdl-hint"><?= e(t('zoom_hint')) ?></p>
</div>

<script>
document.querySelectorAll('.pd-thumb').forEach(function (b) {
    b.addEventListener('click', function () {
        document.getElementById('pdImgMain').src = b.dataset.src;
        document.querySelectorAll('.pd-thumb').forEach(function (x) { x.classList.remove('on'); });
        b.classList.add('on');
    });
});
</script>
