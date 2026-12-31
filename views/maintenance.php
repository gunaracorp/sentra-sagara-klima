<?php
/** Maintenance mode 503 */
?>
<!DOCTYPE html>
<html lang="<?= e(current_lang()) ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title><?= e(setting('site_name')) ?> — <?= e(t('maintenance_note')) ?></title>
<link rel="icon" type="image/png" href="/assets/img/brand/favicon-64.png">
<link rel="stylesheet" href="/assets/css/sagara.css?v=<?= SSK_ASSET_VER ?>">
</head>
<body>
<div class="aurora" aria-hidden="true"><span class="orb orb-1"></span><span class="orb orb-2"></span><span class="grid-overlay"></span></div>
<main class="maint-page">
    <img src="/assets/img/brand/logo.png" alt="SENTRA SAGARA KLIMA" width="88" height="88">
    <h1>SENTRA SAGARA KLIMA</h1>
    <p><?= e(t('maintenance_note')) ?></p>
    <a class="btn btn-glow" target="_blank" rel="noopener" href="<?= e(wa_link(setting('wa_number'))) ?>"><?= icon_svg('wa') ?> WhatsApp +<?= e(setting('wa_number')) ?></a>
</main>
</body>
</html>
