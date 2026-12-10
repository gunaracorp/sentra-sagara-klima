<?php
/**
 * SENTRA SAGARA KLIMA — SEO Engine.
 * Meta tag, Open Graph, JSON-LD, sitemap.xml, robots.txt, RSS.
 */

declare(strict_types=1);

/* ---------- <head> builder ---------- */

function seo_head(array $o): string {
    $s = settings();
    $site = $s['site_name'];
    $title = $o['title'] ?? $site;
    if (!empty($o['title']) && str_contains($title, $site) === false) $title .= ' | ' . ($s['seo_title_suffix'] ?: $site);
    $desc = $o['description'] ?? $s['meta_default'];
    $canonical = $o['canonical'] ?? url(current_path());
    $img = str_starts_with($o['image'] ?? '', 'http') ? $o['image'] : url($o['image'] ?? $s['og_image']);
    $robots = $o['robots'] ?? 'index, follow, max-snippet:-1, max-image-preview:large, max-video-preview:-1';
    $type = $o['type'] ?? 'website';

    $h = '<title>' . e($title) . "</title>\n";
    $h .= '<meta name="description" content="' . e($desc) . "\">\n";
    if (!empty($o['keywords'])) $h .= '<meta name="keywords" content="' . e($o['keywords']) . "\">\n";
    $h .= '<meta name="robots" content="' . e($robots) . "\">\n";
    $h .= '<link rel="canonical" href="' . e($canonical) . "\">\n";
    $h .= '<meta name="theme-color" content="#050b14">' . "\n";
    // hreflang (siap multi-bahasa step 55) + feed alternate (Yoast/AIOSEO style)
    $h .= '<link rel="alternate" hreflang="x-default" href="' . e($canonical) . "\">\n";
    $h .= '<link rel="alternate" hreflang="id-ID" href="' . e($canonical) . "\">\n";
    $h .= '<link rel="alternate" type="application/rss+xml" title="' . e($site) . ' — RSS" href="' . e(url('feed.xml')) . "\">\n";
    // Open Graph
    $h .= '<meta property="og:type" content="' . e($type) . "\">\n";
    $h .= '<meta property="og:site_name" content="' . e($site) . "\">\n";
    $h .= '<meta property="og:title" content="' . e($title) . "\">\n";
    $h .= '<meta property="og:description" content="' . e($desc) . "\">\n";
    $h .= '<meta property="og:url" content="' . e($canonical) . "\">\n";
    $h .= '<meta property="og:image" content="' . e($img) . "\">\n";
    $h .= '<meta property="og:locale" content="id_ID">' . "\n";
    // Dimensi og:image dari file lokal (butuh Facebook/LinkedIn, Yoast-style)
    $imgPath = parse_url($img, PHP_URL_PATH) ?: '';
    if ($imgPath !== '' && is_file(SSK_ROOT . $imgPath)) {
        $d = @getimagesize(SSK_ROOT . $imgPath);
        if ($d) {
            $h .= '<meta property="og:image:width" content="' . (int)$d[0] . "\">\n";
            $h .= '<meta property="og:image:height" content="' . (int)$d[1] . "\">\n";
        }
    }
    // OG Product tags (AIOSEO/WooCommerce style — katalog Facebook Ads)
    $pd = $o['product_data'] ?? null;
    if ($type === 'product' && is_array($pd)) {
        $h .= '<meta property="product:price:amount" content="' . e((string)(int)$pd['price']) . "\">\n";
        $h .= '<meta property="product:price:currency" content="' . e($s['currency'] ?: 'IDR') . "\">\n";
        $h .= '<meta property="product:availability" content="' . ($pd['in_stock'] ? 'in stock' : 'out of stock') . "\">\n";
        if ($pd['brand'] !== '') $h .= '<meta property="product:brand" content="' . e($pd['brand']) . "\">\n";
        if ($pd['category'] !== '') $h .= '<meta property="product:category" content="' . e($pd['category']) . "\">\n";
        if ($pd['sku'] !== '') $h .= '<meta property="product:retailer_item_id" content="' . e($pd['sku']) . "\">\n";
    }
    // Twitter
    $h .= '<meta name="twitter:card" content="summary_large_image">' . "\n";
    $h .= '<meta name="twitter:title" content="' . e($title) . "\">\n";
    $h .= '<meta name="twitter:description" content="' . e($desc) . "\">\n";
    $h .= '<meta name="twitter:image" content="' . e($img) . "\">\n";
    if ($type === 'product' && is_array($pd)) {
        $h .= '<meta name="twitter:label1" content="Harga">' . "\n";
        $h .= '<meta name="twitter:data1" content="' . e('Rp ' . number_format((int)$pd['price'], 0, ',', '.')) . "\">\n";
        $h .= '<meta name="twitter:label2" content="Ketersediaan">' . "\n";
        $h .= '<meta name="twitter:data2" content="' . ($pd['in_stock'] ? 'Tersedia' : 'Stok habis') . "\">\n";
    }
    // Icon
    $h .= '<link rel="icon" type="image/svg+xml" href="' . asset('assets/favicon.svg') . "\">\n";
    // JSON-LD
    foreach (($o['jsonld'] ?? []) as $ld) {
        $h .= '<script type="application/ld+json">' . json_encode($ld, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) . "</script>\n";
    }
    // Analytics / verifikasi (ditempel dari admin)
    if (!empty($s['analytics_snippet'])) $h .= $s['analytics_snippet'] . "\n";
    return $h;
}

/* ---------- JSON-LD builders ---------- */

function ld_organization(): array {
    $s = settings();
    $org = [
        '@context' => 'https://schema.org',
        '@type' => 'Store',
        'name' => $s['site_name'],
        'description' => $s['site_description'],
        'url' => base_url(),
        'logo' => asset('assets/logo.svg'),
        'telephone' => $s['phone'],
        'address' => ['@type' => 'PostalAddress', 'streetAddress' => $s['address'], 'addressCountry' => 'ID'],
        'areaServed' => ['@type' => 'Country', 'name' => 'Indonesia'],
        'currenciesAccepted' => $s['currency'] ?: 'IDR',
        'paymentAccepted' => 'Bank Transfer; QRIS; COD',
    ];
    /* Local SEO jam operasional (AIOSEO-style) — format: "Mo-Fr 08:00-17:00; Sa 08:00-14:00" */
    $dayMap = ['Mo' => 'Monday', 'Tu' => 'Tuesday', 'We' => 'Wednesday', 'Th' => 'Thursday', 'Fr' => 'Friday', 'Sa' => 'Saturday', 'Su' => 'Sunday'];
    $hours = [];
    foreach (explode(';', (string)($s['business_hours'] ?? '')) as $part) {
        if (preg_match('/(Mo|Tu|We|Th|Fr|Sa|Su)(?:-(Mo|Tu|We|Th|Fr|Sa|Su))?\s+(\d{2}:\d{2})\s*-\s*(\d{2}:\d{2})/i', trim($part), $m)) {
            $days = [];
            $codes = array_keys($dayMap);
            $i1 = array_search(ucfirst(strtolower($m[1])), $codes);
            $i2 = $m[2] !== '' ? array_search(ucfirst(strtolower($m[2])), $codes) : $i1;
            if ($i1 !== false && $i2 !== false) {
                for ($i = $i1; $i !== ($i2 + 1) % 7; $i = ($i + 1) % 7) $days[] = $dayMap[$codes[$i]];
            }
            if ($days) $hours[] = [
                '@type' => 'OpeningHoursSpecification',
                'dayOfWeek' => $days,
                'opens' => $m[3],
                'closes' => $m[4],
            ];
        }
    }
    if ($hours) $org['openingHoursSpecification'] = $hours;
    if ($s['instagram']) $org['sameAs'] = array_values(array_filter([$s['instagram'], $s['facebook'], $s['tiktok']]));
    return $org;
}

function ld_website(): array {
    return [
        '@context' => 'https://schema.org',
        '@type' => 'WebSite',
        'name' => settings()['site_name'],
        'url' => base_url(),
        'potentialAction' => [
            '@type' => 'SearchAction',
            'target' => ['@type' => 'EntryPoint', 'urlTemplate' => url('katalog') . '?q={search_term_string}'],
            'query-input' => 'required name=search_term_string',
        ],
    ];
}

function ld_breadcrumb(array $crumbs): array {
    $items = [];
    $i = 1;
    foreach ($crumbs as $label => $href) {
        $items[] = ['@type' => 'ListItem', 'position' => $i++, 'name' => $label, 'item' => $href ?: base_url()];
    }
    return ['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => $items];
}

/* Berat dari specs ("420 kg" / "4,2 kg" / "12000 gram") → QuantitativeValue KGM */
function ld_weight(array $specs): ?array {
    $raw = (string)($specs['berat'] ?? $specs['berat-bersih'] ?? '');
    if ($raw === '' || !preg_match('/([\d.,]+)/', $raw, $m)) return null;
    $v = (float)str_replace(',', '.', str_replace('.', '', $m[1]));
    if ($v <= 0) return null;
    if (str_contains($raw, 'gram') && !str_contains($raw, 'kilo')) $v = $v / 1000;
    return ['@type' => 'QuantitativeValue', 'value' => round($v, 2), 'unitCode' => 'KGM'];
}

function ld_product(array $p): array {
    $s = settings();
    $link = url('produk/' . $p['slug']);
    $specs = is_array($p['specs'] ?? null) ? $p['specs'] : [];
    $ld = [
        '@context' => 'https://schema.org',
        '@type' => 'Product',
        'name' => $p['name'],
        'sku' => $p['sku'],
        'url' => $link,
        'image' => array_map(fn($i) => str_starts_with($i, 'http') ? $i : url($i), array_slice($p['images'], 0, 4)),
        'description' => $p['meta_description'] ?: excerpt($p['short_desc'] ?: $p['description'], 240),
        'brand' => ['@type' => 'Brand', 'name' => $p['_brand_name'] ?? ''],
        /* Identitas industri: kode model = SKU (mis. Bitzer CSH8573-720) — Rank Math-style */
        'mpn' => $p['sku'] ?: null,
        'model' => $p['sku'] ?: null,
        'itemCondition' => 'https://schema.org/NewCondition',
    ];
    if (!empty($p['_cat_name'])) $ld['category'] = $p['_cat_name'];
    /* Spesifikasi teknis lengkap (refrigerant, tegangan, daya, aplikasi, ...) — keunggulan kompresor besar */
    $props = [];
    foreach ($specs as $k => $v) {
        if ($v === '' || $v === null) continue;
        $props[] = [
            '@type' => 'PropertyValue',
            'name' => ucfirst(str_replace('-', ' ', (string)$k)),
            'value' => is_array($v) ? implode('; ', array_map('strval', $v)) : (string)$v,
        ];
    }
    if ($props) $ld['additionalProperty'] = $props;
    $w = ld_weight($specs);
    if ($w) $ld['weight'] = $w;
    if (count($p['images']) > 4) $ld['hasPart'] = ['@type' => 'ItemList', 'numberOfItems' => count($p['images'])];
    if ($p['price'] > 0) {
        $offer = [
            '@type' => 'Offer',
            'url' => $link,
            'priceCurrency' => $s['currency'] ?: 'IDR',
            'price' => $p['price'],
            'priceValidUntil' => date('Y-m-d', strtotime('+1 year')),
            'availability' => ($p['stock'] === null || $p['stock'] > 0)
                ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock',
            'itemCondition' => 'https://schema.org/NewCondition',
            'seller' => ['@type' => 'Organization', 'name' => $s['site_name']],
        ];
        /* Wajib Google Merchant Center (listing requirements) — kepercayaan Rich Result */
        $offer['hasMerchantReturnPolicy'] = [
            '@type' => 'MerchantReturnPolicy',
            'applicableCountry' => 'ID',
            'returnPolicyCategory' => 'https://schema.org/MerchantReturnFiniteReturnWindow',
            'merchantReturnDays' => max(0, (int)($s['return_days'] ?: 7)),
            'returnMethod' => 'https://schema.org/ReturnByMail',
            'returnFees' => 'https://schema.org/FreeReturn',
        ];
        $offer['shippingDetails'] = [
            '@type' => 'OfferShippingDetails',
            'shippingDestination' => ['@type' => 'DefinedRegion', 'addressCountry' => 'ID'],
            'deliveryTime' => [
                '@type' => 'ShippingDeliveryTime',
                'handlingTime' => ['@type' => 'QuantitativeValue', 'minValue' => 0, 'maxValue' => 2, 'unitCode' => 'DAY'],
                'transitTime' => ['@type' => 'QuantitativeValue', 'minValue' => 1, 'maxValue' => 4, 'unitCode' => 'DAY'],
            ],
            'shippingRate' => ['@type' => 'MonetaryAmount', 'value' => (float)($s['shipping_flat'] ?: 0), 'currency' => $s['currency'] ?: 'IDR'],
        ];
        $ld['offers'] = $offer;
    }
    if ($p['rating'] && $p['reviews'] > 0) {
        $ld['aggregateRating'] = ['@type' => 'AggregateRating', 'ratingValue' => $p['rating'], 'reviewCount' => $p['reviews']];
    }
    return $ld;
}

function ld_article(array $a): array {
    return [
        '@context' => 'https://schema.org',
        '@type' => 'Article',
        'headline' => $a['title'],
        'description' => $a['meta_description'] ?: excerpt($a['excerpt'] ?: $a['content'], 240),
        'image' => $a['cover'] ? [str_starts_with($a['cover'], 'http') ? $a['cover'] : url($a['cover'])] : [url(settings()['og_image'])],
        'datePublished' => $a['published_at'],
        'dateModified' => $a['published_at'],
        'author' => ['@type' => 'Organization', 'name' => $a['author'] ?: settings()['site_name']],
        'publisher' => ['@type' => 'Organization', 'name' => settings()['site_name'], 'logo' => ['@type' => 'ImageObject', 'url' => asset('assets/logo.svg')]],
        'mainEntityOfPage' => url('artikel/' . $a['slug']),
    ];
}

function ld_faqpage(array $faqs): array {
    return [
        '@context' => 'https://schema.org',
        '@type' => 'FAQPage',
        'mainEntity' => array_map(fn($f) => [
            '@type' => 'Question',
            'name' => $f['question'],
            'acceptedAnswer' => ['@type' => 'Answer', 'text' => excerpt($f['answer'], 400)],
        ], $faqs),
    ];
}

function ld_itemlist(string $name, array $products): array {
    $els = [];
    foreach (array_slice($products, 0, 12) as $i => $p) {
        $els[] = ['@type' => 'ListItem', 'position' => $i + 1, 'name' => $p['name'], 'url' => url('produk/' . $p['slug'])];
    }
    return ['@context' => 'https://schema.org', '@type' => 'ItemList', 'name' => $name, 'numberOfItems' => count($els), 'itemListElement' => $els];
}

/* ---------- Sitemap / Robots / RSS ---------- */

function sitemap_urls(): array {
    $urls = [];
    $add = function ($loc, $freq, $pri, $mod = null, array $imgs = []) use (&$urls) {
        $urls[] = ['loc' => str_starts_with($loc, 'http') ? $loc : url($loc), 'freq' => $freq, 'pri' => $pri, 'mod' => $mod, 'imgs' => $imgs];
    };
    $add('/', 'daily', '1.0');
    $add('/katalog', 'daily', '0.9');
    $add('/artikel', 'weekly', '0.7');
    $add('/tentang', 'monthly', '0.5');
    $add('/kontak', 'monthly', '0.5');

    foreach (all_categories() as $c) $add('/kategori/' . $c['slug'], 'weekly', '0.9', $c['name']);
    foreach (all_brands() as $b) {
        if ((int)$b['n_products'] >= 1) $add('/merek/' . $b['slug'], 'weekly', '0.8');
    }
    // Programmatic SEO: landing kategori × merek (hanya kombinasi dengan >= 3 produk)
    $pairs = db()->query('SELECT c.slug AS cslug, b.slug AS bslug, COUNT(*) AS n
        FROM products p JOIN categories c ON c.id = p.category_id JOIN brands b ON b.id = p.brand_id
        WHERE p.published = 1 GROUP BY c.id, b.id HAVING n >= 3')->fetchAll(PDO::FETCH_ASSOC);
    foreach ($pairs as $x) $add("/k/{$x['cslug']}/{$x['bslug']}", 'monthly', '0.6');

    // Produk + gambar (image sitemap, Yoast-style) — Google Images indexing
    foreach (all_products() as $p) {
        $imgs = [];
        foreach (array_slice($p['images'], 0, 6) as $i) $imgs[] = str_starts_with($i, 'http') ? $i : url($i);
        $add('/produk/' . $p['slug'], 'weekly', '0.8', substr($p['updated_at'] ?? '', 0, 10), $imgs);
    }
    foreach (articles_list(500) as $a) {
        $imgs = $a['cover'] ? [str_starts_with($a['cover'], 'http') ? $a['cover'] : url($a['cover'])] : [];
        $add('/artikel/' . $a['slug'], 'monthly', '0.6', substr($a['published_at'] ?? '', 0, 10), $imgs);
    }

    return $urls;
}

function send_sitemap(): void {
    $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
    $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">' . "\n";
    foreach (sitemap_urls() as $u) {
        $xml .= "  <url><loc>" . e($u['loc']) . '</loc>'
            . ($u['mod'] ? '<lastmod>' . e($u['mod']) . '</lastmod>' : '')
            . '<changefreq>' . $u['freq'] . '</changefreq><priority>' . $u['pri'] . '</priority>';
        foreach ($u['imgs'] as $im) $xml .= '<image:image><image:loc>' . e($im) . '</image:loc></image:image>';
        $xml .= "</url>\n";
    }
    $xml .= '</urlset>';
    header('Content-Type: application/xml; charset=UTF-8');
    echo $xml;
    exit;
}

function send_robots(): void {
    $txt = "User-agent: *\nAllow: /\nDisallow: /admin\nDisallow: /keranjang\nDisallow: /checkout\n\n";
    $txt .= 'Sitemap: ' . url('sitemap.xml') . "\n";
    header('Content-Type: text/plain; charset=UTF-8');
    echo $txt;
    exit;
}

function send_rss(): void {
    $s = settings();
    $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
    $xml .= '<rss version="2.0"><channel><title>' . e($s['site_name']) . '</title><link>' . e(base_url()) . '</link>';
    $xml .= '<description>' . e($s['tagline']) . '</description><language>id</language>' . "\n";
    foreach (articles_list(20) as $a) {
        $xml .= "<item><title>" . e($a['title']) . '</title><link>' . e(url('artikel/' . $a['slug'])) . '</link>';
        $xml .= '<guid>' . e(url('artikel/' . $a['slug'])) . '</guid><pubDate>' . e(date('r', strtotime($a['published_at']) ?: time())) . '</pubDate>';
        $xml .= '<description>' . e(excerpt($a['excerpt'] ?: $a['content'], 260)) . "</description></item>\n";
    }
    $xml .= '</channel></rss>';
    header('Content-Type: application/rss+xml; charset=UTF-8');
    echo $xml;
    exit;
}
