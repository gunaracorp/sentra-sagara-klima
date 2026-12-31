<?php
/**
 * SENTRA SAGARA KLIMA CMS — Diagnostik instalasi (CLI only)
 * ---------------------------------------------------------------
 * Pengganti aman untuk diagnostik browser lama.
 *
 * Jalankan dari Terminal cPanel / SSH:
 *   php cek-sagara.php
 *   php cek-sagara.php --search="Copeland ZR250KCE"
 *   php cek-sagara.php --reseed --yes
 *
 * Skrip ini sengaja menolak semua permintaan HTTP. Jangan menjadikannya
 * endpoint publik; detail DB dan log hanya boleh dilihat pemilik server.
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    header('Content-Type: text/plain; charset=utf-8');
    exit("Not Found\n");
}

error_reporting(E_ALL);
@ini_set('display_errors', '1');
@set_time_limit(0);
@ini_set('memory_limit', '512M');

$root = __DIR__;
$args = array_slice($argv, 1);
$reseed = in_array('--reseed', $args, true);
$confirm = in_array('--yes', $args, true);
$search = '';

foreach ($args as $arg) {
    if (str_starts_with($arg, '--search=')) {
        $search = trim(substr($arg, 9));
    }
}

$line = static function (string $message = ''): void {
    echo strip_tags($message) . PHP_EOL;
};

$line('SENTRA SAGARA KLIMA — Diagnostik Instalasi (CLI)');
$line('====================================');
$line('PHP: ' . PHP_VERSION . (version_compare(PHP_VERSION, '8.2.0', '>=') ? ' [OK]' : ' [PERLU PHP 8.2+ PADA HOSTING]'));

foreach ([
    'pdo_mysql' => 'MySQL',
    'pdo_sqlite' => 'SQLite',
    'mbstring' => 'mbstring',
    'gd' => 'GD / WebP',
    'json' => 'JSON',
] as $extension => $label) {
    $line(sprintf('%-12s %s', $label . ':', extension_loaded($extension) ? 'OK' : 'TIDAK ADA'));
}

$line();
$line('File & izin');
$line('config.php: ' . (is_file($root . '/config.php') ? 'ada' : 'belum ada'));
$line('data/: ' . (is_dir($root . '/data') ? (is_writable($root . '/data') ? 'ada dan writable' : 'ada tetapi tidak writable') : 'belum ada'));

$requiredSeedFiles = [
    'products.json',
    'brands.json',
    'categories.json',
    'articles.json',
    'pages.json',
    'faqs.json',
    'testimonials.json',
];

$line();
$line('File data/seed');
foreach ($requiredSeedFiles as $file) {
    $path = $root . '/data/seed/' . $file;
    $line(sprintf('%-20s %s', $file, is_file($path) ? 'ada' : 'HILANG'));
}

if (!is_file($root . '/config.php')) {
    $line();
    $line('config.php belum ada. Jalankan installer dari browser, lalu ulangi pemeriksaan CLI.');
    exit(1);
}

try {
    require $root . '/app/bootstrap.php';

    $line();
    $line('Database (' . db_driver() . ')');
    $productCount = 0;

    foreach (['products', 'categories', 'brands', 'articles', 'pages', 'faqs', 'testimonials'] as $table) {
        try {
            $count = (int) db()->query("SELECT COUNT(*) FROM `$table`")->fetchColumn();
            $line(sprintf('%-16s %d baris', $table . ':', $count));
            if ($table === 'products') {
                $productCount = $count;
            }
        } catch (Throwable) {
            $line(sprintf('%-16s tabel tidak ada / belum termigrasi', $table . ':'));
        }
    }

    $line($productCount > 0
        ? "Database berisi $productCount produk."
        : 'Database belum berisi produk.');

    if ($search !== '') {
        $line();
        $line('Pencarian produk: ' . $search);
        $statement = db()->prepare(
            'SELECT id, sku, slug, name_id, published, published_at, images
             FROM products
             WHERE slug = ? OR sku = ? OR name_id LIKE ?
             ORDER BY id
             LIMIT 8'
        );
        $statement->execute([$search, $search, '%' . $search . '%']);
        $rows = $statement->fetchAll();

        if (!$rows) {
            $line('Tidak ada produk yang cocok. Periksa SKU, slug, atau nama produk.');
        }

        foreach ($rows as $row) {
            $line(sprintf(
                '#%d | %s | SKU: %s | slug: %s',
                (int) $row['id'],
                (string) $row['name_id'],
                (string) ($row['sku'] ?: '-'),
                (string) $row['slug']
            ));

            if ((int) $row['published'] !== 1) {
                $line('  Status: DRAFT (belum dipublikasikan).');
            } elseif (trim((string) $row['published_at']) !== '' && (strtotime((string) $row['published_at']) ?: 0) > time()) {
                $line('  Status: TERJADWAL untuk ' . (string) $row['published_at'] . '.');
            } else {
                $line('  Status: LIVE.');
            }

            $images = json_decode((string) $row['images'], true);
            $line('  Gambar: ' . (is_array($images) ? count($images) . ' file' : 'data gambar perlu diperiksa'));
        }

        $draftCount = (int) db()->query('SELECT COUNT(*) FROM products WHERE published = 0')->fetchColumn();
        $scheduledCount = (int) db()->query(
            "SELECT COUNT(*) FROM products
             WHERE published = 1 AND published_at IS NOT NULL
             AND published_at != '' AND published_at > '" . date('c') . "'"
        )->fetchColumn();

        $line("Ringkasan: $draftCount draft, $scheduledCount terjadwal.");
    }

    if ($reseed) {
        if (!$confirm) {
            $line();
            $line('Reseed TIDAK dijalankan. Ulangi dengan --reseed --yes setelah memastikan backup tersedia.');
            exit(2);
        }

        $line();
        $line('Menjalankan seeding resumable...');
        save_setting('seed_done', '');
        $stats = seed_data();
        $line('Hasil: ' . (json_encode($stats, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: 'hasil tidak dapat diserialisasi'));

        if (empty($stats['errors']) && empty($stats['missing'])) {
            save_setting('seed_done', SSK_VERSION);
            $line('Seeding selesai. Jumlah produk: ' . (int) ($stats['db']['products'] ?? 0));
        } else {
            $line('Seeding belum lengkap. Periksa daftar missing/errors di atas.');
        }
    }

    $logPath = $root . '/data/logs/php-error.log';
    if (is_file($logPath) && is_readable($logPath)) {
        $logLines = file($logPath, FILE_IGNORE_NEW_LINES) ?: [];
        $line();
        $line('15 baris terakhir data/logs/php-error.log');
        foreach (array_slice($logLines, -15) as $logLine) {
            $line($logLine);
        }
    }

    $line();
    $line('Selesai. Output ini hanya ditampilkan pada terminal server.');
} catch (Throwable $exception) {
    $line('Diagnostik gagal: ' . $exception->getMessage());
    exit(1);
}
