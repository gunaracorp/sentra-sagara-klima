<?php
/**
 * SENTRA SAGARA KLIMA — AI God Mode (Fase 9).
 * Sagara (chatbot konsultasi, step 83), rekomendasi personal (step 84),
 * auto-generate deskripsi dari spesifikasi (step 85).
 *
 * Berjalan 100% lokal (rule engine dari data katalog) — nol biaya, nol API.
 * Opsional: isi ai_endpoint + ai_key (API kompatibel OpenAI) di Pengaturan
 * untuk jawaban LLM; bila gagal/absen otomatis fallback ke rule engine.
 */

declare(strict_types=1);

/* ---------- Cari produk dari pesan bebas ---------- */

function ai_tokenize(string $msg): array {
    $stop = ['yang', 'untuk', 'dan', 'atau', 'di', 'ke', 'dari', 'apa', 'bagaimana', 'berapa', 'cara',
        'saya', 'aku', 'kami', 'butuh', 'ingin', 'mau', 'ada', 'gak', 'tidak', 'bukan', 'dengan', 'pada',
        'minta', 'tolong', 'rekomendasi', 'kasih', 'cari', 'mohon', 'please', 'the', 'aja', 'saja'];
    $t = mb_strtolower($msg);
    preg_match_all('/[a-z0-9][a-z0-9\.\-]{1,}/u', $t, $m);
    return array_values(array_filter($m[0], fn($w) => !in_array($w, $stop, true)));
}

function ai_search_products(string $msg, int $limit = 3): array {
    $toks = ai_tokenize($msg);
    if (!$toks) return [];
    $scored = [];
    foreach (all_products() as $p) {
        $title = mb_strtolower($p['name'] . ' ' . $p['sku']);
        $hay = $title . ' ' . mb_strtolower(($p['_brand_name'] ?? '') . ' ' . ($p['_cat_name'] ?? '') . ' '
            . json_encode($p['specs'], JSON_UNESCAPED_UNICODE));
        $s = 0;
        foreach ($toks as $w) {
            if (str_contains($hay, $w)) $s += str_contains($title, $w) ? 3 : 1;
        }
        if ($s > 0) $scored[] = ['s' => $s, 'p' => $p];
    }
    usort($scored, fn($a, $b) => $b['s'] <=> $a['s']);
    return array_slice(array_column($scored, 'p'), 0, $limit);
}

function ai_product_card(array $p): array {
    return [
        'name' => $p['name'],
        'sku' => $p['sku'],
        'url' => url('produk/' . $p['slug']),
        'price_fmt' => money($p['price']),
        'stock' => $p['stock'] === null ? null : (int)$p['stock'],
        'img' => url($p['images'][0] ?? '/assets/img/placeholder.webp'),
        'brand' => $p['_brand_name'] ?? '',
    ];
}

/* Kalkulator PK: luas m² → BTU (±600 BTU/m² iklim tropis) → PK (1 PK ≈ 9.000 BTU) */
function ai_pk_from_area(float $m2): array {
    $btu = $m2 * 600;
    $pk = max(0.5, round($btu / 9000 * 2) / 2); // kelipatan 0,5 PK
    return ['btu' => (int)(round($btu / 1000) * 1000), 'pk' => $pk];
}

/* ---------- LLM opsional (API kompatibel OpenAI) ---------- */

function ai_llm(string $msg): ?string {
    $s = settings();
    $endpoint = trim($s['ai_endpoint'] ?? '');
    $key = trim($s['ai_key'] ?? '');
    if ($endpoint === '' || $key === '' || !function_exists('curl_init')) return null;
    $model = trim($s['ai_model'] ?: 'gpt-4o-mini');
    $top = [];
    foreach (array_slice(all_products(), 0, 15) as $p) {
        $top[] = '- ' . $p['name'] . ' (' . $p['sku'] . '), ' . money($p['price']);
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

function sagara_reply(string $msg): array {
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

    /* Merek kompresor besar — spesialitas toko */
    $brands = ['bitzer', 'copeland', 'danfoss', 'hitachi', 'sanyo', 'copelametic', 'maneurrop', 'midea', 'daikin', 'panasonic', 'lg', 'gree', 'carrier', 'trane', 'york', 'samsung'];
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
        '/servis|perbaikan|service|rusak sekali/' => "Kami bantu konsultasi teknis + carikan unit pengganti yang kompatibel dengan model lama. Kirim foto nameplate unit ke WA CS {$s['wa_number']}.",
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

function ai_recommend_html(array $skus): string {
    if (!count($skus)) return '';
    $bySku = [];
    foreach (all_products() as $p) $bySku[$p['sku']] = $p;
    $picked = [];
    $seen = [];
    foreach ($skus as $sku) {
        $p = $bySku[$sku] ?? null;
        if ($p && !isset($seen[$p['id']])) { $picked[] = $p; $seen[$p['id']] = 1; }
    }
    $seed = $picked[0] ?? null;
    if (count($picked) < 4) {
        foreach (all_products() as $p) {
            if (count($picked) >= 4) break;
            if (isset($seen[$p['id']])) continue;
            $sameCat = $seed && (int)$p['category_id'] === (int)$seed['category_id'];
            $sameBrand = $seed && (int)$p['brand_id'] === (int)$seed['brand_id'];
            if ($sameCat || $sameBrand || (int)($p['featured'] ?? 0) === 1) { $picked[] = $p; $seen[$p['id']] = 1; }
        }
    }
    $html = '';
    foreach (array_slice($picked, 0, 4) as $p) $html .= view('partials/product-card', ['p' => $p]);
    return $html;
}

/* ---------- Auto-generate deskripsi + meta dari specs (step 85) ---------- */

function ai_generate_product(array $p): array {
    $specs = is_array($p['specs'] ?? null) ? $p['specs'] : [];
    $g = fn(string $k): string => trim((string)($specs[$k] ?? ''));
    $brand = (string)($p['_brand_name'] ?? '');
    $cat = (string)($p['_cat_name'] ?? '');
    $name = (string)$p['name'];
    $cap = $g('kapasitas') ?: $g('capacity') ?: $g('daya') ?: $g('untuk-pk');
    $ref = $g('refrigerant');
    $volt = $g('tegangan') ?: $g('tegangan-input') ?: $g('voltage');
    $daya = $g('daya-listrik') ?: $g('daya');
    $app = $g('aplikasi');
    $berat = $g('berat') ?: $g('berat-bersih');
    $gar = $g('garansi');
    $suhu = $g('suhu-kerja') ?: $g('suhu-operasi');
    $komp = $g('kompatibel-model') ?: $g('kompatibel') ?: $g('kompatibel-merek');

    $par1 = "$name" . ($cap ? " berkapasitas $cap" : '') . ($brand ? " dari $brand" : '')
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
    $price = 'Rp ' . number_format((int)$p['price'], 0, ',', '.');
    $inStock = ($p['stock'] === null || $p['stock'] > 0) ? 'stok tersedia' : 'po/pre-order';

    $metaTitle = mb_substr(trim("$name — $brand $cat | Sentra Sagara Klima"), 0, 60);
    $metaDesc = mb_substr(trim("$name" . ($cap ? " ($cap)" : '') . ($ref ? " $ref" : '') . " — $cat original $brand. $price, $inStock"
        . ($gar ? ", garansi $gar" : '') . ". Kirim ke seluruh Indonesia, konsultasi teknis gratis via WhatsApp."), 0, 158);

    return ['description' => $desc, 'meta_title' => $metaTitle, 'meta_description' => $metaDesc];
}
