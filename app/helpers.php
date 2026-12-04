<?php
/**
 * SENTRA SAGARA KLIMA — Helper global.
 * Fungsi kecil yang dipakai di mana-mana: escape, URL, CSRF, uang, markdown, upload.
 */

declare(strict_types=1);

/* ---------- Output & URL ---------- */

function e(?string $s): string {
    return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function base_url(): string {
    static $base = null;
    if ($base !== null) return $base;
    $cfg = ssk_config();
    if (!empty($cfg['base_url'])) { $base = rtrim($cfg['base_url'], '/'); return $base; }
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    // Direktori tempat front controller berada (mendukung subfolder di Apache/LiteSpeed).
    // Di PHP built-in server SCRIPT_NAME bisa menunjuk file lain (mis. /admin/index.php) — abaikan.
    $dir = '';
    if (php_sapi_name() !== 'cli-server') {
        $dir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
        if ($dir === '/' || str_ends_with($dir, '/index.php')) $dir = rtrim(str_replace('\\', '/', dirname($dir)), '/');
    }
    $base = $scheme . '://' . $host . $dir;
    return $base;
}

function url(string $path = ''): string {
    return base_url() . '/' . ltrim($path, '/');
}

function asset(string $path): string {
    return url($path) . '?v=' . SSK_ASSET_VER;
}

function redirect(string $to): void {
    header('Location: ' . (str_starts_with($to, 'http') ? $to : url($to)));
    exit;
}

function current_path(): string {
    return $_SERVER['SSK_ROUTE'] ?? '/';
}

/* ---------- Flash message ---------- */

function flash(string $message, string $type = 'success'): void {
    $_SESSION['_flash'][] = ['m' => $message, 't' => $type];
}

function get_flashes(): array {
    $f = $_SESSION['_flash'] ?? [];
    unset($_SESSION['_flash']);
    return $f;
}

/* ---------- CSRF ---------- */

function csrf_token(): string {
    if (empty($_SESSION['_csrf'])) $_SESSION['_csrf'] = bin2hex(random_bytes(24));
    return $_SESSION['_csrf'];
}

function csrf_field(): string {
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): void {
    $t = $_POST['_csrf'] ?? '';
    if (!$t || !hash_equals($_SESSION['_csrf'] ?? '', $t)) {
        http_response_code(419);
        exit('Sesi kedaluwarsa — muat ulang halaman lalu coba lagi.');
    }
}

/* ---------- Format ---------- */

function money(int|float|null $n): string {
    if ($n === null || $n === 0) return '';
    return 'Rp ' . number_format((float)$n, 0, ',', '.');
}

function slugify(string $s): string {
    $s = strtolower(trim($s));
    $s = preg_replace('/[^a-z0-9]+/', '-', $s) ?? '';
    return trim($s, '-') ?: 'item-' . substr(bin2hex(random_bytes(3)), 0, 5);
}

function excerpt(?string $s, int $len = 160): string {
    $s = trim(preg_replace('/\s+/', ' ', strip_tags((string)$s)) ?? '');
    return mb_strlen($s) <= $len ? $s : mb_substr($s, 0, $len - 1) . '…';
}

function reading_minutes(?string $text): int {
    $words = str_word_count(strip_tags((string)$text));
    return max(1, (int)ceil($words / 200));
}

/* ---------- Markdown (ringan, aman) ---------- */

function markdown(?string $src): string {
    $text = e($src ?? ''); // escape dulu — konten tidak boleh menyuntik HTML
    $blocks = preg_split('/\n{2,}/', $text) ?: [];
    $out = [];
    foreach ($blocks as $b) {
        $b = trim($b);
        if ($b === '') continue;
        // Heading
        if (preg_match('/^(#{1,4})\s+(.*)$/s', $b, $m)) {
            $lvl = strlen($m[1]) + 1; // # -> h2 (h1 dipakai judul halaman)
            $out[] = "<h$lvl>" . md_inline($m[2]) . "</h$lvl>";
            continue;
        }
        // HR
        if (preg_match('/^(-{3,}|\*{3,})$/', $b)) { $out[] = '<hr>'; continue; }
        // Blockquote
        if (str_starts_with($b, '>')) {
            $lines = implode(' ', array_map(fn($l) => ltrim(substr($l, 1)), explode("\n", $b)));
            $out[] = '<blockquote><p>' . md_inline($lines) . '</p></blockquote>';
            continue;
        }
        // List (ul / ol)
        $lines = explode("\n", $b);
        if (preg_grep('/^\s*[-*]\s+/', $lines)) {
            $items = [];
            foreach ($lines as $l) if (preg_match('/^\s*[-*]\s+(.*)$/', $l, $m)) $items[] = '<li>' . md_inline($m[1]) . '</li>';
            $out[] = '<ul>' . implode('', $items) . '</ul>';
            continue;
        }
        if (preg_grep('/^\s*\d+[.)]\s+/', $lines)) {
            $items = [];
            foreach ($lines as $l) if (preg_match('/^\s*\d+[.)]\s+(.*)$/', $l, $m)) $items[] = '<li>' . md_inline($m[1]) . '</li>';
            $out[] = '<ol>' . implode('', $items) . '</ol>';
            continue;
        }
        $out[] = '<p>' . md_inline(str_replace("\n", '<br>', $b)) . '</p>';
    }
    return implode("\n", $out);
}

function md_inline(string $s): string {
    $s = preg_replace('/!\[([^\]]*)\]\(([^)\s]+)\)/', '<img src="$2" alt="$1" loading="lazy">', $s) ?? $s;
    $s = preg_replace('/\[([^\]]+)\]\(([^)\s]+)\)/', '<a href="$2">$1</a>', $s) ?? $s;
    $s = preg_replace('/\*\*([^*]+)\*\*/', '<strong>$1</strong>', $s) ?? $s;
    $s = preg_replace('/\*([^*]+)\*/', '<em>$1</em>', $s) ?? $s;
    $s = preg_replace('/`([^`]+)`/', '<code>$1</code>', $s) ?? $s;
    return $s;
}

/* ---------- Upload gambar ---------- */

function upload_image(string $field, string $subdir = 'media'): ?string {
    $cfg = ssk_config();
    if (empty($_FILES[$field]['tmp_name']) || ($_FILES[$field]['error'] ?? 1) !== UPLOAD_ERR_OK) return null;
    $tmp = $_FILES[$field]['tmp_name'];
    if (filesize($tmp) > ($cfg['upload_max_mb'] * 1024 * 1024)) { flash('Ukuran file maksimal ' . $cfg['upload_max_mb'] . ' MB.', 'error'); return null; }
    $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif', 'image/svg+xml' => 'svg'];
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($tmp);
    if (!isset($allowed[$mime])) { flash('Tipe file tidak diizinkan (hanya gambar).', 'error'); return null; }
    $dir = $cfg['upload_dir'] . '/' . trim($subdir, '/');
    if (!is_dir($dir)) mkdir($dir, 0775, true);
    $name = date('Ymd') . '-' . bin2hex(random_bytes(5)) . '.' . $allowed[$mime];
    if (!move_uploaded_file($tmp, "$dir/$name")) { flash('Gagal menyimpan file.', 'error'); return null; }
    ssk_img_resize("$dir/$name"); // step 71: resize otomatis saat upload
    return '/uploads/' . trim($subdir, '/') . '/' . $name;
}

/* ---------- Auth ---------- */

function current_user(): ?array {
    if (empty($_SESSION['uid'])) return null;
    static $u = false;
    if ($u === false) {
        $st = db()->prepare('SELECT id, name, email, role FROM users WHERE id = ?');
        $st->execute([$_SESSION['uid']]);
        $u = $st->fetch(PDO::FETCH_ASSOC) ?: null;
    }
    return $u;
}

function is_admin(): bool {
    return current_user() !== null;
}

/* ---------- i18n ---------- */

function t(string $key, array $repl = []): string {
    static $maps = [];
    $lang = current_lang();
    if (!isset($maps[$lang])) {
        $file = __DIR__ . '/../lang/' . $lang . '.php';
        $maps[$lang] = is_file($file) ? (array)require $file : [];
    }
    $s = $maps[$lang][$key] ?? $maps['id'][$key] ?? $key;
    foreach ($repl as $k => $v) $s = str_replace(':' . $k, (string)$v, $s);
    return $s;
}

function current_lang(): string {
    $cfg = ssk_config();
    $lang = $_GET['lang'] ?? $_COOKIE['ssk_lang'] ?? $cfg['lang_default'];
    $lang = $lang === 'en' ? 'en' : 'id';
    if (($_GET['lang'] ?? '') !== '' && current_path() !== '') {
        setcookie('ssk_lang', $lang, time() + 31536000, '/');
    }
    return $lang;
}

/* ---------- Keranjang ---------- */

function cart_items(): array {
    return $_SESSION['cart'] ?? []; // [product_id => ['qty'=>n, 'name'=>.., 'price'=>.., 'slug'=>.., 'img'=>..]]
}

function cart_count(): int {
    $n = 0;
    foreach (cart_items() as $i) $n += $i['qty'];
    return $n;
}

/* ---------- View renderer ---------- */

function view(string $tpl, array $vars = []): string {
    extract($vars, EXTR_SKIP);
    ob_start();
    include SSK_ROOT . '/views/' . $tpl . '.php';
    return (string)ob_get_clean();
}

function page(string $tpl, array $vars = [], array $seo = []): void {
    $vars['seo'] = $seo;
    $content = view($tpl, $vars);
    include SSK_ROOT . '/views/layout.php';
}

function paginate(int $total, int $per, int $page, string $baseQuery = ''): array {
    $pages = max(1, (int)ceil($total / $per));
    $page = min(max(1, $page), $pages);
    $links = [];
    for ($i = max(1, $page - 2); $i <= min($pages, $page + 2); $i++) {
        $links[] = ['n' => $i, 'url' => '?' . http_build_query(array_merge($_GET, ['page' => $i])), 'cur' => $i === $page];
    }
    return ['page' => $page, 'pages' => $pages, 'total' => $total, 'links' => $links,
            'prev' => $page > 1 ? '?' . http_build_query(array_merge($_GET, ['page' => $page - 1])) : null,
            'next' => $page < $pages ? '?' . http_build_query(array_merge($_GET, ['page' => $page + 1])) : null];
}

/* ---------- Audit log (Fase 7 — step 67): siapa mengubah apa, kapan ---------- */

function audit_log(string $action, string $entity = '', ?int $entityId = null, string $detail = ''): void {
    try {
        $u = current_user();
        $st = db()->prepare('INSERT INTO audit_log (user_id, user_name, action, entity, entity_id, detail, ip, created_at) VALUES (?,?,?,?,?,?,?,?)');
        $st->execute([
            $u['id'] ?? null, $u['name'] ?? 'sistem', $action, $entity, $entityId,
            mb_substr($detail, 0, 500), $_SERVER['REMOTE_ADDR'] ?? '', date('c'),
        ]);
    } catch (Throwable) {
        // audit tidak boleh mematahkan aplikasi
    }
}

/* ---------- Fase 8: email transaksional + dokumen cetak (step 74/75/80) ---------- */

function send_mail(string $to, string $subject, string $body): bool {
    if ($to === '' || !filter_var($to, FILTER_VALIDATE_EMAIL)) return false;
    $from = 'no-reply@' . ($_SERVER['HTTP_HOST'] ?? 'localhost');
    $ok = @mail($to, '=?UTF-8?B?' . base64_encode($subject) . '?=', $body,
        "From: " . setting('site_name') . " <$from>\r\nContent-Type: text/plain; charset=UTF-8\r\n");
    if (!$ok) error_log("[mail] gagal ke $to — $subject");
    return $ok;
}

/* Nomor invoice seri otomatis: INV-YYYYMMDD-00001 (id order sebagai penomoran) */
function order_invoice_no(array $o): string {
    if (!empty($o['invoice_no'])) return (string)$o['invoice_no'];
    $no = 'INV-' . date('Ymd', strtotime((string)$o['created_at'])) . '-' . str_pad((string)$o['id'], 5, '0', STR_PAD_LEFT);
    db()->prepare('UPDATE orders SET invoice_no = ? WHERE id = ? AND (invoice_no IS NULL OR invoice_no = \'\')')
        ->execute([$no, (int)$o['id']]);
    return $no;
}

/* Body email per status pesanan (step 80) */
function order_email_body(array $o, string $event): array {
    $site = setting('site_name');
    $lines = [];
    foreach ($o['items'] as $i) $lines[] = "- {$i['name']} x{$i['qty']} = " . money($i['price'] * $i['qty']);
    $items = implode("\n", $lines);
    $inv = url('/invoice/' . $o['code']);
    $foot = "\n\nButuh bantuan? Balas email ini atau hubungi kami" . (setting('wa_number') ? ' via WhatsApp: wa.me/' . preg_replace('/\D/', '', setting('wa_number')) : '') . ".\n-- $site";
    switch ($event) {
        case 'baru':
            return ["[$site] Pesanan $o[code] diterima",
                "Halo {$o['name']},\n\nTerima kasih! Pesanan kamu sudah kami terima.\n\n$items\n\nSubtotal: " . money($o['subtotal']) . ($o['tax'] > 0 ? "\nPPN: " . money($o['tax']) : '') . "\nTotal (belum termasuk ongkir): " . money($o['total']) . "\n\nTim CS akan menghubungi kamu untuk konfirmasi stok & ongkir.\nInvoice: $inv$foot"];
        case 'dikonfirmasi':
            return ["[$site] Pesanan $o[code] dikonfirmasi",
                "Halo {$o['name']},\n\nPesanan kamu sudah dikonfirmasi dan menunggu pembayaran.\nTotal pembayaran: " . money($o['total']) . " + ongkir.\n\nInvoice: $inv$foot"];
        case 'dikirim':
            return ["[$site] Pesanan $o[code] sedang dikirim",
                "Halo {$o['name']},\n\nPesanan kamu sedang dalam perjalanan. Nomor resi akan dikirim via WhatsApp.\n\nInvoice: $inv$foot"];
        case 'selesai':
            return ["[$site] Pesanan $o[code] selesai — bagaimana pengalamanmu?",
                "Halo {$o['name']},\n\nPesanan kamu sudah selesai. Senang sekali kalau kamu mau memberi ulasan produk yang kamu beli — ulasanmu membantu pembeli lain.\n\nTerima kasih sudah berbelanja di $site.$foot"];
        case 'batal':
            return ["[$site] Pesanan $o[code] dibatalkan",
                "Halo {$o['name']},\n\nSesuai permintaan/tinjauan kami, pesanan $o[code] dibatalkan. Kalau ini tidak sesuai, hubungi kami ya.$foot"];
    }
    return [];
}

function send_order_email(array $o, string $event): void {
    if (empty($o['email'])) return;
    $m = order_email_body($o, $event);
    if ($m && send_mail($o['email'], $m[0], $m[1])) {
        audit_log('email_order', 'order', (int)$o['id'], "$event → {$o['email']}");
    }
}

/* ---------- Kerangka HTML dokumen cetak (invoice/penawaran) ---------- */

function print_doc_start(string $title): void {
    header('Content-Type: text/html; charset=UTF-8');
    ?><!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?></title><meta name="robots" content="noindex, nofollow"><style>
*{box-sizing:border-box}body{font:14px/1.6 -apple-system,'Segoe UI',Arial,sans-serif;color:#13222e;margin:0;background:#eef2f6}
.doc{max-width:780px;margin:24px auto;background:#fff;padding:44px 48px;border-radius:10px;box-shadow:0 2px 14px rgba(20,40,60,.08)}
.brand{display:flex;justify-content:space-between;align-items:flex-start;gap:16px;border-bottom:3px solid #0b6ec9;padding-bottom:16px}
.brand img{max-height:56px;width:auto}.brand h1{font-size:1.25rem;margin:0}.brand .dim{color:#5b6b7a;font-size:.85rem}
.docmeta{margin:18px 0;font-size:.9rem;color:#33475b}
.docmeta table td{padding:2px 0}.docmeta td:first-child{color:#64748b;width:140px}
.doc table.items{width:100%;border-collapse:collapse;margin:14px 0;font-size:.92rem}
.doc table.items th{background:#0b6ec9;color:#fff;text-align:left;padding:8px 10px}
.doc table.items td{border-bottom:1px solid #e3eaf0;padding:8px 10px;vertical-align:top}
.doc .tot{font-weight:700;background:#f0f6fc}.doc .ta-r{text-align:right}
.note{font-size:.85rem;color:#5b6b7a;border:1px dashed #c3d3e0;border-radius:8px;padding:12px 14px;margin:18px 0}
.bar{display:flex;gap:10px;justify-content:flex-end;margin-top:22px}
.btn{display:inline-block;padding:10px 18px;border-radius:8px;border:0;cursor:pointer;font-size:.9rem;text-decoration:none}
.btn-p{background:#0b6ec9;color:#fff}.btn-w{background:#25d366;color:#fff}
@media print{body{background:#fff}.doc{margin:0;max-width:none;box-shadow:none;border-radius:0}.bar{display:none!important}}
</style></head><body onload="window.print()"><div class="doc"><?php
}

function print_doc_end(): void {
    echo '</div></body></html>';
}

function doc_brand_header(string $docTitle): void {
    $logo = setting('og_image');
    echo '<div class="brand"><div>';
    if ($logo) echo '<img src="' . e(url($logo)) . '" alt="' . e(setting('site_name')) . '">';
    echo '<h1>' . e(setting('site_name')) . '</h1><div class="dim">' . e(setting('tagline')) . '</div></div>';
    echo '<div class="dim ta-r"><b>' . e($docTitle) . '</b><br>' . nl2br(e(setting('address') ?: '')) . '<br>' . e(setting('phone') ?: '') . ' · ' . e(setting('email') ?: '') . '</div></div>';
}

/* ---------- Fase 8 lanjutan: WA gateway + resize gambar (step 71/73/76) ---------- */

/* Kirim via WA gateway (webhook POST kompatibel Fonnte/Wablas). Nonaktif jika URL kosong. */
function wa_gateway_send(string $target, string $message): bool {
    $url = trim(setting('wa_gateway_url'));
    if ($url === '' || $target === '') return false;
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => http_build_query(['target' => preg_replace('/\D/', '', $target), 'message' => $message]),
        CURLOPT_HTTPHEADER => ['Authorization: ' . setting('wa_gateway_token')],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 10,
    ]);
    $res = curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    curl_close($ch);
    return $res !== false && $code >= 200 && $code < 300;
}

/* Resize gambar ke lebar maks 1600px saat upload/batch (step 71). Diam jika GD tidak tersedia. */
function ssk_img_resize(string $path, int $max = 1600): bool {
    if (!function_exists('imagecreatefromjpeg') || !is_file($path)) return false;
    $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
    if (in_array($ext, ['gif', 'svg'], true)) return false;
    $info = @getimagesize($path);
    if (!$info || $info[0] <= $max) return false;
    [$w, $h] = $info;
    $dst = imagecreatetruecolor($max, (int)round($h * ($max / $w)));
    switch ($ext) {
        case 'jpg': case 'jpeg': $src = @imagecreatefromjpeg($path); $fn = 'imagejpeg'; break;
        case 'png':
            $src = @imagecreatefrompng($path);
            imagealphablending($dst, false); imagesavealpha($dst, true); $fn = 'imagepng'; break;
        case 'webp': $src = @imagecreatefromwebp($path); $fn = 'imagewebp'; break;
        default: imagedestroy($dst); return false;
    }
    if (!$src) { imagedestroy($dst); return false; }
    imagecopyresampled($dst, $src, 0, 0, 0, 0, (int)imagesx($dst), (int)imagesy($dst), $w, $h);
    $ok = $fn($dst, $path, $fn === 'imagepng' ? 6 : 82);
    imagedestroy($src); imagedestroy($dst);
    return (bool)$ok;
}

/* Saran alt-text dari nama file (step 71): 20260101-kompresor-daikin.jpg → "Kompresor Daikin" */
function ssk_alt_suggestion(string $filename): string {
    $base = preg_replace('/^\d{8}-/', '', pathinfo($filename, PATHINFO_FILENAME));
    return trim(ucwords(str_replace(['-', '_'], ' ', $base))) ?: 'Gambar produk';
}

/* ---------- Fase 8: feed marketplace — satu sumber data (step 77/78) ---------- */

function feed_rows(): array {
    $out = [];
    foreach (all_products() as $p) {
        $desc = trim((string)($p['short_desc'] ?: strip_tags((string)($p['description'] ?? ''))));
        if ($desc === '') $desc = $p['name'];
        $desc = mb_substr($desc, 0, 3000);
        $out[] = [
            'sku' => ($p['sku'] ?? '') !== '' ? $p['sku'] : 'SSK-' . strtoupper(substr(md5($p['slug']), 0, 8)),
            'name' => (string)$p['name'],
            'desc' => $desc,
            'price' => (int)$p['price'],
            'stock' => $p['stock'] === null ? 999 : max(0, (int)$p['stock']),
            'link' => url('/produk/' . $p['slug']),
            'image' => url($p['images'][0] ?? '/assets/img/placeholder.webp'),
            'brand' => (string)($p['_brand_name'] ?? ''),
            'cat' => (string)($p['_cat_name'] ?? ''),
            'min_order' => max(1, (int)($p['min_order'] ?? 1)),
        ];
    }
    return $out;
}

function feed_clean(string $v): string {
    return str_replace(["\t", "\r", "\n"], ' ', trim($v));
}

function feed_csv(string $header, array $rows): string {
    $fh = fopen('php://temp', 'r+');
    fwrite($fh, "\xEF\xBB\xBF"); // BOM agar Excel/Shopee baca UTF-8 dengan benar
    fputcsv($fh, explode(',', $header));
    foreach ($rows as $r) fputcsv($fh, $r);
    rewind($fh);
    return (string)stream_get_contents($fh);
}

function feed_tokopedia_tsv(): string {
    $hdr = "Nama Produk\tKategori Tokopedia (sesuaikan)\tHarga (Rp)\tBerat (gram)\tStok\tDeskripsi\tURL Gambar Utama\tKondisi\tMin. Pemesanan\tSKU";
    $lines = [$hdr];
    foreach (feed_rows() as $r) {
        $lines[] = implode("\t", [feed_clean($r['name']), feed_clean($r['cat'] ?: 'Elektronik'), number_format($r['price'], 0, ',', ''), '1000', $r['stock'], feed_clean($r['desc']), $r['image'], 'Baru', $r['min_order'], $r['sku']]);
    }
    return "\xEF\xBB\xBF" . implode("\r\n", $lines) . "\r\n";
}

function feed_shopee_csv(): string {
    $rows = [];
    foreach (feed_rows() as $r) {
        $rows[] = [$r['sku'], $r['name'], $r['cat'] ?: 'Elektronik', $r['price'], $r['stock'], $r['desc'], $r['image'], '1.0', 'Baru'];
    }
    return feed_csv('Seller SKU,Product Name,Category,Price (IDR),Stock,Product Description,Main Image URL,Weight (kg),Condition', $rows);
}

function feed_lazada_csv(): string {
    $rows = [];
    foreach (feed_rows() as $r) {
        $rows[] = [$r['sku'], $r['name'], $r['price'], $r['stock'], $r['image'], $r['desc'], $r['brand'], $r['cat'] ?: 'Elektronik', '1.0', 'active'];
    }
    return feed_csv('seller_sku,name,price,quantity,primary_image,description,brand,categories,weight_kg,status', $rows);
}

function feed_merchant_xml(): string {
    $rows = feed_rows();
    $x = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
    $x .= '<rss version="2.0" xmlns:g="http://base.google.com/ns/1.0"><channel>' . "\n";
    $x .= '<title>' . e(setting('site_name')) . ' — Produk</title><link>' . e(url('/')) . "</link>\n";
    $x .= '<description>Feed Google Merchant — ' . e(setting('site_name')) . "</description>\n";
    foreach ($rows as $r) {
        $x .= "<item>\n";
        $x .= '  <g:id>' . e($r['sku']) . "</g:id>\n";
        $x .= '  <title>' . e($r['name']) . "</title>\n";
        $x .= '  <description>' . e($r['desc']) . "</description>\n";
        $x .= '  <link>' . e($r['link']) . "</link>\n";
        $x .= '  <g:image_link>' . e($r['image']) . "</g:image_link>\n";
        $x .= '  <g:price>' . $r['price'] . ' IDR</g:price>' . "\n";
        $x .= '  <g:availability>' . ($r['stock'] > 0 ? 'in stock' : 'out of stock') . "</g:availability>\n";
        if ($r['brand'] !== '') $x .= '  <g:brand>' . e($r['brand']) . "</g:brand>\n";
        $x .= '  <g:condition>new</g:condition>' . "\n";
        $x .= "</item>\n";
    }
    return $x . "</channel></rss>\n";
}

/* ---------- Fase 8: GA4 + Meta pixel + WA conversion + remarketing (step 79/81) ---------- */

function tracking_head(): string {
    $ga = trim(setting('ga4_id'));
    $px = trim(setting('meta_pixel_id'));
    if ($ga === '' && $px === '') return '';
    $out = '';
    if ($ga !== '') {
        $out .= '<!-- GA4 -->' . "\n";
        $out .= '<script async src="https://www.googletagmanager.com/gtag/js?id=' . e($ga) . '"></script>' . "\n";
        $out .= "<script>window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments)}gtag('js',new Date());gtag('config','" . e($ga) . "');</script>\n";
    }
    if ($px !== '') {
        $out .= "<!-- Meta Pixel -->\n<script>!function(f,b,e,v,n,t,s){if(f.fbq)return;n=f.fbq=function(){n.callMethod?n.callMethod.apply(n,arguments):n.queue.push(arguments)};if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';n.queue=[];t=b.createElement(e);t.async=!0;t.src=v;s=b.getElementsByTagName(e)[0];s.parentNode.insertBefore(t,s)}(window,document,'script','https://connect.facebook.net/en_US/fbevents.js');fbq('init','" . e($px) . "');fbq('track','PageView');</script>\n";
    }
    /* Conversion tracking klik WhatsApp (step 79) */
    $out .= "<script>\ndocument.addEventListener('click',function(ev){var a=ev.target&&ev.target.closest?ev.target.closest('a[href*=\"wa.me\"],a[href*=\"api.whatsapp.com\"]'):null;if(!a)return;if(window.gtag)gtag('event','whatsapp_click',{event_category:'contact',event_label:location.pathname});if(window.fbq)fbq('trackCustom','WhatsAppClick',{source_page:location.pathname});});\n</script>\n";
    /* Dynamic remarketing halaman produk (step 81) */
    if (!empty($GLOBALS['SSK_TRACK_PRODUCT'])) {
        $tp = $GLOBALS['SSK_TRACK_PRODUCT'];
        $id = ($tp['sku'] ?? '') !== '' ? $tp['sku'] : (string)$tp['slug'];
        $j = json_encode(['content_name' => (string)$tp['name'], 'content_ids' => [$id], 'content_type' => 'product', 'value' => (int)$tp['price'], 'currency' => 'IDR'], JSON_UNESCAPED_UNICODE);
        $out .= "<script>if(window.fbq)fbq('track','ViewContent',$j);if(window.gtag)gtag('event','view_item',$j);</script>\n";
    }
    return $out;
}
