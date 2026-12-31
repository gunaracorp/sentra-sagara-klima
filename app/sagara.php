<?php
/**
 * SENTRA SAGARA KLIMA CMS — Modul Sagara (port dari SSK main v2.0 Fase 8–9)
 * ==========================================================================
 * 1. all_products_ssk()  — katalog ternormalisasi (baris DB + field resolusi
 *    bahasa aktif) — sumber data tunggal untuk feed marketplace & asisten AI.
 * 2. Feed marketplace (step 77/78): Tokopedia TSV · Shopee CSV · Lazada CSV ·
 *    Google Merchant XML — dibuat live dari DB, selalu segar.
 * 3. AI God Mode (step 83/84/85): asisten Sagara (rule engine lokal + LLM
 *    opsional kompatibel OpenAI), rekomendasi personal dari riwayat lihat,
 *    auto-generate deskripsi & meta dari spesifikasi produk.
 *
 * Nol dependensi eksternal; curl hanya untuk ai_endpoint opsional.
 */

declare(strict_types=1);

/* ══════════════ 1. Katalog ternormalisasi ══════════════ */

/**
 * Semua produk published + join brand/kategori, field bahasa di-resolve.
 * Row mempertahankan kolom asli (name_id…, images JSON, specs JSON) untuk
 * kompatibilitas penuh dengan partial product-card, plus kunci turunan
 * `_name`, `_short`, `_desc`, `_images` (array), `_specs` (assoc),
 * `_brand_name`, `_cat_name`, `_cat_slug`, `_brand_logo`.
 */
function all_products_ssk(): array
{
    static $cache = null;
    if ($cache !== null) return $cache;
    $sql = 'SELECT p.*, b.name AS bname, b.logo AS blogo,
                   c.name_id AS cname_id, c.name_en AS cname_en, c.name_zh AS cname_zh, c.slug AS cslug
            FROM products p
            LEFT JOIN brands b ON b.id = p.brand_id
            LEFT JOIN categories c ON c.id = p.category_id
            WHERE ' . pub_sql('p') . '
            ORDER BY p.featured DESC, p.id ASC';
    $cache = [];
    $suf = '_' . current_lang();
    foreach (db()->query($sql) as $r) {
        $specs = [];
        try { $specs = (array)json_decode((string)$r['specs'], true, 512, JSON_THROW_ON_ERROR); } catch (Throwable) {}
        $imgs = [];
        try { $imgs = (array)json_decode((string)$r['images'], true, 512, JSON_THROW_ON_ERROR); } catch (Throwable) {}
        $r['_name']  = tf($r, 'name');
        $r['_short'] = tf($r, 'short');
        $r['_desc']  = tf($r, 'desc');
        $r['_images'] = $imgs;
        $r['_specs']  = $specs;
        $r['_brand_name'] = (string)($r['bname'] ?? '');
        /* categories trilingual — resolusi bahasa aktif → id → en → zh */
        $r['_cat_name'] = (string)($r['cname' . $suf] ?? '')
            ?: (string)($r['cname_id'] ?? '')
            ?: (string)($r['cname_en'] ?? '')
            ?: (string)($r['cname_zh'] ?? '')
            ?: '';
        $r['_cat_slug']   = (string)($r['cslug'] ?? '');
        $r['_brand_logo'] = (string)($r['blogo'] ?? '');
        $cache[] = $r;
    }
    return $cache;
}

/* ══════════════ 2. Feed marketplace (Fase 8 — step 77/78) ══════════════ */

function feed_rows(): array
{
    $out = [];
    foreach (all_products_ssk() as $p) {
        $desc = trim((string)($p['_short'] ?: strip_tags((string)$p['_desc'])));
        if ($desc === '') $desc = (string)$p['_name'];
        $desc = mb_substr($desc, 0, 3000);
        $out[] = [
            'sku' => ($p['sku'] ?? '') !== '' ? $p['sku'] : 'SSK-' . strtoupper(substr(md5((string)$p['slug']), 0, 8)),
            'name' => (string)$p['_name'],
            'desc' => $desc,
            'price' => (int)$p['price'],
            'stock' => $p['stock'] === null ? 999 : max(0, (int)$p['stock']),
            'link' => u('/produk/' . $p['slug']),
            'image' => image_url($p['_images'][0] ?? '/assets/img/placeholder.webp'),
            'brand' => (string)$p['_brand_name'],
            'cat' => (string)$p['_cat_name'],
            'min_order' => max(1, (int)($p['min_order'] ?? 1)),
        ];
    }
    return $out;
}

function feed_clean(string $v): string
{
    return str_replace(["\t", "\r", "\n"], ' ', trim($v));
}

function feed_csv(string $header, array $rows): string
{
    $fh = fopen('php://temp', 'r+');
    fwrite($fh, "\xEF\xBB\xBF"); // BOM agar Excel/Shopee baca UTF-8 dengan benar
    fputcsv($fh, explode(',', $header));
    foreach ($rows as $r) fputcsv($fh, $r);
    rewind($fh);
    return (string)stream_get_contents($fh);
}

function feed_tokopedia_tsv(): string
{
    $hdr = "Nama Produk\tKategori Tokopedia (sesuaikan)\tHarga (Rp)\tBerat (gram)\tStok\tDeskripsi\tURL Gambar Utama\tKondisi\tMin. Pemesanan\tSKU";
    $lines = [$hdr];
    foreach (feed_rows() as $r) {
        $lines[] = implode("\t", [feed_clean($r['name']), feed_clean($r['cat'] ?: 'Elektronik'), number_format($r['price'], 0, ',', ''), '1000', (string)$r['stock'], feed_clean($r['desc']), $r['image'], 'Baru', (string)$r['min_order'], $r['sku']]);
    }
    return "\xEF\xBB\xBF" . implode("\r\n", $lines) . "\r\n";
}

function feed_shopee_csv(): string
{
    $rows = [];
    foreach (feed_rows() as $r) {
        $rows[] = [$r['sku'], $r['name'], $r['cat'] ?: 'Elektronik', $r['price'], $r['stock'], $r['desc'], $r['image'], '1.0', 'Baru'];
    }
    return feed_csv('Seller SKU,Product Name,Category,Price (IDR),Stock,Product Description,Main Image URL,Weight (kg),Condition', $rows);
}

function feed_lazada_csv(): string
{
    $rows = [];
    foreach (feed_rows() as $r) {
        $rows[] = [$r['sku'], $r['name'], $r['price'], $r['stock'], $r['image'], $r['desc'], $r['brand'], $r['cat'] ?: 'Elektronik', '1.0', 'active'];
    }
    return feed_csv('seller_sku,name,price,quantity,primary_image,description,brand,categories,weight_kg,status', $rows);
}

function feed_merchant_xml(): string
{
    $rows = feed_rows();
    $x = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
    $x .= '<rss version="2.0" xmlns:g="http://base.google.com/ns/1.0"><channel>' . "\n";
    $x .= '<title>' . e(setting('site_name')) . ' — Produk</title><link>' . e(u('/')) . "</link>\n";
    $x .= '<description>Feed Google Merchant — ' . e(setting('site_name')) . "</description>\n";
    foreach ($rows as $r) {
        $x .= "<item>\n";
        $x .= '  <g:id>' . e($r['sku']) . "</g:id>\n";
        $x .= '  <title>' . e($r['name']) . "</title>\n";
        $x .= '  <description>' . e($r['desc']) . "</description>\n";
        $x .= '  <link>' . e($r['link']) . "</link>\n";
        $x .= '  <g:image_link>' . e($r['image']) . "</g:image_link>\n";
        $x .= '  <g:price>' . $r['price'] . ' IDR</g:price>' . "\n";
        $x .= '  <g:condition>new</g:condition>' . "\n";
        $x .= '  <g:availability>' . ($r['stock'] > 0 ? 'in_stock' : 'preorder') . "</g:availability>\n";
        $x .= '  <g:brand>' . e($r['brand']) . "</g:brand>\n";
        $x .= '  <g:product_type>' . e($r['cat']) . "</g:product_type>\n";
        $x .= "</item>\n";
    }
    $x .= "</channel></rss>\n";
    return $x;
}

/* ══════════════ 3. AI God Mode — Sagara (Fase 9) ══════════════ */

/* ---------- Cari produk dari pesan bebas ---------- */

function ai_tokenize(string $msg): array
{
    $stop = ['yang', 'untuk', 'dan', 'atau', 'di', 'ke', 'dari', 'apa', 'bagaimana', 'berapa', 'cara',
        'saya', 'aku', 'kami', 'butuh', 'ingin', 'mau', 'ada', 'gak', 'tidak', 'bukan', 'dengan', 'pada',
        'minta', 'tolong', 'rekomendasi', 'kasih', 'cari', 'mohon', 'please', 'the', 'aja', 'saja'];
    $t = mb_strtolower($msg);
    preg_match_all('/[a-z0-9][a-z0-9\.\-]{1,}/u', $t, $m);
    return array_values(array_filter($m[0], fn($w) => !in_array($w, $stop, true)));
}

function ai_search_products(string $msg, int $limit = 3): array
{
    $toks = ai_tokenize($msg);
    if (!$toks) return [];
    $scored = [];
    foreach (all_products_ssk() as $p) {
        $title = mb_strtolower($p['_name'] . ' ' . $p['sku']);
        $hay = $title . ' ' . mb_strtolower($p['_brand_name'] . ' ' . $p['_cat_name'] . ' '
            . json_encode($p['_specs'], JSON_UNESCAPED_UNICODE));
        $s = 0;
        foreach ($toks as $w) {
            if (str_contains($hay, $w)) $s += str_contains($title, $w) ? 3 : 1;
        }
        if ($s > 0) $scored[] = ['s' => $s, 'p' => $p];
    }
    usort($scored, fn($a, $b) => $b['s'] <=> $a['s']);
    return array_slice(array_column($scored, 'p'), 0, $limit);
}

function ai_product_card(array $p): array
{
    return [
        'name' => (string)$p['_name'],
        'sku' => (string)$p['sku'],
        'url' => u('/produk/' . $p['slug']),
        'img' => image_url($p['_images'][0] ?? '/assets/img/placeholder.webp'),
        'brand' => (string)$p['_brand_name'],
        'avail' => (string)($p['availability'] ?? '') ?: 'ready',
    ];
}

/* Kalkulator PK: luas m² → BTU (±600 BTU/m² iklim tropis) → PK (1 PK ≈ 9.000 BTU) */
function ai_pk_from_area(float $m2): array
{
    $btu = $m2 * 600;
    $pk = max(0.5, round($btu / 9000 * 2) / 2); // kelipatan 0,5 PK
    return ['btu' => (int)(round($btu / 1000) * 1000), 'pk' => $pk];
}

/* ---------- LLM opsional (API kompatibel OpenAI) ---------- */

function ai_llm(string $msg): ?string
{
    $s = settings();
    $endpoint = trim($s['ai_endpoint'] ?? '');
    $key = trim($s['ai_key'] ?? '');
    if ($endpoint === '' || $key === '' || !function_exists('curl_init')) return null;
    $model = trim($s['ai_model'] ?: 'gpt-4o-mini');
    $top = [];
    foreach (array_slice(all_products_ssk(), 0, 15) as $p) {
        $top[] = '- ' . $p['_name'] . ' (' . $p['sku'] . ')';
    }
    $sys = "Kamu adalah Sagara, asisten AI toko {$s['site_name']} (HVAC: kompresor, AC, spare part, chiller). "
        . "Jawab singkat, ramah, Bahasa Indonesia. Rekomendasikan produk dari daftar bila relevan. "
        . "Untuk closing/transaksi selalu arahkan ke WhatsApp CS {$s['wa_number']}. "
        . "Jangan mengarang produk di luar daftar.\nKatalog:\n" . implode("\n", $top);
    $body = json_encode([
        'model' => $model,
        'messages' => [['role' => 'system', 'content' => $sys], ['role' => 'user', 'content' => $msg]],
        'max_tokens' => 400,
        'temperature' => 0.5,
    ], JSON_UNESCAPED_UNICODE);
    $ch = curl_init($endpoint);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 15,
        CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'Authorization: Bearer ' . $key],
        CURLOPT_POSTFIELDS => $body,
    ]);
    $res = curl_exec($ch);
    curl_close($ch);
    if (!is_string($res) || $res === '') return null;
    $j = json_decode($res, true);
    $txt = $j['choices'][0]['message']['content'] ?? null;
    return is_string($txt) && trim($txt) !== '' ? trim($txt) : null;
}

/* ---------- Sagara: rule engine (step 83) ---------- */

function sagara_reply(string $msg): array
{
    $s = settings();
    $m = mb_strtolower($msg);
    $suggested = ['Kompresor untuk chiller', 'AC untuk ruangan 24 m²', 'Kompresor Bitzer', 'Garansi & retur', 'Cara pengiriman'];

    if ($reply = ai_llm($msg)) {
        $products = ai_search_products($msg, 3);
        return ['reply' => $reply, 'products' => array_map('ai_product_card', $products), 'suggested' => $suggested];
    }

    /* Luas ruangan → PK */
    if (preg_match('/(\d{1,4})\s*(?:m2|m²|meter)/iu', $m, $a) || (preg_match('/(\d{1,4})/', $m, $a) && preg_match('/luas|ruang|area/i', $m))) {
        $r = ai_pk_from_area((float)$a[1]);
        $reply = "Untuk ruangan {$a[1]} m², kebutuhan pendinginan ± " . number_format($r['btu'], 0, ',', '.')
            . " BTU/jam ≈ {$r['pk']} PK.\n\nRekomendasi dari katalog kami ada di bawah 👇 "
            . "Biar lebih akurat, sebutkan juga tipe ruangan (kantor/gudang/server room) dan jumlah orang di dalamnya ya.";
        $products = ai_search_products('ac split ' . $r['pk'] . ' pk', 3);
        if (!count($products)) $products = ai_search_products('ac split', 3);
        return ['reply' => $reply, 'products' => array_map('ai_product_card', $products), 'suggested' => $suggested];
    }

    /* Merek kompresor besar — spesialisasi toko */
    $brands = ['bitzer', 'copeland', 'danfoss', 'hitachi', 'sanyo', 'copelametic', 'maneurop', 'midea', 'daikin', 'panasonic', 'lg', 'gree', 'carrier', 'trane', 'york', 'samsung'];
    foreach ($brands as $b) {
        if (str_contains($m, $b)) {
            $products = ai_search_products($b, 4);
            $reply = ucfirst($b) . " adalah salah satu merek andalan kami 🧊 — tersedia unit kompresor lengkap dan spare partnya. "
                . "Berikut yang cocok dengan pencarianmu; harga terbaik dan stok update via WA CS {$s['wa_number']}.";
            return ['reply' => $reply, 'products' => array_map('ai_product_card', $products), 'suggested' => $suggested];
        }
    }

    /* Intent katalog */
    $intents = [
        ['chiller', 'chiller process cooling', 'Untuk chiller, kami punya kompresor screw & unit chiller lengkap. Sebutkan kapasitas (TR/HP) dan refrigerant yang dipakai supaya saya tunjukkan yang paling pas:'],
        ['kompresor', 'kompresor', 'Kompresor adalah spesialisasi kami — piston, scroll, sampai screw 40HP+. Sebutkan merek/model lama unitmu (mis. Bitzer 4CC-6.2), saya carikan penggantinya:'],
        ['spare', 'spare part suku cadang', 'Spare part lengkap: fan motor, kapasitor, thermostat, kontactor, dll. Sebutkan model unit atau part yang dicari:'],
        ['condensing|outdoor', 'condensing unit', 'Condensing unit siap pakai tersedia berbagai kapasitas. Berikut pilihan terlaris:'],
        ['evaporator|pendingin', 'evaporator', 'Unit evaporator/cooling tersedia. Ini yang paling sesuai:'],
    ];
    foreach ($intents as [$pat, $q, $text]) {
        if (preg_match('/' . $pat . '/i', $m)) {
            $products = ai_search_products($q, 3);
            return ['reply' => $text, 'products' => array_map('ai_product_card', $products), 'suggested' => $suggested];
        }
    }

    /* Intent layanan/info */
    $ret = max(0, (int)($s['return_days'] ?: 7));
    $info = [
        '/harga|murah|diskon|promo|nego/' => "Harga kami langsung dari distributor — dijamin bersaing. Untuk harga project/volume bisa nego via WA CS {$s['wa_number']} 💬",
        '/garansi/' => "Produk bergaransi resmi (umumnya 1 tahun, lihat spesifikasi tiap produk). Retur dalam {$ret} hari bila ada cacat barang.",
        '/retur|rusak|klaim/' => "Retur bisa dalam {$ret} hari untuk cacat produksi/kirim. Klaim garansi kami urus sampai selesai — cukup chat WA CS {$s['wa_number']} dengan foto/video unit.",
        '/kirim|ongkir|pengiriman|ekspedisi/' => "Pengiriman ke seluruh Indonesia via kargo/kurir — ongkir dihitung per berat & lokasi, sering kali lebih murah dari toko lain. Request quote kirim lewat WA CS {$s['wa_number']}.",
        '/kontak|wa|whatsapp|telepon|alamat|lokasi|toko/' => "📱 WA: {$s['wa_number']}\n☎️ Telp: {$s['phone']}\n📍 {$s['address']}\nJam operasional: " . ($s['business_hours'] ?: 'Senin–Sabtu, 08.00–17.00') . " WIB.",
        '/servis|perbaikan|service/' => "Kami bantu konsultasi teknis + carikan unit pengganti yang kompatibel dengan model lama. Kirim foto nameplate unit ke WA CS {$s['wa_number']}.",
        '/halo|hai|hi|selamat|pagi|siang|sore|malam/' => "Halo! 👋 Saya Sagara, asisten AI {$s['site_name']}. Saya bisa bantu hitung kebutuhan AC (sebutkan luas ruangan), cari kompresor/spare part, atau info harga & garansi. Mau mulai dari mana?",
    ];
    foreach ($info as $pat => $text) {
        if (preg_match($pat, $m)) {
            return ['reply' => $text, 'products' => [], 'suggested' => $suggested];
        }
    }

    /* Fallback: cari produk dari token pesan */
    $products = ai_search_products($msg, 3);
    if ($products) {
        return ['reply' => "Ini yang paling cocok dengan pencarianmu 👇 Kalau belum pas, sebutkan merek/model/spesifikasi (mis. \"screw R134a 40HP\") dan saya carikan lagi.",
            'products' => array_map('ai_product_card', $products), 'suggested' => $suggested];
    }
    return ['reply' => "Hmm, saya belum menemukan yang cocok 🤔 Coba sebutkan: luas ruangan (untuk AC), merek+model kompresor (mis. Bitzer CSH8573), atau jenis spare part. Atau langsung chat CS manusia di WA {$s['wa_number']} — jawaban secepat kilat.",
        'products' => [], 'suggested' => $suggested];
}

/* ---------- Rekomendasi personal (step 84) ---------- */

function ai_recommend_html(array $skus): string
{
    if (!count($skus)) return '';
    $bySku = [];
    foreach (all_products_ssk() as $p) $bySku[$p['sku']] = $p;
    $picked = [];
    $seen = [];
    foreach ($skus as $sku) {
        $p = $bySku[$sku] ?? null;
        if ($p && !isset($seen[$p['id']])) { $picked[] = $p; $seen[$p['id']] = 1; }
    }
    $seed = $picked[0] ?? null;
    if (count($picked) < 4) {
        foreach (all_products_ssk() as $p) {
            if (count($picked) >= 4) break;
            if (isset($seen[$p['id']])) continue;
            $sameCat = $seed && (int)$p['category_id'] === (int)$seed['category_id'];
            $sameBrand = $seed && (int)$p['brand_id'] === (int)$seed['brand_id'];
            if ($sameCat || $sameBrand || (int)($p['featured'] ?? 0) === 1) { $picked[] = $p; $seen[$p['id']] = 1; }
        }
    }
    $html = '';
    foreach (array_slice($picked, 0, 4) as $p) {
        ob_start();
        require SSK_ROOT . '/views/partials/product-card.php';
        $html .= (string)ob_get_clean();
    }
    return $html;
}

/* ---------- Auto-generate deskripsi + meta dari specs (step 85) ---------- */

function ai_generate_product(array $p): array
{
    $specs = $p['_specs'] ?? [];
    $g = fn(string $k): string => trim((string)($specs[$k] ?? ''));
    $brand = (string)($p['_brand_name'] ?? '');
    $cat = (string)($p['_cat_name'] ?? '');
    $name = (string)($p['_name'] ?? tf($p, 'name'));
    $cap = $g('kapasitas') ?: $g('capacity') ?: $g('daya') ?: $g('untuk-pk');
    $ref = $g('refrigerant');
    $volt = $g('tegangan') ?: $g('tegangan-input') ?: $g('voltage');
    $daya = $g('daya-listrik') ?: $g('daya');
    $app = $g('aplikasi');
    $berat = $g('berat') ?: $g('berat-bersih');
    $gar = $g('garansi') ?: (string)($p['warranty'] ?? '');
    $suhu = $g('suhu-kerja') ?: $g('suhu-operasi');
    $komp = $g('kompatibel-model') ?: $g('kompatibel') ?: $g('kompatibel-merek');

    $par1 = $name . ($cap ? " berkapasitas $cap" : '') . ($brand ? " dari $brand" : '')
        . " adalah $cat pilihan utama untuk kebutuhan HVAC industri dan komersial."
        . ($ref ? " Unit bekerja dengan refrigerant $ref" : '') . ($volt ? " pada suplai $volt." : '.');
    $par2 = ($app ? "Aplikasi yang cocok: $app. " : '')
        . ($suhu ? "Rentang suhu kerja $suhu. " : '')
        . ($daya ? "Konsumsi daya $daya. " : '')
        . ($berat ? "Berat unit $berat. " : '')
        . ($komp ? "Kompatibel sebagai pengganti $komp. " : '')
        . 'Unit baru, diperiksa QA sebelum dikirim ke seluruh Indonesia.';
    $par3 = ($gar ? "Garansi resmi $gar. " : '')
        . 'Harga bersaing langsung dari distributor dengan dukungan teknis purna jual — konsultasi gratis via WhatsApp untuk pemilihan model, estimasi kirim, dan volume discount.';

    $desc = implode("\n\n", array_filter([$par1, $par2, $par3]));
    $inStock = ($p['stock'] === null || (int)$p['stock'] > 0) ? 'stok tersedia' : 'po/pre-order';

    $metaTitle = mb_substr(trim("$name — $brand $cat | Sentra Sagara Klima"), 0, 60);
    $metaDesc = mb_substr(trim("$name" . ($cap ? " ($cap)" : '') . ($ref ? " $ref" : '') . " — $cat original $brand, $inStock"
        . ($gar ? ", garansi $gar" : '') . ". Kirim ke seluruh Indonesia, konsultasi teknis gratis via WhatsApp."), 0, 158);

    return ['description' => $desc, 'meta_title' => $metaTitle, 'meta_description' => $metaDesc];
}
