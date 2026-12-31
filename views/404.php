<?php
/** Halaman 404 */
?>
<section class="section">
    <div class="wrap narrow center-404">
        <div class="empty-state reveal">
            <span class="empty-icon big">🛰️</span>
            <h1 class="page-title">404 — <?= e(t('not_found_title')) ?></h1>
            <p><?= e(t('not_found_desc')) ?></p>
            <div class="hero-cta">
                <a class="btn btn-glow" href="<?= u('/') ?>"><?= e(t('not_found_back')) ?></a>
                <a class="btn btn-outline" target="_blank" rel="noopener" href="<?= e(wa_link(setting('wa_number'))) ?>"><?= icon_svg('wa') ?> WhatsApp</a>
            </div>
        </div>
    </div>
</section>
