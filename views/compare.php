<?php
/** Perbandingan produk (Roadmap #32) — tabel spesifikasi berdampingan.
 * Konten dirender klien: daftar SKU dari localStorage (sagara_cmp_v1)
 * di-fetch dari /api/v1/produk/{slug}.json. Tidak ada harga (kebijakan). */
?>
<section class="section page-head">
    <div class="wrap">
        <nav class="crumbs">
            <a href="<?= u('/') ?>"><?= e(t('home')) ?></a> ›
            <a href="<?= u('/produk') ?>"><?= e(t('nav_products')) ?></a> ›
            <span><?= e(t('cmp_title')) ?></span>
        </nav>
        <h1 class="page-title reveal"><?= icon_svg('compare') ?> <?= e(t('cmp_title')) ?></h1>
        <p class="page-sub reveal"><?= e(t('cmp_desc')) ?></p>
    </div>
</section>

<section class="section">
    <div class="wrap">
        <div id="cmpWrap" hidden>
            <div class="cmp-scroll a-scroll" style="margin-bottom:16px">
                <table class="a-table" id="cmpTable"></table>
            </div>
            <button class="btn btn-ghost btn-sm" type="button" id="cmpClear"><?= icon_svg('trash') ?> <?= e(t('cmp_clear')) ?></button>
        </div>
        <div class="empty-state reveal" id="cmpEmpty">
            <span class="empty-icon"><?= icon_svg('compare') ?></span>
            <p><?= e(t('cmp_empty')) ?></p>
            <a class="btn btn-outline" href="<?= u('/produk') ?>"><?= e(t('nav_products')) ?> →</a>
        </div>
    </div>
</section>
