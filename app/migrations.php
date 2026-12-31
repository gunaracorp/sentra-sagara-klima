<?php
/**
 * SENTRA SAGARA KLIMA CMS — Migration System Formal (Roadmap #80)
 * ----------------------------------------------------
 * Migrasi skema berbasis versi terurut + tabel `migrations` sebagai ledger.
 * Idempoten: migrasi yang sudah dijalankan tidak diulang; setiap migrasi
 * juga aman dipanggil ulang (IF NOT EXISTS / try-catch ADD COLUMN).
 *
 *   - Dijalankan otomatis oleh app/bootstrap.php (DB lama ikut upgrade).
 *   - CLI: php migrate.php  (status + jalankan) — untuk ops manual.
 *   - Aturan tambah migrasi baru: id mundur (YYYYMMDDNNNN), callable idempoten,
 *     JANGAN pernah mengubah id lama yang sudah dirilis.
 */

declare(strict_types=1);

function migrations_table(): void
{
    $auto = db_driver() === 'mysql' ? 'INT UNSIGNED AUTO_INCREMENT PRIMARY KEY' : 'INTEGER PRIMARY KEY AUTOINCREMENT';
    db()->exec("CREATE TABLE IF NOT EXISTS migrations (id $auto, mid VARCHAR(40) UNIQUE NOT NULL, ran_at VARCHAR(30), note VARCHAR(190))");
}

/** Ledger migrasi — daftar id yang sudah dijalankan */
function migrations_ran(): array
{
    try {
        migrations_table();
        return db()->query('SELECT mid FROM migrations')->fetchAll(PDO::FETCH_COLUMN) ?: [];
    } catch (Throwable) {
        return [];
    }
}

/**
 * Registry migrasi — berurutan, idempoten.
 * @return array<string, array{fn:callable, note:string}>
 */
function migrations_registry(): array
{
    return [

        /* Baseline v1.4.0 — penanda untuk instalasi lama; tidak mengubah apa pun. */
        '202612180001-baseline' => [
            'note' => 'Baseline skema v1.4.0 (install_schema sudah menangani)',
            'fn'   => function (): void {
                // no-op — ledger saja
            },
        ],

        /* Jadwal publikasi (Roadmap #54): kolom products.published_at +
           normalisasi articles.published_at yang campur format (bug urutan tanggal). */
        '202612180002-published-at' => [
            'note' => 'Kolom products.published_at + normalisasi tanggal artikel numeric → ISO',
            'fn'   => function (): void {
                try {
                    db()->exec("ALTER TABLE products ADD COLUMN published_at VARCHAR(30) NULL");
                } catch (Throwable) {
                }
                /* Kolom articles.published_at dibuat sejak awal; pastikan juga ada */
                try {
                    db()->exec("ALTER TABLE articles ADD COLUMN published_at VARCHAR(30)");
                } catch (Throwable) {
                }
                /* Normalisasi: seed lama menyimpan int timestamp, admin menyimpan
                   ISO-8601 → ORDER BY VARCHAR memberi urutan salah. Seragamkan ke ISO. */
                try {
                    $rows = db()->query("SELECT id, published_at FROM articles
                        WHERE published_at IS NOT NULL AND published_at != ''
                          AND LTRIM(published_at) NOT LIKE '2%'")->fetchAll();
                    $st = db()->prepare('UPDATE articles SET published_at = ? WHERE id = ?');
                    foreach ($rows as $r) {
                        $ts = is_numeric($r['published_at'])
                            ? (int)$r['published_at']
                            : (strtotime($r['published_at']) ?: time());
                        $st->execute([date('c', $ts < 1e12 ? $ts : (int)($ts / 1000)), $r['id']]);
                    }
                } catch (Throwable) {
                }
            },
        ],

        /* Kategori artikel (Roadmap #53): kolom articles.cat */
        '202612180003-article-cat' => [
            'note' => 'Kolom articles.cat (kategori artikel bebas, label pendek)',
            'fn'   => function (): void {
                try {
                    db()->exec("ALTER TABLE articles ADD COLUMN cat VARCHAR(80) DEFAULT ''");
                } catch (Throwable) {
                }
            },
        ],

        /* API publik read-only (Roadmap #89): tabel rate-limit per menit per IP. */
        '202612180004-api-rate' => [
            'note' => 'Tabel api_rate — rate limit API publik 60 req/menit/IP',
            'fn'   => function (): void {
                $auto = db_driver() === 'mysql' ? 'INT UNSIGNED AUTO_INCREMENT PRIMARY KEY' : 'INTEGER PRIMARY KEY AUTOINCREMENT';
                db()->exec("CREATE TABLE IF NOT EXISTS api_rate (id $auto, ip VARCHAR(60) NOT NULL,
                    slot VARCHAR(14) NOT NULL, hits INT DEFAULT 1)");
                try {
                    db()->exec('CREATE UNIQUE INDEX idx_apirate_unique ON api_rate (ip, slot)');
                } catch (Throwable) {
                }
            },
        ],

        /* Tag produk bebas (Roadmap #38): tags + product_tags many-to-many. */
        '202612180005-product-tags' => [
            'note' => 'Tabel tags + product_tags (tag bebas many-to-many, filter katalog & landing /tag/)',
            'fn'   => function (): void {
                $auto = db_driver() === 'mysql' ? 'INT UNSIGNED AUTO_INCREMENT PRIMARY KEY' : 'INTEGER PRIMARY KEY AUTOINCREMENT';
                db()->exec("CREATE TABLE IF NOT EXISTS tags (id $auto, slug VARCHAR(190) UNIQUE NOT NULL, name VARCHAR(190) NOT NULL)");
                db()->exec('CREATE TABLE IF NOT EXISTS product_tags (product_id INT NOT NULL, tag_id INT NOT NULL)');
                try {
                    db()->exec('CREATE UNIQUE INDEX idx_producttags_unique ON product_tags (product_id, tag_id)');
                } catch (Throwable) {
                }
                try {
                    db()->exec('CREATE INDEX idx_producttags_tag ON product_tags (tag_id)');
                } catch (Throwable) {
                }
            },
        ],

        /* Revisi konten (Roadmap #56): snapshot 5 terakhir per artikel/halaman. */
        '202612180006-revisions' => [
            'note' => 'Tabel revisions — snapshot konten artikel/halaman, restore 1-klik',
            'fn'   => function (): void {
                $auto  = db_driver() === 'mysql' ? 'INT UNSIGNED AUTO_INCREMENT PRIMARY KEY' : 'INTEGER PRIMARY KEY AUTOINCREMENT';
                $text  = db_driver() === 'mysql' ? 'LONGTEXT' : 'TEXT';
                db()->exec("CREATE TABLE IF NOT EXISTS revisions (id $auto, entity VARCHAR(20) NOT NULL,
                    entity_id INT NOT NULL, data $text NOT NULL, created_by VARCHAR(120), created_at VARCHAR(30))");
                try {
                    db()->exec('CREATE INDEX idx_revisions_entity ON revisions (entity, entity_id)');
                } catch (Throwable) {
                }
            },
        ],

        /* Banner promo manager (Roadmap #69). */
        '202612180007-banners' => [
            'note' => 'Tabel banners — banner promo berperiode untuk beranda (Roadmap #69)',
            'fn'   => function (): void {
                $auto = db_driver() === 'mysql' ? 'INT UNSIGNED AUTO_INCREMENT PRIMARY KEY' : 'INTEGER PRIMARY KEY AUTOINCREMENT';
                db()->exec("CREATE TABLE IF NOT EXISTS banners (id $auto, title VARCHAR(190), image VARCHAR(255),
                    url VARCHAR(500), place VARCHAR(30) DEFAULT 'home', start_at VARCHAR(30) NULL,
                    end_at VARCHAR(30) NULL, sort INT DEFAULT 0, active INT DEFAULT 1)");
            },
        ],

        /* Riwayat harga internal (Roadmap #37) — khusus admin, tanpa harga publik. */
        '202612180008-price-history' => [
            'note' => 'Tabel price_history — log perubahan harga internal admin + grafik (Roadmap #37)',
            'fn'   => function (): void {
                $auto = db_driver() === 'mysql' ? 'INT UNSIGNED AUTO_INCREMENT PRIMARY KEY' : 'INTEGER PRIMARY KEY AUTOINCREMENT';
                db()->exec("CREATE TABLE IF NOT EXISTS price_history (id $auto, product_id INT NOT NULL,
                    price INT NOT NULL, changed_by VARCHAR(120), created_at VARCHAR(30))");
                try {
                    db()->exec('CREATE INDEX idx_pricehistory_prod ON price_history (product_id, created_at)');
                } catch (Throwable) {
                }
            },
        ],

        /* Testimoni foto (Roadmap #59): kolom testimonials.photo. */
        '202612180009-testimonial-photo' => [
            'note' => 'Kolom testimonials.photo + aggregateRating JSON-LD (Roadmap #59)',
            'fn'   => function (): void {
                try {
                    db()->exec('ALTER TABLE testimonials ADD COLUMN photo VARCHAR(255)');
                } catch (Throwable) {
                }
            },
        ],

        /* Multi-gudang stok (Roadmap #95): branches + product_stock per lokasi. */
        '202612180010-multigudang' => [
            'note' => 'Tabel branches + product_stock — stok per gudang (Roadmap #95), seed Glodok & Gudang Timur',
            'fn'   => function (): void {
                $auto = db_driver() === 'mysql' ? 'INT UNSIGNED AUTO_INCREMENT PRIMARY KEY' : 'INTEGER PRIMARY KEY AUTOINCREMENT';
                db()->exec("CREATE TABLE IF NOT EXISTS branches (id $auto, code VARCHAR(20) UNIQUE NOT NULL,
                    name VARCHAR(120) NOT NULL, address VARCHAR(255), active INT DEFAULT 1, sort INT DEFAULT 0)");
                db()->exec("CREATE TABLE IF NOT EXISTS product_stock (product_id INT NOT NULL,
                    branch_id INT NOT NULL, qty INT DEFAULT 0, updated_at VARCHAR(30))");
                try {
                    db()->exec('CREATE UNIQUE INDEX idx_prodstock_unique ON product_stock (product_id, branch_id)');
                } catch (Throwable) {
                }
                try {
                    db()->exec('CREATE INDEX idx_prodstock_branch ON product_stock (branch_id)');
                } catch (Throwable) {
                }
                /* Seed 2 gudang bawaan sesuai operasi PT Sentra Indoklima —
                   hanya bila tabel masih kosong (idempoten). */
                try {
                    if ((int)db()->query('SELECT COUNT(*) n FROM branches')->fetch()['n'] === 0) {
                        $st = db()->prepare('INSERT INTO branches (code, name, address, active, sort) VALUES (?,?,?,?,?)');
                        $st->execute(['GLO', 'Gudang Glodok', 'Harco Glodok Lt.5 Blok F10, Jakarta Barat', 1, 0]);
                        $st->execute(['TIM', 'Gudang Timur', 'Cakung, Jakarta Timur', 1, 1]);
                    }
                } catch (Throwable) {
                }
            },
        ],

        /* Media library v2 (Roadmap #52): folder/album + alt-text per bahasa. */
        '202612180011-media-v2' => [
            'note' => 'Kolom media.folder + media.alt_id/_en/_zh — album & alt-text 3 bahasa (Roadmap #52)',
            'fn'   => function (): void {
                foreach ([
                    ['folder', "VARCHAR(120) DEFAULT ''"],
                    ['alt_id', 'VARCHAR(255)'],
                    ['alt_en', 'VARCHAR(255)'],
                    ['alt_zh', 'VARCHAR(255)'],
                ] as [$col, $type]) {
                    try {
                        db()->exec("ALTER TABLE media ADD COLUMN $col $type");
                    } catch (Throwable) {
                    }
                }
            },
        ],

        /* Produk bundling (Roadmap #39): paket 2+ SKU — TANPA harga publik
           (kebijakan PT Sentra Indoklima), penawaran tetap via WhatsApp. */
        '202612180012-bundling' => [
            'note' => 'Tabel bundles + bundle_items — paket bundling 2+ SKU (Roadmap #39)',
            'fn'   => function (): void {
                $auto = db_driver() === 'mysql' ? 'INT UNSIGNED AUTO_INCREMENT PRIMARY KEY' : 'INTEGER PRIMARY KEY AUTOINCREMENT';
                $text = db_driver() === 'mysql' ? 'LONGTEXT' : 'TEXT';
                db()->exec("CREATE TABLE IF NOT EXISTS bundles (id $auto, slug VARCHAR(190) UNIQUE NOT NULL,
                    title_id VARCHAR(190), title_en VARCHAR(190), title_zh VARCHAR(190),
                    short_id $text, short_en $text, short_zh $text,
                    badge VARCHAR(60), image VARCHAR(255), active INT DEFAULT 1, sort INT DEFAULT 0,
                    created_at VARCHAR(30), updated_at VARCHAR(30))");
                db()->exec('CREATE TABLE IF NOT EXISTS bundle_items (bundle_id INT NOT NULL,
                    product_id INT NOT NULL, qty INT DEFAULT 1, sort INT DEFAULT 0)');
                try {
                    db()->exec('CREATE UNIQUE INDEX idx_bundleitems_unique ON bundle_items (bundle_id, product_id)');
                } catch (Throwable) {
                }
                try {
                    db()->exec('CREATE INDEX idx_bundleitems_bundle ON bundle_items (bundle_id)');
                } catch (Throwable) {
                }
            },
        ],

        /* Riwayat mutasi stok (Roadmap #95 lanjutan): transfer antar gudang,
           pemasukan & pengeluaran — audit trail lengkap. */
        '202612180013-stock-moves' => [
            'note' => 'Tabel stock_moves — riwayat mutasi stok antar gudang + masuk/keluar (Roadmap #95 lanjutan)',
            'fn'   => function (): void {
                $auto = db_driver() === 'mysql' ? 'INT UNSIGNED AUTO_INCREMENT PRIMARY KEY' : 'INTEGER PRIMARY KEY AUTOINCREMENT';
                db()->exec("CREATE TABLE IF NOT EXISTS stock_moves (id $auto,
                    product_id INT NOT NULL, from_branch_id INT NULL, to_branch_id INT NULL,
                    qty INT NOT NULL DEFAULT 0, kind VARCHAR(12) DEFAULT 'transfer',
                    note VARCHAR(255), created_by VARCHAR(120), created_at VARCHAR(30))");
                try {
                    db()->exec('CREATE INDEX idx_stockmoves_prod ON stock_moves (product_id, created_at)');
                } catch (Throwable) {
                }
                try {
                    db()->exec('CREATE INDEX idx_stockmoves_from ON stock_moves (from_branch_id)');
                } catch (Throwable) {
                }
                try {
                    db()->exec('CREATE INDEX idx_stockmoves_to ON stock_moves (to_branch_id)');
                } catch (Throwable) {
                }
            },
        ],

        /* Heatmap-lite (Roadmap #67): telemetri first-party TANPA PII —
           depth scroll (25/50/75/100) & zona klik (x,y dalam % dokumen).
           Aktif hanya bila setting heat_enabled = 1. */
        '202612180014-heat-events' => [
            'note' => 'Tabel heat_events — heatmap-lite scroll depth & klik per halaman (Roadmap #67)',
            'fn'   => function (): void {
                $auto = db_driver() === 'mysql' ? 'INT UNSIGNED AUTO_INCREMENT PRIMARY KEY' : 'INTEGER PRIMARY KEY AUTOINCREMENT';
                db()->exec("CREATE TABLE IF NOT EXISTS heat_events (id $auto,
                    d VARCHAR(10) NOT NULL, path VARCHAR(190) NOT NULL,
                    kind VARCHAR(10) NOT NULL DEFAULT 'scroll', val VARCHAR(24) NOT NULL,
                    lang VARCHAR(5) DEFAULT '', created_at VARCHAR(30))");
                try {
                    db()->exec('CREATE INDEX idx_heat_d ON heat_events (d)');
                } catch (Throwable) {
                }
                try {
                    db()->exec('CREATE INDEX idx_heat_path ON heat_events (path, kind)');
                } catch (Throwable) {
                }
            },
        ],

        /* Portal reseller (Roadmap #97): pencatatan pelanggan grosir + riwayat
           permintaan penawaran — TANPA harga publik (kebijakan produk). */
        '202612180015-reseller' => [
            'note' => 'Tabel customers + customer_quotes — portal reseller pencatatan (Roadmap #97)',
            'fn'   => function (): void {
                $auto = db_driver() === 'mysql' ? 'INT UNSIGNED AUTO_INCREMENT PRIMARY KEY' : 'INTEGER PRIMARY KEY AUTOINCREMENT';
                $text = db_driver() === 'mysql' ? 'LONGTEXT' : 'TEXT';
                db()->exec("CREATE TABLE IF NOT EXISTS customers (id $auto,
                    name VARCHAR(150) NOT NULL, company VARCHAR(190) DEFAULT '',
                    email VARCHAR(190) UNIQUE NOT NULL, phone VARCHAR(40) DEFAULT '',
                    password_hash VARCHAR(255) NOT NULL,
                    status VARCHAR(12) DEFAULT 'pending',
                    note VARCHAR(500) DEFAULT '', lang VARCHAR(5) DEFAULT 'id',
                    created_at VARCHAR(30), last_login VARCHAR(30))");
                db()->exec("CREATE TABLE IF NOT EXISTS customer_quotes (id $auto,
                    customer_id INT NOT NULL, subject VARCHAR(255) DEFAULT '',
                    message $text NOT NULL, status VARCHAR(12) DEFAULT 'baru',
                    admin_note VARCHAR(500) DEFAULT '', created_at VARCHAR(30),
                    updated_at VARCHAR(30))");
                try {
                    db()->exec('CREATE INDEX idx_custquotes_cust ON customer_quotes (customer_id, created_at)');
                } catch (Throwable) {
                }
            },
        ],

        /* v3.0.0 «CENDRAWASIH EMAS» — kunci settings asisten AI Sagara
           (port SSK v2.0 Fase 9) untuk DB yang sudah ada sebelum v3.0.0. */
        '202612310001-ssk-ai-defaults' => [
            'note' => 'insert sagara_enabled/ai_endpoint/ai_key/ai_model bila belum ada',
            'fn'   => function (): void {
                $defs = ['sagara_enabled' => '1', 'ai_endpoint' => '', 'ai_key' => '', 'ai_model' => ''];
                try {
                    $st = db()->prepare("INSERT OR IGNORE INTO settings (`key`, value) VALUES (?, ?)");
                    foreach ($defs as $k => $v) { $st->execute([$k, $v]); }
                } catch (Throwable $e) {
                    try {
                        $st = db()->prepare("INSERT IGNORE INTO settings (`key`, value) VALUES (?, ?)");
                        foreach ($defs as $k => $v) { $st->execute([$k, $v]); }
                    } catch (Throwable $e2) {
                        error_log('[SENTRA SAGARA KLIMA] migrasi ssk-ai-defaults: ' . $e2->getMessage());
                    }
                }
            },
        ],

        /* v1.9.5 — (a) Nama kontak WA #1 memakai gelar lengkap pemilik.
           (b) Hapus FAQ janji "ganti 2x lipat" — klaim kompensasi dianggap
           terlalu berat/mengikat secara hukum (permintaan pemilik). */
        '202612240001-wa-name-faq-original' => [
            'note' => 'wa_name_1 → Tn. H. Gugun Gunara, S.E. + hapus FAQ janji ganti 2x lipat',
            'fn'   => function (): void {
                // (a) Normalkan nama kontak WA (hanya bila masih bentuk
                //     pendek/bawaan lama — tidak menimpa kustomisasi lain).
                $waMap = [
                    'wa_name_1' => ['Gugun Gunara', 'Gugun', ''],
                    'wa_name_2' => ['Aceng Kurnia', 'Aceng', ''],
                ];
                $targets = [
                    'wa_name_1' => 'Tn. H. Gugun Gunara, S.E.',
                    'wa_name_2' => 'Ibu Dewi Indrayani',
                ];
                foreach ($waMap as $key => $olds) {
                    try {
                        $ph = implode(', ', array_fill(0, count($olds), '?'));
                        $st = db()->prepare("UPDATE settings SET value = ? WHERE `key` = ? AND value IN ($ph)");
                        $st->execute(array_merge([$targets[$key]], [$key], $olds));
                    } catch (Throwable $e) {
                        error_log('[SENTRA SAGARA KLIMA] migrasi ' . $key . ': ' . $e->getMessage());
                    }
                }
                // (b) Faq janji 2x lipat dihapus dari situs (DB live).
                try {
                    db()->exec("DELETE FROM faqs WHERE question_id LIKE 'Apakah semua produk di SENTRA SAGARA KLIMA original%'");
                } catch (Throwable $e) {
                    error_log('[SENTRA SAGARA KLIMA] migrasi hapus faq original: ' . $e->getMessage());
                }
            },
        ],

        /* v1.9.7 — Kontak WA resmi tinggal 2 (Gugun + Dewi) sesuai arahan
           pemilik: hapus setting kontak ke-3 dari DB live, baik di seed
           lama maupun kustomisasi lain. */
        '202612240002-wa-2-kontak' => [
            'note' => 'hapus kontak WA ke-3 (wa_name_3/wa_number_3/wa_role_3) — tim resmi 2 orang',
            'fn'   => function (): void {
                try {
                    db()->exec("DELETE FROM settings WHERE `key` IN ('wa_name_3', 'wa_number_3', 'wa_role_3')");
                } catch (Throwable $e) {
                    error_log('[SENTRA SAGARA KLIMA] migrasi wa-2-kontak: ' . $e->getMessage());
                }
            },
        ],

        /* v1.17.0 KUNTUL EMAS — sistem pengunjung first-party TANPA PII:
           tabel visits (tanpa IP; sid pseudonim = hash cookie acak + salt
           harian sehingga tidak bisa menautkan kunjungan lintas hari;
           bot dipisah di is_bot). Idempoten — DB lama ikut upgrade otomatis. */
        '202612310001-visits-pengunjung' => [
            'note' => 'v1.17.0: tabel visits + index — pengunjung first-party tanpa PII',
            'fn'   => function (): void {
                $auto = db_driver() === 'mysql'
                    ? 'INT UNSIGNED AUTO_INCREMENT PRIMARY KEY'
                    : 'INTEGER PRIMARY KEY AUTOINCREMENT';
                db()->exec("CREATE TABLE IF NOT EXISTS visits (id $auto, d VARCHAR(10) NOT NULL,
                    ts INT NOT NULL, sid CHAR(32) NOT NULL, path VARCHAR(190) NOT NULL,
                    ref_host VARCHAR(120) DEFAULT '', ref_path VARCHAR(190) DEFAULT '',
                    dev CHAR(1) DEFAULT 'd', br VARCHAR(24) DEFAULT '', lang VARCHAR(5) DEFAULT '',
                    is_bot TINYINT DEFAULT 0, created_at VARCHAR(30))");
                foreach (['d', 'path_d', 'ts', 'sid'] as $ix) {
                    $def = ['d' => '(d)', 'path_d' => '(path, d)', 'ts' => '(ts)', 'sid' => '(sid, d)'][$ix];
                    try {
                        db()->exec("CREATE INDEX idx_visits_{$ix} ON visits {$def}");
                    } catch (Throwable) {
                    }
                }
            },
        ],

        /* Produk unggulan pemilik (30-12-2026): Copeland Scroll ZR250KCE-TWD-522
           20PK 3 fase R22 — 6 foto unit ASLI ber-watermark Sagara Klima
           (assets/img/products/kompresor/zr250kce-twd-522-…, ikut deploy git).
           Upsert by slug: produk lama dari percobaan upload manual (draft /
           placeholder) diperbarui identitas + galeri + published=1; harga,
           riwayat & id tidak disentuh. Idempoten. */
        '202612300001-copeland-zr250kce-twd-522' => [
            'note' => 'upsert produk Copeland ZR250KCE-TWD-522 20PK (6 foto asli) — tayang di /produk/copeland-zr250kce-twd-522-20hp',
            'fn'   => function (): void {
                $pdo  = db();
                $slug = 'copeland-zr250kce-twd-522-20hp';
                $brandId = null;
                $catId   = null;
                foreach ($pdo->query("SELECT id FROM brands WHERE slug = 'copeland' LIMIT 1") as $r) {
                    $brandId = (int)$r['id'];
                    break;
                }
                foreach ($pdo->query("SELECT id FROM categories WHERE slug = 'kompresor' LIMIT 1") as $r) {
                    $catId = (int)$r['id'];
                    break;
                }
                $base = '/assets/img/products/kompresor/zr250kce-twd-522-copeland-zr250kce-twd-522-20hp';
                $imgs = json_encode([
                    "{$base}-01-utama.webp", "{$base}-02-detail.webp", "{$base}-03-samping.webp",
                    "{$base}-04-detail.webp", "{$base}-05-detail.webp", "{$base}-06-samping.webp",
                ], JSON_UNESCAPED_SLASHES);
                $specs = json_encode([
                    'Merek'       => 'Copeland (Emerson)',
                    'Tipe'        => 'Scroll',
                    'Model'       => 'ZR250KCE-TWD-522',
                    'Kapasitas'   => '20 PK',
                    'Refrigerant' => 'R22',
                    'Tegangan'    => '380–460 V / 3 Phase (TWD)',
                    'Aplikasi'    => 'AC & refrigerasi komersial',
                    'Kondisi'     => 'Baru — foto unit asli stok gudang',
                ], JSON_UNESCAPED_UNICODE);
                $featsId = json_encode([
                    'Foto galeri = unit asli, bukan ilustrasi pabrik',
                    'Dukungan teknisi berpengalaman untuk instalasi & purna jual',
                    'Tersedia aksesori pendukung: kontaktor, kapasitor, pipa & fitting',
                ], JSON_UNESCAPED_UNICODE);
                $featsEn = json_encode([
                    'Gallery photos are the actual unit in stock — not factory renders',
                    'Experienced technician support for installation & after-sales',
                    'Full range of matching accessories available',
                ], JSON_UNESCAPED_UNICODE);
                $featsZh = json_encode([
                    '图库照片为仓库实拍现货，非厂商渲染图',
                    '经验丰富的技师提供安装与售后支持',
                    '配套配件齐全',
                ], JSON_UNESCAPED_UNICODE);
                $now = date('c');
                $row = [
                    'sku'        => 'ZR250KCE-TWD-522',
                    'slug'       => $slug,
                    'brand_id'   => $brandId,
                    'category_id' => $catId,
                    'name_id'    => 'Kompresor Copeland Scroll ZR250KCE-TWD-522 20PK 3 Phase R22',
                    'name_en'    => 'Copeland Scroll Compressor ZR250KCE-TWD-522 20HP 3-Phase R22',
                    'name_zh'    => '谷轮涡旋压缩机 ZR250KCE-TWD-522 20HP 三相 R22',
                    'short_id'   => 'Copeland Scroll ZR250KCE-TWD-522 20 PK, 3 phase 380–460 V, refrigerant R22 — foto unit asli stok Sagara Klima.',
                    'short_en'   => 'Copeland Scroll ZR250KCE-TWD-522 20HP, 3-phase 380–460 V, R22 refrigerant — real photos from Sagara Klima stock.',
                    'short_zh'   => '谷轮涡旋压缩机 ZR250KCE-TWD-522，20HP，三相 380–460V，R22 冷媒，现货实拍。',
                    'desc_id'    => "Kompresor **Copeland Scroll ZR250KCE-TWD-522** kapasitas **20 PK** untuk refrigerant **R22** dengan suplai listrik 3 fase (380–460 V). Seluruh foto di galeri adalah **unit asli stok gudang Sagara Klima** — bukan gambar katalog pabrik.\n\n"
                        . "## Keunggulan\n"
                        . "- Teknologi scroll Copeland yang mapan untuk AC & refrigerasi komersial\n"
                        . "- Kompak, senyap, andal untuk aplikasi chiller / AHU / pendingin industri\n"
                        . "- Bisa dicek langsung sebelum pembelian — lihat label & unit dari berbagai sisi\n\n"
                        . "## Layanan Sagara Klima\n"
                        . "- Konsultasi pemilihan kapasitas & refrigerant bersama teknisi berpengalaman\n"
                        . "- Dukungan suku cadang dan aksesori (kontaktor, kapasitor, pipa & fitting)\n"
                        . "- Bantuan instalasi dan purna jual\n\n"
                        . "Butuh penawaran resmi? Klik tombol WhatsApp — tim kami siap membantu.",
                    'desc_en'    => "**Copeland Scroll ZR250KCE-TWD-522** compressor, **20 HP**, designed for **R22** refrigerant with 3-phase (380–460 V) power supply. All gallery photos show the **actual unit in our warehouse** — not factory renders.\n\n"
                        . "Contact us via WhatsApp for an official quotation and technical consultation.",
                    'desc_zh'    => "**谷轮涡旋压缩机 ZR250KCE-TWD-522**，**20HP**，适用 **R22** 冷媒，三相（380–460V）供电。图库照片均为我们仓库**实拍现货**。\n\n欢迎通过 WhatsApp 联系我们获取正式报价与技术咨询。",
                    'specs'      => $specs,
                    'features_id' => $featsId,
                    'features_en' => $featsEn,
                    'features_zh' => $featsZh,
                    'images'     => $imgs,
                    'stock'      => 1,
                    'is_new'     => 1,
                    'meta_title' => 'Kompresor Copeland ZR250KCE-TWD-522 20PK 3 Phase R22 — Ready',
                    'meta_description' => 'Kompresor Copeland Scroll ZR250KCE-TWD-522 20PK 3 phase R22 — foto unit asli stok Sagara Klima. Penawaran resmi via WhatsApp, dukungan teknisi purna jual.',
                ];
                $st = $pdo->prepare('SELECT id FROM products WHERE slug = ? LIMIT 1');
                $st->execute([$slug]);
                $exist = $st->fetch();
                if ($exist) {
                    /* Draf/produk lama dari upload manual → perbarui, harga disentuh? TIDAK. */
                    $pdo->prepare('UPDATE products SET sku=?, brand_id=?, category_id=?, name_id=?, name_en=?, name_zh=?,
                        short_id=?, short_en=?, short_zh=?, desc_id=?, desc_en=?, desc_zh=?,
                        specs=?, features_id=?, features_en=?, features_zh=?, images=?,
                        stock=COALESCE(stock, ?), is_new=?, published=1, published_at=NULL,
                        meta_title=?, meta_description=?, updated_at=? WHERE id=?')
                        ->execute([
                            $row['sku'], $row['brand_id'], $row['category_id'], $row['name_id'], $row['name_en'], $row['name_zh'],
                            $row['short_id'], $row['short_en'], $row['short_zh'], $row['desc_id'], $row['desc_en'], $row['desc_zh'],
                            $row['specs'], $row['features_id'], $row['features_en'], $row['features_zh'], $row['images'],
                            $row['stock'], $row['is_new'],
                            $row['meta_title'], $row['meta_description'], $now, (int)$exist['id'],
                        ]);
                } else {
                    $ins = [
                        'sku'         => $row['sku'],
                        'slug'        => $row['slug'],
                        'brand_id'    => $row['brand_id'],
                        'category_id' => $row['category_id'],
                        'name_id'     => $row['name_id'],
                        'name_en'     => $row['name_en'],
                        'name_zh'     => $row['name_zh'],
                        'short_id'    => $row['short_id'],
                        'short_en'    => $row['short_en'],
                        'short_zh'    => $row['short_zh'],
                        'desc_id'     => $row['desc_id'],
                        'desc_en'     => $row['desc_en'],
                        'desc_zh'     => $row['desc_zh'],
                        'specs'       => $row['specs'],
                        'features_id' => $row['features_id'],
                        'features_en' => $row['features_en'],
                        'features_zh' => $row['features_zh'],
                        'compatible'  => json_encode([], JSON_UNESCAPED_UNICODE),
                        'images'      => $row['images'],
                        'price'       => 0,
                        'compare_at'  => null,
                        'stock'       => $row['stock'],
                        'unit'        => 'unit',
                        'min_order'   => 1,
                        'badge'       => null,
                        'warranty'    => null,
                        'rating'      => 0,
                        'reviews'     => 0,
                        'sold'        => 0,
                        'featured'    => 0,
                        'is_new'      => $row['is_new'],
                        'published'   => 1,
                        'published_at' => null,
                        'meta_title'  => $row['meta_title'],
                        'meta_description' => $row['meta_description'],
                        'created_at'  => $now,
                        'updated_at'  => $now,
                    ];
                    $cols = implode(', ', array_map(fn($k) => "`$k`", array_keys($ins)));
                    $ph   = implode(', ', array_fill(0, count($ins), '?'));
                    $pdo->prepare("INSERT INTO products ({$cols}) VALUES ({$ph})")
                        ->execute(array_values($ins));
                }
                error_log('[SENTRA SAGARA KLIMA] migrasi copeland-zr250kce: produk ' . ($exist ? '#' . (int)$exist['id'] . ' diperbarui' : 'dibuat baru'));
            },
        ],

        /* v1.22.0 — anti gambar duplikat: kolom media.hash (sha1 konten) +
           backfill hash untuk seluruh gambar yang sudah terdaftar. */
        '202612310002-media-hash' => [
            'note' => 'Kolom media.hash + backfill sha1 file yang ada (dedupe upload)',
            'fn'   => function (): void {
                try {
                    db()->exec("ALTER TABLE media ADD COLUMN hash CHAR(40) DEFAULT ''");
                } catch (Throwable) {
                    /* kolom sudah ada */
                }
                try {
                    $rows = db()->query("SELECT id, path FROM media WHERE hash IS NULL OR hash = '' LIMIT 2000")->fetchAll();
                    foreach ($rows as $r) {
                        $abs = SSK_ROOT . (string)$r['path'];
                        if (is_file($abs)) {
                            $h = @sha1_file($abs);
                            if ($h) {
                                db()->prepare('UPDATE media SET hash = ? WHERE id = ?')
                                    ->execute([$h, (int)$r['id']]);
                            }
                        }
                    }
                } catch (Throwable) {
                    /* file hilang/tabel belum siap — backfill bisa diulang */
                }
            },
        ],
    ];
}

/**
 * Jalankan semua migrasi tertunda (berurutan, satu transaksi mental per migrasi).
 * @return array{ran:string[], skipped:int, errors:string[]}
 */
function migrations_run(bool $forceLog = false): array
{
    $out = ['ran' => [], 'skipped' => 0, 'errors' => []];
    try {
        migrations_table();
    } catch (Throwable $e) {
        $out['errors'][] = 'tabel migrations: ' . $e->getMessage();
        return $out;
    }
    $ran = migrations_ran();
    $stIns = db()->prepare('INSERT INTO migrations (mid, ran_at, note) VALUES (?,?,?)');
    foreach (migrations_registry() as $mid => $m) {
        if (!$forceLog && in_array($mid, $ran, true)) {
            $out['skipped']++;
            continue;
        }
        try {
            ($m['fn'])();
            $stIns->execute([$mid, date('c'), $m['note']]);
            $out['ran'][] = $mid;
        } catch (Throwable $e) {
            $out['errors'][] = $mid . ': ' . $e->getMessage();
            error_log('[SENTRA SAGARA KLIMA] migrasi ' . $mid . ' gagal: ' . $e->getMessage());
        }
    }
    if ($out['ran']) {
        error_log('[SENTRA SAGARA KLIMA] migrasi dijalankan: ' . implode(', ', $out['ran']));
    }
    return $out;
}

/** Ringkasan status utk CLI / admin: mid, note, status */
function migrations_status(): array
{
    $ran = migrations_ran();
    $out = [];
    foreach (migrations_registry() as $mid => $m) {
        $out[] = [
            'mid'  => $mid,
            'note' => $m['note'],
            'done' => in_array($mid, $ran, true),
        ];
    }
    return $out;
}
