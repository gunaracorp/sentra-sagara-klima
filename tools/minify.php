<?php
/**
 * SENTRA SAGARA KLIMA CMS — Pipeline Minify (Roadmap #13)
 * --------------------------------------------
 * Menghasilkan aset dist untuk storefront:
 *   assets/dist/sagara.min.css  — buang komentar blok + rapikan whitespace
 *   assets/dist/sagara.min.js   — buang komentar blok (aman utk URL & string)
 * Layout otomatis memakai dist bila tersedia, fallback ke sumber utuh.
 *
 * Pemakaian: php tools/minify.php   (jalankan tiap sebelum rilis/deploy)
 */

declare(strict_types=1);

$root = dirname(__DIR__);
@mkdir($root . '/assets/dist', 0775, true);

$report = function (string $label, string $src, string $out): void {
    $s = is_file($src) ? filesize($src) : 0;
    $o = is_file($out) ? filesize($out) : 0;
    $pct = $s > 0 ? sprintf(' (%.0f%%)', 100 * $o / $s) : '';
    printf("  %-10s %s → %s  %s → %s byte%s\n", $label, basename($src), basename($out), number_format((float)$s), number_format((float)$o), $pct);
};

/* ---------- CSS ---------- */
$cssFile = $root . '/assets/css/sagara.css';
$dstFile = $root . '/assets/dist/sagara.min.css';
$css = file_get_contents($cssFile);
if ($css === false) {
    fwrite(STDERR, "✗ gagal membaca {$cssFile}\n");
    exit(1);
}
$css = preg_replace('~/\*.*?\*/~s', '', $css) ?? $css;   // komentar blok
$lines = [];
foreach (explode("\n", str_replace("\r", '', $css)) as $ln) {
    $ln = preg_replace('~^\s+~', '', $ln) ?? $ln;
    $ln = preg_replace('~\s+$~', '', $ln) ?? $ln;
    if ($ln === '') {
        continue;
    }
    $lines[] = $ln;
}
$min = implode("\n", $lines) . "\n";
file_put_contents($dstFile, $min);
$report('CSS', $cssFile, $dstFile);

/* ---------- JS (strip komentar blok saja — aman) ---------- */
$jsFile = $root . '/assets/js/sagara.js';
$jsDst  = $root . '/assets/dist/sagara.min.js';
$js = file_get_contents($jsFile);
if ($js === false) {
    fwrite(STDERR, "✗ gagal membaca {$jsFile}\n");
    exit(1);
}
$js = preg_replace('~/\*.*?\*/~s', '', $js) ?? $js;
$lines = [];
foreach (explode("\n", str_replace("\r", '', $js)) as $ln) {
    $ln = preg_replace('~^\s+~', '', $ln) ?? $ln;
    $ln = preg_replace('~\s+$~', '', $ln) ?? $ln;
    if ($ln === '') {
        continue;
    }
    $lines[] = $ln;
}
$min = implode("\n", $lines) . "\n";
file_put_contents($jsDst, $min);
$report('JS', $jsFile, $jsDst);

echo "✓ dist siap — layout memakainya otomatis (fallback sumber bila dist tidak ada).\n";
