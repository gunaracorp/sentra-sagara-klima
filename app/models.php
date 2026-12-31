<?php
/**
 * SENTRA SAGARA KLIMA CMS — Models (query layer)
 * -----------------------------------
 * Semua akses data storefront: katalog + filter facet, produk,
 * artikel, halaman, FAQ, testimoni, statistik dashboard.
 * PDO prepared statement di semua query (anti SQL injection).
 */

declare(strict_types=1);

/* ================= Katalog ================= */

/**
 * Syarat SQL "sudah waktunya tampil" untuk jadwal publikasi (Roadmap #54).
 * Kolom published_at VARCHAR ISO-8601; NULL/'' = selalu tampil (baris lama).
 * Bandingkan string dengan nilai date('c') PHP — format sama, urutan konsisten.
 * Alias opsional: pub_sql('p') → p.published_at…; pub_sql() → kolom polos
 * (untuk query tanpa alias seperti sitemap).
 */
function pub_sql(string $alias = ''): string
{
    $col = ($alias !== '' ? $alias . '.' : '') . 'published_at';
    $now = date('c');
    return "({$col} IS NULL OR {$col} = '' OR {$col} <= '{$now}')";
}

/**
 * Query katalog dengan filter + facet spesifikasi + pagination.
 * Filter: q, kategori, merek, badge, avail, tipe, ref (facet specs, #31), sort, page.
 * return: ['items'=>rows, 'total'=>int, 'pages'=>int, 'page'=>int]
 */
function catalog_query(array $f = [], int $perPage = 12): array
{
    $where  = ['p.published = 1', pub_sql('p')];
    $params = [];

    if (!empty($f['q'])) {
        $q = trim((string)$f['q']);
        $where[] = '(p.name_id LIKE ? OR p.name_en LIKE ? OR p.name_zh LIKE ? OR p.sku LIKE ? OR p.desc_id LIKE ?)';
        $like = "%{$q}%";
        array_push($params, $like, $like, $like, $like, $like);
    }
    if (!empty($f['kategori'])) {
        $where[]  = 'c.slug = ?';
        $params[] = (string)$f['kategori'];
    }
    if (!empty($f['merek'])) {
        $where[]  = 'b.slug = ?';
        $params[] = (string)$f['merek'];
    }
    if (!empty($f['badge'])) {
        $where[]  = 'p.badge = ?';
        $params[] = (string)$f['badge'];
    }
    if (!empty($f['avail']) && in_array($f['avail'], ['ready', 'preorder', 'habis'], true)) {
        /* Status ketersediaan (Roadmap #33) — fallback baris lama: NULL/'' = ready */
        $where[]  = "(COALESCE(NULLIF(p.availability, ''), 'ready') = ?)";
        $params[] = (string)$f['avail'];
    }
    /* Facet spesifikasi (Roadmap #31): nilai facet diambil dari data nyata
       (catalog_facets) sehingga pattern JSON pasti cocok; nilai dibersihkan
       dari karakter JSON agar tak bisa menyuntik pattern liar. */
    foreach ([['tipe', 'tipe'], ['ref', 'refrigerant']] as [$fk, $specKey]) {
        if (!empty($f[$fk])) {
            $val = str_replace(["\"", '\\', '%', '_'], '', mb_strtolower(mb_substr(trim((string)$f[$fk]), 0, 60)));
            if ($val !== '') {
                $where[]  = "LOWER(p.specs) LIKE ?";
                $params[] = '%"' . $specKey . '":"' . $val . '"%';
            }
        }
    }

    /* Tag produk bebas (Roadmap #38): filter ?tag= via EXISTS many-to-many.
       Nilai tag dibersihkan dari karakter liar (slug selalu normal). */
    if (!empty($f['tag'])) {
        $slug = preg_replace('~[^a-z0-9\-]~', '', mb_strtolower(mb_substr(trim((string)$f['tag']), 0, 190)));
        if ($slug !== '') {
            $where[] = "EXISTS (SELECT 1 FROM product_tags pt JOIN tags t ON t.id = pt.tag_id
                WHERE pt.product_id = p.id AND t.slug = '{$slug}')";
        }
    }

    $whereSql = implode(' AND ', $where);
    $base = 'FROM products p
        LEFT JOIN brands b ON b.id = p.brand_id
        LEFT JOIN categories c ON c.id = p.category_id
        WHERE ' . $whereSql;

    $st = db()->prepare("SELECT COUNT(*) AS n {$base}");
    $st->execute($params);
    $total = (int)($st->fetch()['n'] ?? 0);

    $pages = max(1, (int)ceil($total / $perPage));
    $page  = min(max(1, (int)($f['page'] ?? 1)), $pages);
    $off   = ($page - 1) * $perPage;

    $order = match ($f['sort'] ?? 'terbaru') {
        'terlaris'  => 'p.sold DESC, p.views DESC, p.id DESC',
        'nama'      => 'p.name_id ASC',
        default     => 'p.featured DESC, p.id DESC',
    };

    $st = db()->prepare("SELECT p.*, b.name AS brand_name, b.slug AS brand_slug, b.logo AS brand_logo,
        c.slug AS category_slug, c.name_id AS category_name_id, c.name_en AS category_name_en, c.name_zh AS category_name_zh
        {$base} ORDER BY {$order} LIMIT {$perPage} OFFSET {$off}");
    $st->execute($params);

    return [
        'items' => $st->fetchAll(),
        'total' => $total,
        'pages' => $pages,
        'page'  => $page,
    ];
}

function product_by_slug(string $slug): ?array
{
    $st = db()->prepare(
        'SELECT p.*, b.name AS brand_name, b.slug AS brand_slug, b.logo AS brand_logo, b.origin AS brand_origin,
            c.slug AS category_slug, c.name_id AS category_name_id, c.name_en AS category_name_en, c.name_zh AS category_name_zh
        FROM products p
        LEFT JOIN brands b ON b.id = p.brand_id
        LEFT JOIN categories c ON c.id = p.category_id
        WHERE p.slug = ? AND p.published = 1 AND ' . pub_sql('p') . ' LIMIT 1'
    );
    $st->execute([$slug]);
    $row = $st->fetch();
    return $row ?: null;
}

/** Slug kanonik via pencocokan tidak-pedas huruf (v1.12.0 JALAK SUREN).
 *  Tautan lama kapital (mis. dari WhatsApp: /produk/Copeland-ZR250KCE…)
 *  dulu 404 karna slug selalu lowercase — kini di-301 ke slug sebenarnya.
 *  return null bila tidak ada padanan yang tayang. */
function product_slug_by_nocase(string $slug): ?string
{
    $st = db()->prepare(
        'SELECT p.slug FROM products p WHERE LOWER(p.slug) = LOWER(?) AND p.published = 1 AND ' . pub_sql('p') . ' LIMIT 1'
    );
    $st->execute([$slug]);
    $row = $st->fetch();
    return $row ? (string)$row['slug'] : null;
}

function product_related(array $p, int $limit = 4): array
{
    $st = db()->prepare(
        'SELECT p.*, b.slug AS brand_slug, b.name AS brand_name, b.logo AS brand_logo, c.slug AS category_slug
        FROM products p LEFT JOIN brands b ON b.id = p.brand_id LEFT JOIN categories c ON c.id = p.category_id
        WHERE p.published = 1 AND p.id != ? AND (p.category_id = ? OR p.brand_id = ?) AND ' . pub_sql('p') . '
        ORDER BY p.featured DESC, p.sold DESC LIMIT ' . $limit
    );
    $st->execute([(int)$p['id'], $p['category_id'], $p['brand_id']]);
    return $st->fetchAll();
}

/**
 * Nilai facet spesifikasi katalog (Roadmap #31) — dari data nyata kolom specs
 * JSON. Kunci yang difacetkan: tipe & refrigerant (paling konsisten di seed).
 * Cache 60 menit via tabel settings agar siap 20.000+ SKU.
 * return: ['tipe' => [nilai => jumlah], 'refrigerant' => [nilai => jumlah]]
 */
function catalog_facets(): array
{
    $key = 'facets_v1';
    $hit = cache_get($key);
    if (is_array($hit)) {
        return $hit;
    }
    $out = ['tipe' => [], 'refrigerant' => []];
    try {
        $rows = db()->query('SELECT specs FROM products WHERE published = 1 AND ' . pub_sql('p'))->fetchAll();
        foreach ($rows as $r) {
            $sp = json_decode((string)$r['specs'], true);
            if (!is_array($sp)) {
                continue;
            }
            foreach (['tipe', 'refrigerant'] as $k) {
                $v = trim((string)($sp[$k] ?? ''));
                if ($v !== '') {
                    $out[$k][$v] = ($out[$k][$v] ?? 0) + 1;
                }
            }
        }
        foreach ($out as $k => $vals) {
            asort($out[$k]);
            $out[$k] = array_reverse($out[$k], true);
            $out[$k] = array_slice($out[$k], 0, 24, true); /* maks 24 nilai per facet */
        }
    } catch (Throwable) {
    }
    cache_set($key, $out, 3600);
    return $out;
}

function bump_views(string $table, int $id): void
{
    try {
        db()->prepare("UPDATE {$table} SET views = views + 1 WHERE id = ?")->execute([$id]);
    } catch (Throwable) {
    }
}

/* ================= Home ================= */

function home_featured(int $limit = 8): array
{
    return db()->query(
        "SELECT p.*, b.slug AS brand_slug, b.name AS brand_name, b.logo AS brand_logo, c.slug AS category_slug
        FROM products p LEFT JOIN brands b ON b.id = p.brand_id LEFT JOIN categories c ON c.id = p.category_id
        WHERE p.published = 1 AND p.featured = 1 AND " . pub_sql('p') . " ORDER BY p.featured DESC, p.id ASC LIMIT {$limit}"
    )->fetchAll();
}

function home_newest(int $limit = 8): array
{
    return db()->query(
        "SELECT p.*, b.slug AS brand_slug, b.name AS brand_name, b.logo AS brand_logo, c.slug AS category_slug
        FROM products p LEFT JOIN brands b ON b.id = p.brand_id LEFT JOIN categories c ON c.id = p.category_id
        WHERE p.published = 1 AND " . pub_sql('p') . " ORDER BY p.id DESC LIMIT {$limit}"
    )->fetchAll();
}

function home_bestsellers(int $limit = 4): array
{
    return db()->query(
        "SELECT p.*, b.slug AS brand_slug, b.name AS brand_name, b.logo AS brand_logo, c.slug AS category_slug
        FROM products p LEFT JOIN brands b ON b.id = p.brand_id LEFT JOIN categories c ON c.id = p.category_id
        WHERE p.published = 1 AND " . pub_sql('p') . " ORDER BY p.sold DESC, p.rating DESC LIMIT {$limit}"
    )->fetchAll();
}

function home_deals(int $limit = 4): array
{
    return db()->query(
        "SELECT p.*, b.slug AS brand_slug, b.name AS brand_name, b.logo AS brand_logo, c.slug AS category_slug
        FROM products p LEFT JOIN brands b ON b.id = p.brand_id LEFT JOIN categories c ON c.id = p.category_id
        WHERE p.published = 1 AND p.compare_at > p.price AND p.price > 0
        ORDER BY (p.compare_at - p.price) DESC LIMIT {$limit}"
    )->fetchAll();
}

function all_categories(): array
{
    return db()->query(
        "SELECT c.*, (SELECT COUNT(*) FROM products p WHERE p.category_id = c.id AND p.published = 1) AS product_count
        FROM categories c ORDER BY c.sort ASC"
    )->fetchAll();
}

function all_brands(): array
{
    return db()->query(
        "SELECT b.*, (SELECT COUNT(*) FROM products p WHERE p.brand_id = b.id AND p.published = 1) AS product_count
        FROM brands b ORDER BY b.sort ASC"
    )->fetchAll();
}

function category_by_slug(string $slug): ?array
{
    $st = db()->prepare('SELECT * FROM categories WHERE slug = ? LIMIT 1');
    $st->execute([$slug]);
    $row = $st->fetch();
    return $row ?: null;
}

function brand_by_slug(string $slug): ?array
{
    $st = db()->prepare('SELECT * FROM brands WHERE slug = ? LIMIT 1');
    $st->execute([$slug]);
    $row = $st->fetch();
    return $row ?: null;
}

/* ================= Artikel & halaman ================= */

function articles_list(int $page = 1, int $perPage = 9, ?string $tag = null, string $cat = ''): array
{
    $where  = ['published = 1', "(published_at IS NULL OR published_at = '' OR published_at <= '" . date('c') . "')"];
    $params = [];
    if ($tag) {
        $where[] = 'tags LIKE ?';
        $params[] = "%{$tag}%";
    }
    if ($cat !== '') {
        $where[] = 'cat = ?';
        $params[] = $cat;
    }
    $whereSql = implode(' AND ', $where);
    $st = db()->prepare("SELECT COUNT(*) AS n FROM articles WHERE {$whereSql}");
    $st->execute($params);
    $total = (int)($st->fetch()['n'] ?? 0);
    $pages = max(1, (int)ceil($total / $perPage));
    $page  = min(max(1, $page), $pages);
    $off   = ($page - 1) * $perPage;

    $st = db()->prepare("SELECT * FROM articles WHERE {$whereSql} ORDER BY published_at DESC LIMIT {$perPage} OFFSET {$off}");
    $st->execute($params);
    return [
        'items' => $st->fetchAll(),
        'total' => $total,
        'pages' => $pages,
        'page'  => $page,
    ];
}

function article_by_slug(string $slug): ?array
{
    $st = db()->prepare("SELECT * FROM articles WHERE slug = ? AND published = 1
        AND (published_at IS NULL OR published_at = '' OR published_at <= '" . date('c') . "') LIMIT 1");
    $st->execute([$slug]);
    $row = $st->fetch();
    return $row ?: null;
}

function article_related(array $a, int $limit = 3): array
{
    $st = db()->prepare("SELECT * FROM articles WHERE published = 1 AND id != ?
        AND (published_at IS NULL OR published_at = '' OR published_at <= '" . date('c') . "')
        ORDER BY published_at DESC LIMIT " . $limit);
    $st->execute([$a['id']]);
    return $st->fetchAll();
}

/** Kategori artikel yang benar-benar terpakai (Roadmap #53) — label => jumlah */
function article_cats(): array
{
    try {
        $rows = db()->query("SELECT cat, COUNT(*) n FROM articles
            WHERE published = 1 AND cat != '' AND (published_at IS NULL OR published_at = '' OR published_at <= '" . date('c') . "')
            GROUP BY cat ORDER BY n DESC LIMIT 10")->fetchAll();
        $out = [];
        foreach ($rows as $r) {
            $out[$r['cat']] = (int)$r['n'];
        }
        return $out;
    } catch (Throwable) {
        return [];
    }
}

function article_tags(): array
{
    $rows = db()->query('SELECT tags FROM articles WHERE published = 1 AND tags != ""')->fetchAll();
    $out  = [];
    foreach ($rows as $r) {
        foreach (explode(',', (string)$r['tags']) as $tg) {
            $tg = trim($tg);
            if ($tg !== '') {
                $out[$tg] = ($out[$tg] ?? 0) + 1;
            }
        }
    }
    arsort($out);
    return array_slice($out, 0, 12, true);
}

function page_by_slug(string $slug): ?array
{
    $st = db()->prepare('SELECT * FROM pages WHERE slug = ? AND published = 1 LIMIT 1');
    $st->execute([$slug]);
    $row = $st->fetch();
    return $row ?: null;
}

function nav_pages(): array
{
    return db()->query('SELECT slug, title_id, title_en, title_zh, sort FROM pages WHERE published = 1 AND in_nav = 1 ORDER BY sort ASC')->fetchAll();
}

/* ================= FAQ & testimoni ================= */

function all_faqs(): array
{
    return db()->query('SELECT * FROM faqs ORDER BY sort ASC')->fetchAll();
}

function approved_testimonials(int $limit = 9): array
{
    return db()->query('SELECT * FROM testimonials WHERE approved = 1 ORDER BY rating DESC, id DESC LIMIT ' . $limit)->fetchAll();
}

/* ================= Katalog side data ================= */

function catalog_counts(): array
{
    $r = db()->query('SELECT COUNT(*) AS n FROM products WHERE published = 1')->fetch();
    $b = db()->query('SELECT COUNT(*) AS n FROM brands')->fetch();
    $c = db()->query('SELECT COUNT(*) AS n FROM categories')->fetch();
    $a = db()->query('SELECT COUNT(*) AS n FROM articles WHERE published = 1')->fetch();
    return [
        'products'   => (int)$r['n'],
        'brands'     => (int)$b['n'],
        'categories' => (int)$c['n'],
        'articles'   => (int)$a['n'],
    ];
}

/* ================= Redirect manager ================= */

function redirect_lookup(string $path): ?array
{
    $st = db()->prepare('SELECT * FROM redirects WHERE from_path = ? AND active = 1 LIMIT 1');
    $st->execute([$path]);
    $row = $st->fetch();
    return $row ?: null;
}

/* ================= Admin dashboard ================= */

function admin_stats(): array
{
    $q = fn(string $sql) => db()->query($sql)->fetch();
    return [
        'products'    => (int)($q('SELECT COUNT(*) AS n FROM products')['n'] ?? 0),
        'published'   => (int)($q('SELECT COUNT(*) AS n FROM products WHERE published = 1')['n'] ?? 0),
        'articles'    => (int)($q('SELECT COUNT(*) AS n FROM articles')['n'] ?? 0),
        'pages'       => (int)($q('SELECT COUNT(*) AS n FROM pages')['n'] ?? 0),
        'messages'    => (int)($q('SELECT COUNT(*) AS n FROM contact_messages')['n'] ?? 0),
        'unread'      => (int)($q('SELECT COUNT(*) AS n FROM contact_messages WHERE is_read = 0')['n'] ?? 0),
        'brands'      => (int)($q('SELECT COUNT(*) AS n FROM brands')['n'] ?? 0),
        'categories'  => (int)($q('SELECT COUNT(*) AS n FROM categories')['n'] ?? 0),
        'total_views' => (int)($q('SELECT COALESCE(SUM(views),0) AS n FROM products')['n'] ?? 0),
        'top_products'=> db()->query('SELECT id, name_id, views, sold FROM products ORDER BY views DESC LIMIT 5')->fetchAll(),
        'recent_msgs' => db()->query('SELECT id, name, subject, is_read, created_at FROM contact_messages ORDER BY id DESC LIMIT 5')->fetchAll(),
    ];
}

/* ================= Autocomplete pencarian (Roadmap #48) ================= */

/** Saran pencarian untuk /api/search: 8 produk + 3 kategori */
function search_suggest(string $q): array
{
    $q = trim($q);
    if (mb_strlen($q) < 2) {
        return ['products' => [], 'categories' => []];
    }
    $like = '%' . $q . '%';
    $st = db()->prepare("SELECT p.sku, p.slug, p.images, p.name_id, p.name_en, p.name_zh, b.name AS brand_name
        FROM products p LEFT JOIN brands b ON b.id = p.brand_id
        WHERE p.published = 1 AND " . pub_sql('p') . " AND (p.name_id LIKE ? OR p.name_en LIKE ? OR p.name_zh LIKE ? OR p.sku LIKE ?)
        ORDER BY p.featured DESC, p.sold DESC, p.id DESC LIMIT 8");
    $st->execute([$like, $like, $like, $like]);
    $products = $st->fetchAll();

    $st = db()->prepare("SELECT slug, name_id, name_en, name_zh FROM categories
        WHERE name_id LIKE ? OR name_en LIKE ? OR name_zh LIKE ? ORDER BY sort ASC LIMIT 3");
    $st->execute([$like, $like, $like]);
    $cats = $st->fetchAll();

    return ['products' => $products, 'categories' => $cats];
}

/* ================= Pageview agregat harian (Roadmap #64) ================= */

/**
 * Hitung 1 pageview per path per hari (tanpa PII). kind: 'page' | '404'.
 * Ringan: 1 upsert per request; UA internal (smoke test/validator) dilewati.
 * Guard static per kind: satu request maksimal 1 hit 'page' + 1 hit '404'.
 * Saat halaman ternyata 404, hit 'page' yang tercatat lebih awal (hook pre-router)
 * dikompensasi (dihapus) agar pageview tidak terpolusi URL mati.
 */
function view_stats_hit(string $path, string $kind = 'page'): void
{
    static $hit = [];
    if (!empty($hit[$kind])) {
        return;
    }
    $hit[$kind] = true;
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
        return;
    }
    $ua = $_SERVER['HTTP_USER_AGENT'] ?? '';
    if ($ua === '' || str_contains($ua, 'SENTRA SAGARA KLIMA-CMS/')) {
        return;
    }
    $path = '/' . trim(parse_url($path, PHP_URL_PATH) ?: '/', '/');
    $path = mb_substr($path, 0, 190) ?: '/';
    try {
        $d = date('Y-m-d');
        if ($kind === '404') {
            /* kompensasi: jangan hitung URL mati sebagai pageview */
            db()->prepare("DELETE FROM view_stats WHERE d = ? AND path = ? AND kind = 'page'")
                ->execute([$d, $path]);
        }
        if (db_driver() === 'mysql') {
            db()->prepare('INSERT INTO view_stats (d, path, kind, hits) VALUES (?,?,?,1)
                ON DUPLICATE KEY UPDATE hits = hits + 1')
                ->execute([$d, $path, $kind]);
        } else {
            db()->prepare('INSERT INTO view_stats (d, path, kind, hits) VALUES (?,?,?,1)
                ON CONFLICT(d, path, kind) DO UPDATE SET hits = hits + 1')
                ->execute([$d, $path, $kind]);
        }
    } catch (Throwable) {
    }
}

/* ============ Sistem Pengunjung first-party (v1.17.0 KUNTUL EMAS) ============
   Telemetri pengunjung TANPA PII: tidak ada IP yang disimpan, tidak ada UA
   mentah (hanya kelas perangkat + keluarga browser), tanpa identitas apa pun.
   Cookie vid pseudonim acak di-hash dengan salt harian → sid tidak bisa
   dipakai menautkan kunjungan lintas hari (privacy by design). Bot dipisah
   ke is_bot=1. Header Do Not Track dihormati: kunjungan tidak direkam. */

function visit_is_bot(string $ua): bool
{
    if ($ua === '') {
        return true;
    }
    return (bool)preg_match(
        '~bot|crawl|spider|slurp|curl|wget|python-requests|httpclient|monitor|uptime'
        . '|facebookexternalhit|preview|headless|phantom|lighthouse|pagespeed'
        . '|semrush|ahrefs|mj12|dotbot|petalbot|bytespider|yandex|bingpreview~i',
        $ua
    );
}

/** Kelas perangkat: m = mobile, t = tablet, d = desktop */
function visit_device(string $ua): string
{
    if (preg_match('~iPad|Tablet|Silk|Kindle~i', $ua)) {
        return 't';
    }
    if (preg_match('~Mobi|iPhone|Windows Phone~i', $ua)) {
        return 'm';
    }
    return 'd';
}

/** Keluarga browser — cukup utk agregat, UA mentah tidak disimpan */
function visit_browser(string $ua): string
{
    foreach ([
        'Edge'    => '~Edg(e|A|iOS)?/~',
        'Opera'   => '~OPR/|Opera~',
        'Samsung' => '~SamsungBrowser~',
        'Firefox' => '~Firefox|FxiOS~',
        'Chrome'  => '~CriOS|Chrome~',
        'Safari'  => '~Safari~',
        'curl'    => '~^curl/~',
        'Wget'    => '~^Wget/~',
    ] as $br => $re) {
        if (preg_match($re, $ua)) {
            return $br;
        }
    }
    return 'Other';
}

/** Rekam kunjungan baris mentah. Dipanggil dari front controller (GET publik). */
function visit_record(string $path, string $lang): void
{
    static $done = false;
    if ($done) {
        return;
    }
    $done = true;
    try {
        if (setting('visits_enabled') !== '1') {
            return;
        }
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
            return;
        }
        /* Hormati Do Not Track — pengunjung yang meminta tidak dilacak */
        if (($_SERVER['HTTP_DNT'] ?? '') === '1') {
            return;
        }
        $ua = $_SERVER['HTTP_USER_AGENT'] ?? '';
        if ($ua === '' || str_contains($ua, 'SENTRA SAGARA KLIMA-CMS/')) {
            return;
        }
        $path = '/' . trim(parse_url($path, PHP_URL_PATH) ?: '/', '/');
        /* Aset, API, feed & file teknis bukan "pengunjung halaman" */
        if (preg_match('~^/(assets|api|admin|data)(/|$)~', $path)
            || preg_match('~^/(status\.json|robots\.txt|favicon|install\.php|sw\.js|manifest)~', $path)
            || preg_match('~^/(sitemap|feed\.xml|llms\.txt)~', $path)) {
            return;
        }
        /* vid pseudonim: acak 32 hex, tanpa kaitan identitas; sid = hash harian */
        $vid = (string)($_COOKIE['sagara_vid'] ?? '');
        if (!preg_match('~^[a-f0-9]{32}$~', $vid)) {
            $vid = bin2hex(random_bytes(16));
            setcookie('sagara_vid', $vid, [
                'expires'  => time() + 31536000,
                'path'     => '/',
                'httponly' => true,
                'samesite' => 'Lax',
                'secure'   => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
            ]);
        }
        $sid = md5($vid . '|' . date('Ymd') . '|' . SSK_ROOT);
        /* Referrer: host eksternal + path saja; query string dibuang (bisa
           berisi token). Referrer internal → dianggap navigasi langsung. */
        $refHost = '';
        $refPath = '';
        $ref = (string)($_SERVER['HTTP_REFERER'] ?? '');
        if ($ref !== '' && ($rp = parse_url($ref)) && !empty($rp['host'])) {
            $self = strtolower((string)parse_url(base_url(), PHP_URL_HOST));
            $rh = strtolower((string)$rp['host']);
            if ($self === '' || ($rh !== $self && !str_ends_with($rh, '.' . $self))) {
                $refHost = mb_substr($rh, 0, 120);
                $refPath = mb_substr('/' . ltrim((string)($rp['path'] ?? ''), '/'), 0, 190);
            }
        }
        db()->prepare('INSERT INTO visits (d, ts, sid, path, ref_host, ref_path, dev, br, lang, is_bot, created_at)
            VALUES (?,?,?,?,?,?,?,?,?,?,?)')
            ->execute([
                date('Y-m-d'), time(), $sid, mb_substr($path, 0, 190) ?: '/',
                $refHost, $refPath, visit_device($ua), visit_browser($ua),
                mb_substr($lang, 0, 5), visit_is_bot($ua) ? 1 : 0, date('c'),
            ]);
    } catch (Throwable) {
        /* Analitik tidak boleh pernah membuat halaman gagal */
    }
}

/** Seri harian utk grafik & CSV: pageview manusia, unik, bot per tanggal */
function visits_series(int $days = 30): array
{
    $start = date('Y-m-d', time() - ($days - 1) * 86400);
    $map = [];
    for ($i = $days - 1; $i >= 0; $i--) {
        $map[date('Y-m-d', time() - $i * 86400)] = ['d' => date('Y-m-d', time() - $i * 86400), 'pv' => 0, 'u' => 0, 'bot' => 0];
    }
    try {
        $st = db()->prepare('SELECT d, COUNT(*) pv, COUNT(DISTINCT sid) u,
            SUM(CASE WHEN is_bot = 1 THEN 1 ELSE 0 END) bot
            FROM visits WHERE d >= ? GROUP BY d');
        $st->execute([$start]);
        foreach ($st->fetchAll() as $r) {
            if (isset($map[$r['d']])) {
                $map[$r['d']] = ['d' => $r['d'], 'pv' => (int)$r['pv'], 'u' => (int)$r['u'], 'bot' => (int)$r['bot']];
            }
        }
    } catch (Throwable) {
    }
    return array_values($map);
}

/** Statistik lengkap utk modul admin Pengunjung */
function visits_summary(int $days = 7): array
{
    $start = date('Y-m-d', time() - ($days - 1) * 86400);
    $today = date('Y-m-d');
    $out = ['days' => $days, 'series' => visits_series($days),
        'pv' => 0, 'uniq' => 0, 'bots' => 0,
        'todayPv' => 0, 'todayUniq' => 0, 'todayBot' => 0, 'online' => 0,
        'topPaths' => [], 'topRefs' => [], 'devs' => [], 'brs' => [], 'langs' => [], 'hours' => [], 'live' => []];
    try {
        $q = function (string $sql, array $p = []): array {
            $st = db()->prepare($sql);
            $st->execute($p);
            return $st->fetchAll();
        };
        $row = $q('SELECT COUNT(*) pv, COUNT(DISTINCT sid) uniq,
            SUM(CASE WHEN is_bot = 1 THEN 1 ELSE 0 END) bots FROM visits WHERE d >= ?', [$start]);
        $out['pv'] = (int)($row[0]['pv'] ?? 0);
        $out['uniq'] = (int)($row[0]['uniq'] ?? 0);
        $out['bots'] = (int)($row[0]['bots'] ?? 0);
        $row = $q('SELECT COUNT(*) pv, COUNT(DISTINCT sid) uniq,
            SUM(CASE WHEN is_bot = 1 THEN 1 ELSE 0 END) bots FROM visits WHERE d = ?', [$today]);
        $out['todayPv'] = (int)($row[0]['pv'] ?? 0);
        $out['todayUniq'] = (int)($row[0]['uniq'] ?? 0);
        $out['todayBot'] = (int)($row[0]['bots'] ?? 0);
        $row = $q('SELECT COUNT(DISTINCT sid) n FROM visits WHERE ts > ? AND is_bot = 0', [time() - 300]);
        $out['online'] = (int)($row[0]['n'] ?? 0);
        $out['topPaths'] = $q('SELECT path, COUNT(*) n, COUNT(DISTINCT sid) u FROM visits
            WHERE d >= ? AND is_bot = 0 GROUP BY path ORDER BY n DESC LIMIT 10', [$start]);
        $out['topRefs'] = $q("SELECT ref_host, COUNT(*) n FROM visits
            WHERE d >= ? AND is_bot = 0 AND ref_host != '' GROUP BY ref_host ORDER BY n DESC LIMIT 10", [$start]);
        $out['devs'] = $q('SELECT dev, COUNT(*) n FROM visits WHERE d >= ? AND is_bot = 0 GROUP BY dev ORDER BY n DESC', [$start]);
        $out['brs'] = $q('SELECT br, COUNT(*) n FROM visits WHERE d >= ? AND is_bot = 0 GROUP BY br ORDER BY n DESC LIMIT 8', [$start]);
        $out['langs'] = $q('SELECT lang, COUNT(*) n FROM visits WHERE d >= ? AND is_bot = 0 GROUP BY lang ORDER BY n DESC', [$start]);
        $hx = db_driver() === 'mysql' ? "FROM_UNIXTIME(ts, '%H')" : "strftime('%H', ts, 'unixepoch')";
        $out['hours'] = $q("SELECT {$hx} h, COUNT(*) n FROM visits WHERE d >= ? AND is_bot = 0 GROUP BY h ORDER BY h", [$start]);
        $out['live'] = $q('SELECT path, dev, br, lang, ts, ref_host FROM visits
            WHERE ts > ? AND is_bot = 0 ORDER BY ts DESC LIMIT 12', [time() - 300]);
    } catch (Throwable) {
    }
    return $out;
}

/** Widget dashboard: pengunjung hari ini (unik + pageview + bot) + online */
function visits_today_stats(): array
{
    $out = ['pv' => 0, 'uniq' => 0, 'bots' => 0, 'online' => 0];
    try {
        $st = db()->prepare('SELECT COUNT(*) pv, COUNT(DISTINCT sid) uniq,
            SUM(CASE WHEN is_bot = 1 THEN 1 ELSE 0 END) bots FROM visits WHERE d = ?');
        $st->execute([date('Y-m-d')]);
        $r = $st->fetch() ?: [];
        $out['pv'] = (int)($r['pv'] ?? 0);
        $out['uniq'] = (int)($r['uniq'] ?? 0);
        $out['bots'] = (int)($r['bots'] ?? 0);
        $st = db()->prepare('SELECT COUNT(DISTINCT sid) n FROM visits WHERE ts > ? AND is_bot = 0');
        $st->execute([time() - 300]);
        $out['online'] = (int)($st->fetch()['n'] ?? 0);
    } catch (Throwable) {
    }
    return $out;
}

/** Data endpoint live (dipakai /api/kunjungan/live + badge footer) */
function visits_live_stats(): array
{
    $out = ['online' => 0, 'today' => 0, 'pv' => 0];
    try {
        $st = db()->prepare('SELECT COUNT(DISTINCT sid) n FROM visits WHERE ts > ? AND is_bot = 0');
        $st->execute([time() - 300]);
        $out['online'] = (int)($st->fetch()['n'] ?? 0);
        $st = db()->prepare('SELECT COUNT(DISTINCT sid) u, COUNT(*) pv FROM visits WHERE d = ? AND is_bot = 0');
        $st->execute([date('Y-m-d')]);
        $r = $st->fetch() ?: [];
        $out['today'] = (int)($r['u'] ?? 0);
        $out['pv'] = (int)($r['pv'] ?? 0);
    } catch (Throwable) {
    }
    return $out;
}

/** Hapus data lebih tua dari $keepDays hari (retensi bawaan 180 hari) */
function visits_prune(int $keepDays = 180): int
{
    try {
        $cut = date('Y-m-d', time() - $keepDays * 86400);
        $st = db()->prepare('DELETE FROM visits WHERE d < ?');
        $st->execute([$cut]);
        return $st->rowCount();
    } catch (Throwable) {
        return 0;
    }
}

/* ================= FAQ per kategori (Roadmap #60) ================= */

/** FAQ untuk landing kategori: FAQ terikat kategori itu + FAQ global */
function faqs_for_category(int $categoryId): array
{
    try {
        $st = db()->prepare('SELECT * FROM faqs WHERE category_id IS NULL OR category_id = ? ORDER BY sort ASC, id ASC');
        $st->execute([$categoryId]);
        return $st->fetchAll();
    } catch (Throwable) {
        return [];
    }
}

/* ================= Analitik admin (Roadmap #61 #65 #66) ================= */

/** Tren 30 hari: pageview, 404 (view_stats) + pesan (contact_messages) per tanggal */
function admin_trend_30(): array
{
    $start = date('Y-m-d', time() - 29 * 86400);
    $days  = [];
    for ($i = 29; $i >= 0; $i--) {
        $days[date('Y-m-d', time() - $i * 86400)] = ['pv' => 0, 'e404' => 0, 'msg' => 0];
    }
    try {
        $st = db()->prepare("SELECT d, kind, SUM(hits) n FROM view_stats WHERE d >= ? GROUP BY d, kind");
        $st->execute([$start]);
        foreach ($st->fetchAll() as $r) {
            if (isset($days[$r['d']])) {
                $days[$r['d']][$r['kind'] === '404' ? 'e404' : 'pv'] = (int)$r['n'];
            }
        }
        $st = db()->prepare("SELECT substr(created_at,1,10) d, COUNT(*) n FROM contact_messages
            WHERE substr(created_at,1,10) >= ? GROUP BY d");
        $st->execute([$start]);
        foreach ($st->fetchAll() as $r) {
            if (isset($days[$r['d']])) {
                $days[$r['d']]['msg'] = (int)$r['n'];
            }
        }
    } catch (Throwable) {
    }
    return $days;
}

/** Konten terpopuler 7 hari dari view_stats (Roadmap #65) — tanpa path internal */
function admin_top_content(int $days = 7): array
{
    $start = date('Y-m-d', time() - ($days - 1) * 86400);
    try {
        $st = db()->prepare("SELECT path, SUM(hits) n FROM view_stats
            WHERE d >= ? AND kind = 'page' AND path NOT IN ('/status.json','/robots.txt','/feed.xml','/llms.txt','/sitemap.xml','/sitemap-index.xml','/sitemap-gambar.xml')
            AND path NOT LIKE '/sitemap-produk-%'
            GROUP BY path ORDER BY n DESC LIMIT 10");
        $st->execute([$start]);
        return $st->fetchAll();
    } catch (Throwable) {
        return [];
    }
}

/** Funnel internal 7 hari: katalog → detail produk → kontak (Roadmap #66) */
function admin_funnel_7(): array
{
    $start = date('Y-m-d', time() - 6 * 86400);
    $sum = function (string $like, string $notLike = '') use ($start): int {
        try {
            $sql = "SELECT COALESCE(SUM(hits),0) n FROM view_stats WHERE d >= ? AND kind = 'page' AND path LIKE ?";
            $p = [$start, $like];
            if ($notLike !== '') {
                $sql .= ' AND path NOT LIKE ?';
                $p[] = $notLike;
            }
            $st = db()->prepare($sql);
            $st->execute($p);
            return (int)($st->fetch()['n'] ?? 0);
        } catch (Throwable) {
            return 0;
        }
    };
    return [
        'katalog' => $sum('/produk', '/produk/%'),
        'produk'  => $sum('/produk/%'),
        'kontak'  => $sum('/kontak%'),
    ];
}

/* ================= Audit log viewer (Roadmap #6) ================= */

/** Daftar audit_log dengan filter sederhana + pagination */
function admin_audit_list(int $page = 1, int $perPage = 25, array $f = []): array
{
    $where  = ['1=1'];
    $params = [];
    if (!empty($f['q'])) {
        $where[] = '(user_name LIKE ? OR detail LIKE ?)';
        $like = '%' . $f['q'] . '%';
        array_push($params, $like, $like);
    }
    if (!empty($f['aksi'])) {
        $where[]  = 'action = ?';
        $params[] = (string)$f['aksi'];
    }
    if (!empty($f['entitas'])) {
        $where[]  = 'entity = ?';
        $params[] = (string)$f['entitas'];
    }
    if (!empty($f['dari'])) {
        $where[]  = 'substr(created_at,1,10) >= ?';
        $params[] = (string)$f['dari'];
    }
    if (!empty($f['sampai'])) {
        $where[]  = 'substr(created_at,1,10) <= ?';
        $params[] = (string)$f['sampai'];
    }
    $whereSql = implode(' AND ', $where);
    $total = 0;
    try {
        $st = db()->prepare("SELECT COUNT(*) n FROM audit_log WHERE {$whereSql}");
        $st->execute($params);
        $total = (int)($st->fetch()['n'] ?? 0);
    } catch (Throwable) {
    }
    $pages = max(1, (int)ceil($total / $perPage));
    $page  = min(max(1, $page), $pages);
    $items = [];
    try {
        $st = db()->prepare("SELECT * FROM audit_log WHERE {$whereSql} ORDER BY id DESC LIMIT {$perPage} OFFSET " . (($page - 1) * $perPage));
        $st->execute($params);
        $items = $st->fetchAll();
    } catch (Throwable) {
    }
    return ['items' => $items, 'total' => $total, 'pages' => $pages, 'page' => $page];
}

/* ================= API publik read-only (Roadmap #89) ================= */

/** Posisi query-API sederhana: DTO produk aman-publik (TANPA harga internal). */
function api_product_dto(array $p): array
{
    return [
        'slug'         => (string)$p['slug'],
        'sku'          => (string)($p['sku'] ?? ''),
        'name'         => tf($p, 'name'),
        'name_id'      => (string)($p['name_id'] ?? ''),
        'name_en'      => (string)($p['name_en'] ?? ''),
        'name_zh'      => (string)($p['name_zh'] ?? ''),
        'short'        => excerpt_of(tf($p, 'short'), 200),
        'brand'        => (string)($p['brand_name'] ?? ''),
        'category'     => (string)($p['category_slug'] ?? ''),
        'category_name'=> tf(['name_id' => $p['category_name_id'] ?? '', 'name_en' => $p['category_name_en'] ?? '', 'name_zh' => $p['category_name_zh'] ?? ''], 'name'),
        'availability' => (string)($p['availability'] ?? 'ready') ?: 'ready',
        'image'        => image_url(product_first_image($p['images'] ?? null)),
        'url'          => base_url() . u('/produk/' . $p['slug']),
        'specs'        => product_specs($p),
        'updated_at'   => (string)($p['updated_at'] ?? ''),
    ];
}

/** Daftar produk utk API v1 — filter sama dengan katalog, max 100 halaman. */
function api_products_list(array $f = [], int $page = 1, int $per = 24): array
{
    $per = max(1, min(100, $per));
    $res = catalog_query($f, $per);
    $items = array_map('api_product_dto', $res['items']);
    return [
        'meta' => [
            'total' => $res['total'], 'page' => $res['page'],
            'pages' => $res['pages'], 'per' => $per,
        ],
        'items' => $items,
    ];
}

/** Detail 1 produk utk API v1 — termasuk fitur + kompatibilitas. */
function api_product_detail(string $slug): ?array
{
    $p = product_by_slug($slug);
    if (!$p) {
        return null;
    }
    $dto            = api_product_dto($p);
    $dto['desc']    = excerpt_of(tf($p, 'desc'), 2000);
    $dto['features'] = product_features($p);
    $dto['compatible'] = json_decode((string)($p['compatible'] ?? ''), true) ?: [];
    $dto['images']  = json_decode((string)($p['images'] ?? ''), true) ?: [];
    $dto['warranty'] = (string)($p['warranty'] ?? '');
    return $dto;
}

/**
 * Rate limit API publik (Roadmap #89): 60 req/menit per IP.
 * true = masih ada jatah (dan 1 jatah terpakai); false = melewati batas.
 * Slot menit date('YmdHi') + upsert; slot lama (>5 menit) dibersihkan sesekali.
 */
function api_rate_check(): bool
{
    try {
        $ip   = mb_substr((string)($_SERVER['REMOTE_ADDR'] ?? '-'), 0, 60) ?: '-';
        $slot = date('YmdHi');
        $limit = max(10, (int)(cfg()['api_rate_per_minute'] ?? 60));
        /* Bersihkan slot lama — 1/20 kemungkinan agar murah */
        if (random_int(1, 20) === 1) {
            db()->exec("DELETE FROM api_rate WHERE slot < '" . date('YmdHi', time() - 300) . "'");
        }
        if (db_driver() === 'mysql') {
            $st = db()->prepare('INSERT INTO api_rate (ip, slot, hits) VALUES (?,?,1)
                ON DUPLICATE KEY UPDATE hits = hits + 1');
            $st->execute([$ip, $slot]);
            $st = db()->prepare('SELECT hits FROM api_rate WHERE ip = ? AND slot = ?');
            $st->execute([$ip, $slot]);
        } else {
            $st = db()->prepare('INSERT INTO api_rate (ip, slot, hits) VALUES (?,?,1)
                ON CONFLICT(ip, slot) DO UPDATE SET hits = hits + 1');
            $st->execute([$ip, $slot]);
            $st = db()->prepare('SELECT hits FROM api_rate WHERE ip = ? AND slot = ?');
            $st->execute([$ip, $slot]);
        }
        return (int)($st->fetch()['hits'] ?? 0) <= $limit;
    } catch (Throwable) {
        return true; /* rate table gagal → jangan blokir API */
    }
}

/** Sisa jatah rate saat ini utk header X-RateLimit-Remaining */
function api_rate_remaining(): int
{
    try {
        $st = db()->prepare('SELECT hits FROM api_rate WHERE ip = ? AND slot = ?');
        $st->execute([mb_substr((string)($_SERVER['REMOTE_ADDR'] ?? '-'), 0, 60) ?: '-', date('YmdHi')]);
        $limit = max(10, (int)(cfg()['api_rate_per_minute'] ?? 60));
        return max(0, $limit - (int)($st->fetch()['hits'] ?? 0));
    } catch (Throwable) {
        return 0;
    }
}

/** Cek kunci API opsional (setting api_key) — header X-API-Key atau ?key= */
function api_key_ok(): bool
{
    $key = trim((string)setting('api_key'));
    if ($key === '') {
        return true; /* kunci kosong = API terbuka */
    }
    $given = (string)($_SERVER['HTTP_X_API_KEY'] ?? ($_GET['key'] ?? ''));
    return $given !== '' && hash_equals($key, $given);
}

/* ================= Tag produk bebas (Roadmap #38) ================= */

/**
 * Sinkronisasi tag satu produk dari input CSV (dipisah koma).
 * Tag baru dibuat otomatis (slug dari nama); relasi lama diganti total.
 */
function tags_sync(int $productId, string $csv): void
{
    $names = [];
    foreach (explode(',', $csv) as $tg) {
        $tg = trim(mb_substr($tg, 0, 190));
        if ($tg !== '') {
            $names[$tg] = true;
        }
    }
    if (count($names) > 20) {
        $names = array_slice($names, 0, 20, true); /* maks 20 tag per produk */
    }
    try {
        $pdo = db();
        $pdo->prepare('DELETE FROM product_tags WHERE product_id = ?')->execute([$productId]);
        $stSel = $pdo->prepare('SELECT id FROM tags WHERE slug = ? LIMIT 1');
        $stIns = $pdo->prepare('INSERT INTO tags (slug, name) VALUES (?,?)');
        $stRel = $pdo->prepare('INSERT INTO product_tags (product_id, tag_id) VALUES (?,?)');
        foreach (array_keys($names) as $nm) {
            $sl = slugify($nm);
            if ($sl === '') {
                continue;
            }
            $stSel->execute([$sl]);
            $tid = $stSel->fetch()['id'] ?? null;
            if (!$tid) {
                $stIns->execute([$sl, $nm]);
                $tid = (int)$pdo->lastInsertId();
            }
            try {
                $stRel->execute([$productId, (int)$tid]);
            } catch (Throwable) {
            }
        }
        /* Invalidasi cache kluster tag + sitemap agar /tag/ langsung terdaftar */
        cache_clear('tags_cloud');
    } catch (Throwable) {
    }
}

/** Tag milik 1 produk (untuk chip di detail produk & form admin) */
function product_tags_of(int $productId): array
{
    try {
        $st = db()->prepare('SELECT t.name, t.slug FROM product_tags pt
            JOIN tags t ON t.id = pt.tag_id WHERE pt.product_id = ? ORDER BY t.name');
        $st->execute([$productId]);
        return $st->fetchAll();
    } catch (Throwable) {
        return [];
    }
}

/* ================= Multi-gudang stok (Roadmap #95) ================= */

/** Semua gudang aktif (tampil storefront & form admin), urut sort */
function branches_all(bool $onlyActive = true): array
{
    try {
        $sql = 'SELECT id, code, name, address, active, sort FROM branches';
        if ($onlyActive) {
            $sql .= ' WHERE active = 1';
        }
        $sql .= ' ORDER BY sort, id';
        return db()->query($sql)->fetchAll();
    } catch (Throwable) {
        return [];
    }
}

/** Stok 1 produk per gudang: [branch_id => ['code','name','qty']] */
function product_stock_of(int $productId, bool $onlyActive = false): array
{
    try {
        $st = db()->prepare('SELECT ps.branch_id, ps.qty, b.code, b.name FROM product_stock ps
            JOIN branches b ON b.id = ps.branch_id' . ($onlyActive ? ' AND b.active = 1' : '') . ' WHERE ps.product_id = ? ORDER BY b.sort, b.id');
        $st->execute([$productId]);
        $out = [];
        foreach ($st->fetchAll() as $r) {
            $out[(int)$r['branch_id']] = ['code' => $r['code'], 'name' => $r['name'], 'qty' => (int)$r['qty']];
        }
        return $out;
    } catch (Throwable) {
        return [];
    }
}

/** Simpan stok per gudang utk 1 produk (upsert + hapus gudang yang tidak dikirim) */
function product_stock_sync(int $productId, array $qtyByBranch): void
{
    try {
        $pdo = db();
        $stDel = $pdo->prepare('DELETE FROM product_stock WHERE product_id = ? AND branch_id = ?');
        $existing = array_map('intval', array_keys(product_stock_of($productId)));
        $now = date('c');
        $keep = [];
        foreach ($qtyByBranch as $bid => $qty) {
            $bid = (int)$bid;
            if ($bid <= 0) {
                continue;
            }
            $keep[] = $bid;
            $qty = max(0, min(999999, (int)$qty));
            /* prepare WAJIB di dalam try — SQLite memvalidasi sintaks saat
               prepare, bukan execute (bug ditemukan uji runtime v1.7.0) */
            try {
                $st = $pdo->prepare('INSERT INTO product_stock (product_id, branch_id, qty, updated_at)
                    VALUES (?,?,?,?) ON DUPLICATE KEY UPDATE qty = VALUES(qty), updated_at = VALUES(updated_at)');
                $st->execute([$productId, $bid, $qty, $now]);
            } catch (PDOException) {
                try {
                    $st = $pdo->prepare('INSERT INTO product_stock (product_id, branch_id, qty, updated_at)
                        VALUES (?,?,?,?) ON CONFLICT(product_id, branch_id) DO UPDATE SET qty = excluded.qty, updated_at = excluded.updated_at');
                    $st->execute([$productId, $bid, $qty, $now]);
                } catch (Throwable) {
                }
            }
        }
        foreach (array_diff($existing, $keep) as $gone) {
            $stDel->execute([$productId, $gone]);
        }
    } catch (Throwable) {
    }
}

/** Total stok tersedia lintas gudang aktif (0 bila tidak diatur) */
function product_stock_total(int $productId): int
{
    try {
        $st = db()->prepare('SELECT COALESCE(SUM(ps.qty), 0) n FROM product_stock ps
            JOIN branches b ON b.id = ps.branch_id AND b.active = 1 WHERE ps.product_id = ?');
        $st->execute([$productId]);
        return (int)$st->fetch()['n'];
    } catch (Throwable) {
        return 0;
    }
}

/* ═══════════ Roadmap #95 lanjutan — transfer stok & riwayat mutasi ═══════════ */

/**
 * Transfer stok antar gudang (atomic) + catat riwayat.
 * Return: [] bila sukses, atau string pesan galat (gudang sama, stok kurang, dll).
 */
function stock_transfer(int $productId, int $fromId, int $toId, int $qty, string $note = '', string $by = ''): array|string
{
    if ($qty <= 0) {
        return 'qty';
    }
    if ($fromId === $toId) {
        return 'same';
    }
    $pdo = db();
    try {
        $pdo->beginTransaction();
        /* Kunci baris asal (FOR UPDATE di MySQL; SQLite transaksi serial) */
        $st = $pdo->prepare('SELECT ps.qty FROM product_stock ps
            JOIN branches b ON b.id = ps.branch_id AND b.active = 1
            WHERE ps.product_id = ? AND ps.branch_id = ?');
        $st->execute([$productId, $fromId]);
        $row = $st->fetch();
        if (!$row || (int)$row['qty'] < $qty) {
            $pdo->rollBack();
            return 'stock';
        }
        $pdo->prepare('UPDATE product_stock SET qty = qty - ?, updated_at = ? WHERE product_id = ? AND branch_id = ?')
            ->execute([$qty, date('c'), $productId, $fromId]);
        /* Pastikan baris tujuan ada (upsert) — pola MySQL dulu, fallback SQLite */
        try {
            $pdo->prepare('INSERT INTO product_stock (product_id, branch_id, qty, updated_at)
                VALUES (?,?,?,?) ON DUPLICATE KEY UPDATE qty = qty + VALUES(qty), updated_at = VALUES(updated_at)')
                ->execute([$productId, $toId, $qty, date('c')]);
        } catch (PDOException) {
            $pdo->prepare('INSERT INTO product_stock (product_id, branch_id, qty, updated_at)
                VALUES (?,?,?,?) ON CONFLICT(product_id, branch_id)
                DO UPDATE SET qty = qty + excluded.qty, updated_at = excluded.updated_at')
                ->execute([$productId, $toId, $qty, date('c')]);
        }
        $pdo->prepare('INSERT INTO stock_moves (product_id, from_branch_id, to_branch_id, qty, kind, note, created_by, created_at)
            VALUES (?,?,?,?,?,?,?,?)')
            ->execute([$productId, $fromId, $toId, $qty, 'transfer',
                mb_substr(trim($note), 0, 255), mb_substr($by, 0, 120), date('c')]);
        $pdo->commit();
        cache_clear('warehouse_summary');
        return [];
    } catch (Throwable) {
        try {
            $pdo->rollBack();
        } catch (Throwable) {
        }
        return 'fail';
    }
}

/**
 * Catat mutasi masuk/keluar manual (tanpa transfer) — qty langsung disesuaikan.
 * kind: 'masuk' (stok bertambah di gudang) | 'keluar' (stok berkurang).
 */
function stock_adjust(int $productId, int $branchId, int $qty, string $kind, string $note = '', string $by = ''): array|string
{
    if ($qty <= 0 || !in_array($kind, ['masuk', 'keluar'], true)) {
        return 'qty';
    }
    $pdo = db();
    try {
        $pdo->beginTransaction();
        $st = $pdo->prepare('SELECT ps.qty FROM product_stock ps
            JOIN branches b ON b.id = ps.branch_id AND b.active = 1
            WHERE ps.product_id = ? AND ps.branch_id = ?');
        $st->execute([$productId, $branchId]);
        $row = $st->fetch();
        $cur = $row ? (int)$row['qty'] : 0;
        if ($kind === 'keluar' && $cur < $qty) {
            $pdo->rollBack();
            return 'stock';
        }
        $delta = $kind === 'masuk' ? $qty : -$qty;
        if ($row) {
            $pdo->prepare('UPDATE product_stock SET qty = qty + ?, updated_at = ? WHERE product_id = ? AND branch_id = ?')
                ->execute([$delta, date('c'), $productId, $branchId]);
        } else {
            try {
                $pdo->prepare('INSERT INTO product_stock (product_id, branch_id, qty, updated_at)
                    VALUES (?,?,?,?) ON DUPLICATE KEY UPDATE qty = qty + VALUES(qty), updated_at = VALUES(updated_at)')
                    ->execute([$productId, $branchId, $delta, date('c')]);
            } catch (PDOException) {
                $pdo->prepare('INSERT INTO product_stock (product_id, branch_id, qty, updated_at)
                    VALUES (?,?,?,?) ON CONFLICT(product_id, branch_id)
                    DO UPDATE SET qty = qty + excluded.qty, updated_at = excluded.updated_at')
                    ->execute([$productId, $branchId, $delta, date('c')]);
            }
        }
        $pdo->prepare('INSERT INTO stock_moves (product_id, from_branch_id, to_branch_id, qty, kind, note, created_by, created_at)
            VALUES (?,?,?,?,?,?,?,?)')
            ->execute([$productId, $kind === 'keluar' ? $branchId : null,
                $kind === 'masuk' ? $branchId : null, $qty, $kind,
                mb_substr(trim($note), 0, 255), mb_substr($by, 0, 120), date('c')]);
        $pdo->commit();
        cache_clear('warehouse_summary');
        return [];
    } catch (Throwable) {
        try {
            $pdo->rollBack();
        } catch (Throwable) {
        }
        return 'fail';
    }
}

/** Riwayat mutasi stok terbaru + filter gudang/kind — untuk halaman admin */
function stock_moves_list(int $limit = 50, int $branchId = 0, string $kind = ''): array
{
    try {
        $where = '1=1';
        $par   = [];
        if ($branchId > 0) {
            $where .= ' AND (sm.from_branch_id = ? OR sm.to_branch_id = ?)';
            $par[] = $branchId;
            $par[] = $branchId;
        }
        if ($kind !== '' && in_array($kind, ['transfer', 'masuk', 'keluar'], true)) {
            $where .= ' AND sm.kind = ?';
            $par[] = $kind;
        }
        $st = db()->prepare("SELECT sm.*, p.sku, p.name_id AS p_name,
                bf.name AS from_name, bt.name AS to_name
            FROM stock_moves sm
            LEFT JOIN products p ON p.id = sm.product_id
            LEFT JOIN branches bf ON bf.id = sm.from_branch_id
            LEFT JOIN branches bt ON bt.id = sm.to_branch_id
            WHERE {$where} ORDER BY sm.id DESC LIMIT " . max(1, min(200, $limit)));
        $st->execute($par);
        return $st->fetchAll();
    } catch (Throwable) {
        return [];
    }
}

/** Ringkasan stok per gudang utk dashboard (cache 5 menit, invalidasi saat mutasi) */
function warehouse_summary(): array
{
    $hit = cache_get('warehouse_summary');
    if (is_array($hit)) {
        return $hit;
    }
    try {
        $rows = db()->query('SELECT b.id, b.code, b.name, b.active,
                COUNT(DISTINCT CASE WHEN ps.qty > 0 THEN ps.product_id END) n_sku,
                COALESCE(SUM(ps.qty), 0) total_qty
            FROM branches b
            LEFT JOIN product_stock ps ON ps.branch_id = b.id
            GROUP BY b.id ORDER BY b.sort, b.id')->fetchAll();
        foreach ($rows as &$r) {
            $r['n_sku']     = (int)$r['n_sku'];
            $r['total_qty'] = (int)$r['total_qty'];
        }
        cache_set('warehouse_summary', $rows, 300);
        return $rows;
    } catch (Throwable) {
        return [];
    }
}

/** Produk dengan stok gudang paling menipis (≤ ambang) — peringatan dashboard */
function warehouse_low_stock(int $threshold = 5, int $limit = 8): array
{
    try {
        $st = db()->prepare('SELECT p.id, p.sku, p.name_id, p.slug, p.availability,
                COALESCE(SUM(ps.qty), 0) total_qty, COUNT(ps.branch_id) n_branch
            FROM products p
            LEFT JOIN product_stock ps ON ps.product_id = p.id
            WHERE p.published = 1
            GROUP BY p.id HAVING COALESCE(SUM(ps.qty), 0) <= ?
            ORDER BY COALESCE(SUM(ps.qty), 0) ASC, p.id ASC LIMIT ' . max(1, min(20, $limit)));
        $st->execute([$threshold]);
        return $st->fetchAll();
    } catch (Throwable) {
        return [];
    }
}

/* ═══════════ Roadmap #39 — produk bundling (paket 2+ SKU) ═══════════ */

/** Daftar bundle (opsional hanya aktif) + jumlah komponen */
function bundles_all(bool $onlyActive = false, int $limit = 60): array
{
    try {
        $st = db()->prepare('SELECT b.*, COUNT(bi.product_id) n_items
            FROM bundles b LEFT JOIN bundle_items bi ON bi.bundle_id = b.id
            ' . ($onlyActive ? 'WHERE b.active = 1 ' : '') . '
            GROUP BY b.id ORDER BY b.sort, b.id DESC LIMIT ' . max(1, min(120, $limit)));
        $st->execute();
        return $st->fetchAll();
    } catch (Throwable) {
        return [];
    }
}

/** 1 bundle berdasarkan slug (aktif saja utk publik) */
function bundle_by_slug(string $slug, bool $onlyActive = true): ?array
{
    try {
        $st = db()->prepare('SELECT * FROM bundles WHERE slug = ?' . ($onlyActive ? ' AND active = 1' : '') . ' LIMIT 1');
        $st->execute([$slug]);
        $r = $st->fetch();
        return $r ?: null;
    } catch (Throwable) {
        return null;
    }
}

/** Komponen bundle: produk lengkap + qty (urut sort, produk terbit saja utk publik) */
function bundle_items_of(int $bundleId, bool $onlyPublished = true): array
{
    try {
        /* CATATAN: bundle_items TANPA kolom id (komposit) — jangan ORDER BY bi.id
           (bug tertangkap uji runtime v1.8.0: detail paket kosong tanpa pesan) */
        $st = db()->prepare('SELECT bi.qty AS item_qty, p.id, p.sku, p.slug, p.images, p.name_id, p.name_en, p.name_zh,
                p.short_id, p.short_en, p.short_zh, p.availability, p.unit, p.min_order,
                b.name AS brand_name, b.slug AS brand_slug, b.logo AS brand_logo
            FROM bundle_items bi
            JOIN products p ON p.id = bi.product_id AND p.published = 1 AND ' . pub_sql('p') . '
            LEFT JOIN brands b ON b.id = p.brand_id
            WHERE bi.bundle_id = ? ORDER BY bi.sort, bi.product_id');
        $st->execute([$bundleId]);
        return $st->fetchAll();
    } catch (Throwable) {
        return [];
    }
}

/** Bundle yang memuat produk ini — cross-sell "Paket Hemat" di detail produk */
function bundles_for_product(int $productId, int $limit = 2): array
{
    try {
        $st = db()->prepare('SELECT b.*, COUNT(bi2.product_id) n_items FROM bundles b
            JOIN bundle_items bi ON bi.bundle_id = b.id AND bi.product_id = ?
            JOIN bundle_items bi2 ON bi2.bundle_id = b.id
            WHERE b.active = 1 GROUP BY b.id ORDER BY b.sort, b.id DESC LIMIT ' . max(1, min(4, $limit)));
        $st->execute([$productId]);
        return $st->fetchAll();
    } catch (Throwable) {
        return [];
    }
}

/** Simpan komponen bundle: [[product_id, qty], ...] — replace semua baris */
function bundle_items_sync(int $bundleId, array $items): void
{
    try {
        $pdo = db();
        $pdo->prepare('DELETE FROM bundle_items WHERE bundle_id = ?')->execute([$bundleId]);
        $st = $pdo->prepare('INSERT INTO bundle_items (bundle_id, product_id, qty, sort) VALUES (?,?,?,?)');
        $i  = 0;
        foreach ($items as [$pid, $qty]) {
            $pid = (int)$pid;
            $qty = max(1, min(999, (int)$qty));
            if ($pid <= 0) {
                continue;
            }
            $st->execute([$bundleId, $pid, $qty, $i++]);
        }
    } catch (Throwable) {
    }
}


/** Semua tag + jumlah produk terbit (sitemap cluster & landing) — cache 10 menit */
function tags_cloud(int $limit = 30): array
{
    $hit = cache_get('tags_cloud');
    if (is_array($hit)) {
        return array_slice($hit, 0, $limit);
    }
    try {
        $rows = db()->query("SELECT t.slug, t.name, COUNT(pt.product_id) n
            FROM tags t JOIN product_tags pt ON pt.tag_id = t.id
            JOIN products p ON p.id = pt.product_id AND p.published = 1 AND " . pub_sql('p') . "
            GROUP BY t.id ORDER BY n DESC, t.name LIMIT 100")->fetchAll();
        cache_set('tags_cloud', $rows, 600);
        return array_slice($rows, 0, $limit);
    } catch (Throwable) {
        return [];
    }
}

function tag_by_slug(string $slug): ?array
{
    try {
        $st = db()->prepare('SELECT * FROM tags WHERE slug = ? LIMIT 1');
        $st->execute([$slug]);
        $row = $st->fetch();
        return $row ?: null;
    } catch (Throwable) {
        return null;
    }
}

/* ================= Banner promo manager (Roadmap #69) ================= */

/**
 * Banner aktif untuk satu posisi. Aktif = active=1 DAN hari ini di dalam
 * periode (start_at/end_at kosong = tanpa batas). Cache 10 menit.
 */
function banners_active(string $place = 'home', int $limit = 5): array
{
    $key = 'banners_' . $place;
    $hit = cache_get($key);
    if (is_array($hit)) {
        return $hit;
    }
    try {
        $now = date('c');
        $st = db()->prepare("SELECT * FROM banners WHERE active = 1 AND place = ?
            AND (start_at IS NULL OR start_at = '' OR start_at <= ?)
            AND (end_at IS NULL OR end_at = '' OR end_at >= ?)
            ORDER BY sort ASC, id DESC LIMIT " . $limit);
        $st->execute([$place, $now, $now]);
        $rows = $st->fetchAll();
        cache_set($key, $rows, 600);
        return $rows;
    } catch (Throwable) {
        return [];
    }
}

/* ================= Revisi konten (Roadmap #56) ================= */

/**
 * Snapshot sebelum UPDATE artikel/halaman. Simpan hanya kolom konten penting.
 * Retensi 5 revisi terakhir per entity+id.
 */
function revision_capture(string $entity, int $id, array $row, string $by): void
{
    if (!$id || !$row) {
        return;
    }
    $keep = [];
    foreach (['title_id', 'title_en', 'title_zh', 'content_id', 'content_en', 'content_zh',
        'excerpt_id', 'excerpt_en', 'excerpt_zh', 'meta_title', 'meta_description', 'cat'] as $k) {
        if (array_key_exists($k, $row)) {
            $keep[$k] = $row[$k];
        }
    }
    if (!$keep) {
        return;
    }
    try {
        $pdo = db();
        $pdo->prepare('INSERT INTO revisions (entity, entity_id, data, created_by, created_at) VALUES (?,?,?,?,?)')
            ->execute([$entity, $id, json_encode($keep, JSON_UNESCAPED_UNICODE), mb_substr($by, 0, 120), date('c')]);
        /* Prune: sisakan 5 terakhir */
        $st = $pdo->prepare("SELECT id FROM revisions WHERE entity = ? AND entity_id = ?
            ORDER BY id DESC LIMIT 5 OFFSET 5");
        $st->execute([$entity, $id]);
        $stDel = $pdo->prepare('DELETE FROM revisions WHERE id = ?');
        foreach ($st->fetchAll(PDO::FETCH_COLUMN) as $oldId) {
            $stDel->execute([(int)$oldId]);
        }
    } catch (Throwable) {
    }
}

/** Daftar revisi terbaru satu konten (terbaru dulu) */
function revisions_list(string $entity, int $id, int $limit = 5): array
{
    try {
        $st = db()->prepare("SELECT id, created_by, created_at FROM revisions
            WHERE entity = ? AND entity_id = ? ORDER BY id DESC LIMIT " . $limit);
        $st->execute([$entity, $id]);
        return $st->fetchAll();
    } catch (Throwable) {
        return [];
    }
}

/** Satu revisi lengkap (payload JSON) untuk restore.
 * return: payload kolom + metadata __rid / __entity_id / __when (tidak ikut di-UPDATE). */
function revision_get(int $rid): ?array
{
    try {
        $st = db()->prepare('SELECT * FROM revisions WHERE id = ? LIMIT 1');
        $st->execute([$rid]);
        $row = $st->fetch();
        if (!$row) {
            return null;
        }
        $data = json_decode((string)$row['data'], true);
        if (!is_array($data)) {
            return null;
        }
        return $data + ['__rid' => (int)$row['id'], '__entity_id' => (int)$row['entity_id'], '__when' => (string)$row['created_at']];
    } catch (Throwable) {
        return null;
    }
}

/* ================= Riwayat harga internal (Roadmap #37) ================= */

/** Catat harga saat nilai berubah (hanya dari admin; TIDAK pernah tampil publik) */
function price_history_log(int $productId, int $price, string $by): void
{
    try {
        db()->prepare('INSERT INTO price_history (product_id, price, changed_by, created_at) VALUES (?,?,?,?)')
            ->execute([$productId, max(0, $price), mb_substr($by, 0, 120), date('c')]);
    } catch (Throwable) {
    }
}

/** Harga unik terakhir (maks 12 titik, urut lama→baru) untuk sparkline admin */
function product_price_history(int $productId): array
{
    try {
        $st = db()->prepare("SELECT price, created_at FROM price_history
            WHERE product_id = ? ORDER BY id DESC LIMIT 60");
        $st->execute([$productId]);
        $rows = $st->fetchAll();
        /* Dedup harga berurutan sama, sisakan titik perubahan */
        $out = [];
        $prev = null;
        foreach ($rows as $r) {
            if ($prev === null || (int)$r['price'] !== $prev) {
                $out[] = ['price' => (int)$r['price'], 'at' => (string)$r['created_at']];
            }
            $prev = (int)$r['price'];
        }
        return array_slice(array_reverse($out), -12);
    } catch (Throwable) {
        return [];
    }
}

/* ================= Rating agregat testimoni (Roadmap #59) ================= */

/** Jumlah + rata-rata rating testimoni disetujui — utk aggregateRating JSON-LD */
function testimonials_aggregate(): array
{
    $hit = cache_get('testi_agg');
    if (is_array($hit)) {
        return $hit;
    }
    $out = ['count' => 0, 'avg' => 0.0];
    try {
        $r = db()->query('SELECT COUNT(*) n, COALESCE(AVG(rating),0) a FROM testimonials WHERE approved = 1 AND rating > 0')->fetch();
        $out = ['count' => (int)$r['n'], 'avg' => round((float)$r['a'], 1)];
        cache_set('testi_agg', $out, 600);
    } catch (Throwable) {
    }
    return $out;
}

/* ================= Heatmap-lite (Roadmap #67) =================
   Telemetri first-party TANPA PII: tanpa IP, tanpa UA, tanpa cookie pelacak.
   Hanya: path (≤190), kind (scroll|click), val (25–100 / "x,y" 0–100),
   tanggal (d) & bahasa. Aktif hanya bila setting heat_enabled = 1. */

/** Rekam batch event heatmap dari beacon /api/heat. Return [tersimpan, ditolak]. */
function heat_record_batch(array $events, string $lang = ''): array
{
    $ok = 0;
    $bad = 0;
    try {
        /* Guard volume: maks 20.000 event/hari (anti spam tanpa perlu IP) */
        $stCnt = db()->prepare('SELECT COUNT(*) n FROM heat_events WHERE d = ?');
        $stCnt->execute([date('Y-m-d')]);
        $today = (int)$stCnt->fetch()['n'];
        $stIns = db()->prepare('INSERT INTO heat_events (d, path, kind, val, lang, created_at) VALUES (?,?,?,?,?,?)');
        $now   = date('c');
        foreach ($events as $ev) {
            if ($today >= 20000) {
                $bad++;
                continue;
            }
            $path = (string)($ev['path'] ?? '');
            $kind = (string)($ev['kind'] ?? '');
            $val  = (string)($ev['val'] ?? '');
            /* Validasi ketat — path absolut, kind dikenal, val pola sesuai kind */
            if ($path === '' || $path[0] !== '/' || strlen($path) > 190
                || strpbrk($path, "\"'\\<>") !== false) {
                $bad++;
                continue;
            }
            if ($kind === 'scroll') {
                if (!preg_match('/^\d{1,3}$/', $val) || (int)$val < 0 || (int)$val > 100) {
                    $bad++;
                    continue;
                }
            } elseif ($kind === 'click') {
                if (!preg_match('/^\d{1,3},\d{1,3}$/', $val)) {
                    $bad++;
                    continue;
                }
                [$hx, $hy] = array_map('intval', explode(',', $val));
                if ($hx > 100 || $hy > 100) {
                    $bad++;
                    continue;
                }
            } else {
                $bad++;
                continue;
            }
            $stIns->execute([date('Y-m-d'), mb_substr($path, 0, 190), $kind, $val, mb_substr($lang, 0, 5), $now]);
            $today++;
            $ok++;
        }
    } catch (Throwable) {
        return [$ok, $bad];
    }
    return [$ok, $bad];
}

/** Laporan halaman terpanas: top path (event, klik, rata-rata scroll %) + zona klik. */
function heat_report(int $days = 7, int $limit = 15): array
{
    $from = date('Y-m-d', time() - max(1, $days) * 86400);
    /* CAST val → angka: sintaks beda antar driver (BUG-1 v1.9.0-dev fix:
       MySQL tidak mengenali CAST(... AS INTEGER), harus AS SIGNED). */
    $castInt = db_driver() === 'mysql' ? 'CAST(val AS SIGNED)' : 'CAST(val AS INTEGER)';
    $out  = ['pages' => [], 'zones' => [], 'totals' => ['events' => 0, 'clicks' => 0, 'avg_scroll' => 0.0]];
    try {
        $st = db()->prepare("SELECT path,
                COUNT(*) AS events,
                SUM(CASE WHEN kind = 'click' THEN 1 ELSE 0 END) AS clicks,
                SUM(CASE WHEN kind = 'scroll' THEN {$castInt} ELSE 0 END)
                    / NULLIF(SUM(CASE WHEN kind = 'scroll' THEN 1 ELSE 0 END), 0) AS avg_scroll,
                MAX(created_at) AS last_at
            FROM heat_events WHERE d >= ? GROUP BY path ORDER BY events DESC LIMIT " . max(1, $limit));
        $st->execute([$from]);
        $out['pages'] = $st->fetchAll();
        /* Zona klik terpanas: bucket 1% (100×100 grid, dijadikan bucket 5% saat render) lintas semua halaman */
        $st2 = db()->prepare("SELECT path, val, COUNT(*) n FROM heat_events
            WHERE d >= ? AND kind = 'click' GROUP BY path, val ORDER BY n DESC LIMIT 40");
        $st2->execute([$from]);
        $out['zones'] = $st2->fetchAll();
        $st3 = db()->prepare("SELECT COUNT(*) events,
                SUM(CASE WHEN kind = 'click' THEN 1 ELSE 0 END) clicks,
                SUM(CASE WHEN kind = 'scroll' THEN {$castInt} ELSE 0 END)
                    / NULLIF(SUM(CASE WHEN kind = 'scroll' THEN 1 ELSE 0 END), 0) avg_scroll
            FROM heat_events WHERE d >= ?");
        $st3->execute([$from]);
        $tot = $st3->fetch() ?: [];
        $out['totals'] = [
            'events'     => (int)($tot['events'] ?? 0),
            'clicks'     => (int)($tot['clicks'] ?? 0),
            'avg_scroll' => round((float)($tot['avg_scroll'] ?? 0), 1),
        ];
    } catch (Throwable) {
    }
    return $out;
}

/* ================= Portal reseller (Roadmap #97) =================
   Pencatatan pelanggan grosir + riwayat permintaan penawaran.
   TANPA harga publik — penawaran tetap disusun sales via WhatsApp. */

function customers_all(string $q = '', string $status = '', int $limit = 200): array
{
    $where = '1=1';
    $par   = [];
    if ($q !== '') {
        $where = '(name LIKE ? OR company LIKE ? OR email LIKE ? OR phone LIKE ?)';
        $like  = "%{$q}%";
        $par   = [$like, $like, $like, $like];
    }
    if ($status !== '' && in_array($status, ['pending', 'active', 'rejected'], true)) {
        $where .= ' AND status = ?';
        $par[] = $status;
    }
    try {
        $st = db()->prepare("SELECT c.*, (SELECT COUNT(*) FROM customer_quotes q WHERE q.customer_id = c.id) n_quotes
            FROM customers c WHERE {$where} ORDER BY c.id DESC LIMIT " . max(1, $limit));
        $st->execute($par);
        return $st->fetchAll();
    } catch (Throwable) {
        return [];
    }
}

function customer_by_id(int $id): ?array
{
    try {
        $st = db()->prepare('SELECT * FROM customers WHERE id = ? LIMIT 1');
        $st->execute([$id]);
        return $st->fetch() ?: null;
    } catch (Throwable) {
        return null;
    }
}

function customer_by_email(string $email): ?array
{
    try {
        $st = db()->prepare('SELECT * FROM customers WHERE email = ? LIMIT 1');
        $st->execute([mb_substr(trim($email), 0, 190)]);
        return $st->fetch() ?: null;
    } catch (Throwable) {
        return null;
    }
}

function customer_create(array $d): int|string
{
    $name = mb_substr(trim((string)($d['name'] ?? '')), 0, 150);
    $comp = mb_substr(trim((string)($d['company'] ?? '')), 0, 190);
    $mail = mb_substr(trim((string)($d['email'] ?? '')), 0, 190);
    $phone = mb_substr(trim((string)($d['phone'] ?? '')), 0, 40);
    $lang = in_array($d['lang'] ?? 'id', ['id', 'en', 'zh'], true) ? $d['lang'] : 'id';
    if ($name === '' || $mail === '' || !filter_var($mail, FILTER_VALIDATE_EMAIL)) {
        return 'invalid';
    }
    if (customer_by_email($mail)) {
        return 'exists';
    }
    try {
        $st = db()->prepare('INSERT INTO customers (name, company, email, phone, password_hash, status, lang, created_at)
            VALUES (?,?,?,?,?,?,?,?)');
        $st->execute([$name, $comp, $mail, $phone, password_hash((string)$d['password'], PASSWORD_DEFAULT), 'pending', $lang, date('c')]);
        return (int)db()->lastInsertId();
    } catch (Throwable) {
        return 'error';
    }
}

function customer_set_status(int $id, string $status, string $note = '', string $by = ''): bool
{
    if (!in_array($status, ['pending', 'active', 'rejected'], true)) {
        return false;
    }
    try {
        $st = db()->prepare('UPDATE customers SET status = ?, note = ? WHERE id = ?');
        $st->execute([$status, mb_substr($note, 0, 500), $id]);
        audit('customer-' . $status, 'customer', $id, $by);
        return true;
    } catch (Throwable) {
        return false;
    }
}

function customer_touch_login(int $id): void
{
    try {
        db()->prepare('UPDATE customers SET last_login = ? WHERE id = ?')->execute([date('c'), $id]);
    } catch (Throwable) {
    }
}

/** Ambang rate-login portal: 5 gagal/15 menit per sesi. */
function portal_login_blocked(): bool
{
    $f = $_SESSION['portal_fails'] ?? [];
    if (!is_array($f)) {
        return false;
    }
    $f = array_values(array_filter($f, fn($ts) => $ts > time() - 900));
    $_SESSION['portal_fails'] = $f;
    return count($f) >= 5;
}

function portal_login_fail(): void
{
    $f = $_SESSION['portal_fails'] ?? [];
    $f[] = time();
    $_SESSION['portal_fails'] = $f;
}

function quotes_for_customer(int $customerId, int $limit = 50): array
{
    try {
        $st = db()->prepare('SELECT * FROM customer_quotes WHERE customer_id = ? ORDER BY id DESC LIMIT ' . max(1, $limit));
        $st->execute([$customerId]);
        return $st->fetchAll();
    } catch (Throwable) {
        return [];
    }
}

function quote_create(int $customerId, string $subject, string $message): bool
{
    $subject = mb_substr(trim($subject), 0, 255);
    $message = mb_substr(trim($message), 0, 3800);
    if ($message === '') {
        return false;
    }
    try {
        $st = db()->prepare('INSERT INTO customer_quotes (customer_id, subject, message, status, admin_note, created_at, updated_at)
            VALUES (?,?,?,?,?,?,?)');
        $st->execute([$customerId, $subject, $message, 'baru', '', date('c'), date('c')]);
        return true;
    } catch (Throwable) {
        return false;
    }
}

function quote_set_status(int $quoteId, string $status, string $note = ''): bool
{
    if (!in_array($status, ['baru', 'diproses', 'selesai'], true)) {
        return false;
    }
    try {
        $st = db()->prepare('UPDATE customer_quotes SET status = ?, admin_note = ?, updated_at = ? WHERE id = ?');
        $st->execute([$status, mb_substr($note, 0, 500), date('c'), $quoteId]);
        audit('quote-' . $status, 'customer_quote', $quoteId);
        return true;
    } catch (Throwable) {
        return false;
    }
}

function quotes_stats(): array
{
    $out = ['baru' => 0, 'diproses' => 0, 'selesai' => 0];
    try {
        foreach (db()->query('SELECT status, COUNT(*) n FROM customer_quotes GROUP BY status') as $r) {
            $out[$r['status']] = (int)$r['n'];
        }
    } catch (Throwable) {
    }
    return $out;
}
