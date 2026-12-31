<?php
/**
 * Widget WhatsApp mengambang — 2 kontak resmi, pesan kontekstual per halaman.
 * Tampil di semua halaman storefront (bukan admin).
 */
$waLang   = current_lang();
$contacts = [
    setting('wa_name_1') ? ['n' => setting('wa_name_1'), 'v' => setting('wa_number_1'), 'r' => setting('wa_role_1') ?? ''] : null,
    setting('wa_name_2') ? ['n' => setting('wa_name_2'), 'v' => setting('wa_number_2'), 'r' => setting('wa_role_2') ?? ''] : null,
];
$contacts = array_filter($contacts);
$defaultRoles = ['Sales & Marketing', 'Teknisi & Support'];
if (!$contacts) {
    $contacts = [['n' => 'SENTRA SAGARA KLIMA', 'v' => setting('wa_number'), 'r' => 'Sales & Teknis']];
}
$hours = setting('business_hours');
?>
<div class="wa-widget" data-lang="<?= e($waLang) ?>">
    <div class="wa-panel" id="waPanel" hidden>
        <div class="wa-head">
            <div class="wa-avatar"><?= icon_svg('wa') ?></div>
            <div>
                <strong><?= e(t('wa_widget_title')) ?></strong>
                <span><?= e(t('wa_widget_sub')) ?></span>
            </div>
            <button class="wa-close" id="waClose" aria-label="Tutup">×</button>
        </div>
        <div class="wa-list">
            <?php $ci = 0; foreach ($contacts as $c): $ci++; ?>
            <a class="wa-contact" target="_blank" rel="noopener"
               href="<?= e(wa_link($c['v'], wa_context_text(), true)) ?>">
                <span class="wa-dot">●</span>
                <span class="wa-info">
                    <strong><?= e($c['n']) ?></strong>
                    <em><?= e($c['r'] ?: ($defaultRoles[$ci - 1] ?? t('ask_price'))) ?></em>
                </span>
                <span class="wa-go"><?= e(t('wa_widget_open')) ?> →</span>
            </a>
            <?php endforeach; ?>
        </div>
        <?php if (!empty($hours)): ?><p class="wa-hours"><?= icon_svg('clock') ?> <?= e($hours) ?></p><?php endif; ?>
    </div>
    <button class="wa-fab" id="waFab" aria-label="Chat WhatsApp" aria-expanded="false">
        <svg viewBox="0 0 32 32" width="30" height="30" aria-hidden="true"><path fill="currentColor" d="M16 3C9.4 3 4 8.3 4 14.9c0 2.1.6 4.1 1.6 5.9L4 29l8.4-1.6c1.7.9 3.6 1.4 5.6 1.4h.1c6.5 0 11.9-5.3 11.9-11.9S22.5 3 16 3zm0 21.6c-1.8 0-3.5-.5-5-1.3l-.4-.2-5 1 1-4.9-.3-.5c-1-1.6-1.5-3.4-1.5-5.3 0-5.4 4.9-9.8 10.9-9.8 6.1 0 11 4.4 11 9.8-.3 5.5-4.9 11.2-11 11.2h.3zm6-8.2c-.3-.2-1.9-.9-2.2-1s-.5-.2-.8.1-.9 1-1.1 1.3-.4.3-.7.1a9.3 9.3 0 0 1-2.7-1.7 10 10 0 0 1-1.9-2.3c-.2-.4 0-.6.2-.8l.5-.6c.2-.2.2-.4.3-.6s0-.5-.1-.7-.8-1.9-1.1-2.6c-.3-.6-.6-.6-.8-.6h-.7c-.2 0-.6.1-.9.4-.3.3-1.2 1.2-1.2 2.9s1.2 3.4 1.4 3.6c.2.2 2.5 3.8 6 5.3a13 13 0 0 0 2 .8c.8.3 1.6.2 2.2.1.7-.1 1.9-.8 2.2-1.6.3-.8.3-1.4.2-1.6l-.8-.3z"/></svg>
    </button>
</div>
<script>
(function () {
    var fab = document.getElementById('waFab'),
        panel = document.getElementById('waPanel'),
        close = document.getElementById('waClose');
    if (!fab || !panel) return;
    function toggle(open) {
        panel.hidden = !open;
        fab.setAttribute('aria-expanded', open ? 'true' : 'false');
        fab.classList.toggle('open', open);
    }
    fab.addEventListener('click', function () { toggle(panel.hidden); });
    if (close) close.addEventListener('click', function () { toggle(false); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') toggle(false); });

    /* v1.9.5/v1.9.7 — Semua klik link wa.me di storefront membuka pemilih
       akun WA resmi (panel widget ini, kini 2 kontak), pesan asli CTA
       dipertahankan untuk tiap akun.
       Kecualikan: link di dalam panel itu sendiri, keranjang penawaran
       (#cartWaList — sudah punya pemilih akunnya sendiri), dan link
       ber-attr data-wa-direct. */
    var contacts = panel.querySelectorAll('a.wa-contact');
    document.addEventListener('click', function (ev) {
        if (!ev.target || !ev.target.closest) return;
        var a = ev.target.closest('a[href*="wa.me"]');
        if (!a) return;
        if (a.closest('.wa-widget') || a.closest('#cartWaList') || a.hasAttribute('data-wa-direct')) return;
        ev.preventDefault();
        var msg = '';
        try { msg = new URL(a.href).searchParams.get('text') || ''; } catch (e) { msg = ''; }
        contacts.forEach(function (c) {
            if (!msg) return; /* tanpa pesan khusus → pakai pesan kontekstual bawaan panel */
            try {
                var cu = new URL(c.href);
                cu.searchParams.set('text', msg);
                c.href = cu.toString();
            } catch (e) { /* abaikan */ }
        });
        toggle(true);
        panel.scrollIntoView({ block: 'nearest' });
    });
})();
</script>
