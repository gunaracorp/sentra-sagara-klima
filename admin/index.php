<?php
/**
 * SENTRA SAGARA KLIMA — Panel Admin.
 * Login → dashboard → CRUD resource, order, import/export CSV, settings, media, pesan.
 */

declare(strict_types=1);

require_once __DIR__ . '/../app/bootstrap.php';
require __DIR__ . '/resources.php';
require __DIR__ . '/crud.php';

/* Render halaman admin: view konten + layout */
function admin_page(string $tpl, array $vars = []): void {
    extract($vars, EXTR_SKIP);
    ob_start();
    include SSK_ROOT . '/views/admin/' . $tpl . '.php';
    $content = (string)ob_get_clean();
    $user = current_user();
    $flashes = get_flashes();
    $p = $_GET['p'] ?? 'dashboard';
    include SSK_ROOT . '/views/admin/layout.php';
}

if (session_status() === PHP_SESSION_NONE) session_start();

/* ---------- Setup awal (buat admin pertama) ---------- */
$hasUsers = false;
try {
    $hasUsers = (bool)db()->query('SELECT COUNT(*) FROM users')->fetchColumn();
} catch (Throwable) {
    install();
}

$setup = false;
if (!$hasUsers) {
    $setup = true;
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['setup'] ?? '') === '1') {
        verify_csrf();
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $pass = (string)($_POST['password'] ?? '');
        if (!$name || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($pass) < 8) {
            $setupError = 'Nama, email valid, dan password minimal 8 karakter wajib diisi.';
        } else {
            db()->prepare('INSERT INTO users (name, email, password_hash, role, created_at) VALUES (?,?,?,?,?)')
                ->execute([$name, $email, password_hash($pass, PASSWORD_DEFAULT), 'admin', date('c')]);
            $uid = (int)db()->lastInsertId();
            audit_log('setup', 'user', $uid, 'admin pertama dibuat: ' . $email);
            $_SESSION['uid'] = $uid;
            session_regenerate_id(true);
            flash('Selamat datang! Akun admin pertama berhasil dibuat.');
            redirect('/admin');
        }
    }
    admin_page('setup', ['setupError' => $setupError ?? null]);
    exit;
}

/* ---------- Login / Logout ---------- */

$p = $_GET['p'] ?? 'dashboard';

if (($p ?? '') === 'logout') {
    audit_log('logout', 'user', (int)($_SESSION['uid'] ?? 0), '');
    session_destroy();
    header('Location: ' . url('/'));
    exit;
}

if (!is_admin()) {
    $error = null;

    /* Langkah 2 dari 2FA: verifikasi kode email (step 66) */
    if (isset($_SESSION['2fa']) && $_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['twofa'] ?? '') === '1') {
        verify_csrf();
        $s = $_SESSION['2fa'];
        if (time() > (int)$s['exp']) {
            unset($_SESSION['2fa']);
            $error = 'Kode kedaluwarsa — silakan login ulang.';
        } elseif (hash_equals((string)$s['code'], trim((string)($_POST['code'] ?? '')))) {
            $uid = (int)$s['uid'];
            unset($_SESSION['2fa']);
            session_regenerate_id(true);
            $_SESSION['uid'] = $uid;
            audit_log('login', 'user', $uid, '2FA ok');
            flash('Halo! Login dua langkah berhasil.');
            redirect('/admin');
        } else {
            audit_log('login_2fa_gagal', 'user', (int)$s['uid'], 'kode salah');
            $error = 'Kode salah — coba lagi.';
        }
    }

    if ($error === null && $_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['login'] ?? '') === '1') {
        verify_csrf();
        sleep(1); // anti brute-force
        $st = db()->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
        $st->execute([trim($_POST['email'] ?? '')]);
        $u = $st->fetch(PDO::FETCH_ASSOC);
        if ($u && password_verify((string)($_POST['password'] ?? ''), $u['password_hash'])) {
            if (setting('2fa_enabled') === '1') {
                /* 2FA aktif: kirim kode email dulu, belum boleh masuk (step 66) */
                $code = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
                $_SESSION['2fa'] = ['uid' => (int)$u['id'], 'code' => $code, 'exp' => time() + 300];
                audit_log('login_2fa_kirim', 'user', (int)$u['id'], $u['email']);
                $sent = @mail($u['email'], '[' . setting('site_name') . '] Kode verifikasi login',
                    "Kode 2FA kamu: $code\n\nBerlaku 5 menit. Abaikan email ini jika kamu tidak sedang login.\n",
                    'From: no-reply@' . ($_SERVER['HTTP_HOST'] ?? 'localhost'));
                admin_page('twofa', ['error' => $sent ? null : 'Email server mungkin belum terkonfigurasi — cek folder spam, atau matikan 2FA di Pengaturan.']);
                exit;
            }
            session_regenerate_id(true);
            $_SESSION['uid'] = (int)$u['id'];
            audit_log('login', 'user', (int)$u['id'], '');
            flash('Halo, ' . $u['name'] . '!');
            redirect('/admin');
        }
        audit_log('login_gagal', 'user', null, 'email: ' . trim((string)($_POST['email'] ?? '')));
        $error = 'Email atau password salah.';
    }
    if (!isset($_SESSION['2fa'])) {
        admin_page('login', ['error' => $error]);
        exit;
    }
    admin_page('twofa', ['error' => $error]);
    exit;
}

/* ---------- Dispatch ---------- */

$seg = [];
switch ($p) {
    case 'dashboard':
        $stats = dashboard_stats();
        admin_page('dashboard', ['s' => $stats]);
        break;

    case 'resource':
        $key = $_GET['r'] ?? 'product';
        $res = admin_resources()[$key] ?? null;
        if (!$res) { flash('Resource tidak dikenal.', 'error'); redirect('/admin'); }
        $a = $_GET['a'] ?? 'list';
        $id = (int)($_GET['id'] ?? 0);

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && in_array($a, ['new', 'edit'], true)) {
            verify_csrf();
            $result = crud_save($res, $id, $_POST);
            if ($result['ok']) {
                audit_log(($id ? 'update_' : 'create_') . $key, $key, (int)($result['id'] ?? $id), (string)($_POST['name'] ?? ''));
                flash(($id ? 'Perubahan' : 'Entri baru') . ' tersimpan.');
                redirect('/admin?p=resource&r=' . $key);
            }
            $dbrow = $id ? (crud_get($res, $id) ?: []) : [];
            $row = array_merge($dbrow, $_POST);
            /* Field komposit (list/tiers/kv/multiimage) jangan di-overwrite POST mentah —
               nilainya bukan JSON sehingga form error mengosongkan data tersimpan */
            foreach ($res['fields'] as $fdef) {
                if (in_array($fdef['type'] ?? '', ['list', 'tiers', 'kv', 'multiimage'], true) && isset($dbrow[$fdef['name']])) {
                    $row[$fdef['name']] = $dbrow[$fdef['name']];
                }
            }
            $row['id'] = $id;
            $errors = $result['errors'];
            admin_page('form', compact('key', 'res', 'row', 'errors'));
            break;
        }
        /* Bulk edit: aksi massal dari checkbox di daftar (step 65) */
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && $a === 'bulk') {
            verify_csrf();
            $ids = array_map('intval', (array)($_POST['ids'] ?? []));
            $act = (string)($_POST['bulk_act'] ?? '');
            $colMap = ['publish' => ['published', 1], 'unpublish' => ['published', 0],
                       'feature' => ['featured', 1], 'unfeature' => ['featured', 0]];
            $fieldNames = array_column($res['fields'], 'name');
            $done = 0;
            if ($ids) {
                foreach ($ids as $bid) {
                    if ($act === 'delete') { crud_delete($res, $bid); $done++; }
                    elseif (isset($colMap[$act]) && in_array($colMap[$act][0], $fieldNames, true)) {
                        db()->prepare("UPDATE {$res['table']} SET {$colMap[$act][0]} = ? WHERE id = ?")
                            ->execute([$colMap[$act][1], $bid]);
                        $done++;
                    }
                }
            }
            audit_log('bulk_' . $act, $key, null, count($ids) . ' target, ' . $done . ' berhasil');
            flash("$done entri diproses.");
            redirect('/admin?p=resource&r=' . $key);
        }
        if ($a === 'del' && $id) {
            verify_csrf();
            $victim = crud_get($res, $id);
            crud_delete($res, $id);
            audit_log('delete_' . $key, $key, $id, (string)($victim['name'] ?? ($victim['title'] ?? ($victim['question'] ?? ''))));
            flash('Entri dihapus.');
            redirect('/admin?p=resource&r=' . $key);
        }
        if ($a === 'edit' && $id) {
            $row = crud_get($res, $id);
            if (!$row) { flash('Entri tidak ditemukan.', 'error'); redirect('/admin?p=resource&r=' . $key); }
            admin_page('form', ['key' => $key, 'res' => $res, 'row' => $row, 'errors' => []]);
            break;
        }
        if ($a === 'new') {
            admin_page('form', ['key' => $key, 'res' => $res, 'row' => null, 'errors' => []]);
            break;
        }
        // list
        $list = crud_list($res, trim($_GET['q'] ?? ''), max(1, (int)($_GET['page'] ?? 1)));
        admin_page('list', ['key' => $key, 'res' => $res, 'list' => $list]);
        break;

    case 'orders':
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            verify_csrf();
            $oid = (int)($_POST['oid'] ?? 0);
            $status = (string)($_POST['status'] ?? 'baru');
            db()->prepare('UPDATE orders SET status = ?, updated_at = ? WHERE id = ?')
                ->execute([$status, date('c'), $oid]);
            audit_log('order_status', 'order', $oid, 'status → ' . $status);
            /* Email transaksional per status ke customer (step 80) */
            $st2 = db()->prepare('SELECT * FROM orders WHERE id = ?');
            $st2->execute([$oid]);
            if ($o = $st2->fetch(PDO::FETCH_ASSOC)) {
                $st3 = db()->prepare('SELECT * FROM order_items WHERE order_id = ?');
                $st3->execute([$oid]);
                $o['items'] = $st3->fetchAll(PDO::FETCH_ASSOC);
                send_order_email($o, $status);
            }
            flash('Status pesanan diperbarui.');
            redirect('/admin?p=orders');
        }
        $status = $_GET['status'] ?? '';
        $where = $status ? 'WHERE status = ' . db()->quote($status) : '';
        $orders = db()->query("SELECT * FROM orders $where ORDER BY id DESC LIMIT 100")->fetchAll(PDO::FETCH_ASSOC);
        admin_page('orders', ['orders' => $orders, 'status' => $status]);
        break;

    case 'order':
        $oid = (int)($_GET['id'] ?? 0);
        $st = db()->prepare('SELECT * FROM orders WHERE id = ?');
        $st->execute([$oid]);
        $order = $st->fetch(PDO::FETCH_ASSOC);
        if ($order) {
            $st = db()->prepare('SELECT * FROM order_items WHERE order_id = ?');
            $st->execute([$oid]);
            $order['items'] = $st->fetchAll(PDO::FETCH_ASSOC);
        }
        admin_page('order-detail', ['order' => $order]);
        break;

    case 'import':
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['do'] ?? '') === '1') {
            verify_csrf();
            if (!empty($_FILES['csv']['tmp_name'])) {
                $report = csv_import_products($_FILES['csv']['tmp_name']);
                audit_log('import', 'products', null, 'import CSV: ' . (is_array($report) ? count($report) . ' baris laporan' : 'selesai'));
                admin_page('import', ['report' => $report]);
                break;
            }
            flash('File CSV tidak terbaca.', 'error');
        }
        admin_page('import', ['report' => null]);
        break;

    case 'export':
        csv_export_products();
        exit;

    case 'template':
        csv_template();
        exit;

    case 'settings':
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            verify_csrf();
            $allowed = array_keys(default_settings());
            $changed = [];
            foreach ($_POST as $k => $v) {
                if (in_array($k, $allowed, true)) { save_setting($k, trim((string)$v)); $changed[] = $k; }
            }
            /* Checkbox yang tidak dicentang tidak dikirim browser — paksa '0' agar
               maintenance/PPN/2FA bisa dimatikan lagi dari UI */
            foreach (['tax_enabled', '2fa_enabled', 'maintenance'] as $bk) {
                if (!isset($_POST[$bk])) { save_setting($bk, '0'); $changed[] = $bk . '=0'; }
            }
            audit_log('settings', 'site', null, 'diperbarui: ' . implode(', ', $changed));
            flash('Pengaturan tersimpan.');
            redirect('/admin?p=settings');
        }
        admin_page('settings', ['defs' => default_settings()]);
        break;

    /* ---------- Audit log viewer (step 67) ---------- */
    case 'audit':
        $fa = trim($_GET['action'] ?? '');
        $where = $fa !== '' ? 'WHERE action LIKE ' . db()->quote('%' . $fa . '%') : '';
        $logs = db()->query("SELECT * FROM audit_log $where ORDER BY id DESC LIMIT 200")->fetchAll(PDO::FETCH_ASSOC);
        admin_page('audit', ['logs' => $logs, 'fa' => $fa]);
        break;

    /* ---------- REST API keys (step 70) ---------- */
    case 'api':
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            verify_csrf();
            $act = (string)($_POST['act'] ?? '');
            if ($act === 'gen') {
                $name = trim($_POST['name'] ?? '') ?: 'API key';
                $plain = 'ssk_sk_' . bin2hex(random_bytes(24));
                db()->prepare('INSERT INTO api_keys (name, prefix, key_hash, scopes, active, created_at) VALUES (?,?,?,?,1,?)')
                    ->execute([$name, substr($plain, 0, 11), hash('sha256', $plain), 'read', date('c')]);
                audit_log('api_key_create', 'api_key', (int)db()->lastInsertId(), $name);
                flash('Key dibuat — SALIN SEKARANG, tidak ditampilkan lagi: ' . $plain);
            } elseif ($act === 'revoke') {
                db()->prepare('UPDATE api_keys SET active = 0 WHERE id = ?')->execute([(int)($_POST['kid'] ?? 0)]);
                audit_log('api_key_revoke', 'api_key', (int)($_POST['kid'] ?? 0), '');
                flash('Key dinonaktifkan.');
            } elseif ($act === 'del') {
                db()->prepare('DELETE FROM api_keys WHERE id = ?')->execute([(int)($_POST['kid'] ?? 0)]);
                audit_log('api_key_delete', 'api_key', (int)($_POST['kid'] ?? 0), '');
                flash('Key dihapus.');
            }
            redirect('/admin?p=api');
        }
        $keys = db()->query('SELECT id, name, prefix, scopes, last_used_at, active, created_at FROM api_keys ORDER BY id DESC')->fetchAll(PDO::FETCH_ASSOC);
        admin_page('api', ['keys' => $keys]);
        break;

    /* ---------- Export lengkap (step 68) ---------- */
    case 'export_orders':
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="orders-' . date('Ymd-Hi') . '.csv"');
        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF"); // BOM agar Excel membaca UTF-8
        fputcsv($out, ['code', 'tanggal', 'nama', 'telepon', 'email', 'alamat', 'catatan', 'subtotal', 'ongkir', 'pajak', 'total', 'status', 'pembayaran']);
        foreach (db()->query('SELECT * FROM orders ORDER BY id DESC') as $o) {
            fputcsv($out, [$o['code'], $o['created_at'], $o['name'], $o['phone'], $o['email'], $o['address'], $o['note'],
                           $o['subtotal'], $o['shipping'], $o['tax'], $o['total'], $o['status'], $o['payment_method']]);
        }
        fputcsv($out, []);
        fputcsv($out, ['== DETAIL ITEM ==']);
        fputcsv($out, ['kode_pesanan', 'produk', 'sku', 'harga', 'qty']);
        foreach (db()->query('SELECT o.code, i.name, i.sku, i.price, i.qty FROM order_items i JOIN orders o ON o.id = i.order_id') as $r) {
            fputcsv($out, array_values($r));
        }
        audit_log('export', 'orders', null, 'CSV lengkap + items');
        fclose($out);
        exit;

    case 'export_csv':
        $res2 = admin_resources()[$_GET['r'] ?? 'product'] ?? null;
        if (!$res2) { flash('Resource tidak dikenal.', 'error'); redirect('/admin'); }
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . ($_GET['r'] ?? 'product') . '-' . date('Ymd-Hi') . '.csv"');
        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF");
        $cols = array_merge(['id'], array_column($res2['fields'], 'name'), ['created_at', 'updated_at']);
        fputcsv($out, $cols);
        foreach (db()->query('SELECT * FROM ' . $res2['table'] . ' ORDER BY id DESC') as $r) {
            fputcsv($out, array_map(fn($c) => is_array($r[$c] ?? null) ? json_encode($r[$c], JSON_UNESCAPED_UNICODE) : ($r[$c] ?? ''), $cols));
        }
        audit_log('export', ($_GET['r'] ?? 'product'), null, 'CSV semua entri');
        fclose($out);
        exit;

    case 'feeds':
        admin_page('feeds', [
            'rows' => (int)db()->query('SELECT COUNT(*) FROM products WHERE published = 1')->fetchColumn(),
            'base' => base_url(),
        ]);
        break;

    case 'product_gen':
        verify_csrf();
        header('Content-Type: application/json; charset=UTF-8');
        $st = db()->prepare('SELECT * FROM products WHERE id = ? LIMIT 1');
        $st->execute([(int)($_POST['id'] ?? 0)]);
        $r = $st->fetch(PDO::FETCH_ASSOC);
        if (!$r) { http_response_code(404); echo json_encode(['error' => 'Produk tidak ditemukan'], JSON_UNESCAPED_UNICODE); break; }
        $out = ai_generate_product(annotate_products([$r])[0]);
        audit_log('ai_generate', 'product', (int)$r['id'], 'draft deskripsi+meta dibuat dari specs');
        echo json_encode($out, JSON_UNESCAPED_UNICODE);
        break;

    case 'media':
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['act'] ?? '') === 'resize_all') {
            verify_csrf();
            $n = 0;
            foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator(ssk_config()['upload_dir'], FilesystemIterator::SKIP_DOTS)) as $f) {
                if ($f->isFile() && ssk_img_resize($f->getPathname())) $n++;
            }
            audit_log('media_resize', 'media', null, "$n gambar di-resize ≤1600px");
            flash("$n gambar di-resize ke lebar maks 1600px.");
            redirect('/admin?p=media');
        }
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['act'] ?? '') === 'del') {
            verify_csrf();
            $path = realpath(SSK_ROOT . '/' . ltrim((string)($_POST['path'] ?? ''), '/'));
            $upRoot = realpath(SSK_ROOT . '/uploads');
            if ($path && str_starts_with($path, $upRoot)) @unlink($path);
            flash('File dihapus.');
            redirect('/admin?p=media');
        }
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_FILES['media']['tmp_name'])) {
            verify_csrf();
            $up = upload_image('media', 'media');
            if ($up) { flash('File ter-upload.'); redirect('/admin?p=media'); }
        }
        $files = [];
        if (is_dir(SSK_ROOT . '/uploads')) {
            $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(SSK_ROOT . '/uploads'));
            foreach ($it as $f) {
                if ($f->isFile()) {
                    $rel = '/uploads/' . substr($f->getPathname(), strlen(SSK_ROOT . '/uploads') + 1);
                    $files[] = ['path' => str_replace('\\', '/', $rel), 'size' => $f->getSize(), 'mtime' => $f->getMTime()];
                }
            }
        }
        usort($files, fn($a, $b) => $b['mtime'] <=> $a['mtime']);
        admin_page('media', ['files' => $files]);
        break;

    case 'messages':
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            verify_csrf();
            db()->prepare('UPDATE contact_messages SET is_read = 1 WHERE id = ?')->execute([(int)($_POST['mid'] ?? 0)]);
            redirect('/admin?p=messages');
        }
        $messages = db()->query('SELECT * FROM contact_messages ORDER BY id DESC LIMIT 100')->fetchAll(PDO::FETCH_ASSOC);
        admin_page('messages', ['messages' => $messages]);
        break;

    default:
        admin_page('dashboard', ['s' => dashboard_stats()]);
}

/* ---------- CSV: import produk ---------- */

function csv_import_products(string $file): array {
    $rep = ['inserted' => 0, 'updated' => 0, 'skipped' => 0, 'errors' => []];
    $fh = fopen($file, 'r');
    if (!$fh) { $rep['errors'][] = 'File tidak bisa dibuka.'; return $rep; }
    $header = array_map(fn($h) => strtolower(trim(str_replace('﻿', '', $h))), (array)fgetcsv($fh));
    if (!in_array('name', $header, true)) { $rep['errors'][] = 'Header tidak valid — kolom "name" wajib ada. Download template dulu.'; return $rep; }

    $catId = []; $brandId = [];
    foreach (db()->query('SELECT id, slug FROM categories') as $r) $catId[$r['slug']] = (int)$r['id'];
    foreach (db()->query('SELECT id, slug FROM brands') as $r) $brandId[$r['slug']] = (int)$r['id'];
    $now = date('c');
    $lineno = 1;

    while (($row = fgetcsv($fh)) !== false) {
        $lineno++;
        if (count($row) === 1 && trim((string)$row[0]) === '') continue;
        $d = array_combine($header, array_pad(array_slice($row, 0, count($header)), count($header), '')) ?: [];
        $name = trim((string)($d['name'] ?? ''));
        if ($name === '') { $rep['skipped']++; $rep['errors'][] = "Baris $lineno: kolom name kosong."; continue; }
        $slug = $d['slug'] ?? '' ?: slugify($name);
        $specs = [];
        foreach (array_filter(array_map('trim', explode(';', (string)($d['specs'] ?? '')))) as $pair) {
            if (str_contains($pair, '=')) [$k, $v] = explode('=', $pair, 2);
            else [$k, $v] = [$pair, ''];
            if (trim($k) !== '') $specs[slugify(trim($k))] = trim($v);
        }
        $images = array_values(array_filter(array_map('trim', explode('|', (string)($d['images'] ?? '')))));
        $vals = [
            'sku' => trim((string)($d['sku'] ?? '')) ?: strtoupper(substr($slug, 0, 24)),
            'slug' => $slug, 'name' => $name,
            'brand_id' => $brandId[slugify((string)($d['brand'] ?? ''))] ?? null,
            'category_id' => $catId[slugify((string)($d['category'] ?? ''))] ?? null,
            'price' => (int)preg_replace('/\D/', '', (string)($d['price'] ?? '0')),
            'compare_at' => (int)preg_replace('/\D/', '', (string)($d['compare_at'] ?? '0')) ?: null,
            'stock' => $d['stock'] !== '' ? (int)$d['stock'] : null,
            'unit' => trim((string)($d['unit'] ?? '')) ?: 'unit',
            'short_desc' => $d['short_desc'] ?? '',
            'description' => $d['description'] ?? '',
            'specs' => json_encode($specs, JSON_UNESCAPED_UNICODE),
            'images' => json_encode($images, JSON_UNESCAPED_SLASHES) ?: '[]',
            'featured' => (int)in_array(strtolower((string)($d['featured'] ?? '')), ['1', 'ya', 'yes', 'true'], true),
            'published' => (int)!in_array(strtolower((string)($d['published'] ?? '')), ['0', 'draft', 'no', 'false'], true),
            'meta_title' => $d['meta_title'] ?? null,
            'meta_description' => $d['meta_description'] ?? null,
            'updated_at' => $now,
        ];
        // Upsert by sku / slug
        $st = db()->prepare('SELECT id FROM products WHERE sku = ? OR slug = ? LIMIT 1');
        $st->execute([$vals['sku'], $vals['slug']]);
        $exist = $st->fetchColumn();
        try {
            if ($exist) {
                $set = implode(', ', array_map(fn($c) => "$c = ?", array_keys($vals)));
                db()->prepare("UPDATE products SET $set WHERE id = ?")->execute([...array_values($vals), (int)$exist]);
                $rep['updated']++;
            } else {
                $vals['created_at'] = $now;
                $fields = implode(', ', array_keys($vals));
                db()->prepare('INSERT INTO products (' . $fields . ') VALUES (' . implode(',', array_fill(0, count($vals), '?')) . ')')
                    ->execute(array_values($vals));
                $rep['inserted']++;
            }
        } catch (Throwable $e) {
            $rep['errors'][] = "Baris $lineno: " . $e->getMessage();
            $rep['skipped']++;
        }
    }
    fclose($fh);
    return $rep;
}

function csv_export_products(): void {
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="produk-' . date('Ymd') . '.csv"');
    $out = fopen('php://output', 'w');
    fputs($out, "\xEF\xBB\xBF");
    fputcsv($out, ['sku', 'slug', 'name', 'brand', 'category', 'price', 'compare_at', 'stock', 'unit', 'short_desc', 'description', 'specs', 'featured', 'published', 'meta_title', 'meta_description']);
    foreach (db()->query('SELECT p.*, b.slug AS bslug, c.slug AS cslug FROM products p
        LEFT JOIN brands b ON b.id = p.brand_id LEFT JOIN categories c ON c.id = p.category_id') as $r) {
        $specs = [];
        foreach ((json_decode($r['specs'] ?? '[]', true) ?: []) as $k => $v) $specs[] = "$k=$v";
        fputcsv($out, [$r['sku'], $r['slug'], $r['name'], $r['bslug'], $r['cslug'], $r['price'], $r['compare_at'], $r['stock'], $r['unit'],
            $r['short_desc'], '', implode(';', $specs), $r['featured'], $r['published'], $r['meta_title'], $r['meta_description']]);
    }
    fclose($out);
    exit;
}

function csv_template(): void {
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="template-import-produk.csv"');
    $out = fopen('php://output', 'w');
    fputs($out, "\xEF\xBB\xBF");
    fputcsv($out, ['sku', 'slug', 'name', 'brand', 'category', 'price', 'compare_at', 'stock', 'unit', 'short_desc', 'description', 'specs', 'featured', 'published', 'meta_title', 'meta_description', 'images']);
    fputcsv($out, ['KPR-DKIN-001', 'daikin-jt90bcbby1l', 'Kompresor Daikin Rotary 1PK R32', 'daikin', 'kompresor', '1185000', '1450000', '42', 'unit', 'Kompresor rotary original', 'Deskripsi lengkap...', 'refrigerant=R32;capacity=1.0', '1', '1', 'SEO Title', 'SEO description', '/assets/img/products/contoh.webp']);
    fclose($out);
    exit;
}
