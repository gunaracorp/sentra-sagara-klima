<?php /** Users list */ ?>
<div class="panel">
    <div class="panel-head">
        <h2>👥 <?= e(t('a_users')) ?></h2>
        <a class="btn btn-glow btn-sm" href="<?= u('/admin/users/baru') ?>">+ <?= e(t('a_add_new')) ?></a>
    </div>
    <table class="a-table">
        <tr><th>#</th><th>Nama</th><th>Email</th><th>Peran</th><th>Login Terakhir</th><th><?= e(t('a_actions')) ?></th></tr>
        <?php foreach ($items as $u): ?>
        <tr>
            <td><?= (int)$u['id'] ?></td>
            <td><?= e($u['name']) ?></td>
            <td><?= e($u['email']) ?></td>
            <td><span class="pill <?= $u['role'] === 'admin' ? 'ok' : 'off' ?>"><?= e($u['role']) ?></span></td>
            <td><?= e($u['last_login'] ? date('d M Y H:i', strtotime((string)$u['last_login'])) : '—') ?></td>
            <td class="row-actions">
                <a class="btn btn-ghost btn-sm" href="<?= u('/admin/users/edit/' . $u['id']) ?>"><?= e(t('a_edit')) ?></a>
                <?php if ((int)$u['id'] !== (int)($_SESSION['admin_id'] ?? 0)): ?>
                <form method="post" class="inline a-confirm" action="<?= u('/admin/users/hapus/' . $u['id']) ?>">
                    <?= csrf_field() ?>
                    <button class="btn btn-danger btn-sm" type="submit">🗑</button>
                </form>
                <?php endif; ?>
            </td>
        </tr>
        <?php endforeach; ?>
    </table>
</div>
