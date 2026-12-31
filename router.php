<?php
/**
 * SENTRA SAGARA KLIMA CMS — Router untuk PHP built-in server (local dev / uji).
 * Jalankan:  php -S localhost:8000 router.php
 * (Di shared hosting Apache, .htaccess yang mengatur ini.)
 */

$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$file = __DIR__ . $path;

if ($path !== '/' && file_exists($file) && !is_dir($file)) {
    // aset statis / file nyata dilayani langsung
    return false;
}
if (str_starts_with($path, '/install.php')) {
    $_SERVER['SCRIPT_NAME'] = '/install.php';
    require __DIR__ . '/install.php';
    return true;
}
if (str_starts_with($path, '/admin')) {
    $_SERVER['SCRIPT_NAME'] = '/admin/index.php';
    $_SERVER['SSK_REWRITE'] = '1';
    chdir(__DIR__ . '/admin');
    require __DIR__ . '/admin/index.php';
    return true;
}
$_SERVER['SCRIPT_NAME'] = '/index.php';
$_SERVER['SSK_REWRITE'] = '1';
chdir(__DIR__);
require __DIR__ . '/index.php';
