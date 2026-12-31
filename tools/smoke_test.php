<?php
/**
 * SENTRA SAGARA KLIMA CMS — Post-deploy smoke test (Roadmap #71)
 * ---------------------------------------------------
 * Memeriksa URL-URL kunci setelah deploy; exit 1 bila ada kegagalan
 * (deploy.sh bisa memakai ini untuk menampilkan pesan rollback).
 *
 * Pemakaian : php tools/smoke_test.php [--base=https://sagaraklima.web.id]
 *             php tools/smoke_test.php --base=https://gunaracorp.github.io/sentra-sagara-klima
 * Hosting statis (demo Pages) otomatis dicoba fallback ".html".
 */

declare(strict_types=1);

$root = dirname(__DIR__);
$cliBase = '';
$noAdmin = false;
for ($i = 1; $i < $argc; $i++) {
    if (preg_match('~^--base=(.+)$~', $argv[$i], $m)) {
        $cliBase = rtrim($m[1], '/');
    }
    if ($argv[$i] === '--no-admin') {
        $noAdmin = true;   // hosting statis/demo tanpa CMS dinamis
    }
}
require $root . '/app/bootstrap.php';
$base = $cliBase ?: (trim((string)setting('site_url')) ?: base_url());

$fetch = function (string $path) use ($base): array {
    $try = function (string $p) use ($base): array {
        $ctx = stream_context_create(['http' => ['timeout' => 12, 'ignore_errors' => true, 'user_agent' => 'SENTRA SAGARA KLIMA-CMS/SmokeTest']]);
        $b = @file_get_contents($base . $p, false, $ctx);
        $code = 0;
        foreach ($http_response_header ?? [] as $h) {
            if (preg_match('~^HTTP/\S+\s+(\d+)~', $h, $m)) {
                $code = (int)$m[1];
            }
        }
        return [$code, $b === false ? '' : (string)$b];
    };
    [$code, $body] = $try($path);
    if ($code === 404 && !preg_match('~\.(xml|txt|json|js|webmanifest)$~', $path)) {
        [$code2, $body2] = $try($path . '.html');
        if ($code2 === 200) {
            return [$code2, $body2];
        }
    }
    return [$code, $body];
};

/* Produk pertama dari sitemap (mengikuti mode hosting dinamis/statis) */
$productPath = '/produk';
$sm = $fetch('/sitemap-produk-1.xml');
if ($sm[0] === 200 && preg_match('~<loc>' . preg_quote($base, '~') . '(/produk/[^<]+)</loc>~', $sm[1], $m)) {
    $productPath = $m[1];
}

$checks = [
    ['Home (ID)', '/', 200, ['SENTRA SAGARA KLIMA', 'application/ld+json']],
    ['Home (EN)', '/en/', 200, ['<html lang="en']],
    ['Home (ZH)', '/zh/', 200, ['<html lang="zh']],
    ['Katalog', '/produk', 200, ['SENTRA SAGARA KLIMA']],
    ['Detail produk', $productPath, 200, ['wa.me']],
    ['Sitemap index', '/sitemap-index.xml', 200, ['<sitemapindex']],
    ['Sitemap produk', '/sitemap-produk-1.xml', 200, ['<urlset']],
    ['Sitemap gambar', '/sitemap-gambar.xml', 200, ['image:loc']],
    ['robots.txt', '/robots.txt', 200, ['Sitemap:']],
    ['feed.xml', '/feed.xml', 200, ['<rss']],
    ['status.json', '/status.json', 200, ['"ok"']],
    ['Admin login', '/admin/login', 200, ['password']],   // dilewati bila --no-admin
    ['404 handler', '/__smoke-tidak-ada-' . random_int(1000, 9999), 404, []],
    ['PWA manifest', '/manifest.webmanifest', 200, ['shortcuts']],   /* v1.5.0: manifest dinamis */
    ['Service worker', '/assets/sw.js', 200, ['sagara-v']],
    ['API produk v1', '/api/v1/produk.json?per=2', 200, ['"meta"']],       /* Roadmap #89 */
    ['API kategori v1', '/api/v1/kategori.json', 200, ['"items"']],
    ['API endpoint 404', '/api/v1/tidak-ada.json', 404, []],
    ['API docs', '/api-docs', 200, ['openapi']],
    ['OpenAPI spec', '/openapi.yaml', 200, ['openapi: 3.1.0']],
    ['Bandingkan', '/bandingkan', 200, ['cmpWrap']],
];

/* Landing tag pertama dari sitemap core (Roadmap #38) — hanya dicek bila ada tag aktif */
$tagPath = '';
$smCore = $fetch('/sitemap.xml');
if ($smCore[0] === 200 && preg_match('~<loc>' . preg_quote($base, '~') . '(/tag/[^<]+)</loc>~', $smCore[1], $mTag)) {
    $checks[] = ['Landing tag', $mTag[1], 200, ['SENTRA SAGARA KLIMA']];
    $checks[] = ['Sitemap tag cluster', '/sitemap.xml', 200, ['/tag/']];
}

$fail = 0;
echo "Smoke test → {$base}\n";
foreach ($checks as [$nama, $path, $want, $markers]) {
    if ($noAdmin && str_starts_with($nama, 'Admin')) {
        echo "  ⏭ " . str_pad($nama, 16) . " — dilewati (--no-admin: hosting statis)\n";
        continue;
    }
    [$code, $body] = $fetch($path);
    $ok = $code === $want;
    if ($ok) {
        foreach ($markers as $mk) {
            if ($mk !== '' && !str_contains($body, $mk)) {
                /* v1.4.0 bug fix: dulu `break 2` menghentikan SEMUA pemeriksaan
                   berikutnya begitu satu marker hilang — kini hanya tandai
                   pemeriksaan ini gagal lalu lanjut ke pemeriksaan berikutnya. */
                $ok = false;
                $fail++;
                echo "  ✘ {$nama} — {$code} tapi marker hilang: {$mk}\n";
                break;
            }
        }
    } else {
        /* v1.5.0 bug fix: mismatch status HTTP sebelumnya GAGAL SENYAP
           (fail++ tanpa echo) — 3 sitemap 500 tak terlihat di laporan. */
        $fail++;
        echo "  ✘ {$nama} — HTTP {$code}, harap {$want}\n";
    }
    if ($ok) {
        echo ($ok ? "  ✔ " : "  ✘ ") . str_pad($nama, 16) . " [{$want}] → {$code}\n";
    }
}
echo $fail === 0 ? "✓ SEMUA LOLOS — deploy sehat.\n" : "✗ {$fail} pemeriksaan gagal — pertimbangkan rollback.\n";
exit($fail === 0 ? 0 : 1);
