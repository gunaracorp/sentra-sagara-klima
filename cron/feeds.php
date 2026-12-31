<?php
/**
 * SENTRA SAGARA KLIMA CMS — Auto-check feed harian (v3.0.0, port step 78).
 * Menguji 4 feed (Tokopedia/Shopee/Lazada/Google Merchant): HTTP 200 + isi tak kosong.
 * Rusak → notifikasi Telegram (tg_notify) + email. Log: data/logs/feed-check.log.
 *
 * CLI (cPanel cron):  45 6 * * *  php /home/USER/public_html/cron/feeds.php
 * HTTP:               https://domainmu.com/cron/feeds.php?token=<backup_token>
 */
declare(strict_types=1);

require_once __DIR__ . '/../app/bootstrap.php';

$cli = PHP_SAPI === 'cli';
if (!$cli) {
    $tok = setting('backup_token');
    if ($tok === '' || !hash_equals($tok, (string)($_GET['token'] ?? ''))) {
        http_response_code(403);
        exit('Forbidden');
    }
}

$base = base_url();
if ($base === '' || str_contains($base, 'localhost')) {
    echo "base_url belum diset (config.php → 'base_url') — HTTP check dilewati.\nFeed tetap dibuat dinamis dari DB, jadi selalu segar.\n";
    exit(0);
}

$feeds = ['tokopedia.tsv', 'shopee.csv', 'lazada.csv', 'google-merchant.xml'];
$results = [];
$broken = [];
foreach ($feeds as $f) {
    $ch = curl_init($base . '/feeds/' . $f);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 20, CURLOPT_FOLLOWLOCATION => true]);
    $body = (string)curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    curl_close($ch);
    $ok = $code === 200 && strlen($body) > 300;
    $results[] = sprintf('%-22s HTTP %d · %d bytes %s', $f, $code, strlen($body), $ok ? 'OK' : 'GAGAL');
    if (!$ok) $broken[] = "$f (HTTP $code)";
}

$log = '[' . date('c') . '] ' . implode(' | ', $results) . PHP_EOL;
@file_put_contents(SSK_ROOT . '/data/logs/feed-check.log', $log, FILE_APPEND);

if ($broken) {
    $msg = "⚠️ FEED RUSAK di " . setting('site_name') . ":\n- " . implode("\n- ", $broken) . "\nCek: Admin → Feed Marketplace";
    tg_notify($msg);
    if (setting('notify_email')) {
        @mail(setting('notify_email'), '[' . setting('site_name') . '] Feed marketplace bermasalah', $msg);
    }
    audit('feeds_check', 'site', null, 'GAGAL: ' . implode(',', $broken));
} else {
    audit('feeds_check', 'site', null, '4 feed OK');
}

echo ($cli ? '' : '<pre>') . e("FEED CHECK $base\n" . implode("\n", $results) . ($broken ? "\n⚠️ " . count($broken) . " feed gagal — notifikasi terkirim." : "\n✅ semua feed sehat")) . ($cli ? PHP_EOL : '</pre>');
