<?php
/**
 * SENTRA SAGARA KLIMA CMS — Bottom navigation mobile (Roadmap #81)
 * Home · Produk · Keranjang · Favorit · WA — tampil hanya < 901px (CSS),
 * status aktif mengikuti route, badge keranjang & favorit diupdate sagara.js.
 */
$pathNow = $GLOBALS['__route_path'] ?? '/';
$on      = function (string $p) use ($pathNow): string {
    return $pathNow === $p || str_starts_with($pathNow, $p . '/') ? ' on' : '';
};
$prodOn = (str_starts_with($pathNow, '/produk') || str_starts_with($pathNow, '/kategori') || str_starts_with($pathNow, '/merek')) ? ' on' : '';
?>
<nav class="bottom-nav" aria-label="Navigasi cepat">
    <a href="<?= u('/') ?>" class="<?= $pathNow === '/' ? 'on' : '' ?>"><?= icon_svg('home') ?><span><?= e(t('nav_home')) ?></span></a>
    <a href="<?= u('/produk') ?>" class="<?= $prodOn ?>"><?= icon_svg('box') ?><span><?= e(t('nav_products')) ?></span></a>
    <a href="<?= u('/keranjang') ?>" class="<?= $on('/keranjang') ?>"><?= icon_svg('cart') ?><span><?= e(t('nav_cart')) ?></span><b class="cart-badge bn-badge" style="display:none">0</b></a>
    <a href="<?= u('/favorit') ?>" class="<?= $on('/favorit') ?>"><?= icon_svg('heart') ?><span><?= e(t('fav_label')) ?></span><b class="fav-badge bn-badge" style="display:none">0</b></a>
    <a class="bn-wa" target="_blank" rel="noopener" href="<?= e(wa_link(setting('wa_number'), t('hero_sub'), true)) ?>"><?= icon_svg('wa') ?><span>WA</span></a>
</nav>
