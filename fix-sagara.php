<?php
/**
 * SENTRA SAGARA KLIMA CMS — Pemulihan izin file cPanel (CLI only)
 * ---------------------------------------------------------------
 * Mengubah izin folder menjadi 0755 dan file menjadi 0644.
 * Skrip ini TIDAK menghapus file/folder, TIDAK memiliki mode purge,
 * dan tidak dapat dijalankan melalui browser.
 *
 * Jalankan dari Terminal cPanel / SSH:
 *   php fix-sagara.php --yes
 *
 * Buat backup terlebih dahulu. File/folder milik user sistem lain tetap
 * memerlukan bantuan penyedia hosting (chown oleh administrator server).
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    header('Content-Type: text/plain; charset=utf-8');
    exit("Not Found\n");
}

$confirmed = in_array('--yes', array_slice($argv, 1), true);
if (!$confirmed) {
    echo "Tidak ada perubahan dilakukan. Setelah backup, jalankan: php fix-sagara.php --yes\n";
    exit(2);
}

$root = realpath(__DIR__);
if ($root === false || !is_dir($root)) {
    fwrite(STDERR, "Direktori instalasi tidak dapat dibaca.\n");
    exit(1);
}

$changed = 0;
$failed = [];
$skipped = [];

function fix_permissions(string $path, int &$changed, array &$failed, array &$skipped): void
{
    if (is_link($path)) {
        $skipped[] = $path . ' (symbolic link)';
        return;
    }

    $isDirectory = is_dir($path);
    $basename = basename($path);
    $sensitiveFile = in_array($basename, ['config.php', '.env', 'config-secrets.php'], true)
        || str_ends_with($basename, '.sqlite')
        || str_ends_with($basename, '.log');
    $isLogDirectory = $isDirectory && str_contains($path, DIRECTORY_SEPARATOR . 'logs');
    $mode = $isDirectory ? ($isLogDirectory ? 0700 : 0755) : ($sensitiveFile ? 0600 : 0644);

    if (@chmod($path, $mode)) {
        $changed++;
    } else {
        $failed[] = $path . ' (chmod gagal)';
        return;
    }

    if (!$isDirectory) {
        return;
    }

    $items = @scandir($path);
    if ($items === false) {
        $failed[] = $path . ' (scandir gagal)';
        return;
    }

    foreach ($items as $item) {
        if ($item === '.' || $item === '..' || $item === '.git') {
            continue;
        }

        fix_permissions($path . DIRECTORY_SEPARATOR . $item, $changed, $failed, $skipped);
    }
}

echo "SENTRA SAGARA KLIMA — Pemulihan izin file (CLI)\n";
echo "Folder: 0755 | File: 0644 | Tidak ada operasi penghapusan\n";
fix_permissions($root, $changed, $failed, $skipped);

echo "Item diproses: $changed\n";
echo "Gagal: " . count($failed) . "\n";
echo "Symlink dilewati: " . count($skipped) . "\n";

if ($failed) {
    echo "\nItem yang memerlukan pemeriksaan pemilik hosting:\n";
    foreach (array_slice($failed, 0, 50) as $path) {
        echo " - $path\n";
    }
    if (count($failed) > 50) {
        echo " - ... " . (count($failed) - 50) . " item lainnya\n";
    }
}

if ($skipped) {
    echo "\nSymbolic link yang dilewati:\n";
    foreach (array_slice($skipped, 0, 20) as $path) {
        echo " - $path\n";
    }
}

echo "\nSelesai. Tidak ada file atau folder yang dihapus.\n";
exit($failed ? 1 : 0);
