<?php
/**
 * Footer storefront v1.9.3 «UNGU BIRU» — deep violet + band legal 4 entitas.
 * Identitas: SENTRA SAGARA KLIMA = Sagara Klima, merek dagang anak usaha PT Sentra Indoklima
 * (berkiprah di dunia kompresor sejak 2007).
 * Atribusi: website oleh digiman.id (PT Digital Bisnis Manajemen) ·
 * hosting & domain juraganwebsite.web.id · legalitas pusatperizinan.com
 * (PT Top Konsultan Internasional).
 */
$wa1 = setting('wa_name_1') ? ['n' => setting('wa_name_1'), 'v' => setting('wa_number_1')] : null;
$wa2 = setting('wa_name_2') ? ['n' => setting('wa_name_2'), 'v' => setting('wa_number_2')] : null;
$wa3 = setting('wa_name_3') ? ['n' => setting('wa_name_3'), 'v' => setting('wa_number_3')] : null;
?>
<footer class="site-footer">
    <div class="wrap footer-grid">
        <div class="f-col f-about reveal">
            <a href="<?= u('/') ?>" class="brand">
                <img src="/assets/img/brand/logo.png" alt="SENTRA SAGARA KLIMA — Sagara Klima" width="40" height="40" loading="lazy">
                <span class="brand-text"><strong>SAGARA<b>KLIMA</b></strong></span>
            </a>
            <small class="f-brandline"><?= e(t('f_brandline')) ?></small>
            <p><?= e(t('footer_about')) ?></p>
            <div class="f-social">
                <?php if (setting('instagram')): ?><a href="<?= e(setting('instagram')) ?>" target="_blank" rel="noopener" aria-label="Instagram"><?= icon_svg('ig') ?></a><?php endif; ?>
                <?php if (setting('facebook')): ?><a href="<?= e(setting('facebook')) ?>" target="_blank" rel="noopener" aria-label="Facebook"><?= icon_svg('fb') ?></a><?php endif; ?>
                <?php if (setting('tiktok')): ?><a href="<?= e(setting('tiktok')) ?>" target="_blank" rel="noopener" aria-label="TikTok"><?= icon_svg('tt') ?></a><?php endif; ?>
                <a href="<?= e(wa_link(setting('wa_number'))) ?>" target="_blank" rel="noopener" aria-label="WhatsApp"><?= icon_svg('wa') ?></a>
            </div>
        </div>

        <nav class="f-col reveal" aria-label="<?= e(t('footer_links')) ?>">
            <h4><?= e(t('footer_links')) ?></h4>
            <a href="<?= u('/produk') ?>"><?= e(t('nav_products')) ?></a>
            <a href="<?= u('/area-layanan') ?>"><?= e(t('nav_area')) ?></a>
            <a href="<?= u('/artikel') ?>"><?= e(t('nav_articles')) ?></a>
            <a href="<?= u('/tentang-kami') ?>"><?= e(t('footer_about_us')) ?></a>
            <a href="<?= u('/kontak') ?>"><?= e(t('nav_contact')) ?></a>
            <a href="<?= u('/reseller') ?>"><?= e(t('res_title')) ?></a>
            <?php foreach (array_slice(all_categories(), 0, 4) as $c): ?>
            <a href="<?= u('/kategori/' . $c['slug']) ?>"><?= e(tf($c, 'name')) ?></a>
            <?php endforeach; ?>
        </nav>

        <div class="f-col reveal">
            <h4><?= e(t('footer_contact')) ?></h4>
            <p><?= icon_svg('pin') ?> <?= e(setting('address')) ?></p>
            <p><?= icon_svg('clock') ?> <?= e(setting('business_hours')) ?></p>
            <p><?= icon_svg('phone') ?> <a href="tel:+<?= e(preg_replace('/\D/', '', setting('phone'))) ?>"><?= e(setting('phone')) ?></a></p>
            <p><?= icon_svg('mail') ?> <a href="mailto:<?= e(setting('email')) ?>"><?= e(setting('email')) ?></a></p>
        </div>

        <div class="f-col reveal">
            <h4><?= e(t('our_contacts')) ?></h4>
            <?php foreach (array_filter([$wa1, $wa2, $wa3]) as $wc): ?>
            <p><?= icon_svg('chat') ?> <a target="_blank" rel="noopener" href="<?= e(wa_link($wc['v'])) ?>"><?= e($wc['n']) ?> — <?= e($wc['v']) ?></a></p>
            <?php endforeach; ?>
            <p class="f-pay"><?= e(t('footer_payments')) ?></p>
        </div>
    </div>

    <div class="footer-legal">
        <div class="wrap">
            <p class="f-legal-title"><?= e(t('f_legal_title')) ?></p>
            <div class="f-legal-band">
                <div class="f-badge">
                    <b><?= icon_svg('building') ?> PT Sentra Indoklima</b>
                    <span><?= e(t('f_parent_desc')) ?></span>
                </div>
                <div class="f-badge">
                    <b><?= icon_svg('file') ?> <a href="https://digiman.id" target="_blank" rel="noopener">digiman.id</a></b>
                    <span><?= e(t('f_web_desc')) ?></span>
                </div>
                <div class="f-badge">
                    <b><?= icon_svg('globe') ?> <a href="https://juraganwebsite.web.id" target="_blank" rel="noopener">juraganwebsite.web.id</a></b>
                    <span><?= e(t('f_host_desc')) ?></span>
                </div>
                <div class="f-badge">
                    <b><?= icon_svg('shield') ?> <a href="https://www.pusatperizinan.com" target="_blank" rel="noopener">pusatperizinan.com</a></b>
                    <span><?= e(t('f_legal_desc')) ?></span>
                </div>
            </div>
        </div>
    </div>

    <div class="footer-bottom wrap">
        <small><?= e(sprintf(t('footer_rights'), date('Y'))) ?></small>
        <small><span id="kunjunganBadge" hidden></span> <a href="/sitemap.xml">Sitemap</a> · <a href="/feed.xml">RSS</a> · <a href="/llms.txt">LLM</a> · <?= e(SSK_VERSION . ' «' . SSK_CODENAME . '»') ?></small>
    </div>
</footer>
