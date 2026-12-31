<?php
/**
 * Kartu produk — dipakai di home, katalog, related.
 * Variabel: $p (row produk + brand_name/brand_logo/category_slug)
 * Harga TIDAK ditampilkan (kebijakan PT Sentra Indoklima) — CTA WhatsApp.
 */
$img    = image_url(product_thumb($p)); /* thumb 400px bila tersedia (#14) */
/* Status ketersediaan (Roadmap #33) — ready|preorder|habis; baris lama = ready */
$avail  = (string)($p['availability'] ?? '') ?: 'ready';
$availL = ['ready' => t('avail_ready'), 'preorder' => t('avail_preorder'), 'habis' => t('avail_out')][$avail] ?? t('avail_ready');
?>
<article class="p-card reveal tilt" itemscope itemtype="https://schema.org/Product">
    <a class="p-media" href="<?= u('/produk/' . $p['slug']) ?>" itemprop="url">
        <img src="<?= e($img) ?>" alt="<?= e(tf($p, 'name')) ?> — ilustrasi produk" loading="lazy" decoding="async" width="400" height="300" itemprop="image">
        <?php if (!empty($p['is_new'])): ?><span class="p-badge b-new"><?= e(t('new_label')) ?></span>
        <?php elseif (!empty($p['badge'])): ?><span class="p-badge b-hot"><?= e($p['badge']) ?></span><?php endif; ?>
        <span class="p-brand"><?= e($p['brand_name'] ?? '') ?></span>
    </a>
    <button class="p-fav" type="button" data-fav
            data-sku="<?= e($p['sku']) ?>" data-slug="<?= e($p['slug']) ?>"
            data-name="<?= e(tf($p, 'name')) ?>" data-img="<?= e($img) ?>"
            data-brand="<?= e($p['brand_name'] ?? '') ?>"
            aria-label="<?= e(t('fav_add')) ?>" title="<?= e(t('fav_add')) ?>"><?= icon_svg('heart') ?></button>
    <button class="p-fav p-cmp" type="button" data-cmp
            data-sku="<?= e($p['sku']) ?>" data-slug="<?= e($p['slug']) ?>"
            data-name="<?= e(tf($p, 'name')) ?>"
            aria-label="<?= e(t('cmp_add')) ?>" title="<?= e(t('cmp_add')) ?>"><?= icon_svg('compare') ?></button>
    <div class="p-body">
        <h3 itemprop="name"><a href="<?= u('/produk/' . $p['slug']) ?>"><?= e(tf($p, 'name')) ?></a></h3>
        <p class="p-short"><?= e(excerpt_of(tf($p, 'short'), 70)) ?></p>
        <div class="p-meta">
            <span class="p-stock <?= $avail === 'ready' ? 'ok' : ($avail === 'habis' ? 'no' : 'pre') ?>"><?= e($availL) ?></span>
            <span class="p-quote"><?= icon_svg('tag') ?> <?= e(t('quote_note')) ?></span>
        </div>
        <div class="p-actions">
            <a class="btn btn-wa btn-sm" target="_blank" rel="noopener"
               href="<?= e(wa_link(setting('wa_number'), wa_order_text($p), true)) ?>"><?= icon_svg('wa') ?> <?= e(t('ask_price')) ?></a>
            <a class="btn btn-ghost btn-sm" href="<?= u('/produk/' . $p['slug']) ?>"><?= e(t('read_more')) ?></a>
            <button class="btn btn-cart btn-sm" type="button" data-add
                    data-sku="<?= e($p['sku']) ?>" data-slug="<?= e($p['slug']) ?>"
                    data-name="<?= e(tf($p, 'name')) ?>" data-img="<?= e($img) ?>"
                    data-ok="<?= e(t('cart_added')) ?>" aria-label="<?= e(t('cart_add')) ?>"><?= icon_svg('cart') ?></button>
        </div>
    </div>
</article>
