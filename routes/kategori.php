<?php // /kategori/{slug}
$cat = get_category($seg[1] ?? '');
if (!$cat) { http_response_code(404); page('404', [], ['title' => 'Kategori tidak ditemukan', 'robots' => 'noindex']); exit; }

$f = [
    'q' => is_string($_GET['q'] ?? '') ? $_GET['q'] : '', 'cat' => [$cat['slug']],
    'brand' => isset($_GET['brand']) && is_array($_GET['brand']) ? $_GET['brand'] : [],
    'min' => is_string($_GET['min'] ?? '') ? $_GET['min'] : '',
    'max' => is_string($_GET['max'] ?? '') ? $_GET['max'] : '',
    'sort' => is_string($_GET['sort'] ?? '') ? $_GET['sort'] : '',
    'page' => (int)($_GET['page'] ?? 1), 'per' => 24,
];
foreach ($_GET as $k => $v) if (str_starts_with($k, 's_') && is_string($v)) $f[$k] = $v;
$result = catalog_search($f);
$pager = paginate($result['total'], $result['per'], $f['page']);

page('kategori', ['cat' => $cat, 'f' => $f, 'r' => $result, 'pager' => $pager], [
    'title' => $cat['name'] . ' — Kategori Produk',
    'description' => $cat['description'] ?: ('Koleksi ' . mb_strtolower($cat['name']) . ' lengkap dengan harga bersaing dan garansi resmi. ' . $result['total'] . ' produk tersedia.'),
    'jsonld' => [ld_breadcrumb(['Beranda' => '', $cat['name'] => url('kategori/' . $cat['slug'])]),
                  ld_itemlist('Kategori ' . $cat['name'], $result['items'])],
]);
