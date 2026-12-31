<?php
/**
 * Keranjang Penawaran → WhatsApp (Roadmap #41).
 * Item disimpan di localStorage; pesan WA dirakit di sisi klien.
 * Variabel: — ( kontak WA dirender sebagai JSON di data-contacts )
 */
$waContacts = array_values(array_filter([
    setting('wa_name_1') ? ['n' => setting('wa_name_1'), 'v' => setting('wa_number_1')] : null,
    setting('wa_name_2') ? ['n' => setting('wa_name_2'), 'v' => setting('wa_number_2')] : null,
]));
if (!$waContacts) {
    $waContacts = [['n' => 'SENTRA SAGARA KLIMA', 'v' => setting('wa_number')]];
}
?>
<section class="section page-head">
    <div class="wrap">
        <nav class="crumbs"><a href="<?= u('/') ?>"><?= e(t('home')) ?></a> › <span><?= e(t('cart_title')) ?></span></nav>
        <h1 class="page-title reveal"><?= icon_svg('cart') ?> <?= e(t('cart_title')) ?></h1>
        <p class="page-sub reveal"><?= e(t('cart_desc')) ?></p>
    </div>
</section>

<section class="section">
    <div class="wrap">
        <div class="cart-wrap" id="cartWrap"
             data-contacts='<?= e(json_encode($waContacts, JSON_UNESCAPED_UNICODE)) ?>'
             data-empty="<?= e(t('cart_empty')) ?>">
            <div class="cart-table" id="cartTable"></div>
            <aside class="cart-side">
                <label for="cartNote"><strong><?= e(t('cart_note')) ?></strong></label>
                <textarea id="cartNote" rows="3" maxlength="600" placeholder="<?= e(t('cart_note_ph')) ?>"></textarea>
                <div class="cart-actions">
                    <a class="btn btn-ghost btn-sm" href="<?= u('/produk') ?>">← <?= e(t('cart_continue')) ?></a>
                    <button class="btn btn-outline btn-sm" id="cartClear" type="button"><?= e(t('cart_clear')) ?></button>
                </div>
                <h3><?= e(t('cart_send_via')) ?></h3>
                <div class="cart-wa-list" id="cartWaList"></div>
                <p class="cart-tip"><?= e(t('cart_tip')) ?></p>
            </aside>
        </div>
    </div>
</section>
