<?php
/**
 * SENTRA SAGARA KLIMA CMS — Generator Splash iOS (Roadmap #84)
 * -------------------------------------------------
 * Membuat apple-touch-startup-image per ukuran perangkat:
 * latar terang (#ffffff, satu tema tanpa siang/malam) + logo Biru Sagara di tengah + wordmark.
 * Pemakaian: php tools/build_splash.php
 * Aman dijalankan ulang — file lama ditimpa.
 */

declare(strict_types=1);

$root  = dirname(__DIR__);
$outDir = $root . '/assets/img/brand';
if (!is_dir($outDir)) {
    mkdir($outDir, 0775, true);
}

$logoFile = $root . '/assets/img/brand/logo.png';
if (!is_file($logoFile)) {
    fwrite(STDERR, "✗ logo tidak ada: {$logoFile}\n");
    exit(1);
}
$logo = @imagecreatefromstring((string)file_get_contents($logoFile));
if (!$logo) {
    fwrite(STDERR, "✗ logo.png tidak bisa dibaca GD\n");
    exit(1);
}
[$lw, $lh] = [imagesx($logo), imagesy($logo)];

/* [w, h, dpr] — ukuran fisik splash & rasio perangkat untuk gambar logo tajam */
$sizes = [
    [1290, 2796], /* iPhone 15/14 Pro Max, 16 Plus */
    [1179, 2556], /* iPhone 15/14 Pro, 16 */
    [1284, 2778], /* iPhone 13/14 Plus, 12 Pro Max */
    [1170, 2532], /* iPhone 14/13/12 */
    [828, 1792],  /* iPhone 11/XR */
    [750, 1334],  /* iPhone SE(2)/8/7 */
    [2048, 2732], /* iPad Pro 12.9 */
];

foreach ($sizes as [$w, $h]) {
    $img = imagecreatetruecolor($w, $h);
    $col = imagecolorallocate($img, 255, 255, 255);  /* #ffffff — satu tema terang */
    imagefill($img, 0, 0, $col);
    $brand = imagecolorallocate($img, 11, 63, 214);   /* Biru Sagara #0B3FD6 */
    $navy  = imagecolorallocate($img, 10, 22, 51);    /* tinta navy */
    imagefilledrectangle($img, 0, 0, $w - 1, (int)($h * .012), $brand);   /* strip merek atas */

    /* logo: lebar ~34% dari lebar splash */
    $lwTarget = (int)($w * 0.34);
    $lhTarget = (int)($lh * $lwTarget / max(1, $lw));
    $cx = (int)(($w - $lwTarget) / 2);
    $cy = (int)(($h - $lhTarget) / 2);
    imagecopyresampled($img, $logo, $cx, $cy, 0, 0, $lwTarget, $lhTarget, $lw, $lh);
    $font = @dirname(__DIR__) . '/assets/fonts/DejaVuSans-Bold.ttf';          /* opsional */
    $have = is_file($font);
    $y = $cy + $lhTarget + (int)($h * .012);
    foreach ([['SENTRA SAGARA KLIMA', $brand, 5], ['Pusat Kompresor, AC & Spare Part HVAC', $navy, 3]] as $i => [$txt, $color, $size]) {
        $tw = $have ? (int)(strlen($txt) * 18) : (int)(strlen($txt) * imagefontwidth($size));
        $ty = $y + (int)($i * $h * .022);
        if ($have) {
            imagettftext($img, (int)($h * .014 * ($i ? .8 : 1)), 0, (int)(($w - $tw) / 2), $ty, $color, $font, $txt);
        } else {
            imagestring($img, $size, (int)(($w - $tw) / 2), $ty, $txt, $color);
        }
    }

    $file = "{$outDir}/splash-{$w}x{$h}.png";
    imagepng($img, $file, 6);
    imagedestroy($img);
    printf("  ✓ %s (%s KB)\n", basename($file), number_format((int)(@filesize($file) / 1024)));
}
imagedestroy($logo);
echo "Selesai — 7 splash apple-touch-startup-image siap di assets/img/brand/.\n";
