<?php
/**
 * SENTRA SAGARA KLIMA CMS — Front Controller Storefront
 * ------------------------------------------
 * Semua request lewat sini. Router mendukung:
 *   1. Pretty URL   : /produk/daikin-ftkc25tvm4      (mod_rewrite via .htaccess)
 *   2. PATH_INFO    : /index.php/produk/daikin-...   (tanpa mod_rewrite)
 *   3. Query param  : /index.php?r=/produk/daikin-... (fallback terakhir)
 */

declare(strict_types=1);

require_once __DIR__ . '/app/bootstrap.php';

/* ---------- Jalankan installer bila belum terpasang ---------- */
if ((cfg()['installed'] ?? false) !== true && basename($_SERVER['SCRIPT_NAME']) !== 'install.php') {
    header('Location: /install.php');
    exit;
}

/* ---------- Route path parsing ---------- */

function route_path(): string
{
    if (isset($_GET['r'])) {
        return '/' . trim((string)$_GET['r'], '/');
    }
    $uri  = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    $base = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/');
    if ($base !== '' && str_starts_with($uri, $base)) {
        $uri = substr($uri, strlen($base));
    }
    // buang /index.php prefix (mode PATH_INFO)
    $uri = preg_replace('~^/index\.php(?=/|$)~', '', $uri) ?? $uri;
    return '/' . trim($uri, '/');
}

$path = route_path();
$GLOBALS['__route_path'] = $path;

/* ---------- Bridge panel admin ----------
   Apache: .htaccess mengarahkan /admin/* ke admin/index.php.
   Bridge ini menjamin /admin tetap hidup di nginx, PHP built-in server,
   dan mode force_no_rewrite (/index.php/admin/...). */
if ($path === '/admin' || str_starts_with($path, '/admin/')) {
    $_SERVER['SCRIPT_NAME'] = '/admin/index.php';
    $_SERVER['REQUEST_URI'] = $path . (($_SERVER['QUERY_STRING'] ?? '') !== '' ? '?' . $_SERVER['QUERY_STRING'] : '');
    require __DIR__ . '/admin/index.php';
    exit;
}

/* ---------- Endpoint file SEO (tanpa layout) ---------- */

if ($path === '/sitemap.xml') {
    header('Content-Type: application/xml; charset=UTF-8');
    echo sitemap_xml();
    exit;
}
if ($path === '/robots.txt') {
    header('Content-Type: text/plain; charset=UTF-8');
    echo robots_txt();
    exit;
}
if ($path === '/status.json') {
    /* Health check untuk monitoring uptime (Roadmap #10) — tidak diindeks */
    header('Content-Type: application/json; charset=UTF-8');
    header('X-Robots-Tag: noindex');
    try {
        db()->query('SELECT 1');
        $dbOk = true;
    } catch (Throwable) {
        $dbOk = false;
    }
    echo json_encode([
        'service'  => 'SENTRA SAGARA KLIMA CMS',
        'version'  => SSK_VERSION,
        'codename' => SSK_CODENAME,
        'database' => $dbOk ? 'ok' : 'error',
        'php'      => PHP_VERSION,
        'time'     => date('c'),
    ], JSON_UNESCAPED_SLASHES);
    exit;
}
if ($path === '/feed.xml' || $path === '/rss.xml') {
    header('Content-Type: application/rss+xml; charset=UTF-8');
    echo feed_xml();
    exit;
}
if ($path === '/sitemap-index.xml') {
    header('Content-Type: application/xml; charset=UTF-8');
    echo sitemap_index_xml();
    exit;
}
if (preg_match('~^/sitemap-produk-(\d+)\.xml$~', $path, $smN)) {
    header('Content-Type: application/xml; charset=UTF-8');
    echo sitemap_products_xml((int)$smN[1]);
    exit;
}
if ($path === '/sitemap-gambar.xml') {
    header('Content-Type: application/xml; charset=UTF-8');
    echo sitemap_gambar_xml();
    exit;
}
if ($path === '/llms.txt') {
    header('Content-Type: text/plain; charset=UTF-8');
    echo llms_txt();
    exit;
}

/* ---------- AI God Mode: Sagara + rekomendasi personal (Fase 9 — step 83/84) ---------- */

if ($path === '/api/sagara') {
    header('Content-Type: application/json; charset=UTF-8');
    header('X-Robots-Tag: noindex');
    $in = json_decode((string)file_get_contents('php://input'), true) ?: [];
    $msg = trim((string)($in['message'] ?? ''));
    if ($msg === '' || mb_strlen($msg) > 500) {
        http_response_code(422);
        echo json_encode(['error' => 'Pesan wajib 1–500 karakter.'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    echo json_encode(sagara_reply($msg), JSON_UNESCAPED_UNICODE);
    exit;
}

if ($path === '/api/recommend') {
    header('Content-Type: application/json; charset=UTF-8');
    header('X-Robots-Tag: noindex');
    $in = json_decode((string)file_get_contents('php://input'), true) ?: [];
    $skus = array_slice(array_filter(array_map('strval', (array)($in['skus'] ?? []))), 0, 12);
    echo json_encode(['html' => ai_recommend_html($skus)], JSON_UNESCAPED_UNICODE);
    exit;
}

/* ---------- Feed marketplace & Google Merchant (Fase 8 — step 77/78) ---------- */

if (preg_match('#^/feeds/([a-z\-]+\.(?:tsv|csv|xml))$#', $path, $fM)) {
    $map = ['tokopedia.tsv' => 'tokopedia', 'shopee.csv' => 'shopee', 'lazada.csv' => 'lazada', 'google-merchant.xml' => 'merchant'];
    if (!isset($map[$fM[1]])) { http_response_code(404); exit('404'); }
    header('Content-Type: ' . (str_ends_with($fM[1], '.xml') ? 'application/xml' : 'text/plain') . '; charset=UTF-8');
    header('X-Robots-Tag: noindex');
    header('Last-Modified: ' . gmdate('D, d M Y H:i:s') . ' GMT');
    echo match ($map[$fM[1]]) {
        'tokopedia' => feed_tokopedia_tsv(),
        'shopee' => feed_shopee_csv(),
        'lazada' => feed_lazada_csv(),
        default => feed_merchant_xml(),
    };
    exit;
}

/* ---------- PWA manifest dinamis (Roadmap #85) ----------
   Shortcut PWA mengikuti 3 kategori terpopuler (view_stats 30 hari).
   File statis /assets/manifest.webmanifest tetap ada sebagai fallback demo. */
if ($path === '/manifest.webmanifest') {
    header('Content-Type: application/manifest+json; charset=UTF-8');
    echo pwa_manifest();
    exit;
}

/* ---------- OpenAPI spec (Roadmap #98) ---------- */
if ($path === '/openapi.yaml') {
    header('Content-Type: text/yaml; charset=UTF-8');
    header('X-Robots-Tag: noindex');
    $spec = @file_get_contents(SSK_ROOT . '/docs/openapi.yaml');
    http_response_code($spec !== false ? 200 : 404);
    echo $spec !== false ? $spec : 'openapi.yaml tidak ditemukan';
    exit;
}

/* ---------- Maintenance mode ---------- */
if (setting('maintenance') === '1' && !admin_logged_in() && $path !== '/admin/login') {
    http_response_code(503);
    require SSK_ROOT . '/views/maintenance.php';
    exit;
}

/* ---------- Redirect manager (301/302 dari admin) ---------- */
$red = redirect_lookup($path);
if ($red) {
    header('Location: ' . u($red['to_path']), true, (int)$red['type'] ?: 301);
    exit;
}

/* ---------- Helper view ---------- */

/**
 * Peta baris produk → items GA4 ecommerce (Roadmap #62).
 * TANPA field harga (kebijakan tanpa harga publik) — hanya identitas item.
 */
function ga_items(array $rows, string $listId = 'catalog'): array
{
    $out = [];
    foreach ($rows as $r) {
        $out[] = [
            'item_id'       => (string)($r['sku'] ?? $r['slug'] ?? ''),
            'item_name'     => tf($r, 'name'),
            'item_brand'    => (string)($r['brand_name'] ?? ''),
            'item_category' => tf($r, 'category_name') ?: (string)($r['category_name_id'] ?? ''),
            'item_list_id'  => $listId,
            'index'         => count($out) + 1,
        ];
    }
    return $out;
}

function view(string $template, array $vars = []): void
{
    extract($vars, EXTR_SKIP);
    ob_start();
    require SSK_ROOT . '/views/' . $template . '.php';
    $content = ob_get_clean();
    require SSK_ROOT . '/views/layout.php';
}

function partial(string $name, array $vars = []): void
{
    extract($vars, EXTR_SKIP);
    require SSK_ROOT . '/views/partials/' . $name . '.php';
}

/** Redirect + exit — helper storefront (BUG-2 v1.9.0-dev fix: rute portal
 *  sebelumnya memanggil aback() milik panel admin → 500 uncaught). */
function rback(string $to): never
{
    header('Location: ' . $to);
    exit;
}

/* ---------- Maintenance laman ---------- */

$seg  = explode('/', trim($path, '/'));
/* URL subbahasa /en/ /zh/ (Roadmap #51) — prefix selalu diterima agar tautan
   lama/bookmark/validator tidak pernah 404 (bug fix v1.4.0: sebelumnya
   /en/ 404 ketika setting sublang_urls = 0). Setting sublang_urls hanya
   mengatur BENTUK URL yang dihasilkan (prefix vs ?lang=), bukan penerimaan. */
if (in_array(($seg[0] ?? ''), ['en', 'zh'], true) && (count($seg) === 1 || $seg[1] !== '')) {
    $_GET['lang'] = $seg[0];
    array_shift($seg);
    $path = '/' . implode('/', $seg);
    $GLOBALS['__route_path'] = $path;
}
$lang = current_lang();

/* Pageview agregat harian (Roadmap #64) — tanpa PII, hanya hitung per path */
view_stats_hit($path, 'page');

/* Sistem pengunjung first-party (v1.17.0 KUNTUL EMAS) — baris mentah tanpa
   PII utk unik/referrer/perangkat/live; hormati DNT, bot dipisah. */
visit_record($path, $lang);

seo_set([
    'alternates' => seo_alternates($path),
]);

switch (true) {

    /* Home */
    case $path === '/':
        /* Query cache beranda 10 menit (Roadmap #17) — tekan beban DB saat trafik naik */
        $stats = cache_get('home_counts');
        if ($stats === null) {
            $stats = catalog_counts();
            cache_set('home_counts', $stats);
        }
        $cats = all_categories();
        $featured = cache_get('home_featured');
        if ($featured === null) {
            $featured = home_featured(8);
            cache_set('home_featured', $featured);
        }
        $newest = cache_get('home_newest');
        if ($newest === null) {
            $newest = home_newest(4);
            cache_set('home_newest', $newest);
        }
        $deals = cache_get('home_deals');
        if ($deals === null) {
            $deals = home_deals(4);
            cache_set('home_deals', $deals);
        }
        $bestsellers = cache_get('home_bestsellers');
        if ($bestsellers === null) {
            $bestsellers = home_bestsellers(4);
            cache_set('home_bestsellers', $bestsellers);
        }
        $brands      = all_brands();
        $faqs        = all_faqs();
        $testis      = approved_testimonials(6);
        $articles    = articles_list(1, 3)['items'];
        $banners     = banners_active('home', 3);   /* Roadmap #69 */
        $bundles     = bundles_all(true, 3);        /* Roadmap #39 — strip Paket Hemat */
        /* GA4 ecommerce (Roadmap #62): view_item_list grid unggulan beranda */
        $GLOBALS['__ga_page'] = [
            'event' => 'view_item_list', 'item_list_id' => 'home_featured',
            'items' => ga_items(is_array($featured) ? $featured : [], 'home_featured'),
        ];
        seo_set([
            'title'       => setting('site_name') . ' — ' . t('hero_title_1') . ' ' . t('hero_title_2'),
            'description' => setting('meta_default_' . $lang),
            'jsonld'      => [jsonld_organization(), jsonld_website(), jsonld_faq($faqs)],
        ]);
        view('home', compact('stats', 'cats', 'featured', 'newest', 'deals', 'bestsellers', 'brands', 'faqs', 'testis', 'articles', 'banners', 'bundles'));
        break;

    /* Katalog */
    case $path === '/produk':
        $f = [
            'q'        => trim((string)($_GET['q'] ?? '')),
            'kategori' => (string)($_GET['kategori'] ?? ''),
            'merek'    => (string)($_GET['merek'] ?? ''),
            'sort'     => (string)($_GET['sort'] ?? 'terbaru'),
            'avail'    => (string)($_GET['avail'] ?? ''),   /* Roadmap #33 */
            'tipe'     => (string)($_GET['tipe'] ?? ''),    /* Roadmap #31 */
            'ref'      => (string)($_GET['ref'] ?? ''),     /* Roadmap #31 */
            'page'     => max(1, (int)($_GET['p'] ?? 1)),
        ];
        $result = catalog_query($f, 12);
        $cats   = all_categories();
        $brands = all_brands();
        $facets = catalog_facets();
        $totalProducts = catalog_counts()['products'];
        /* GA4 ecommerce (Roadmap #62): view_item_list hasil katalog */
        $GLOBALS['__ga_page'] = [
            'event' => 'view_item_list', 'item_list_id' => 'catalog',
            'items' => ga_items($result['items'], 'catalog'),
        ];
        seo_set([
            'title'       => $f['q'] !== '' ? t('nav_search') . ' "' . $f['q'] . '" — ' . t('catalog_title') : t('catalog_title'),
            'description' => t('catalog_title') . ' SENTRA SAGARA KLIMA — ' . $totalProducts . ' produk, 42 merek dunia. ' . t('hero_sub'),
            'jsonld'      => [jsonld_organization(), jsonld_itemlist(t('catalog_title'), $result['items'])],
            'noindex'     => $f['q'] !== '' || $f['page'] > 1 || $f['tipe'] !== '' || $f['ref'] !== '' || $f['avail'] !== '',
        ]);
        view('catalog', array_merge(['f' => $f], $result, ['cats' => $cats, 'brands' => $brands, 'facets' => $facets]));
        break;

    /* Detail produk */
    case count($seg) === 2 && $seg[0] === 'produk' && $seg[1] !== '':
        $p = product_by_slug(urldecode($seg[1]));
        if (!$p) {
            /* v1.12.0: slug kapital dari tautan lama (WhatsApp/UGc) → 301 ke
               slug kanonik lowercase, bukan 404. */
            $altSlug = product_slug_by_nocase(urldecode($seg[1]));
            if ($altSlug !== null) {
                header('Location: ' . u('/produk/' . $altSlug), true, 301);
                exit;
            }
            not_found_404();
            break;
        }
        bump_views('products', (int)$p['id']);
        $related = product_related($p, 4);
        $waText  = wa_order_text($p);
        $ptags   = product_tags_of((int)$p['id']);   /* Roadmap #38 */
        $stockBr = product_stock_of((int)$p['id'], true);  /* Roadmap #95 — stok per gudang aktif */
        $pdBundles = bundles_for_product((int)$p['id'], 2); /* Roadmap #39 — paket yang memuat produk ini */
        /* GA4 ecommerce (Roadmap #62): view_item detail produk — tanpa harga */
        $GLOBALS['__ga_page'] = [
            'event' => 'view_item',
            'items' => ga_items([$p], 'product_detail'),
        ];
        seo_set([
            'title'       => tf($p, 'name') . ' — ' . ($p['brand_name'] ?: 'SENTRA SAGARA KLIMA') . ' | ' . t('nav_products'),
            'description' => excerpt_of(tf($p, 'short') ?: tf($p, 'desc'), 160),
            'og_type'     => 'product',
            'og_image'    => image_url(product_first_image($p['images'] ?? null)),
            /* OG galeri hingga 4 gambar (v1.10.0) — mengikuti galeri produk 1–7 */
            'og_images'   => array_slice(array_map('image_url', array_values(array_filter(
                array_map(fn($x) => trim((string)$x), json_decode((string)($p['images'] ?? ''), true) ?: []),
                fn($x) => $x !== ''
            ))), 0, 4),
            'jsonld'      => [
                jsonld_organization(),
                jsonld_breadcrumbs([t('home') => '/', $p['category_name_id'] ?? t('nav_products') => u('/produk'), tf($p, 'name') => null]),
                jsonld_product($p),
            ],
        ]);
        view('product', ['p' => $p, 'related' => $related, 'waText' => $waText, 'ptags' => $ptags, 'stockBr' => $stockBr, 'pdBundles' => $pdBundles]);
        break;

    /* Paket bundling — daftar (Roadmap #39) */
    case $path === '/bundling':
        $bList = bundles_all(true, 60);
        seo_set([
            'title'       => t('bundling_title') . ' | ' . t('nav_products'),
            'description' => t('bundling_desc') . ' SENTRA SAGARA KLIMA — sparepart AC & kompresor ready stok.',
            'jsonld'      => [jsonld_organization()],
        ]);
        view('bundling', ['bList' => $bList]);
        break;

    /* Detail paket bundling (Roadmap #39) — komponen SKU + CTA WhatsApp */
    case count($seg) === 2 && $seg[0] === 'bundling' && $seg[1] !== '':
        $bnd = bundle_by_slug(urldecode($seg[1]));
        if (!$bnd) {
            not_found_404();
            break;
        }
        $bItems = bundle_items_of((int)$bnd['id']);
        $bWa    = bundle_wa_text($bnd, $bItems);
        seo_set([
            'title'       => tf($bnd, 'title') . ' | ' . t('bundling_title'),
            'description' => excerpt_of(tf($bnd, 'short') ?: t('bundling_desc'), 160),
            'jsonld'      => [
                jsonld_organization(),
                jsonld_breadcrumbs([t('home') => '/', t('bundling_title') => u('/bundling'), tf($bnd, 'title') => null]),
            ],
        ]);
        view('bundle', ['bnd' => $bnd, 'bItems' => $bItems, 'bWa' => $bWa]);
        break;

    /* Landing tag produk (Roadmap #38) — kluster SEO indexable, ikut sitemap */
    case count($seg) === 2 && $seg[0] === 'tag' && $seg[1] !== '':
        $tg = tag_by_slug(urldecode($seg[1]));
        if (!$tg) {
            not_found_404();
            break;
        }
        $f      = ['tag' => $tg['slug'], 'sort' => (string)($_GET['sort'] ?? 'terbaru'), 'page' => max(1, (int)($_GET['p'] ?? 1))];
        $result = catalog_query($f, 12);
        seo_set([
            'title'       => 'Koleksi ' . $tg['name'] . ' — ' . t('catalog_title'),
            'description' => excerpt_of(t('tag_desc') . ' ' . $tg['name'] . ' — sparepart AC & kompresor asli SENTRA SAGARA KLIMA, garansi resmi, kirim se-Indonesia.', 160),
            'jsonld'      => [
                jsonld_organization(),
                jsonld_breadcrumbs([t('home') => '/', t('nav_products') => '/produk', $tg['name'] => null]),
                jsonld_itemlist('Koleksi ' . $tg['name'], $result['items']),
            ],
            'noindex'     => $f['page'] > 1 || $f['sort'] !== 'terbaru',
        ]);
        view('catalog', array_merge(['f' => $f, 'tag' => $tg], $result, ['cats' => all_categories(), 'brands' => all_brands()]));
        break;

    /* Landing kategori */
    case count($seg) === 2 && $seg[0] === 'kategori' && $seg[1] !== '':
        $cat = category_by_slug(urldecode($seg[1]));
        if (!$cat) {
            not_found_404();
            break;
        }
        $f      = ['kategori' => $cat['slug'], 'sort' => (string)($_GET['sort'] ?? 'terbaru'), 'page' => max(1, (int)($_GET['p'] ?? 1))];
        $result = catalog_query($f, 12);
        $brands = all_brands();
        /* FAQ per kategori → JSON-LD FAQPage di landing kategori (Roadmap #60) */
        $kfaqs  = faqs_for_category((int)$cat['id']);
        $jld    = [
            jsonld_organization(),
            jsonld_breadcrumbs([t('home') => '/', t('nav_products') => '/produk', tf($cat, 'name') => null]),
            jsonld_itemlist(tf($cat, 'name'), $result['items']),
        ];
        if ($kfaqs) {
            $jld[] = jsonld_faq($kfaqs);
        }
        /* Template judul per kategori (Roadmap #29): {nama} & {site}; kosong = bawaan */
        $catTitle = trim((string)($cat['title_pattern'] ?? ''));
        seo_set([
            'title'       => $catTitle !== ''
                ? str_replace(['{nama}', '{site}'], [tf($cat, 'name'), setting('site_name')], $catTitle)
                : (tf($cat, 'name') . ' — ' . t('catalog_title')),
            'title_full'  => $catTitle !== '',
            'description' => excerpt_of(tf($cat, 'desc') ?: t('catalog_title') . ' ' . tf($cat, 'name') . ' di SENTRA SAGARA KLIMA. Garansi resmi, kirim se-Indonesia.', 160),
            'jsonld'      => $jld,
        ]);
        view('catalog', array_merge(['f' => $f, 'cat' => $cat, 'kfaqs' => $kfaqs], $result, ['cats' => all_categories(), 'brands' => $brands]));
        break;

    /* Landing merek */
    case count($seg) === 2 && $seg[0] === 'merek' && $seg[1] !== '':
        $brand = brand_by_slug(urldecode($seg[1]));
        if (!$brand) {
            not_found_404();
            break;
        }
        $f      = ['merek' => $brand['slug'], 'sort' => (string)($_GET['sort'] ?? 'terbaru'), 'page' => max(1, (int)($_GET['p'] ?? 1))];
        $result = catalog_query($f, 12);
        $cats   = all_categories();
        seo_set([
            'title'       => $brand['name'] . ' — Distributor Resmi ' . $brand['name'],
            'description' => excerpt_of(tf($brand, 'desc') ?: t('catalog_title') . ' ' . $brand['name'] . ' — garansi resmi & harga grosir di SENTRA SAGARA KLIMA.', 160),
            'jsonld'      => [
                jsonld_organization(),
                jsonld_breadcrumbs([t('home') => '/', t('nav_products') => '/produk', $brand['name'] => null]),
                jsonld_itemlist($brand['name'], $result['items']),
            ],
        ]);
        view('catalog', array_merge(['f' => $f, 'brand' => $brand], $result, ['cats' => $cats, 'brands' => all_brands()]));
        break;

    /* Landing programmatic SEO /k/{kategori}/{merek} — port SSK v2.0 (step 61)
       Puluhan halaman long-tail otomatis dari kombinasi kategori × merek. */
    case count($seg) === 3 && $seg[0] === 'k' && $seg[1] !== '' && $seg[2] !== '':
        $cat   = category_by_slug(urldecode($seg[1]));
        $brand = brand_by_slug(urldecode($seg[2]));
        if (!$cat || !$brand) {
            not_found_404();
            break;
        }
        $f      = ['kategori' => $cat['slug'], 'merek' => $brand['slug'], 'sort' => (string)($_GET['sort'] ?? 'terbaru'), 'page' => max(1, (int)($_GET['p'] ?? 1))];
        $result = catalog_query($f, 12);
        $heading = tf($cat, 'name') . ' ' . $brand['name'];
        seo_set([
            'title'       => $heading . ' — Harga & Spesifikasi Lengkap',
            'description' => 'Koleksi ' . mb_strtolower($heading) . ' terlengkap: ' . (int)$result['total'] . ' produk dengan spesifikasi teknis, garansi resmi, dan kirim ke seluruh Indonesia. Konsultasi & quote via WhatsApp.',
            'jsonld'      => [
                jsonld_organization(),
                jsonld_breadcrumbs([t('home') => '/', t('nav_products') => '/produk', tf($cat, 'name') => u('/kategori/' . $cat['slug']), $brand['name'] => null]),
                jsonld_itemlist($heading, $result['items']),
            ],
            'noindex'     => (int)$result['total'] === 0 || (int)($_GET['p'] ?? 1) > 1,
        ]);
        view('catalog', array_merge(['f' => $f, 'cat' => $cat, 'brand' => $brand, 'heading' => $heading], $result, ['cats' => all_categories(), 'brands' => all_brands()]));
        break;

    /* Daftar artikel */
    case $path === '/artikel':
        $fcat    = trim((string)($_GET['cat'] ?? ''));          /* Roadmap #53 */
        $list    = articles_list(max(1, (int)($_GET['p'] ?? 1)), 9, null, $fcat);
        $tags    = article_tags();
        $artCats = article_cats();
        seo_set([
            'title'       => t('sec_articles'),
            'description' => t('sec_articles_sub') . ' SENTRA SAGARA KLIMA — kompresor AC, sparepart, refrigerant.',
            'jsonld'      => [jsonld_organization()],
            'noindex'     => $fcat !== '',
        ]);
        view('articles', ['list' => $list, 'tags' => $tags, 'artCats' => $artCats, 'fcat' => $fcat]);
        break;

    /* Detail artikel */
    case count($seg) === 2 && $seg[0] === 'artikel' && $seg[1] !== '':
        $a = article_by_slug(urldecode($seg[1]));
        if (!$a) {
            not_found_404();
            break;
        }
        bump_views('articles', (int)$a['id']);
        $related = article_related($a, 3);
        seo_set([
            'title'       => tf($a, 'title'),
            'description' => excerpt_of(tf($a, 'excerpt') ?: tf($a, 'content'), 160),
            'og_type'     => 'article',
            'og_image'    => image_url($a['cover']),
            /* Waktu artikel utuh (v1.10.0): article:published/modified_time di OG */
            'article_published' => is_numeric($a['published_at']) ? date('c', (int)$a['published_at']) : (string)$a['published_at'],
            'article_modified'  => (function () use ($a) {
                $u = (string)($a['updated_at'] ?? '');
                return $u !== '' ? (is_numeric($u) ? date('c', (int)$u) : $u) : null;
            })(),
            'jsonld'      => [
                jsonld_organization(),
                jsonld_breadcrumbs([t('home') => '/', t('nav_articles') => '/artikel', tf($a, 'title') => null]),
                jsonld_article($a),
            ],
        ]);
        view('article', ['a' => $a, 'related' => $related]);
        break;

    /* Tentang Kami — company profile anak usaha PT Sentra Indoklima */
    case $path === '/halaman/tentang-kami':
        header('Location: ' . u('/tentang-kami'), true, 301);
        exit;
    case $path === '/tentang-kami':
        $brands = db()->query('SELECT name FROM brands ORDER BY name')->fetchAll();
        $faq    = [];
        if ($lang === 'en') {
            $faq = [['Is SENTRA SAGARA KLIMA part of PT Sentra Indoklima?', 'Yes — a subsidiary, legally backed by SK Kemenkumham AHU-028664.AH.01.30.Year 2023 and NIB 1804230062249.'],
                    ['Why are prices not displayed?', 'Pricing depends on specification, volume and project scale — we quote precisely via WhatsApp, usually within minutes.'],
                    ['Do you ship outside Jakarta?', 'Yes — nationwide across Indonesia with packing designed for fragile parts.'],
                    ['Can I buy in bulk for projects?', 'Yes — contractors, building management and resellers get tiered pricing.']];
        } elseif ($lang === 'zh') {
            $faq = [['SENTRA SAGARA KLIMA 是 PT Sentra Indoklima 的一部分吗？', '是的——是其子公司，法律与人权部批文 AHU-028664.AH.01.30.Tahun 2023，NIB 1804230062249。'],
                    ['为什么网站不显示价格？', '价格随规格、数量与项目规模而异——通过 WhatsApp 按需求精确报价，通常几分钟内回复。'],
                    ['雅加达以外可以发货吗？', '可以——全国配送，易碎件专门包装。'],
                    ['可以项目批量采购吗？', '可以——承包商、物业管理与经销商享阶梯价格。']];
        } else {
            $faq = [['Apakah SENTRA SAGARA KLIMA bagian dari PT Sentra Indoklima?', 'Ya — anak usaha PT Sentra Indoklima, didukung SK Kemenkumham AHU-028664.AH.01.30.Tahun 2023 dan NIB 1804230062249.'],
                    ['Mengapa harga tidak ditampilkan?', 'Harga menyesuaikan spesifikasi, volume, dan skala proyek — penawaran tepat lewat WhatsApp, umumnya dalam hitungan menit.'],
                    ['Apakah mengirim ke luar Jakarta?', 'Ya — seluruh Indonesia dengan pengemasan khusus untuk part rentan.'],
                    ['Bisakah beli grosir untuk proyek?', 'Bisa — kontraktor, building management, dan reseller mendapat harga bertingkat.']];
        }
        seo_set([
            'title'       => $lang === 'en' ? 'About SENTRA SAGARA KLIMA — Subsidiary of PT Sentra Indoklima | HVAC Sparepart Center Jakarta'
                          : ($lang === 'zh' ? '关于 SENTRA SAGARA KLIMA — PT Sentra Indoklima 旗下企业 | 雅加达暖通配件中心'
                          : 'Tentang SENTRA SAGARA KLIMA — Anak Usaha PT Sentra Indoklima | Pusat Sparepart AC Jakarta'),
            'description' => $lang === 'en' ? 'SENTRA SAGARA KLIMA, subsidiary of PT Sentra Indoklima (SK AHU-028664.AH.01.30.Year 2023, NIB 1804230062249): complete HVAC & compressor spareparts, real stock at Glodok Jakarta, nationwide delivery.'
                          : ($lang === 'zh' ? 'SENTRA SAGARA KLIMA，PT Sentra Indoklima 旗下企业（批文 AHU-028664.AH.01.30.Tahun 2023，NIB 1804230062249）：空调与压缩机配件齐全，Glodok 雅加达实体现货，全国配送。'
                          : 'SENTRA SAGARA KLIMA, anak usaha PT Sentra Indoklima (SK AHU-028664.AH.01.30.Tahun 2023, NIB 1804230062249): sparepart AC & kompresor terlengkap, stok riil di Glodok Jakarta, kirim seluruh Indonesia.'),
            'jsonld'      => [
                jsonld_organization(),
                jsonld_breadcrumbs([t('home') => '/']),
                jsonld_faq($faq),
                [
                    '@type'   => 'AboutPage',
                    '@id'     => base_url() . u('/tentang-kami') . '#aboutpage',
                    'name'    => 'Tentang SENTRA SAGARA KLIMA',
                    'url'     => base_url() . u('/tentang-kami'),
                    'about'   => ['@type' => 'Organization', 'name' => 'SENTRA SAGARA KLIMA', 'parentOrganization' => ['@type' => 'Corporation', 'name' => 'PT Sentra Indoklima', 'taxID' => 'NIB 1804230062249']],
                    'subjectOf' => ['@type' => 'FAQPage'],
                    'inLanguage' => current_lang(),
                ],
            ],
        ]);
        view('tentang', ['brands' => $brands]);
        break;

    /* Halaman CMS */
    case count($seg) === 2 && $seg[0] === 'halaman' && $seg[1] !== '':
        $pg = page_by_slug(urldecode($seg[1]));
        if (!$pg) {
            not_found_404();
            break;
        }
        seo_set([
            'title'       => tf($pg, 'title'),
            'description' => excerpt_of(tf($pg, 'content'), 160),
            'meta_title'  => $pg['meta_title'],
            'jsonld'      => [jsonld_organization(), jsonld_breadcrumbs([t('home') => '/', tf($pg, 'title') => null])],
        ]);
        view('page', ['pg' => $pg]);
        break;

    /* Kontak */
    /* API autocomplete pencarian (Roadmap #48) */
    case $path === '/api/search':
        header('Content-Type: application/json; charset=UTF-8');
        $res = search_suggest((string)($_GET['q'] ?? ''));
        $out = ['products' => [], 'categories' => []];
        foreach ($res['products'] as $sp) {
            $out['products'][] = [
                'name'  => tf($sp, 'name'),
                'sku'   => (string)$sp['sku'],
                'brand' => (string)($sp['brand_name'] ?: ''),
                'img'   => image_url(product_first_image($sp['images'] ?? null)),
                'url'   => u('/produk/' . $sp['slug']),
            ];
        }
        foreach ($res['categories'] as $sc) {
            $out['categories'][] = ['name' => tf($sc, 'name'), 'url' => u('/kategori/' . $sc['slug'])];
        }
        echo json_encode($out, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        break;

    /* API batch produk untuk wishlist/favorit (Roadmap #43) — bentuk sama dgn /api/search */
    case $path === '/api/produk':
        header('Content-Type: application/json; charset=UTF-8');
        $slugs = array_slice(array_filter(array_map('trim', explode(',', (string)($_GET['slugs'] ?? '')))), 0, 60);
        $out   = ['products' => []];
        foreach ($slugs as $sg) {
            $sp = product_by_slug($sg);
            if ($sp) {
                $out['products'][] = [
                    'slug'  => (string)$sp['slug'],
                    'name'  => tf($sp, 'name'),
                    'sku'   => (string)$sp['sku'],
                    'brand' => (string)($sp['brand_name'] ?: ''),
                    'img'   => image_url(product_first_image($sp['images'] ?? null)),
                ];
            }
        }
        echo json_encode($out, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        break;

    /* Keranjang penawaran → WhatsApp (Roadmap #41) */
    case $path === '/keranjang':
        seo_set([
            'title'       => t('cart_title'),
            'description' => t('cart_desc'),
            'noindex'     => true,
            'jsonld'      => [jsonld_organization()],
        ]);
        view('cart');
        break;

    /* Favorit — wishlist tanpa login, localStorage (Roadmap #43) */
    case $path === '/favorit':
        seo_set([
            'title'       => t('fav_title') . ' — ' . setting('site_name'),
            'description' => t('fav_desc'),
            'noindex'     => true,
            'jsonld'      => [jsonld_organization()],
        ]);
        view('favorit');
        break;

    /* Perbandingan produk 2–3 SKU (Roadmap #32) — tabel spesifikasi berdampingan,
       konten dirender klien dari localStorage + /api/v1 (noindex). */
    case $path === '/bandingkan':
        seo_set([
            'title'       => t('cmp_title') . ' — ' . setting('site_name'),
            'description' => t('cmp_desc'),
            'noindex'     => true,
            'jsonld'      => [jsonld_organization()],
        ]);
        view('compare');
        break;

    /* API publik read-only v1 (Roadmap #89) — JSON, rate limit 60/menit/IP,
       kunci opsional via setting api_key (header X-API-Key / ?key=). */
    case str_starts_with($path, '/api/v1/'):
        api_v1_dispatch($path);
        break;

    /* Beacon heatmap-lite (Roadmap #67) — POST JSON batch, tanpa PII,
       rate per sesi maks 60 event/jam, guard 20rb event/hari global. */
    case $path === '/api/heat':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            header('Content-Type: application/json; charset=UTF-8');
            header('X-Robots-Tag: noindex');
            echo json_encode(['error' => 'method_not_allowed']);
            break;
        }
        header('Content-Type: application/json; charset=UTF-8');
        header('X-Robots-Tag: noindex');
        header('Cache-Control: no-store');
        if (setting('heat_enabled') !== '1') {
            echo json_encode(['ok' => false, 'reason' => 'disabled']);
            break;
        }
        /* Rate per sesi: 60 event/jam (beacon kirim batch ≤ 35 event) */
        $_SESSION['heat_hits'] = array_values(array_filter(
            is_array($_SESSION['heat_hits'] ?? null) ? $_SESSION['heat_hits'] : [],
            fn($ts) => $ts > time() - 3600
        ));
        if (count($_SESSION['heat_hits']) >= 60) {
            http_response_code(429);
            echo json_encode(['ok' => false, 'reason' => 'rate']);
            break;
        }
        $body = json_decode((string)file_get_contents('php://input'), true);
        $evs  = is_array($body['events'] ?? null) ? $body['events'] : [];
        if (count($evs) > 40) {
            $evs = array_slice($evs, 0, 40);
        }
        [$hOk, $hBad] = heat_record_batch($evs, $lang);
        $_SESSION['heat_hits'][] = time();
        echo json_encode(['ok' => true, 'saved' => $hOk, 'rejected' => $hBad], JSON_UNESCAPED_UNICODE);
        break;

    /* Pengunjung live (v1.17.0 KUNTUL EMAS) — JSON publik tanpa PII utk
       badge footer: 🔴 online 5 menit + 👥 unik hari ini. Cache 20 dtk. */
    case $path === '/api/kunjungan/live':
        header('Content-Type: application/json; charset=UTF-8');
        header('X-Robots-Tag: noindex');
        header('Cache-Control: no-store');
        if (setting('visits_enabled') !== '1') {
            echo json_encode(['ok' => false, 'reason' => 'disabled']);
            break;
        }
        $live = cache_get('visits_live');
        if (!is_array($live)) {
            $live = visits_live_stats();
            cache_set('visits_live', $live, 20);
        }
        echo json_encode(['ok' => true] + $live, JSON_UNESCAPED_UNICODE);
        break;

    /* Portal reseller — landing + login/registrasi (Roadmap #97).
       Pencatatan pelanggan grosir: TANPA harga, penawaran tetap via WhatsApp. */
    case $path === '/reseller':
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            csrf_guard();
            $act = (string)($_POST['act'] ?? '');
            /* Honeypot + time-trap pola kontak (Roadmap #3) */
            $pTs  = (string)($_POST['form_ts'] ?? '');
            $pOk  = $pTs !== '' && $pTs === ($_SESSION['portal_form_ts'] ?? '')
                && (time() - (int)$pTs) >= 3 && (time() - (int)$pTs) <= 21600;
            if (!empty($_POST['website_url']) || !$pOk) {
                $_SESSION['portal_flash'] = ['ok' => true, 'msg' => t('res_ok_reg')];
                rback(u('/reseller'));
            }
            if ($act === 'daftar') {
                $pass  = (string)($_POST['password'] ?? '');
                $mail  = trim((string)($_POST['email'] ?? ''));
                $nama  = trim((string)($_POST['name'] ?? ''));
                if (mb_strlen($nama) < 2 || mb_strlen($pass) < 8 || !filter_var($mail, FILTER_VALIDATE_EMAIL)) {
                    $_SESSION['portal_flash'] = ['ok' => false, 'msg' => t('res_invalid')];
                    rback(u('/reseller'));
                }
                $cid = customer_create([
                    'name' => $nama, 'company' => (string)($_POST['company'] ?? ''),
                    'email' => $mail, 'phone' => (string)($_POST['phone'] ?? ''),
                    'password' => $pass, 'lang' => $lang,
                ]);
                if ($cid === 'exists') {
                    $_SESSION['portal_flash'] = ['ok' => false, 'msg' => t('res_exists')];
                } elseif (is_int($cid)) {
                    audit('customer-register', 'customer', $cid);
                    $_SESSION['portal_flash'] = ['ok' => true, 'msg' => t('res_ok_reg')];
                } else {
                    $_SESSION['portal_flash'] = ['ok' => false, 'msg' => t('res_invalid')];
                }
                rback(u('/reseller'));
            }
            if ($act === 'masuk') {
                if (portal_login_blocked()) {
                    $_SESSION['portal_flash'] = ['ok' => false, 'msg' => t('res_rate')];
                    rback(u('/reseller'));
                }
                $cust = customer_by_email((string)($_POST['email'] ?? ''));
                $pass = (string)($_POST['password'] ?? '');
                if ($cust && password_verify($pass, (string)$cust['password_hash'])) {
                    if ($cust['status'] !== 'active') {
                        $_SESSION['portal_flash'] = ['ok' => false,
                            'msg' => $cust['status'] === 'pending' ? t('res_pending') : t('res_rejected')];
                        rback(u('/reseller'));
                    }
                    session_regenerate_id(true);
                    $_SESSION['customer_id']   = (int)$cust['id'];
                    $_SESSION['customer_name'] = $cust['name'];
                    $_SESSION['customer_last_active'] = time();
                    $_SESSION['portal_fails']  = [];
                    customer_touch_login((int)$cust['id']);
                    audit('customer-login', 'customer', (int)$cust['id']);
                    rback(u('/reseller/portal'));
                }
                portal_login_fail();
                usleep(400000);
                $_SESSION['portal_flash'] = ['ok' => false, 'msg' => t('res_login_fail')];
                rback(u('/reseller'));
            }
            rback(u('/reseller'));
        }
        $_SESSION['portal_form_ts'] = (string)time();
        seo_set([
            'title'       => t('res_title') . ' — ' . setting('site_name'),
            'description' => t('res_desc'),
            'noindex'     => true,
            'jsonld'      => [jsonld_organization()],
        ]);
        view('reseller', ['pflash' => $_SESSION['portal_flash'] ?? null]);
        unset($_SESSION['portal_flash']);
        break;

    /* Portal reseller — dashboard pelanggan (wajib login & status aktif) */
    case $path === '/reseller/portal':
        customer_require_login();
        $me   = customer_by_id((int)$_SESSION['customer_id']);
        if (!$me || $me['status'] !== 'active') {
            customer_logout();
            rback(u('/reseller'));
        }
        $myQuotes = quotes_for_customer((int)$me['id']);
        seo_set([
            'title'       => t('res_portal_title') . ' — ' . setting('site_name'),
            'description' => t('res_desc'),
            'noindex'     => true,
            'jsonld'      => [],
        ]);
        view('portal', ['me' => $me, 'myQuotes' => $myQuotes]);
        break;

    /* Portal reseller — kirim permintaan penawaran baru (tanpa harga) */
    case $path === '/reseller/permintaan':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !customer_logged_in()) {
            rback(u('/reseller'));
        }
        csrf_guard();
        $me = customer_by_id((int)$_SESSION['customer_id']);
        if (!$me || $me['status'] !== 'active') {
            customer_logout();
            rback(u('/reseller'));
        }
        $subj = trim((string)($_POST['subject'] ?? ''));
        $msg  = trim((string)($_POST['message'] ?? ''));
        if (mb_strlen($msg) < 5) {
            $_SESSION['portal_flash'] = ['ok' => false, 'msg' => t('res_quote_invalid')];
            rback(u('/reseller/portal'));
        }
        /* Rate: maks 10 permintaan per pelanggan per hari */
        $stCnt = db()->prepare("SELECT COUNT(*) n FROM customer_quotes WHERE customer_id = ? AND created_at >= ?");
        $stCnt->execute([(int)$me['id'], date('c', time() - 86400)]);
        if ((int)$stCnt->fetch()['n'] >= 10) {
            $_SESSION['portal_flash'] = ['ok' => false, 'msg' => t('res_rate')];
            rback(u('/reseller/portal'));
        }
        quote_create((int)$me['id'], $subj, $msg);
        audit('quote-create', 'customer', (int)$me['id']);
        if (setting('tg_notify_messages') !== '0') {
            tg_notify('🤝 Permintaan penawaran baru dari portal reseller #' . $me['id']
                . ' (' . $me['name'] . ($me['company'] !== '' ? ' / ' . $me['company'] : '') . ")\n"
                . 'Subjek: ' . $subj . "\n" . mb_substr($msg, 0, 300));
        }
        $_SESSION['portal_flash'] = ['ok' => true, 'msg' => t('res_quote_thanks')];
        rback(u('/reseller/portal'));
        break;

    /* Portal reseller — keluar */
    case $path === '/reseller/keluar':
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_check()) {
            audit('customer-logout', 'customer', (int)($_SESSION['customer_id'] ?? 0));
            customer_logout();
        }
        rback(u('/reseller'));
        break;

    /* Halaman dokumentasi API (Roadmap #98) */
    case $path === '/api-docs':
        seo_set([
            'title'       => 'API ' . setting('site_name') . ' — Dokumentasi',
            'description' => 'API publik read-only SENTRA SAGARA KLIMA: katalog produk, kategori, merek dalam JSON. Rate limit 60 req/menit.',
            'noindex'     => true,
            'jsonld'      => [],
        ]);
        view('api-docs');
        break;

    /* Area layanan pengiriman — 38 provinsi + 514 kab/kota (data wilayah resmi) */
    case $path === '/area-layanan':
        seo_set([
            'title'       => t('area_title') . ' — SENTRA SAGARA KLIMA',
            'description' => t('area_desc'),
            'alternates'  => seo_alternates($path),
        ]);
        $GLOBALS['__route_path'] = $path;
        view('area');
        break;

    case $path === '/kontak':
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $ts   = (string)($_POST['form_ts'] ?? '');
            $tsOk = $ts !== '' && $ts === ($_SESSION['contact_form_ts'] ?? '')
                && (time() - (int)$ts) >= 3 && (time() - (int)$ts) <= 21600;
            if (csrf_check() && empty($_POST['website_url']) && $tsOk) {
                if (contact_rate_exceeded()) {
                    $_SESSION['contact_flash'] = ['ok' => false, 'msg' => t('rate_limit_msg')];
                } else {
                    try {
                        $st = db()->prepare('INSERT INTO contact_messages (name, email, phone, subject, message, lang, ip, created_at)
                            VALUES (?,?,?,?,?,?,?,?)');
                        $st->execute([
                            mb_substr(trim((string)($_POST['name'] ?? '')), 0, 140),
                            mb_substr(trim((string)($_POST['email'] ?? '')), 0, 180),
                            mb_substr(trim((string)($_POST['phone'] ?? '')), 0, 38),
                            mb_substr(trim((string)($_POST['subject'] ?? '')), 0, 200),
                            mb_substr(trim((string)($_POST['message'] ?? '')), 0, 3900),
                            $lang,
                            $_SERVER['REMOTE_ADDR'] ?? '-',
                            date('c'),
                        ]);
                        contact_rate_hit();
                        $_SESSION['contact_flash'] = ['ok' => true, 'msg' => t('success_msg')];
                        /* Notifikasi Telegram pesan kontak baru (Roadmap #93) —
                           default aktif saat token terisi; matikan via Pengaturan. */
                        if (setting('tg_notify_messages') !== '0') {
                            tg_notify('✉️ Pesan baru di ' . setting('site_name') . "\n"
                                . 'Nama: ' . trim((string)($_POST['name'] ?? '')) . "\n"
                                . 'Kontak: ' . trim((string)($_POST['email'] ?? '')) . ' / ' . trim((string)($_POST['phone'] ?? '')) . "\n"
                                . 'Subjek: ' . trim((string)($_POST['subject'] ?? '')) . "\n"
                                . mb_substr(trim((string)($_POST['message'] ?? '')), 0, 300));
                        }
                    } catch (Throwable) {
                        $_SESSION['contact_flash'] = ['ok' => false, 'msg' => t('error_msg')];
                    }
                }
            } else {
                /* Honeypot terisi / time-trap kena → buang diam-diam, tampilkan sukses palsu
                   agar bot tidak mencoba ulang (Roadmap #3) */
                $_SESSION['contact_flash'] = ['ok' => true, 'msg' => t('success_msg')];
            }
            header('Location: ' . u('/kontak'));
            exit;
        }
        $_SESSION['contact_form_ts'] = (string)time();
        seo_set([
            'title'       => t('contact_title'),
            'description' => setting('address') . ' — WhatsApp +' . setting('wa_number') . ' ' . t('contact_sub'),
            'jsonld'      => [jsonld_organization()],
        ]);
        view('contact');
        break;

    /* 404 */
    default:
        not_found_404();
}

function not_found_404(): void
{
    http_response_code(404);
    $GLOBALS['__seo'] = ['title' => t('not_found_title'), 'noindex' => true, 'alternates' => []];
    $GLOBALS['__aroute'] = $GLOBALS['__route_path'] ?? '';
    view_stats_hit($GLOBALS['__route_path'] ?? '/', '404');   /* Roadmap #64 */
    seo_log_404(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');
    view('404');
}

/* ---------- Dispatcher API v1 (Roadmap #89) ---------- */

function api_json(array $payload, int $code = 200): never
{
    http_response_code($code);
    header('Content-Type: application/json; charset=UTF-8');
    header('X-Robots-Tag: noindex');
    header('Access-Control-Allow-Origin: *');
    header('Cache-Control: public, max-age=300');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function api_v1_dispatch(string $path): never
{
    if (!api_key_ok()) {
        api_json(['error' => 'api_key_invalid', 'hint' => 'Kirim kunci via header X-API-Key atau ?key=.'], 401);
    }
    if (!api_rate_check()) {
        header('Retry-After: 60');
        api_json(['error' => 'rate_limited', 'message' => 'Maks 60 permintaan per menit per IP.'], 429);
    }
    header('X-RateLimit-Limit: ' . max(10, (int)(cfg()['api_rate_per_minute'] ?? 60)));
    header('X-RateLimit-Remaining: ' . api_rate_remaining());

    $rest = '/' . ltrim(substr($path, strlen('/api/v1')), '/');

    if ($rest === '/produk.json') {
        $f = [
            'q'        => trim((string)($_GET['q'] ?? '')),
            'kategori' => (string)($_GET['kategori'] ?? ''),
            'merek'    => (string)($_GET['merek'] ?? ''),
            'tipe'     => (string)($_GET['tipe'] ?? ''),
            'ref'      => (string)($_GET['ref'] ?? ''),
            'avail'    => (string)($_GET['avail'] ?? ''),
            'sort'     => (string)($_GET['sort'] ?? 'terbaru'),
            'page'     => max(1, (int)($_GET['p'] ?? 1)),
        ];
        api_json(api_products_list($f, $f['page'], (int)($_GET['per'] ?? 24)));
    }

    if (preg_match('~^/produk/([a-z0-9\x{4e00}-\x{9fa5}\-\.]+)\.json$~u', $rest, $mApi)) {
        $dto = api_product_detail(urldecode($mApi[1]));
        $dto === null
            ? api_json(['error' => 'not_found', 'message' => 'Produk tidak ditemukan.'], 404)
            : api_json($dto);
    }

    if ($rest === '/kategori.json') {
        $out = [];
        foreach (all_categories() as $c) {
            $out[] = [
                'slug' => $c['slug'],
                'name' => tf($c, 'name'),
                'icon' => (string)($c['icon'] ?? ''),
                'products' => (int)$c['product_count'],
                'url'  => base_url() . u('/kategori/' . $c['slug']),
            ];
        }
        api_json(['meta' => ['total' => count($out)], 'items' => $out]);
    }

    if ($rest === '/merek.json') {
        $out = [];
        foreach (all_brands() as $b) {
            $out[] = [
                'slug' => $b['slug'],
                'name' => (string)$b['name'],
                'origin' => (string)($b['origin'] ?? ''),
                'products' => (int)$b['product_count'],
                'url'  => base_url() . u('/merek/' . $b['slug']),
            ];
        }
        api_json(['meta' => ['total' => count($out)], 'items' => $out]);
    }

    api_json([
        'error'  => 'not_found',
        'message'=> 'Endpoint tidak dikenal.',
        'endpoints' => [
            '/api/v1/produk.json', '/api/v1/produk/{slug}.json',
            '/api/v1/kategori.json', '/api/v1/merek.json',
        ],
        'docs'   => base_url() . '/api-docs',
        'openapi'=> base_url() . '/openapi.yaml',
    ], 404);
}
