<?php /** Pesan masuk */ ?>
<div class="panel">
    <div class="panel-head"><h2>✉️ <?= e(t('a_messages')) ?></h2></div>
    <?php if (!$items): ?><p class="muted">Belum ada pesan masuk.</p><?php endif; ?>
    <div class="msg-list">
        <?php foreach ($items as $ms): ?>
        <details class="msg-item <?= $ms['is_read'] ? '' : 'unread' ?>">
            <summary>
                <span class="msg-dot"><?= $ms['is_read'] ? '' : '🆕' ?></span>
                <strong><?= e($ms['name']) ?></strong>
                <span class="muted"><?= e(excerpt_of((string)($ms['subject'] ?: $ms['message']), 50)) ?></span>
                <time><?= e(date('d M H:i', strtotime((string)$ms['created_at']) ?: time())) ?></time>
            </summary>
            <div class="msg-body">
                <p><strong>Telepon/WhatsApp:</strong> <a target="_blank" rel="noopener" href="<?= e(wa_link((string)$ms['phone'])) ?>"><?= e($ms['phone']) ?></a>
                   · <strong>Email:</strong> <?= e($ms['email']) ?> · <strong>Bahasa:</strong> <?= e($ms['lang']) ?></p>
                <p><strong>Subjek:</strong> <?= e($ms['subject']) ?></p>
                <blockquote><?= nl2br(e($ms['message'])) ?></blockquote>
                <div class="row-actions">
                    <form method="post" action="<?= u('/admin/pesan/baca/' . $ms['id']) ?>" class="inline">
                        <?= csrf_field() ?>
                        <button class="btn btn-ghost btn-sm" type="submit">✅ Tandai dibaca</button>
                    </form>
                    <form method="post" class="inline a-confirm" action="<?= u('/admin/pesan/hapus/' . $ms['id']) ?>">
                        <?= csrf_field() ?>
                        <button class="btn btn-danger btn-sm" type="submit">🗑 <?= e(t('a_delete')) ?></button>
                    </form>
                </div>
            </div>
        </details>
        <?php endforeach; ?>
    </div>
</div>
