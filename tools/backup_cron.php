<?php
/**
 * SENTRA SAGARA KLIMA CMS — Backup database terjadwal (Roadmap #4)
 * ------------------------------------------------------
 * Cron cPanel harian 02:00 (retensi 7 hari):
 *   0 2 * * *  php /home/<user>/sagara/tools/backup_cron.php >> data/logs/backup.log 2>&1
 *
 * MySQL  : mysqldump | gzip bila tersedia, fallback dump PDO murni-PHP.
 * SQLite : snapshot bersih via VACUUM INTO lalu di-gzip.
 * Simpan ke backups/ (di luar pola publik — .htaccess sudah menutup folder non-aset).
 */

declare(strict_types=1);

require dirname(__DIR__) . '/app/bootstrap.php';

$c    = cfg();
$dir  = SSK_ROOT . '/backups';
@mkdir($dir, 0775, true);
$stamp = date('Ymd-His');
$keepDays = 7;

if (db_driver() === 'mysql') {
    $m   = $c['db']['mysql'] ?? [];
    $out = "{$dir}/sagara-mysql-{$stamp}.sql.gz";
    $mysqldump = trim((string)shell_exec('command -v mysqldump 2>/dev/null'));
    if ($mysqldump !== '') {
        $cmd = $mysqldump . ' -h ' . escapeshellarg((string)($m['host'] ?? 'localhost'))
            . ' -P ' . escapeshellarg((string)($m['port'] ?? 3306))
            . ' -u ' . escapeshellarg((string)($m['user'] ?? ''))
            . ' -p' . escapeshellarg((string)($m['pass'] ?? ''))
            . ' ' . escapeshellarg((string)($m['name'] ?? ''))
            . ' 2>/dev/null | gzip > ' . escapeshellarg($out);
        shell_exec($cmd);
    }
    if (!is_file($out) || filesize($out) === 0) {
        /* Fallback murni-PHP: SHOW TABLES + INSERT per baris */
        $pdo = db();
        $sql = "-- SENTRA SAGARA KLIMA backup {$stamp} (PDO fallback)\nSET NAMES utf8mb4;\n";
        foreach ($pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN) as $tbl) {
            $create = $pdo->query('SHOW CREATE TABLE `' . $tbl . '`')->fetch();
            $sql .= "\nDROP TABLE IF EXISTS `{$tbl}`;\n" . ($create['Create Table'] ?? '') . ";\n";
            foreach ($pdo->query("SELECT * FROM `{$tbl}`")->fetchAll(PDO::FETCH_ASSOC) as $row) {
                $vals = array_map(fn($v) => $v === null ? 'NULL' : $pdo->quote((string)$v), array_values($row));
                $sql .= "INSERT INTO `{$tbl}` VALUES (" . implode(',', $vals) . ");\n";
            }
        }
        file_put_contents($out, gzencode($sql, 9));
    }
} else {
    $src = (string)($c['db']['sqlite_path'] ?? SSK_ROOT . '/data/sagara.sqlite');
    $tmp = "{$dir}/sagara-sqlite-{$stamp}.sqlite";
    try {
        /* VACUUM INTO = snapshot bersih & atomik (SQLite 3.27+) */
        db()->exec("VACUUM INTO '" . str_replace("'", "''", $tmp) . "'");
        file_put_contents($tmp . '.gz', gzencode((string)file_get_contents($tmp), 9));
        @unlink($tmp);
    } catch (Throwable) {
        /* SQLite lama: salin langsung */
        file_put_contents($tmp . '.gz', gzencode((string)file_get_contents($src), 9));
    }
    $out = $tmp . '.gz';
}

if (!is_file($out) || filesize($out) === 0) {
    fwrite(STDERR, "✗ Backup GAGAL — berkas tidak terbentuk\n");
    exit(1);
}

/* Retensi 7 hari */
$files = glob($dir . '/sagara-*.gz') ?: [];
$kept  = 0;
foreach ($files as $f) {
    if (filemtime($f) < time() - $keepDays * 86400) {
        @unlink($f);
    } else {
        $kept++;
    }
}
printf("✓ Backup OK %s (%s) — retensi aktif: %d berkas\n", basename($out), number_format((float)filesize($out)) . ' B', $kept);
