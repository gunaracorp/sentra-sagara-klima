<?php
/**
 * SENTRA SAGARA KLIMA CMS — Admin Front Controller
 * --------------------------------------
 * Panel CMS lengkap: dashboard, produk, artikel, halaman, kategori,
 * merek, FAQ, testimoni, pesan, media, pengaturan, users, backup,
 * redirects. Semua form dilindungi CSRF, semua query prepared.
 */

declare(strict_types=1);

/* v1.11.0 — guard "layar putih" bila total POST melebihi post_max_size server.
   PHP membuang SELURUH $_POST (termasuk token CSRF dan semua teks form) sebelum
   skrip berjalan — ini akar klasik 'produk capek upload tidak pernah muncul':
   semua data hilang tanpa penjelasan. Deteksi dini dari CONTENT_LENGTH →
   halaman penjelasan 413 yang ramah, sebelum bootstrap mengeluarkan output. */
$__kLen = (int)($_SERVER['CONTENT_LENGTH'] ?? 0);
$__kPmax = trim((string)ini_get('post_max_size'));
$__kPmaxB = 0;
if (preg_match('~^(\d+(?:\.\d+)?)\s*([kmg]?)i?b?$~i', $__kPmax, $__kPm)) {
    $__kMul = ['' => 1, 'k' => 1024, 'm' => 1048576, 'g' => 1073741824][strtolower($__kPm[2])] ?? 1;
    $__kPmaxB = (int)round(((float)$__kPm[1]) * $__kMul);
}
if ($__kLen > 0 && $__kPmaxB > 0 && $__kLen > $__kPmaxB) {
    http_response_code(413);
    header('Content-Type: text/html; charset=utf-8');
    exit('<!DOCTYPE html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
        . '<title>413 — Upload terlalu besar</title></head><body style="font-family:system-ui,Segoe UI,sans-serif;background:#040c18;color:#dcebf7;'
        . 'display:flex;min-height:100vh;align-items:center;justify-content:center;margin:0">'
        . '<div style="max-width:560px;background:#0d223e;border:1px solid rgba(139,149,246,.35);border-radius:14px;padding:28px 30px">'
        . '<h2 style="margin:0 0 10px;color:#ffc233">📦 Total upload melebihi batas server (413)</h2>'
        . '<p style="line-height:1.7;margin:0 0 8px">Unggahan Anda ' . number_format($__kLen / 1048576, 1) . ' MB, '
        . 'batas <code>post_max_size</code> server ' . htmlspecialchars($__kPmax) . '. <b>Server membuang seluruh data form</b> — '
        . 'bukan hanya gambar, tetapi juga nama/harga/deskripsi, sehingga produk tidak tersimpan.</p>'
        . '<p style="line-height:1.7;margin:0 0 8px"><b>Solusi cepat:</b> simpan produk dulu dengan 2–3 gambar saja, '
        . 'lalu tambahkan gambar berikutnya lewat <b>Edit produk</b> (atau kompres gambar &lt; 5 MB/file — alat bantu '
        . '<a style="color:#8b95f6" href="https://squoosh.app" target="_blank" rel="noopener">squoosh.app</a>). '
        . 'Admin hosting juga bisa menaikkan <code>post_max_size</code> &amp; <code>upload_max_filesize</code> '
        . '(mis. 64M) lewat MultiPHP INI Editor cPanel.</p>'
        . '<p style="margin:18px 0 0"><a href="javascript:history.back()" style="background:linear-gradient(135deg,#8b95f6,#6d5bf0);color:#fff;'
        . 'padding:10px 22px;border-radius:10px;text-decoration:none;font-weight:700">← Kembali (data masih di form)</a></p>'
        . '</div></body></html>');
}

require_once dirname(__DIR__) . '/app/bootstrap.php';

/* ---------- Route admin ---------- */

function admin_route_path(): string
{
    $uri  = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    $base = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/');
    if ($base !== '' && str_starts_with($uri, $base)) {
        $uri = substr($uri, strlen($base));
    }
    $uri = preg_replace('~^/index\.php(?=/|$)~', '', $uri) ?? $uri;
    return '/' . trim($uri, '/');
}

$aroute = admin_route_path();
$GLOBALS['__aroute'] = $aroute;

function aview(string $template, array $vars = []): void
{
    extract($vars, EXTR_SKIP);
    ob_start();
    require SSK_ROOT . '/admin/views/' . $template . '.php';
    $content = ob_get_clean();
    require SSK_ROOT . '/admin/layout.php';
}

function aflash(?string $msg = null, bool $ok = true): ?array
{
    if ($msg !== null) {
        $_SESSION['aflash'] = ['msg' => $msg, 'ok' => $ok];
        return null;
    }
    $f = $_SESSION['aflash'] ?? null;
    unset($_SESSION['aflash']);
    return $f;
}

function aback(string $to): never
{
    header('Location: ' . $to);
    exit;
}

/* ---------- Login / Logout ---------- */

if ($aroute === '/login') {
    if (admin_logged_in()) {
        aback(u('/admin'));
    }
    $err = null;
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        csrf_guard();
        login_throttle();
        $email = trim((string)($_POST['email'] ?? ''));
        $pass  = (string)($_POST['password'] ?? '');
        $st = db()->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
        $st->execute([$email]);
        $user = $st->fetch();
        if ($user && password_verify($pass, $user['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['admin_id']   = (int)$user['id'];
            $_SESSION['admin_name'] = $user['name'];
            $_SESSION['login_fails'] = 0;
            $_SESSION['admin_last_active'] = time();   /* Roadmap #5 — idle timeout */
            db()->prepare('UPDATE users SET last_login = ? WHERE id = ?')->execute([date('c'), $user['id']]);
            audit('login', 'user', (int)$user['id']);
            aback(u('/admin'));
        }
        $_SESSION['login_fails'] = ($_SESSION['login_fails'] ?? 0) + 1;
        $err = 'Email atau kata sandi salah.';
        usleep(400000);
    }
    // login = halaman standalone (tanpa layout admin)
    extract(['err' => $err], EXTR_SKIP);
    require SSK_ROOT . '/admin/views/login.php';
    exit;
}

if ($aroute === '/logout') {
    audit('logout', 'user', $_SESSION['admin_id'] ?? null);
    session_destroy();
    aback(u('/admin/login'));
}

/* ---------- Semua rute lain wajib login ---------- */
admin_require();

$pdo = db();

/* ---------- Kontrol akses berbasis peran ----------
   admin  : seluruh modul.
   editor : dashboard + produk + media + artikel + halaman (workflow
            editor → reviewer, Roadmap #55 — simpan = draft, publish
            hanya oleh admin). */
$__me = null;
try {
    $__st = $pdo->prepare('SELECT id, name, email, role FROM users WHERE id = ? LIMIT 1');
    $__st->execute([(int)($_SESSION['admin_id'] ?? 0)]);
    $__me = $__st->fetch() ?: null;
} catch (Throwable) {
}
$GLOBALS['__admin_role'] = $__me['role'] ?? 'admin';
if ($GLOBALS['__admin_role'] !== 'admin'
    && $aroute !== '/'
    && !preg_match('~^/(produk|media|artikel|halaman)(/|$)~', $aroute)) {
    http_response_code(403);
    aview('403', ['title' => 'Akses Terbatas']);
    exit;
}

$table = fn(string $t) => $pdo; // helper kecil biar rapi

/* ═════════════════ DASHBOARD ═════════════════ */

if ($aroute === '/' || $aroute === '') {
    $stats = admin_stats();
    $byCat = $pdo->query('SELECT c.name_id AS name, COUNT(p.id) AS n FROM categories c
        LEFT JOIN products p ON p.category_id = c.id AND p.published = 1
        GROUP BY c.id ORDER BY c.sort LIMIT 10')->fetchAll();
    /* Widget stok gudang (Roadmap #61 lanjutan): ringkasan per gudang + peringatan stok menipis */
    $whSummary = warehouse_summary();
    $whLow     = warehouse_low_stock(5, 8);
    /* Widget pengunjung (v1.17.0): hari ini + online 5 menit */
    $visitToday = visits_today_stats();
    aview('dashboard', ['stats' => $stats, 'byCat' => $byCat, 'whSummary' => $whSummary, 'whLow' => $whLow,
        'visitToday' => $visitToday]);
    exit;
}

/* ═════════════════ PRODUK ═════════════════ */

if ($aroute === '/produk') {
    $q      = trim((string)($_GET['q'] ?? ''));
    $status = (string)($_GET['status'] ?? 'all');
    $page   = max(1, (int)($_GET['p'] ?? 1));
    $per    = 15;
    $where  = '1=1';
    $params = [];
    if ($q !== '') {
        $where = '(name_id LIKE ? OR sku LIKE ?)';
        $like = "%{$q}%";
        $params = [$like, $like];
    }
    /* Filter status tayang (v1.12.0): dgn 20K SKU, mencari draft/terjadwal
       manual satu-per-satu tidak realistis. */
    $nowSql = date('c');
    if ($status === 'draft') {
        $where .= ' AND published = 0';
    } elseif ($status === 'live') {
        $where .= " AND published = 1 AND (published_at IS NULL OR published_at = '' OR published_at <= '" . $nowSql . "')";
    } elseif ($status === 'scheduled') {
        $where .= " AND published = 1 AND published_at IS NOT NULL AND published_at != '' AND published_at > '" . $nowSql . "'";
    }
    $st = $pdo->prepare("SELECT COUNT(*) n FROM products WHERE {$where}");
    $st->execute($params);
    $total = (int)$st->fetch()['n'];
    $pages = max(1, (int)ceil($total / $per));
    $page = min($page, $pages);
    $st = $pdo->prepare("SELECT p.*, b.name AS brand_name, c.name_id AS cat_name FROM products p
        LEFT JOIN brands b ON b.id = p.brand_id LEFT JOIN categories c ON c.id = p.category_id
        WHERE {$where} ORDER BY p.id DESC LIMIT {$per} OFFSET " . (($page - 1) * $per));
    $st->execute($params);
    $items = $st->fetchAll();
    aview('list', [
        'entity' => 'produk', 'title' => t('a_products'),
        'items'  => $items, 'total' => $total, 'page' => $page, 'pages' => $pages,
        'cols'   => [
            ['name_id', 'Nama'],
            ['sku', 'SKU'],
            ['brand_name', 'Merek'],
            ['cat_name', 'Kategori'],
            ['price', 'Harga', 'money'],
            ['published', 'Status', 'pub'],
            ['published_at', 'Publikasi', 'date'],
        ],
        'search' => $q,
        'statusFilter' => $status,
        /* Data utk bulk edit (Roadmap #35) */
        'bulkCats'   => $pdo->query('SELECT id, name_id FROM categories ORDER BY sort')->fetchAll(),
        'bulkBrands' => $pdo->query('SELECT id, name FROM brands ORDER BY sort')->fetchAll(),
    ]);
    exit;
}

if ($aroute === '/produk/baru' || preg_match('~^/produk/edit/(\d+)$~', $aroute, $mEdit)) {
    $id = (int)($mEdit[1] ?? 0);
    $row = [];
    if ($id) {
        $st = $pdo->prepare('SELECT * FROM products WHERE id = ?');
        $st->execute([$id]);
        $row = $st->fetch() ?: [];
        if (!$row) {
            aback(u('/admin/produk'));
        }
    }
    $cats   = $pdo->query('SELECT id, slug, name_id, name_en, name_zh FROM categories ORDER BY sort')->fetchAll();
    $brands = $pdo->query('SELECT id, name FROM brands ORDER BY sort')->fetchAll();
    /* Tag produk (Roadmap #38) + riwayat harga (Roadmap #37) + gudang (Roadmap #95) utk form edit */
    $tagsText = implode(', ', array_column(product_tags_of($id), 'name'));
    /* Saran tag (v1.9.9) — nama tag lama utk chips: dropdown saran + baris tag populer */
    try {
        $tagSuggest = $pdo->query('SELECT name FROM tags ORDER BY name LIMIT 120')->fetchAll(PDO::FETCH_COLUMN);
    } catch (Throwable) {
        $tagSuggest = [];
    }
    $priceHist = $id ? product_price_history($id) : [];
    $branches = branches_all(false);
    $stockOf  = $id ? product_stock_of($id) : [];
    aview('form-product', ['row' => $row, 'id' => $id, 'cats' => $cats, 'brands' => $brands, 'tagsText' => $tagsText,
        'tagSuggest' => $tagSuggest, 'priceHist' => $priceHist, 'branches' => $branches, 'stockOf' => $stockOf]);
    exit;
}

if ($aroute === '/produk/simpan' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_guard();
    $id = (int)($_POST['id'] ?? 0);
    /* v1.22.0 — anti produk duplikat: SKU wajib unik. Kesalahan umum admin:
       produk yang sudah ada di-upload ulang → katalog dobel, statistik view
       terpecah, WhatsApp order salah arah. Saat mengedit, produk itu sendiri
       tidak dianggap duplikat; produk tanpa SKU tidak dicek (opsional). */
    $skuNew = post_str('sku');
    if ($skuNew !== '') {
        $stSku = db()->prepare('SELECT id, name_id, slug FROM products WHERE LOWER(sku) = LOWER(?) AND id != ? LIMIT 1');
        $stSku->execute([$skuNew, $id]);
        if ($rowSku = $stSku->fetch()) {
            aflash('❌ Produk TIDAK disimpan — SKU "' . $skuNew . '" sudah dipakai oleh produk #'
                . $rowSku['id'] . ' "' . tf($rowSku, 'name') . '". Buka produk itu via tombol Edit untuk mengubahnya, atau pakai SKU lain.', false);
            aback(u('/admin/produk'));
        }
    }
    $nameId = post_str('name_id');
    $slug = slugify((string)(post_str('slug') ?: $nameId));
    // pastikan slug unik
    $try = $slug;
    $n = 1;
    while (true) {
        $st = $pdo->prepare('SELECT COUNT(*) n FROM products WHERE slug = ? AND id != ?');
        $st->execute([$try, $id]);
        if ((int)$st->fetch()['n'] === 0) {
            break;
        }
        $try = $slug . '-' . (++$n);
    }
    $slug = $try;
    // specs: baris "kunci = nilai" → JSON object
    $specs = [];
    foreach (explode("\n", post_str('specs')) as $line) {
        if (str_contains($line, '=')) {
            [$k, $v] = array_map('trim', explode('=', $line, 2));
            if ($k !== '') {
                $specs[$k] = $v;
            }
        }
    }
    $feats = fn(string $fld) => array_values(array_filter(array_map('trim', explode("\n", (string)($_POST[$fld] ?? ''))), fn($x) => $x !== ''));
    /* Galeri produk 1–7 gambar (v1.11.0 ELANG JAWA): dukungan penuh drag-reorder.
       Baris berisi token {{upload:N}} → disisipkan file hasil upload urutan N;
       baris lain → URL apa adanya. Tanpa token sama sekali (form lama / API),
       hasil upload otomatis didahulukan (perilaku v1.10.0 dipertahankan). */
    $rawIm = post_str('images');
    $ups = handle_image_uploads('image_upload', 'products', 7, false, $slug . '-sagaraklima');
    $upsMap = $GLOBALS['__upload_map'] ?? [];   /* token {{upload:N}} → file input ke-N */
    $images = [];
    $hadToken = false;
    $referenced = [];
    foreach (array_filter(array_map('trim', explode("\n", $rawIm)), fn($x) => $x !== '') as $im) {
        if (preg_match('~^\{\{upload:(\d+)\}\}$~', $im, $mUp)) {
            $hadToken = true;
            $idxUp = (int)$mUp[1];
            if (isset($upsMap[$idxUp])) {
                $images[] = $upsMap[$idxUp];
                $referenced[$idxUp] = true;
            }
        } else {
            $images[] = $im;
        }
    }
    if (!$hadToken && $ups) {
        $images = array_merge($ups, $images);   /* BC v1.10.0 — upload didahulukan */
    } elseif ($upsMap) {
        /* v1.13.0 — file sah yang tak dirujuk token mana pun tetap disimpan
           di akhir galeri: file yang sudah ter-upload tidak pernah dibuang. */
        foreach ($upsMap as $kUp => $pathUp) {
            if (!isset($referenced[$kUp])) {
                $images[] = $pathUp;
            }
        }
    }
    /* v1.19.0 — sanitasi entri galeri: hanya path internal "/" atau URL http,
       tanpa token sisa, maks 255 char — entri sampah tidak pernah lagi masuk
       DB dan merusak <img> di halaman produk. */
    $images = array_values(array_unique(array_filter($images, fn($im) =>
        is_string($im) && $im !== ''
        && (str_starts_with($im, '/') || str_starts_with($im, 'http'))
        && !str_contains($im, '{')
        && mb_strlen($im) <= 255)));
    $imgNote = '';
    if (count($images) > 7) {
        $imgNote = ' — galeri dibatasi 7 gambar, ' . (count($images) - 7) . ' kelebihan dipotong';
        $images = array_slice($images, 0, 7);
    }
    if (count($images) < 1) {
        /* v1.11.0 — produk TIDAK boleh gagal tersimpan hanya karena gambarnya
           bermasalah (upload terblokir ukuran/tipe/izin folder, URL kosong).
           Simpan dengan placeholder + peringatan eksplisit di flash. */
        $images = ['/assets/img/placeholder.webp'];
        $imgNote = ' ⚠️ GAMBAR PLACEHOLDER — tidak ada gambar valid (URL kosong atau semua file upload ditolak: maks 5 MB/file, format JPG/PNG/WebP/GIF). Edit produk ini untuk memasang gambar asli.';
        $imgNote .= $GLOBALS['__upload_warn'] ? (' Detail: ' . implode('; ', $GLOBALS['__upload_warn'])) : '';
    } elseif ($GLOBALS['__upload_warn'] ?? []) {
        $imgNote .= ' ⚠️ ' . implode('; ', $GLOBALS['__upload_warn']);
    }
    if (!empty($GLOBALS['sagara_upload_fail'])) {
        /* v1.19.0 — alasan kegagalan disk SELALU terlihat di flash admin
           (dulu tertimpa pesan placeholder → admin tidak tahu kenapa gambar
           tidak muncul). */
        $imgNote .= ' ⚠️ UPLOAD GAGAL: ' . $GLOBALS['sagara_upload_fail'] . ' — perbaiki izin lalu tambahkan ulang gambarnya.';
    }
    $now = date('c');
    $vals = [
        'sku' => post_str('sku'), 'slug' => $slug,
        'brand_id' => ($_POST['brand_id'] ?? '') !== '' ? post_int('brand_id') : null,
        'category_id' => ($_POST['category_id'] ?? '') !== '' ? post_int('category_id') : null,
        'name_id' => $nameId, 'name_en' => post_str('name_en'), 'name_zh' => post_str('name_zh'),
        'short_id' => post_str('short_id'), 'short_en' => post_str('short_en'), 'short_zh' => post_str('short_zh'),
        'desc_id' => post_str('desc_id'), 'desc_en' => post_str('desc_en'), 'desc_zh' => post_str('desc_zh'),
        'specs' => json_encode($specs, JSON_UNESCAPED_UNICODE),
        'features_id' => json_encode($feats('features_id'), JSON_UNESCAPED_UNICODE),
        'features_en' => json_encode($feats('features_en'), JSON_UNESCAPED_UNICODE),
        'features_zh' => json_encode($feats('features_zh'), JSON_UNESCAPED_UNICODE),
        'compatible' => json_encode($feats('compatible'), JSON_UNESCAPED_UNICODE),
        'images' => json_encode($images, JSON_UNESCAPED_SLASHES),
        'price' => (int)str_replace(['.', ',', ' '], '', post_str('price')),
        'compare_at' => ($_POST['compare_at'] ?? '') !== '' ? (int)str_replace(['.', ',', ' '], '', post_str('compare_at')) : null,
        'stock' => ($_POST['stock'] ?? '') !== '' ? post_int('stock') : null,
        'unit' => post_str('unit') ?: 'unit',
        'min_order' => max(1, post_int('min_order')),
        'badge' => post_str('badge') ?: null,
        'warranty' => post_str('warranty') ?: null,
        'featured' => isset($_POST['featured']) ? 1 : 0,
        'is_new' => isset($_POST['is_new']) ? 1 : 0,
        /* Workflow editor → reviewer (Roadmap #55): editor simpan produk = draft */
        'published' => ($GLOBALS['__admin_role'] ?? '') === 'editor' ? 0 : (isset($_POST['published']) ? 1 : 0),
        'meta_title' => post_str('meta_title') ?: null,
        'meta_description' => post_str('meta_description') ?: null,
        'video_url' => trim((string)($_POST['video_url'] ?? '')) ?: null,   /* Roadmap #24 */
        /* Status ketersediaan (Roadmap #33) */
        'availability' => in_array(($avIn = ($_POST['availability'] ?? 'ready')), ['ready', 'preorder', 'habis'], true) ? $avIn : 'ready',
        /* Jadwal publikasi (Roadmap #54) — datetime-local → ISO; kosong = langsung tampil */
        'published_at' => trim((string)($_POST['published_at'] ?? '')) !== ''
            ? date('c', strtotime(post_str('published_at')) ?: time())
            : null,
    ];
    /* 🚀 Publish sekarang (v1.17.0 KUNTUL EMAS) — tombol kedua di form:
       simpan + langsung terbit, jadwal masa depan diganti waktu sekarang.
       Editor tetap dipaksa draft (workflow reviewer Roadmap #55). */
    $publishNow = isset($_POST['publish_now']) && ($GLOBALS['__admin_role'] ?? '') !== 'editor';
    if ($publishNow) {
        $vals['published'] = 1;
        $vals['published_at'] = $now;
    }
    if ($id) {
        /* Riwayat harga (Roadmap #37): catat SAAT nilai berubah, khusus internal admin.
           Produk lama (sebelum v1.6.0) belum punya titik awal → baseline harga lama
           disematkan sekali agar arah "naik/turun" di grafik bermakna. */
        try {
            $stOld = $pdo->prepare('SELECT price, created_at FROM products WHERE id = ?');
            $stOld->execute([$id]);
            $oldRowP = $stOld->fetch();
            $oldPrice = (int)($oldRowP['price'] ?? 0);
            if ($oldPrice !== (int)$vals['price']) {
                $stCnt = $pdo->prepare('SELECT COUNT(*) n FROM price_history WHERE product_id = ?');
                $stCnt->execute([$id]);
                if ((int)$stCnt->fetch()['n'] === 0) {
                    $pdo->prepare('INSERT INTO price_history (product_id, price, changed_by, created_at) VALUES (?,?,?,?)')
                        ->execute([$id, $oldPrice, 'baseline', ($oldRowP['created_at'] ?? '') !== '' ? $oldRowP['created_at'] : $now]);
                }
                price_history_log($id, (int)$vals['price'], ($_SESSION['admin_name'] ?? 'admin'));
            }
        } catch (Throwable) {
        }
        $sets = implode(', ', array_map(fn($k) => "`$k` = ?", array_keys($vals)));
        $st = $pdo->prepare("UPDATE products SET {$sets}, updated_at = ? WHERE id = ?");
        $st->execute([...array_values($vals), $now, $id]);
        audit('update', 'product', $id, $vals['name_id']);
    } else {
        $cols = implode(', ', array_map(fn($k) => "`$k`", array_keys($vals)));
        $ph   = implode(', ', array_fill(0, count($vals), '?'));
        $st = $pdo->prepare("INSERT INTO products ({$cols}, created_at, updated_at) VALUES ({$ph}, ?, ?)");
        $st->execute([...array_values($vals), $now, $now]);
        $id = (int)$pdo->lastInsertId();
        audit('create', 'product', $id, $vals['name_id']);
    }
    /* Tag produk bebas (Roadmap #38) — sinkron relasi many-to-many */
    tags_sync($id, (string)($_POST['tags'] ?? ''));
    /* Stok per gudang (Roadmap #95) — qty per branch dari form */
    $branchQty = [];
    foreach ((array)($_POST['branch_qty'] ?? []) as $bidQ => $qtyQ) {
        if ((int)$bidQ > 0 && trim((string)$qtyQ) !== '') {
            $branchQty[(int)$bidQ] = (int)$qtyQ;
        }
    }
    product_stock_sync($id, $branchQty);
    /* v1.19.0 KUCIAK EMAS — setiap gambar baru yang diupload otomatis
       terdaftar di Media Library (folder "produk"), jadi galeri media
       selalu memuat semua gambar produk yang pernah diunggah. */
    $medNew = media_register_bulk(array_values($upsMap), 'produk', (string)$vals['name_id']);
    $editorNote = !$publishNow && ($GLOBALS['__admin_role'] ?? '') === 'editor'
        ? ' ⏳ Tersimpan sebagai DRAF — menunggu admin menerbitkan.' : '';
    $medNote = $medNew > 0 ? " 🖼️ {$medNew} gambar masuk Media Library." : '';
    aflash(t('a_saved_ok') . ($publishNow ? ' 🚀 Produk langsung diterbitkan.' : '') . $editorNote . $medNote . $imgNote);
    aback(u('/admin/produk/edit/' . $id));
}

/* 🚀 Toggle tayang cepat per baris (v1.17.0 KUNTUL EMAS) — tombol 🚀/⬇ di
   daftar produk: terbitkan SEKARANG (jadwal masa depan diganti waktu
   sekarang) atau tarik balik ke draf. Admin-only; editor pakai workflow. */
if (preg_match('~^/produk/publish/(\d+)$~', $aroute, $m) && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_guard();
    if (($GLOBALS['__admin_role'] ?? '') === 'editor') {
        http_response_code(403);
        aview('403', ['title' => 'Akses Terbatas']);
        exit;
    }
    $pid = (int)$m[1];
    $st = $pdo->prepare('SELECT published, name_id, published_at FROM products WHERE id = ?');
    $st->execute([$pid]);
    $prow = $st->fetch();
    if (!$prow) {
        aback(u('/admin/produk'));
    }
    $toLive = !(int)$prow['published'];
    $pdo->prepare('UPDATE products SET published = ?, published_at = ?, updated_at = ? WHERE id = ?')
        ->execute([
            $toLive ? 1 : 0,
            $toLive ? date('c') : $prow['published_at'],   /* tarik ke draf: jadwal lama dipertahankan */
            date('c'), $pid,
        ]);
    audit($toLive ? 'publish' : 'unpublish', 'product', $pid, (string)$prow['name_id']);
    aflash($toLive ? '🚀 Produk langsung diterbitkan.' : '⬇ Produk ditarik ke draf.');
    aback(u('/admin/produk'));
}

if (preg_match('~^/produk/hapus/(\d+)$~', $aroute, $m) && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_guard();
    $st = $pdo->prepare('DELETE FROM products WHERE id = ?');
    $st->execute([(int)$m[1]]);
    audit('delete', 'product', (int)$m[1]);
    aflash(t('a_deleted_ok'));
    aback(u('/admin/produk'));
}

/* Pencari produk global topbar (v1.16.0 BEO EMAS) — JSON cepat utk jump-to-edit.
   Dipakai dari halaman admin mana pun; mencari nama/SKU/slug, mengembalikan
   maksimal 8 kandidat dgn status tayang & gambar utk pratinjau. */
if ($aroute === '/cari-produk') {
    header('Content-Type: application/json; charset=utf-8');
    $q = trim((string)($_GET['q'] ?? ''));
    if (mb_strlen($q) < 2) {
        echo '[]';
        exit;
    }
    $like = "%{$q}%";
    $st = $pdo->prepare('SELECT id, name_id, sku, slug, published, published_at, images FROM products
        WHERE name_id LIKE ? OR sku LIKE ? OR slug LIKE ? ORDER BY id DESC LIMIT 8');
    $st->execute([$like, $like, $like]);
    $outCari = [];
    foreach ($st->fetchAll() as $r) {
        $sched = trim((string)$r['published_at']) !== '' && (strtotime($r['published_at']) ?: 0) > time();
        $outCari[] = [
            'id'      => (int)$r['id'],
            'name'    => $r['name_id'],
            'sku'     => $r['sku'] !== '' ? $r['sku'] : null,
            'status'  => (int)$r['published'] ? ($sched ? 'terjadwal' : 'live') : 'draft',
            'img'     => product_first_image($r['images']),
        ];
    }
    echo json_encode($outCari, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

/* Bulk edit produk (Roadmap #35): centang banyak → satu aksi terpadu. */
if ($aroute === '/produk/bulk' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_guard();
    if (($GLOBALS['__admin_role'] ?? '') !== 'admin') {
        http_response_code(403);
        aview('403', ['title' => 'Akses Terbatas']);
        exit;
    }
    /* ids dikirim JS sebagai JSON string; terima juga array form biasa */
    $rawIds = $_POST['ids'] ?? [];
    if (is_string($rawIds)) {
        $dec = json_decode($rawIds, true);
        $rawIds = is_array($dec) ? $dec : [$rawIds];
    }
    $ids  = array_values(array_filter(array_map('intval', (array)$rawIds), fn($v) => $v > 0));
    $act  = (string)($_POST['bulk_action'] ?? '');
    $done = 0;
    if ($ids && $act !== '') {
        $in  = implode(',', array_fill(0, count($ids), '?'));
        try {
            switch ($act) {
                case 'publish':
                    $done = $pdo->prepare("UPDATE products SET published = 1, updated_at = ? WHERE id IN ({$in})")->execute([date('c'), ...$ids]) ? count($ids) : 0;
                    break;
                case 'draft':
                    $done = $pdo->prepare("UPDATE products SET published = 0, updated_at = ? WHERE id IN ({$in})")->execute([date('c'), ...$ids]) ? count($ids) : 0;
                    break;
                case 'featured':
                    $done = $pdo->prepare("UPDATE products SET featured = 1, updated_at = ? WHERE id IN ({$in})")->execute([date('c'), ...$ids]) ? count($ids) : 0;
                    break;
                case 'unfeatured':
                    $done = $pdo->prepare("UPDATE products SET featured = 0, updated_at = ? WHERE id IN ({$in})")->execute([date('c'), ...$ids]) ? count($ids) : 0;
                    break;
                case 'availability':
                    $av = in_array(($_POST['bulk_avail'] ?? ''), ['ready', 'preorder', 'habis'], true) ? $_POST['bulk_avail'] : 'ready';
                    $done = $pdo->prepare("UPDATE products SET availability = ?, updated_at = ? WHERE id IN ({$in})")->execute([$av, date('c'), ...$ids]) ? count($ids) : 0;
                    break;
                case 'category':
                    $cid = (int)($_POST['bulk_category'] ?? 0);
                    if ($cid > 0) {
                        $done = $pdo->prepare("UPDATE products SET category_id = ?, updated_at = ? WHERE id IN ({$in})")->execute([$cid, date('c'), ...$ids]) ? count($ids) : 0;
                    }
                    break;
                case 'brand':
                    $bid = (int)($_POST['bulk_brand'] ?? 0);
                    if ($bid > 0) {
                        $done = $pdo->prepare("UPDATE products SET brand_id = ?, updated_at = ? WHERE id IN ({$in})")->execute([$bid, date('c'), ...$ids]) ? count($ids) : 0;
                    }
                    break;
                case 'delete':
                    $done = $pdo->prepare("DELETE FROM products WHERE id IN ({$in})")->execute($ids) ? count($ids) : 0;
                    break;
            }
        } catch (Throwable $e) {
            aflash('Bulk edit gagal: ' . $e->getMessage(), false);
            aback(u('/admin/produk'));
        }
        audit('bulk-' . $act, 'product', null, count($ids) . ' produk');
        aflash("Bulk edit selesai — {$done} produk diproses (aksi: {$act}).");
    } else {
        aflash('Pilih minimal 1 produk dan 1 aksi.', false);
    }
    aback(u('/admin/produk'));
}

/* QR code per produk (Roadmap #40) — PNG murni-PHP (app/qrcode.php), isi = URL produk.
   ?s=ukuran modul px (default 8). Dilayani inline supaya tombol ber-atribut download. */
if (preg_match('~^/produk/qr/(\d+)$~', $aroute, $mQr)) {
    require_once SSK_ROOT . '/app/qrcode.php';
    $st = $pdo->prepare('SELECT id, sku, slug FROM products WHERE id = ?');
    $st->execute([(int)$mQr[1]]);
    $pQr = $st->fetch();
    if (!$pQr) {
        http_response_code(404);
        exit('Produk tidak ditemukan');
    }
    $urlQr = (trim((string)setting('site_url')) ?: base_url()) . u_plain('/produk/' . $pQr['slug']);
    $scaleQr = max(4, min(24, (int)($_GET['s'] ?? 8)));
    header('Content-Type: image/png');
    header('Content-Disposition: inline; filename="qr-' . ($pQr['sku'] ?: 'produk-' . (int)$mQr[1]) . '.png"');
    header('Cache-Control: private, max-age=86400');
    echo qr_png($urlQr, $scaleQr, 4);
    exit;
}

/* Label cetak QR (Roadmap #40): /produk/qr-label/{id} satu produk,
   /produk/qr-label?ids=1,2,3 lembar label batch utk rak gudang. */
if ($aroute === '/produk/qr-label' || preg_match('~^/produk/qr-label/(\d+)$~', $aroute, $mQrL)) {
    require_once SSK_ROOT . '/app/qrcode.php';
    $idsQrL = [];
    if (!empty($mQrL[1])) {
        $idsQrL = [(int)$mQrL[1]];
    } else {
        foreach (preg_split('~[,\s]+~', (string)($_GET['ids'] ?? '')) ?: [] as $v) {
            if ((int)$v > 0) {
                $idsQrL[] = (int)$v;
            }
        }
    }
    $idsQrL = array_slice(array_values(array_unique($idsQrL)), 0, 60);
    $labels = [];
    if ($idsQrL) {
        $inQrL = implode(',', array_fill(0, count($idsQrL), '?'));
        $st = $pdo->prepare("SELECT p.id, p.sku, p.slug, p.name_id, b.name AS brand_name FROM products p
            LEFT JOIN brands b ON b.id = p.brand_id WHERE p.id IN ({$inQrL}) ORDER BY p.id");
        $st->execute($idsQrL);
        $baseUrlQr = trim((string)setting('site_url')) ?: base_url();
        foreach ($st->fetchAll() as $r) {
            $urlQrL = $baseUrlQr . u_plain('/produk/' . $r['slug']);
            $pngQrL = 'data:image/png;base64,' . base64_encode(qr_png($urlQrL, 6, 3));
            $labels[] = [
                'sku'   => $r['sku'] ?: ('PROD-' . $r['id']),
                'name'  => (string)$r['name_id'],
                'brand' => (string)($r['brand_name'] ?? ''),
                'url'   => $urlQrL,
                'png'   => $pngQrL,
            ];
        }
    }
    header('Content-Type: text/html; charset=UTF-8');
    ?><!DOCTYPE html><html lang="id"><head><meta charset="UTF-8">
    <title>Label QR Gudang — SENTRA SAGARA KLIMA</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: Arial, Helvetica, sans-serif; background: #e8e8e8; padding: 16px; color: #111; }
        .toolbar { margin-bottom: 14px; display: flex; gap: 10px; align-items: center; }
        .toolbar button { padding: 8px 18px; border: 0; background: #0b83d1; color: #fff; font-weight: 700; border-radius: 6px; cursor: pointer; }
        .sheet { display: grid; grid-template-columns: repeat(2, 88mm); gap: 4mm; justify-content: center; }
        .label { width: 88mm; height: 50mm; background: #fff; border: 1px dashed #999; padding: 3mm 4mm;
            display: flex; gap: 4mm; align-items: center; page-break-inside: avoid; }
        .label img { width: 40mm; height: 40mm; }
        .meta { flex: 1; min-width: 0; }
        .sku { font-size: 15pt; font-weight: 800; letter-spacing: .5px; }
        .nm { font-size: 8.5pt; line-height: 1.25; margin-top: 1.5mm; max-height: 12mm; overflow: hidden; }
        .br { font-size: 8pt; color: #555; margin-top: 1mm; }
        .url { font-size: 6pt; color: #888; margin-top: 1.5mm; word-break: break-all; }
        .brandchip { display: inline-block; margin-top: 2mm; padding: 1mm 2.5mm; background: #0b1120; color: #fff; font-size: 7pt; font-weight: 700; letter-spacing: 1px; }
        @media print {
            body { background: #fff; padding: 0; }
            .toolbar { display: none; }
            .label { border: 0; }
        }
        @page { size: A4; margin: 8mm; }
    </style></head><body>
    <div class="toolbar">
        <button onclick="window.print()">🖨️ Cetak</button>
        <span style="font-size:12px;color:#555"><?= count($labels) ?> label · ukuran 88×50 mm (2 kolom per A4) · Roadmap #40</span>
    </div>
    <div class="sheet">
        <?php foreach ($labels as $lb): ?>
        <div class="label">
            <img src="<?= $lb['png'] ?>" alt="QR <?= e($lb['sku']) ?>">
            <div class="meta">
                <div class="sku"><?= e($lb['sku']) ?></div>
                <div class="nm"><?= e(excerpt_of($lb['name'], 110)) ?></div>
                <div class="br"><?= e($lb['brand']) ?></div>
                <span class="brandchip">SENTRA SAGARA KLIMA</span>
                <div class="url"><?= e($lb['url']) ?></div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php if (!$labels): ?><p style="padding:40px;font-family:sans-serif">Tidak ada produk — beri <code>?ids=1,2,3</code> atau path /produk/qr-label/{id}.</p><?php endif; ?>
    </body></html><?php
    exit;
}

/* Export CSV produk (Roadmap #34) — seluruh kolom inti, UTF-8 BOM agar Excel aman. */
if ($aroute === '/produk/export') {
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="sagara-produk-' . date('Ymd-His') . '.csv"');
    echo "\xEF\xBB\xBF";   /* UTF-8 BOM */
    $out = fopen('php://output', 'w');
    fputcsv($out, ['sku', 'slug', 'name_id', 'name_en', 'name_zh', 'short_id', 'brand', 'category',
        'availability', 'published', 'featured', 'is_new', 'published_at', 'stock', 'unit', 'min_order',
        'badge', 'warranty', 'specs', 'features_id', 'images', 'meta_title', 'meta_description']);
    foreach ($pdo->query('SELECT p.*, b.slug AS bslug, c.slug AS cslug FROM products p
        LEFT JOIN brands b ON b.id = p.brand_id LEFT JOIN categories c ON c.id = p.category_id ORDER BY p.id') as $r) {
        fputcsv($out, [
            $r['sku'], $r['slug'], $r['name_id'], $r['name_en'], $r['name_zh'], $r['short_id'],
            (string)$r['bslug'], (string)$r['cslug'], $r['availability'] ?: 'ready',
            (int)$r['published'], (int)$r['featured'], (int)$r['is_new'], $r['published_at'] ?? '',
            $r['stock'], $r['unit'], (int)$r['min_order'], $r['badge'], $r['warranty'],
            $r['specs'], $r['features_id'], $r['images'], $r['meta_title'], $r['meta_description'],
        ]);
    }
    fclose($out);
    audit('export', 'product', null, 'CSV');
    exit;
}

/* Import CSV produk (Roadmap #34) — validasi per baris, preview, transaksi. */
if ($aroute === '/produk/import') {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        csrf_guard();
        if (($GLOBALS['__admin_role'] ?? '') !== 'admin') {
            http_response_code(403);
            aview('403', ['title' => 'Akses Terbatas']);
            exit;
        }
        $raw = '';
        if (!empty($_FILES['csv_file']['tmp_name']) && is_uploaded_file($_FILES['csv_file']['tmp_name'])) {
            $raw = (string)file_get_contents($_FILES['csv_file']['tmp_name']);
        } else {
            $raw = (string)($_POST['csv_text'] ?? '');
        }
        $raw = ltrim($raw, "\xEF\xBB\xBF");   /* buang BOM */
        $lines = preg_split('~\r?\n~', trim($raw)) ?: [];
        $lines = array_values(array_filter($lines, fn($l) => trim($l) !== ''));
        if (!$lines) {
            aflash('CSV kosong — tempel teks atau unggah berkas.', false);
            aback(u('/admin/produk/import'));
        }
        $header = array_map(fn($h) => strtolower(trim($h, " \t\"'")), str_getcsv(array_shift($lines)));
        $idx = fn(string $k) => array_search($k, $header, true);
        if ($idx('slug') === false || $idx('name_id') === false) {
            aflash('Header CSV wajib memuat kolom slug dan name_id (unduh export dulu sebagai contoh).', false);
            aback(u('/admin/produk/import'));
        }
        $catId = []; $brandId = [];
        foreach ($pdo->query('SELECT id, slug FROM categories') as $r) { $catId[$r['slug']] = (int)$r['id']; }
        foreach ($pdo->query('SELECT id, slug FROM brands') as $r)    { $brandId[$r['slug']] = (int)$r['id']; }
        $mode   = ($_POST['import_mode'] ?? 'upsert') === 'replace' ? 'replace' : 'upsert';
        $now    = date('c');
        $rowsOk = $rowsBad = 0;
        $errors = [];
        $stCheck = $pdo->prepare('SELECT id FROM products WHERE slug = ?');
        /* v1.11.0: kapasitas naik 2.000 → 30.000 baris + commit per 500 agar
           master list 20K SKU cukup SATU import (dulu terpotong 2.000 — orang
           capek upload 10x). set_time_limit menangani limit hosting 30s+. */
        @set_time_limit(0);
        @ini_set('memory_limit', '512M');
        $pdo->beginTransaction();
        $nTx = 0;
        try {
            foreach (array_slice($lines, 0, 30000) as $i => $ln) {
                $c = str_getcsv($ln);
                $get = function (string $k) use ($header, $idx, $c): string { $i = $idx($k); return $i !== false ? trim((string)($c[$i] ?? '')) : ''; };
                $slug = slugify($get('slug'));
                if ($slug === '' || trim($get('name_id')) === '') {
                    $rowsBad++;
                    $errors[] = 'Baris ' . ($i + 2) . ': slug/name_id kosong';
                    continue;
                }
                $avail = in_array(strtolower($get('availability')), ['ready', 'preorder', 'habis'], true) ? strtolower($get('availability')) : 'ready';
                $pAt   = $get('published_at') !== '' ? date('c', strtotime($get('published_at')) ?: time()) : null;
                /* Galeri 1–7 (v1.10.0): potong kolom images JSON ke maks 7 slot */
                $imgsRaw = $get('images');
                $imgsArr = json_decode($imgsRaw, true);
                if (is_array($imgsArr)) {
                    $imgsArr = array_values(array_filter(array_map(fn($x) => trim((string)$x), $imgsArr), fn($x) => $x !== ''));
                    $imgsRaw = json_encode(array_slice($imgsArr, 0, 7), JSON_UNESCAPED_SLASHES);
                }
                $vals = [
                    'sku' => mb_substr($get('sku'), 0, 80), 'slug' => $slug,
                    'brand_id' => $brandId[$get('brand')] ?? null,
                    'category_id' => $catId[$get('category')] ?? null,
                    'name_id' => mb_substr($get('name_id'), 0, 255),
                    'name_en' => mb_substr($get('name_en'), 0, 255),
                    'name_zh' => mb_substr($get('name_zh'), 0, 255),
                    'short_id' => mb_substr($get('short_id'), 0, 500),
                    'specs' => $get('specs'), 'features_id' => $get('features_id'),
                    'images' => $imgsRaw,
                    'price' => (int)str_replace(['.', ',', ' '], '', $get('price')),
                    'compare_at' => $get('compare_at') !== ''
                        ? (int)str_replace(['.', ',', ' '], '', $get('compare_at')) : null,
                    'availability' => $avail,
                    'badge' => mb_substr($get('badge'), 0, 60) ?: null,
                    'warranty' => mb_substr($get('warranty'), 0, 120) ?: null,
                    'stock' => $get('stock') !== '' ? (int)$get('stock') : null,
                    'unit' => $get('unit') ?: 'unit',
                    'min_order' => max(1, (int)$get('min_order') ?: 1),
                    'published' => $get('published') !== '' ? (int)(bool)$get('published') : 1,
                    'featured' => (int)(bool)$get('featured'), 'is_new' => (int)(bool)$get('is_new'),
                    'published_at' => $pAt,
                    'meta_title' => mb_substr($get('meta_title'), 0, 255) ?: null,
                    'meta_description' => mb_substr($get('meta_description'), 0, 300) ?: null,
                ];
                $stCheck->execute([$slug]);
                $exist = $stCheck->fetch();
                if ($exist && $mode === 'upsert') {
                    $sets = implode(', ', array_map(fn($k) => "`$k` = ?", array_keys($vals)));
                    $pdo->prepare("UPDATE products SET {$sets}, updated_at = ? WHERE id = ?")
                        ->execute([...array_values($vals), $now, (int)$exist['id']]);
                } elseif (!$exist) {
                    $cols = implode(', ', array_map(fn($k) => "`$k`", array_keys($vals)));
                    $ph   = implode(', ', array_fill(0, count($vals), '?'));
                    $pdo->prepare("INSERT INTO products ({$cols}, created_at, updated_at) VALUES ({$ph}, ?, ?)")
                        ->execute([...array_values($vals), $now, $now]);
                }
                $rowsOk++;
                if (++$nTx % 500 === 0) {
                    $pdo->commit();
                    $pdo->beginTransaction();
                }
            }
            $pdo->commit();
        } catch (Throwable $e) {
            try { $pdo->rollBack(); } catch (Throwable) {}
            $msgRoll = $nTx >= 500 ? ' Baris yang sudah ter-commit (kelipatan 500) TETAP TERSIMPAN — jalankan import ulang dengan mode Replace untuk melanjutkan.' : ' Seluruh import dibatalkan (rollback).';
            aflash('Import berhenti — error: ' . $e->getMessage() . '.' . $msgRoll, false);
            aback(u('/admin/produk/import'));
        }
        audit('import', 'product', null, "CSV {$rowsOk} ok / {$rowsBad} invalid / mode {$mode}");
        $msg = "Import CSV selesai — {$rowsOk} baris diproses, {$rowsBad} baris ditolak (mode: {$mode}).";
        if ($errors) {
            $msg .= ' Contoh penolakan: ' . implode(' | ', array_slice($errors, 0, 3));
        }
        aflash($msg, $rowsBad === 0);
        aback(u('/admin/produk'));
    }
    aview('import-produk');
    exit;
}

/* Duplikasi produk 1-klik (Roadmap #36): salin baris → draft, sku+slug diberi akhiran -copy */
if (preg_match('~^/produk/duplikat/(\d+)$~', $aroute, $mDup) && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_guard();
    $st = $pdo->prepare('SELECT * FROM products WHERE id = ?');
    $st->execute([(int)$mDup[1]]);
    if ($src = $st->fetch()) {
        $slugCopy = $src['slug'] . '-copy';
        $try = $slugCopy;
        $n = 1;
        while (true) {
            $stc = $pdo->prepare('SELECT COUNT(*) n FROM products WHERE slug = ?');
            $stc->execute([$try]);
            if ((int)$stc->fetch()['n'] === 0) {
                break;
            }
            $try = $slugCopy . '-' . (++$n);
        }
        $now = date('c');
        $cols = array_diff(array_keys($src), ['id']);
        $vals = [];
        foreach ($cols as $c) {
            $vals[$c] = $src[$c];
        }
        $vals['sku']       = trim((string)$src['sku']) !== '' ? mb_substr($src['sku'] . '-COPY', 0, 80) : '';
        $vals['slug']      = $try;
        $vals['published'] = 0;
        $vals['views']     = 0;
        $vals['sold']      = 0;
        $vals['featured']  = 0;
        $vals['created_at'] = $now;
        $vals['updated_at'] = $now;
        $colsSql = implode(', ', array_map(fn($k) => "`$k`", array_keys($vals)));
        $ph      = implode(', ', array_fill(0, count($vals), '?'));
        $pdo->prepare("INSERT INTO products ({$colsSql}) VALUES ({$ph})")->execute(array_values($vals));
        $newId = (int)$pdo->lastInsertId();
        audit('duplicate', 'product', $newId, 'dari #' . (int)$mDup[1]);
        aflash('Produk diduplikasi → draft #' . $newId . ' (SKU ' . $vals['sku'] . ').');
        aback(u('/admin/produk/edit/' . $newId));
    }
    aback(u('/admin/produk'));
}

/* ═════════════════ BANNER PROMO (Roadmap #69) ═════════════════ */

if ($aroute === '/banner') {
    $items = $pdo->query('SELECT * FROM banners ORDER BY sort ASC, id DESC LIMIT 100')->fetchAll();
    aview('banner', ['items' => $items]);
    exit;
}
if ($aroute === '/banner/baru' || preg_match('~^/banner/edit/(\d+)$~', $aroute, $mB)) {
    $row = [];
    if (isset($mB[1])) {
        $st = $pdo->prepare('SELECT * FROM banners WHERE id = ?');
        $st->execute([(int)$mB[1]]);
        $row = $st->fetch() ?: [];
        if (!$row) {
            aback(u('/admin/banner'));
        }
    }
    aview('banner-form', ['row' => $row, 'id' => (int)($mB[1] ?? 0)]);
    exit;
}
if ($aroute === '/banner/simpan' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_guard();
    $id = (int)($_POST['id'] ?? 0);
    $vals = [
        'title'    => mb_substr(trim((string)($_POST['title'] ?? '')), 0, 190),
        'url'      => mb_substr(trim((string)($_POST['url'] ?? '')), 0, 500),
        'place'    => in_array(($placeIn = ($_POST['place'] ?? 'home')), ['home', 'katalog'], true) ? $placeIn : 'home',
        'start_at' => trim((string)($_POST['start_at'] ?? '')) !== '' ? date('c', strtotime(post_str('start_at')) ?: time()) : null,
        'end_at'   => trim((string)($_POST['end_at'] ?? '')) !== '' ? date('c', strtotime(post_str('end_at')) ?: time()) : null,
        'sort'     => (int)($_POST['sort'] ?? 0),
        'active'   => isset($_POST['active']) ? 1 : 0,
    ];
    $up = handle_image_upload('image_upload', 'banners');
    if ($up) {
        $vals['image'] = $up;
    } elseif (!empty($_POST['image'])) {
        $vals['image'] = post_str('image');
    }
    if ($id) {
        $sets = implode(', ', array_map(fn($k) => "`$k` = ?", array_keys($vals)));
        $pdo->prepare("UPDATE banners SET {$sets} WHERE id = ?")->execute([...array_values($vals), $id]);
        audit('update', 'banner', $id, $vals['title']);
    } else {
        $cols = implode(', ', array_map(fn($k) => "`$k`", array_keys($vals)));
        $ph   = implode(', ', array_fill(0, count($vals), '?'));
        $pdo->prepare("INSERT INTO banners ({$cols}) VALUES ({$ph})")->execute(array_values($vals));
        audit('create', 'banner', null, $vals['title']);
    }
    cache_clear('banners_home');   /* refresh cache banner (v1.6.0) */
    cache_clear('banners_katalog');
    aflash(t('a_saved_ok'));
    aback(u('/admin/banner'));
}
if (preg_match('~^/banner/hapus/(\d+)$~', $aroute, $m) && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_guard();
    $pdo->prepare('DELETE FROM banners WHERE id = ?')->execute([(int)$m[1]]);
    cache_clear('banners_home');
    cache_clear('banners_katalog');
    audit('delete', 'banner', (int)$m[1]);
    aflash(t('a_deleted_ok'));
    aback(u('/admin/banner'));
}
if ($aroute === '/banner/status' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_guard();
    $id = (int)($_POST['id'] ?? 0);
    if ($id) {
        $pdo->prepare('UPDATE banners SET active = CASE active WHEN 1 THEN 0 ELSE 1 END WHERE id = ?')->execute([$id]);
        cache_clear('banners_home');
        cache_clear('banners_katalog');
        audit('toggle', 'banner', $id);
    }
    aback(u('/admin/banner'));
}

/* ═════════════════ BUNDLING — paket 2+ SKU (Roadmap #39) ═════════════════ */

if ($aroute === '/bundling') {
    $items = bundles_all(false);
    aview('bundling', ['items' => $items]);
    exit;
}

if ($aroute === '/bundling/baru' || preg_match('~^/bundling/edit/(\d+)$~', $aroute, $mBn)) {
    $id  = (int)($mBn[1] ?? 0);
    $row = [];
    $existingItems = [];
    if ($id) {
        $st = $pdo->prepare('SELECT * FROM bundles WHERE id = ?');
        $st->execute([$id]);
        $row = $st->fetch() ?: [];
        if (!$row) {
            aback(u('/admin/bundling'));
        }
        /* Komponen tersimpan: id => qty — utk mengisi ulang baris picker
           (bundle_items tanpa kolom id — ORDER BY sort, product_id) */
        $stI = $pdo->prepare('SELECT bi.product_id, bi.qty, p.sku, p.name_id FROM bundle_items bi
            JOIN products p ON p.id = bi.product_id WHERE bi.bundle_id = ? ORDER BY bi.sort, bi.product_id');
        $stI->execute([$id]);
        $existingItems = $stI->fetchAll();
    }
    /* Daftar SKU utk datalist picker — ratusan SKU tetap ringan (1 query, opsi datalist) */
    $skus = $pdo->query('SELECT p.id, p.sku, p.name_id, p.name_en FROM products p
        WHERE p.published = 1 ORDER BY p.sku LIMIT 2000')->fetchAll();
    aview('bundling-form', ['row' => $row, 'id' => $id, 'skus' => $skus, 'existingItems' => $existingItems]);
    exit;
}

if ($aroute === '/bundling/simpan' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_guard();
    $id = (int)($_POST['id'] ?? 0);
    $titleId = post_str('title_id');
    if ($titleId === '') {
        aflash('Judul paket (ID) wajib diisi.', false);
        aback(u('/admin/bundling/baru'));
    }
    $slug = slugify((string)(post_str('slug') ?: $titleId));
    $try  = $slug;
    $n    = 1;
    while (true) {
        $st = $pdo->prepare('SELECT COUNT(*) n FROM bundles WHERE slug = ? AND id != ?');
        $st->execute([$try, $id]);
        if ((int)$st->fetch()['n'] === 0) {
            break;
        }
        $try = $slug . '-' . (++$n);
    }
    $slug  = $try;
    $image = post_str('image');
    $up    = handle_image_upload('image_upload', 'bundles');
    if ($up) {
        $image = $up;
    }
    $now = date('c');
    $vals = [
        'slug'      => $slug,
        'title_id'  => mb_substr($titleId, 0, 190),
        'title_en'  => mb_substr(post_str('title_en'), 0, 190),
        'title_zh'  => mb_substr(post_str('title_zh'), 0, 190),
        'short_id'  => post_str('short_id'),
        'short_en'  => post_str('short_en'),
        'short_zh'  => post_str('short_zh'),
        'badge'     => mb_substr(post_str('badge'), 0, 60) ?: null,
        'image'     => $image ?: null,
        'active'    => isset($_POST['active']) ? 1 : 0,
        'sort'      => post_int('sort'),
    ];
    try {
        if ($id) {
            $st = $pdo->prepare('UPDATE bundles SET slug=?, title_id=?, title_en=?, title_zh=?, short_id=?, short_en=?, short_zh=?,
                badge=?, image=?, active=?, sort=?, updated_at=? WHERE id=?');
            $st->execute([...array_values($vals), $now, $id]);
        } else {
            $st = $pdo->prepare('INSERT INTO bundles (slug, title_id, title_en, title_zh, short_id, short_en, short_zh,
                badge, image, active, sort, created_at, updated_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)');
            $st->execute([...array_values($vals), $now, $now]);
            $id = (int)$pdo->lastInsertId();
        }
        /* Komponen paket: pasangan SKU terpilih + qty dari picker dinamis */
        $itemsIn = [];
        $skusIn  = $_POST['item_sku'] ?? [];
        $qtysIn  = $_POST['item_qty'] ?? [];
        if (is_array($skusIn)) {
            foreach ($skusIn as $i => $skuRaw) {
                $sku = trim((string)$skuRaw);
                if ($sku === '') {
                    continue;
                }
                $stP = $pdo->prepare('SELECT id FROM products WHERE sku = ? LIMIT 1');
                $stP->execute([$sku]);
                if ($pRow = $stP->fetch()) {
                    $qty = (int)($qtysIn[$i] ?? 1);
                    $itemsIn[] = [(int)$pRow['id'], $qty >= 1 ? $qty : 1];
                }
            }
        }
        if (!$itemsIn) {
            $pdo->prepare('UPDATE bundles SET active = 0 WHERE id = ?')->execute([$id]);
            aflash('Paket disimpan tapi TIDAK aktif — komponen belum ada. Tambahkan minimal 2 SKU lalu aktifkan.', false);
        } else {
            bundle_items_sync($id, $itemsIn);
            cache_clear('bundles_home');
            aflash(t('a_saved_ok'));
        }
        audit($id ? 'update' : 'create', 'bundle', $id, $vals['title_id']);
    } catch (PDOException $e) {
        aflash('Gagal menyimpan paket (slug duplikat?). Periksa kembali.', false);
    }
    aback(u('/admin/bundling'));
}

if (preg_match('~^/bundling/hapus/(\d+)$~', $aroute, $m) && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_guard();
    $id = (int)$m[1];
    $pdo->prepare('DELETE FROM bundle_items WHERE bundle_id = ?')->execute([$id]);
    $pdo->prepare('DELETE FROM bundles WHERE id = ?')->execute([$id]);
    cache_clear('bundles_home');
    audit('delete', 'bundle', $id);
    aflash(t('a_deleted_ok'));
    aback(u('/admin/bundling'));
}

if (preg_match('~^/bundling/status/(\d+)$~', $aroute, $m) && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_guard();
    $pdo->prepare('UPDATE bundles SET active = CASE WHEN active = 1 THEN 0 ELSE 1 END, updated_at = ? WHERE id = ?')
        ->execute([date('c'), (int)$m[1]]);
    cache_clear('bundles_home');
    audit('toggle', 'bundle', (int)$m[1]);
    aback(u('/admin/bundling'));
}

/* ═════════════════ REVISI KONTEN — riwayat & restore (Roadmap #56) ═════════════════ */

if (preg_match('~^/(artikel|halaman)/riwayat/(\d+)$~', $aroute, $mR)) {
    $entity = $mR[1] === 'artikel' ? 'article' : 'page';
    $table  = $mR[1] === 'artikel' ? 'articles' : 'pages';
    $rid    = (int)$mR[2];
    $title  = '';
    $st = $pdo->prepare("SELECT title_id FROM {$table} WHERE id = ?");
    $st->execute([$rid]);
    $title = (string)($st->fetch()['title_id'] ?? '');
    aview('riwayat', ['revisi' => revisions_list($entity, $rid), 'entity' => $entity, 'rid' => $rid, 'judul' => $title]);
    exit;
}
if (preg_match('~^/(artikel|halaman)/restore/(\d+)$~', $aroute, $mRst) && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_guard();
    $entity = $mRst[1] === 'artikel' ? 'article' : 'page';
    $table  = $mRst[1] === 'artikel' ? 'articles' : 'pages';
    $rid    = (int)$mRst[2];
    $data   = revision_get($rid);
    $ownId  = (int)($data['__entity_id'] ?? 0);
    if ($data && $ownId > 0) {
        /* Snapshot keadaan SAAT INI sebelum ditimpa — restore tidak pernah menghapus sejarah */
        $stCur = $pdo->prepare("SELECT * FROM {$table} WHERE id = ?");
        $stCur->execute([$ownId]);
        $cur = $stCur->fetch();
        if ($cur) {
            revision_capture($entity, $ownId, $cur, ($_SESSION['admin_name'] ?? 'admin'));
            unset($data['__rid'], $data['__entity_id'], $data['__when']);
            $sets = implode(', ', array_map(fn($k) => "`$k` = ?", array_keys($data)));
            $pdo->prepare("UPDATE {$table} SET {$sets} WHERE id = ?")->execute([...array_values($data), $ownId]);
            audit('restore', $table, $ownId, 'revisi #' . $rid);
            aflash('Revisi #' . $rid . ' dipulihkan ke ' . $mRst[1] . ' #' . $ownId . '.');
            aback(u('/admin/' . $mRst[1] . '/edit/' . $ownId));
        }
    }
    aflash('Revisi tidak ditemukan / tidak dapat dipulihkan.', false);
    aback(u('/admin/' . $mRst[1]));
}

/* ═════════════════ SEO CENTER (khusus super admin) ═════════════════ */

if ($aroute === '/seo') {
    $prodRows = $pdo->query('SELECT id, name_id, slug, meta_title, meta_description, short_id, desc_id, images FROM products ORDER BY id DESC LIMIT 300')->fetchAll();
    $artRows  = $pdo->query('SELECT id, title_id, slug, meta_title, meta_description, excerpt_id, content_id, cover FROM articles ORDER BY id DESC LIMIT 300')->fetchAll();
    $prodScores = [];
    foreach ($prodRows as $r) {
        $prodScores[] = seo_score($r, 'product') + ['id' => (int)$r['id'], 'name' => (string)$r['name_id'], 'slug' => (string)$r['slug']];
    }
    $artScores = [];
    foreach ($artRows as $r) {
        $artScores[] = seo_score($r, 'article') + ['id' => (int)$r['id'], 'name' => (string)$r['title_id'], 'slug' => (string)$r['slug']];
    }
    usort($prodScores, fn($a, $b) => $a['score'] <=> $b['score']);
    usort($artScores, fn($a, $b) => $a['score'] <=> $b['score']);
    try {
        $notfound = $pdo->query('SELECT * FROM seo_404s ORDER BY hits DESC, last_at DESC LIMIT 40')->fetchAll();
    } catch (Throwable) {
        $notfound = [];
    }
    $smFiles = sitemap_total_files();
    $hrefReport = (($_GET['validasi'] ?? '') === '1') ? seo_validate_hreflang() : null;
    aview('seo', ['prodScores' => $prodScores, 'artScores' => $artScores, 'notfound' => $notfound,
        'smFiles' => $smFiles, 'hrefReport' => $hrefReport]);
    exit;
}
if ($aroute === '/seo/simpan' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_guard();
    foreach (['seo_gsc_verify', 'seo_bing_verify', 'seo_yandex_verify', 'seo_robots_custom', 'seo_robots_delay', 'seo_robots_block_scrapers'] as $k) {
        save_setting($k, trim((string)($_POST[$k] ?? '')));
    }
    audit('update', 'settings', null, 'seo-center');
    aflash('Pengaturan SEO Center tersimpan.');
    aback(u('/admin/seo'));
}
if ($aroute === '/seo/ping' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_guard();
    $res = seo_ping_sitemaps();
    $msg = 'Ping sitemap → ' . implode(', ', array_map(fn($n, $s) => $n . ': ' . ($s ? 'OK' : 'gagal'), array_keys($res), $res));
    aflash($msg, in_array(true, $res, true));
    aback(u('/admin/seo'));
}
if ($aroute === '/seo/404-bersih' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_guard();
    $pdo->exec('DELETE FROM seo_404s');
    aflash('Log 404 dibersihkan.');
    aback(u('/admin/seo'));
}

/* ═════════════════ PENJUALAN — Penawaran / Invoice / Faktur Jalan (permintaan pemilik 2026-12-17) ═════════════════ */

require_once SSK_ROOT . '/app/docs_pdf.php';

if ($aroute === '/penjualan') {
    $fjenis  = (string)($_GET['jenis'] ?? '');
    $fstatus = (string)($_GET['status'] ?? '');
    $w = [];
    $p = [];
    if (in_array($fjenis, ['penawaran', 'invoice', 'faktur'], true)) {
        $w[] = 'jenis = ?';
        $p[] = $fjenis;
    }
    if ($fstatus !== '') {
        $w[] = 'status = ?';
        $p[] = $fstatus;
    }
    $sql = 'SELECT * FROM documents' . ($w ? ' WHERE ' . implode(' AND ', $w) : '') . ' ORDER BY id DESC LIMIT 200';
    $st = $pdo->prepare($sql);
    $st->execute($p);
    aview('penjualan', ['docs' => $st->fetchAll(), 'fjenis' => $fjenis, 'fstatus' => $fstatus]);
    exit;
}
if ($aroute === '/penjualan/baru' || preg_match('~^/penjualan/edit/(\d+)$~', $aroute, $pm)) {
    $row = null;
    $docId = 0;
    if (isset($pm[1])) {
        $st = $pdo->prepare('SELECT * FROM documents WHERE id = ?');
        $st->execute([(int)$pm[1]]);
        $row = $st->fetch() ?: null;
        $docId = (int)$pm[1];
    }
    $jenis = $row['jenis'] ?? (string)($_GET['jenis'] ?? 'penawaran');
    if (!in_array($jenis, ['penawaran', 'invoice', 'faktur'], true)) {
        $jenis = 'penawaran';
    }
    aview('penjualan-form', ['jenis' => $jenis, 'row' => $row, 'id' => $docId]);
    exit;
}
if ($aroute === '/penjualan/simpan' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_guard();
    $docId = (int)($_POST['id'] ?? 0);
    $jenis = (string)($_POST['jenis'] ?? 'penawaran');
    if (!in_array($jenis, ['penawaran', 'invoice', 'faktur'], true)) {
        $jenis = 'penawaran';
    }
    $items = [];
    foreach ((array)($_POST['items_desc'] ?? []) as $i => $d) {
        $d = trim((string)$d);
        if ($d === '') {
            continue;
        }
        $qty   = max(0.0, parse_price_id((string)($_POST['items_qty'][$i] ?? '1')));
        $price = parse_price_id((string)($_POST['items_price'][$i] ?? ''));
        $items[] = [
            'desc'  => mb_substr($d, 0, 300),
            'qty'   => $qty > 0 ? $qty : 1,
            'unit'  => mb_substr(trim((string)($_POST['items_unit'][$i] ?? '')), 0, 30) ?: 'pcs',
            'price' => $price > 0 ? $price : null,   /* harga opsional — kebijakan tanpa harga publik */
            'note'  => mb_substr(trim((string)($_POST['items_note'][$i] ?? '')), 0, 200),
        ];
    }
    if (!$items) {
        aflash('Minimal 1 baris item wajib terisi.', false);
        aback(u('/admin/penjualan/baru?jenis=' . $jenis));
    }
    $nomor = trim((string)($_POST['nomor'] ?? '')) ?: document_next_number($jenis);
    $vals = [
        'jenis' => $jenis,
        'nomor' => mb_substr($nomor, 0, 60),
        'tanggal' => trim((string)($_POST['tanggal'] ?? date('Y-m-d'))) ?: date('Y-m-d'),
        'customer' => mb_substr(trim((string)($_POST['customer'] ?? '')), 0, 190),
        'customer_phone' => mb_substr(trim((string)($_POST['customer_phone'] ?? '')), 0, 40),
        'customer_email' => mb_substr(trim((string)($_POST['customer_email'] ?? '')), 0, 190),
        'customer_addr' => mb_substr(trim((string)($_POST['customer_addr'] ?? '')), 0, 500),
        'items' => json_encode($items, JSON_UNESCAPED_UNICODE),
        'catatan' => mb_substr(trim((string)($_POST['catatan'] ?? '')), 0, 1000),
        'status' => trim((string)($_POST['status'] ?? 'draft')) ?: 'draft',
        'valid_until' => trim((string)($_POST['valid_until'] ?? '')),
        'po_ref' => mb_substr(trim((string)($_POST['po_ref'] ?? '')), 0, 60),
        'created_by' => (string)($_SESSION['admin_name'] ?? 'admin'),
    ];
    if ($docId) {
        $pdo->prepare('UPDATE documents SET jenis=?, nomor=?, tanggal=?, customer=?, customer_phone=?, customer_email=?, customer_addr=?, items=?, catatan=?, status=?, valid_until=?, po_ref=?, created_by=?, updated_at=? WHERE id=?')
            ->execute([...array_values($vals), date('c'), $docId]);
        audit('update', 'documents', $docId, $vals['nomor']);
    } else {
        $pdo->prepare('INSERT INTO documents (jenis, nomor, tanggal, customer, customer_phone, customer_email, customer_addr, items, catatan, status, valid_until, po_ref, created_by, created_at, updated_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)')
            ->execute([...array_values($vals), date('c'), date('c')]);
        audit('create', 'documents', null, $vals['nomor']);
    }
    aflash('Dokumen ' . $vals['nomor'] . ' tersimpan — PDF siap dicetak.');
    aback(u('/admin/penjualan'));
}
if (preg_match('~^/penjualan/pdf/(\d+)$~', $aroute, $pm)) {
    $st = $pdo->prepare('SELECT * FROM documents WHERE id = ?');
    $st->execute([(int)$pm[1]]);
    $doc = $st->fetch();
    if (!$doc) {
        aback(u('/admin/penjualan'));
    }
    $pdfBytes = match ($doc['jenis']) {
        'invoice' => pdf_invoice($doc),
        'faktur'  => pdf_faktur($doc),
        default   => pdf_penawaran($doc),
    };
    header('Content-Type: application/pdf');
    header('Content-Disposition: inline; filename="' . $doc['nomor'] . '.pdf"');
    header('Content-Length: ' . strlen($pdfBytes));
    echo $pdfBytes;
    exit;
}
if ($aroute === '/penjualan/status' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_guard();
    $id = (int)($_POST['id'] ?? 0);
    $st2 = trim((string)($_POST['status'] ?? ''));
    if ($id && $st2 !== '') {
        $pdo->prepare('UPDATE documents SET status = ?, updated_at = ? WHERE id = ?')->execute([$st2, date('c'), $id]);
        audit('status', 'documents', $id, $st2);
    }
    aback(u('/admin/penjualan'));
}
if (preg_match('~^/penjualan/hapus/(\d+)$~', $aroute, $pm) && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_guard();
    $pdo->prepare('DELETE FROM documents WHERE id = ?')->execute([(int)$pm[1]]);
    audit('delete', 'documents', (int)$pm[1]);
    aflash('Dokumen dihapus.');
    aback(u('/admin/penjualan'));
}

/* ═════════════════ LOG ERROR TERPUSAT (Roadmap #79) ═════════════════ */

if ($aroute === '/logs') {
    $logFile = SSK_ROOT . '/data/logs/app.log';
    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
        csrf_guard();
        @unlink($logFile);
        audit('clear', 'app.log', null);
        aflash('Log error dibersihkan.');
        aback(u('/admin/logs'));
    }
    $events = [];
    if (is_file($logFile)) {
        $lines = file($logFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];
        foreach (array_slice($lines, -200) as $ln) {
            $d = json_decode((string)$ln, true);
            if ($d) {
                $events[] = $d;
            }
        }
        $events = array_reverse($events);
    }
    aview('logs', ['events' => $events]);
    exit;
}

/* ═════════════════ REDIRECT MANAGER (Roadmap #21) ═════════════════ */

if ($aroute === '/redirect') {
    $items = $pdo->query('SELECT * FROM redirects ORDER BY id DESC LIMIT 300')->fetchAll();
    try {
        $notfound = $pdo->query('SELECT * FROM seo_404s ORDER BY hits DESC, last_at DESC LIMIT 20')->fetchAll();
    } catch (Throwable) {
        $notfound = [];
    }
    $test = null;
    if (($_GET['test'] ?? '') !== '') {
        $from = '/' . ltrim(trim((string)$_GET['test']), '/');
        $red  = redirect_lookup($from);
        $base = trim((string)setting('site_url')) ?: base_url();
        $test = ['from' => $from, 'db' => $red, 'http' => null, 'loc' => null];
        try {
            $ctx = stream_context_create(['http' => ['timeout' => 6, 'ignore_errors' => true, 'follow_location' => 0, 'user_agent' => 'SENTRA SAGARA KLIMA-CMS/Redirect-Test']]);
            $hs  = @get_headers(rtrim($base, '/') . $from, false, $ctx) ?: [];
            foreach ($hs as $h) {
                if (preg_match('~^HTTP/~', $h)) {
                    $test['http'] = $h;
                }
                if (preg_match('~^Location:\s*(.+)$~i', $h, $tm)) {
                    $test['loc'] = trim($tm[1]);
                }
            }
        } catch (Throwable) {
        }
    }
    aview('redirects', ['items' => $items, 'notfound' => $notfound, 'test' => $test]);
    exit;
}
if ($aroute === '/redirect/import' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_guard();
    $lines = preg_split('~\r?\n~', trim((string)($_POST['csv'] ?? ''))) ?: [];
    $ok = $bad = 0;
    foreach (array_slice($lines, 0, 500) as $ln) {
        $ln = trim($ln);
        if ($ln === '' || str_starts_with($ln, '#')) {
            continue;
        }
        $parts = array_map('trim', explode(',', $ln));
        if (count($parts) < 2 || $parts[0] === '' || $parts[1] === '') {
            $bad++;
            continue;
        }
        $from = '/' . ltrim($parts[0], '/');
        $to   = '/' . ltrim($parts[1], '/');
        $type = (int)($parts[2] ?? 301) === 302 ? 302 : 301;
        $sql  = db_driver() === 'mysql'
            ? 'INSERT IGNORE INTO redirects (from_path, to_path, type, active) VALUES (?,?,?,1)'
            : 'INSERT OR IGNORE INTO redirects (from_path, to_path, type, active) VALUES (?,?,?,1)';
        $st = $pdo->prepare($sql);
        $st->execute([$from, $to, $type]);
        if ($st->rowCount() > 0) {
            $ok++;
        }
    }
    audit('import', 'redirects', null, "CSV {$ok} baru / {$bad} invalid");
    aflash("Import CSV selesai — {$ok} redirect baru, {$bad} baris tidak valid.");
    aback(u('/admin/redirect'));
}

/* ═════════════════ ENTITY GENERIK (kategori, merek, artikel, halaman, faq, testimoni, redirects) ═════════════════ */

$entities = [
    'kategori' => ['table' => 'categories', 'cols' => ['name_id', 'name_en', 'name_zh', 'desc_id', 'desc_en', 'desc_zh', 'title_pattern'], 'title' => t('a_categories')],
    'merek' => ['table' => 'brands', 'cols' => ['name', 'origin', 'desc_id', 'desc_en', 'desc_zh'], 'title' => t('a_brands')],
    'artikel' => ['table' => 'articles', 'cols' => ['title_id', 'title_en', 'title_zh', 'excerpt_id', 'excerpt_en', 'excerpt_zh', 'content_id', 'content_en', 'content_zh'], 'title' => t('a_articles')],
    'halaman' => ['table' => 'pages', 'cols' => ['title_id', 'title_en', 'title_zh', 'content_id', 'content_en', 'content_zh'], 'title' => t('a_pages')],
    'faq' => ['table' => 'faqs', 'cols' => ['question_id', 'question_en', 'question_zh', 'answer_id', 'answer_en', 'answer_zh', 'category_id'], 'title' => t('a_faqs')],
    'testimoni' => ['table' => 'testimonials', 'cols' => ['content_id', 'content_en', 'content_zh'], 'title' => t('a_testimonials')],
    'redirect' => ['table' => 'redirects', 'cols' => ['from_path', 'to_path'], 'title' => t('a_redirects')],
];

if (isset($entities[trim($aroute, '/')])) {
    $e = $entities[trim($aroute, '/')];
    $key = trim($aroute, '/');
    $listCols = match ($key) {
        'kategori' => [['name_id', 'Nama'], ['name_en', 'English'], ['name_zh', '中文'], ['slug', 'Slug']],
        'merek' => [['name', 'Nama'], ['origin', 'Asal'], ['slug', 'Slug']],
        'artikel' => [['title_id', 'Judul'], ['published_at', 'Tanggal', 'date'], ['published', 'Status', 'bool'], ['views', 'Views']],
        'halaman' => [['title_id', 'Judul'], ['slug', 'Slug'], ['published', 'Status', 'bool'], ['in_nav', 'Di Navigasi', 'bool']],
        'faq' => [['question_id', 'Pertanyaan'], ['category_id', 'Kategori', 'cat']],
        'testimoni' => [['name', 'Nama'], ['role', 'Peran'], ['rating', 'Rating']],
        'redirect' => [['from_path', 'Dari'], ['to_path', 'Ke'], ['type', 'Tipe']],
    };
    $st = $pdo->query("SELECT * FROM {$e['table']} ORDER BY id DESC LIMIT 200");
    aview('list', [
        'entity' => $key, 'title' => $e['title'],
        'items'  => $st->fetchAll(), 'total' => 0, 'page' => 1, 'pages' => 1,
        'cols'   => $listCols, 'search' => '',
        'catmap' => $key === 'faq' ? array_column($pdo->query('SELECT id, name_id FROM categories')->fetchAll(), 'name_id', 'id') : [],
    ]);
    exit;
}

if (preg_match('~^/(kategori|merek|artikel|halaman|faq|testimoni|redirect)/(baru|edit/(\d+))$~', $aroute, $mE)) {
    $key = $mE[1];
    $e = $entities[$key];
    $id = (int)($mE[3] ?? 0);
    $row = [];
    if ($id) {
        $st = $pdo->prepare("SELECT * FROM {$e['table']} WHERE id = ?");
        $st->execute([$id]);
        $row = $st->fetch() ?: [];
    }
    /* Saran tag (v1.9.9) — utk form artikel: tag artikel terbit terpopuler (chips) */
    $tagSuggest = $key === 'artikel' ? array_keys(article_tags()) : [];
    aview('form-generic', ['key' => $key, 'e' => $e, 'row' => $row, 'id' => $id,
        'tagSuggest' => $tagSuggest,
        'fcats' => $key === 'faq' ? $pdo->query('SELECT id, name_id, name_en, name_zh FROM categories ORDER BY sort, id')->fetchAll() : []]);
    exit;
}

if (preg_match('~^/(kategori|merek|artikel|halaman|faq|testimoni|redirect)/simpan$~', $aroute, $mS) && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_guard();
    $key = $mS[1];
    $e = $entities[$key];
    $id = (int)($_POST['id'] ?? 0);
    $slug = trim((string)($_POST['slug'] ?? ''));
    if (in_array($key, ['kategori', 'merek', 'artikel', 'halaman'], true)) {
        $base = $slug ?: (string)($_POST['name_id'] ?? $_POST['title_id'] ?? $_POST['name'] ?? '');
        $slug = slugify($base);
        $try = $slug;
        $n = 1;
        while (true) {
            $st = $pdo->prepare("SELECT COUNT(*) n FROM {$e['table']} WHERE slug = ? AND id != ?");
            $st->execute([$try, $id]);
            if ((int)$st->fetch()['n'] === 0) {
                break;
            }
            $try = $slug . '-' . (++$n);
        }
        $slug = $try;
    }
    $vals = [];
    foreach ($e['cols'] as $c) {
        $vals[$c] = trim((string)($_POST[$c] ?? ''));
    }
    if ($slug !== '') {
        $vals['slug'] = $slug;
    }
    // kolom tambahan per entity
    if ($key === 'merek') {
        $up = handle_image_upload('logo_upload', 'brands');
        if ($up) {
            $vals['logo'] = $up;
        } elseif (!empty($_POST['logo'])) {
            $vals['logo'] = post_str('logo');
        }
    }
    if ($key === 'kategori') {
        $up = handle_image_upload('image_upload', 'categories');
        if ($up) {
            $vals['image'] = $up;
        }
        $vals['icon'] = trim((string)($_POST['icon'] ?? '🧊'));
        $vals['sort'] = (int)($_POST['sort'] ?? 0);
    }
    if ($key === 'artikel') {
        $up = handle_image_upload('cover_upload', 'articles');
        if ($up) {
            $vals['cover'] = $up;
        } elseif (!empty($_POST['cover'])) {
            $vals['cover'] = post_str('cover');
        }
        $vals['author'] = trim((string)($_POST['author'] ?? '')) ?: ($_SESSION['admin_name'] ?? 'Tim SENTRA SAGARA KLIMA');
        $vals['tags'] = trim((string)($_POST['tags'] ?? ''));
        $vals['published_at'] = trim((string)($_POST['published_at'] ?? '')) ?: date('c');
        $vals['read_time'] = max(1, (int)($_POST['read_time'] ?? 5));
        /* Kategori artikel (Roadmap #53) — label pendek bebas, filter di /artikel?cat= */
        $vals['cat'] = mb_substr(trim((string)($_POST['cat'] ?? '')), 0, 80);
    }
    if ($key === 'halaman') {
        $vals['in_nav'] = isset($_POST['in_nav']) ? 1 : 0;
        $vals['sort'] = (int)($_POST['sort'] ?? 0);
    }
    if ($key === 'testimoni') {
        $vals['name'] = trim((string)($_POST['name'] ?? ''));
        $vals['role'] = trim((string)($_POST['role'] ?? ''));
        $vals['rating'] = min(5, max(1, (int)($_POST['rating'] ?? 5)));
        /* Foto pelanggan (Roadmap #59) + gerbang moderasi approve */
        $upT = handle_image_upload('photo_upload', 'testimonials');
        if ($upT) {
            $vals['photo'] = $upT;
        }
        $vals['approved'] = isset($_POST['approved']) ? 1 : 0;
        cache_clear('testi_agg');   /* refresh agregat rating (v1.6.0) */
    }
    if ($key === 'redirect') {
        $rawFrom = trim((string)($_POST['from_path'] ?? ''));
        /* Bug fix: from_path kosong dinormalkan jadi '/' → semua halaman
           beranda ter-redirect ke dirinya sendiri (self-loop situs).
           Tolak isian kosong & path "/" sebelum tersimpan. */
        if ($rawFrom === '' || trim((string)($_POST['to_path'] ?? '')) === '') {
            aflash('⚠ Kolom "Dari" dan "Ke" wajib diisi (path tidak boleh kosong).', false);
            aback(u('/admin/redirect'));
        }
        if (ltrim($rawFrom, '/') === '') {
            aflash('⚠ Redirect dari "/" akan membuat halaman beranda berputar ke dirinya sendiri — gunakan path yang spesifik (mis. /produk-lama).', false);
            aback(u('/admin/redirect'));
        }
        $vals['from_path'] = '/' . ltrim($rawFrom, '/');
        $vals['to_path'] = '/' . ltrim(trim((string)($_POST['to_path'] ?? '')), '/');
        $vals['type'] = (int)($_POST['type'] ?? 301);
        $vals['active'] = 1;
        /* Bug fix: from_path unik — duplikat dulu bikin PDOException mentah
           (halaman 500). Sekarang: pesan ramah + balik ke daftar. */
        $stCk = $pdo->prepare('SELECT id FROM redirects WHERE from_path = ? AND id != ? LIMIT 1');
        $stCk->execute([$vals['from_path'], $id]);
        if ($stCk->fetch()) {
            aflash('⚠ Redirect dari "' . $vals['from_path'] . '" sudah terdaftar — edit yang lama atau pakai path lain.', false);
            aback(u('/admin/redirect'));
        }
    }
    /* Workflow editor → reviewer (Roadmap #55): editor menyimpan = draft,
       super admin publish/unpublish via checkbox */
    if (in_array($key, ['artikel', 'halaman'], true)) {
        $vals['published'] = ($GLOBALS['__admin_role'] ?? '') === 'editor' ? 0 : (isset($_POST['published']) ? 1 : 0);
    }
    /* Kolom waktu per tabel — faqs/testimonials/redirects/categories/brands
       tidak memiliki created_at/updated_at (bug fix: INSERT selalu gagal) */
    $now = date('c');
    $hasCreated = in_array($e['table'], ['articles', 'pages'], true);
    $hasUpdated = $e['table'] === 'pages';
    /* Filter kolom sesuai skema tabel (bug fix: field form yang tidak ada
       kolomnya di tabel — mis. slug di faqs — membuat INSERT/UPDATE gagal
       500). Kolom liar dibuang; kolom tabel tidak pernah hilang karena semua
       nilai berasal dari $e['cols'] + field khusus per entity. */
    try {
        $rsCols = $pdo->query("SELECT * FROM {$e['table']} LIMIT 0");
        $realCols = [];
        for ($iC = 0; $iC < $rsCols->columnCount(); $iC++) {
            $metaC = $rsCols->getColumnMeta($iC);
            if (!empty($metaC['name'])) {
                $realCols[$metaC['name']] = true;
            }
        }
        if ($realCols) {
            $vals = array_intersect_key($vals, $realCols);
        }
    } catch (Throwable) {
        /* getColumnMeta tidak tersedia/bermasalah → biarkan $vals apa adanya */
    }
    if ($id) {
        /* Revisi konten (Roadmap #56): snapshot SEBELUM update artikel/halaman */
        if (in_array($e['table'], ['articles', 'pages'], true)) {
            try {
                $stRev = $pdo->prepare("SELECT * FROM {$e['table']} WHERE id = ?");
                $stRev->execute([$id]);
                $oldRow = $stRev->fetch();
                if ($oldRow) {
                    revision_capture($e['table'] === 'articles' ? 'article' : 'page', $id, $oldRow, ($_SESSION['admin_name'] ?? 'admin'));
                }
            } catch (Throwable) {
            }
        }
        $sets = implode(', ', array_map(fn($k) => "`$k` = ?", array_keys($vals)));
        $sql  = "UPDATE {$e['table']} SET {$sets}" . ($hasUpdated ? ', updated_at = ?' : '') . ' WHERE id = ?';
        $st   = $pdo->prepare($sql);
        $st->execute($hasUpdated ? [...array_values($vals), $now, $id] : [...array_values($vals), $id]);
    } else {
        $cols = implode(', ', array_map(fn($k) => "`$k`", array_keys($vals)));
        $sql  = "INSERT INTO {$e['table']} ({$cols}" . ($hasCreated ? ', created_at' : '') . ')
            VALUES (' . implode(', ', array_fill(0, count($vals) + ($hasCreated ? 1 : 0), '?')) . ')';
        $st   = $pdo->prepare($sql);
        try {
            $st->execute($hasCreated ? [...array_values($vals), $now] : array_values($vals));
        } catch (Throwable $eSave) {
            /* Jaring pengaman terakhir: semua kegagalan simpan → pesan ramah,
               bukan halaman 500 mentah (bug fix). */
            error_log('[SENTRA SAGARA KLIMA] simpan ' . $e['table'] . ': ' . $eSave->getMessage());
            aflash('⚠ Gagal menyimpan: ' . $eSave->getMessage() . ' — periksa isian atau duplikasi data.', false);
            aback(u('/admin/' . $key));
        }
    }
    audit($id ? 'update' : 'create', $e['table'], $id ?: null);
    /* Auto-post ke Telegram saat artikel transisi ke publish (Roadmap #30) */
    if ($key === 'artikel' && (int)($vals['published'] ?? 0) === 1) {
        $was = 0;
        if ($id) {
            try {
                $stWas = $pdo->prepare('SELECT published FROM articles WHERE id = ?');
                $stWas->execute([$id]);
                $was = (int)($stWas->fetch()['published'] ?? 0);
            } catch (Throwable) {
            }
        }
        if ($was === 0 && ($GLOBALS['__admin_role'] ?? '') !== 'editor') {
            tg_notify('📰 Artikel baru di ' . setting('site_name') . ":\n" . (string)$vals['title_id'] . "\n" . base_url() . '/artikel/' . $slug);
        }
    }
    aflash(t('a_saved_ok'));
    aback(u('/admin/' . $key));
}

if (preg_match('~^/(kategori|merek|artikel|halaman|faq|testimoni|redirect)/hapus/(\d+)$~', $aroute, $mD) && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_guard();
    $pdo->prepare("DELETE FROM {$entities[$mD[1]]['table']} WHERE id = ?")->execute([(int)$mD[2]]);
    audit('delete', $entities[$mD[1]]['table'], (int)$mD[2]);
    aflash(t('a_deleted_ok'));
    aback(u('/admin/' . $mD[1]));
}

/* ═════════════════ AUDIT LOG VIEWER (Roadmap #6) ═════════════════ */

if ($aroute === '/audit') {
    $fAudit = [
        'q'       => trim((string)($_GET['q'] ?? '')),
        'aksi'    => trim((string)($_GET['aksi'] ?? '')),
        'entitas' => trim((string)($_GET['entitas'] ?? '')),
        'dari'    => trim((string)($_GET['dari'] ?? '')),
        'sampai'  => trim((string)($_GET['sampai'] ?? '')),
    ];
    $page = max(1, (int)($_GET['p'] ?? 1));
    $list = admin_audit_list($page, 25, $fAudit);
    $aksiList    = $pdo->query('SELECT DISTINCT action FROM audit_log ORDER BY action')->fetchAll(PDO::FETCH_COLUMN) ?: [];
    $entitasList = $pdo->query('SELECT DISTINCT entity FROM audit_log ORDER BY entity')->fetchAll(PDO::FETCH_COLUMN) ?: [];
    aview('audit', ['list' => $list, 'f' => $fAudit, 'aksiList' => $aksiList, 'entitasList' => $entitasList]);
    exit;
}

/* ═════════════════ ANALITIK (Roadmap #61 #64 #65 #66) ═════════════════ */

if ($aroute === '/analitik') {
    if (($_GET['export'] ?? '') === 'csv') {
        /* Export CSV grafik 30 hari (Roadmap #61) — read-only, dibungkus sesi admin */
        $days = admin_trend_30();
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="sagara-analitik-30hari-' . date('Ymd-His') . '.csv"');
        $out = fopen('php://output', 'w');
        fputcsv($out, ['tanggal', 'pageview', 'pesan_masuk', '404']);
        foreach ($days as $d => $r) {
            fputcsv($out, [$d, $r['pv'], $r['msg'], $r['e404']]);
        }
        fclose($out);
        exit;
    }
    $trend = admin_trend_30();
    $top   = admin_top_content(7);
    $funnel = admin_funnel_7();
    aview('analitik', ['trend' => $trend, 'top' => $top, 'funnel' => $funnel]);
    exit;
}

/* ═════════════════ PENGUNJUNG (v1.17.0 KUNTUL EMAS) ═════════════════ */
/* Laporan sistem pengunjung first-party tanpa PII (tabel visits):
   unik, pageview, bot, referrer, perangkat, browser, bahasa, jam
   tersibuk, dan pengunjung aktif 5 menit terakhir. */

if ($aroute === '/pengunjung') {
    $daysV = in_array((int)($_GET['d'] ?? 7), [7, 30], true) ? (int)$_GET['d'] : 7;
    if (($_GET['export'] ?? '') === 'csv') {
        /* Export CSV seri harian — read-only, di dalam sesi admin */
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="sagara-pengunjung-' . $daysV . 'hari-' . date('Ymd-His') . '.csv"');
        $out = fopen('php://output', 'w');
        fputcsv($out, ['tanggal', 'pageview', 'unik', 'bot']);
        foreach (visits_series($daysV) as $r) {
            fputcsv($out, [$r['d'], $r['pv'], $r['u'], $r['bot']]);
        }
        fclose($out);
        exit;
    }
    $vdata = visits_summary($daysV);
    aview('pengunjung', ['v' => $vdata]);
    exit;
}

if ($aroute === '/pengunjung/bersihkan' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_guard();
    $nPruned = visits_prune(180);
    audit('prune', 'visits');
    aflash('🧹 Data pengunjung lebih tua dari 180 hari dibersihkan (' . number_format($nPruned) . ' baris).');
    aback(u('/admin/pengunjung'));
}

/* ═════════════════ HEATMAP-LITE (Roadmap #67) ═════════════════ */

if ($aroute === '/heat') {
    /* BUG-3 v1.9.0-dev fix: (int)$_GET['d'] di cabang ternary dievaluasi
       walau key tidak ada → E_WARNING tiap buka /heat tanpa ?d=. */
    $dRaw = (int)($_GET['d'] ?? 7);
    $days = in_array($dRaw, [7, 30], true) ? $dRaw : 7;
    $heat = heat_report($days, 15);
    aview('heat', ['heat' => $heat, 'days' => $days]);
    exit;
}
if ($aroute === '/heat/kosongkan' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_guard();
    /* Bersihkan data heatmap lebih tua dari 90 hari — retensi tetap privasi */
    $pdo->prepare('DELETE FROM heat_events WHERE d < ?')->execute([date('Y-m-d', time() - 90 * 86400)]);
    audit('heat-prune', 'settings');
    aflash('Data heatmap lebih tua dari 90 hari dihapus.');
    aback(u('/admin/heat'));
}

/* ═════════════════ PELANGGAN / PORTAL RESELLER (Roadmap #97) ═════════════════ */

if ($aroute === '/pelanggan') {
    $q      = trim((string)($_GET['q'] ?? ''));
    $status = (string)($_GET['status'] ?? '');
    $items  = customers_all($q, $status);
    $qStats = quotes_stats();
    aview('pelanggan', ['items' => $items, 'q' => $q, 'status' => $status, 'qStats' => $qStats]);
    exit;
}
if (preg_match('~^/pelanggan/(\d+)$~', $aroute, $mPc)) {
    $cust = customer_by_id((int)$mPc[1]);
    if (!$cust) {
        aflash('Pelanggan tidak ditemukan.', false);
        aback(u('/admin/pelanggan'));
    }
    $quotes = quotes_for_customer((int)$cust['id'], 100);
    aview('pelanggan-detail', ['cust' => $cust, 'quotes' => $quotes]);
    exit;
}
if (preg_match('~^/pelanggan/status/(\d+)$~', $aroute, $mPs) && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_guard();
    $stNew  = (string)($_POST['status'] ?? '');
    $note   = trim((string)($_POST['note'] ?? ''));
    $cust   = customer_by_id((int)$mPs[1]);
    if ($cust && customer_set_status((int)$cust['id'], $stNew, $note, $_SESSION['admin_name'] ?? '')) {
        aflash('Status pelanggan #' . $cust['id'] . ' diubah ke ' . $stNew . '.');
    } else {
        aflash('Status tidak valid.', false);
    }
    aback(u('/admin/pelanggan/' . (int)$mPs[1]));
}
if (preg_match('~^/pelanggan/quote/(\d+)$~', $aroute, $mPq) && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_guard();
    $stNew = (string)($_POST['status'] ?? '');
    $note  = trim((string)($_POST['admin_note'] ?? ''));
    $stQ   = $pdo->prepare('SELECT customer_id FROM customer_quotes WHERE id = ?');
    $stQ->execute([(int)$mPq[1]]);
    $cid   = (int)($stQ->fetch()['customer_id'] ?? 0);
    if ($cid && quote_set_status((int)$mPq[1], $stNew, $note)) {
        aflash('Status permintaan #' . $mPq[1] . ' → ' . $stNew . '.');
    } else {
        aflash('Status permintaan tidak valid.', false);
    }
    aback(u('/admin/pelanggan/' . $cid));
}
if (preg_match('~^/pelanggan/hapus/(\d+)$~', $aroute, $mPd) && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_guard();
    try {
        $pdo->prepare('DELETE FROM customer_quotes WHERE customer_id = ?')->execute([(int)$mPd[1]]);
        $pdo->prepare('DELETE FROM customers WHERE id = ?')->execute([(int)$mPd[1]]);
        audit('customer-delete', 'customer', (int)$mPd[1], $_SESSION['admin_name'] ?? '');
        aflash('Pelanggan #' . $mPd[1] . ' dan seluruh permintaannya dihapus.');
    } catch (Throwable) {
        aflash('Gagal menghapus pelanggan.', false);
    }
    aback(u('/admin/pelanggan'));
}

/* ═════════════════ PESAN MASUK ═════════════════ */

if ($aroute === '/pesan') {
    $items = $pdo->query('SELECT * FROM contact_messages ORDER BY id DESC LIMIT 200')->fetchAll();
    aview('messages', ['items' => $items]);
    exit;
}
if (preg_match('~^/pesan/baca/(\d+)$~', $aroute, $m)) {
    $pdo->prepare('UPDATE contact_messages SET is_read = 1 WHERE id = ?')->execute([(int)$m[1]]);
    aback(u('/admin/pesan'));
}
if (preg_match('~^/pesan/hapus/(\d+)$~', $aroute, $m) && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_guard();
    $pdo->prepare('DELETE FROM contact_messages WHERE id = ?')->execute([(int)$m[1]]);
    aback(u('/admin/pesan'));
}

/* ═════════════════ MEDIA (library v2, Roadmap #52) ═════════════════ */

if ($aroute === '/media') {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        csrf_guard();
        /* v1.19.0 — upload MULTI (WordPress-style): file[] multiple, semua
           tercatat di tabel media dgn folder/album; kegagalan disk kini
           selalu dijelaskan (anti path hantu). */
        $fldMedUp = mb_substr(trim((string)($_POST['folder'] ?? '')), 0, 120);
        $relMulti = handle_image_uploads('file', 'media', 24, isset($_POST['chip']));
        $failMed = $GLOBALS['sagara_upload_fail'] ?? '';
        $nUp = count($relMulti);
        if ($nUp > 0) {
            $reg = media_register_bulk($relMulti, $fldMedUp !== '' ? $fldMedUp : 'media');
            $msg = "🖼️ {$nUp} file terunggah & masuk Media Library.";
            if ($reg < $nUp) {
                $msg .= " ({$reg} baru tercatat, sisanya sudah ada)";
            }
            if ($failMed !== '') {
                $msg .= ' ⚠️ Sebagian gagal: ' . $failMed;
            }
            aflash($msg);
        } else {
            aflash('Upload gagal — ' . ($failMed !== '' ? $failMed : 'format harus JPG/PNG/WebP/GIF.'), false);
        }
        aback(u('/admin/media', ['q' => $_GET['q'] ?? '', 'folder' => $_GET['folder'] ?? '']));
    }
    /* Media library v2: pencarian + filter folder (Roadmap #52) */
    $qMed   = trim((string)($_GET['q'] ?? ''));
    $fldMed = trim((string)($_GET['folder'] ?? ''));
    $whereMed = '1=1';
    $paramsMed = [];
    if ($qMed !== '') {
        $whereMed .= ' AND (title LIKE ? OR path LIKE ?)';
        $likeMed = "%{$qMed}%";
        $paramsMed = [$likeMed, $likeMed];
    }
    if ($fldMed === '__root__') {
        $whereMed .= " AND (folder = '' OR folder IS NULL)";
    } elseif ($fldMed !== '') {
        $whereMed .= ' AND folder = ?';
        $paramsMed[] = $fldMed;
    }
    $st = $pdo->prepare("SELECT COUNT(*) n FROM media WHERE {$whereMed}");
    $st->execute($paramsMed);
    $totalMed = (int)$st->fetch()['n'];
    $pageMed = max(1, (int)($_GET['p'] ?? 1));
    $perMed = 48;
    $pagesMed = max(1, (int)ceil($totalMed / $perMed));
    $pageMed = min($pageMed, $pagesMed);
    $st = $pdo->prepare("SELECT * FROM media WHERE {$whereMed} ORDER BY id DESC LIMIT {$perMed} OFFSET " . (($pageMed - 1) * $perMed));
    $st->execute($paramsMed);
    $items = $st->fetchAll();
    $folders = $pdo->query("SELECT COALESCE(NULLIF(folder, ''), '—') f, COUNT(*) n FROM media GROUP BY COALESCE(NULLIF(folder, ''), '—') ORDER BY f")->fetchAll();
    /* Statistik storage (v1.19.0): total file + total MB dari tabel media */
    $medStats = ['files' => 0, 'mb' => 0.0];
    try {
        $stM = $pdo->query('SELECT COUNT(*) c, COALESCE(SUM(size),0) b FROM media');
        $rM = $stM->fetch();
        $medStats = ['files' => (int)$rM['c'], 'mb' => round((int)$rM['b'] / 1048576, 1)];
    } catch (Throwable) {
    }
    /* Peta pemakaian (v1.19.0): dihitung SEKALI per halaman dari 3 query ringan,
       bukan per kartu — tetap cepat walau 20K SKU. */
    $usageMap = [];
    try {
        foreach ($pdo->query('SELECT images FROM products') as $rU) {
            foreach ((array)(json_decode((string)$rU['images'], true) ?: []) as $imU) {
                if (is_string($imU)) {
                    $usageMap[$imU] = ($usageMap[$imU] ?? 0) + 1;
                }
            }
        }
        foreach ($pdo->query('SELECT cover FROM articles') as $rU) {
            if (!empty($rU['cover'])) {
                $usageMap[$rU['cover']] = ($usageMap[$rU['cover']] ?? 0) + 1;
            }
        }
        foreach ($pdo->query('SELECT image FROM banners') as $rU) {
            if (!empty($rU['image'])) {
                $usageMap[$rU['image']] = ($usageMap[$rU['image']] ?? 0) + 1;
            }
        }
    } catch (Throwable) {
    }
    aview('media', ['items' => $items, 'folders' => $folders, 'qMed' => $qMed, 'fldMed' => $fldMed,
        'totalMed' => $totalMed, 'pageMed' => $pageMed, 'pagesMed' => $pagesMed,
        'medStats' => $medStats, 'usageMap' => $usageMap]);
    exit;
}

/* 🔄 Sinkron Media Library (v1.19.0): daftarkan SELURUH gambar galeri semua
   produk + pindai file di data/uploads yang belum tercatat — galeri media
   selalu lengkap tanpa kerja manual. */
if ($aroute === '/media/sinkron' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_guard();
    $nProd = media_sync_products();
    $scan  = media_scan_disk();
    audit('sync', 'media');
    aflash("🔄 Sinkron selesai — {$nProd} gambar produk terdaftar, {$scan['added']} file dari disk tercatat"
        . ($scan['orphan'] > 0 ? ", {$scan['orphan']} baris yatim (file hilang) — bersihkan via tombol Yatim." : '.'));
    aback(u('/admin/media'));
}

/* 🧹 Bersihkan baris yatim (file-nya sudah tidak ada di disk). */
if ($aroute === '/media/yatim' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_guard();
    $nDel = 0;
    try {
        foreach ($pdo->query('SELECT id, path FROM media') as $r) {
            if (!is_file(SSK_ROOT . $r['path'])) {
                $pdo->prepare('DELETE FROM media WHERE id = ?')->execute([(int)$r['id']]);
                $nDel++;
            }
        }
    } catch (Throwable) {
    }
    audit('prune', 'media');
    aflash("🧹 {$nDel} baris yatim dihapus (file-nya tidak ada di disk).");
    aback(u('/admin/media'));
}

/* 🔎 Endpoint Media Picker (v1.19.0): JSON untuk modal "Pilih dari Media"
   di form produk — WordPress-style, paging + pencarian. */
if ($aroute === '/media/pilih') {
    header('Content-Type: application/json; charset=utf-8');
    $qPick = trim((string)($_GET['q'] ?? ''));
    $pagePick = max(1, (int)($_GET['p'] ?? 1));
    $perPick = 24;
    $wPick = '1=1';
    $pr = [];
    if ($qPick !== '') {
        $wPick .= ' AND (title LIKE ? OR path LIKE ?)';
        $pr = ["%{$qPick}%", "%{$qPick}%"];
    }
    $st = $pdo->prepare("SELECT path, title, folder FROM media WHERE {$wPick} ORDER BY id DESC LIMIT " . ($perPick + 1) . ' OFFSET ' . (($pagePick - 1) * $perPick));
    $st->execute($pr);
    $rows = $st->fetchAll();
    $nextPick = count($rows) > $perPick ? $pagePick + 1 : null;
    $outPick = [];
    foreach (array_slice($rows, 0, $perPick) as $r) {
        $thumb = preg_replace('~\.(webp|jpe?g|png|gif)$~i', '-thumb.webp', (string)$r['path']);
        $outPick[] = [
            'path'  => $r['path'],
            'thumb' => is_file(SSK_ROOT . $thumb) ? $thumb : $r['path'],
            'title' => (string)$r['title'],
            'folder'=> (string)$r['folder'],
        ];
    }
    echo json_encode(['items' => $outPick, 'next' => $nextPick], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
}

/* Simpan metadata media (Roadmap #52): judul, folder/album, alt-text 3 bahasa. */
if (preg_match('~^/media/simpan/(\d+)$~', $aroute, $m) && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_guard();
    $id = (int)$m[1];
    $st = $pdo->prepare('UPDATE media SET title = ?, folder = ?, alt_id = ?, alt_en = ?, alt_zh = ? WHERE id = ?');
    $st->execute([
        mb_substr(trim((string)($_POST['title'] ?? '')), 0, 190),
        mb_substr(trim((string)($_POST['folder'] ?? '')), 0, 120),
        mb_substr(trim((string)($_POST['alt_id'] ?? '')), 0, 255),
        mb_substr(trim((string)($_POST['alt_en'] ?? '')), 0, 255),
        mb_substr(trim((string)($_POST['alt_zh'] ?? '')), 0, 255),
        $id,
    ]);
    audit('update', 'media', $id, (string)($_POST['title'] ?? ''));
    aflash(t('a_saved_ok'));
    aback(u('/admin/media', ['q' => $_GET['q'] ?? '', 'folder' => $_GET['folder'] ?? '', 'edit' => $id]));
}

/* Regenerasi WebP + thumbnail (Roadmap #52) — memperbaiki gambar lama yang
   belum WebP / thumb-nya hilang, tanpa mengubah path (aman untuk produk). */
if (preg_match('~^/media/regen/(\d+)$~', $aroute, $m) && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_guard();
    if (!function_exists('imagewebp')) {
        aflash('Regenerasi WebP tidak tersedia — GD hosting ini tidak mendukung WebP. File biarkan apa adanya.', false);
        aback(u('/admin/media', ['q' => $_GET['q'] ?? '', 'folder' => $_GET['folder'] ?? '']));
    }
    $st = $pdo->prepare('SELECT * FROM media WHERE id = ?');
    $st->execute([(int)$m[1]]);
    $row = $st->fetch();
    $ok = false;
    if ($row && is_file(SSK_ROOT . $row['path'])) {
        $src = SSK_ROOT . $row['path'];
        $img = @imagecreatefromstring((string)file_get_contents($src));
        if ($img) {
            [$w, $h] = [imagesx($img), imagesy($img)];
            if (max($w, $h) > 1600) {
                $sc = 1600 / max($w, $h);
                $nw = (int)round($w * $sc);
                $nh = (int)round($h * $sc);
                $dst = imagecreatetruecolor($nw, $nh);
                imagecopyresampled($dst, $img, 0, 0, 0, 0, $nw, $nh, $w, $h);
                imagedestroy($img);
                $img = $dst;
                [$w, $h] = [$nw, $nh];
            }
            $isWebp = str_ends_with((string)$row['path'], '.webp');
            imagewebp($img, $src, 86);
            @chmod($src, 0644);   /* v1.23.0 — regen tanpa chmod mengunci ulang file → 403 di storefront */
            if ($w > 400) {
                $th = (int)round($h * 400 / $w);
                $timg = imagecreatetruecolor(400, $th);
                imagecopyresampled($timg, $img, 0, 0, 0, 0, 400, $th, $w, $h);
                imagewebp($timg, SSK_ROOT . preg_replace('~\.[a-z]+$~i', '-thumb.webp', (string)$row['path']), 82);
                imagedestroy($timg);
                @chmod(SSK_ROOT . preg_replace('~\.[a-z]+$~i', '-thumb.webp', (string)$row['path']), 0644);
            }
            imagedestroy($img);
            $pdo->prepare('UPDATE media SET size = ?, mime = ? WHERE id = ?')
                ->execute([(int)(@filesize($src) ?: 0), 'image/webp', (int)$m[1]]);
            $ok = true;
        }
    }
    aflash($ok ? 'Gambar diregenerasi (WebP + thumbnail 400px).' : 'Regenerasi gagal — file tidak ada/tidak bisa dibaca.', $ok);
    aback(u('/admin/media', ['q' => $_GET['q'] ?? '', 'folder' => $_GET['folder'] ?? '']));
}

if (preg_match('~^/media/hapus/(\d+)$~', $aroute, $m) && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_guard();
    $st = $pdo->prepare('SELECT * FROM media WHERE id = ?');
    $st->execute([(int)$m[1]]);
    if ($row = $st->fetch()) {
        $usedMed = media_usage_count((string)$row['path']);
        @unlink(SSK_ROOT . $row['path']);
        @unlink(SSK_ROOT . preg_replace('~\.[a-z]+$~i', '-thumb.webp', (string)$row['path']));
        $pdo->prepare('DELETE FROM media WHERE id = ?')->execute([(int)$m[1]]);
        aflash(t('a_deleted_ok') . ($usedMed > 0
            ? " ⚠️ File ini masih dirujuk di {$usedMed} konten — gambar di konten itu kini hilang; ganti gambar produk/artikel terkait."
            : ''), $usedMed === 0);
    } else {
        aflash(t('a_deleted_ok'));
    }
    aback(u('/admin/media'));
}

/* Aksi massal media (Roadmap #52 lanjutan): regenerasi / pindah album / hapus
   untuk banyak file sekaligus dari panel pilih-banyak. */
if ($aroute === '/media/bulk' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_guard();
    $idsRaw = json_decode((string)($_POST['ids'] ?? '[]'), true);
    if (!is_array($idsRaw)) {
        $idsRaw = [];
    }
    $ids = array_values(array_filter(array_map('intval', $idsRaw), fn($x) => $x > 0));
    $act = (string)($_POST['bulk_act'] ?? '');
    $back = fn() => aback(u('/admin/media', ['q' => $_GET['q'] ?? '', 'folder' => $_GET['folder'] ?? '']));
    if (!$ids) {
        aflash('Tidak ada file yang dicentang.', false);
        $back();
    }
    $nOk = 0;
    if ($act === 'regen') {
        if (!function_exists('imagewebp')) {
            aflash('Regenerasi WebP tidak tersedia — GD hosting ini tidak mendukung WebP.', false);
            $back();
        }
        $stG = $pdo->prepare('SELECT * FROM media WHERE id = ?');
        foreach ($ids as $mid) {
            $stG->execute([$mid]);
            $row = $stG->fetch();
            if (!$row || !is_file(SSK_ROOT . $row['path'])) {
                continue;
            }
            $src = SSK_ROOT . $row['path'];
            $img = @imagecreatefromstring((string)file_get_contents($src));
            if (!$img) {
                continue;
            }
            [$w, $h] = [imagesx($img), imagesy($img)];
            if (max($w, $h) > 1600) {
                $sc  = 1600 / max($w, $h);
                $nw  = (int)round($w * $sc);
                $nh  = (int)round($h * $sc);
                $dst = imagecreatetruecolor($nw, $nh);
                imagecopyresampled($dst, $img, 0, 0, 0, 0, $nw, $nh, $w, $h);
                imagedestroy($img);
                $img = $dst;
                [$w, $h] = [$nw, $nh];
            }
            imagewebp($img, $src, 86);
            @chmod($src, 0644);   /* v1.23.0 — anti 403 (lihat /media/regen) */
            if ($w > 400) {
                $th   = (int)round($h * 400 / $w);
                $timg = imagecreatetruecolor(400, $th);
                imagecopyresampled($timg, $img, 0, 0, 0, 0, 400, $th, $w, $h);
                imagewebp($timg, SSK_ROOT . preg_replace('~\.[a-z]+$~i', '-thumb.webp', (string)$row['path']), 82);
                imagedestroy($timg);
                @chmod(SSK_ROOT . preg_replace('~\.[a-z]+$~i', '-thumb.webp', (string)$row['path']), 0644);
            }
            imagedestroy($img);
            $pdo->prepare('UPDATE media SET size = ?, mime = ? WHERE id = ?')
                ->execute([(int)(@filesize($src) ?: 0), 'image/webp', $mid]);
            $nOk++;
        }
        audit('bulk-regen', 'media', null, $nOk . ' file');
        aflash($nOk ? "Regenerasi WebP selesai untuk {$nOk} file." : 'Tidak ada file yang bisa diregenerasi.', $nOk > 0);
    } elseif ($act === 'folder') {
        $nf = mb_substr(trim((string)($_POST['bulk_folder'] ?? '')), 0, 120);
        $stIn = $pdo->prepare('UPDATE media SET folder = ? WHERE id = ?');
        foreach ($ids as $mid) {
            $stIn->execute([$nf, $mid]);
            $nOk++;
        }
        audit('bulk-folder', 'media', null, $nOk . ' file → ' . ($nf === '' ? '(tanpa album)' : $nf));
        aflash($nOk . " file dipindah ke album \"" . ($nf === '' ? '—' : $nf) . "\".");
    } elseif ($act === 'delete') {
        $stG = $pdo->prepare('SELECT * FROM media WHERE id = ?');
        $stD = $pdo->prepare('DELETE FROM media WHERE id = ?');
        foreach ($ids as $mid) {
            $stG->execute([$mid]);
            if ($row = $stG->fetch()) {
                @unlink(SSK_ROOT . $row['path']);
                @unlink(SSK_ROOT . preg_replace('~\.[a-z]+$~i', '-thumb.webp', (string)$row['path']));
                $stD->execute([$mid]);
                $nOk++;
            }
        }
        audit('bulk-delete', 'media', null, $nOk . ' file');
        aflash($nOk . " file dihapus permanen.");
    } else {
        aflash('Aksi massal tidak dikenal.', false);
    }
    $back();
}

/* v1.23.0 — Perbaiki izin file upload (sekali klik): rekursif chmod
   data/uploads → folder 0755, file 0644. Memperbaiki file LAMA yang
   terkunci (600/640) sehingga web server 403 dan gambar/thumbnail tidak
   tampil di storefront (insiden cPanel PHP-FPM, user PHP ≠ user web). */
if ($aroute === '/media/izin' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_guard();
    $nDirIz = 0;
    $nFileIz = 0;
    $nFixIz = 0;
    $baseUp = SSK_ROOT . '/data/uploads';
    if (is_dir($baseUp)) {
        $riIz = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($baseUp, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST
        );
        foreach ($riIz as $fIz) {
            $pIz = $fIz->getPathname();
            if ($fIz->isDir()) {
                $nDirIz++;
                if ((fileperms($pIz) & 0777) !== 0755 && @chmod($pIz, 0755)) {
                    $nFixIz++;
                }
            } else {
                $nFileIz++;
                if ((fileperms($pIz) & 0777) !== 0644 && @chmod($pIz, 0644)) {
                    $nFixIz++;
                }
            }
        }
        if ((fileperms($baseUp) & 0777) !== 0755 && @chmod($baseUp, 0755)) {
            $nFixIz++;
        }
        $nDirIz++;
    }
    audit('media-izin', 'media', null, "{$nFixIz} diperbaiki dari {$nDirIz} folder/{$nFileIz} file");
    aflash("🛠 Izin selesai diperiksa: {$nDirIz} folder & {$nFileIz} file dipindai, {$nFixIz} diperbaiki (folder 755, file 644). "
        . 'Gambar/thumbnail lama kini bisa dibaca web server — refresh storefront (Ctrl+F5) bila masih tampak rusak.', true);
    aback(u('/admin/media'));
}

/* ═════════════════ GUDANG (multi-gudang stok, Roadmap #95) ═════════════════ */

if ($aroute === '/gudang') {
    $items = $pdo->query('SELECT b.*, COUNT(ps.product_id) n_sku FROM branches b
        LEFT JOIN product_stock ps ON ps.branch_id = b.id AND ps.qty > 0
        GROUP BY b.id ORDER BY b.sort, b.id')->fetchAll();
    aview('gudang', ['items' => $items]);
    exit;
}

if ($aroute === '/gudang/simpan' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_guard();
    $id   = (int)($_POST['id'] ?? 0);
    $code = strtoupper(post_str('code'));
    $code = preg_replace('~[^A-Z0-9\-]~', '', $code) ?? '';
    $name = post_str('name');
    if ($code === '' || $name === '') {
        aflash('Kode & nama gudang wajib diisi.', false);
        aback(u('/admin/gudang'));
    }
    $vals = [
        'code' => mb_substr($code, 0, 20),
        'name' => mb_substr($name, 0, 120),
        'address' => post_str('address') ?: null,
        'active' => isset($_POST['active']) ? 1 : 0,
        'sort' => post_int('sort'),
    ];
    try {
        if ($id) {
            $st = $pdo->prepare('UPDATE branches SET code = ?, name = ?, address = ?, active = ?, sort = ? WHERE id = ?');
            $st->execute([...array_values($vals), $id]);
            audit('update', 'branch', $id, $vals['code']);
        } else {
            $st = $pdo->prepare('INSERT INTO branches (code, name, address, active, sort) VALUES (?,?,?,?,?)');
            $st->execute(array_values($vals));
            audit('create', 'branch', (int)$pdo->lastInsertId(), $vals['code']);
        }
        aflash(t('a_saved_ok'));
    } catch (PDOException $e) {
        /* kode gudang duplikat → pesan ramah, bukan 500 */
        aflash('Kode gudang "' . $vals['code'] . '" sudah dipakai gudang lain.', false);
    }
    aback(u('/admin/gudang'));
}

if (preg_match('~^/gudang/status/(\d+)$~', $aroute, $m) && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_guard();
    $pdo->prepare('UPDATE branches SET active = CASE WHEN active = 1 THEN 0 ELSE 1 END WHERE id = ?')->execute([(int)$m[1]]);
    audit('toggle', 'branch', (int)$m[1]);
    aback(u('/admin/gudang'));
}

if (preg_match('~^/gudang/hapus/(\d+)$~', $aroute, $m) && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_guard();
    $id = (int)$m[1];
    $pdo->prepare('DELETE FROM product_stock WHERE branch_id = ?')->execute([$id]);
    $pdo->prepare('DELETE FROM branches WHERE id = ?')->execute([$id]);
    audit('delete', 'branch', $id);
    aflash(t('a_deleted_ok'));
    aback(u('/admin/gudang'));
}

/* ---------- Transfer stok antar gudang + mutasi masuk/keluar (Roadmap #95 lanjutan) ---------- */

if ($aroute === '/gudang/transfer') {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        csrf_guard();
        $sku   = trim((string)($_POST['sku'] ?? ''));
        $kind  = $_POST['kind'] ?? 'transfer';
        $qty   = (int)($_POST['qty'] ?? 0);
        $from  = (int)($_POST['from_branch'] ?? 0);
        $to    = (int)($_POST['to_branch'] ?? 0);
        $note  = mb_substr(trim((string)($_POST['note'] ?? '')), 0, 255);
        $by    = (string)($_SESSION['admin_name'] ?? 'admin');
        $stP   = $pdo->prepare('SELECT id, name_id, sku FROM products WHERE sku = ? LIMIT 1');
        $stP->execute([$sku]);
        $prod  = $stP->fetch();
        if (!$prod) {
            aflash('SKU "' . $sku . '" tidak ditemukan. Salin SKU persis dari daftar produk.', false);
            aback(u('/admin/gudang/transfer'));
        }
        if ($qty <= 0) {
            aflash('Jumlah harus lebih dari 0.', false);
            aback(u('/admin/gudang/transfer', ['sku' => $sku]));
        }
        if ($kind === 'transfer') {
            if (!$from || !$to) {
                aflash('Gudang asal & tujuan wajib dipilih.', false);
                aback(u('/admin/gudang/transfer', ['sku' => $sku]));
            }
            $err = stock_transfer((int)$prod['id'], $from, $to, $qty, $note, $by);
        } else {
            if (!$from) {
                aflash('Gudang wajib dipilih.', false);
                aback(u('/admin/gudang/transfer', ['sku' => $sku]));
            }
            $err = stock_adjust((int)$prod['id'], $from, $qty, $kind === 'masuk' ? 'masuk' : 'keluar', $note, $by);
        }
        if ($err === []) {
            audit('transfer', 'stock', (int)$prod['id'], strtoupper($kind) . " {$qty}x {$prod['sku']}" . ($note !== '' ? " — {$note}" : ''));
            $okMsg = $kind === 'transfer' ? "Transfer {$qty} unit {$prod['sku']} berhasil dicatat." : "Mutasi {$kind} {$qty} unit {$prod['sku']} berhasil dicatat.";
            aflash($okMsg);
        } elseif ($err === 'same') {
            aflash('Gudang asal dan tujuan tidak boleh sama.', false);
        } elseif ($err === 'stock') {
            aflash("Stok di gudang asal tidak cukup untuk {$qty} unit {$prod['sku']}.", false);
        } else {
            aflash('Mutasi gagal disimpan — coba lagi.', false);
        }
        aback(u('/admin/gudang/transfer'));
    }
    $branches = branches_all(false);
    $moves    = stock_moves_list(10);
    aview('gudang-transfer', ['branches' => $branches, 'moves' => $moves]);
    exit;
}

if ($aroute === '/gudang/mutasi') {
    $fBranch = (int)($_GET['branch'] ?? 0);
    $fKind   = trim((string)($_GET['kind'] ?? ''));
    $moves   = stock_moves_list(100, $fBranch, $fKind);
    $branches = branches_all(false);
    aview('gudang-mutasi', ['moves' => $moves, 'branches' => $branches, 'fBranch' => $fBranch, 'fKind' => $fKind]);
    exit;
}


/* ═════════════════ FEED MARKETPLACE & MERCHANT (v3.0.0 CENDRAWASIH EMAS) ═════════════════ */
/* Port dari SSK main v2.0 Fase 8 (step 77/78): 4 feed dari 1 sumber data produk. */

if ($aroute === '/feeds') {
    $feedCount = (int)db()->query('SELECT COUNT(*) n FROM products p WHERE ' . pub_sql('p'))->fetch()['n'];
    aview('feeds', ['rows' => $feedCount, 'base' => base_url()]);
    exit;
}

/* ═════════════════ PENGATURAN ═════════════════ */

if ($aroute === '/pengaturan') {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        csrf_guard();
        /* Whitelist (v1.4.0 — hardening): hanya kunci di form Pengaturan yang disimpan,
           anti injeksi settings liar via POST. Checkbox yang TIDAK dicentang tidak
           dikirim browser → disimpan eksplisit '0' (bug fix: maintenance mode
           sebelumnya tidak bisa dimatikan dari UI). */
        $allowed = [
            'site_name', 'tagline_id', 'tagline_en', 'tagline_zh', 'site_url', 'default_lang', 'sublang_urls',
            'office_name', 'address', 'phone', 'email', 'business_hours', 'maps_query',
            'wa_name_1', 'wa_number_1', 'wa_name_2', 'wa_number_2', 'wa_number',
            'bank_name', 'bank_account', 'bank_holder',
            'instagram', 'facebook', 'tiktok', 'price_range', 'tg_bot_token', 'tg_chat_id', 'tokopedia', 'shopee',
            'api_key', 'tg_notify_messages',
            'seo_suffix', 'meta_default_id', 'meta_default_en', 'meta_default_zh', 'og_image', 'ga4_id', 'meta_pixel_id',
            'stat_year', 'stat_projects', 'stat_provinces', 'stat_products',
            'shipping_note_id', 'shipping_note_en', 'shipping_note_zh',
            'heat_enabled',
            'sagara_enabled', 'ai_endpoint', 'ai_key', 'ai_model',
        ];
        foreach ($allowed as $k) {
            if (!isset($_POST[$k])) {
                continue;
            }
            save_setting($k, is_string($_POST[$k]) ? trim($_POST[$k]) : '');
        }
        save_setting('maintenance', isset($_POST['maintenance']) ? '1' : '0');
        /* Toggle TG #93: checkbox tak dicentang tidak terkirim → simpan eksplisit (pola sama dgn maintenance) */
        save_setting('tg_notify_messages', isset($_POST['tg_notify_messages']) ? '1' : '0');
        /* Toggle heatmap-lite #67 (v1.9.0): pola sama — default mati */
        save_setting('heat_enabled', isset($_POST['heat_enabled']) ? '1' : '0');
        /* Toggle asisten AI Sagara (v3.0.0): pola sama — default nyala */
        save_setting('sagara_enabled', isset($_POST['sagara_enabled']) ? '1' : '0');
        /* Toggle sistem pengunjung (v1.17.0 KUNTUL EMAS): pola sama — default nyala */
        save_setting('visits_enabled', isset($_POST['visits_enabled']) ? '1' : '0');
        save_setting('visits_live_badge', isset($_POST['visits_live_badge']) ? '1' : '0');
        audit('update', 'settings');
        aflash(t('a_saved_ok'));
        aback(u('/admin/pengaturan'));
    }
    aview('settings');
    exit;
}

/* ═════════════════ USERS ═════════════════ */

if ($aroute === '/users') {
    $items = $pdo->query('SELECT id, name, email, role, last_login, created_at FROM users ORDER BY id')->fetchAll();
    aview('users', ['items' => $items]);
    exit;
}
if ($aroute === '/users/baru' || preg_match('~^/users/edit/(\d+)$~', $aroute, $mU)) {
    $id = (int)($mU[1] ?? 0);
    $row = [];
    if ($id) {
        $st = $pdo->prepare('SELECT id, name, email, role FROM users WHERE id = ?');
        $st->execute([$id]);
        $row = $st->fetch() ?: [];
    }
    aview('form-user', ['row' => $row, 'id' => $id]);
    exit;
}
if ($aroute === '/users/simpan' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_guard();
    $id = (int)($_POST['id'] ?? 0);
    $name = post_str('name');
    $email = post_str('email');
    $role = in_array($_POST['role'] ?? '', ['admin', 'editor'], true) ? $_POST['role'] : 'editor';
    if (strlen((string)($_POST['password'] ?? '')) >= 8) {
        $hash = password_hash(post_str('password'), PASSWORD_DEFAULT);
    } elseif ($id) {
        $st = $pdo->prepare('SELECT password_hash FROM users WHERE id = ?');
        $st->execute([$id]);
        $hash = $st->fetch()['password_hash'] ?? '';
    } else {
        aflash('Password minimal 8 karakter.', false);
        aback(u('/admin/users/baru'));
    }
    if ($id) {
        try {
            $st = $pdo->prepare('UPDATE users SET name = ?, email = ?, role = ?, password_hash = ? WHERE id = ?');
            $st->execute([$name, $email, $role, $hash, $id]);
        } catch (PDOException) {
            /* BUG-7 v1.5.0: duplikat email saat UPDATE sebelumnya tak tertangkap → 500 */
            aflash('Email sudah dipakai pengguna lain.', false);
            aback(u('/admin/users/edit/' . $id));
        }
    } else {
        try {
            $st = $pdo->prepare('INSERT INTO users (name, email, role, password_hash, created_at) VALUES (?,?,?,?,?)');
            $st->execute([$name, $email, $role, $hash, date('c')]);
        } catch (PDOException) {
            try {
                $st = $pdo->prepare('INSERT OR IGNORE INTO users (name, email, role, password_hash, created_at) VALUES (?,?,?,?,?)');
                $st->execute([$name, $email, $role, $hash, date('c')]);
            } catch (Throwable) {
            }
        }
    }
    audit('save', 'user', $id ?: null, $email);
    aflash(t('a_saved_ok'));
    aback(u('/admin/users'));
}
if (preg_match('~^/users/hapus/(\d+)$~', $aroute, $m) && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_guard();
    if ((int)$m[1] !== (int)($_SESSION['admin_id'] ?? 0)) {
        $pdo->prepare('DELETE FROM users WHERE id = ?')->execute([(int)$m[1]]);
        audit('delete', 'user', (int)$m[1]);
        aflash(t('a_deleted_ok'));
    }
    aback(u('/admin/users'));
}

/* ═════════════════ BACKUP (SQL dump PHP murni) ═════════════════ */

if ($aroute === '/backup') {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        csrf_guard();
        header('Content-Type: application/sql; charset=UTF-8');
        header('Content-Disposition: attachment; filename="sagara-backup-' . date('Ymd-His') . '.sql"');
        echo "-- SENTRA SAGARA KLIMA CMS backup " . date('c') . "\n";
        echo "-- Driver: " . db_driver() . "\n\n";
        foreach (['settings', 'users', 'categories', 'brands', 'products', 'articles', 'pages', 'faqs', 'testimonials', 'contact_messages', 'redirects', 'media', 'audit_log'] as $tbl) {
            echo "\n-- === {$tbl} ===\n";
            try {
                foreach ($pdo->query("SELECT * FROM {$tbl}") as $r) {
                    $cols = implode(', ', array_map(fn($c) => "`$c`", array_keys($r)));
                    $vals = implode(', ', array_map(fn($v) => $v === null ? 'NULL' : $pdo->quote((string)$v), array_values($r)));
                    echo "INSERT INTO `{$tbl}` ({$cols}) VALUES ({$vals});\n";
                }
            } catch (Throwable) {
            }
        }
        exit;
    }
    aview('backup');
    exit;
}

/* ---------- 404 admin ---------- */
http_response_code(404);
echo '<h1 style="font-family:sans-serif;padding:40px">404 — halaman admin tidak ditemukan. <a href="' . e(u('/admin')) . '">Dashboard</a></h1>';
