<?php
/**
 * SENTRA SAGARA KLIMA CMS — Bootstrap
 * ------------------------
 * Memuat konfigurasi, membuka koneksi database (MySQL/SQLite),
 * menyiapkan session, settings, i18n tiga bahasa (ID/EN/ZH),
 * dan instalasi otomatis bila database masih kosong.
 *
 * SENTRA SAGARA KLIMA — Pusat Sparepart AC & Kompresor AC
 * https://sagaraklima.web.id
 */

declare(strict_types=1);

date_default_timezone_set('Asia/Jakarta');

define('SSK_ROOT', dirname(__DIR__));
define('SSK_VERSION', '3.0.0');
define('SSK_CODENAME', 'CENDRAWASIH EMAS');
define('SSK_ASSET_VER', '3.0.0');
define('SSK_LANGS', ['id', 'en', 'zh']);

error_reporting(E_ALL);
ini_set('display_errors', '0');
ini_set('log_errors', '1');

if (!is_dir(SSK_ROOT . '/data/logs')) {
    @mkdir(SSK_ROOT . '/data/logs', 0775, true);
}
ini_set('error_log', SSK_ROOT . '/data/logs/php-error.log');

/* ================= Error log terpusat (Roadmap #79) =================
   Semua error/exception tidak tertangani → data/logs/app.log (JSONL).
   Viewer admin: /admin/logs (super admin). Fatal di akhir sesi ikut dicatat. */
$__klog = function (string $type, string $msg, string $file = '', int $line = 0): void {
    try {
        $row = json_encode([
            'ts'   => date('c'),
            'type' => $type,
            'msg'  => mb_substr($msg, 0, 500),
            'file' => str_replace(SSK_ROOT . '/', '', $file),
            'line' => $line,
            'uri'  => $_SERVER['REQUEST_URI'] ?? (PHP_SAPI === 'cli' ? 'cli' : ''),
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        file_put_contents(SSK_ROOT . '/data/logs/app.log', $row . "\n", FILE_APPEND | LOCK_EX);
    } catch (Throwable) {
    }
};
set_error_handler(function (int $no, string $msg, string $file = '', int $line = 0) use ($__klog): bool {
    if (!(error_reporting() & $no)) {
        return false;
    }
    if (!empty($GLOBALS['SSK_CONFIG']['debug'])) {
        return false; // mode debug: biarkan PHP menampilkan seperti biasa
    }
    $__klog('php-' . $no, $msg, $file, $line);
    return true;
}, E_ALL);
set_exception_handler(function (Throwable $e) use ($__klog): void {
    $__klog('uncaught', $e->getMessage() . ' [' . get_class($e) . ']', $e->getFile(), $e->getLine());
    if (PHP_SAPI !== 'cli') {
        http_response_code(500);
        header('Content-Type: text/html; charset=UTF-8');
        echo '<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><title>Terjadi Kesalahan</title></head>'
            . '<body style="font-family:sans-serif;text-align:center;padding:60px"><h1>500 — Terjadi kesalahan</h1>'
            . '<p>Tim kami sudah mencatat error ini. Coba beberapa saat lagi, atau hubungi kami via WhatsApp.</p></body></html>';
    }
});
register_shutdown_function(function () use ($__klog): void {
    $e = error_get_last();
    if ($e && in_array($e['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)) {
        $__klog('fatal', $e['message'], $e['file'], (int)$e['line']);
    }
});

if (!is_file(SSK_ROOT . '/config.php')) {
    // Belum terpasang: pakai config-sample agar installer tetap bisa jalan
    $GLOBALS['__SSK_CONFIG_MISSING'] = true;
    $GLOBALS['SSK_CONFIG'] = require SSK_ROOT . '/config-sample.php';
} else {
    $GLOBALS['SSK_CONFIG'] = require SSK_ROOT . '/config.php';
}

if (!empty($GLOBALS['SSK_CONFIG']['debug'])) {
    ini_set('display_errors', '1');
}

/* Lingkungan aplikasi (Roadmap #72 — staging environment):
   'production' (default) atau 'staging' via config.php → 'app_env'.
   Staging = seluruh respons diberi X-Robots-Tag noindex + meta robots +
   banner merah di admin. DIDEFINISIKAN SETELAH config dimuat
   (BUG-4 v1.9.0-dev fix: sebelumnya didefine sebelum config → selalu production). */
define('SSK_APP_ENV', ($GLOBALS['SSK_CONFIG']['app_env'] ?? 'production') === 'staging' ? 'staging' : 'production');
if (PHP_SAPI !== 'cli' && SSK_APP_ENV === 'staging') {
    header('X-Robots-Tag: noindex, nofollow', true);
}

/* Secrets management (Roadmap #74): bila 'env_file' di config menunjuk file
   di luar webroot, override kredensial dari file KEY=VALUE tersebut.
   Kunci yang dikenal: SSK_DB_HOST / _PORT / _NAME / _USER / _PASS.
   config.php bisa lalu di-commit sebagai template — rahasia tak pernah di repo. */
$__envFile = (string)($GLOBALS['SSK_CONFIG']['env_file'] ?? '');
if ($__envFile !== '' && is_file($__envFile)) {
    foreach (file($__envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $__ln) {
        $__ln = trim($__ln);
        if ($__ln === '' || str_starts_with($__ln, '#') || !str_contains($__ln, '=')) {
            continue;
        }
        [$__k, $__v] = array_map('trim', explode('=', $__ln, 2));
        $__v = trim($__v, "\"'");
        $__map = [
            'SSK_DB_HOST' => 'host', 'SSK_DB_PORT' => 'port',
            'SSK_DB_NAME' => 'name', 'SSK_DB_USER' => 'user',
            'SSK_DB_PASS' => 'pass',
        ];
        if (isset($__map[$__k])) {
            $GLOBALS['SSK_CONFIG']['db']['mysql'][$__map[$__k]] = $__v;
        } elseif ($__k === 'SSK_DEBUG') {
            $GLOBALS['SSK_CONFIG']['debug'] = in_array(strtolower($__v), ['1', 'true', 'yes'], true);
        }
    }
}

function cfg(): array
{
    return $GLOBALS['SSK_CONFIG'];
}

/* ================= Session ================= */

if (session_status() === PHP_SESSION_NONE) {
    $c = cfg();
    session_name($c['session_name'] ?? 'sagara_sess');
    session_set_cookie_params([
        'lifetime' => (int)($c['session_lifetime'] ?? 604800),
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure'   => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
    ]);
    session_start();
}

/* ================= Database ================= */

function db(): PDO
{
    static $pdo = null;
    if ($pdo !== null) {
        return $pdo;
    }
    $c = cfg()['db'];

    if (($c['driver'] ?? 'mysql') === 'mysql') {
        $m = $c['mysql'];
        $pdo = new PDO(
            "mysql:host={$m['host']};port=" . ((int)($m['port'] ?? 3306)) .
            ";dbname={$m['name']};charset={$m['charset']}",
            $m['user'],
            $m['pass'],
            [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]
        );
        $pdo->exec("SET SESSION sql_mode='STRICT_TRANS_TABLES,NO_ENGINE_SUBSTITUTION'");
    } else {
        $path = $c['sqlite_path'] ?? (SSK_ROOT . '/data/sagara.sqlite');
        if (!is_dir(dirname($path))) {
            @mkdir(dirname($path), 0775, true);
        }
        $pdo = new PDO('sqlite:' . $path, null, null, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        $pdo->exec('PRAGMA foreign_keys = ON');
        $pdo->exec('PRAGMA journal_mode = WAL');
    }
    return $pdo;
}

function db_driver(): string
{
    return (cfg()['db']['driver'] ?? 'mysql') === 'mysql' ? 'mysql' : 'sqlite';
}

/* ================= Settings (key-value) ================= */

function default_settings(): array
{
    return [
        // Identitas
        'site_name'        => 'SENTRA SAGARA KLIMA',
        'tagline_id'       => 'Pusat Kompresor, AC & Spare Part HVAC',
        'tagline_en'       => 'Compressor, AC & HVAC Parts Center',
        'tagline_zh'       => '空调压缩机与暖通配件中心',
        'site_url'         => 'https://sagaraklima.web.id',
        'seo_suffix'       => 'Sentra Sagara Klima — Pusat Kompresor, AC & Spare Part HVAC',
        'meta_default_id'  => 'Sentra Sagara Klima — distributor & toko kompresor AC, spare part, refrigerant, dan sistem pendingin terlengkap di Harco Glodok, Jakarta. Garansi resmi, harga grosir, kirim ke seluruh Indonesia.',
        'meta_default_en'  => 'Sentra Sagara Klima — complete distributor of AC compressors, spare parts, refrigerants, and cooling systems at Harco Glodok, Jakarta. Official warranty, wholesale prices, nationwide delivery.',
        'meta_default_zh'  => 'Sentra Sagara Klima——雅加达 Harco Glodok 最齐全的空调压缩机、配件、制冷剂及制冷系统经销商。正品保修，批发价格，印度尼西亚全境发货。',

        // Kontak (data resmi Sentra Sagara Klima)
        'office_name'      => 'SENTRA SAGARA KLIMA — Harco Glodok',
        'address'          => 'Harco Glodok Lt.5 Blok F10, Jl. Hayam Wuruk, Jakarta Barat, DKI Jakarta',
        'phone'            => '+62 813-1651-6524',
        'wa_number'        => '6281316516524',
        'wa_name_1'        => 'Tn. H. Gugun Gunara, S.E.',
        'wa_number_1'      => '6281316516524',
        'wa_name_2'        => 'Ibu Dewi Indrayani',
        'wa_number_2'      => '62811330857',
        'email'            => 'sales@sagaraklima.web.id',
        'business_hours'   => 'Mo-Sa 08:00-17:00',
        'maps_query'       => 'Harco Glodok, Jl. Hayam Wuruk, Jakarta Barat',

        // Sosial & marketplace
        'instagram'        => '',
        'facebook'         => '',
        'tiktok'           => '',
        'tokopedia'        => '',
        'shopee'           => '',

        // SEO & analytics
        'og_image'         => '/assets/img/brand/og-cover.jpg',
        'ga4_id'           => '',
        'meta_pixel_id'    => '',
        'gsc_verification' => '',

        // Heatmap-lite (Roadmap #67) — default MATI, aktifkan via Pengaturan
        'heat_enabled'     => '0',

        // Sistem Pengunjung (v1.17.0 KUNTUL EMAS) — first-party tanpa PII;
        // rekam kunjungan + badge live di footer, matikan via Pengaturan
        'visits_enabled'   => '1',
        'visits_live_badge' => '1',

        // Asisten AI Sagara (Fase 9 — step 83/84/85): 1 = widget tampil;
        // ai_endpoint kosong = rule engine lokal pintar (nol biaya, nol API)
        'sagara_enabled'   => '1',
        'ai_endpoint'      => '',
        'ai_key'           => '',
        'ai_model'         => '',

        // Lingkungan (Roadmap #72): production | staging — staging = noindex otomatis
        'app_env'          => 'production',

        // API publik (Roadmap #89) — kunci opsional; kosong = API terbuka
        'api_key'          => '',

        // Statistik resmi perusahaan (konsisten lintas i18n + JSON-LD)
        'stat_year'        => '2007',
        'stat_projects'    => '7439',
        'stat_provinces'   => '38',
        'stat_products'    => '151',

        // Perilaku
        'default_lang'     => 'id',
        'maintenance'      => '0',
        'currency'         => 'IDR',
        'shipping_note_id' => 'Ongkir dihitung tim CS sesuai berat & tujuan. Estimasi cepat: chat WhatsApp kami.',
        'shipping_note_en' => 'Shipping is calculated by our CS team based on weight & destination. Quick estimate: chat us on WhatsApp.',
        'shipping_note_zh' => '运费由客服团队根据重量和目的地计算。快速估价请通过 WhatsApp 联系我们。',
    ];
}

function settings(): array
{
    static $s = null;
    if ($s !== null) {
        return $s;
    }
    $s = default_settings();
    try {
        foreach (db()->query('SELECT `key`, value FROM settings') as $row) {
            $s[$row['key']] = $row['value'];
        }
    } catch (Throwable) {
        require_once __DIR__ . '/schema.php';
        install_schema();
        foreach (db()->query('SELECT `key`, value FROM settings') as $row) {
            $s[$row['key']] = $row['value'];
        }
    }
    return $s;
}

function setting(string $key, string $default = ''): string
{
    $s = settings();
    return (string)($s[$key] ?? '') !== '' ? (string)$s[$key] : $default;
}

function save_setting(string $key, string $value): void
{
    // `key` adalah reserved word MySQL → selalu pakai backtick (kompatibel SQLite)
    try {
        $st = db()->prepare('INSERT INTO settings (`key`, value) VALUES (?, ?) ON DUPLICATE KEY UPDATE value = VALUES(value)');
        $st->execute([$key, $value]);
    } catch (PDOException) {
        $st = db()->prepare('INSERT INTO settings (`key`, value) VALUES (?, ?) ON CONFLICT(`key`) DO UPDATE SET value = excluded.value');
        $st->execute([$key, $value]);
    }
}

/* ================= i18n — Indonesia / English / 中文 ================= */

function current_lang(): string
{
    static $lang = null;
    if ($lang !== null) {
        return $lang;
    }
    $allowed = SSK_LANGS;
    // 1) ?lang=... (URL switcher)
    $q = $_GET['lang'] ?? '';
    if (in_array($q, $allowed, true)) {
        $lang = $q;
        setcookie('sagara_lang', $q, [
            'expires'  => time() + 31536000,
            'path'     => '/',
            'httponly' => false,
            'samesite' => 'Lax',
            'secure'   => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
        ]);
        return $lang;
    }
    // 2) cookie
    $ck = $_COOKIE['sagara_lang'] ?? '';
    if (in_array($ck, $allowed, true)) {
        return $lang = $ck;
    }
    // 3) default setting
    $def = setting('default_lang', 'id');
    return $lang = in_array($def, $allowed, true) ? $def : 'id';
}

function lang_data(?string $lang = null): array
{
    static $cache = [];
    $lang = $lang ?? current_lang();
    if (!isset($cache[$lang])) {
        $file = SSK_ROOT . '/lang/' . basename($lang) . '.php';
        $cache[$lang] = is_file($file) ? (require $file) : [];
    }
    return $cache[$lang];
}

function t(string $key): string
{
    $d = lang_data();
    if (isset($d[$key]) && $d[$key] !== '') {
        return $d[$key];
    }
    // fallback ke bahasa Indonesia lalu EN agar UI tidak pernah kosong
    $id = lang_data('id');
    if (isset($id[$key]) && $id[$key] !== '') {
        return $id[$key];
    }
    $en = lang_data('en');
    return $en[$key] ?? $key;
}

/**
 * Ambil field multibahasa dari row DB dengan rantai fallback:
 * lang aktif → id → en → zh. contoh: tf($row, 'name') → $row['name_zh'] dst.
 */
function tf(array $row, string $field): string
{
    $suffix = ['id' => '_id', 'en' => '_en', 'zh' => '_zh'];
    $lang = current_lang();
    $order = [$field . $suffix[$lang], $field . '_id', $field . '_en', $field . '_zh', $field];
    foreach ($order as $k) {
        if (isset($row[$k]) && trim((string)$row[$k]) !== '') {
            return (string)$row[$k];
        }
    }
    return '';
}

/* ================= URL helper ================= */

function base_url(): string
{
    $c = cfg()['base_url'] ?? '';
    if ($c !== '') {
        return rtrim($c, '/');
    }
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https')
        || (($_SERVER['SERVER_PORT'] ?? '') == 443);
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    return ($https ? 'https' : 'http') . '://' . $host;
}

function use_rewrite(): bool
{
    if (!empty(cfg()['force_no_rewrite'])) {
        return false;
    }
    return !in_array(PHP_SAPI, ['cli-server', 'cli'] , true) || isset($_SERVER['SSK_REWRITE']);
}

/** URL subbahasa /en/ /zh/ aktif? (Roadmap #51 — opsional, default tetap ?lang=) */
function sublang_on(): bool
{
    static $on = null;
    if ($on !== null) {
        return $on;
    }
    try {
        return $on = setting('sublang_urls') === '1';
    } catch (Throwable) {
        return $on = false;
    }
}

/**
 * Bangun URL internal. Contoh: u('/produk/daikin-ftkc25tvm4', ['lang'=>'en'])
 * mode rewrite  : /produk/daikin-ftkc25tvm4
 * mode tanpa rewrite: /index.php/produk/daikin-ftkc25tvm4
 */
function u_plain(string $path = '/', array $params = []): string
{
    $path = '/' . ltrim($path, '/');
    $url = use_rewrite() ? $path : '/index.php' . $path;
    if ($params) {
        $qs = http_build_query($params);
        $url .= (str_contains($url, '?') ? '&' : '?') . $qs;
    }
    return $url;
}

/**
 * u() — sama seperti u_plain, plus awalan bahasa aktif ketika
 * URL subbahasa aktif (Roadmap #51): /en/produk, /zh/kontak, dst.
 * Admin, API, asset, dan path yang sudah berprefix tidak disisipi.
 */
function u(string $path = '/', array $params = []): string
{
    $url = u_plain($path, $params);
    if (sublang_on() && current_lang() !== 'id'
        && !preg_match('#^/(index\.php/)?(en|zh)(/|\?|$)#', $url)
        && !str_starts_with($url, '/admin') && !str_starts_with($url, '/api')
        && !str_starts_with($url, '/assets')) {
        $lang = current_lang();
        $url  = use_rewrite()
            ? '/' . $lang . $url
            : '/index.php/' . $lang . preg_replace('#^/index\.php#', '', $url);
    }
    return $url;
}

/* ================= Instalasi otomatis & modul ================= */

// Belum terpasang (config.php belum ada): jangan sentuh database —
// index.php akan mengarahkan pengunjung ke installer.
if (!empty($GLOBALS['__SSK_CONFIG_MISSING'])) {
    require_once __DIR__ . '/helpers.php';
    return;
}

require_once __DIR__ . '/schema.php';
require_once __DIR__ . '/migrations.php';
require_once __DIR__ . '/helpers.php';

/* DB setengah terpasang (mis. install terputus) tidak boleh bikin 500 —
   catat ke log, situs tetap hidup, cek-sagara.php yang bantu diagnosis. */
try {
    db()->query('SELECT 1 FROM settings LIMIT 1');
} catch (Throwable) {
    try {
        install_schema();
    } catch (Throwable $e) {
        error_log('[SENTRA SAGARA KLIMA] install_schema otomatis gagal: ' . $e->getMessage());
    }
}

try {
    migrate_light();
} catch (Throwable $e) {
    error_log('[SENTRA SAGARA KLIMA] migrate_light gagal: ' . $e->getMessage());
}

/* Migration system formal (Roadmap #80) — migrasi tertunda dijalankan
   otomatis & tercatat di tabel `migrations`; aman dipanggil tiap request. */
try {
    migrations_run();
} catch (Throwable $e) {
    error_log('[SENTRA SAGARA KLIMA] migrations_run gagal: ' . $e->getMessage());
}

/* ================= Self-heal seeding (v1.0.3) =================
   Instalasi yang terputus di tengah seeding (timeout hosting, eksekusi
   dibunuh server, dsb.) dilanjutkan OTOMATIS di request pertama yang
   lewat: seed_data() resumable (INSERT IGNORE, bagian yang sudah
   lengkap dilewati). Flag seed_done hanya diset bila SEMUA bagian
   sukses — kalau tidak, request berikutnya melanjutkan lagi. */
try {
    if (!setting('seed_done')) {
        $stats = seed_data();
        if (empty($stats['errors']) && empty($stats['missing'])) {
            save_setting('seed_done', SSK_VERSION);
            error_log('[SENTRA SAGARA KLIMA] seeding lengkap: ' . json_encode($stats));
        } else {
            error_log('[SENTRA SAGARA KLIMA] seeding belum lengkap (dilanjutkan otomatis): ' . json_encode($stats));
        }
    }
} catch (Throwable $e) {
    error_log('[SENTRA SAGARA KLIMA] self-heal seeding gagal: ' . $e->getMessage());
}

require_once __DIR__ . '/models.php';
require_once __DIR__ . '/seo.php';
require_once __DIR__ . '/sagara.php';   /* Modul Sagara: feed marketplace + AI God Mode (v3.0.0) */
