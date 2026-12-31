<?php
/**
 * SENTRA SAGARA KLIMA CMS — Layout utama storefront
 * $content berisi hasil render view; SEO state dari seo_get().
 */
$seo       = seo_get();
$lang      = current_lang();
$alt       = $seo['alternates'] ?? [];
$siteName  = setting('site_name');
/* OG galeri 1–4 gambar (v1.10.0) + fix URL ganda untuk gambar eksternal
   (bug lama: base_url() . image_url() → "https://sitehttps://…" rusak) */
$ogImages  = array_slice(array_filter(array_map('image_abs', (array)($seo['og_images'] ?? []))), 0, 4);
if (!$ogImages && !empty($seo['og_image'])) {
    $ogImages = [image_abs($seo['og_image'])];
}
$ogImg     = $ogImages[0] ?? image_abs((string)setting('og_image'));
$canonical = base_url() . u($GLOBALS['__route_path'] ?? '/');
$navPages  = nav_pages();
/* Pipeline minify (Roadmap #13): pakai aset dist bila build tersedia,
   fallback ke sumber utuh — tanpa konfigurasi tambahan. */
$distCss = is_file(SSK_ROOT . '/assets/dist/sagara.min.css') ? '/assets/dist/sagara.min.css' : '/assets/css/sagara.css';
$distJs  = is_file(SSK_ROOT . '/assets/dist/sagara.min.js') ? '/assets/dist/sagara.min.js' : '/assets/js/sagara.js';
?>
<!DOCTYPE html>
<html lang="<?= e($lang === 'zh' ? 'zh-CN' : $lang) ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e(seo_title()) ?></title>
<meta name="description" content="<?= e(seo_description()) ?>">
<?php /* Staging environment (Roadmap #72): seluruh halaman noindex, tanpa kecuali */
$__robots = 'index, follow, max-snippet:-1, max-image-preview:large, max-video-preview:-1';
if (SSK_APP_ENV === 'staging') {
    $__robots = 'noindex, nofollow';
} elseif (!empty($seo['noindex'])) {
    $__robots = 'noindex, follow';
} ?>
<meta name="robots" content="<?= $__robots ?>">
<meta name="geo.region" content="ID-JK">
<meta name="geo.placename" content="Jakarta Barat, Indonesia">
<meta name="ICBM" content="-6.15513, 106.81059">
<link rel="canonical" href="<?= e($canonical) ?>">
<?php foreach ([['google-site-verification', 'seo_gsc_verify'], ['msvalidate.01', 'seo_bing_verify'], ['yandex-verification', 'seo_yandex_verify']] as [$mv, $mk]):
    if (trim((string)setting($mk)) !== ''): ?>
<meta name="<?= e($mv) ?>" content="<?= e(setting($mk)) ?>">
<?php endif; endforeach; ?>
<?php foreach ($alt as $lg => $altUrl): ?>
<link rel="alternate" hreflang="<?= e($lg === 'zh' ? 'zh-CN' : $lg) ?>" href="<?= e($altUrl) ?>">
<?php endforeach; ?>
<link rel="alternate" hreflang="x-default" href="<?= e(base_url() . u_plain($GLOBALS['__route_path'] ?? '/')) ?>">

<!-- Open Graph -->
<meta property="og:type" content="<?= e($seo['og_type'] ?? 'website') ?>">
<meta property="og:site_name" content="<?= e($siteName) ?>">
<meta property="og:title" content="<?= e(seo_title()) ?>">
<meta property="og:description" content="<?= e(seo_description()) ?>">
<meta property="og:url" content="<?= e($canonical) ?>">
<?php /* Galeri OG multi-gambar (v1.10.0): produk mengekspor hingga 4 gambar */ ?>
<?php foreach ($ogImages as $ogi): ?>
<meta property="og:image" content="<?= e($ogi) ?>">
<meta property="og:image:secure_url" content="<?= e($ogi) ?>">
<?php endforeach; ?>
<?php if (!$ogImages): ?>
<meta property="og:image" content="<?= e($ogImg) ?>">
<?php endif; ?>
<meta property="og:image:alt" content="<?= e(seo_title()) ?>">
<meta property="og:image:width" content="800">
<meta property="og:image:height" content="800">
<meta property="og:locale" content="<?= e($lang === 'id' ? 'id_ID' : ($lang === 'zh' ? 'zh_CN' : 'en_US')) ?>">
<?php if (($seo['og_type'] ?? '') === 'article'): ?>
<?php if (!empty($seo['article_published'])): ?><meta property="article:published_time" content="<?= e($seo['article_published']) ?>"><?php endif; ?>
<?php if (!empty($seo['article_modified'])): ?><meta property="article:modified_time" content="<?= e($seo['article_modified']) ?>"><?php endif; ?>
<?php endif; ?>
<!-- Twitter -->
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="<?= e(seo_title()) ?>">
<meta name="twitter:description" content="<?= e(seo_description()) ?>">
<meta name="twitter:image" content="<?= e($ogImg) ?>">
<meta name="twitter:image:alt" content="<?= e(seo_title()) ?>">

<link rel="icon" type="image/png" href="/assets/img/brand/favicon-64.png">
<link rel="apple-touch-icon" href="/assets/img/brand/apple-touch-icon.png">
<link rel="manifest" href="/manifest.webmanifest">
<meta name="theme-color" content="#4f46e5">
<?php /* Splash iOS (Roadmap #84) — file dibuat via php tools/build_splash.php */
$splashes = [
    ['1290x2796', '(device-width: 430px) and (device-height: 932px) and (-webkit-device-pixel-ratio: 3)'],
    ['1179x2556', '(device-width: 393px) and (device-height: 852px) and (-webkit-device-pixel-ratio: 3)'],
    ['1284x2778', '(device-width: 428px) and (device-height: 926px) and (-webkit-device-pixel-ratio: 3)'],
    ['1170x2532', '(device-width: 390px) and (device-height: 844px) and (-webkit-device-pixel-ratio: 3)'],
    ['828x1792',  '(device-width: 414px) and (device-height: 896px) and (-webkit-device-pixel-ratio: 2)'],
    ['750x1334',  '(device-width: 375px) and (device-height: 667px) and (-webkit-device-pixel-ratio: 2)'],
    ['2048x2732', '(device-width: 1024px) and (device-height: 1366px) and (-webkit-device-pixel-ratio: 2)'],
];
foreach ($splashes as [$sz, $mq]): if (is_file(SSK_ROOT . "/assets/img/brand/splash-{$sz}.png")): ?>
<link rel="apple-touch-startup-image" media="<?= e($mq) ?>" href="/assets/img/brand/splash-<?= e($sz) ?>.png">
<?php endif; endforeach; ?>
<link rel="alternate" type="application/rss+xml" title="<?= e($siteName) ?> RSS" href="/feed.xml">
<?php /* Preload aset kritis (Roadmap #12): CSS, logo, dan gambar LCP beranda */ ?>
<link rel="preload" as="style" href="<?= e($distCss) ?>?v=<?= SSK_ASSET_VER ?>">
<link rel="preload" as="image" href="/assets/img/brand/logo.png">
<?php if (($GLOBALS['__route_path'] ?? '/') === '/'): ?>
<link rel="preload" as="image" href="/assets/img/brand/lencana.webp" fetchpriority="high">
<?php endif; ?>
<link rel="stylesheet" href="<?= e($distCss) ?>?v=<?= SSK_ASSET_VER ?>">
<?php if (!empty(setting('ga4_id'))): ?>
<script async src="https://www.googletagmanager.com/gtag/js?id=<?= e(setting('ga4_id')) ?>"></script>
<script>window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments)}gtag('js',new Date());gtag('config',<?= json_encode(setting('ga4_id')) ?>);</script>
<?php endif; ?>
<?php foreach (($seo['jsonld'] ?? []) as $graph): ?>
<?= jsonld_script([$graph]) ?>
<?php endforeach; ?>
</head>
<body>
<div class="scroll-progress" id="scrollProgress" aria-hidden="true"></div>
<a class="skip-link" href="#main"><?= e(t('skip_to_content')) ?></a>

<div class="aurora" aria-hidden="true">
    <span class="orb orb-1"></span><span class="orb orb-2"></span><span class="orb orb-3"></span>
    <span class="grid-overlay"></span>
</div>

<?php require SSK_ROOT . '/views/partials/header.php'; ?>

<main id="main">
<?= $content ?>
</main>

<?php require SSK_ROOT . '/views/partials/footer.php'; ?>

<?php require SSK_ROOT . '/views/partials/wa-widget.php'; ?>

<?php require SSK_ROOT . '/views/partials/bottom-nav.php'; /* Roadmap #81 */ ?>

<button class="to-top" id="toTop" aria-label="<?= e(t('scroll_top')) ?>">↑</button>

<script>window.SSK = { base: '<?= e(base_url()) ?>', lang: '<?= e(current_lang()) ?>', waNumber: '<?= e(preg_replace('/\D/', '', setting('wa_number'))) ?>', heat: <?= setting('heat_enabled') === '1' ? 'true' : 'false' ?>, visits: <?= setting('visits_enabled') === '1' ? 'true' : 'false' ?>, liveBadge: <?= setting('visits_live_badge') === '1' ? 'true' : 'false' ?>, ga: <?= json_encode($GLOBALS['__ga_page'] ?? null, JSON_UNESCAPED_UNICODE) ?: 'null' ?> };</script>
<script src="<?= e($distJs) ?>?v=<?= SSK_ASSET_VER ?>" defer></script>
<?php if (setting('sagara_enabled', '1') !== '0'): ?><script>window.SSK_BASE=<?= json_encode(base_url()) ?>;</script>
<script src="<?= e(u('/assets/js/sagara-ai.js')) ?>?v=<?= SSK_ASSET_VER ?>" defer></script><?php endif; ?>
<script>
/* PWA: registrasi service worker (hanya HTTPS — Roadmap #45) */
if ('serviceWorker' in navigator && location.protocol === 'https:') {
    navigator.serviceWorker.register('/assets/sw.js').catch(() => {});
}
</script>
</body>
</html>
