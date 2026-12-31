<?php
/**
 * SENTRA SAGARA KLIMA CMS — Builder Demo Static (GitHub Pages)
 * ==================================================
 * Membangun snapshot HTML statis 3 bahasa dari CMS yang berjalan di
 * PHP built-in server + SQLite, lalu menuliskannya ke folder target
 * (worktree branch gh-pages). Dipakai untuk memperbarui demo
 * https://gunaracorp.github.io/sentra-sagara-klima/ setiap rilis.
 *
 * Pemakaian (di mesin dev, bukan di hosting produksi):
 *   php tools/build-demo.php --target=/path/ghpages \
 *        [--base=https://gunaracorp.github.io/sentra-sagara-klima]
 *
 * Yang dilakukan:
 *   1. Menulis config.php demo (SQLite segar + base_url Pages) — config
 *      produksi yang ada dibackup otomatis ke config.php.bak-<timestamp>.
 *   2. Seeding otomatis lewat bootstrap (resumable, v1.0.3).
 *   3. Menghidupkan `php -S` + health-check /status.json.
 *   4. Crawling semua rute × 3 bahasa (id root / /en / /zh) dengan curl_multi.
 *   5. Menstaticize-kan tiap halaman: URL → .html absolut Pages, inject
 *      `SSK.staticSite`, og:url bersih.
 *   6. Menyalin assets/, membuat search-index.json (img absolut — perbaikan
 *      gambar 404 di autocomplete demo), robots.txt, feed.xml.html, 404.html.
 *
 * Folder target yang dipertahankan: .git, .nojekyll, unduh/ (arsip rilis).
 */

declare(strict_types=1);

$opts    = getopt('', ['target:', 'base::']);
$ROOT    = dirname(__DIR__);
$target  = rtrim((string)($opts['target'] ?? ''), '/');
$base    = rtrim((string)($opts['base'] ?? 'https://gunaracorp.github.io/sentra-sagara-klima'), '/');

if ($target === '' || str_contains($target, $ROOT)) {
    fwrite(STDERR, "Pemakaian: php tools/build-demo.php --target=/path/ghpages [--base=URL]\nTarget tidak boleh di dalam repo.\n");
    exit(1);
}

echo "SENTRA SAGARA KLIMA demo builder → {$target}\nBase  : {$base}\n";

/* ───────── 1. Konfigurasi demo ───────── */
$cfgFile = $ROOT . '/config.php';
$demoCfg = [
    'installed'        => true,
    'debug'            => false,
    'force_no_rewrite' => false,
    'base_url'         => $base,
    'db'               => [
        'driver'      => 'sqlite',
        'sqlite_path' => $ROOT . '/data/sagara.sqlite',
        'mysql'       => ['host' => 'localhost', 'port' => 3306, 'name' => 'sagara', 'user' => '', 'pass' => '', 'charset' => 'utf8mb4'],
    ],
    'session_name'     => 'sagara_demo_sess',
    'session_lifetime' => 3600,
];

if (is_file($cfgFile)) {
    $cur = (array)(require $cfgFile);
    $isDemo = ($cur['db']['driver'] ?? '') === 'sqlite' && ($cur['base_url'] ?? '') === $base;
    if (!$isDemo) {
        $bak = $cfgFile . '.bak-' . date('Ymd-His');
        copy($cfgFile, $bak);
        echo "⚠  config.php produksi dibackup → {$bak}\n";
    }
} else {
    echo "ℹ  config.php belum ada — dibuat (gitignored).\n";
}
file_put_contents($cfgFile, "<?php\n// DIBUAT OTOMATIS oleh tools/build-demo.php — konfigurasi demo SQLite\nreturn " . var_export($demoCfg, true) . ";\n");

/* DB SQLite segar agar seeding mulai dari nol (idempoten) */
foreach (['sagara.sqlite', 'sagara.sqlite-wal', 'sagara.sqlite-shm'] as $f) {
    @unlink($ROOT . '/data/' . $f);
}

/* ───────── 2. Bootstrap + seeding otomatis ───────── */
$_SERVER['SSK_REWRITE'] = '1';
$_SERVER['SCRIPT_NAME']      = '/index.php';
require $ROOT . '/app/bootstrap.php';

save_setting('sublang_urls', '1');   // aktifkan URL /en/ /zh/ untuk snapshot

$counts = [];
foreach (['products' => 'produk', 'brands' => 'merek', 'categories' => 'kategori', 'articles' => 'artikel'] as $tbl => $label) {
    $counts[$tbl] = (int)db()->query("SELECT COUNT(*) c FROM {$tbl}")->fetch()['c'];
}
echo "Seeding: " . json_encode($counts) . "\n";
if ($counts['products'] < 700) {
    fwrite(STDERR, "✗ Produk kurang dari 700 — seeding gagal. Cek data/logs/php-error.log\n");
    exit(1);
}

/* ───────── 3. PHP built-in server ───────── */
$port = 8791;
$cmd  = escapeshellarg(PHP_BINARY) . ' -S 127.0.0.1:' . $port . ' router.php';
$proc = proc_open($cmd, [1 => ['file', $ROOT . '/data/logs/demo-server.log', 'w'], 2 => ['file', $ROOT . '/data/logs/demo-server.log', 'w']], $pipes, $ROOT);
if (!is_resource($proc)) {
    fwrite(STDERR, "✗ Gagal menjalankan PHP built-in server.\n");
    exit(1);
}
$health = function () use ($port): bool {
    $ch = curl_init("http://127.0.0.1:{$port}/status.json");
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 3, CURLOPT_CONNECTTIMEOUT => 2, CURLOPT_NOSIGNAL => true]);
    $body = curl_exec($ch);
    curl_close($ch);
    return is_string($body) && str_contains($body, '"database":"ok"');
};
$up = false;
for ($i = 0; $i < 40; $i++) {
    if ($health()) { $up = true; break; }
    usleep(500000);
}
if (!$up) {
    fwrite(STDERR, "✗ Server tidak hidup setelah 20 detik.\n");
    proc_terminate($proc);
    exit(1);
}
echo "Server: http://127.0.0.1:{$port} ✓\n";

/* ───────── 4. Daftar rute × bahasa ───────── */
static $pageMap = [
    '/'              => 'index.html',
    '/produk'        => 'produk.html',
    '/artikel'       => 'artikel.html',
    '/kontak'        => 'kontak.html',
    '/keranjang'     => 'keranjang.html',
    '/tentang-kami'  => 'tentang-kami.html',
    '/area-layanan'  => 'area-layanan.html',
    '/favorit'       => 'favorit.html',
];
$jobs = [];
foreach (['' => 'id', '/en' => 'en', '/zh' => 'zh'] as $pre => $lg) {
    $outPre = $pre === '' ? '' : ltrim($pre, '/') . '/';
    foreach ($pageMap as $path => $out) {
        $jobs[] = ['path' => $pre . $path, 'out' => $outPre . $out, 'lang' => $lg];
    }
    foreach (db()->query('SELECT slug FROM products ORDER BY id')->fetchAll() as $r) {
        $jobs[] = ['path' => $pre . '/produk/' . $r['slug'], 'out' => $outPre . 'produk/' . $r['slug'] . '.html', 'lang' => $lg];
    }
    foreach (db()->query('SELECT slug FROM categories ORDER BY id')->fetchAll() as $r) {
        $jobs[] = ['path' => $pre . '/kategori/' . $r['slug'], 'out' => $outPre . 'kategori/' . $r['slug'] . '.html', 'lang' => $lg];
    }
    foreach (db()->query('SELECT slug FROM brands ORDER BY id')->fetchAll() as $r) {
        $jobs[] = ['path' => $pre . '/merek/' . $r['slug'], 'out' => $outPre . 'merek/' . $r['slug'] . '.html', 'lang' => $lg];
    }
    foreach (db()->query('SELECT slug FROM articles ORDER BY id')->fetchAll() as $r) {
        $jobs[] = ['path' => $pre . '/artikel/' . $r['slug'], 'out' => $outPre . 'artikel/' . $r['slug'] . '.html', 'lang' => $lg];
    }
    foreach (db()->query("SELECT slug FROM pages WHERE slug <> 'tentang-kami'")->fetchAll() as $r) {
        $jobs[] = ['path' => $pre . '/halaman/' . $r['slug'], 'out' => $outPre . $r['slug'] . '.html', 'lang' => $lg];
    }
}
$jobs[] = ['path' => '/robots.txt', 'out' => '', 'lang' => 'id'];            // tulis robots statis manual
$jobs[] = ['path' => '/feed.xml',   'out' => 'feed.xml.html', 'lang' => 'id'];
$jobs[] = ['path' => '/status.json', 'out' => 'status.json', 'lang' => 'id'];
$jobs[] = ['path' => '/__probe-404-xyz', 'out' => '404.html', 'lang' => 'id'];
/* Sitemap statis untuk demo (Roadmap #18 #25) — loc di-rewrite ke .html */
foreach (['sitemap.xml' => '/sitemap.xml', 'sitemap-index.xml' => '/sitemap-index.xml',
          'sitemap-produk-1.xml' => '/sitemap-produk-1.xml', 'sitemap-gambar.xml' => '/sitemap-gambar.xml'] as $out => $sp) {
    $jobs[] = ['path' => $sp, 'out' => $out, 'lang' => 'id', 'xml' => true];
}
echo "Total halaman: " . count($jobs) . "\n";

/* ───────── 5. Crawl paralel (curl_multi) ───────── */
$mh  = curl_multi_init();
$chs = [];
$queue = $jobs;
$results = [];
$CONC = 16;

$spawn = function () use (&$queue, &$chs, $mh, $port, $CONC) {
    while (count($chs) < $CONC && $queue) {
        $j  = array_shift($queue);
        $ch = curl_init('http://127.0.0.1:' . $port . $j['path']);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 30,
            CURLOPT_NOSIGNAL       => true,
        ]);
        curl_multi_add_handle($mh, $ch);
        $chs[(int)$ch] = ['ch' => $ch, 'job' => $j];
    }
};
$spawn();
do {
    curl_multi_exec($mh, $running);
    curl_multi_select($mh, 0.2);
    while (($info = curl_multi_info_read($mh)) !== false) {
        $key = (int)$info['handle'];
        $job = $chs[$key]['job'];
        $body = curl_multi_getcontent($info['handle']);
        $code = (int)curl_getinfo($info['handle'], CURLINFO_RESPONSE_CODE);
        $results[$job['out']] = ['body' => $body, 'code' => $code, 'job' => $job];
        curl_multi_remove_handle($mh, $info['handle']);
        curl_close($info['handle']);
        unset($chs[$key]);
        $spawn();
    }
} while ($running || $chs);
curl_multi_close($mh);

/* ───────── 6. Siapkan target ───────── */
$keep = ['.git', '.nojekyll', 'unduh'];
foreach (['produk', 'kategori', 'merek', 'artikel', 'en', 'zh', 'assets'] as $d) {
    $p = $target . '/' . $d;
    if (is_dir($p)) {
        exec('rm -rf ' . escapeshellarg($p));
    }
}
foreach (glob($target . '/*.html') ?: [] as $f) {
    @unlink($f);
}
@unlink($target . '/robots.txt');
foreach ($keep as $k) {
    if ($k !== '.git' && $k !== '.nojekyll' && !is_dir($target . '/' . $k) && !is_file($target . '/' . $k)) {
        continue;
    }
}
foreach (['produk', 'kategori', 'merek', 'artikel', 'en', 'zh'] as $d) {
    @mkdir($target . '/' . $d, 0777, true);
    @mkdir($target . '/en/' . $d, 0777, true);
    @mkdir($target . '/zh/' . $d, 0777, true);
}
file_put_contents($target . '/.nojekyll', '');

/* Salin assets repo → demo */
exec('cp -R ' . escapeshellarg($ROOT . '/assets') . ' ' . escapeshellarg($target . '/assets'), $o, $rcCopy);
if ($rcCopy !== 0) {
    fwrite(STDERR, "✗ Gagal menyalin assets/\n");
    proc_terminate($proc);
    exit(1);
}

/* ───────── 7. Staticize: rewrite URL → .html absolut Pages ───────── */
$mapUrl = function (string $raw) use ($base): ?string {
    $q = '';
    if (($pos = strpos($raw, '?')) !== false) {
        $q   = substr($raw, $pos);
        $raw = substr($raw, 0, $pos);
    }
    if (str_starts_with($raw, $base)) {
        $raw = substr($raw, strlen($base));
        if ($raw === '') { $raw = '/'; }
    }
    if (str_starts_with($raw, '/index.php')) {
        $raw = substr($raw, strlen('/index.php'));
        if ($raw === '') { $raw = '/'; }
    }
    if ($raw === '/' || $raw === '') {
        return $base . '/' . $q;
    }
    /* prefix bahasa → petakan bagian dalamnya */
    if (preg_match('#^/(en|zh)(/.*)?$#', $raw, $m)) {
        $lang = $m[1];
        $rest = $m[2] ?? '';
        $inner = null;
        if ($rest === '' || $rest === '/') {
            $inner = '/';
        } elseif (preg_match('#^/(produk|artikel)(?:/(.+))?$#', $rest, $m2)) {
            $inner = '/' . $m2[1] . (isset($m2[2]) ? '/' . $m2[2] . '.html' : '.html');
        } elseif (preg_match('#^/(kategori|merek)/(.+)$#', $rest, $m2)) {
            $inner = '/' . $m2[1] . '/' . $m2[2] . '.html';
        } elseif (preg_match('#^/halaman/(.+)$#', $rest, $m2)) {
            $inner = '/' . $m2[1] . '.html';
        } elseif (in_array($rest, ['/kontak', '/keranjang', '/tentang-kami', '/area-layanan', '/favorit'], true)) {
            $inner = $rest . '.html';
        } elseif (str_starts_with($rest, '/assets/') || str_starts_with($rest, '/data/')) {
            $inner = $rest;
        } else {
            return null;
        }
        return $base . '/' . $lang . $inner . $q;
    }
    if (preg_match('#^/(produk|artikel)(?:/(.+))?$#', $raw, $m)) {
        return $base . '/' . $m[1] . (isset($m[2]) ? '/' . $m[2] . '.html' : '.html') . $q;
    }
    if (preg_match('#^/(kategori|merek)/(.+)$#', $raw, $m)) {
        return $base . '/' . $m[1] . '/' . $m[2] . '.html' . $q;
    }
    if (preg_match('#^/halaman/(.+)$#', $raw, $m)) {
        return $base . '/' . $m[1] . '.html' . $q;
    }
    foreach (['/kontak' => 'kontak.html', '/keranjang' => 'keranjang.html', '/tentang-kami' => 'tentang-kami.html',
              '/area-layanan' => 'area-layanan.html', '/favorit' => 'favorit.html'] as $p => $out) {
        if ($raw === $p) {
            return $base . '/' . $out . $q;
        }
    }
    if (str_starts_with($raw, '/assets/') || str_starts_with($raw, '/data/') || $raw === '/favicon.ico') {
        return $base . $raw . $q;
    }
    if ($raw === '/robots.txt') {
        return $base . '/robots.txt' . $q;
    }
    if ($raw === '/feed.xml' || $raw === '/rss.xml') {
        return $base . '/feed.xml.html' . $q;
    }
    return null;
};

$staticize = function (string $html) use ($mapUrl): string {
    $html = preg_replace_callback('~(href|src|action)="([^"]+)"~', function ($m) use ($mapUrl) {
        if ($m[2] === '' || $m[2][0] === '#' || str_starts_with($m[2], 'mailto:') || str_starts_with($m[2], 'tel:') || str_starts_with($m[2], 'javascript:')) {
            return $m[0];
        }
        if (!str_starts_with($m[2], '/') && !str_starts_with($m[2], 'http')) {
            return $m[0];
        }
        $mapped = $mapUrl($m[2]);
        return $mapped === null ? $m[0] : $m[1] . '="' . $mapped . '"';
    }, $html) ?? $html;
    /* og:url / og:image / twitter:image pakai attr content */
    $html = preg_replace_callback('~(property="og:(?:url|image)"|name="twitter:image") content="([^"]+)"~', function ($m) use ($mapUrl) {
        $mapped = $mapUrl($m[2]);
        return $mapped === null ? $m[0] : $m[1] . ' content="' . $mapped . '"';
    }, $html) ?? $html;
    /* flag staticSite untuk sagara.js (base/lang/waNumber sudah di layout) */
    $html = str_replace('</head>', "<script>window.SSK=window.SSK||{};window.SSK.staticSite=true;</script></head>", $html);
    return $html;
};

$written = 0;
foreach ($results as $out => $res) {
    if ($out === '') {
        /* robots.txt demo — izinkan semua + sitemap index statis */
        file_put_contents($target . '/robots.txt', "User-agent: *\nAllow: /\n\nSitemap: {$base}/sitemap-index.xml\n");
        $written++;
        continue;
    }
    if ($res['code'] === 0 || $res['body'] === null || $res['body'] === '') {
        fwrite(STDERR, "  ! kosong: {$out} (HTTP {$res['code']})\n");
        continue;
    }
    if (!empty($res['job']['xml'])) {
        /* Staticize XML sitemap: <loc> & hreflang href → URL .html absolut */
        $res['body'] = preg_replace_callback('~<loc>([^<]+)</loc>~', function ($m) use ($mapUrl) {
            $mapped = $mapUrl($m[1]);
            return '<loc>' . ($mapped ?? $m[1]) . '</loc>';
        }, $res['body']) ?? $res['body'];
        $res['body'] = preg_replace_callback('~(rel="alternate" hreflang="[^"]+" href=")([^"]+)(")~', function ($m) use ($mapUrl) {
            $mapped = $mapUrl($m[2]);
            return $m[1] . ($mapped ?? $m[2]) . $m[3];
        }, $res['body']) ?? $res['body'];
    } elseif (str_ends_with($out, '.html')) {
        $res['body'] = $staticize($res['body']);
    }
    file_put_contents($target . '/' . $out, $res['body']);
    $written++;
}

/* ───────── 8. search-index.json (img absolut — fix autocomplete demo) ───────── */
$prods = [];
$st = db()->query('SELECT p.slug, p.name_id, p.name_en, p.name_zh, p.sku, p.images, b.name AS brand
                   FROM products p LEFT JOIN brands b ON b.id = p.brand_id');
foreach ($st->fetchAll() as $r) {
    $first = product_first_image($r['images'] ?? null);
    $img   = $first !== '' ? $base . image_url($first) : $base . '/assets/img/placeholder.webp';
    $prods[] = [
        'slug'  => $r['slug'],
        'n_id'  => (string)$r['name_id'],
        'n_en'  => (string)($r['name_en'] ?: $r['name_id']),
        'n_zh'  => (string)($r['name_zh'] ?: $r['name_id']),
        'sku'   => (string)$r['sku'],
        'img'   => $img,
        'brand' => (string)($r['brand'] ?: ''),
    ];
}
$cats = [];
foreach (db()->query('SELECT slug, name_id, name_en, name_zh FROM categories')->fetchAll() as $r) {
    $cats[] = [
        'slug' => $r['slug'],
        'n_id' => (string)$r['name_id'],
        'n_en' => (string)($r['name_en'] ?: $r['name_id']),
        'n_zh' => (string)($r['name_zh'] ?: $r['name_id']),
    ];
}
file_put_contents($target . '/assets/search-index.json',
    json_encode(['products' => $prods, 'categories' => $cats], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

proc_terminate($proc);
proc_close($proc);

/* ───────── 9. Verifikasi ───────── */
$nProdukFiles = count(glob($target . '/produk/*.html') ?: []);
$checks = [
    'index.html'      => is_file($target . '/index.html'),
    'favorit.html'    => is_file($target . '/favorit.html'),
    'en/index.html'   => is_file($target . '/en/index.html'),
    'zh/index.html'   => is_file($target . '/zh/index.html'),
    '404.html'        => is_file($target . '/404.html'),
    'feed.xml.html'   => is_file($target . '/feed.xml.html'),
    'robots.txt'      => is_file($target . '/robots.txt'),
    'search-index'    => is_file($target . '/assets/search-index.json'),
];
echo "Halaman ditulis : {$written}\n";
echo "produk/*.html   : {$nProdukFiles} (DB {$counts['products']})\n";
foreach ($checks as $k => $ok) {
    echo ($ok ? '  ✓ ' : '  ✗ ') . $k . "\n";
    if (!$ok) { $fail = true; }
}
$fail = $fail ?? false;
if ($nProdukFiles < $counts['products']) { $fail = true; }
echo $fail ? "✗ BUILD BERMASALAH\n" : "✓ BUILD SELESAI\n";
exit($fail ? 1 : 0);
