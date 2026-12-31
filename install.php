<?php
/**
 * SENTRA SAGARA KLIMA CMS — Web Installer (ala WordPress, 4 langkah)
 * -------------------------------------------------------
 * Langkah 1: Cek persyaratan + pilih bahasa installer
 * Langkah 2: Konfigurasi database (MySQL direkomendasikan / SQLite mode demo)
 * Langkah 3: Konfigurasi situs + akun admin + kontak resmi (terisi otomatis)
 * Langkah 4: Instalasi → selesai (installer otomatis terkunci)
 *
 * Keamanan: file config.php ditulis oleh installer; setelah selesai,
 * config.php 'installed' => true membuat installer menolak dijalankan lagi.
 */

declare(strict_types=1);

error_reporting(E_ALL);
ini_set('display_errors', '1');

@set_time_limit(0);           // seeding 739 produk bebas limit waktu hosting
@ini_set('memory_limit', '512M');

$ROOT = __DIR__;
$lockFile = $ROOT . '/config.php';

/* Escape helper lokal (dipakai template installer) — tidak bentrok dengan helpers.php */
if (!function_exists('e')) {
    function e(mixed $v): string
    {
        return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

/* Bahasa installer (?ilang=id|en|zh) */
$ilang = in_array($_GET['ilang'] ?? 'id', ['id', 'en', 'zh'], true) ? ($_GET['ilang'] ?? 'id') : 'id';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['ilang'])) {
    $ilang = in_array($_POST['ilang'], ['id', 'en', 'zh'], true) ? $_POST['ilang'] : $ilang;
}
$installLang = require $ROOT . '/lang/installer.php';
$L = $installLang[$ilang];

/* ---------- Roadmap #75: tolak PHP < 8.0 secara keras ----------
   Halaman mandiri dengan petunjuk upgrade (cPanel: Select PHP Version). */
if (version_compare(PHP_VERSION, '8.0.0', '<')) {
    $t = [
        'id' => ['PHP Terlalu Lama', 'SENTRA SAGARA KLIMA CMS membutuhkan PHP 8.0 atau lebih baru. Server ini menjalankan PHP ' . PHP_VERSION . '.', 'Upgrade via cPanel → "Select PHP Version" (pilih 8.1/8.2/8.3) → Save → muat ulang halaman ini.'],
        'en' => ['PHP Too Old', 'SENTRA SAGARA KLIMA CMS requires PHP 8.0 or newer. This server runs PHP ' . PHP_VERSION . '.', 'Upgrade via cPanel → "Select PHP Version" (choose 8.1/8.2/8.3) → Save → reload this page.'],
        'zh' => ['PHP 版本过低', 'SENTRA SAGARA KLIMA CMS 需要 PHP 8.0 或更高版本。当前服务器 PHP 版本：' . PHP_VERSION . '。', '请在 cPanel → "Select PHP Version" 选择 8.1/8.2/8.3 → 保存 → 刷新本页。'],
    ][$ilang] ?? ['id' => ''];
    http_response_code(503);
    header('Content-Type: text/html; charset=UTF-8');
    echo '<!DOCTYPE html><html lang="' . e($ilang) . '"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
        . '<title>SENTRA SAGARA KLIMA CMS — PHP ' . e(PHP_VERSION) . '</title><link rel="stylesheet" href="/assets/css/install.css"></head>'
        . '<body><div class="inst-box"><img src="/assets/img/brand/logo.png" alt="" width="84"><h1>' . e($t[0]) . '</h1>'
        . '<p>' . e($t[1]) . '</p><p class="muted">' . e($t[2]) . '</p>'
        . '<p><code style="display:inline-block;padding:6px 14px;background:#0d223e;color:#31d0e8;border-radius:8px">PHP ' . e(PHP_VERSION) . ' · MySQL 5.7+ / MariaDB 10.3+ · MySQL或SQLite</code></p></div></body></html>';
    exit;
}

/* Sudah terpasang? tolak. */
if (is_file($lockFile)) {
    $cfg = require $lockFile;
    if (!empty($cfg['installed'])) {
        echo installer_done_page($L);
        exit;
    }
}

/* ---------- Helpers installer ---------- */

function req_checks(string $ROOT): array
{
    $up = function_exists('ini_get') ? strtolower((string)ini_get('upload_max_filesize')) : '';
    return [
        ['PHP ≥ 8.0', version_compare(PHP_VERSION, '8.0.0', '>='), PHP_VERSION],
        ['PDO MySQL', extension_loaded('pdo_mysql'), 'pdo_mysql'],
        ['SQLite (mode demo)', extension_loaded('pdo_sqlite'), 'pdo_sqlite'],
        ['GD (pemroses gambar)', extension_loaded('gd'), 'gd'],
        ['mbstring', extension_loaded('mbstring'), 'mbstring'],
        ['data/ writable', is_writable($ROOT . '/data') || @mkdir($ROOT . '/data', 0775, true), '0775'],
        ['config.php writable', !is_file($ROOT . '/config.php') || is_writable($ROOT . '/config.php'), ''],
    ];
}

function installer_done_page(array $L): string
{
    $l = htmlspecialchars($L['already'], ENT_QUOTES, 'UTF-8');
    return "<!DOCTYPE html><html><head><meta charset='UTF-8'><meta name='viewport' content='width=device-width,initial-scale=1'>
    <title>SENTRA SAGARA KLIMA CMS</title><link rel='stylesheet' href='/assets/css/install.css'></head>
    <body><div class='inst-box'><img src='/assets/img/brand/logo.png' alt='' width='84'><h1>SENTRA SAGARA KLIMA CMS</h1>
    <p>{$l}</p><p><a class='btn' href='/'>← Home</a> · <a class='btn' href='/admin/'>Admin →</a></p></div></body></html>";
}

/* ---------- Proses langkah 2 → tulis config sementara di session ---------- */
session_start();

$step = 1;
if (isset($_GET['step'])) {
    $step = max(1, min(4, (int)$_GET['step']));
}

$dbCfg   = $_SESSION['inst_db'] ?? null;
$errors  = [];
$connected = false;

/* POST langkah 2: tes koneksi DB */
if ($step === 2 && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $driver = ($_POST['driver'] ?? 'mysql') === 'sqlite' && extension_loaded('pdo_sqlite') ? 'sqlite' : 'mysql';
    if ($driver === 'mysql') {
        $m = [
            'host' => trim((string)($_POST['host'] ?? 'localhost')) ?: 'localhost',
            'port' => (int)($_POST['port'] ?? 3306) ?: 3306,
            'name' => trim((string)($_POST['name'] ?? '')),
            'user' => trim((string)($_POST['user'] ?? '')),
            'pass' => (string)($_POST['pass'] ?? ''),
            'charset' => 'utf8mb4',
        ];
        if ($m['name'] === '' || $m['user'] === '') {
            $errors[] = $L['err_db_fields'];
        } else {
            try {
                $pdo = new PDO(
                    "mysql:host={$m['host']};port={$m['port']};charset=utf8mb4",
                    $m['user'], $m['pass'],
                    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_TIMEOUT => 8]
                );
                // coba pakai DB; bila belum ada, coba buat
                try {
                    $pdo->exec("USE `{$m['name']}`");
                } catch (PDOException) {
                    try {
                        $pdo->exec("CREATE DATABASE `{$m['name']}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
                        $pdo->exec("USE `{$m['name']}`");
                    } catch (PDOException) {
                        $errors[] = sprintf($L['err_db_nocreate'], htmlspecialchars($m['name'], ENT_QUOTES, 'UTF-8'));
                    }
                }
                $connected = true;
                $_SESSION['inst_db'] = $m + ['driver' => 'mysql'];
            } catch (PDOException $ex) {
                $errors[] = sprintf($L['err_db_conn'], htmlspecialchars($ex->getMessage(), ENT_QUOTES, 'UTF-8'));
            }
        }
        if ($connected) {
            header('Location: ?step=3');
            exit;
        }
    } else {
        $_SESSION['inst_db'] = ['driver' => 'sqlite'];
        header('Location: ?step=3');
        exit;
    }
}

/* POST langkah 3: jalankan instalasi penuh (langkah 4) */
if ($step === 3 && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (empty($_SESSION['inst_db'])) {
        header('Location: ?step=2');
        exit;
    }
    $adminEmail = trim((string)($_POST['admin_email'] ?? ''));
    $adminPass  = (string)($_POST['admin_password'] ?? '');
    $adminName  = trim((string)($_POST['admin_name'] ?? '')) ?: 'Admin SENTRA SAGARA KLIMA';

    if (!filter_var($adminEmail, FILTER_VALIDATE_EMAIL)) {
        $errors[] = $L['err_email'];
    }
    if (strlen($adminPass) < 8) {
        $errors[] = $L['err_pass'];
    }

    if (!$errors) {
        /* tulis config.php */
        $c = $_SESSION['inst_db'];
        $cfgPhp = "<?php\n// SENTRA SAGARA KLIMA CMS — dibuat otomatis oleh installer " . date('c') . "\nreturn [\n"
            . "    'installed' => true,\n"
            . "    'debug' => false,\n"
            . "    'force_no_rewrite' => " . (!empty($_POST['no_rewrite']) ? 'true' : 'false') . ",\n"
            . "    'base_url' => '',\n"
            . "    'db' => [\n"
            . "        'driver' => '" . ($c['driver'] === 'sqlite' ? 'sqlite' : 'mysql') . "',\n";
        if ($c['driver'] === 'mysql') {
            $esc = fn(string $s) => addslashes($s);
            $cfgPhp .= "        'mysql' => ['host' => '{$esc($c['host'])}', 'port' => {$c['port']}, 'name' => '{$esc($c['name'])}', 'user' => '{$esc($c['user'])}', 'pass' => '{$esc($c['pass'])}', 'charset' => 'utf8mb4'],\n"
                . "        'sqlite_path' => __DIR__ . '/data/sagara.sqlite',\n";
        } else {
            $cfgPhp .= "        'mysql' => ['host' => 'localhost', 'port' => 3306, 'name' => '', 'user' => '', 'pass' => '', 'charset' => 'utf8mb4'],\n"
                . "        'sqlite_path' => __DIR__ . '/data/sagara.sqlite',\n";
        }
        $cfgPhp .= "    ],\n    'session_name' => 'sagara_sess',\n    'session_lifetime' => 604800,\n];\n";

        if (@file_put_contents($ROOT . '/config.php', $cfgPhp) === false) {
            $errors[] = $L['err_config'];
        } else {
            /* Jalankan instalasi: bootstrap asli membaca config.php yang baru ditulis.
               Tabel belum ada → bootstrap otomatis menjalankan install_schema() + seed trilingual. */
            try {
                require $ROOT . '/app/bootstrap.php';
                // pastikan schema benar-benar terpasang
                try {
                    db()->query('SELECT COUNT(*) FROM products');
                } catch (Throwable) {
                    install_schema();
                }
                // simpan pengaturan kontak resmi dari form (prefiks s_)
                foreach ($_POST as $k => $v) {
                    if (str_starts_with((string)$k, 's_') && is_string($v) && trim($v) !== '') {
                        save_setting(substr((string)$k, 2), trim($v));
                    }
                }
                // buat 3 akun: 1 super admin + 2 editor produk (info & cs)
                // v4.0.0: bila email admin sudah ada (seed default memakai email yang sama) → perbarui,
                // bukan gagal dengan "UNIQUE constraint failed" (instalasi tetap sukses).
                $st = db()->prepare('INSERT INTO users (name, email, password_hash, role, created_at) VALUES (?,?,?,?,?)');
                $hashEditor = password_hash($adminPass, PASSWORD_DEFAULT);
                $q = db()->prepare('SELECT id FROM users WHERE email = ?');
                $q->execute([$adminEmail]);
                if ($uid = $q->fetchColumn()) {
                    $up = db()->prepare("UPDATE users SET name = ?, password_hash = ?, role = 'admin' WHERE id = ?");
                    $up->execute([$adminName, $hashEditor, (int)$uid]);
                } else {
                    $st->execute([$adminName, $adminEmail, $hashEditor, 'admin', date('c')]);
                }
                foreach ([
                    [(string)($_POST['info_email'] ?? ''), 'Tim Info SENTRA SAGARA KLIMA'],
                    [(string)($_POST['cs_email'] ?? ''), 'Tim CS SENTRA SAGARA KLIMA'],
                ] as [$em, $nm]) {
                    $em = trim($em);
                    if ($em !== '' && filter_var($em, FILTER_VALIDATE_EMAIL) && strcasecmp($em, $adminEmail) !== 0) {
                        try {
                            $st->execute([$nm, $em, $hashEditor, 'editor', date('c')]);
                        } catch (Throwable) {
                            // email dobel/tidak valid → lewati, instalasi tetap sukses
                        }
                    }
                }
                audit('install', 'system', null, 'SENTRA SAGARA KLIMA CMS v' . SSK_VERSION . ' installed');
                /* Statistik seeding NYATA untuk halaman selesai (v1.0.3) —
                   halaman "Instalasi Berhasil" menampilkan angka terverifikasi,
                   bukan klaim; kalau 0 produk, peringatan + link cek-sagara. */
                try {
                    $_SESSION['inst_seed'] = [
                        (int)db()->query('SELECT COUNT(*) FROM products')->fetchColumn(),
                        (int)db()->query('SELECT COUNT(*) FROM brands')->fetchColumn(),
                        (int)db()->query('SELECT COUNT(*) FROM articles')->fetchColumn(),
                    ];
                } catch (Throwable) {
                    $_SESSION['inst_seed'] = [0, 0, 0];
                }
                unset($_SESSION['inst_db']);
                header('Location: ?step=4');
                exit;
            } catch (Throwable $ex) {
                $errors[] = sprintf($L['err_install'], htmlspecialchars($ex->getMessage(), ENT_QUOTES, 'UTF-8'));
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="<?= e($ilang) ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title>SENTRA SAGARA KLIMA CMS — Installer</title>
<link rel="icon" type="image/png" href="/assets/img/brand/favicon-64.png">
<link rel="stylesheet" href="/assets/css/install.css">
</head>
<body>
<div class="aurora" aria-hidden="true"><span class="orb orb-1"></span><span class="orb orb-2"></span><span class="grid-overlay"></span></div>

<div class="inst-box">
    <header class="inst-head">
        <img src="/assets/img/brand/logo.png" alt="SENTRA SAGARA KLIMA" width="72" height="72">
        <div>
            <h1>SENTRA SAGARA KLIMA CMS</h1>
            <p>Pusat Sparepart AC &amp; Kompresor AC · sagaraklima.web.id</p>
        </div>
        <nav class="inst-lang">
            <?php foreach (['id' => 'ID', 'en' => 'EN', 'zh' => '中文'] as $lg => $nm): ?>
            <a href="?step=<?= $step ?>&ilang=<?= $lg ?>" class="<?= $lg === $ilang ? 'on' : '' ?>"><?= $nm ?></a>
            <?php endforeach; ?>
        </nav>
    </header>

    <ol class="inst-steps">
        <?php foreach ([1 => $L['s1'], 2 => $L['s2'], 3 => $L['s3'], 4 => $L['s4']] as $i => $nm): ?>
        <li class="<?= $step === $i ? 'now' : ($step > $i ? 'done' : '') ?>">
            <span><?= $step > $i ? '✓' : $i ?></span> <?= e($nm) ?>
        </li>
        <?php endforeach; ?>
    </ol>

    <?php foreach ($errors as $er): ?>
    <div class="flash flash-err"><?= $er ?></div>
    <?php endforeach; ?>

    <?php if ($step === 1): ?>
    <h2><?= e($L['welcome_title']) ?></h2>
    <p class="lead"><?= e($L['welcome_text']) ?></p>
    <table class="req-table">
        <?php foreach (req_checks($ROOT) as $rc): ?>
        <tr class="<?= $rc[1] ? 'ok' : 'fail' ?>">
            <td><?= $rc[1] ? '✅' : '❌' ?></td><th><?= e($rc[0]) ?></th><td><?= e((string)$rc[2]) ?></td>
        </tr>
        <?php endforeach; ?>
    </table>
    <p class="muted"><?= e($L['req_note']) ?></p>
    <div class="inst-actions">
        <a class="btn btn-glow" href="?step=2&ilang=<?= e($ilang) ?>"><?= e($L['next']) ?> →</a>
    </div>

    <?php elseif ($step === 2): ?>
    <h2><?= e($L['db_title']) ?></h2>
    <p class="lead"><?= e($L['db_text']) ?></p>
    <form method="post" class="inst-form" data-driver-toggle>
        <input type="hidden" name="ilang" value="<?= e($ilang) ?>">

        <div class="driver-pick">
            <label class="drv"><input type="radio" name="driver" value="mysql" checked onchange="toggleDrv(this)">
                <div><strong>MySQL (<?= e($L['db_mysql']) ?>)</strong><small><?= e($L['db_mysql_sub']) ?></small></div></label>
            <label class="drv"><input type="radio" name="driver" value="sqlite" onchange="toggleDrv(this)">
                <div><strong>SQLite (<?= e($L['db_sqlite']) ?>)</strong><small><?= e($L['db_sqlite_sub']) ?></small></div></label>
        </div>

        <div id="mysqlFields">
            <div class="row2">
                <label><?= e($L['db_host']) ?><input type="text" name="host" value="localhost" required></label>
                <label><?= e($L['db_port']) ?><input type="number" name="port" value="3306"></label>
            </div>
            <div class="row2">
                <label><?= e($L['db_name']) ?> *<input type="text" name="name" placeholder="sagara" required></label>
                <label><?= e($L['db_user']) ?> *<input type="text" name="user" placeholder="cpanel_user" required></label>
            </div>
            <label><?= e($L['db_pass']) ?><input type="password" name="pass"></label>
            <p class="muted"><?= e($L['db_hint_cpanel']) ?></p>
        </div>

        <div id="sqliteNote" style="display:none">
            <p class="muted"><?= e($L['db_sqlite_note']) ?></p>
        </div>

        <div class="inst-actions">
            <a class="btn btn-ghost" href="?step=1&ilang=<?= e($ilang) ?>">← <?= e($L['back']) ?></a>
            <button class="btn btn-glow" type="submit"><?= e($L['db_test']) ?> →</button>
        </div>
    </form>

    <?php elseif ($step === 3): ?>
    <h2><?= e($L['site_title']) ?></h2>
    <p class="lead"><?= e($L['site_text']) ?></p>
    <form method="post" class="inst-form">
        <input type="hidden" name="ilang" value="<?= e($ilang) ?>">
        <div class="row2">
            <label><?= e($L['ad_name']) ?><input type="text" name="admin_name" value="Admin SENTRA SAGARA KLIMA"></label>
            <label><?= e($L['ad_email']) ?> * (super admin — akses penuh)<input type="email" name="admin_email" value="admin@sagaraklima.web.id" required></label>
        </div>
        <div class="row2">
            <label>Editor Info — khusus tambah/edit produk<input type="email" name="info_email" value="info@sagaraklima.web.id"></label>
            <label>Editor CS — khusus tambah/edit produk<input type="email" name="cs_email" value="cs@sagaraklima.web.id"></label>
        </div>
        <label><?= e($L['ad_pass']) ?> * (dipakai ketiga akun)<input type="password" name="admin_password" minlength="8" required value="B3rk@h165165"></label>
        <p class="muted"><?= e($L['ad_pass_note']) ?> Ganti password ketiga akun dari menu <b>Pengguna</b> setelah login pertama.</p>

        <h3><?= e($L['contact_title']) ?></h3>
        <p class="muted"><?= e($L['contact_note']) ?></p>
        <div class="row3">
            <label><?= e($L['c1']) ?><input type="text" name="s_wa_name_1" value="Gugun Gunara"></label>
            <label><?= e($L['c2']) ?><input type="text" name="s_wa_name_2" value="Ibu Dewi Indrayani"></label>
        </div>
        <div class="row3">
            <label>WA 1<input type="text" name="s_wa_number_1" value="6281316516524"></label>
            <label>WA 2<input type="text" name="s_wa_number_2" value="62811330857"></label>
        </div>

        <label class="check"><input type="checkbox" name="no_rewrite"> <?= e($L['opt_no_rewrite']) ?></label>

        <div class="inst-actions">
            <a class="btn btn-ghost" href="?step=2&ilang=<?= e($ilang) ?>">← <?= e($L['back']) ?></a>
            <button class="btn btn-glow btn-lg" type="submit">🚀 <?= e($L['install_now']) ?></button>
        </div>
    </form>

    <?php else: ?>
    <div class="done">
        <span class="done-mark">🎉</span>
        <h2><?= e($L['done_title']) ?></h2>
        <p class="lead"><?= e($L['done_text']) ?></p>
        <?php $seedInfo = $_SESSION['inst_seed'] ?? null; unset($_SESSION['inst_seed']); ?>
        <div class="done-info">
            <?php if ($seedInfo && (int)($seedInfo[0] ?? 0) > 0): ?>
            <p>📦 <?= e($L['done_seed']) ?> Terverifikasi: <b><?= (int)$seedInfo[0] ?> produk</b>, <?= (int)$seedInfo[1] ?> merek, <?= (int)$seedInfo[2] ?> artikel.</p>
            <?php else: ?>
            <p style="background:#fff3cd;border:1px solid #e0a800;border-radius:8px;padding:.75rem 1rem;color:#664d03">⚠️ Instalasi inti sukses, tapi <b>produk belum ter-seed (0)</b>. Jalankan di Terminal cPanel: <code>php cek-sagara.php --reseed --yes</code> → seeding ulang (aman, tanpa duplikat), dan pastikan folder <code>data/seed/</code> berisi 9 file JSON di File Manager. (Sejak v1.16.1 alat ini CLI-only — tidak bisa dibuka lewat browser; lihat <code>docs/SECURITY.md</code>.)</p>
            <?php endif; ?>
            <p>🔐 <?= e($L['done_lock']) ?></p>
        </div>
        <div class="inst-actions center">
            <a class="btn btn-glow btn-lg" href="/admin/"><?= e($L['done_admin']) ?> →</a>
            <a class="btn btn-outline btn-lg" href="/"><?= e($L['done_site']) ?> →</a>
        </div>
        <p class="muted"><?= e($L['done_tutorial']) ?> <code>docs/TUTORIAL-LENGKAP.md</code></p>
    </div>
    <?php endif; ?>
</div>

<script>
function toggleDrv(r) {
    document.getElementById('mysqlFields').style.display = r.value === 'mysql' ? '' : 'none';
    document.getElementById('sqliteNote').style.display = r.value === 'sqlite' ? '' : 'none';
}
</script>
</body>
</html>
