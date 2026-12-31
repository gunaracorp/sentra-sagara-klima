<?php /** Form user */ ?>
<form method="post" action="<?= u('/admin/users/simpan') ?>" class="a-form" style="max-width:520px">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= (int)$id ?>">
    <div class="panel">
        <h2>👥 <?= e(t('a_users')) ?></h2>
        <label>Nama *<input type="text" name="name" value="<?= e($row['name'] ?? '') ?>" required></label>
        <label><?= e(t('a_email')) ?> *<input type="email" name="email" value="<?= e($row['email'] ?? '') ?>" required></label>
        <label>Peran
            <select name="role">
                <option value="admin" <?= ($row['role'] ?? '') === 'admin' ? 'selected' : '' ?>>Admin</option>
                <option value="editor" <?= ($row['role'] ?? '') === 'editor' ? 'selected' : '' ?>>Editor</option>
            </select>
        </label>
        <label>Kata Sandi <?= $id ? '(kosongkan bila tidak diganti)' : '*' ?>
            <input type="password" name="password" minlength="8" <?= $id ? '' : 'required' ?>>
        </label>
    </div>
    <div class="form-actions">
        <button class="btn btn-glow" type="submit">💾 <?= e(t('a_save')) ?></button>
        <a class="btn btn-ghost" href="<?= u('/admin/users') ?>"><?= e(t('a_cancel')) ?></a>
    </div>
</form>
