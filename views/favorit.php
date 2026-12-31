<?php
/**
 * SENTRA SAGARA KLIMA CMS — Halaman Favorit (wishlist tanpa login, Roadmap #43)
 * Shell statis SEO-friendly; kartu produk dirender klien oleh sagara.js
 * dari localStorage (`sagara_fav_v1`) + /api/produk (dinamis) atau
 * assets/search-index.json (demo statis).
 */
?>
<section class="section page-head">
    <div class="wrap">
        <nav class="crumbs" aria-label="Breadcrumb">
            <a href="<?= u('/') ?>"><?= e(t('home')) ?></a> › <span><?= e(t('fav_title')) ?></span>
        </nav>
        <h1 class="page-title reveal"><?= icon_svg('heart') ?> <?= e(t('fav_title')) ?></h1>
        <p class="page-sub reveal"><?= e(t('fav_desc')) ?></p>
    </div>
</section>
<section class="section catalog">
    <div class="wrap">
        <div class="p-grid" id="favGrid" aria-live="polite"></div>
        <div class="empty-state reveal" id="favEmpty" hidden>
            <span class="empty-icon"><?= icon_svg('heart') ?></span>
            <p><?= e(t('fav_empty')) ?></p>
            <a class="btn btn-outline" href="<?= u('/produk') ?>"><?= e(t('cart_continue')) ?></a>
        </div>
    </div>
</section>
