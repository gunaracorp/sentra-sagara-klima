<?php
/**
 * SENTRA SAGARA KLIMA CMS — Helpers
 * ----------------------
 * Escape output, slug, markdown ringan & aman, CSRF, format Rupiah,
 * upload gambar (GD → WebP), link WhatsApp, audit log, auth guard admin.
 */

declare(strict_types=1);

/* ---------- Output & string ---------- */

if (!function_exists('e')) {
    function e(mixed $v): string
    {
        return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

/** Nilai POST null-safe sebagai string ter-trim (v1.12.0 JALAK SUREN).
 *  Form terpotong (post_max_size), field opsional, atau klien parsial tidak
 *  lagi memicu "Undefined array key" / TypeError — dulu puluhan bacaan
 *  langsung $_POST['x'] memicu warning dan nilai diam-diam salah. */
function post_str(string $key, string $default = ''): string
{
    $v = $_POST[$key] ?? $default;
    return is_scalar($v) ? trim((string)$v) : $default;
}

/** Nilai POST null-safe sebagai int (v1.12.0). */
function post_int(string $key, int $default = 0): int
{
    $v = $_POST[$key] ?? $default;
    return is_scalar($v) ? (int)$v : $default;
}

function slugify(string $s): string
{
    $s = strtolower(trim($s));
    if (function_exists('transliterator_transliterate')) {
        $t = @transliterator_transliterate('Any-Latin; Latin-ASCII', $s);
        if (is_string($t) && $t !== '') {
            $s = $t;
        }
    }
    $s = preg_replace('~[^a-z0-9\x{4e00}-\x{9fa5}]+~u', '-', $s) ?? '-';
    $s = trim($s, '-');
    return $s !== '' ? substr($s, 0, 200) : 'item-' . substr(md5(uniqid()), 0, 6);
}

function money(int|float|null $n): string
{
    if ($n === null || (int)$n <= 0) {
        return current_lang() === 'zh' ? '询价' : (current_lang() === 'en' ? 'Ask price' : 'Hubungi Kami');
    }
    return 'Rp ' . number_format((float)$n, 0, ',', '.');
}

function excerpt_of(string $text, int $len = 160): string
{
    $text = trim(preg_replace('~\s+~u', ' ', strip_tags($text)) ?? '');
    if (mb_strlen($text) <= $len) {
        return $text;
    }
    return rtrim(mb_substr($text, 0, $len)) . '…';
}

/* ---------- CSRF ---------- */

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(24));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

function csrf_check(): bool
{
    $ok = isset($_POST['_csrf'], $_SESSION['csrf'])
        && is_string($_POST['_csrf'])
        && hash_equals($_SESSION['csrf'], $_POST['_csrf']);
    if (!$ok) {
        http_response_code(419);
    }
    return $ok;
}

/** Wajib untuk semua handler POST admin: hentikan bila CSRF invalid.
 *  v1.11.0: dulu cuma `exit` → layar putih tanpa penjelasan. Kini halaman
 *  ramah yang menjelaskan dua penyebab tersering:
 *  1) sesi/token kedaluwarsa  2) total upload melebihi post_max_size server
 *     (ciri khas: $_POST kosong padahal ada file dikirim — SEMUA field hilang,
 *      bukan cuma gambar). */
function csrf_guard(): void
{
    if (csrf_check()) {
        return;
    }
    http_response_code(419);
    $len = (int)($_SERVER['CONTENT_LENGTH'] ?? 0);
    $tooBig = !($_POST) && $len > 0;
    $pmax = ini_get('post_max_size') ?: '?';
    $msg = $tooBig
        ? 'Total ukuran unggahan (' . number_format($len / 1048576, 1) . ' MB) melebihi <code>post_max_size</code> server (' . e($pmax) . ') — <b>seluruh</b> data form ikut terbuang, termasuk teks.'
        : 'Token keamanan kedaluwarsa atau tidak cocok (form dibiarkan terlalu lama, atau cookie sesi bermasalah).';
    header('Content-Type: text/html; charset=utf-8');
    exit('<!DOCTYPE html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
        . '<title>419 — Form tidak terkirim</title></head><body style="font-family:system-ui,Segoe UI,sans-serif;background:#040c18;color:#dcebf7;'
        . 'display:flex;min-height:100vh;align-items:center;justify-content:center;margin:0">'
        . '<div style="max-width:520px;background:#0d223e;border:1px solid rgba(139,149,246,.35);border-radius:14px;padding:28px 30px">'
        . '<h2 style="margin:0 0 10px;color:#ffc233">🛡️ Form tidak terkirim (419)</h2>'
        . '<p style="line-height:1.7;margin:0 0 8px">' . $msg . '</p>'
        . ($tooBig ? '<p style="line-height:1.7;margin:0 0 8px">Solusi: unggah <b>lebih sedikit gambar per kali simpan</b> '
            . '(sisanya lewat Edit produk), atau kompres gambar di bawah 5 MB per file. Admin hosting juga bisa menaikkan '
            . '<code>post_max_size</code> &amp; <code>upload_max_filesize</code> (mis. 64M) lewat MultiPHP INI Editor cPanel.</p>' : '')
        . '<p style="margin:18px 0 0"><a href="javascript:history.back()" style="background:linear-gradient(135deg,#8b95f6,#6d5bf0);color:#fff;'
        . 'padding:10px 22px;border-radius:10px;text-decoration:none;font-weight:700">← Kembali ke form</a></p>'
        . '</div></body></html>');
}

/* ---------- TOC otomatis artikel (Roadmap #53) ---------- */

/**
 * Ekstrak daftar isi dari konten markdown: heading ## dan ###.
 * id dihitung sama persis dengan anchor yang dipasang markdown()
 * (h-slugify(text)) — konsisten keduanya.
 * return: [[level, text, id], …]
 */
function toc_items(string $markdownRaw): array
{
    $out = [];
    foreach (explode("\n", str_replace("\r\n", "\n", $markdownRaw)) as $ln) {
        if (preg_match('~^(#{2,3})\s+(.+?)\s*#*\s*$~', trim($ln), $m)) {
            $text = trim($m[2]);
            $out[] = [strlen($m[1]), $text, 'h-' . slugify(strip_tags($text))];
        }
    }
    return $out;
}

/**
 * Timestamp tanggal artikel yang benar walau kolom campur format
 * (seed lama = int timestamp, admin = ISO-8601) — BUG-1 v1.5.0.
 * Fallback time() hanya bila nilai kosong/tak valid.
 */
function art_ts(mixed $v): int
{
    $v = trim((string)$v);
    if ($v === '') {
        return time();
    }
    if (is_numeric($v)) {
        return (int)$v > 1e12 ? (int)($v / 1000) : (int)$v;
    }
    return strtotime($v) ?: time();
}

/* ---------- Markdown ringan & aman (escape dulu, baru format) ---------- */

function markdown(string $raw): string
{
    $src  = str_replace("\r\n", "\n", $raw);
    $lines = explode("\n", $src);
    $html = [];
    $list = null;   // 'ul' | 'ol' | null
    $para = [];

    $flushPara = function () use (&$para, &$html) {
        if ($para) {
            $html[] = '<p>' . implode("\n", $para) . '</p>';
            $para = [];
        }
    };
    $closeList = function () use (&$list, &$html) {
        if ($list) {
            $html[] = "</$list>";
            $list = null;
        }
    };
    $inline = function (string $s): string {
        $s = e($s);
        $s = preg_replace('/`([^`]+)`/', '<code>$1</code>', $s) ?? $s;
        $s = preg_replace('/\*\*([^*]+)\*\*/', '<strong>$1</strong>', $s) ?? $s;
        $s = preg_replace('/\*([^*]+)\*/', '<em>$1</em>', $s) ?? $s;
        $s = preg_replace('/!\[([^\]]*)\]\(([^)\s]+)\)/', '<img src="$2" alt="$1" loading="lazy" decoding="async">', $s) ?? $s;
        $s = preg_replace('/\[([^\]]+)\]\(([^)\s]+)\)/', '<a href="$2" rel="noopener">$1</a>', $s) ?? $s;
        return $s;
    };

    foreach ($lines as $ln) {
        $ln = rtrim($ln);
        if ($ln === '') {
            $flushPara();
            $closeList();
            continue;
        }
        if (preg_match('~^(#{1,4})\s+(.*)$~', $ln, $m)) {
            $flushPara();
            $closeList();
            $lvl = strlen($m[1]);
            /* TOC otomatis (Roadmap #53): heading diberi id anchor stabil agar
               daftar isi di halaman artikel bisa melompat ke bagiannya. */
            $hid = 'h-' . slugify(strip_tags((string)$m[2]));
            $html[] = "<h$lvl id=\"" . e($hid) . "\">" . $inline($m[2]) . "</h$lvl>";
            continue;
        }
        if (preg_match('~^\s*[-*]\s+(.*)$~', $ln, $m)) {
            $flushPara();
            if ($list !== 'ul') {
                $closeList();
                $html[] = '<ul>';
                $list = 'ul';
            }
            $html[] = '<li>' . $inline($m[1]) . '</li>';
            continue;
        }
        if (preg_match('~^\s*\d+[.)]\s+(.*)$~', $ln, $m)) {
            $flushPara();
            if ($list !== 'ol') {
                $closeList();
                $html[] = '<ol>';
                $list = 'ol';
            }
            $html[] = '<li>' . $inline($m[1]) . '</li>';
            continue;
        }
        if (preg_match('~^>\s?(.*)$~', $ln, $m)) {
            $flushPara();
            $closeList();
            $html[] = '<blockquote><p>' . $inline($m[1]) . '</p></blockquote>';
            continue;
        }
        if (preg_match('~^(---+|\*\*\*+)$~', $ln)) {
            $flushPara();
            $closeList();
            $html[] = '<hr>';
            continue;
        }
        $closeList();
        $para[] = $inline($ln);
    }
    $flushPara();
    $closeList();
    return implode("\n", $html);
}

/* ---------- Upload gambar (GD, output WebP + thumbnail) ---------- */

/** Inti proses satu entri file upload (v1.10.0) — dipakai wrapper single & multiple.
 *  $f = entri file ala $_FILES (tmp_name/size/error). Seluruh hardening lama tetap:
 *  5 MB, finfo, resize ≤1600px, chip watermark, WebP + thumbnail 400px. */
function image_save_upload(array $f, string $subdir, bool $chip = false, string $nameBase = ''): ?string
{
    if (($f['error'] ?? 1) !== UPLOAD_ERR_OK) {
        return null;
    }
    /* Hardening upload (Roadmap #8): batas ukuran 5 MB — anti upload raksasa
       yang menghabiskan disk/kuota hosting */
    if ((int)($f['size'] ?? 0) > 5 * 1024 * 1024) {
        return null;
    }
    // Validasi tipe via finfo (bukan ekstensi) — anti file jahat berkedok gambar
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']) ?: '';
    if (!in_array($mime, ['image/jpeg', 'image/png', 'image/webp', 'image/gif'], true)) {
        return null;
    }
    /* v1.19.0 KUCIAK EMAS — anti "path hantu": kegagalan disk (folder tak
       writable, disk penuh, GD gagal menulis) kini WAJIB mengembalikan null
       + ALASAN spesifik di $GLOBALS['sagara_upload_fail']. Dulu path hantu
       tersimpan rapi di DB tanpa peringatan → gambar diam-diam rusak di
       halaman produk. Kini admin selalu melihat penyebabnya di flash. */
    $fail = function (string $msg): null {
        $GLOBALS['sagara_upload_fail'] = $msg;
        return null;
    };
    /* v1.22.0 — anti gambar duplikat: hash DIBANDINGKAN dari file hasil simpan
       (bukan file asli — asli diubah GD ke WebP sehingga bytes-nya beda).
       Bila identik dengan gambar lain di Media Library / batch yang sama,
       file kembar dihapus dan upload DITOLAK dengan alasan jelas. */
    $dedupe = function (string $rel): bool {
        $savedHash = @sha1_file(SSK_ROOT . $rel) ?: '';
        if ($savedHash === '') {
            return false;   /* tak bisa hash — biarkan lolos (dedupe best-effort) */
        }
        try {
            $stD = db()->prepare('SELECT path, title FROM media WHERE hash = ? AND path != ? LIMIT 1');
            $stD->execute([$savedHash, $rel]);
            if ($rowD = $stD->fetch()) {
                @unlink(SSK_ROOT . $rel);
                @unlink(SSK_ROOT . str_replace('.webp', '-thumb.webp', $rel));
                $GLOBALS['sagara_upload_fail'] = 'gambar identik sudah ada di Media Library: "'
                    . mb_substr((string)$rowD['title'], 0, 60) . '" (' . $rowD['path']
                    . ') — pakai tombol 🖼️ Pilih dari Media, tidak perlu upload ulang';
                return true;
            }
        } catch (Throwable) {
            /* tabel media belum ada — lewati cek DB */
        }
        if (!empty($GLOBALS['__upload_hashes_seen'][$savedHash])) {
            @unlink(SSK_ROOT . $rel);
            @unlink(SSK_ROOT . str_replace('.webp', '-thumb.webp', $rel));
            $GLOBALS['sagara_upload_fail'] = 'file duplikat — identik dengan file #' . $GLOBALS['__upload_hashes_seen'][$savedHash] . ' di batch upload yang sama';
            return true;
        }
        $GLOBALS['sagara_last_upload_hash'] = $savedHash;
        return false;
    };
    $subMonth = date('Ym');
    $dirAbs = SSK_ROOT . "/data/uploads/{$subdir}/{$subMonth}";
    if (!is_dir($dirAbs) && !@mkdir($dirAbs, 0775, true) && !is_dir($dirAbs)) {
        return $fail("folder upload tidak bisa dibuat: data/uploads/{$subdir}/{$subMonth} — periksa izin folder (755) di File Manager");
    }
    /* v1.22.0 — chmod folder eksplisit: umask hosting (mis. 0077 di PHP-FPM
       cPanel) bisa membuat mkdir 0775 menjadi 700 → web server 403 dan
       SEMUA gambar upload tidak tampil di storefront (insiden v1.21.x). */
    @chmod($dirAbs, 0775);
    if (!is_writable($dirAbs)) {
        return $fail("folder upload tidak writable: data/uploads/{$subdir}/{$subMonth} — File Manager → Permissions → 755");
    }
    /* Nama file (v1.14.0 GARUDA EMAS): $nameBase = slug produk →
       nama-produk-sagaraklima-NN (SEO Google Image Search). Random hex
       hanya saat nama sudah terpakai (anti overwrite file lama). */
    $name = $nameBase !== '' ? mb_substr(slugify($nameBase), 0, 80) : '';
    if ($name === '') {
        $name = date('Ymd-His') . '-' . bin2hex(random_bytes(4));
    } else {
        $bentrok = false;
        foreach (['webp', 'jpg', 'png', 'gif'] as $eNm) {
            if (is_file("{$dirAbs}/{$name}.{$eNm}") || is_file("{$dirAbs}/{$name}-thumb.{$eNm}")) {
                $bentrok = true;
                break;
            }
        }
        if ($bentrok) {
            $name .= '-' . bin2hex(random_bytes(3));
        }
    }

    $img = @imagecreatefromstring((string)file_get_contents($f['tmp_name']));
    if (!$img) {
        // gambar valid tapi GD gagal proses → simpan apa adanya
        $ext = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'][$mime];
        $rel = "/data/uploads/{$subdir}/{$subMonth}/{$name}.{$ext}";
        if (!@move_uploaded_file($f['tmp_name'], SSK_ROOT . $rel) || !is_file(SSK_ROOT . $rel)) {
            return $fail('file tidak bisa ditulis ke ' . $rel . ' — disk penuh / izin folder salah');
        }
        @chmod(SSK_ROOT . $rel, 0644);   /* v1.22.0 — wajib: web server beda user dgn PHP-FPM */
        if ($dedupe($rel)) {
            return null;
        }
        return $rel;
    }

    // Batasi dimensi maksimum 1600px
    [$w, $h] = [imagesx($img), imagesy($img)];
    $max = 1600;
    if (max($w, $h) > $max) {
        $scale = $max / max($w, $h);
        $nw = (int)round($w * $scale);
        $nh = (int)round($h * $scale);
        $dst = imagecreatetruecolor($nw, $nh);
        imagecopyresampled($dst, $img, 0, 0, 0, 0, $nw, $nh, $w, $h);
        imagedestroy($img);
        $img = $dst;
    }
    /* Chip watermark SENTRA SAGARA KLIMA opsional (Roadmap #52) — badge kecil kanan-bawah */
    if ($chip) {
        $txt = 'SENTRA SAGARA KLIMA';
        $fw = imagefontwidth(3);
        $fh = imagefontheight(3);
        $pad = 4;
        $bw = strlen($txt) * $fw + $pad * 2;
        $bh = $fh + $pad * 2;
        $bx = max(0, imagesx($img) - $bw - 6);
        $by = max(0, imagesy($img) - $bh - 6);
        $bg = imagecolorallocatealpha($img, 11, 17, 32, 45);
        $fg = imagecolorallocate($img, 255, 255, 255);
        imagefilledrectangle($img, $bx, $by, $bx + $bw, $by + $bh, $bg);
        imagestring($img, 3, $bx + $pad, $by + $pad, $txt, $fg);
    }
    /* Fallback ramah hosting tanpa WebP (BUG-6 v1.7.0): simpan format asli
       JPG/PNG/GIF — situs tetap jalan. Kini dengan verifikasi tulis. */
    if (!function_exists('imagewebp')) {
        $extFb = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/gif' => 'gif'][$mime] ?? 'jpg';
        $relFb = "/data/uploads/{$subdir}/{$subMonth}/{$name}.{$extFb}";
        $okFb = match ($extFb) {
            'png' => imagepng($img, SSK_ROOT . $relFb, 6),
            'gif' => imagegif($img, SSK_ROOT . $relFb),
            default => imagejpeg($img, SSK_ROOT . $relFb, 86),
        };
        imagedestroy($img);
        if (!$okFb || !is_file(SSK_ROOT . $relFb)) {
            return $fail('GD gagal menulis ' . $relFb . ' — disk penuh / izin folder salah');
        }
        @chmod(SSK_ROOT . $relFb, 0644);   /* v1.22.0 — anti 403 web server */
        if ($dedupe($relFb)) {
            imagedestroy($img);
            return null;
        }
        return $relFb;
    }
    $rel = "/data/uploads/{$subdir}/{$subMonth}/{$name}.webp";
    if (@imagewebp($img, SSK_ROOT . $rel, 86) === false || !is_file(SSK_ROOT . $rel)) {
        imagedestroy($img);
        return $fail('GD gagal menulis WebP ke ' . $rel . ' — disk penuh / izin folder / memori kurang');
    }
    @chmod(SSK_ROOT . $rel, 0644);   /* v1.22.0 — anti 403 web server */
    if ($dedupe($rel)) {
        imagedestroy($img);
        return null;
    }
    /* Thumbnail 400px untuk grid katalog (Roadmap #14) — kegagalan thumb
       tidak fatal (bukan bagian dari data produk). */
    if ($w > 400) {
        $th = (int)round($h * 400 / $w);
        $timg = imagecreatetruecolor(400, $th);
        imagecopyresampled($timg, $img, 0, 0, 0, 0, 400, $th, $w, $h);
        @imagewebp($timg, SSK_ROOT . str_replace('.webp', '-thumb.webp', $rel), 82);
        imagedestroy($timg);
        @chmod(SSK_ROOT . str_replace('.webp', '-thumb.webp', $rel), 0644);   /* v1.22.0 — anti 403 */
    }
    imagedestroy($img);
    return $rel;
}

/** Upload single (API lama, dipakai banner/bundling/merek/kategori/artikel/
 *  testimoni/media). Kompatibilitas penuh: bentuk name[] di field single lama
 *  kini memproses file pertama yang valid, bukan gagal diam-diam (bug laten
 *  v1.10.0 — $_FILES['error'] array selalu ≠ UPLOAD_ERR_OK → null senyap). */
function handle_image_upload(string $field, string $subdir = 'media', string $folder = '', bool $chip = false): ?string
{
    if (empty($_FILES[$field]) || !is_array($_FILES[$field])) {
        return null;
    }
    $f = $_FILES[$field];
    if (is_array($f['error'] ?? null)) {
        foreach ($f['error'] as $i => $err) {
            if ($err === UPLOAD_ERR_OK) {
                return image_save_upload(['tmp_name' => $f['tmp_name'][$i], 'size' => $f['size'][$i], 'error' => $err], $subdir, $chip);
            }
        }
        return null;
    }
    if (($f['error'] ?? 1) === UPLOAD_ERR_NO_FILE || ($f['error'] ?? 1) !== UPLOAD_ERR_OK) {
        return null;
    }
    return image_save_upload($f, $subdir, $chip);
}

/** Upload multiple — galeri produk 1–7 gambar (v1.10.0).
 *  Proses input <input type="file" name="…" multiple> penuh; hanya menyimpan
 *  maksimal $max file valid (sisanya diabaikan — batas tetap di pemanggil).
 *  v1.11.0: penolakan (ukuran/tipe/error) dicatat ke $GLOBALS['__upload_warn']
 *  supaya pemanggil bisa menampilkannya — dulu file gagal diam-diam dan produk
 *  malah tersimpan tanpa gambar (atau form di-abort) tanpa jejak di flash. */
function handle_image_uploads(string $field, string $subdir = 'media', int $max = 7, bool $chip = false, string $nameBase = ''): array
{
    $out = [];
    $warn = [];
    $GLOBALS['__upload_map'] = [];
    $GLOBALS['__upload_hashes_seen'] = [];   /* v1.22.0 — dedupe antar-file batch */
    $f = $_FILES[$field] ?? null;
    if (!$f || !is_array($f) || !is_array($f['error'] ?? null)) {
        $GLOBALS['__upload_warn'] = array_merge($GLOBALS['__upload_warn'] ?? [], $warn);
        return $out; /* bukan input multiple */
    }
    $total = count($f['error']);
    foreach ($f['error'] as $i => $err) {
        if (count($out) >= $max) {
            break;
        }
        if ($err !== UPLOAD_ERR_OK) {
            if ($err !== UPLOAD_ERR_NO_FILE) {
                $ket = [1 => 'melebihi upload_max_filesize server', 2 => 'melebihi MAX_FILE_SIZE form',
                    3 => 'terpotong (post_max_size)', 4 => 'tidak ada file', 6 => 'folder tmp hilang', 7 => 'gagal ditulis ke disk',
                    8 => 'diblokir ekstensi PHP'][$err] ?? 'gagal (kode ' . $err . ')';
                $warn[] = 'file #' . ($i + 1) . '/' . $total . ' ' . $ket;
            }
            continue;
        }
        /* v1.14.0 — nama file SEO per file: {nama-produk}-sagaraklima-01, -02, …
           v1.15.0 — peta token: $GLOBALS['__upload_map'][$i] = path, kunci =
           INDEX INPUT (bukan ordinal yg lolos), supaya token {{upload:N}}
           dari form selalu menunjuk file input ke-N meski ada file yang
           ditolak server (finfo) di tengah antrean — urutan galeri tidak
           pernah melompat. */
        $nmF = $nameBase !== '' ? sprintf('%s-%02d', $nameBase, $i + 1) : '';
        $GLOBALS['sagara_upload_fail'] = null;   /* v1.22.0 — alasan spesifik per file */
        $p = image_save_upload(['tmp_name' => $f['tmp_name'][$i], 'size' => $f['size'][$i], 'error' => $err], $subdir, $chip, $nmF);
        if ($p !== null) {
            $out[] = $p;
            $GLOBALS['__upload_map'][$i] = $p;
            if (!empty($GLOBALS['sagara_last_upload_hash'])) {
                $GLOBALS['__upload_hashes_seen'][$GLOBALS['sagara_last_upload_hash']] = $i + 1;
            }
        } else {
            $sz = (int)($f['size'][$i] ?? 0);
            $alasan = $GLOBALS['sagara_upload_fail'] ?? null;
            $warn[] = 'file #' . ($i + 1) . '/' . $total . ' ditolak'
                . ($alasan !== null ? ' — ' . $alasan
                    : ($sz > 5 * 1024 * 1024 ? ' — melebihi 5 MB' : ' — format tidak dikenali (bukan JPG/PNG/WebP/GIF valid)'));
        }
    }
    $GLOBALS['__upload_warn'] = array_merge($GLOBALS['__upload_warn'] ?? [], $warn);
    return $out;
}


/* ---------- Media Library v3 (v1.19.0 KUCIAK EMAS) ----------
   Satu sumber kebenaran: SEMUA gambar (produk, media manual, file di
   data/uploads) terdaftar di tabel media. WordPress-class, shared-hosting
   aman — tanpa symlink, tanpa dependency. */

/** Daftarkan path gambar ke tabel media. Idempoten (sudah ada = dilewati). */
function media_register_bulk(array $paths, string $folder = 'produk', string $titleBase = ''): int
{
    $n = 0;
    foreach ($paths as $i => $p) {
        $p = trim((string)$p);
        if ($p === '' || $p[0] !== '/' || mb_strlen($p) > 255) {
            continue;
        }
        $abs = SSK_ROOT . $p;
        $title = $titleBase !== ''
            ? sprintf('%s — gambar %02d', $titleBase, (int)$i + 1)
            : (string)pathinfo($p, PATHINFO_FILENAME);
        try {
            $st = db()->prepare('SELECT id FROM media WHERE path = ? LIMIT 1');
            $st->execute([$p]);
            if ($st->fetch()) {
                continue;
            }
            db()->prepare('INSERT INTO media (path, title, size, mime, folder, hash, created_at) VALUES (?,?,?,?,?,?,?)')
                ->execute([$p, mb_substr($title, 0, 190), (int)(@filesize($abs) ?: 0),
                    (function_exists('imagewebp') && str_ends_with($p, '.webp')) ? 'image/webp' : 'image', $folder,
                    (is_file($abs) ? (@sha1_file($abs) ?: '') : ''), date('c')]);
            $n++;
        } catch (Throwable) {
            /* tabel media belum ada (DB lama setengah upgrade) — lewati */
        }
    }
    return $n;
}

/** Berapa konten memakai file media ini? (produk + cover artikel + banner) */
function media_usage_count(string $path): int
{
    $n = 0;
    try {
        $like = '%' . $path . '%';
        $st = db()->prepare('SELECT COUNT(*) c FROM products WHERE images LIKE ?');
        $st->execute([$like]);
        $n += (int)$st->fetch()['c'];
        $st = db()->prepare('SELECT COUNT(*) c FROM articles WHERE cover = ?');
        $st->execute([$path]);
        $n += (int)$st->fetch()['c'];
        $st = db()->prepare('SELECT COUNT(*) c FROM banners WHERE image = ?');
        $st->execute([$path]);
        $n += (int)$st->fetch()['c'];
    } catch (Throwable) {
    }
    return $n;
}

/** Sinkron: daftarkan SELURUH gambar dari galeri produk ke Media Library. */
function media_sync_products(): int
{
    $n = 0;
    try {
        foreach (db()->query('SELECT id, name_id, images FROM products ORDER BY id') as $r) {
            $imgs = json_decode((string)($r['images'] ?? ''), true);
            if (!is_array($imgs) || !$imgs) {
                continue;
            }
            $imgs = array_filter($imgs, fn($x) => is_string($x) && str_starts_with($x, '/'));
            $n += media_register_bulk(array_values($imgs), 'produk', (string)$r['name_id']);
        }
    } catch (Throwable) {
    }
    return $n;
}

/**
 * Pindai folder data/uploads/ — daftarkan file yang belum tercatat di tabel
 * media (menangkap file lama/manual/FTP), plus hitung baris yatim (file hilang).
 * @return array{added:int, orphan:int}
 */
function media_scan_disk(): array
{
    $added = 0;
    $base = SSK_ROOT . '/data/uploads';
    $known = [];
    try {
        foreach (db()->query('SELECT path FROM media') as $r) {
            $known[$r['path']] = true;
        }
    } catch (Throwable) {
        return ['added' => 0, 'orphan' => 0];
    }
    if (!is_dir($base)) {
        return ['added' => 0, 'orphan' => 0];
    }
    $ri = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($base, FilesystemIterator::SKIP_DOTS));
    foreach ($ri as $file) {
        if (!$file->isFile()) {
            continue;
        }
        $ext = strtolower($file->getExtension());
        if (!in_array($ext, ['webp', 'jpg', 'jpeg', 'png', 'gif'], true)) {
            continue;
        }
        $rel = str_replace(SSK_ROOT, '', $file->getPathname());
        $rel = '/' . ltrim(str_replace(DIRECTORY_SEPARATOR, '/', $rel), '/');
        if (str_contains($rel, '-thumb.')) {
            continue;
        }
        if (isset($known[$rel])) {
            continue;
        }
        $seg = explode('/', trim($rel, '/'));
        $folder = ($seg[1] ?? '') !== 'uploads' ? '' : ($seg[2] ?? 'lainnya');
        if (preg_match('~^\d{6}$~', $folder)) {
            $folder = 'produk';
        }
        $n = media_register_bulk([$rel], $folder);
        $added += $n;
    }
    $orphan = 0;
    try {
        foreach (db()->query('SELECT id, path FROM media') as $r) {
            if (!is_file(SSK_ROOT . $r['path'])) {
                $orphan++;
            }
        }
    } catch (Throwable) {
    }
    return ['added' => $added, 'orphan' => $orphan];
}

/* ---------- WhatsApp ---------- */

/**
 * Link WhatsApp. $utm = true menambah parameter UTM agar sumber lead
 * terbaca di GA4/link tracker (Roadmap #63): utm_source=wa,
 * utm_medium=web, utm_campaign=halaman aktif.
 */
function wa_link(string $number, string $text = '', bool $utm = false): string
{
    $digits = preg_replace('/\D+/', '', $number) ?? '';
    if (str_starts_with($digits, '0')) {
        $digits = '62' . substr($digits, 1);
    }
    $url = 'https://wa.me/' . $digits;
    if ($text !== '') {
        $url .= '?text=' . rawurlencode($text);
    }
    if ($utm) {
        $camp = ltrim($GLOBALS['__route_path'] ?? '/', '/') ?: 'home';
        $url .= ($text !== '' ? '&' : '?') . 'utm_source=wa&utm_medium=web&utm_campaign=' . rawurlencode($camp);
    }
    return $url;
}

function wa_order_text(array $product): string
{
    $lang = current_lang();
    $name = tf($product, 'name');
    if ($lang === 'en') {
        return "Hello SENTRA SAGARA KLIMA, I want to ask about: {$name} (SKU " . ($product['sku'] ?? '-') . "). Is it in stock? Please send me your best quotation.";
    }
    if ($lang === 'zh') {
        return "您好 SENTRA SAGARA KLIMA，我想咨询产品：{$name}（SKU " . ($product['sku'] ?? '-') . "）。请问有现货吗？请给我最优惠的报价。";
    }
    return "Halo SENTRA SAGARA KLIMA, saya tertarik produk: {$name} (SKU " . ($product['sku'] ?? '-') . "). Apakah ready stok? Mohon penawaran terbaiknya.";
}

/** Pesan WA untuk paket bundling (Roadmap #39) — daftar SKU + qty komponen */
function bundle_wa_text(array $bundle, array $items): string
{
    $lang = current_lang();
    $name = tf($bundle, 'title');
    $rows = [];
    foreach ($items as $it) {
        $rows[] = '- ' . tf($it, 'name') . ' (SKU ' . ($it['sku'] ?: '-') . ') x' . (int)$it['item_qty'];
    }
    $list = implode("\n", $rows);
    if ($lang === 'en') {
        return "Hello SENTRA SAGARA KLIMA, I am interested in the BUNDLE package: {$name}.\nComponents:\n{$list}\nPlease send me the best bundle quotation.";
    }
    if ($lang === 'zh') {
        return "您好 SENTRA SAGARA KLIMA，我对打包套餐感兴趣：{$name}。\n组成：\n{$list}\n请给我套餐最优惠报价。";
    }
    return "Halo SENTRA SAGARA KLIMA, saya tertarik paket BUNDLING: {$name}.\nKomponen:\n{$list}\nMohon penawaran terbaik untuk paket ini.";
}

/** Pesan WA kontekstual untuk widget mengambang (per halaman, per bahasa) */
function wa_context_text(): string
{
    $lang  = current_lang();
    $page  = $GLOBALS['__route_path'] ?? '/';
    $title = html_entity_decode(seo_title(), ENT_QUOTES, 'UTF-8');
    if ($lang === 'en') {
        return "Hello SENTRA SAGARA KLIMA, I need help with: {$title} ({$page}). Please advise availability & quotation.";
    }
    if ($lang === 'zh') {
        return "您好 SENTRA SAGARA KLIMA，我想咨询：{$title}（{$page}）。请告知库存与报价。";
    }
    return "Halo SENTRA SAGARA KLIMA, saya butuh bantuan untuk: {$title} ({$page}). Mohon info stok & penawarannya.";
}

/* ---------- Cache KV berbasis tabel settings (Roadmap #17) ---------- */

/** Nilai cache dengan TTL detik; null bila kedaluwarsa / tidak ada */
function cache_get(string $key): mixed
{
    $raw = setting('cache_' . $key);
    if ($raw === '') {
        return null;
    }
    $d = json_decode($raw, true);
    if (!is_array($d) || (int)($d['exp'] ?? 0) < time()) {
        return null;
    }
    return $d['v'];
}

/** Simpan nilai cache dengan TTL detik (default 10 menit) */
function cache_set(string $key, mixed $v, int $ttl = 600): void
{
    save_setting('cache_' . $key, json_encode(['v' => $v, 'exp' => time() + $ttl], JSON_UNESCAPED_UNICODE));
}

/**
 * Hapus kunci cache (invalidasi). Lebih benar daripada cache_set($k, [], 1) —
 * nilai [] masih dianggap HIT valid selama TTL berjalan, sehingga pemanggil
 * berikutnya mendapat hasil kosong palsu (bug v1.6.0 saat pengujian runtime).
 */
function cache_clear(string $key): void
{
    try {
        db()->prepare("DELETE FROM settings WHERE `key` = ?")->execute(['cache_' . $key]);
    } catch (Throwable) {
    }
}

/* ---------- Notifikasi Telegram (Roadmap #30) ---------- */

/** Kirim pesan ke chat Telegram; no-op bila token/chat belum diatur */
function tg_notify(string $text): bool
{
    $token = trim((string)setting('tg_bot_token'));
    $chat  = trim((string)setting('tg_chat_id'));
    if ($token === '' || $chat === '') {
        return false;
    }
    try {
        $url = 'https://api.telegram.org/bot' . $token . '/sendMessage';
        $ctx = stream_context_create(['http' => [
            'method'  => 'POST',
            'timeout' => 8,
            'ignore_errors' => true,
            'header'  => "Content-Type: application/x-www-form-urlencoded\r\n",
            'content' => http_build_query(['chat_id' => $chat, 'text' => $text]),
        ]]);
        return @file_get_contents($url, false, $ctx) !== false;
    } catch (Throwable) {
        return false;
    }
}

/* ---------- Dokumen penjualan (permintaan pemilik 2026-12-17) ---------- */

/** Nomor otomatis: KN-PEN|INV|SJ-YYYYMMDD-NNN (sekuens per hari per jenis) */
function document_next_number(string $jenis): string
{
    $kode = match ($jenis) {
        'invoice' => 'INV',
        'faktur'  => 'SJ',
        default   => 'PEN',
    };
    $prefix = 'KN-' . $kode . '-' . date('Ymd') . '-';
    $st = db()->prepare('SELECT COUNT(*) AS n FROM documents WHERE nomor LIKE ?');
    $st->execute([$prefix . '%']);
    return $prefix . str_pad((string)((int)$st->fetch()['n'] + 1), 3, '0', STR_PAD_LEFT);
}

/** Parse input harga gaya Indonesia: 1.250.000 / 1250000 / 1250,5 → float */
function parse_price_id(string $s): float
{
    $s = trim(str_replace(' ', '', $s));
    if ($s === '' || strtoupper($s) === 'NULL') {
        return 0.0;
    }
    if (preg_match('~^\d{1,3}(\.\d{3})+(,\d+)?$~', $s)) {
        $s = str_replace('.', '', $s);
    }
    $s = str_replace(',', '.', $s);
    return (float)preg_replace('~[^\d.]~', '', $s);
}

/* ---------- Thumbnail produk (Roadmap #14) ---------- */

/** Path thumbnail WebP 400px bila tersedia; fallback gambar asli */
function product_thumb(array $p): string
{
    $src = product_first_image($p['images'] ?? null);
    if ($src === '' || !str_ends_with($src, '.webp')) {
        return $src !== '' ? $src : '/assets/img/placeholder.webp';
    }
    $thumb = str_replace('.webp', '-thumb.webp', $src);
    return is_file(SSK_ROOT . $thumb) ? $thumb : $src;
}

/* ---------- Anti-spam kontak (Roadmap #2 & #3) ---------- */

/** True bila sesi+IP sudah melewati batas 3 pesan per jam */
function contact_rate_exceeded(): bool
{
    try {
        $sid = session_id() ?: '-';
        $ip  = $_SERVER['REMOTE_ADDR'] ?? '-';
        $st  = db()->prepare("SELECT COUNT(*) AS n FROM contact_rate
            WHERE (sid = ? OR ip = ?) AND created_at > ?");
        $st->execute([$sid, $ip, date('c', time() - 3600)]);
        return (int)($st->fetch()['n'] ?? 0) >= 3;
    } catch (Throwable) {
        return false;
    }
}

/** Catat satu pengiriman sah + bersihkan entri lebih tua dari 2 jam */
function contact_rate_hit(): void
{
    try {
        $sid = session_id() ?: '-';
        $ip  = $_SERVER['REMOTE_ADDR'] ?? '-';
        $st  = db()->prepare('INSERT INTO contact_rate (sid, ip, created_at) VALUES (?,?,?)');
        $st->execute([$sid, $ip, date('c')]);
        db()->exec("DELETE FROM contact_rate WHERE created_at < '" . date('c', time() - 7200) . "'");
    } catch (Throwable) {
    }
}

/* ---------- Audit log ---------- */

function audit(string $action, string $entity, ?int $entityId = null, string $detail = ''): void
{
    try {
        $st = db()->prepare('INSERT INTO audit_log (user_id, user_name, action, entity, entity_id, detail, ip, created_at)
            VALUES (?,?,?,?,?,?,?,?)');
        $st->execute([
            $_SESSION['admin_id'] ?? null,
            $_SESSION['admin_name'] ?? '-',
            $action, $entity, $entityId,
            mb_substr($detail, 0, 480),
            $_SERVER['REMOTE_ADDR'] ?? '-',
            date('c'),
        ]);
    } catch (Throwable) {
    }
}

/* ---------- Auth admin ---------- */

function admin_logged_in(): bool
{
    return !empty($_SESSION['admin_id']);
}

function admin_require(): void
{
    if (!admin_logged_in()) {
        header('Location: ' . u('/admin/login'));
        exit;
    }
    /* Session hardening (Roadmap #5): idle timeout panel admin — default 60 menit.
       Lewat batas → sesi dimusnahkan, admin diminta login ulang. */
    $idleMin = max(5, (int)(cfg()['admin_idle_minutes'] ?? 60));
    $last    = (int)($_SESSION['admin_last_active'] ?? 0);
    if ($last > 0 && (time() - $last) > $idleMin * 60) {
        audit('logout-idle', 'user', (int)$_SESSION['admin_id']);
        session_unset();
        session_destroy();
        header('Location: ' . u('/admin/login?idle=1'));
        exit;
    }
    $_SESSION['admin_last_active'] = time();
}

/** Delay anti brute-force: tidur progresif setelah beberapa gagal */
function login_throttle(): void
{
    $_SESSION['login_fails'] = ($_SESSION['login_fails'] ?? 0);
    if ($_SESSION['login_fails'] >= 3) {
        usleep(min(2000000, ($_SESSION['login_fails'] - 2) * 400000));
    }
}

/* ---------- Auth portal reseller (Roadmap #97) ----------
   Sesi terpisah dari admin — kunci sesi berbeda (customer_id),
   regenerasi id saat login, idle timeout 2 jam. */

function customer_logged_in(): bool
{
    return !empty($_SESSION['customer_id']);
}

function customer_require_login(): void
{
    if (!customer_logged_in()) {
        header('Location: ' . u('/reseller'));
        exit;
    }
    $last = (int)($_SESSION['customer_last_active'] ?? 0);
    if ($last > 0 && (time() - $last) > 7200) {
        session_unset();
        session_destroy();
        header('Location: ' . u('/reseller'));
        exit;
    }
    $_SESSION['customer_last_active'] = time();
}

function customer_logout(): void
{
    unset($_SESSION['customer_id'], $_SESSION['customer_name'], $_SESSION['customer_last_active']);
}

/* ---------- PWA manifest dinamis (Roadmap #85) ---------- */

/**
 * Manifest PWA dinamis: shortcut mengikuti 3 kategori terpopuler
 * (pageview /kategori/* 30 hari dari view_stats; fallback urutan sort).
 * Cache 60 menit. Fallback ke file statis bila DB bermasalah.
 */
function pwa_manifest(): string
{
    $static = SSK_ROOT . '/assets/manifest.webmanifest';
    $base = json_decode((string)@file_get_contents($static), true);
    if (!is_array($base)) {
        $base = ['name' => 'SENTRA SAGARA KLIMA', 'short_name' => 'SENTRA SAGARA KLIMA', 'start_url' => '/', 'display' => 'standalone', 'icons' => []];
    }
    $shortcuts = [];
    try {
        $top = cache_get('pwa_shortcuts');
        if (!is_array($top)) {
            $start = date('Y-m-d', time() - 29 * 86400);
            $st = db()->prepare("SELECT path, SUM(hits) n FROM view_stats
                WHERE d >= ? AND kind = 'page' AND path LIKE '/kategori/%'
                GROUP BY path ORDER BY n DESC LIMIT 3");
            $st->execute([$start]);
            $top = [];
            foreach ($st->fetchAll() as $r) {
                $slug = substr((string)$r['path'], strlen('/kategori/'));
                if ($slug !== '') {
                    $top[] = $slug;
                }
            }
            if (count($top) < 3) {
                $st = db()->prepare("SELECT slug FROM categories
                    WHERE slug NOT IN ('" . implode("','", array_map([db(), 'quote'], $top)) . "')
                    ORDER BY sort ASC LIMIT " . (3 - count($top)));
                $st->execute();
                foreach ($st->fetchAll() as $r) {
                    $top[] = $r['slug'];
                }
            }
            cache_set('pwa_shortcuts', $top, 3600);
        }
        foreach (array_slice($top, 0, 3) as $slug) {
            $cat = category_by_slug((string)$slug);
            if ($cat) {
                $shortcuts[] = [
                    'name'  => tf($cat, 'name'),
                    'url'   => u('/kategori/' . $cat['slug']),
                    'icons' => [['src' => '/assets/img/brand/icon-192.png', 'sizes' => '192x192']],
                ];
            }
        }
    } catch (Throwable) {
    }
    if (!$shortcuts) {
        /* fallback = shortcut statis dari manifest bawaan */
        $shortcuts = $base['shortcuts'] ?? [];
    }
    $base['shortcuts'] = $shortcuts;
    return json_encode($base, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
}

/* ---------- Misc view helpers ---------- */

function image_url(?string $path): string
{
    $path = trim((string)$path);
    if ($path === '') {
        return '/assets/img/placeholder.webp';
    }
    if (str_starts_with($path, 'http')) {
        return $path;
    }
    return $path;
}

/** URL gambar absolut (v1.10.0): path lokal → base_url()+path; URL http(s) penuh
 *  dikembalikan apa adanya — memperbaiki bug "base_url().image_url()" yang
 *  menghasilkan URL ganda rusak (https://sitehttps://…) saat gambar eksternal. */
function image_abs(?string $path): string
{
    $p = image_url($path);
    return str_starts_with($p, 'http') ? $p : base_url() . $p;
}

function product_first_image(?string $json): string
{
    $arr = json_decode((string)$json, true);
    return is_array($arr) && $arr ? ($arr[0] ?? '') : '';
}

function product_specs(array $p): array
{
    $specs = json_decode((string)($p['specs'] ?? ''), true);
    return is_array($specs) ? $specs : [];
}

function product_features(array $p): array
{
    $key = 'features_' . current_lang();
    $arr = json_decode((string)($p[$key] ?? ''), true);
    if (!$arr) {
        $arr = json_decode((string)($p['features_id'] ?? ''), true);
    }
    return is_array($arr) ? $arr : [];
}

function sort_options(): array
{
    /* Harga disembunyikan (kebijakan penawaran via WhatsApp) — opsi harga dihapus */
    return [
        'terbaru'  => t('sort_newest'),
        'terlaris' => t('sort_bestseller'),
        'nama'     => t('sort_name'),
    ];
}

function lang_switch_url(string $lang): string
{
    /* URL subbahasa aktif → /en/... /zh/... (Roadmap #51) */
    if (function_exists('sublang_on') && sublang_on()) {
        $path = $GLOBALS['__route_path'] ?? '/';
        $plain = preg_replace('#^/index\.php#', '', u_plain($path));
        $pre   = $lang === 'id' ? '' : '/' . $lang;
        return use_rewrite() ? $pre . $plain : '/index.php' . $pre . $plain;
    }
    $qs = $_GET;
    unset($qs['r']);
    $qs['lang'] = $lang;
    $path = $_SERVER['REQUEST_URI'] ?? '/';
    $parts = parse_url($path);
    $query = http_build_query($qs);
    return ($parts['path'] ?? '/') . ($query ? '?' . $query : '');
}

function active_nav(string $prefix): bool
{
    $r = '/' . trim(route_path(), '/');
    if ($prefix === '/') {
        return $r === '/';
    }
    return str_starts_with($r, $prefix);
}

/* ═══════════ Ikon SVG inline — v1.9.2 «UNGU BIRU» ═══════════
   Pengganti emoji UI (♥ ⚖ 🏷️ 💬 🧺 🔍 📞 ✉️ 🛡️ 💰 🚚 📦 🏠 ❄️ ⚙️ dst.) yang
   gagal render menjadi "?" pada sebagian font/hosting. Ikon 24×24, stroke
   currentColor — mewarisi warna konteks, konsisten di terang/gelap/print. */

function icon_svg(string $name, string $class = 'ic'): string
{
    static $I = [
        'search'    => '<circle cx="11" cy="11" r="7"/><path d="M16.5 16.5 21 21"/>',
        'zoom'      => '<circle cx="11" cy="11" r="7"/><path d="M16.5 16.5 21 21"/><path d="M11 8.5v5M8.5 11h5"/>',
        'cart'      => '<path d="M3 4h2l2.3 12.3a1.6 1.6 0 0 0 1.6 1.3h8.6a1.6 1.6 0 0 0 1.6-1.3L21 8H6"/><circle cx="10" cy="20.4" r="1.4"/><circle cx="17.4" cy="20.4" r="1.4"/>',
        'heart'     => '<path d="M12 20.3S3.4 15 3.4 9.3a4.9 4.9 0 0 1 8.6-3.2 4.9 4.9 0 0 1 8.6 3.2C20.6 15 12 20.3 12 20.3z"/>',
        'compare'   => '<path d="M8 7 4 11l4 4"/><path d="m16 7 4 4-4 4"/><path d="M4 11h16"/>',
        'chat'      => '<path d="M21 11.5a8.5 8.5 0 0 1-12.7 7.4L3 20l1.1-5.3A8.5 8.5 0 1 1 21 11.5z"/>',
        'wa'        => '<path class="ic-fill" d="M12 2.5A9.4 9.4 0 0 0 3.6 16.6L2.5 21.5l5-1.2A9.4 9.4 0 1 0 12 2.5z"/><path d="M8.8 7.8c.3 3 3.3 6 6.4 6.4l1.6-1.6 2.2.7v2.1c-.1.9-.9 1.5-1.8 1.4-4.7-.4-9.2-4.9-9.6-9.6-.1-.9.5-1.7 1.4-1.8h2.1l.7 2.2-1.6 1.6z" fill="#fff" stroke="none"/>',
        'phone'     => '<path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/>',
        'mail'      => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/>',
        'tag'       => '<path d="M12 2H4a2 2 0 0 0-2 2v8l9.3 9.3a2 2 0 0 0 2.8 0l7.2-7.2a2 2 0 0 0 0-2.8L12 2z"/><circle cx="7.5" cy="7.5" r="1.2"/>',
        'shield'    => '<path d="M12 2.5 20 6v5c0 4.9-3.4 8.6-8 10-4.6-1.4-8-5.1-8-10V6l8-3.5z"/>',
        'wallet'    => '<rect x="2.5" y="6.5" width="19" height="12" rx="2"/><path d="M2.5 10.5h19"/><circle cx="17" cy="14" r="1.1"/>',
        'truck'     => '<path d="M14 17H5V6h9v11z"/><path d="M14 9h4l3 3.5V17h-3"/><circle cx="7.5" cy="17.5" r="1.6"/><circle cx="17.5" cy="17.5" r="1.6"/>',
        'box'       => '<path d="m21 8-9-5-9 5v8l9 5 9-5V8z"/><path d="m3 8 9 5 9-5"/><path d="M12 13v8"/>',
        'home'      => '<path d="m3 10.5 9-7.5 9 7.5"/><path d="M5 9.5V20h14V9.5"/><path d="M10 20v-6h4v6"/>',
        'snowflake' => '<path d="M12 2v20"/><path d="m4.9 4.9 14.2 14.2"/><path d="M19.1 4.9 4.9 19.1"/>',
        'cog'       => '<circle cx="12" cy="12" r="3.2"/><path d="M12 2.8v2.6M12 18.6v2.6M21.2 12h-2.6M5.4 12H2.8M18.5 5.5l-1.8 1.8M7.3 16.7l-1.8 1.8M18.5 18.5l-1.8-1.8M7.3 7.3 5.5 5.5"/>',
        'flask'     => '<path d="M9.5 3h5"/><path d="M10.5 3v5.8L5.2 18a2 2 0 0 0 1.8 3h10a2 2 0 0 0 1.8-3l-5.3-9.2V3"/>',
        'wrench'    => '<path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/>',
        'building'  => '<rect x="4.5" y="3" width="15" height="18" rx="1"/><path d="M9 7h1.5M13.5 7H15M9 11h1.5M13.5 11H15M9 15h1.5M13.5 15H15"/><path d="M10.5 21v-3.5h3V21"/>',
        'cube'      => '<path d="m21 8-9-5-9 5v8l9 5 9-5V8z"/><path d="m3 8 9 5 9-5"/><path d="M12 13v8"/>',
        'pipe'      => '<path d="M7 3v6a4 4 0 0 0 4 4h10"/><path d="M4 3v6a7 7 0 0 0 7 7h10"/>',
        'droplet'   => '<path d="M12 2.7s6.3 6.6 6.3 10.8a6.3 6.3 0 0 1-12.6 0C5.7 9.3 12 2.7 12 2.7z"/>',
        'bolt'      => '<path d="M13 2 4.5 13.5H11L10 22l8.5-11.5H12L13 2z"/>',
        'fan'       => '<circle cx="12" cy="12" r="1.8"/><path d="M12 10.2C12 6.5 10.5 4.5 7.5 3.5c2.5-1.5 6.5 0 6.5 4 0 1.2-.4 2-1 2.7"/><path d="M13.8 12c3.7 0 5.7 1.5 6.7 4.5 1.5-2.5 0-6.5-4-6.5-1.2 0-2 .4-2.7 1"/><path d="M10.2 13.8c-3.7 0-5.7 1.5-6.7 4.5-1.5-2.5 0-6.5 4-6.5 1.2 0 2 .4 2.7 1"/>',
        'share'     => '<path d="M12 3v12"/><path d="m7 8 5-5 5 5"/><path d="M5 13v6a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2v-6"/>',
        'gift'      => '<rect x="3.5" y="8" width="17" height="4" rx="1"/><path d="M5 12v8.5h14V12"/><path d="M12 8v12.5"/><path d="M12 8s-1.6-4.5-4.2-4.5a2.1 2.1 0 0 0 0 4.2"/><path d="M12 8s1.6-4.5 4.2-4.5a2.1 2.1 0 0 1 0 4.2"/>',
        'trash'     => '<path d="M4 7h16"/><path d="M9.5 7V5a1 1 0 0 1 1-1h3a1 1 0 0 1 1 1v2"/><path d="m6.5 7 .8 12.2A2 2 0 0 0 9.3 21h5.4a2 2 0 0 0 2-1.8L17.5 7"/>',
        'pin'       => '<path d="M12 21s-7-5.8-7-11a7 7 0 0 1 14 0c0 5.2-7 11-7 11z"/><circle cx="12" cy="10" r="2.5"/>',
        'clock'     => '<circle cx="12" cy="12" r="9"/><path d="M12 7.5V12l3 2"/>',
        'user'      => '<circle cx="12" cy="8" r="4"/><path d="M4.5 20.5c.8-3.5 4-5.5 7.5-5.5s6.7 2 7.5 5.5"/>',
        'file'      => '<path d="M14 2.5H7a2 2 0 0 0-2 2v15a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7.5l-5-5z"/><path d="M14 2.5v5h5"/>',
        'folder'    => '<path d="M3 7a2 2 0 0 1 2-2h4l2 2.5h8a2 2 0 0 1 2 2V17a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V7z"/>',
        'fire'      => '<path d="M12 3c.5 3-4.5 5-4.5 9a4.5 4.5 0 0 0 9 0c0-2-1-3.3-2-4.5-.5 1.2-1.3 1.8-2 2 .5-2-.1-4.3-.5-6.5z"/>',
        'ig'        => '<rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.2" cy="6.8" r="1" class="ic-fill"/>',
        'fb'        => '<path d="M15.5 4.5H13a3 3 0 0 0-3 3v3H7.5v3H10v6h3v-6h2.5l.5-3H13v-2.5a.5.5 0 0 1 .5-.5h2z"/>',
        'tt'        => '<path d="M14 3v10.5a3.8 3.8 0 1 1-3.8-3.8"/><path d="M14 4.5c.8 2 2.5 3.3 4.5 3.5"/>',
    ];
    return '<svg class="' . $class . '" viewBox="0 0 24 24" aria-hidden="true">' . ($I[$name] ?? $I['box']) . '</svg>';
}

/* Ikon kategori dari slug — TIDAK membaca kolom `icon` di database karena
   nilainya emoji yang bisa rusak ("?") saat seeding; slug stabil. */
function category_icon(string $slug): string
{
    $map = [
        'ac-split'             => 'snowflake',
        'kompresor'            => 'cog',
        'refrigerant'          => 'flask',
        'spare-part-ac'        => 'wrench',
        'chiller-vrv-vrf'      => 'building',
        'mesin-pendingin'      => 'cube',
        'pipa-fitting'         => 'pipe',
        'oli-cairan'           => 'droplet',
        'aksesoris-ac'         => 'bolt',
        'evaporator-kondensor' => 'fan',
    ];
    return icon_svg($map[$slug] ?? 'box');
}
