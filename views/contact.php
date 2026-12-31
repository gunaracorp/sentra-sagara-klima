<?php
/** Kontak — form pesan + kartu kontak resmi Sentra Sagara Klima */
$flash = $_SESSION['contact_flash'] ?? null;
unset($_SESSION['contact_flash']);
$contacts = array_filter([
    setting('wa_name_1') ? ['n' => setting('wa_name_1'), 'v' => setting('wa_number_1')] : null,
    setting('wa_name_2') ? ['n' => setting('wa_name_2'), 'v' => setting('wa_number_2')] : null,
    setting('wa_name_3') ? ['n' => setting('wa_name_3'), 'v' => setting('wa_number_3')] : null,
]);
?>
<section class="section page-head">
    <div class="wrap">
        <nav class="crumbs"><a href="<?= u('/') ?>"><?= e(t('home')) ?></a> › <span><?= e(t('nav_contact')) ?></span></nav>
        <h1 class="page-title reveal"><?= e(t('contact_title')) ?></h1>
        <p class="page-sub reveal"><?= e(t('contact_sub')) ?></p>
    </div>
</section>

<section class="section">
    <div class="wrap contact-grid">
        <div class="contact-form-wrap reveal">
            <h2><?= e(t('contact_form')) ?></h2>
            <?php if ($flash): ?>
            <div class="flash <?= $flash['ok'] ? 'flash-ok' : 'flash-err' ?>"><?= e($flash['msg']) ?></div>
            <?php endif; ?>
            <form method="post" action="<?= u('/kontak') ?>" class="c-form" id="contactForm">
                <?= csrf_field() ?>
                <div class="c-row">
                    <label><?= e(t('your_name')) ?> *
                        <input type="text" name="name" required maxlength="120">
                    </label>
                    <label><?= e(t('your_phone')) ?> *
                        <input type="tel" name="phone" required maxlength="40" placeholder="08...">
                    </label>
                </div>
                <div class="c-row">
                    <label><?= e(t('your_email')) ?>
                        <input type="email" name="email" maxlength="190">
                    </label>
                    <label><?= e(t('subject')) ?>
                        <input type="text" name="subject" maxlength="200">
                    </label>
                </div>
                <label><?= e(t('message')) ?> *
                    <textarea name="message" rows="5" required maxlength="4000"></textarea>
                </label>
                <!-- honeypot anti-spam: field tersembunyi, bot mengisinya -->
                <input type="text" name="website_url" class="hp-field" tabindex="-1" autocomplete="off" aria-hidden="true">
                <!-- time-trap anti-spam: token waktu render form (Roadmap #3) -->
                <input type="hidden" name="form_ts" value="<?= e((string)($_SESSION['contact_form_ts'] ?? '')) ?>">
                <button class="btn btn-glow btn-lg btn-block" type="submit" id="sendBtn"><?= e(t('send')) ?></button>
            </form>
            <?php /* Demo static (GitHub Pages): submit → WhatsApp pre-filled; mode PHP tetap POST server */ ?>
            <script>
            (function () {
                var f = document.getElementById('contactForm');
                if (!f) return;
                f.addEventListener('submit', function (e) {
                    var KB = window.SSK || {};
                    if (!KB.staticSite) return;              /* mode PHP asli: submit normal ke server */
                    e.preventDefault();
                    var v = function (n) { var el = f.querySelector('[name="' + n + '"]'); return el ? el.value.trim() : ''; };
                    if (v('website_url')) { return; }         /* honeypot terisi = bot, abaikan */
                    var wa = String(KB.waNumber || '').replace(/\D/g, '');
                    if (!wa) { return; }
                    var msg = 'Halo SENTRA SAGARA KLIMA, saya ' + (v('name') || '-') +
                        '\nTelepon/WhatsApp: ' + (v('phone') || '-') +
                        (v('email') ? '\nEmail: ' + v('email') : '') +
                        (v('subject') ? '\nSubjek: ' + v('subject') : '') +
                        '\n\nPesan:\n' + (v('message') || '-');
                    window.open('https://wa.me/' + wa + '?text=' + encodeURIComponent(msg), '_blank');
                    f.reset();
                });
            })();
            </script>
        </div>

        <aside class="contact-info reveal">
            <div class="info-card">
                <h3><?= icon_svg('pin') ?> <?= e(t('visit_us')) ?></h3>
                <p><?= e(setting('office_name')) ?><br><?= e(setting('address')) ?></p>
                <a class="btn btn-ghost btn-sm" target="_blank" rel="noopener"
                   href="https://www.google.com/maps/search/?api=1&query=<?= e(rawurlencode(setting('maps_query'))) ?>"><?= e(t('maps_open')) ?> →</a>
            </div>
            <div class="info-card">
                <h3><?= icon_svg('clock') ?> <?= e(t('office_hours')) ?></h3>
                <p><?= e(setting('business_hours')) ?> WIB</p>
            </div>
            <div class="info-card">
                <h3><?= icon_svg('chat') ?> <?= e(t('our_contacts')) ?></h3>
                <?php foreach ($contacts as $wc): ?>
                <p><a target="_blank" rel="noopener" href="<?= e(wa_link($wc['v'])) ?>"><strong><?= e($wc['n']) ?></strong> — <?= e($wc['v']) ?></a></p>
                <?php endforeach; ?>
                <p><?= icon_svg('mail') ?> <a href="mailto:<?= e(setting('email')) ?>"><?= e(setting('email')) ?></a></p>
            </div>
        </aside>
    </div>
</section>
