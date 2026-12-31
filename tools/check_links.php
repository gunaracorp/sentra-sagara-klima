<?php
/**
 * SENTRA SAGARA KLIMA CMS — Broken-link checker internal (Roadmap #28)
 * ---------------------------------------------------------
 * Menelusuri sitemap-index.xml, mengumpulkan semua URL, lalu GET satu per
 * satu (curl_multi) — URL berstatus 4xx/5xx atau gagal jaringan dilaporkan.
 * Laporan JSON: data/logs/broken-links-<tanggal>.json
 *
 * Pemakaian manual : php tools/check_links.php [--max=500]
 * Cron mingguan    : 0 3 * * 1  php /home/<user>/sagara/tools/check_links.php
 */

declare(strict_types=1);

$root = dirname(__DIR__);
$max  = 500;
$cliBase = '';
for ($i = 1; $i < $argc; $i++) {
    if (preg_match('~^--max=(\d+)$~', $argv[$i], $m)) {
        $max = (int)$m[1];
    }
    if (preg_match('~^--base=(.+)$~', $argv[$i], $m)) {
        $cliBase = rtrim($m[1], '/');
    }
}

require $root . '/app/bootstrap.php';   // hanya baca settings/base_url
$base = $cliBase ?: (trim((string)setting('site_url')) ?: base_url());
echo "Broken-link checker → {$base}\n";

$fetch = function (string $url): ?string {
    $ctx = stream_context_create(['http' => [
        'timeout' => 10, 'ignore_errors' => true, 'follow_location' => 0,
        'user_agent' => 'SENTRA SAGARA KLIMA-CMS/Link-Checker',
    ]]);
    $b = @file_get_contents($url, false, $ctx);
    if ($b === false) {
        return null;
    }
    foreach ($http_response_header ?? [] as $h) {
        if (preg_match('~^HTTP/\S+\s+(\d+)~', $h, $m) && (int)$m[1] >= 400) {
            return null;
        }
    }
    return (string)$b;
};

/* 1. Ambil daftar berkas sitemap dari index */
$idx = $fetch(rtrim($base, '/') . '/sitemap-index.xml');
if ($idx === null) {
    fwrite(STDERR, "✗ sitemap-index.xml tidak terjangkau — cek site_url di Pengaturan.\n");
    exit(2);
}
preg_match_all('~<loc>([^<]+)</loc>~', $idx, $files);
$files = array_slice($files[1], 0, 12);
echo "Berkas sitemap : " . count($files) . "\n";

/* 2. Kumpulkan semua URL dari tiap berkas */
$urls = [];
foreach ($files as $f) {
    $xml = $fetch($f);
    if ($xml === null) {
        echo "  ! gagal fetch {$f}\n";
        continue;
    }
    preg_match_all('~<loc>([^<]+)</loc>~', $xml, $mm);
    foreach ($mm[1] as $u) {
        if (str_starts_with($u, $base)) {   // buang sub-file image:loc
            $urls[$u] = true;
        }
    }
}
$urls = array_slice(array_keys($urls), 0, $max);
echo "URL diperiksa  : " . count($urls) . "\n";

/* 3. GET paralel (curl_multi) */
$mh = curl_multi_init();
$chs = [];
$CONC = 16;
$queue = $urls;
$results = [];
$spawn = function () use (&$queue, &$chs, $mh, $CONC) {
    while (count($chs) < $CONC && $queue) {
        $ch = curl_init(array_shift($queue));
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 15, CURLOPT_NOSIGNAL => true, CURLOPT_FOLLOWLOCATION => false]);
        curl_multi_add_handle($mh, $ch);
        $chs[(int)$ch] = $ch;
    }
};
$spawn();
do {
    curl_multi_exec($mh, $running);
    curl_multi_select($mh, 0.2);
    while (($info = curl_multi_info_read($mh)) !== false) {
        $u   = curl_getinfo($info['handle'], CURLINFO_EFFECTIVE_URL);
        $code = (int)curl_getinfo($info['handle'], CURLINFO_RESPONSE_CODE);
        $err = curl_error($info['handle']);
        $results[$u] = ['code' => $code, 'error' => $err];
        curl_multi_remove_handle($mh, $info['handle']);
        curl_close($info['handle']);
        unset($chs[(int)$info['handle']]);
        $spawn();
    }
} while ($running || $chs);
curl_multi_close($mh);

/* 4. Laporkan */
$broken = [];
foreach ($results as $u => $r) {
    if ($r['code'] >= 400 || $r['code'] === 0) {
        $broken[$u] = $r;
    }
}
@mkdir($root . '/data/logs', 0775, true);
$reportFile = $root . '/data/logs/broken-links-' . date('Y-m-d') . '.json';
file_put_contents($reportFile, json_encode([
    'base'      => $base,
    'checked'   => count($results),
    'broken'    => count($broken),
    'generated' => date('c'),
    'items'     => $broken,
], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

echo "Sehat          : " . (count($results) - count($broken)) . "\n";
echo "Rusak (4xx/5xx): " . count($broken) . "\n";
foreach (array_slice($broken, 0, 20, true) as $u => $r) {
    echo "  ✘ [{$r['code']}] {$u}" . ($r['error'] ? " — {$r['error']}" : '') . "\n";
}
echo "Laporan        : {$reportFile}\n";
exit(count($broken) > 0 ? 1 : 0);
