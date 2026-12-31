<?php
/** Portal Reseller — dashboard pelanggan (Roadmap #97).
 *  Profil, riwayat permintaan penawaran (pencatatan, TANPA harga),
 *  form permintaan baru, tautan follow-up WhatsApp. */
$stLabel = [
    'baru'     => ['p-st-baru', t('res_st_baru')],
    'diproses' => ['p-st-diproses', t('res_st_diproses')],
    'selesai'  => ['p-st-selesai', t('res_st_selesai')],
];
?>
<section class="section page-head">
    <div class="wrap">
        <nav class="crumbs">
            <a href="<?= u('/') ?>"><?= e(t('home')) ?></a> ›
            <a href="<?= u('/reseller') ?>"><?= e(t('res_title')) ?></a> ›
            <span><?= e(t('res_portal_title')) ?></span>
        </nav>
        <h1 class="page-title reveal"><?= e(t('res_portal_title')) ?></h1>
        <p class="page-sub reveal"><?= e(t('res_portal_sub')) ?></p>
    </div>
</section>

<section class="section">
    <div class="wrap portal-grid">
        <?php /* ── Sidebar profil ─────────────────────────────── */ ?>
        <aside class="portal-side reveal">
            <div class="info-card">
                <h3><?= icon_svg('user') ?> <?= e($_SESSION['customer_name'] ?? '') ?></h3>
                <p><strong><?= e($me['company'] !== '' ? $me['company'] : t('res_member')) ?></strong></p>
                <p><?= icon_svg('mail') ?> <?= e($me['email']) ?><br><?= icon_svg('phone') ?> <?= e($me['phone'] !== '' ? $me['phone'] : '—') ?></p>
                <span class="p-status p-st-active"><?= e(t('res_st_active')) ?></span>
            </div>
            <div class="info-card">
                <h3><?= icon_svg('chat') ?> <?= e(t('res_followup')) ?></h3>
                <p><?= e(t('res_followup_sub')) ?></p>
                <a class="btn btn-wa btn-block" target="_blank" rel="noopener" href="<?= e(wa_link(setting('wa_number'), t('res_wa_text') . ' — ' . ($me['company'] !== '' ? $me['company'] : $me['name']))) ?>">🟢 <?= e(t('res_wa_btn')) ?></a>
                <form method="post" action="<?= u('/reseller/keluar') ?>" class="portal-logout">
                    <?= csrf_field() ?>
                    <button class="btn btn-ghost btn-block" type="submit"><?= e(t('res_logout')) ?></button>
                </form>
            </div>
        </aside>

        <div class="portal-main">
            <?php $pf = $_SESSION['portal_flash'] ?? null; unset($_SESSION['portal_flash']); ?>
            <?php if ($pf): ?>
            <div class="flash <?= $pf['ok'] ? 'flash-ok' : 'flash-err' ?>"><?= e($pf['msg']) ?></div>
            <?php endif; ?>

            <?php /* ── Form permintaan penawaran baru ────────────── */ ?>
            <div class="portal-card reveal">
                <h2><?= icon_svg('file') ?> <?= e(t('res_quote_new')) ?></h2>
                <p class="res-hint"><?= e(t('res_quote_new_sub')) ?></p>
                <form method="post" action="<?= u('/reseller/permintaan') ?>" class="c-form">
                    <?= csrf_field() ?>
                    <label><?= e(t('subject')) ?>
                        <input type="text" name="subject" maxlength="200" placeholder="<?= e(t('res_quote_ph_subj')) ?>">
                    </label>
                    <label><?= e(t('message')) ?> *
                        <textarea name="message" rows="5" required minlength="5" maxlength="3800" placeholder="<?= e(t('res_quote_ph_msg')) ?>"></textarea>
                    </label>
                    <button class="btn btn-glow" type="submit"><?= e(t('res_quote_send')) ?></button>
                </form>
            </div>

            <?php /* ── Riwayat permintaan ────────────────────────── */ ?>
            <div class="portal-card reveal">
                <h2><?= icon_svg('folder') ?> <?= e(t('res_quotes_title')) ?> <span class="pill"><?= count($myQuotes) ?></span></h2>
                <?php if (!$myQuotes): ?>
                <p class="res-hint"><?= e(t('res_quote_empty')) ?></p>
                <?php else: ?>
                <div class="p-scroll">
                    <table class="p-table">
                        <thead><tr>
                            <th>#</th><th><?= e(t('subject')) ?></th><th><?= e(t('message')) ?></th>
                            <th><?= e(t('res_status')) ?></th><th><?= e(t('res_note_admin')) ?></th><th><?= e(t('res_date')) ?></th>
                        </tr></thead>
                        <tbody>
                        <?php foreach ($myQuotes as $qi => $q): [$stCls, $stTxt] = $stLabel[$q['status']] ?? ['p-st-baru', $q['status']]; ?>
                        <tr>
                            <td><?= (int)$q['id'] ?></td>
                            <td class="p-td-subj"><?= e($q['subject'] !== '' ? $q['subject'] : '—') ?></td>
                            <td class="p-td-msg"><?= nl2br(e(mb_substr($q['message'], 0, 400))) ?></td>
                            <td><span class="p-status <?= $stCls ?>"><?= e($stTxt) ?></span></td>
                            <td><?= e($q['admin_note'] !== '' ? $q['admin_note'] : '—') ?></td>
                            <td class="p-td-date"><?= e(art_ts($q['created_at']) ? date('d M Y H:i', art_ts($q['created_at'])) : '—') ?></td>
                        </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>
