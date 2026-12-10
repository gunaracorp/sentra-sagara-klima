<?php
/**
 * SENTRA SAGARA KLIMA — Front controller.
 * Semua request storefront lewat sini (routing sederhana, tanpa framework).
 */

declare(strict_types=1);

/* Server dev PHP built-in: sajikan file statis dari assets/uploads saja */
if (php_sapi_name() === 'cli-server') {
    $p = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    if ($p !== '/' && is_file(__DIR__ . $p)) {
        if (str_starts_with($p, '/assets/') || str_starts_with($p, '/uploads/')) return false;
        http_response_code(404);
        exit;
    }
}

require __DIR__ . '/app/bootstrap.php';

/* ---------- Resolve route ---------- */
// Di PHP built-in server, SCRIPT_NAME bisa jadi /admin/index.php (mapping direktori) —
// hanya dipakai di Apache/LiteSpeed (production) untuk dukungan subfolder.
$scriptDir = php_sapi_name() === 'cli-server'
    ? ''
    : rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
$route = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
if ($scriptDir && str_starts_with($route, $scriptDir)) $route = substr($route, strlen($scriptDir));
$route = '/' . trim((string)$route, '/');
if ($route !== '/') $route = rtrim($route, '/');
$_SERVER['SSK_ROUTE'] = $route;

/* ---------- Redirect manager (SEO 301/302) ---------- */

try {
    $st = db()->prepare('SELECT to_path, type FROM redirects WHERE from_path = ? AND active = 1 LIMIT 1');
    $st->execute([$route]);
    if ($r = $st->fetch(PDO::FETCH_ASSOC)) {
        header('Location: ' . url($r['to_path']), true, (int)$r['type'] === 302 ? 302 : 301);
        exit;
    }
} catch (Throwable) {}

/* ---------- Maintenance mode ---------- */

if (setting('maintenance') === '1' && !is_admin() && !str_starts_with($route, '/admin')) {
    http_response_code(503);
    page('maintenance', [], ['title' => 'Sedang dalam perbaikan', 'robots' => 'noindex, nofollow']);
    exit;
}

/* ---------- Virtual SEO files ---------- */

if ($route === '/sitemap.xml') send_sitemap();
if ($route === '/robots.txt') send_robots();
if ($route === '/feed.xml') send_rss();

/* ---------- Panel admin ---------- */

if ($route === '/admin' || str_starts_with($route, '/admin/')) {
    require SSK_ROOT . '/admin/index.php';
    exit;
}

/* ---------- API kecil ---------- */

if ($route === '/api/search') {
    header('Content-Type: application/json; charset=UTF-8');
    $q = mb_strtolower(trim(is_string($_GET['q'] ?? '') ? $_GET['q'] : ''));
    $out = [];
    if (mb_strlen($q) >= 2) {
        foreach (all_products() as $p) {
            $hay = mb_strtolower($p['name'] . ' ' . $p['sku']);
            if (str_contains($hay, $q)) {
                $out[] = ['name' => $p['name'], 'slug' => $p['slug'], 'price' => money($p['price']), 'img' => $p['images'][0]];
                if (count($out) >= 8) break;
            }
        }
    }
    echo json_encode($out, JSON_UNESCAPED_UNICODE);
    exit;
}

/* ---------- AI God Mode: Sagara + rekomendasi (Fase 9 — step 83/84) ---------- */

if ($route === '/api/sagara') {
    header('Content-Type: application/json; charset=UTF-8');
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

if ($route === '/api/recommend') {
    header('Content-Type: application/json; charset=UTF-8');
    $in = json_decode((string)file_get_contents('php://input'), true) ?: [];
    $skus = array_slice(array_filter(array_map('strval', (array)($in['skus'] ?? []))), 0, 12);
    echo json_encode(['html' => ai_recommend_html($skus)], JSON_UNESCAPED_UNICODE);
    exit;
}

/* ---------- REST API v1 (step 70) ---------- */

if (str_starts_with($route, '/api/v1')) {
    require SSK_ROOT . '/app/api.php';
    ssk_api($route);
    exit;
}

/* ---------- Feed marketplace & Google Merchant (Fase 8 — step 77/78) ---------- */

if (preg_match('#^/feeds/([a-z\-]+\.(?:tsv|csv|xml))$#', $route, $fM)) {
    $map = ['tokopedia.tsv' => 'tokopedia', 'shopee.csv' => 'shopee', 'lazada.csv' => 'lazada', 'google-merchant.xml' => 'merchant'];
    if (!isset($map[$fM[1]])) { http_response_code(404); exit('404'); }
    header('Content-Type: ' . (str_ends_with($fM[1], '.xml') ? 'application/xml' : 'text/plain') . '; charset=UTF-8');
    header('Last-Modified: ' . gmdate('D, d M Y H:i:s') . ' GMT');
    echo match ($map[$fM[1]]) {
        'tokopedia' => feed_tokopedia_tsv(),
        'shopee' => feed_shopee_csv(),
        'lazada' => feed_lazada_csv(),
        default => feed_merchant_xml(),
    };
    exit;
}

/* ---------- Dokumen cetak: invoice & penawaran (Fase 8 — step 74/75) ---------- */

if (preg_match('#^/invoice/([A-Za-z0-9\-]+)$#', $route, $invM)) {
    $o = get_order($invM[1]);
    if (!$o) { http_response_code(404); echo '404 — dokumen tidak ditemukan'; exit; }
    print_doc_start('Invoice ' . $o['code']);
    doc_brand_header('INVOICE');
    echo '<div class="docmeta"><table>';
    echo '<tr><td>Nomor Invoice</td><td><b>' . e(order_invoice_no($o)) . '</b></td></tr>';
    echo '<tr><td>Kode Pesanan</td><td>' . e($o['code']) . '</td></tr>';
    echo '<tr><td>Tanggal</td><td>' . e(substr((string)$o['created_at'], 0, 10)) . '</td></tr>';
    echo '<tr><td>Status</td><td>' . e((string)$o['status']) . '</td></tr>';
    echo '<tr><td>Kepada</td><td><b>' . e($o['name']) . '</b><br>' . e($o['phone']) . ($o['email'] ? '<br>' . e($o['email']) : '') . '<br>' . nl2br(e($o['address'])) . '</td></tr></table></div>';
    echo '<table class="items"><tr><th>Produk</th><th class="ta-r">Harga</th><th class="ta-r">Qty</th><th class="ta-r">Jumlah</th></tr>';
    foreach ($o['items'] as $i) {
        echo '<tr><td>' . e($i['name']) . '</td><td class="ta-r">' . money($i['price']) . '</td><td class="ta-r">' . (int)$i['qty'] . '</td><td class="ta-r">' . money($i['price'] * $i['qty']) . '</td></tr>';
    }
    echo '<tr><td colspan="3">Subtotal</td><td class="ta-r">' . money($o['subtotal']) . '</td></tr>';
    if ((int)$o['tax'] > 0) echo '<tr><td colspan="3">PPN</td><td class="ta-r">' . money($o['tax']) . '</td></tr>';
    if ((int)$o['shipping'] > 0) echo '<tr><td colspan="3">Ongkir</td><td class="ta-r">' . money($o['shipping']) . '</td></tr>';
    echo '<tr class="tot"><td colspan="3">TOTAL</td><td class="ta-r">' . money($o['total']) . '</td></tr></table>';
    echo '<div class="note">' . e(setting('shipping_note')) . '<br>Metode pembayaran: <b>' . e((string)$o['payment_method']) . '</b>. Dokumen ini sah tanpa tanda tangan basah.</div>';
    echo '<div class="bar no-print"><button class="btn btn-p" onclick="window.print()">🖨 Cetak / Simpan PDF</button></div>';
    print_doc_end();
    exit;
}

if ($route === '/penawaran') {
    $cart = cart_items();
    if (!$cart) redirect('keranjang');
    $qtnNo = 'QTN-' . date('ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(2)), 0, 4));
    $subtotal = 0;
    foreach ($cart as $c) $subtotal += $c['price'] * $c['qty'];
    print_doc_start('Penawaran ' . $qtnNo);
    doc_brand_header('SURAT PENAWARAN');
    echo '<div class="docmeta"><table>';
    echo '<tr><td>Nomor Penawaran</td><td><b>' . e($qtnNo) . '</b></td></tr>';
    echo '<tr><td>Tanggal</td><td>' . date('d M Y') . '</td></tr>';
    echo '<tr><td>Berlaku Hingga</td><td>' . date('d M Y', strtotime('+7 days')) . '</td></tr></table></div>';
    echo '<table class="items"><tr><th>Produk</th><th class="ta-r">Harga Satuan</th><th class="ta-r">Qty</th><th class="ta-r">Jumlah</th></tr>';
    $waList = [];
    foreach ($cart as $c) {
        echo '<tr><td>' . e($c['name']) . '</td><td class="ta-r">' . money($c['price']) . '</td><td class="ta-r">' . (int)$c['qty'] . '</td><td class="ta-r">' . money($c['price'] * $c['qty']) . '</td></tr>';
        $waList[] = $c['name'] . ' x' . (int)$c['qty'];
    }
    echo '<tr class="tot"><td colspan="3">TOTAL ESTIMASI</td><td class="ta-r">' . money($subtotal) . '</td></tr></table>';
    echo '<div class="note">Harga belum termasuk PPN &amp; ongkir — final menyesuaikan faktur. ' . e(setting('shipping_note')) . '<br>Grosir tersedia: hubungi CS untuk harga volume di atas 3 unit.</div>';
    $waMsg = 'Halo ' . setting('site_name') . ", saya ingin konfirmasi penawaran $qtnNo:\n- " . implode("\n- ", array_slice($waList, 0, 6)) . "\nTotal estimasi: " . money($subtotal);
    echo '<div class="bar no-print"><button class="btn btn-p" onclick="window.print()">🖨 Cetak / Simpan PDF</button>' . (setting('wa_number') ? '<a class="btn btn-w" target="_blank" rel="noopener" href="' . e(wa_link(setting('wa_number'), $waMsg)) . '">💬 Konfirmasi via WhatsApp</a>' : '') . '</div>';
    print_doc_end();
    exit;
}

/* ---------- Keranjang (POST) ---------- */

if ($route === '/keranjang' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $act = $_POST['act'] ?? '';
    $cart = &$_SESSION['cart'];
    $cart ??= [];
    if ($act === 'add') {
        $pid = (int)($_POST['pid'] ?? 0);
        $qty = max(1, (int)($_POST['qty'] ?? 1));
        foreach (all_products() as $p) {
            if ($p['id'] === $pid) {
                if (isset($cart[$pid])) $cart[$pid]['qty'] += $qty;
                else $cart[$pid] = ['qty' => $qty, 'name' => $p['name'], 'price' => $p['price'], 'slug' => $p['slug'], 'img' => $p['images'][0], 'unit' => $p['unit']];
                flash(t('cart.added'));
                break;
            }
        }
        redirect('keranjang');
    } elseif ($act === 'update') {
        foreach (($_POST['qty'] ?? []) as $pid => $qty) {
            if (isset($cart[$pid])) $cart[$pid]['qty'] = max(1, (int)$qty);
        }
        redirect('keranjang');
    } elseif ($act === 'remove') {
        unset($cart[(int)($_POST['pid'] ?? 0)]);
        redirect('keranjang');
    } elseif ($act === 'clear') {
        $_SESSION['cart'] = [];
        redirect('keranjang');
    }
}

/* ---------- Checkout (POST) ---------- */

if ($route === '/checkout' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $cart = cart_items();
    if (!$cart) redirect('keranjang');
    $d = [
        'name' => trim($_POST['name'] ?? ''),
        'phone' => trim($_POST['phone'] ?? ''),
        'email' => trim($_POST['email'] ?? ''),
        'address' => trim($_POST['address'] ?? ''),
        'note' => trim($_POST['note'] ?? ''),
        'payment_method' => in_array($_POST['payment_method'] ?? '', ['transfer', 'cod', 'cs']) ? $_POST['payment_method'] : 'transfer',
    ];
    if ($d['name'] === '' || $d['phone'] === '' || $d['address'] === '') {
        flash('Nama, telepon, dan alamat wajib diisi.', 'error');
        redirect('checkout');
    }
    $subtotal = 0;
    $items = [];
    foreach ($cart as $pid => $c) {
        $items[] = ['product_id' => $pid, 'name' => $c['name'], 'sku' => '', 'price' => $c['price'], 'qty' => $c['qty']];
        $subtotal += $c['price'] * $c['qty'];
    }
    $tax = setting('tax_enabled') === '1' ? (int)round($subtotal * ((float)setting('tax_percent', '0') / 100)) : 0;
    $d['subtotal'] = $subtotal;
    $d['tax'] = $tax;
    $d['total'] = $subtotal + $tax; // ongkir dihitung CS
    $code = create_order($d, $items);
    $_SESSION['cart'] = [];
    if (setting('notify_email')) {
        $siteName = settings()['site_name'];
        @mail(setting('notify_email'), "[$siteName] Pesanan baru $code",
            "Pesanan baru: $code\nNama: {$d['name']}\nTelp: {$d['phone']}\nTotal: " . money($d['total']));
    }
    /* Email transaksional ke customer (step 80) */
    $newOrder = get_order($code);
    if ($newOrder) send_order_email($newOrder, 'baru');
    /* Notifikasi WA gateway ke CS (step 73) — tanpa copy-paste */
    if (setting('wa_number')) {
        wa_gateway_send(setting('wa_number'), "🔔 PESANAN BARU $code\n{$d['name']} · {$d['phone']}\n" . money($d['total']) . "\nInvoice: " . url('/invoice/' . $code));
    }
    redirect('checkout/sukses/' . $code);
}

/* ---------- Kontak (POST) ---------- */

if ($route === '/kontak' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    save_contact_message([
        'name' => trim($_POST['name'] ?? ''), 'email' => trim($_POST['email'] ?? ''),
        'phone' => trim($_POST['phone'] ?? ''), 'subject' => trim($_POST['subject'] ?? ''),
        'message' => trim($_POST['message'] ?? ''),
    ]);
    flash('Pesan terkirim. Tim kami akan menghubungi kamu secepatnya.');
    redirect('kontak');
}

/* ---------- Dispatch halaman ---------- */

$seg = explode('/', trim($route, '/'));
$pageTitle = null;

switch (true) {
    case $route === '/':
        require SSK_ROOT . '/routes/home.php';
        break;

    case $route === '/katalog' || $route === '/cari':
        if ($route === '/cari') { redirect('katalog?q=' . rawurlencode($_GET['q'] ?? '')); }
        require SSK_ROOT . '/routes/katalog.php';
        break;

    case $seg[0] === 'kategori' && count($seg) === 2:
        require SSK_ROOT . '/routes/kategori.php';
        break;

    case $seg[0] === 'merek' && count($seg) === 2:
        require SSK_ROOT . '/routes/merek.php';
        break;

    case $seg[0] === 'k' && (count($seg) === 2 || count($seg) === 3):
        require SSK_ROOT . '/routes/landing.php';
        break;

    case $seg[0] === 'produk' && count($seg) === 2:
        require SSK_ROOT . '/routes/produk.php';
        break;

    case $seg[0] === 'artikel' && count($seg) === 1:
        require SSK_ROOT . '/routes/artikel.php';
        break;

    case $seg[0] === 'artikel' && count($seg) === 2:
        require SSK_ROOT . '/routes/artikel-detail.php';
        break;

    case $route === '/tentang':
        require SSK_ROOT . '/routes/tentang.php';
        break;

    case $route === '/kontak':
        require SSK_ROOT . '/routes/kontak.php';
        break;

    case $route === '/keranjang':
        require SSK_ROOT . '/routes/keranjang.php';
        break;

    case $route === '/checkout':
        require SSK_ROOT . '/routes/checkout.php';
        break;

    case $seg[0] === 'checkout' && ($seg[1] ?? '') === 'sukses':
        require SSK_ROOT . '/routes/sukses.php';
        break;

    default:
        http_response_code(404);
        page('404', [], [
            'title' => 'Halaman tidak ditemukan',
            'robots' => 'noindex, follow',
            'jsonld' => [ld_website()],
        ]);
}
