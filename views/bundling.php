<?php
/** Daftar paket bundling (Roadmap #39) — kartu paket + jumlah komponen
 * Variabel: $bList */
?>
<section class="section page-head">
    <div class="wrap">
        <nav class="crumbs"><a href="<?= u('/') ?>"><?= e(t('home')) ?></a> › <span><?= e(t('bundling_title')) ?></span></nav>
        <h1 class="page-title reveal"><?= icon_svg('gift') ?> <?= e(t('bundling_title')) ?></h1>
        <p class="page-sub reveal"><?= e(t('bundling_desc')) ?></p>
    </div>
</section>

<section class="section">
    <div class="wrap">
        <?php if ($bList): ?>
        <div class="p-grid">
            <?php foreach ($bList as $b): $bImg = $b['image'] ? image_url((string)$b['image']) : '/assets/img/placeholder.webp'; ?>
            <article class="p-card bundle-card reveal tilt" itemscope itemtype="https://schema.org/ProductCollection">
                <a class="p-media" href="<?= u('/bundling/' . $b['slug']) ?>">
                    <img src="<?= e($bImg) ?>" alt="<?= e(tf($b, 'title')) ?> — paket bundling SENTRA SAGARA KLIMA" loading="lazy" decoding="async" width="400" height="300">
                    <?php if (!empty($b['badge'])): ?><span class="p-badge b-hot"><?= e($b['badge']) ?></span><?php endif; ?>
                    <span class="p-brand"><?= icon_svg('gift') ?> <?= e(sprintf(t('bundle_n_items'), (int)$b['n_items'])) ?></span>
                </a>
                <div class="p-body">
                    <h3 itemprop="name"><a href="<?= u('/bundling/' . $b['slug']) ?>"><?= e(tf($b, 'title')) ?></a></h3>
                    <p class="p-short"><?= e(excerpt_of(tf($b, 'short'), 80)) ?></p>
                    <div class="p-meta">
                        <span class="p-stock ok"><?= e(t('bundle_ready')) ?></span>
                        <span class="p-quote"><?= icon_svg('tag') ?> <?= e(t('quote_note')) ?></span>
                    </div>
                    <div class="p-actions">
                        <a class="btn btn-glow btn-sm" href="<?= u('/bundling/' . $b['slug']) ?>"><?= e(t('bundle_see')) ?></a>
                    </div>
                </div>
            </article>
            <?php endforeach; ?>
        </div>
        <?php else: ?>
        <p class="muted"><?= e(t('bundle_empty')) ?></p>
        <?php endif; ?>
    </div>
</section>
