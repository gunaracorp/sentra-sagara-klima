<?php
/**
 * SENTRA SAGARA KLIMA — GOD MODE INSTALLER (gaya WordPress "5-minute install", lebih canggih).
 *
 * Jalankan : https://domainmu.com/install.php
 * Langkah  : 1) Cek syarat server → 2) Database (SQLite tanpa config ATAU MySQL cPanel)
 *            → 3) Identitas toko + akun admin → SELESAI (semua tabel + data awal otomatis).
 * Selesai  : file install.lock dibuat — installer menolak jalan lagi (aman).
 *
 * Cukup 1 database MySQL + 1 user database. Semua tabel dibuat otomatis oleh installer.
 */

declare(strict_types=1);

session_name('ssk_installer');
session_start();

define('ROOT', __DIR__);
$LOCK = ROOT . '/install.lock';

/* Guard: fungsi e() juga didefinisikan app/helpers.php (direquire bootstrap di langkah 3).
   Tanpa guard, installer fatal "Cannot redeclare e()" dan installasi gagal setengah jalan. */
if (!function_exists('e')) {
    function e(string $s): string { return htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
}

/* ---------- CSS wizard (self-contained, mobile-first) ---------- */

define('INSTALL_CSS', '
*{box-sizing:border-box}body{margin:0;font:15px/1.6 -apple-system,"Segoe UI",Arial,sans-serif;color:#13222e;background:linear-gradient(160deg,#eef4fb,#dfeaf5);min-height:100vh}
.wrap{max-width:680px;margin:0 auto;padding:28px 16px 40px}
.head{text-align:center;margin-bottom:20px}.logo{font-size:1.3rem;font-weight:800;color:#0b6ec9}.sub{color:#5b6b7a;font-size:.9rem;margin:4px 0 14px}
.steps{display:flex;gap:6px;justify-content:center;flex-wrap:wrap}.stp{background:#fff;border:1px solid #c9d8e6;border-radius:999px;padding:4px 12px;font-size:.8rem;color:#64748b}
.stp.cur{background:#0b6ec9;color:#fff;border-color:#0b6ec9;font-weight:700}.stp.done{background:#e6f7ee;border-color:#9ad4b5;color:#1a7f4b}
.card{background:#fff;border-radius:12px;box-shadow:0 3px 16px rgba(20,40,70,.09);padding:26px 28px;margin-bottom:14px}
.card.ok{border-top:5px solid #25b36b}.card.err{border-top:5px solid #e5484d;background:#fff5f5}
.ic{font-size:2.6rem}h1{font-size:1.25rem;margin:8px 0 6px}h2{font-size:.95rem;margin:16px 0 6px;color:#0b6ec9;text-transform:uppercase;letter-spacing:.5px}
.dim{color:#5b6b7a;font-size:.88rem}
.checks{list-style:none;padding:0;margin:10px 0}.checks li{padding:7px 10px;border-radius:8px;margin:4px 0;background:#f6f9fc}.checks li.ok{color:#1a7f4b}.checks li.bad{color:#c03538;background:#fdf0f0}
.checks li small{color:#7b8ba0;float:right}
.btn{display:inline-block;background:#0b6ec9;color:#fff;border:0;border-radius:9px;padding:12px 22px;font-size:.95rem;font-weight:700;cursor:pointer;text-decoration:none;margin-top:10px}
.btn:hover{background:#095aa8}.btn.ghost{background:#fff;color:#0b6ec9;border:1.5px solid #0b6ec9}
.radio{display:block;border:2px solid #dbe6f0;border-radius:10px;padding:12px 14px;margin:8px 0;cursor:pointer}.radio.sel{border-color:#0b6ec9;background:#f0f7ff}
.radio input{margin-right:8px}
.frow{margin:10px 0}.frow label{display:block;font-size:.85rem;color:#33475b;margin-bottom:4px;font-weight:600}
.frow input{width:100%;padding:11px 12px;border:1.5px solid #c9d8e6;border-radius:8px;font-size:.95rem}
.frow input:focus{outline:none;border-color:#0b6ec9;box-shadow:0 0 0 3px rgba(11,110,201,.15)}
.hint{background:#fff8e6;border:1px solid #f0dfa8;border-radius:8px;padding:10px 12px;font-size:.85rem;margin:10px 0}
.help{background:#f0f7ff;border:1px solid #c9dff5;border-radius:10px;padding:12px 16px;font-size:.87rem;margin-top:14px;text-align:left}
.help ol{margin:6px 0 0;padding-left:20px}.help code{background:#e4eefb;padding:1px 5px;border-radius:4px}
.acts{display:flex;gap:10px;flex-wrap:wrap;justify-content:center;margin:16px 0}
.foot{text-align:center;color:#7b8ba0;font-size:.8rem}code{background:#eef2f7;padding:1px 5px;border-radius:4px;font-size:.85em}
@media(max-width:520px){.card{padding:20px 16px}.stp{padding:3px 9px;font-size:.72rem}}');

/* ---------- Deteksi "sudah terinstall" ---------- */

$installed = is_file($LOCK);
if (!$installed && is_file(ROOT . '/config.php')) {
    try {
        $c = require ROOT . '/config.php';
        if (($c['db']['driver'] ?? '') === 'mysql') {
            $m = $c['db']['mysql'];
            $dsn = "mysql:host={$m['host']};port={$m['port']};dbname={$m['name']};charset={$m['charset']}";
            $pdo = new PDO($dsn, $m['user'], $m['pass']);
        } else {
            $pdo = new PDO('sqlite:' . $c['db']['sqlite_path']);
        }
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        if ((int)$pdo->query('SELECT COUNT(*) FROM settings')->fetchColumn() > 0) {
            @file_put_contents($LOCK, 'terinstall ' . date('c') . PHP_EOL);
            $installed = true;
        }
    } catch (Throwable) {
        /* DB belum ada / config belum diisi → masih boleh install */
    }
}

/* ---------- Halaman "sudah terinstall" ---------- */

if ($installed) {
    http_response_code(200);
    ?><!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Sudah Terinstall — SSK Installer</title>
    <style><?= INSTALL_CSS ?></style></head><body><div class="card ok">
    <div class="ic">✅</div><h1>Toko sudah terinstall</h1>
    <p>Installer terkunci demi keamanan. Kamu bisa:</p>
    <ol style="text-align:left">
      <li>Buka toko: <b><a href="/">/</a></b> · Login admin: <b><a href="/admin">/admin</a></b></li>
      <li>Pengaturan toko: Admin → <b>Pengaturan</b> (WA, gateway, pajak, dll.)</li>
      <li>Reinstall dari nol: hapus file <code>install.lock</code> via File Manager, lalu muat ulang halaman ini.</li>
    </ol></div></body></html><?php
    exit;
}

/* ---------- Cek syarat server (step 1) ---------- */

function req_checks(): array {
    $wData = is_dir(ROOT . '/data') ? is_writable(ROOT . '/data') : is_writable(ROOT);
    $wUp = is_dir(ROOT . '/uploads') ? is_writable(ROOT . '/uploads') : is_writable(ROOT);
    return [
        ['PHP ≥ 8.0', version_compare(PHP_VERSION, '8.0.0', '>='), PHP_VERSION],
        ['Ekstensi PDO', extension_loaded('pdo'), 'pdo'],
        ['Driver SQLite', extension_loaded('pdo_sqlite'), 'pdo_sqlite'],
        ['Driver MySQL', extension_loaded('pdo_mysql'), 'pdo_mysql'],
        ['GD (resize gambar)', extension_loaded('gd'), 'gd'],
        ['cURL (WA gateway/feeds)', function_exists('curl_init'), 'curl'],
        ['Folder data/ dapat ditulis', $wData, 'data/'],
        ['Folder uploads/ dapat ditulis', $wUp, 'uploads/'],
        ['config.php dapat ditulis', is_writable(ROOT . '/config.php'), 'config.php'],
    ];
}

/* ---------- Tulis config.php dari wizard ---------- */

function write_config(array $db): bool {
    $drv = var_export($db['driver'], true);
    $h = var_export((string)($db['mysql']['host'] ?? 'localhost'), true);
    $p = (int)($db['mysql']['port'] ?? 3306);
    $n = var_export((string)($db['mysql']['name'] ?? 'klima'), true);
    $u = var_export((string)($db['mysql']['user'] ?? ''), true);
    $pw = var_export((string)($db['mysql']['pass'] ?? ''), true);
    $php = "<?php
/**
 * SENTRA SAGARA KLIMA — Konfigurasi aplikasi.
 * DIHASILKAN OTOMATIS oleh install.php pada " . date('c') . ".
 * Pengaturan toko (nama, WA, pajak, dll.) cukup dari Admin → Pengaturan.
 */

return [
    // ---- Database ----
    'db' => [
        'driver' => {$drv},
        'sqlite_path' => __DIR__ . '/data/klima.sqlite',
        'mysql' => [
            'host' => {$h},
            'port' => {$p},
            'name' => {$n},
            'user' => {$u},
            'pass' => {$pw},
            'charset' => 'utf8mb4',
        ],
    ],

    // ---- URL dasar (kosong = auto-detect) ----
    'base_url' => '',

    // ---- Session ----
    'session_name' => 'ssk_session',
    'session_lifetime' => 60 * 60 * 24 * 7,

    // ---- Upload ----
    'upload_max_mb' => 5,
    'upload_dir' => __DIR__ . '/uploads',

    // ---- Debug (false di production) ----
    'debug' => false,

    // ---- Bahasa default UI ----
    'lang_default' => 'id',
];
";
    return file_put_contents(ROOT . '/config.php', $php, LOCK_EX) !== false;
}

/* ---------- Proses POST wizard ---------- */

$s = $_SESSION['ssk_inst'] ?? [];
$err = '';
$step = max(1, min(4, (int)($_GET['step'] ?? 1)));

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['step'] ?? '') === '2') {
    $drv = ($_POST['driver'] ?? '') === 'mysql' ? 'mysql' : 'sqlite';
    $db = ['driver' => $drv, 'mysql' => []];
    if ($drv === 'mysql') {
        $db['mysql'] = [
            'host' => trim($_POST['host'] ?? 'localhost') ?: 'localhost',
            'port' => (int)($_POST['port'] ?? 3306) ?: 3306,
            'name' => trim($_POST['name'] ?? ''),
            'user' => trim($_POST['user'] ?? ''),
            'pass' => (string)($_POST['pass'] ?? ''),
        ];
        if ($db['mysql']['name'] === '' || $db['mysql']['user'] === '') {
            $err = 'Nama database dan user MySQL wajib diisi (lihat panduan cPanel di kotak bawah).';
        } else {
            try {
                /* God mode: koneksi tanpa dbname dulu → buat database jika belum ada */
                $dsn = "mysql:host={$db['mysql']['host']};port={$db['mysql']['port']};charset=utf8mb4";
                $pdo = new PDO($dsn, $db['mysql']['user'], $db['mysql']['pass']);
                $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
                $pdo->exec('CREATE DATABASE IF NOT EXISTS `' . str_replace('`', '', $db['mysql']['name']) . '` COLLATE utf8mb4_unicode_ci');
                $pdo->exec('USE `' . str_replace('`', '', $db['mysql']['name']) . '`');
                $pdo->query('SELECT 1');
            } catch (Throwable $ex) {
                $err = 'Koneksi MySQL gagal: ' . $ex->getMessage() . ' — cek kembali nama db/user/password di cPanel.';
            }
        }
    } else {
        try {
            $pdo = new PDO('sqlite:' . ROOT . '/data/klima.sqlite');
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $pdo->exec('SELECT 1');
        } catch (Throwable $ex) {
            $err = 'SQLite gagal: ' . $ex->getMessage();
        }
    }
    if ($err === '') {
        $_SESSION['ssk_inst'] = $s = ['db' => $db];
        header('Location: ?step=3');
        exit;
    }
    $step = 2;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['step'] ?? '') === '3') {
    if (empty($s['db'])) {
        header('Location: ?step=2');
        exit;
    }
    $name = trim($_POST['site_name'] ?? '') ?: 'SENTRA SAGARA KLIMA';
    $tagline = trim($_POST['tagline'] ?? '') ?: 'Pusat Kompresor, AC & Spare Part HVAC';
    $wa = preg_replace('/\D/', '', (string)($_POST['wa_number'] ?? ''));
    $email = trim($_POST['email'] ?? '');
    $admName = trim($_POST['adm_name'] ?? '');
    $admEmail = trim($_POST['adm_email'] ?? '');
    $admPass = (string)($_POST['adm_pass'] ?? '');
    if ($admName === '' || !filter_var($admEmail, FILTER_VALIDATE_EMAIL) || strlen($admPass) < 8) {
        $err = 'Nama admin, email admin yang valid, dan password minimal 8 karakter wajib diisi.';
        $step = 3;
    } else {
        if (!write_config($s['db'])) {
            $err = 'Gagal menulis config.php — pastikan file dapat ditulis (chmod 644 / milik user benar).';
            $step = 3;
        } else {
            try {
                require ROOT . '/app/bootstrap.php'; /* auto-install: schema + seed + settings default */
                /* Buat akun admin pertama langsung (skip first-run di /admin) */
                if ((int)db()->query('SELECT COUNT(*) FROM users')->fetchColumn() === 0) {
                    db()->prepare('INSERT INTO users (name, email, password_hash, role, created_at) VALUES (?,?,?,?,?)')
                        ->execute([$admName, $admEmail, password_hash($admPass, PASSWORD_DEFAULT), 'admin', date('c')]);
                }
                /* Identitas toko */
                save_setting('site_name', $name);
                save_setting('tagline', $tagline);
                if ($wa !== '') save_setting('wa_number', $wa);
                if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    save_setting('email', $email);
                    save_setting('notify_email', $email);
                }
                @file_put_contents($LOCK, 'terinstall ' . date('c') . ' · PHP ' . PHP_VERSION . PHP_EOL);
                unset($_SESSION['ssk_inst']);
                header('Location: ?step=4');
                exit;
            } catch (Throwable $ex) {
                $err = 'Instalasi gagal: ' . $ex->getMessage();
                $step = 3;
            }
        }
    }
}

$checks = req_checks();
$okAll = !in_array(false, array_column($checks, 1), true);
$drvSel = $s['db']['driver'] ?? 'sqlite';
?><!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>GOD MODE Installer — Sentra Sagara Klima</title>
<style><?= INSTALL_CSS ?></style>
</head>
<body>
<div class="wrap">
  <header class="head">
    <div class="logo">❄️ SENTRA SAGARA KLIMA</div>
    <div class="sub">GOD MODE Installer — seperti WordPress, tapi lebih siap pakai</div>
    <div class="steps">
      <?php foreach ([1 => 'Syarat', 2 => 'Database', 3 => 'Toko & Admin', 4 => 'Selesai'] as $i => $lbl): ?>
        <span class="stp <?= $step === $i ? 'cur' : ($step > $i ? 'done' : '') ?>"><?= $step > $i ? '✔' : $i ?> <?= $lbl ?></span>
      <?php endforeach; ?>
    </div>
  </header>

<?php if ($err): ?><div class="card err">⚠️ <?= e($err) ?></div><?php endif; ?>

<?php if ($step === 1): ?>
  <div class="card">
    <h1>1 · Cek Syarat Server</h1>
    <p class="dim">Kalau ada yang merah, hubungi support hosting atau sesuaikan. MySQL &amp; SQLite cukup <b>satu saja</b>.</p>
    <ul class="checks">
      <?php foreach ($checks as [$lbl, $ok, $note]): ?>
        <li class="<?= $ok ? 'ok' : 'bad' ?>"><span><?= $ok ? '✔' : '✘' ?></span> <?= e($lbl) ?> <small><?= e((string)$note) ?></small></li>
      <?php endforeach; ?>
    </ul>
    <p class="dim">Tidak wajib semua hijau: tanpa GD fitur resize dimatikan otomatis, tanpa cURL WA gateway nonaktif, tanpa pdo_mysql tetap bisa pakai SQLite.</p>
    <form method="get"><input type="hidden" name="step" value="2"><button class="btn">Lanjut ke Database →</button></form>
  </div>

<?php elseif ($step === 2): ?>
  <div class="card">
    <h1>2 · Database — cukup SATU database</h1>
    <form method="post">
      <input type="hidden" name="step" value="2">
      <label class="radio <?= $drvSel === 'sqlite' ? 'sel' : '' ?>">
        <input type="radio" name="driver" value="sqlite" <?= $drvSel === 'sqlite' ? 'checked' : '' ?> onchange="document.getElementById('mysqlbox').style.display='none'">
        <b>SQLite — REKOMENDASI</b><br><small class="dim">Nol konfigurasi. Data tersimpan di 1 file (data/klima.sqlite). Cocok untuk hampir semua shared hosting cPanel. Backup = salin file.</small>
      </label>
      <label class="radio <?= $drvSel === 'mysql' ? 'sel' : '' ?>">
        <input type="radio" name="driver" value="mysql" <?= $drvSel === 'mysql' ? 'checked' : '' ?> onchange="document.getElementById('mysqlbox').style.display='block'">
        <b>MySQL cPanel</b><br><small class="dim">Pilih ini jika ingin kelola data via phpMyAdmin / app lain. Cukup <b>1 database + 1 user</b>.</small>
      </label>

      <div id="mysqlbox" style="<?= $drvSel === 'mysql' ? '' : 'display:none' ?>">
        <div class="frow"><label>Host</label><input name="host" value="<?= e($s['db']['mysql']['host'] ?? 'localhost') ?>"></div>
        <div class="frow"><label>Port</label><input name="port" value="<?= e((string)($s['db']['mysql']['port'] ?? '3306')) ?>"></div>
        <div class="frow"><label>Nama Database</label><input name="name" placeholder="mis. cpaneluser_klima" value="<?= e($s['db']['mysql']['name'] ?? '') ?>"></div>
        <div class="frow"><label>User Database</label><input name="user" placeholder="mis. cpaneluser_klima" value="<?= e($s['db']['mysql']['user'] ?? '') ?>"></div>
        <div class="frow"><label>Password</label><input type="password" name="pass" autocomplete="new-password"></div>
        <div class="hint">💡 Database belum dibuat? Tidak apa — installer <b>membuatnya otomatis</b> (CREATE DATABASE). Yang penting user punya hak penuh di database itu.</div>
        <div class="help">
          <b>Panduan 60 detik di cPanel:</b>
          <ol>
            <li>cPanel → <b>MySQL® Database Wizard</b></li>
            <li>Step 1: buat database — 1 saja, mis. <code>klima</code> (jadi <code>cpaneluser_klima</code>)</li>
            <li>Step 2: buat user + password kuat</li>
            <li>Step 3: centang <b>ALL PRIVILEGES</b></li>
            <li>Salin nama db &amp; user (selalu ber-prefix <code>cpaneluser_</code>) ke form di atas</li>
          </ol>
        </div>
      </div>
      <button class="btn">🔗 Uji Koneksi &amp; Lanjut →</button>
    </form>
  </div>

<?php elseif ($step === 3): ?>
  <div class="card">
    <h1>3 · Identitas Toko &amp; Akun Admin</h1>
    <form method="post" autocomplete="on">
      <input type="hidden" name="step" value="3">
      <h2>🏪 Toko</h2>
      <div class="frow"><label>Nama Toko</label><input name="site_name" value="SENTRA SAGARA KLIMA" required></div>
      <div class="frow"><label>Tagline</label><input name="tagline" value="Pusat Kompresor, AC &amp; Spare Part HVAC"></div>
      <div class="frow"><label>WhatsApp (format 62…, bisa dikosongkan)</label><input name="wa_number" placeholder="6281234567890"></div>
      <div class="frow"><label>Email Toko / Notifikasi Order</label><input type="email" name="email" placeholder="cs@domainmu.com"></div>
      <h2>🔐 Akun Admin</h2>
      <div class="frow"><label>Nama Kamu</label><input name="adm_name" required></div>
      <div class="frow"><label>Email Admin (untuk login)</label><input type="email" name="adm_email" required></div>
      <div class="frow"><label>Password (min. 8 karakter)</label><input type="password" name="adm_pass" minlength="8" required autocomplete="new-password"></div>
      <button class="btn">🚀 Pasang Sekarang (semua tabel + data awal otomatis)</button>
      <p class="dim">Ditulis otomatis: <code>config.php</code> · 13 tabel + data seed katalog · akun admin · install.lock pengaman.</p>
    </form>
  </div>

<?php else: ?>
  <div class="card ok">
    <div class="ic">🎉</div>
    <h1>Terinstall! Toko Siap Jalan</h1>
    <p>WordPress butuh 5 menit — toko ini kurang dari itu. 😎</p>
    <div class="acts">
      <a class="btn" href="/">🛒 Buka Toko</a>
      <a class="btn ghost" href="/admin">🔐 Login Admin (email &amp; password tadi)</a>
    </div>
    <div class="help">
      <b>Setelah ini (5 menit terakhir):</b>
      <ol>
        <li>Admin → <b>Pengaturan</b>: isi WA Gateway (Fonnte/Wablas) supaya order masuk otomatis ke WhatsApp CS.</li>
        <li>cPanel → <b>Cron Jobs</b>: <code>php /home/USER/public_html/cron/backup.php</code> (backup harian 02.00) &amp; <code>php /home/USER/public_html/cron/report.php</code> (laporan Senin 07.30) — panduan lengkap di <code>DEPLOY.md</code>.</li>
        <li>Opsional tapi disarankan: hapus <code>install.php</code> dari server.</li>
        <li>Stripe-free gratis: semua fitur jalan tanpa langganan apa pun. 🎁</li>
      </ol>
    </div>
  </div>
<?php endif; ?>

  <footer class="foot">Sentra Sagara Klima v3 · GOD MODE Installer · Panduan lengkap ada di <code>PANDUAN-INSTALL.md</code></footer>
</div>
</body>
</html>
