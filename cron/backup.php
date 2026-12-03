<?php
/**
 * SENTRA SAGARA KLIMA — Backup otomatis (Fase 7 — step 69).
 * Dump semua tabel → data/backups/backup-YYYYmmdd-HHMM.sql.gz (retensi 14 file).
 * Opsional --images: arsip zip uploads/ → images-YYYYmmdd.zip (retensi 7, butuh ZipArchive).
 *
 * Menjalankan:
 *   CLI (cPanel cron):  0 2 * * *  php /home/USER/public_html/cron/backup.php
 *   HTTP:               https://domainmu.com/cron/backup.php?token=<Pengaturan → backup_token>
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

$dir = SSK_ROOT . '/data/backups';
if (!is_dir($dir)) mkdir($dir, 0775, true);

$tables = ['settings', 'users', 'categories', 'brands', 'products', 'articles', 'testimonials',
           'faqs', 'orders', 'order_items', 'contact_messages', 'redirects', 'audit_log', 'api_keys'];
$pdo = db();
$dump = "-- SSK backup " . date('c') . " (driver: " . ssk_config()['db']['driver'] . ")\nSET FOREIGN_KEY_CHECKS=0;\n";
$rows = 0;
foreach ($tables as $t) {
    try { $q = $pdo->query("SELECT * FROM $t"); } catch (Throwable) { continue; }
    while ($r = $q->fetch(PDO::FETCH_ASSOC)) {
        $vals = [];
        foreach ($r as $v) $vals[] = $v === null ? 'NULL' : $pdo->quote((string)$v);
        $dump .= "INSERT INTO $t VALUES (" . implode(',', $vals) . ");\n";
        $rows++;
    }
}
$gzPath = "$dir/backup-" . date('Ymd-Hi') . '.sql.gz';
$gz = gzopen($gzPath, 'w9');
gzwrite($gz, $dump);
gzclose($gz);

/* Retensi: sisakan 14 dump terbaru */
$files = glob("$dir/backup-*.sql.gz");
sort($files);
while (count($files) > 14) @unlink(array_shift($files));

/* Opsional: arsip gambar */
$imgMsg = '';
$wantImages = ($cli && in_array('--images', $_SERVER['argv'] ?? [], true)) || (!$cli && ($_GET['images'] ?? '') === '1');
if ($wantImages && class_exists('ZipArchive') && is_dir(ssk_config()['upload_dir'])) {
    $zipPath = "$dir/images-" . date('Ymd') . '.zip';
    $z = new ZipArchive();
    if ($z->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) === true) {
        $upRoot = ssk_config()['upload_dir'];
        $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($upRoot, FilesystemIterator::SKIP_DOTS));
        foreach ($it as $f) {
            if ($f->isFile()) $z->addFile($f->getPathname(), 'uploads/' . substr($f->getPathname(), strlen($upRoot) + 1));
        }
        $z->close();
        $zf = glob("$dir/images-*.zip");
        sort($zf);
        while (count($zf) > 7) @unlink(array_shift($zf));
        $imgMsg = ' + zip uploads';
    }
}

audit_log('backup', 'site', null, "rows=$rows, dump=" . round(strlen($dump) / 1024) . "KB$imgMsg");
echo ($cli ? '' : '<pre>') . "OK: $rows baris → data/backups/ (14 terakhir disimpan)$imgMsg" . ($cli ? PHP_EOL : '</pre>');
