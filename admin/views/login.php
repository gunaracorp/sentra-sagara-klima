<?php /** Login admin */
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title><?= e(t('a_login')) ?> — SENTRA SAGARA KLIMA</title>
<link rel="icon" type="image/png" href="/assets/img/brand/favicon-64.png">
<script>
try { document.documentElement.dataset.theme = localStorage.getItem('sagaraTheme') || 'light'; }
catch (e) { document.documentElement.dataset.theme = 'light'; }
</script>
<link rel="stylesheet" href="/assets/css/admin.css?v=<?= SSK_ASSET_VER ?>">
</head>
<body class="admin-body login-body">
<div class="aurora" aria-hidden="true"><span class="orb orb-1"></span><span class="orb orb-2"></span><span class="grid-overlay"></span></div>
<div class="login-panel">
    <img src="/assets/img/brand/logo.png" alt="SENTRA SAGARA KLIMA" width="84" height="84" class="login-logo">
    <h1><?= e(t('a_login')) ?></h1>
    <p class="login-sub">SENTRA SAGARA KLIMA CMS — <?= e(setting('site_name')) ?></p>
    <?php if (!empty($err)): ?><div class="flash flash-err"><?= e($err) ?></div><?php endif; ?>
    <?php if (($_GET['idle'] ?? '') === '1'): ?><div class="flash flash-err">⏳ Sesi berakhir otomatis setelah <?= (int)max(5, (int)(cfg()['admin_idle_minutes'] ?? 60)) ?> menit tidak aktif — silakan login ulang.</div><?php endif; ?>
    <form method="post" action="<?= u('/admin/login') ?>">
        <?= csrf_field() ?>
        <label><?= e(t('a_email')) ?><input type="email" name="email" required autofocus autocomplete="username"></label>
        <label><?= e(t('a_password')) ?><input type="password" name="password" required autocomplete="current-password"></label>
        <button class="btn btn-glow btn-block" type="submit"><?= e(t('a_signin')) ?> →</button>
    </form>
    <p class="login-foot"><a href="<?= u('/') ?>">← <?= e(t('a_view_site')) ?></a></p>
</div>
</body>
</html>
