<?php
/**
 * SENTRA SAGARA KLIMA — REST API v1 (Fase 7 — step 70).
 * Endpoint read-only untuk integrasi pihak ketiga (aplikasi stok, marketplace, dsb).
 * Auth: header X-API-Key (atau ?key= untuk testing) — key dibuat dari Admin → API.
 * Contoh: GET /api/v1/products?page=1&per_page=25&brand=daikin&q=scroll
 */

declare(strict_types=1);

function ssk_api(string $route): void {
    header('Content-Type: application/json; charset=UTF-8');
    header('Access-Control-Allow-Origin: *');
    header('Access-Control-Allow-Headers: X-API-Key, Content-Type');
    header('X-Content-Type-Options: nosniff');
    if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') exit;

    /* ---------- Auth API key ---------- */
    $key = trim($_SERVER['HTTP_X_API_KEY'] ?? ($_GET['key'] ?? ''));
    if ($key === '') {
        http_response_code(401);
        echo json_encode(['error' => 'API key diperlukan — kirim di header X-API-Key.'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    try {
        $st = db()->prepare('SELECT * FROM api_keys WHERE key_hash = ? AND active = 1 LIMIT 1');
        $st->execute([hash('sha256', $key)]);
        $apiKey = $st->fetch(PDO::FETCH_ASSOC);
    } catch (Throwable) {
        install();
        $st = db()->prepare('SELECT * FROM api_keys WHERE key_hash = ? AND active = 1 LIMIT 1');
        $st->execute([hash('sha256', $key)]);
        $apiKey = $st->fetch(PDO::FETCH_ASSOC);
    }
    if (!$apiKey) {
        http_response_code(401);
        echo json_encode(['error' => 'API key tidak valid atau sudah di-revoke.'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    db()->prepare('UPDATE api_keys SET last_used_at = ? WHERE id = ?')->execute([date('c'), (int)$apiKey['id']]);

    /* ---------- Routing ---------- */
    $path = '/' . trim(preg_replace('#^/api/v1#', '', $route), '/');
    $page = max(1, (int)($_GET['page'] ?? 1));
    $per = min(100, max(1, (int)($_GET['per_page'] ?? 25)));

    try {
        switch (true) {
            case $path === '/products':
                ssk_api_json(api_products_page($page, $per));
                break;
            case preg_match('#^/products/([^/]+)$#', $path, $m) === 1:
                ssk_api_json(api_product_detail(urldecode($m[1])));
                break;
            case $path === '/brands':
                ssk_api_json(['data' => db()->query('SELECT slug, name, logo, description, sort FROM brands ORDER BY sort, name')->fetchAll(PDO::FETCH_ASSOC)]);
                break;
            case $path === '/categories':
                ssk_api_json(['data' => db()->query('SELECT slug, name, parent_id, description, image, sort FROM categories ORDER BY sort, name')->fetchAll(PDO::FETCH_ASSOC)]);
                break;
            case $path === '/articles':
                ssk_api_json(['data' => db()->query('SELECT slug, title, excerpt, cover, author, tags, published_at, read_time FROM articles WHERE published = 1 ORDER BY published_at DESC LIMIT 100')->fetchAll(PDO::FETCH_ASSOC)]);
                break;
            default:
                http_response_code(404);
                ssk_api_json(['error' => 'Endpoint tidak dikenal', 'endpoints' => [
                    '/api/v1/products', '/api/v1/products/{slug}', '/api/v1/brands', '/api/v1/categories', '/api/v1/articles',
                ]]);
        }
    } catch (Throwable) {
        http_response_code(500);
        ssk_api_json(['error' => 'Kesalahan server — cek log.']);
    }
    exit;
}

function ssk_api_json(array $payload): void {
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}

function api_decode(array $row): array {
    foreach (['specs', 'features', 'compatible', 'tiers', 'images'] as $col) {
        if (isset($row[$col]) && is_string($row[$col])) {
            $row[$col] = json_decode($row[$col], true) ?: [];
        }
    }
    return $row;
}

function api_products_page(int $page, int $per): array {
    $where = 'p.published = 1';
    $params = [];
    foreach ([['brand', 'b.slug'], ['category', 'c.slug']] as [$get, $col]) {
        $v = trim((string)($_GET[$get] ?? ''));
        if ($v !== '') { $where .= " AND $col = ?"; $params[] = $v; }
    }
    $q = trim((string)($_GET['q'] ?? ''));
    if ($q !== '') { $where .= ' AND (p.name LIKE ? OR p.sku LIKE ?)'; $params[] = "%$q%"; $params[] = "%$q%"; }

    $stc = db()->prepare("SELECT COUNT(*) FROM products p LEFT JOIN brands b ON p.brand_id = b.id LEFT JOIN categories c ON p.category_id = c.id WHERE $where");
    $stc->execute($params);
    $total = (int)$stc->fetchColumn();

    $st = db()->prepare(
        "SELECT p.*, b.slug AS brand_slug, b.name AS brand_name, c.slug AS category_slug, c.name AS category_name
         FROM products p LEFT JOIN brands b ON p.brand_id = b.id LEFT JOIN categories c ON p.category_id = c.id
         WHERE $where ORDER BY p.id DESC LIMIT $per OFFSET " . (($page - 1) * $per));
    $st->execute($params);
    $rows = array_map('api_decode', $st->fetchAll(PDO::FETCH_ASSOC));

    return [
        'page' => $page, 'per_page' => $per, 'total' => $total,
        'pages' => max(1, (int)ceil($total / $per)),
        'data' => $rows,
    ];
}

function api_product_detail(string $slug): array {
    $st = db()->prepare(
        'SELECT p.*, b.slug AS brand_slug, b.name AS brand_name, c.slug AS category_slug, c.name AS category_name
         FROM products p LEFT JOIN brands b ON p.brand_id = b.id LEFT JOIN categories c ON p.category_id = c.id
         WHERE p.slug = ? LIMIT 1');
    $st->execute([$slug]);
    $row = $st->fetch(PDO::FETCH_ASSOC);
    if (!$row) {
        http_response_code(404);
        return ['error' => 'Produk tidak ditemukan'];
    }
    return api_decode($row);
}
