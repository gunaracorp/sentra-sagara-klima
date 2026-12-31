<?php
/** Portal Reseller (Roadmap #97) — landing + tab login/daftar.
 *  Pencatatan pelanggan grosir: TANPA harga publik, penawaran tetap via WhatsApp. */
$cust = customer_logged_in() ? customer_by_id((int)$_SESSION['customer_id']) : null;
$pflash = $pflash ?? null;
?>
<section class="section page-head">
    <div class="wrap">
        <nav class="crumbs"><a href="<?= u('/') ?>"><?= e(t('home')) ?></a> › <span><?= e(t('res_title')) ?></span></nav>
        <h1 class="page-title reveal"><?= e(t('res_title')) ?></h1>
        <p class="page-sub reveal"><?= e(t('res_desc')) ?></p>
    </div>
</section>

<section class="section">
    <div class="wrap">
        <?php if ($pflash): ?>
        <div class="flash <?= $pflash['ok'] ? 'flash-ok' : 'flash-err' ?>"><?= e($pflash['msg']) ?></div>
        <?php endif; ?>

        <?php if ($cust && $cust['status'] === 'active'): /* sudah login → langsung ke portal */ ?>
        <div class="res-hero-card reveal">
            <h2><?= e(t('res_welcome')) ?>, <?= e($cust['name']) ?> 👋</h2>
            <p><?= e(t('res_portal_hint')) ?></p>
            <a class="btn btn-glow btn-lg" href="<?= u('/reseller/portal') ?>"><?= e(t('res_open_portal')) ?> →</a>
        </div>
        <?php else: ?>

        <div class="res-grid">
            <div class="res-benefits reveal">
                <h2><?= e(t('res_benefit_title')) ?></h2>
                <ul class="res-benefit-list">
                    <li>🧾 <strong><?= e(t('res_benefit_1_t')) ?></strong> — <?= e(t('res_benefit_1')) ?></li>
                    <li>⚡ <strong><?= e(t('res_benefit_2_t')) ?></strong> — <?= e(t('res_benefit_2')) ?></li>
                    <li>📦 <strong><?= e(t('res_benefit_3_t')) ?></strong> — <?= e(t('res_benefit_3')) ?></li>
                    <li>🤝 <strong><?= e(t('res_benefit_4_t')) ?></strong> — <?= e(t('res_benefit_4')) ?></li>
                </ul>
                <p class="res-note"><?= e(t('res_note_policy')) ?></p>
            </div>

            <div class="res-forms reveal">
                <div class="res-tabs" role="tablist">
                    <button type="button" class="res-tab active" data-rtab="masuk"><?= e(t('res_login')) ?></button>
                    <button type="button" class="res-tab" data-rtab="daftar"><?= e(t('res_register')) ?></button>
                </div>

                <?php /* ── Tab 1: login ─────────────────────────────── */ ?>
                <form method="post" action="<?= u('/reseller') ?>" class="c-form res-form active" data-rform="masuk">
                    <?= csrf_field() ?>
                    <input type="hidden" name="act" value="masuk">
                    <input type="hidden" name="form_ts" value="<?= e((string)($_SESSION['portal_form_ts'] ?? '')) ?>">
                    <label><?= e(t('your_email')) ?> *
                        <input type="email" name="email" required maxlength="190" autocomplete="email">
                    </label>
                    <label><?= e(t('res_password')) ?> *
                        <input type="password" name="password" required maxlength="100" autocomplete="current-password">
                    </label>
                    <!-- honeypot anti-spam -->
                    <input type="text" name="website_url" class="hp-field" tabindex="-1" autocomplete="off" aria-hidden="true">
                    <button class="btn btn-glow btn-block" type="submit"><?= e(t('res_submit_login')) ?></button>
                    <p class="res-hint"><?= e(t('res_login_hint')) ?></p>
                </form>

                <?php /* ── Tab 2: daftar ─────────────────────────────── */ ?>
                <form method="post" action="<?= u('/reseller') ?>" class="c-form res-form" data-rform="daftar">
                    <?= csrf_field() ?>
                    <input type="hidden" name="act" value="daftar">
                    <input type="hidden" name="form_ts" value="<?= e((string)($_SESSION['portal_form_ts'] ?? '')) ?>">
                    <div class="c-row">
                        <label><?= e(t('your_name')) ?> *
                            <input type="text" name="name" required maxlength="120">
                        </label>
                        <label><?= e(t('res_company')) ?>
                            <input type="text" name="company" maxlength="190">
                        </label>
                    </div>
                    <div class="c-row">
                        <label><?= e(t('your_email')) ?> *
                            <input type="email" name="email" required maxlength="190" autocomplete="email">
                        </label>
                        <label><?= e(t('your_phone')) ?> *
                            <input type="tel" name="phone" required maxlength="40" placeholder="08...">
                        </label>
                    </div>
                    <label><?= e(t('res_password')) ?> *
                        <input type="password" name="password" required minlength="8" maxlength="100" autocomplete="new-password">
                        <small class="res-hint"><?= e(t('res_pwd_hint')) ?></small>
                    </label>
                    <!-- honeypot anti-spam -->
                    <input type="text" name="website_url" class="hp-field" tabindex="-1" autocomplete="off" aria-hidden="true">
                    <button class="btn btn-glow btn-block" type="submit"><?= e(t('res_submit_reg')) ?></button>
                    <p class="res-hint"><?= e(t('res_reg_hint')) ?></p>
                </form>
            </div>
        </div>
        <?php endif; ?>
    </div>
</section>
