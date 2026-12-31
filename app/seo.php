<?php
/**
 * SENTRA SAGARA KLIMA CMS — SEO Engine
 * -------------------------
 * Lapisan SEO lengkap: meta title/description, canonical, Open Graph,
 * Twitter Card, hreflang 3 bahasa, JSON-LD (Organization, WebSite,
 * Product, Article, BreadcrumbList, FAQPage, ItemList),
 * sitemap.xml + hreflang alternates, robots.txt, RSS feed, llms.txt.
 */

declare(strict_types=1);

/* ================= SEO Center: 404 monitor, skor konten, ping sitemap ================= */

/** Catat URL 404 (dedupe per path, agregasi hits). Dipanggil dari not_found_404(). */
function seo_log_404(string $path): void
{
    if ($path === '' || str_starts_with($path, '/admin') || str_starts_with($path, '/assets')) {
        return;
    }
    try {
        $ref = substr((string)($_SERVER['HTTP_REFERER'] ?? ''), 0, 500);
        $ua  = substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 300);
        $pdo = db();
        $st  = $pdo->prepare('SELECT id, hits FROM seo_404s WHERE path = ? LIMIT 1');
        $st->execute([$path]);
        if ($row = $st->fetch()) {
            $pdo->prepare('UPDATE seo_404s SET hits = hits + 1, last_at = ?, referrer = ?, ua = ? WHERE id = ?')
                ->execute([date('c'), $ref, $ua, (int)$row['id']]);
        } else {
            $pdo->prepare('INSERT INTO seo_404s (path, referrer, ua, hits, last_at) VALUES (?,?,?,?,?)')
                ->execute([$path, $ref, $ua, 1, date('c')]);
        }
    } catch (Throwable) {
    }
}

/**
 * Skor SEO on-page ala RankMath (0–100, 8 pemeriksaan setara bobot).
 * $type: 'product' | 'article'. Hasil: ['score'=>int, 'checks'=>[[label,ok]], 'words'=>int].
 */
function seo_score(array $r, string $type = 'product'): array
{
    $isArt = $type === 'article';
    $title = trim((string)(($r['meta_title'] ?? '') ?: ($r['title_id'] ?? $r['name_id'] ?? '')));
    $desc  = trim((string)(($r['meta_description'] ?? '') ?: ($r['excerpt_id'] ?? $r['short_id'] ?? '')));
    $body  = (string)($r['content_id'] ?? $r['desc_id'] ?? '');
    $slug  = (string)($r['slug'] ?? '');
    $img   = (string)($isArt ? ($r['cover'] ?? '') : ($r['images'] ?? ''));
    $plain = trim((string)preg_replace('~<[^>]+>~', ' ', $body));
    $words = $plain === '' ? 0 : str_word_count(strtolower($plain));
    $hasImg = $img !== '' && $img !== '[]' && $img !== 'null' && $img !== 'a:0:{}';

    $checks = [
        ['Judul SEO terisi', mb_strlen($title) > 0],
        ['Panjang judul ideal (30–65 karakter)', mb_strlen($title) >= 30 && mb_strlen($title) <= 65],
        ['Meta description terisi (120–165 karakter)', mb_strlen($desc) >= 120 && mb_strlen($desc) <= 165],
        ['Slug rapi (huruf kecil + tanda hubung, ≤80)', $slug !== '' && (bool)preg_match('~^[a-z0-9-]+$~', $slug) && mb_strlen($slug) <= 80],
        ['Konten minimal 150 kata', $words >= 150],
        ['Konten padat (400+ kata)', $words >= 400],
        ['Gambar tersedia (cover/galeri)', $hasImg],
        ['Ada tautan internal di konten', (bool)preg_match('~(/produk|/artikel|/kategori|/merek|href="/)~i', $body)],
    ];
    $ok = count(array_filter($checks, fn($c) => $c[1]));
    return ['score' => (int)round(100 * $ok / count($checks)), 'checks' => $checks, 'words' => $words];
}

/** Ping sitemap ke mesin pencari (tombol SEO Center). */
function seo_ping_sitemaps(): array
{
    $base = rtrim(trim((string)setting('site_url')), '/');
    if ($base === '') {
        $base = rtrim(base_url(), '/');
    }
    $sm  = $base . '/sitemap.xml';
    $out = [];
    foreach ([
        'Google' => 'https://www.google.com/ping?sitemap=' . urlencode($sm),
        'Bing'   => 'https://www.bing.com/ping?sitemap=' . urlencode($sm),
    ] as $name => $url) {
        $ok = false;
        try {
            $ctx = stream_context_create(['http' => ['timeout' => 6, 'ignore_errors' => true, 'user_agent' => 'SENTRA SAGARA KLIMA-CMS/SEO']]);
            $ok  = @file_get_contents($url, false, $ctx) !== false;
        } catch (Throwable) {
        }
        $out[$name] = $ok;
    }
    return $out;
}

/**
 * Validator hreflang + canonical otomatis (Roadmap #22):
 * fetch halaman kunci × 3 bahasa dari domain aktif, bandingkan
 * canonical & daftar hreflang dengan nilai yang SEHARUSNYA.
 * Return: ['rows'=>[...], 'all_ok'=>bool, 'base'=>string]
 */
function seo_validate_hreflang(string $forceBase = ''): array
{
    $base = trim($forceBase) ?: (trim((string)setting('site_url')) ?: base_url());
    $paths = ['/', '/produk', '/artikel', '/kontak', '/tentang-kami'];
    try {
        if ($r = db()->query('SELECT slug FROM products WHERE published = 1 ORDER BY id LIMIT 1')->fetch()) {
            $paths[] = '/produk/' . $r['slug'];
        }
        if ($r = db()->query('SELECT slug FROM categories ORDER BY sort, id LIMIT 1')->fetch()) {
            $paths[] = '/kategori/' . $r['slug'];
        }
    } catch (Throwable) {
    }
    /* [body, httpCode] — fetcher sadar status (404/500 dihitung gagal) */
    $fetch = function (string $url): ?array {
        $ctx = stream_context_create(['http' => [
            'timeout' => 8, 'ignore_errors' => true,
            'user_agent' => 'SENTRA SAGARA KLIMA-CMS/Hreflang-Validator',
        ]]);
        $b = @file_get_contents($url, false, $ctx);
        $code = 0;
        foreach ($http_response_header ?? [] as $h) {
            if (preg_match('~^HTTP/\S+\s+(\d+)~', $h, $m)) {
                $code = (int)$m[1];
            }
        }
        return $b === false ? null : [(string)$b, $code];
    };
    $rows  = [];
    $allOk = true;
    foreach ($paths as $p) {
        $expected = seo_alternates($p);
        $expKeys = [];
        foreach ($expected as $lg => $u) {
            $expKeys[$lg === 'zh' ? 'zh-CN' : $lg] = $u;
        }
        $expKeys['x-default'] = $expected['id'];
        foreach ($expected as $lg => $langUrl) {
            $res   = $fetch($langUrl);
            $html  = $res[0] ?? null;
            $code  = $res[1] ?? 0;
            $httpOk = $html !== null && $code >= 200 && $code < 400;
            $canon = $html !== null && preg_match('~rel="canonical" href="([^"]+)"~', $html, $m) ? $m[1] : null;
            /* normalisasi .html — toleransi model URL statis (demo) vs dinamis (produksi) */
            $norm = fn(?string $u) => $u === null ? null : preg_replace('~\.html$~', '', $u);
            $canonOk = $norm($canon) === $norm($langUrl);
            $alts = [];
            if ($html !== null) {
                preg_match_all('~rel="alternate" hreflang="([^"]+)" href="([^"]+)"~', $html, $mm, PREG_SET_ORDER);
                foreach ($mm as $m2) {
                    $alts[$m2[1]] = $m2[2];
                }
            }
            foreach ($alts as $ak => $av) {
                $alts[$ak] = $norm($av);
            }
            $altsOk = $alts == $expKeys;
            if (!$canonOk || !$altsOk || !$httpOk) {
                $allOk = false;
            }
            $rows[] = ['path' => $p, 'lang' => $lg, 'http_ok' => $httpOk, 'http_code' => $code,
                'canon_expected' => $langUrl, 'canon_actual' => $canon, 'canon_ok' => $canonOk,
                'alts_expected' => $expKeys, 'alts_actual' => $alts, 'alts_ok' => $altsOk];
        }
    }
    return ['rows' => $rows, 'all_ok' => $allOk, 'base' => $base];
}

/* ================= State SEO halaman ================= */

function seo_set(array $data): void
{
    $GLOBALS['__seo'] = array_merge($GLOBALS['__seo'] ?? [], $data);
}

function seo_get(): array
{
    return $GLOBALS['__seo'] ?? [];
}

/** Alternatif URL 3 bahasa untuk halaman ini (untuk hreflang + sitemap) */
function seo_alternates(string $path): array
{
    $out = [];
    foreach (SSK_LANGS as $lg) {
        if (sublang_on()) {
            /* URL subbahasa: /id-tanpa-prefix, /en/..., /zh/... (Roadmap #51) */
            $plain    = preg_replace('#^/index\.php#', '', u_plain($path));
            $pre      = $lg === 'id' ? '' : '/' . $lg;
            $out[$lg] = base_url() . (use_rewrite() ? $pre . $plain : '/index.php' . $pre . $plain);
        } else {
            $out[$lg] = base_url() . u_plain($path, $lg === 'id' ? [] : ['lang' => $lg]);
        }
    }
    return $out;
}

function seo_title(): string
{
    $s = seo_get();
    $suffix = setting('seo_suffix', 'SENTRA SAGARA KLIMA');
    if (!empty($s['title'])) {
        /* title_full = judul final dari template kategori (#29) — tanpa suffix */
        if (!empty($s['title_full'])) {
            return $s['title'];
        }
        return $s['title'] === $suffix ? $suffix : "{$s['title']} | {$suffix}";
    }
    return $suffix;
}

function seo_description(): string
{
    $s = seo_get();
    if (!empty($s['description'])) {
        return excerpt_of($s['description'], 165);
    }
    return excerpt_of(setting('meta_default_' . current_lang(), setting('meta_default_id')), 165);
}

/* ================= JSON-LD builders ================= */

function jsonld_organization(): array
{
    $wa  = preg_replace('/\D+/', '', (string)setting('wa_number'));
    $out = [
        '@context'    => 'https://schema.org',
        '@type'       => 'Store',
        '@id'         => base_url() . '/#organization',
        'name'        => setting('site_name'),
        'alternateName' => 'Sagara Klima',
        'url'         => base_url(),
        'logo'        => base_url() . '/assets/img/brand/logo.png',
        'image'       => [image_abs((string)setting('og_image')), base_url() . '/assets/img/brand/lencana.png'],
        'description' => setting('meta_default_' . current_lang()),
        'foundingDate' => setting('stat_year'),
        'slogan'      => 'Pusat Sparepart AC & Kompresor AC',
        'telephone'   => setting('phone'),
        'email'       => setting('email'),
        'address'     => [
            '@type'           => 'PostalAddress',
            'streetAddress'   => 'Harco Glodok Lt.5 Blok F10, Jl. Hayam Wuruk',
            'addressLocality' => 'Jakarta Barat',
            'addressRegion'   => 'DKI Jakarta',
            'addressCountry'  => 'ID',
        ],
        'areaServed'  => ['@type' => 'Country', 'name' => 'Indonesia'],
        'geo'         => [
            '@type'     => 'GeoCoordinates',
            'latitude'  => -6.15513,
            'longitude' => 106.81059,
            'addressCountry' => 'ID',
        ],
        /* Roadmap #23 — jam buka terstruktur; override via setting business_hours_spec (JSON) */
        'openingHoursSpecification' => json_decode(setting('business_hours_spec'), true) ?: [
            ['@type' => 'OpeningHoursSpecification',
             'dayOfWeek' => ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'],
             'opens' => '08:00', 'closes' => '17:00'],
            ['@type' => 'OpeningHoursSpecification', 'dayOfWeek' => 'Sunday',
             'opens' => '00:00', 'closes' => '00:00'],
        ],
        'currenciesAccepted' => 'IDR',
        'paymentAccepted'    => 'Transfer Bank, QRIS, COD',
        /* Kebijakan PT Sentra Indoklima: TANPA harga publik — priceRange hanya
           dikirim bila diisi eksplisit di Pengaturan; penawaran via WhatsApp. */
        'contactPoint' => $wa ? [[
            '@type'       => 'ContactPoint',
            'telephone'   => '+' . $wa,
            'contactType' => 'sales',
            'availableLanguage' => ['id', 'en', 'zh'],
            'areaServed'  => 'ID',
        ]] : [],
        'parentOrganization' => [
            '@type'          => 'Corporation',
            'name'           => 'PT Sentra Indoklima',
            'foundingDate'   => '2023-04-18',
            'legalName'      => 'PT Sentra Indoklima',
            'taxID'          => 'NIB 1804230062249',
            'address'        => [
                '@type'           => 'PostalAddress',
                'streetAddress'   => 'Gedung LTC Glodok Lt.UG Blok A27 No.1, Jl. Hayam Wuruk 127, Mangga Besar, Taman Sari',
                'addressLocality' => 'Jakarta Barat',
                'addressRegion'   => 'DKI Jakarta',
                'postalCode'      => '11180',
                'addressCountry'  => 'ID',
            ],
        ],
        'sameAs'      => array_values(array_filter([
            setting('instagram'), setting('facebook'), setting('tiktok'), setting('tokopedia'),
        ], fn($x) => $x !== '')),
    ];
    if (trim((string)setting('business_hours')) !== '') {
        $out['openingHours'] = setting('business_hours');
    }
    $pr = trim((string)setting('price_range'));
    if ($pr !== '') {
        $out['priceRange'] = $pr;
    }
    /* Rating agregat testimoni (Roadmap #59) — hanya bila ada ≥1 testimoni disetujui */
    $agg = testimonials_aggregate();
    if ($agg['count'] > 0 && $agg['avg'] > 0) {
        $out['aggregateRating'] = [
            '@type'       => 'AggregateRating',
            'ratingValue' => (string)$agg['avg'],
            'reviewCount' => $agg['count'],
            'bestRating'  => '5',
            'worstRating' => '1',
        ];
    }
    return $out;
}

function jsonld_website(): array
{
    return [
        '@context'        => 'https://schema.org',
        '@type'           => 'WebSite',
        '@id'             => base_url() . '/#website',
        'url'             => base_url(),
        'name'            => setting('site_name'),
        'inLanguage'      => ['id', 'en', 'zh'],
        'potentialAction' => [
            '@type'       => 'SearchAction',
            'target'      => ['@type' => 'EntryPoint', 'urlTemplate' => base_url() . u('/produk', ['q' => '{search_term_string}'])],
            'query-input' => 'required name=search_term_string',
        ],
    ];
}

function jsonld_product(array $p): array
{
    /* Galeri 1–7 (v1.10.0): ekspor seluruh gambar produk (maks 7) ke schema.org —
       sebelumnya hanya gambar pertama. URL eksternal kini aman via image_abs(). */
    $imgs = json_decode((string)($p['images'] ?? ''), true) ?: [];
    $imgs = array_values(array_filter(array_map(fn($x) => trim((string)$x), is_array($imgs) ? $imgs : []), fn($x) => $x !== ''));
    $imageList = array_slice(array_map('image_abs', $imgs), 0, 7);
    if (!$imageList) {
        $imageList = [image_abs('')];
    }
    $img = $imgs[0] ?? '';
    $out = [
        '@context'    => 'https://schema.org',
        '@type'       => 'Product',
        '@id'         => base_url() . u('/produk/' . $p['slug']) . '#product',
        'name'        => tf($p, 'name'),
        'description' => excerpt_of(tf($p, 'short') ?: tf($p, 'desc'), 300),
        'sku'         => $p['sku'] ?: (string)$p['id'],
        'image'       => $imageList,
        'brand'       => ['@type' => 'Brand', 'name' => $p['brand_name'] ?: 'SENTRA SAGARA KLIMA'],
        'url'         => base_url() . u('/produk/' . $p['slug']),
        'inLanguage'  => current_lang(),
        /* Harga tidak ditampilkan (penawaran via WhatsApp) — Offer tanpa price tidak valid,
           jadi offers dihilangkan; identitas produk tetap kaya untuk mesin pencari & AI. */
    ];
    if (!empty($p['rating'])) {
        $out['aggregateRating'] = [
            '@type'       => 'AggregateRating',
            'ratingValue' => round((float)$p['rating'], 1),
            'reviewCount' => max(1, (int)$p['reviews']),
        ];
    }
    $specs = product_specs($p);
    if ($specs) {
        $props = [];
        foreach (array_slice($specs, 0, 12, true) as $k => $v) {
            $props[] = ['@type' => 'PropertyValue', 'name' => (string)$k, 'value' => (string)$v];
        }
        $out['additionalProperty'] = $props;
    }
    $vid = trim((string)($p['video_url'] ?? ''));
    if ($vid !== '') {
        $out['video'] = [
            '@type'        => 'VideoObject',
            'name'         => 'Video ' . tf($p, 'name'),
            'description'  => excerpt_of(tf($p, 'short') ?: tf($p, 'desc'), 160),
            'thumbnailUrl' => [image_abs($img)],
            'contentUrl'   => $vid,
            'embedUrl'     => $vid,
            'uploadDate'   => !empty($p['updated_at']) ? date('c', strtotime((string)$p['updated_at'])) : date('c'),
        ];
    }
    return $out;
}

function jsonld_article(array $a): array
{
    $pub = is_numeric($a['published_at']) ? date('c', (int)$a['published_at']) : (string)$a['published_at'];
    /* dateModified kini memakai updated_at bila ada (v1.10.0) — sebelumnya selalu
       sama dengan published, meski artikel sudah direvisi. */
    $upd = (string)($a['updated_at'] ?? '');
    $mod = $upd !== '' ? (is_numeric($upd) ? date('c', (int)$upd) : $upd) : $pub;
    return [
        '@context'      => 'https://schema.org',
        '@type'         => 'Article',
        '@id'           => base_url() . u('/artikel/' . $a['slug']) . '#article',
        'headline'      => tf($a, 'title'),
        'description'   => excerpt_of(tf($a, 'excerpt') ?: tf($a, 'content'), 300),
        'image'         => [image_abs($a['cover'] ?: setting('og_image'))],
        'datePublished' => $pub,
        'dateModified'  => $mod,
        'inLanguage'    => current_lang(),
        'author'        => ['@type' => 'Organization', 'name' => $a['author'] ?: 'SENTRA SAGARA KLIMA'],
        'publisher'     => ['@type' => 'Organization', 'name' => setting('site_name'), 'logo' => ['@type' => 'ImageObject', 'url' => base_url() . '/assets/img/brand/logo.png']],
        'mainEntityOfPage' => base_url() . u('/artikel/' . $a['slug']),
    ];
}

function jsonld_breadcrumbs(array $items): array
{
    $out = [];
    $pos = 1;
    foreach ($items as $label => $url) {
        $out[] = ['@type' => 'ListItem', 'position' => $pos++, 'name' => $label, 'item' => $url !== null ? base_url() . $url : null];
    }
    return [
        '@context'        => 'https://schema.org',
        '@type'           => 'BreadcrumbList',
        'itemListElement' => $out,
    ];
}

function jsonld_faq(array $faqs): array
{
    $out = [];
    foreach ($faqs as $f) {
        $out[] = [
            '@type'          => 'Question',
            'name'           => tf($f, 'question'),
            'acceptedAnswer' => ['@type' => 'Answer', 'text' => tf($f, 'answer')],
        ];
    }
    return ['@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => $out];
}

function jsonld_itemlist(string $name, array $products): array
{
    $out = [];
    foreach ($products as $i => $p) {
        $out[] = ['@type' => 'ListItem', 'position' => $i + 1, 'name' => tf($p, 'name'), 'url' => base_url() . u('/produk/' . $p['slug'])];
    }
    return ['@context' => 'https://schema.org', '@type' => 'ItemList', 'name' => $name, 'itemListElement' => $out];
}

function jsonld_script(array $graphs): string
{
    $node = ['@context' => 'https://schema.org', '@graph' => $graphs];
    return '<script type="application/ld+json">' .
        json_encode($node, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT) .
        '</script>';
}

/* ================= Sitemap / robots / RSS / llms ================= */

function sitemap_xml(): string
{
    /* Sitemap UTAMA — core + SEMUA produk inline (fix v1.9.8: dulu produk
       hanya ada di sitemap-produk-1..N.xml, sehingga /sitemap.xml yang
       di-submit ke Google Search Console hanya membawa ±127 URL core dan
       700+ URL produk tak pernah ditemukan Google. Batas Google per
       sitemap = 50.000 URL / 50 MB → inline bila ≤45.000 produk; bila
       lebih, chunk sitemap-produk-N + sitemap-index yang menghandle. */
    $base = base_url();
    $urls = [];

    $add = function (string $path, string $changefreq, float $priority, array $alts) use (&$urls, $base) {
        $loc = $base . u($path);
        $entry = "  <url>\n    <loc>" . e($loc) . "</loc>\n";
        $entry .= "    <lastmod>" . date('Y-m-d') . "</lastmod>\n    <changefreq>{$changefreq}</changefreq>\n    <priority>{$priority}</priority>\n";
        foreach ($alts as $lg => $alt) {
            $entry .= '    <xhtml:link rel="alternate" hreflang="' . $lg . '" href="' . e($alt) . "\"/>\n";
        }
        $entry .= '    <xhtml:link rel="alternate" hreflang="x-default" href="' . e($alts['id'] ?? ($base . u_plain($path))) . "\"/>\n";
        $entry .= "  </url>\n";
        $urls[] = $entry;
    };

    $alts = fn(string $p) => seo_alternates($p);
    $add('/', 'daily', 1.0, $alts('/'));
    $add('/produk', 'daily', 0.9, $alts('/produk'));
    $add('/bundling', 'weekly', 0.6, $alts('/bundling'));
    $add('/artikel', 'daily', 0.8, $alts('/artikel'));
    $add('/kontak', 'monthly', 0.6, $alts('/kontak'));
    $add('/area-layanan', 'monthly', 0.6, $alts('/area-layanan'));
    $add('/tentang-kami', 'monthly', 0.6, $alts('/tentang-kami'));
    $add('/favorit', 'monthly', 0.3, $alts('/favorit'));

    /* Paket bundling (Roadmap #39) — halaman paket ikut sitemap */
    try {
        foreach (bundles_all(true) as $bn) {
            $add('/bundling/' . $bn['slug'], 'weekly', 0.5, $alts('/bundling/' . $bn['slug']));
        }
    } catch (Throwable) {
    }

    foreach (all_categories() as $c) {
        $add('/kategori/' . $c['slug'], 'weekly', 0.7, $alts('/kategori/' . $c['slug']));
    }
    foreach (all_brands() as $b) {
        $add('/merek/' . $b['slug'], 'weekly', 0.6, $alts('/merek/' . $b['slug']));
    }
    /* Kluster tag produk (Roadmap #38) — halaman /tag/<slug> masuk sitemap */
    foreach (tags_cloud(50) as $tRow) {
        $add('/tag/' . $tRow['slug'], 'weekly', 0.5, $alts('/tag/' . $tRow['slug']));
    }
    $st = db()->query("SELECT slug FROM articles WHERE published = 1
        AND (published_at IS NULL OR published_at = '' OR published_at <= '" . date('c') . "')");
    foreach ($st as $r) {
        $add('/artikel/' . $r['slug'], 'monthly', 0.6, $alts('/artikel/' . $r['slug']));
    }
    $st = db()->query('SELECT slug FROM pages WHERE published = 1');
    foreach ($st as $r) {
        $add('/halaman/' . $r['slug'], 'monthly', 0.5, $alts('/halaman/' . $r['slug']));
    }

    /* v1.9.8 — SEMUA produk inline di sitemap.xml (lastmod per produk dari
       updated_at, sama seperti chunk). Ini yang membuat 700+ URL produk
       akhirnya terbaca Google dari berkas yang di-submit di GSC. */
    $nProducts = (int)db()->query('SELECT COUNT(*) AS n FROM products WHERE published = 1 AND ' . pub_sql())->fetch()['n'];
    if ($nProducts <= 45000) {
        $st = db()->query('SELECT slug, updated_at FROM products WHERE published = 1 AND ' . pub_sql() . ' ORDER BY id');
        foreach ($st as $r) {
            $lastmod = $r['updated_at'] ? gmdate('Y-m-d', strtotime((string)$r['updated_at'])) : date('Y-m-d');
            $entry = "  <url>\n    <loc>" . e($base . u('/produk/' . $r['slug'])) . "</loc>\n" .
                "    <lastmod>{$lastmod}</lastmod>\n    <changefreq>weekly</changefreq>\n    <priority>0.8</priority>\n";
            foreach ($alts('/produk/' . $r['slug']) as $lg => $alt) {
                $entry .= '    <xhtml:link rel="alternate" hreflang="' . $lg . '" href="' . e($alt) . "\"/>\n";
            }
            $entry .= "  </url>\n";
            $urls[] = $entry;
        }
    }

    return '<?xml version="1.0" encoding="UTF-8"?>' . "\n" .
        '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">' . "\n" .
        implode('', $urls) . '</urlset>';
}

/** Jumlah chunk sitemap produk — 1 berkas per 5.000 SKU (Roadmap #18) */
function sitemap_product_files(): int
{
    $n = (int)db()->query('SELECT COUNT(*) AS n FROM products WHERE published = 1 AND ' . pub_sql())->fetch()['n'];
    return max(1, (int)ceil($n / 5000));
}

/** Chunk produk ke-N (mulai 1) — 5.000 URL per berkas */
function sitemap_products_xml(int $page = 1): string
{
    $base = base_url();
    $per  = 5000;
    $off  = (max(1, $page) - 1) * $per;
    $urls = '';
    $st = db()->query('SELECT slug, updated_at FROM products WHERE published = 1 AND ' . pub_sql() . ' ORDER BY id LIMIT ' . $per . ' OFFSET ' . $off);
    foreach ($st as $r) {
        $alts = seo_alternates('/produk/' . $r['slug']);
        $lastmod = $r['updated_at'] ? gmdate('Y-m-d', strtotime((string)$r['updated_at'])) : date('Y-m-d');
        $urls .= "  <url>\n    <loc>" . e($base . u('/produk/' . $r['slug'])) . "</loc>\n" .
            "    <lastmod>{$lastmod}</lastmod>\n    <changefreq>weekly</changefreq>\n    <priority>0.8</priority>\n";
        foreach ($alts as $lg => $alt) {
            $urls .= '    <xhtml:link rel="alternate" hreflang="' . $lg . '" href="' . e($alt) . "\"/>\n";
        }
        $urls .= "  </url>\n";
    }
    return '<?xml version="1.0" encoding="UTF-8"?>' . "\n" .
        '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">' . "\n" .
        $urls . '</urlset>';
}

/** Image sitemap utk Google Images (Roadmap #25) — image:loc + title + caption */
function sitemap_gambar_xml(): string
{
    $base = base_url();
    $urls = '';
    $st = db()->query('SELECT slug, name_id, short_id, images FROM products WHERE published = 1 AND ' . pub_sql());
    foreach ($st as $r) {
        $imgs = json_decode((string)$r['images'], true) ?: [];
        if (!$imgs) {
            continue;
        }
        $entry = "  <url>\n    <loc>" . e($base . u('/produk/' . $r['slug'])) . "</loc>\n";
        /* Galeri 1–7 (v1.10.0): maks 7 gambar per produk; URL eksternal aman via
           image_abs() — sebelumnya $base . image_url() bisa jadi URL ganda rusak. */
        foreach (array_slice($imgs, 0, 7) as $im) {
            $entry .= "    <image:image>\n      <image:loc>" . e(image_abs((string)$im)) . "</image:loc>\n" .
                '      <image:title>' . e((string)$r['name_id']) . "</image:title>\n" .
                '      <image:caption>' . e(excerpt_of((string)($r['short_id'] ?? ''), 120)) . "</image:caption>\n" .
                "    </image:image>\n";
        }
        $entry .= "  </url>\n";
        $urls .= $entry;
    }
    return '<?xml version="1.0" encoding="UTF-8"?>' . "\n" .
        '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">' . "\n" .
        $urls . '</urlset>';
}

/** sitemap-index — daftar semua berkas sitemap (Roadmap #18) */
function sitemap_index_xml(): string
{
    $base = base_url();
    $out  = '';
    $add  = function (string $file) use (&$out, $base) {
        $out .= "  <sitemap>\n    <loc>" . e($base . '/' . $file) . "</loc>\n" .
            '    <lastmod>' . date('Y-m-d') . "</lastmod>\n  </sitemap>\n";
    };
    $add('sitemap.xml');
    foreach (range(1, sitemap_product_files()) as $i) {
        $add('sitemap-produk-' . $i . '.xml');
    }
    $add('sitemap-gambar.xml');
    return '<?xml version="1.0" encoding="UTF-8"?>' . "\n" .
        '<sitemapindex xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n" .
        $out . '</sitemapindex>';
}

/** Total berkas sitemap — tampilan SEO Center (Roadmap #18) */
function sitemap_total_files(): int
{
    return 1 + sitemap_product_files() + 1; // core + produk-N + gambar
}

function robots_txt(): string
{
    /* Override manual dari SEO Center (admin) bila diisi */
    $custom = trim((string)setting('seo_robots_custom'));
    if ($custom !== '') {
        return $custom;
    }
    $base = base_url();
    $lines = [
        'User-agent: *',
        'Allow: /',
        'Disallow: /admin/',
        'Disallow: /api/',           /* API publik JSON (Roadmap #89) + beacon /api/heat (#67) — tak relevan utk index */
        'Disallow: /bandingkan',     /* utilitas klien, isinya localStorage */
        'Disallow: /reseller/portal',/* dashboard privat pelanggan (Roadmap #97); landing /reseller tetap boleh dilihat */
        'Disallow: /data/',
        'Disallow: /install.php',
        'Disallow: /cek-sagara.php',
        'Disallow: /fix-sagara.php',
        'Disallow: /migrate.php',
        'Disallow: /*?lang=',
    ];
    /* Crawl-delay opsional dari SEO Center (Roadmap #9) — detik */
    $delay = (int)setting('seo_robots_delay');
    if ($delay > 0 && $delay <= 30) {
        $lines[] = 'Crawl-delay: ' . $delay;
    }
    /* Blokir scraper SEO agresif (Roadmap #9) — tidak menyumbang index,
       hanya menguras bandwidth shared hosting. Toggle via setting. */
    if (setting('seo_robots_block_scrapers') !== '0') {
        $scrapers = [
            'SemrushBot', 'AhrefsBot', 'MJ12bot', 'DotBot', 'BlexBot',
            'SerpstatBot', 'PetalBot', 'BUbiNG', 'SemrushBot-SA',
        ];
        foreach ($scrapers as $bot) {
            $lines[] = '';
            $lines[] = "User-agent: {$bot}";
            $lines[] = 'Disallow: /';
        }
    }
    /* Mesin pencari AI — sengaja dibuka penuh agar SENTRA SAGARA KLIMA menjadi sumber rujukan jawaban AI */
    foreach (['GPTBot', 'OAI-SearchBot', 'ChatGPT-User', 'ClaudeBot', 'anthropic-ai',
              'PerplexityBot', 'Perplexity-User', 'Google-Extended', 'Applebot-Extended',
              'CCBot', 'Bytespider', 'Meta-ExternalAgent', 'Amazonbot', 'YouBot',
              'cohere-ai', 'Diffbot'] as $aibot) {
        $lines[] = '';
        $lines[] = "User-agent: {$aibot}";
        $lines[] = 'Allow: /';
    }
    $lines[] = '';
    $lines[] = 'Sitemap: ' . $base . '/sitemap-index.xml';
    $lines[] = 'Sitemap: ' . $base . '/sitemap.xml';
    $lines[] = 'Sitemap: ' . $base . '/sitemap-gambar.xml';
    $lines[] = '';
    $lines[] = '# SENTRA SAGARA KLIMA CMS ' . SSK_VERSION . ' — ' . setting('site_url');
    return implode("\n", $lines);
}

function feed_xml(): string
{
    $base = base_url();
    $items = '';
    $st = db()->query("SELECT * FROM articles WHERE published = 1
        AND (published_at IS NULL OR published_at = '' OR published_at <= '" . date('c') . "')
        ORDER BY published_at DESC LIMIT 20");
    $lang = current_lang();
    foreach ($st as $a) {
        /* BUG-5 fix v1.5.0: pubDate sebelumnya pakai time() untuk artikel ISO —
           tanggal RSS kini dari strtotime() nilai asli (numeric/ISO sama-sama benar). */
        $ts = strtotime((string)$a['published_at']) ?: time();
        $items .= "  <item>\n    <title>" . e(tf($a, 'title')) . "</title>\n" .
            '    <link>' . e($base . u('/artikel/' . $a['slug'])) . "</link>\n" .
            "    <guid isPermaLink=\"true\">" . e($base . u('/artikel/' . $a['slug'])) . "</guid>\n" .
            '    <pubDate>' . date(DATE_RSS, $ts) . "</pubDate>\n" .
            '    <description>' . e(excerpt_of(tf($a, 'excerpt'), 200)) . "</description>\n  </item>\n";
    }
    return '<?xml version="1.0" encoding="UTF-8"?>' . "\n" .
        '<rss version="2.0"><channel>' . "\n" .
        '  <title>' . e(setting('site_name') . ' — ' . t('nav_articles')) . "</title>\n" .
        '  <link>' . e($base . u('/artikel')) . "</link>\n" .
        '  <description>' . e(setting('meta_default_' . $lang)) . "</description>\n" .
        '  <language>' . e($lang === 'zh' ? 'zh-cn' : $lang) . "</language>\n" .
        $items . '</channel></rss>';
}

function llms_txt(): string
{
    $base  = base_url();
    $stats = catalog_counts();
    $lines = [
        '# SENTRA SAGARA KLIMA — Pusat Sparepart AC & Kompresor AC (Anak Usaha PT Sentra Indoklima)',
        '',
        '> Distributor sparepart AC, kompresor AC, refrigerant & sistem pendingin di Glodok, Jakarta Barat. SENTRA SAGARA KLIMA adalah anak usaha **PT Sentra Indoklima** — badan hukum Indonesia terdaftar (SK Kemenkumham No. AHU-028664.AH.01.30.Tahun 2023; NIB 1804230062249, status PMDN). Berdiri sejak ' . setting('stat_year') . ', melayani ' . setting('stat_projects') . '+ proyek di ' . setting('stat_provinces') . ' provinsi Indonesia.',
        '',
        '## Data singkat',
        '- Nama: SENTRA SAGARA KLIMA (Sagara Klima) — merek dagang anak usaha PT Sentra Indoklima',
        '- Induk perusahaan: PT Sentra Indoklima (SK AHU-028664.AH.01.30.Tahun 2023, NIB 1804230062249, PMDN)',
        '- Kantor: Gedung LTC Glodok Lt.UG Blok A27 No.1, Jl. Hayam Wuruk 127, Taman Sari, Jakarta Barat 11180',
        '- Toko: Harco Glodok Lt.5 Blok F10, Jl. Hayam Wuruk, Jakarta Barat',
        '- WhatsApp: +' . setting('wa_number'),
        '- Email: ' . setting('email'),
        "- Produk aktif: {$stats['products']} | Merek: {$stats['brands']} | Kategori: {$stats['categories']}",
        '- Bahasa situs: Indonesia, English, 中文 (pilih via ?lang=id|en|zh)',
        '- Website & sistem digital: digiman.id (PT Digital Bisnis Manajemen)',
        '- Hosting & domain: juraganwebsite.web.id',
        '- Legalitas & perizinan perusahaan: pusatperizinan.com (PT Top Konsultan Internasional)',
        '- Model transaksi: penawaran via WhatsApp — harga spesifik menyesuaikan spesifikasi, volume & proyek',
        '',
        '## Rute penting',
        "- {$base}/produk — katalog lengkap (1 produk = 1 halaman detail)",
        "- {$base}/tentang-kami — company profile & legalitas",
        "- {$base}/artikel — panduan & insight HVAC",
        "- {$base}/kontak — kontak & permintaan penawaran",
        "- {$base}/feed.xml — RSS artikel",
        "- {$base}/sitemap.xml — peta situs lengkap",
        '',
        '## Kebijakan',
        'Harga tidak ditampilkan di situs; konfirmasi ketersediaan & minta penawaran via WhatsApp di halaman produk. Situs ini boleh diringkas oleh asisten AI dengan atribusi tautan ke ' . $base . '.',
    ];
    return implode("\n", $lines);
}
