<?php // /katalog — katalog lengkap + filter facet
/* Coerce scalar: ?q[]=x dkk harus 500-free (TypeError pada trim()/e() array) */
$sget = fn(string $k): string => is_string($_GET[$k] ?? '') ? $_GET[$k] : '';
$arr = fn(string $k): array => isset($_GET[$k]) && is_array($_GET[$k]) ? $_GET[$k] : [];
$f = [
    'q' => $sget('q'),
    'brand' => $arr('brand'),
    'cat' => $arr('cat'),
    'min' => $sget('min'),
    'max' => $sget('max'),
    'sort' => $sget('sort'),
    'page' => (int)($_GET['page'] ?? 1),
    'per' => 24,
];
foreach ($_GET as $k => $v) if (str_starts_with($k, 's_') && is_string($v)) $f[$k] = $v;

$result = catalog_search($f);
$pager = paginate($result['total'], $result['per'], $f['page']);

$activeDesc = [];
if ($f['q']) $activeDesc[] = 'pencarian "' . $f['q'] . '"';

page('katalog', ['f' => $f, 'r' => $result, 'pager' => $pager, 'activeDesc' => $activeDesc], [
    'title' => 'Katalog Produk — Kompresor, AC & Spare Part',
    'description' => 'Telusuri ' . $result['total'] . ' produk: kompresor AC, spare part, refrigerant, dan aksesoris. Filter berdasarkan merek, kategori, harga, dan spesifikasi teknis.',
    'jsonld' => [ld_itemlist('Katalog Produk', $result['items'])],
]);
