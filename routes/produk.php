<?php // /produk/{slug} — halaman detail produk
$p = get_product($seg[1] ?? '');
if (!$p) { http_response_code(404); page('404', [], ['title' => 'Produk tidak ditemukan', 'robots' => 'noindex']); exit; }

$related = related_products($p, 8);
$wa = setting('wa_number');
if ($wa) {
    $waText = "Halo, saya mau tanya produk:\n" . $p['name'] . "\nSKU: " . $p['sku'] . "\n" . url('produk/' . $p['slug']);
    $waUrl = wa_link($wa, $waText);
} else $waUrl = null;

$crumbs = ['Beranda' => '', 'Katalog' => url('katalog')];
if ($p['_cat_slug']) $crumbs[$p['_cat_name'] ?? 'Kategori'] = url('kategori/' . $p['_cat_slug']);
$crumbs[$p['_brand_name'] ?? 'Merek'] = $p['_brand_slug'] ? url('merek/' . $p['_brand_slug']) : '';
$crumbs[$p['name']] = url('produk/' . $p['slug']);

/* Dynamic remarketing data (step 81) — dibaca tracking_head() di layout */
$GLOBALS['SSK_TRACK_PRODUCT'] = ['sku' => $p['sku'], 'slug' => $p['slug'], 'name' => $p['name'], 'price' => $p['price'], 'brand' => $p['_brand_name'] ?? '', 'cat' => $p['_cat_name'] ?? ''];

page('produk', ['p' => $p, 'related' => $related, 'waUrl' => $waUrl, 'crumbs' => $crumbs], [
    'title' => $p['meta_title'] ?: $p['name'],
    'description' => $p['meta_description'] ?: excerpt($p['short_desc'] ?: $p['description'], 158),
    'image' => $p['images'][0],
    'type' => 'product',
    'keywords' => implode(', ', array_filter([
        $p['name'], $p['sku'], $p['_brand_name'] ?? '',
        trim(($p['_brand_name'] ?? '') . ' ' . ($p['_cat_name'] ?? '')),
        'kompresor ' . ($p['_brand_name'] ?? ''),
        'jual spare part HVAC Indonesia',
    ])),
    'product_data' => [
        'price' => $p['price'],
        'in_stock' => ($p['stock'] === null || $p['stock'] > 0),
        'brand' => $p['_brand_name'] ?? '',
        'category' => $p['_cat_name'] ?? '',
        'sku' => $p['sku'],
    ],
    'jsonld' => [ld_product($p), ld_breadcrumb($crumbs)],
]);
