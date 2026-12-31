<?php
/**
 * SENTRA SAGARA KLIMA CMS — Laporan Mingguan Email (Roadmap #68)
 * ---------------------------------------------------
 * Cron cPanel Senin 08:00:
 *   0 8 * * 1  php /home/<user>/sagara/tools/weekly_report.php >> data/logs/weekly.log 2>&1
 *
 * Ringkasan 7 hari terakhir ke email admin (setting 'email'):
 *   - Pesan kontak masuk + belum dibaca
 *   - Produk baru dipublikasikan
 *   - Konten terpopuler (produk/artikel) dari view_stats
 *   - 404 terbanyak (bahan redirect)
 *   - Produk habis / pre-order (kesiapan stok multi-gudang)
 *   - Skor SEO rata-rata produk (meta title + desc terisi)
 *   - Backup terakhir terdeteksi di folder backups/
 *
 * Pengiriman: mail() bila tersedia; selalu disimpan salinan HTML ke
 * data/logs/weekly-last.html + JSON ke weekly-last.json. Tanpa mail(),
 * notifikasi Telegram dikirim sebagai fallback ringkas.
 *
 * Opsi CLI: --email=alamat@tujuan.com  (override penerima)
 */

declare(strict_types=1);

require dirname(__DIR__) . '/app/bootstrap.php';

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only');
}
@set_time_limit(0);

$to = '';
foreach (argv_parse() as $a) {
    if (str_starts_with($a, '--email=')) {
        $to = trim(substr($a, 8));
    }
}
if ($to === '') {
    $to = trim((string)setting('email'));
}
if ($to === '') {
    $to = 'sales@sagaraklima.web.id';
}

$start = date('c', time() - 7 * 86400);
$site  = trim((string)setting('site_url')) ?: 'https://sagaraklima.web.id';

/* ---------- Data 7 hari ---------- */
$msgN = $msgUnread = 0;
$prodNew = 0;
$seoScoreSum = 0;
$seoScoreN = 0;
$outOfStock = [];
$top = [];
$notFound = [];
$lastBackup = '';

try {
    $st = db()->prepare("SELECT COUNT(*) n, SUM(CASE WHEN is_read = 0 THEN 1 ELSE 0 END) unread
        FROM contact_messages WHERE created_at >= ?");
    $st->execute([$start]);
    $r = $st->fetch() ?: [];
    $msgN = (int)($r['n'] ?? 0);
    $msgUnread = (int)($r['unread'] ?? 0);
} catch (Throwable) {
}

try {
    $st = db()->prepare("SELECT COUNT(*) n FROM products WHERE published = 1
        AND COALESCE(created_at, '') >= ?");
    $st->execute([$start]);
    $prodNew = (int)($st->fetch()['n'] ?? 0);
} catch (Throwable) {
}

/* Skor SEO sederhana: meta title & description terisi + gambar ada */
try {
    $rows = db()->query("SELECT meta_title, meta_description, images FROM products WHERE published = 1")->fetchAll();
    foreach ($rows as $r) {
        $seoScoreN++;
        $s = 0;
        if (trim((string)$r['meta_title']) !== '') {
            $s += 40;
        }
        if (trim((string)$r['meta_description']) !== '') {
            $s += 40;
        }
        $imgs = json_decode((string)$r['images'], true);
        if (is_array($imgs) && $imgs) {
            $s += 20;
        }
        $seoScoreSum += $s;
    }
} catch (Throwable) {
}
$seoAvg = $seoScoreN > 0 ? (int)round($seoScoreSum / $seoScoreN) : 0;

try {
    $rows = db()->query("SELECT availability, COUNT(*) n FROM products WHERE published = 1
        AND availability IN ('habis', 'preorder') GROUP BY availability")->fetchAll();
    foreach ($rows as $r) {
        if ($r['availability'] === 'habis') {
            $outOfStock['habis'] = (int)$r['n'];
        } else {
            $outOfStock['preorder'] = (int)$r['n'];
        }
    }
} catch (Throwable) {
}

try {
    $rows = db()->query("SELECT path, SUM(hits) n FROM view_stats WHERE d >= '" . date('Y-m-d', time() - 7 * 86400)
        . "' AND kind = 'page' AND (path LIKE '/produk/%' OR path LIKE '/artikel/%')
        GROUP BY path ORDER BY n DESC LIMIT 8")->fetchAll();
    foreach ($rows as $r) {
        $top[] = [(string)$r['path'], (int)$r['n']];
    }
} catch (Throwable) {
}

try {
    $st = db()->prepare("SELECT path, SUM(hits) n FROM seo_404s WHERE last_at >= ? GROUP BY path ORDER BY n DESC LIMIT 8");
    $st->execute([$start]);
    $rows = $st->fetchAll();
} catch (Throwable) {
    $rows = [];
}
foreach ($rows as $r) {
    $notFound[] = [(string)$r['path'], (int)$r['n']];
}

try {
    foreach (glob(SSK_ROOT . '/backups/*') ?: [] as $f) {
        if (filemtime($f) > ($lastBackupTs ?? 0)) {
            $lastBackupTs = filemtime($f);
            $lastBackup = date('d M Y H:i', $lastBackupTs) . ' — ' . basename($f);
        }
    }
    if ($lastBackup === '') {
        $lastBackup = 'TIDAK ADA — periksa cron backup!';
    }
} catch (Throwable) {
}

/* ---------- Render HTML ---------- */
$periode = date('d M Y', time() - 7 * 86400) . ' – ' . date('d M Y');
$esc = fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');

$html = '<div style="font-family:Arial,Helvetica,sans-serif;max-width:640px;margin:0 auto;color:#1a2333">'
    . '<div style="background:#0b1120;color:#fff;padding:18px 22px;border-radius:10px 10px 0 0">'
    . '<h1 style="margin:0;font-size:20px;letter-spacing:1px">SENTRA SAGARA KLIMA — Laporan Mingguan</h1>'
    . '<p style="margin:4px 0 0;font-size:12px;opacity:.8">' . $esc($periode) . ' · ' . $esc($site) . '</p></div>'
    . '<div style="border:1px solid #dde3ec;border-top:0;padding:18px 22px;border-radius:0 0 10px 10px;background:#fff">';

$cards = [
    '✉️ Pesan kontak masuk'       => $msgN . ' pesan' . ($msgUnread > 0 ? ' — <strong style="color:#c0392b">' . $msgUnread . ' belum dibaca</strong>' : ''),
    '📦 Produk baru diterbitkan'  => $prodNew . ' produk',
    '🚀 Skor SEO rata-rata produk' => $seoAvg . '/100 (meta + gambar) dari ' . $seoScoreN . ' produk',
    '🏬 Stok habis'               => ($outOfStock['habis'] ?? 0) . ' SKU habis · ' . ($outOfStock['preorder'] ?? 0) . ' pre-order',
    '💾 Backup terakhir'          => $esc($lastBackup),
];
$html .= '<table style="width:100%;border-collapse:collapse;font-size:13px">';
foreach ($cards as $k => $v) {
    $html .= '<tr><td style="padding:7px 10px;border-bottom:1px solid #eef1f6;width:42%"><strong>' . $k . '</strong></td>'
        . '<td style="padding:7px 10px;border-bottom:1px solid #eef1f6">' . $v . '</td></tr>';
}
$html .= '</table>';

if ($top) {
    $html .= '<h3 style="font-size:14px;margin:18px 0 6px">🔥 Konten terpopuler 7 hari</h3><ol style="font-size:13px;margin:0;padding-left:20px">';
    foreach ($top as $tp) {
        $html .= '<li style="margin:3px 0">' . $esc($tp[0]) . ' — ' . $tp[1] . ' view</li>';
    }
    $html .= '</ol>';
}
if ($notFound) {
    $html .= '<h3 style="font-size:14px;margin:18px 0 6px">🧭 404 terbanyak (bahan redirect di SEO Center)</h3><ul style="font-size:13px;margin:0;padding-left:20px">';
    foreach ($notFound as $nf) {
        $html .= '<li style="margin:3px 0">' . $esc($nf[0]) . ' — ' . $nf[1] . '×</li>';
    }
    $html .= '</ul>';
}

$html .= '<p style="font-size:11px;color:#8a94a6;margin-top:18px">Laporan otomatis dari tools/weekly_report.php (Roadmap #68). '
    . 'Jalankan manual: <code>php tools/weekly_report.php --email=alamat@tujuan.com</code>. '
    . 'Jadwal cron: <code>0 8 * * 1</code> (Senin 08:00).</p>'
    . '</div></div>';

$subject = '[SENTRA SAGARA KLIMA] Laporan mingguan ' . date('d M Y') . ' — ' . $msgN . ' pesan, ' . $prodNew . ' produk baru';
$headers = "MIME-Version: 1.0\r\nContent-Type: text/html; charset=UTF-8\r\n"
    . 'From: SENTRA SAGARA KLIMA CMS <no-reply@' . preg_replace('~https?://~', '', $site) . ">\r\n";

$sent = false;
if ($to !== '' && function_exists('mail')) {
    try {
        $sent = @mail($to, '=?UTF-8?B?' . base64_encode($subject) . '?=', $html, $headers);
    } catch (Throwable) {
        $sent = false;
    }
}

/* Arsip salinan — selalu, agar laporan tetap bisa dibaca tanpa mail() */
@file_put_contents(SSK_ROOT . '/data/logs/weekly-last.html', $html);
@file_put_contents(SSK_ROOT . '/data/logs/weekly-last.json', json_encode([
    'ts'        => date('c'),
    'to'        => $to,
    'sent'      => $sent,
    'messages'  => $msgN,
    'unread'    => $msgUnread,
    'products'  => $prodNew,
    'seo_avg'   => $seoAvg,
    'out_stock' => $outOfStock,
    'top'       => $top,
    'notfound'  => $notFound,
], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));

/* Fallback Telegram bila mail tidak terkirim */
if (!$sent) {
    $tg = '[SENTRA SAGARA KLIMA] Laporan mingguan ' . date('d M Y') . PHP_EOL
        . '✉️ Pesan: ' . $msgN . ' (' . $msgUnread . ' belum dibaca)' . PHP_EOL
        . '📦 Produk baru: ' . $prodNew . PHP_EOL
        . '🚀 Skor SEO rata-rata: ' . $seoAvg . '/100' . PHP_EOL
        . '🏬 Habis: ' . ($outOfStock['habis'] ?? 0) . ' · Pre-order: ' . ($outOfStock['preorder'] ?? 0) . PHP_EOL
        . '💾 Backup: ' . $lastBackup . PHP_EOL
        . '(mail() tidak tersedia — salinan di data/logs/weekly-last.html)';
    tg_notify($tg);
}

echo ($sent ? 'EMAIL TERKIRIM' : 'EMAIL GAGAL (salinan tersimpan + fallback Telegram)') . ' → ' . $to . PHP_EOL;

/** helper kecil: argv jadi array string */
function argv_parse(): array
{
    global $argv;
    return array_slice((array)$argv, 1);
}
