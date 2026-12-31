<?php
/**
 * SENTRA SAGARA KLIMA CMS — Schema & Seeding
 * -------------------------------
 * 12 tabel MySQL (utf8mb4, siap 中文) + kompatibel SQLite (mode demo).
 * Kolom konten trilingual: *_id / *_en / *_zh dengan fallback di tf().
 * Seeding dari data/seed/*.json (panenan repo bmp + komprenusa + SSK).
 */

declare(strict_types=1);

function install_schema(): void
{
    $pdo    = db();
    $driver = db_driver();
    $auto   = $driver === 'mysql' ? 'INT UNSIGNED AUTO_INCREMENT PRIMARY KEY' : 'INTEGER PRIMARY KEY AUTOINCREMENT';
    $text   = $driver === 'mysql' ? 'LONGTEXT' : 'TEXT';

    $tables = [
        "settings (`key` VARCHAR(80) PRIMARY KEY, value $text)",

        "seo_404s (id $auto, path VARCHAR(500) NOT NULL, referrer VARCHAR(500), ua VARCHAR(300), hits INT DEFAULT 1, last_at VARCHAR(30))",

        "users (id $auto, name VARCHAR(120) NOT NULL, email VARCHAR(190) UNIQUE NOT NULL,
            password_hash VARCHAR(255) NOT NULL, role VARCHAR(30) DEFAULT 'admin',
            last_login VARCHAR(30), created_at VARCHAR(30))",

        "categories (id $auto, slug VARCHAR(190) UNIQUE NOT NULL,
            name_id VARCHAR(190), name_en VARCHAR(190), name_zh VARCHAR(190),
            desc_id $text, desc_en $text, desc_zh $text,
            image VARCHAR(255), icon VARCHAR(60), parent_id INT NULL, sort INT DEFAULT 0)",

        "brands (id $auto, slug VARCHAR(190) UNIQUE NOT NULL, name VARCHAR(190) NOT NULL,
            logo VARCHAR(255), origin VARCHAR(80),
            desc_id $text, desc_en $text, desc_zh $text, sort INT DEFAULT 0)",

        "products (id $auto, sku VARCHAR(80), slug VARCHAR(220) UNIQUE NOT NULL,
            brand_id INT NULL, category_id INT NULL,
            name_id VARCHAR(255), name_en VARCHAR(255), name_zh VARCHAR(255),
            short_id VARCHAR(500), short_en VARCHAR(500), short_zh VARCHAR(500),
            desc_id $text, desc_en $text, desc_zh $text,
            specs $text, features_id $text, features_en $text, features_zh $text,
            compatible $text, images $text,
            price INT DEFAULT 0, compare_at INT NULL, stock INT NULL,
            unit VARCHAR(30) DEFAULT 'unit', min_order INT DEFAULT 1,
            availability VARCHAR(20) DEFAULT 'ready',   /* Roadmap #33: ready|preorder|habis */
            published_at VARCHAR(30) NULL,              /* Roadmap #54: jadwal publikasi — masa depan = tampil saat waktunya */
            badge VARCHAR(60), warranty VARCHAR(120),
            rating REAL NULL, reviews INT DEFAULT 0, sold INT DEFAULT 0,
            featured INT DEFAULT 0, is_new INT DEFAULT 0, published INT DEFAULT 1, views INT DEFAULT 0,
            meta_title VARCHAR(255), meta_description VARCHAR(300),
            created_at VARCHAR(30), updated_at VARCHAR(30))",

        "articles (id $auto, slug VARCHAR(220) UNIQUE NOT NULL,
            title_id VARCHAR(255), title_en VARCHAR(255), title_zh VARCHAR(255),
            excerpt_id VARCHAR(500), excerpt_en VARCHAR(500), excerpt_zh VARCHAR(500),
            content_id $text, content_en $text, content_zh $text,
            cover VARCHAR(255), author VARCHAR(120), tags VARCHAR(255),
            cat VARCHAR(80) DEFAULT '',
            published INT DEFAULT 1, published_at VARCHAR(30), read_time INT DEFAULT 5,
            meta_title VARCHAR(255), meta_description VARCHAR(300),
            views INT DEFAULT 0, created_at VARCHAR(30))",

        "pages (id $auto, slug VARCHAR(190) UNIQUE NOT NULL,
            title_id VARCHAR(255), title_en VARCHAR(255), title_zh VARCHAR(255),
            content_id $text, content_en $text, content_zh $text,
            in_nav INT DEFAULT 0, sort INT DEFAULT 0, published INT DEFAULT 1,
            meta_title VARCHAR(255), meta_description VARCHAR(300),
            created_at VARCHAR(30), updated_at VARCHAR(30))",

        "faqs (id $auto,
            question_id VARCHAR(500), question_en VARCHAR(500), question_zh VARCHAR(500),
            answer_id $text, answer_en $text, answer_zh $text, sort INT DEFAULT 0,
            category_id INT NULL)",

        "testimonials (id $auto, name VARCHAR(120), role VARCHAR(190),
            content_id $text, content_en $text, content_zh $text,
            rating INT DEFAULT 5, approved INT DEFAULT 1)",

        "contact_messages (id $auto, name VARCHAR(150), email VARCHAR(190), phone VARCHAR(40),
            subject VARCHAR(255), message $text, lang VARCHAR(5) DEFAULT 'id',
            ip VARCHAR(60), is_read INT DEFAULT 0, created_at VARCHAR(30))",

        "contact_rate (id $auto, sid VARCHAR(64), ip VARCHAR(60), created_at VARCHAR(30))",

        "redirects (id $auto, from_path VARCHAR(255) UNIQUE, to_path VARCHAR(255),
            type INT DEFAULT 301, active INT DEFAULT 1)",

        "media (id $auto, path VARCHAR(255) UNIQUE, title VARCHAR(190),
            alt VARCHAR(255), size INT DEFAULT 0, mime VARCHAR(80), hash CHAR(40) DEFAULT '', created_at VARCHAR(30))",

        "audit_log (id $auto, user_id INT NULL, user_name VARCHAR(120),
            action VARCHAR(60), entity VARCHAR(60), entity_id INT NULL,
            detail VARCHAR(500), ip VARCHAR(60), created_at VARCHAR(30))",

        "view_stats (id $auto, d VARCHAR(10) NOT NULL, path VARCHAR(190) NOT NULL,
            kind VARCHAR(12) DEFAULT 'page', hits INT DEFAULT 1)",   /* Roadmap #64 */

        /* Roadmap #38 — tag produk bebas (many-to-many) */
        "tags (id $auto, slug VARCHAR(190) UNIQUE NOT NULL, name VARCHAR(190) NOT NULL)",
        "product_tags (product_id INT NOT NULL, tag_id INT NOT NULL)",

        /* Roadmap #56 — revisi konten: snapshot 5 terakhir per artikel/halaman */
        "revisions (id $auto, entity VARCHAR(20) NOT NULL, entity_id INT NOT NULL,
            data $text NOT NULL, created_by VARCHAR(120), created_at VARCHAR(30))",

        /* Roadmap #69 — banner promo manager */
        "banners (id $auto, title VARCHAR(190), image VARCHAR(255), url VARCHAR(500),
            place VARCHAR(30) DEFAULT 'home', start_at VARCHAR(30) NULL, end_at VARCHAR(30) NULL,
            sort INT DEFAULT 0, active INT DEFAULT 1)",

        /* Roadmap #37 — riwayat harga internal (TIDAK tampil di publik,
           sesuai kebijakan tanpa harga publik — khusus admin) */
        "price_history (id $auto, product_id INT NOT NULL, price INT NOT NULL,
            changed_by VARCHAR(120), created_at VARCHAR(30))",

        /* Roadmap #95 — multi-gudang stok */
        "branches (id $auto, code VARCHAR(20) UNIQUE NOT NULL, name VARCHAR(120) NOT NULL,
            address VARCHAR(255), active INT DEFAULT 1, sort INT DEFAULT 0)",
        "product_stock (product_id INT NOT NULL, branch_id INT NOT NULL,
            qty INT DEFAULT 0, updated_at VARCHAR(30))",

        /* Roadmap #39 — produk bundling (paket 2+ SKU, tanpa harga publik) */
        "bundles (id $auto, slug VARCHAR(190) UNIQUE NOT NULL,
            title_id VARCHAR(190), title_en VARCHAR(190), title_zh VARCHAR(190),
            short_id $text, short_en $text, short_zh $text,
            badge VARCHAR(60), image VARCHAR(255), active INT DEFAULT 1, sort INT DEFAULT 0,
            created_at VARCHAR(30), updated_at VARCHAR(30))",
        "bundle_items (bundle_id INT NOT NULL, product_id INT NOT NULL,
            qty INT DEFAULT 1, sort INT DEFAULT 0)",

        /* Roadmap #95 lanjutan — riwayat mutasi stok antar gudang */
        "stock_moves (id $auto, product_id INT NOT NULL, from_branch_id INT NULL,
            to_branch_id INT NULL, qty INT NOT NULL DEFAULT 0,
            kind VARCHAR(12) DEFAULT 'transfer', note VARCHAR(255),
            created_by VARCHAR(120), created_at VARCHAR(30))",

        /* Roadmap #67 — heatmap-lite: telemetri first-party tanpa PII
           (scroll depth % & zona klik x,y % dokumen). Aktif via Pengaturan. */
        "heat_events (id $auto, d VARCHAR(10) NOT NULL, path VARCHAR(190) NOT NULL,
            kind VARCHAR(10) NOT NULL DEFAULT 'scroll', val VARCHAR(24) NOT NULL,
            lang VARCHAR(5) DEFAULT '', created_at VARCHAR(30))",

        /* Roadmap #97 — portal reseller: pencatatan pelanggan grosir
           + riwayat permintaan penawaran (TANPA harga publik). */
        "customers (id $auto, name VARCHAR(150) NOT NULL, company VARCHAR(190) DEFAULT '',
            email VARCHAR(190) UNIQUE NOT NULL, phone VARCHAR(40) DEFAULT '',
            password_hash VARCHAR(255) NOT NULL, status VARCHAR(12) DEFAULT 'pending',
            note VARCHAR(500) DEFAULT '', lang VARCHAR(5) DEFAULT 'id',
            created_at VARCHAR(30), last_login VARCHAR(30))",
        "customer_quotes (id $auto, customer_id INT NOT NULL, subject VARCHAR(255) DEFAULT '',
            message $text NOT NULL, status VARCHAR(12) DEFAULT 'baru',
            admin_note VARCHAR(500) DEFAULT '', created_at VARCHAR(30), updated_at VARCHAR(30))",

        /* v1.17.0 KUNTUL EMAS — sistem pengunjung first-party TANPA PII:
           tanpa IP, tanpa UA mentah (hanya kelas perangkat + browser),
           sid pseudonim dirotasi harian, bot dipisah (is_bot=1). */
        "visits (id $auto, d VARCHAR(10) NOT NULL, ts INT NOT NULL,
            sid CHAR(32) NOT NULL, path VARCHAR(190) NOT NULL,
            ref_host VARCHAR(120) DEFAULT '', ref_path VARCHAR(190) DEFAULT '',
            dev CHAR(1) DEFAULT 'd', br VARCHAR(24) DEFAULT '', lang VARCHAR(5) DEFAULT '',
            is_bot TINYINT DEFAULT 0, created_at VARCHAR(30))",
    ];

    foreach ($tables as $t) {
        $pdo->exec("CREATE TABLE IF NOT EXISTS $t");
        if ($driver === 'mysql') {
            $name = trim(explode('(', $t)[0]);
            $pdo->exec("ALTER TABLE $name ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        }
    }

    // Index performa katalog (siap tumbuh 20.000+ produk)
    foreach ([
        ['products', 'category_id'], ['products', 'brand_id'], ['products', 'published'],
        ['products', 'featured'], ['products', 'price'], ['articles', 'published_at'],
        ['contact_messages', 'is_read'],
    ] as [$tbl, $col]) {
        try {
            $pdo->exec("CREATE INDEX idx_{$tbl}_{$col} ON {$tbl} ({$col})");
        } catch (Throwable) {
        }
    }

    /* Unique index view_stats untuk upsert cepat (Roadmap #64) */
    try {
        $pdo->exec('CREATE UNIQUE INDEX idx_viewstats_unique ON view_stats (d, path, kind)');
    } catch (Throwable) {
    }

    /* Index tag produk (Roadmap #38) — pasangan unik anti duplikat */
    try {
        $pdo->exec('CREATE UNIQUE INDEX idx_producttags_unique ON product_tags (product_id, tag_id)');
    } catch (Throwable) {
    }
    foreach ([['product_tags', 'tag_id'], ['revisions', 'entity_id'], ['price_history', 'product_id']] as [$tbl, $col]) {
        try {
            $pdo->exec("CREATE INDEX idx_{$tbl}_{$col} ON {$tbl} ({$col})");
        } catch (Throwable) {
        }
    }

    /* Index multi-gudang (Roadmap #95) — pasangan unik anti duplikat */
    try {
        $pdo->exec('CREATE UNIQUE INDEX idx_prodstock_unique ON product_stock (product_id, branch_id)');
    } catch (Throwable) {
    }
    try {
        $pdo->exec('CREATE INDEX idx_prodstock_branch ON product_stock (branch_id)');
    } catch (Throwable) {
    }

    /* Index bundling (Roadmap #39) + riwayat mutasi stok */
    try {
        $pdo->exec('CREATE UNIQUE INDEX idx_bundleitems_unique ON bundle_items (bundle_id, product_id)');
    } catch (Throwable) {
    }
    try {
        $pdo->exec('CREATE INDEX idx_bundleitems_bundle ON bundle_items (bundle_id)');
    } catch (Throwable) {
    }
    try {
        $pdo->exec('CREATE INDEX idx_stockmoves_prod ON stock_moves (product_id, created_at)');
    } catch (Throwable) {
    }

    /* Index heatmap-lite (Roadmap #67) */
    try {
        $pdo->exec('CREATE INDEX idx_heat_d ON heat_events (d)');
    } catch (Throwable) {
    }
    try {
        $pdo->exec('CREATE INDEX idx_heat_path ON heat_events (path, kind)');
    } catch (Throwable) {
    }

    /* Index portal reseller (Roadmap #97) */
    try {
        $pdo->exec('CREATE INDEX idx_custquotes_cust ON customer_quotes (customer_id, created_at)');
    } catch (Throwable) {
    }

    /* Index sistem pengunjung (v1.17.0) — query per hari/unik/path cepat
       walau tabel tumbuh puluhan ribu baris per bulan */
    try {
        $pdo->exec('CREATE INDEX idx_visits_d ON visits (d)');
    } catch (Throwable) {
    }
    try {
        $pdo->exec('CREATE INDEX idx_visits_path_d ON visits (path, d)');
    } catch (Throwable) {
    }
    try {
        $pdo->exec('CREATE INDEX idx_visits_ts ON visits (ts)');
    } catch (Throwable) {
    }
    try {
        $pdo->exec('CREATE INDEX idx_visits_sid ON visits (sid, d)');
    } catch (Throwable) {
    }

    /* Seed 2 gudang bawaan (Roadmap #95) — idempoten, hanya bila kosong */
    try {
        if ((int)$pdo->query('SELECT COUNT(*) n FROM branches')->fetch()['n'] === 0) {
            $stB = $pdo->prepare('INSERT INTO branches (code, name, address, active, sort) VALUES (?,?,?,?,?)');
            $stB->execute(['GLO', 'Gudang Glodok', 'Harco Glodok Lt.5 Blok F10, Jakarta Barat', 1, 0]);
            $stB->execute(['TIM', 'Gudang Timur', 'Cakung, Jakarta Timur', 1, 1]);
        }
    } catch (Throwable) {
    }

    seed_data();

    seed_default_settings();
}

/** Pengaturan default (hanya jika belum ada) — idempoten, aman dipanggil ulang (v1.0.3). */
function seed_default_settings(): void
{
    $ignore = db_driver() === 'mysql' ? 'INSERT IGNORE INTO' : 'INSERT OR IGNORE INTO';
    try {
        $st = db()->prepare("$ignore settings (`key`, value) VALUES (?, ?)");
        foreach (default_settings() as $k => $v) {
            $st->execute([$k, $v]);
        }
    } catch (Throwable $e) {
        error_log('[SENTRA SAGARA KLIMA] seed_default_settings gagal: ' . $e->getMessage());
    }
}

/** Migration ringan — dipanggil setiap request dari bootstrap (DB lama ikut dapat kolom baru) */
function migrate_light(): void
{
    $text = db_driver() === 'mysql' ? 'LONGTEXT' : 'TEXT';
    foreach ([
        ['products', 'features_en', $text],
        ['products', 'features_zh', $text],
        ['products', 'short_en', 'VARCHAR(500)'],
        ['products', 'short_zh', 'VARCHAR(500)'],
        ['products', 'desc_en', $text],
        ['products', 'desc_zh', $text],
        ['articles', 'content_en', $text],
        ['articles', 'content_zh', $text],
        ['pages', 'content_en', $text],
        ['pages', 'content_zh', $text],
        ['faqs', 'question_en', 'VARCHAR(500)'],
        ['faqs', 'question_zh', 'VARCHAR(500)'],
        ['faqs', 'answer_en', $text],
        ['faqs', 'answer_zh', $text],
        ['testimonials', 'content_en', $text],
        ['testimonials', 'content_zh', $text],
        ['products', 'video_url', 'VARCHAR(500)'],          /* Roadmap #24 */
        ['categories', 'title_pattern', 'VARCHAR(255)'],    /* Roadmap #29 */
        ['products', "availability VARCHAR(20) DEFAULT 'ready'", ''], /* Roadmap #33 */
        ['testimonials', 'photo', 'VARCHAR(255)'],          /* Roadmap #59 */
        ['media', "folder VARCHAR(120) DEFAULT ''", ''],    /* Roadmap #52 */
        ['media', 'alt_id', 'VARCHAR(255)'],                /* Roadmap #52 */
        ['media', 'alt_en', 'VARCHAR(255)'],                /* Roadmap #52 */
        ['media', 'alt_zh', 'VARCHAR(255)'],                /* Roadmap #52 */
    ] as [$tbl, $col, $type]) {
        try {
            db()->exec("ALTER TABLE $tbl ADD COLUMN $col" . ($type !== '' ? " $type" : ''));
        } catch (Throwable) {
        }
    }

    /* Deskripsi produk lengkap otomatis (3 bahasa) — mengisi DB lama yang desc-nya masih pendek */
    try {
        $pendek = db()->query("SELECT id, name_id, name_en, name_zh, specs, features_id, features_en, features_zh,
            warranty, min_order, unit FROM products WHERE LENGTH(desc_id) < 500")->fetchAll();
        foreach ($pendek as $r) {
            $sp   = json_decode((string)$r['specs'], true) ?: [];
            $fid  = json_decode((string)$r['features_id'], true) ?: [];
            $fen  = json_decode((string)$r['features_en'], true) ?: [];
            $fzh  = json_decode((string)$r['features_zh'], true) ?: [];
            $top  = [];
            foreach (array_slice($sp, 0, 3, true) as $k => $v) {
                $top[] = str_replace('-', ' ', (string)$k) . ' ' . (string)$v;
            }
            $mo   = (int)$r['min_order'];
            $unit = $r['unit'] ?: 'unit';
            $stU  = db()->prepare('UPDATE products SET desc_id=?, desc_en=?, desc_zh=? WHERE id=?');
            $stU->execute([
                implode('. ', array_merge(
                    [$r['name_id'] . ' tersedia ready stok di SENTRA SAGARA KLIMA — pusat sparepart AC & kompresor di Harco Glodok, Jakarta Barat, dengan dukungan teknis resmi.'],
                    $top ? ['Spesifikasi utama: ' . implode(', ', $top) . '.'] : [],
                    $fid ? ['Keunggulan: ' . implode(', ', array_slice($fid, 0, 3)) . '.'] : [],
                    ['Stok riil, kirim ke seluruh Indonesia, garansi ' . ($r['warranty'] ?: 'resmi distributor') . '. Minimal pemesanan ' . $mo . ' ' . $unit . '. Harga menyesuaikan spesifikasi & volume — minta penawaran terbaik via WhatsApp SENTRA SAGARA KLIMA.']
                )),
                implode('. ', array_merge(
                    [$r['name_en'] . ' is ready in stock at SENTRA SAGARA KLIMA — the AC & compressor sparepart center at Harco Glodok, Jakarta, with official technical support.'],
                    $top ? ['Key specs: ' . implode(', ', $top) . '.'] : [],
                    $fen ? ['Highlights: ' . implode(', ', array_slice($fen, 0, 3)) . '.'] : [],
                    ['Real stock, nationwide delivery, ' . ($r['warranty'] ?: 'official distributor') . ' warranty. Minimum order ' . $mo . ' ' . $unit . '. Pricing depends on specification & volume — request your best quotation via SENTRA SAGARA KLIMA WhatsApp.']
                )),
                implode('。 ', array_merge(
                    [$r['name_zh'] . ' 在 SENTRA SAGARA KLIMA 现货供应——雅加达 Harco Glodok 空调与压缩机配件中心，官方技术支持。'],
                    $top ? ['主要规格：' . implode('，', $top) . '。'] : [],
                    $fzh ? ['产品优势：' . implode('，', array_slice($fzh, 0, 3)) . '。'] : [],
                    ['实体库存，全国配送，' . ($r['warranty'] ?: '官方经销') . '保修。起订量 ' . $mo . ' ' . $unit . '。价格依规格与数量而定——通过 SENTRA SAGARA KLIMA WhatsApp 获取最优惠报价。']
                )),
                $r['id'],
            ]);
        }
    } catch (Throwable) {
    }

    /* Tabel SEO Center untuk DB lama — monitor 404 */
    $autoM = db_driver() === 'mysql' ? 'INT UNSIGNED AUTO_INCREMENT PRIMARY KEY' : 'INTEGER PRIMARY KEY AUTOINCREMENT';
    try {
        db()->exec("CREATE TABLE IF NOT EXISTS seo_404s (id $autoM, path VARCHAR(500) NOT NULL,
            referrer VARCHAR(500), ua VARCHAR(300), hits INT DEFAULT 1, last_at VARCHAR(30))");
    } catch (Throwable) {
    }

    /* Dokumen penjualan: penawaran / invoice / faktur jalan (permintaan pemilik 2026-12-17) */
    try {
        $autoD = db_driver() === 'mysql' ? 'INT UNSIGNED AUTO_INCREMENT PRIMARY KEY' : 'INTEGER PRIMARY KEY AUTOINCREMENT';
        db()->exec("CREATE TABLE IF NOT EXISTS documents (id $autoD, jenis VARCHAR(20) NOT NULL,
            nomor VARCHAR(60) NOT NULL, tanggal VARCHAR(20) NOT NULL, customer VARCHAR(190),
            customer_phone VARCHAR(40), customer_email VARCHAR(190), customer_addr VARCHAR(500),
            items $text NOT NULL, catatan $text, status VARCHAR(20) DEFAULT 'draft',
            valid_until VARCHAR(20), po_ref VARCHAR(60), created_by VARCHAR(120),
            created_at VARCHAR(30), updated_at VARCHAR(30))");
        db()->exec('CREATE INDEX idx_documents_nomor ON documents (nomor)');
    } catch (Throwable) {
    }

    /* Index tambahan (Roadmap #16) — pesan, urutan produk, dedupe 404 */
    foreach ([
        ['contact_messages', 'created_at'],
        ['products', 'updated_at'],
        ['seo_404s', 'path'],
    ] as [$tbl, $col]) {
        try {
            $pdo2 = db();
            $pdo2->exec("CREATE INDEX idx_{$tbl}_{$col} ON {$tbl} ({$col})");
        } catch (Throwable) {
        }
    }

    /* Tabel rate-limit kontak untuk DB lama (Roadmap #2) */
    try {
        $autoR = db_driver() === 'mysql' ? 'INT UNSIGNED AUTO_INCREMENT PRIMARY KEY' : 'INTEGER PRIMARY KEY AUTOINCREMENT';
        db()->exec("CREATE TABLE IF NOT EXISTS contact_rate (id $autoR, sid VARCHAR(64), ip VARCHAR(60), created_at VARCHAR(30))");
    } catch (Throwable) {
    }

    /* Tabel pageview harian untuk DB lama (Roadmap #64) */
    try {
        $autoV = db_driver() === 'mysql' ? 'INT UNSIGNED AUTO_INCREMENT PRIMARY KEY' : 'INTEGER PRIMARY KEY AUTOINCREMENT';
        db()->exec("CREATE TABLE IF NOT EXISTS view_stats (id $autoV, d VARCHAR(10) NOT NULL,
            path VARCHAR(190) NOT NULL, kind VARCHAR(12) DEFAULT 'page', hits INT DEFAULT 1)");
        db()->exec('CREATE UNIQUE INDEX idx_viewstats_unique ON view_stats (d, path, kind)');
    } catch (Throwable) {
    }

    /* Kolom FAQ per kategori untuk DB lama (Roadmap #60) */
    try {
        db()->exec('ALTER TABLE faqs ADD COLUMN category_id INT NULL');
    } catch (Throwable) {
    }

    /* Akun admin resmi (v3.0.0) — super admin sagaraklima.web.id. Dibuat
       sekali saat auto-install agar CMS siap login tanpa installer.
       Password default = password installer (install.php) — WAJIB diganti
       dari modul Pengguna setelah login pertama di production. */
    try {
        if ((int)db()->query("SELECT COUNT(*) n FROM users WHERE role = 'admin'")->fetch()['n'] === 0) {
            $st = db()->prepare("INSERT INTO users (name, email, password_hash, role, created_at) VALUES (?,?,?,?,?)");
            $st->execute(['Admin SENTRA SAGARA KLIMA', 'admin@sagaraklima.web.id', password_hash('B3rk@h165165', PASSWORD_DEFAULT), 'admin', date('c')]);
        }
    } catch (Throwable) {
    }

    /* Akun editor workflow (Roadmap #55) — dibuat sekali, password default
       editor123 WAJIB diganti super admin di modul Pengguna */
    try {
        if ((int)db()->query("SELECT COUNT(*) n FROM users WHERE role = 'editor'")->fetch()['n'] === 0) {
            $st = db()->prepare("INSERT INTO users (name, email, password_hash, role, created_at) VALUES (?,?,?,?,?)");
            $st->execute(['Editor Info', 'info@sagara.local', password_hash('editor123', PASSWORD_DEFAULT), 'editor', date('c')]);
            $st->execute(['Editor CS', 'cs@sagara.local', password_hash('editor123', PASSWORD_DEFAULT), 'editor', date('c')]);
        }
    } catch (Throwable) {
    }
}

/**
 * Seeding konten dari data/seed/*.json — v1.0.3 RESUMABLE & ANTI-GAGAL:
 *  - set_time_limit(0) + memory 512M → tidak mati kena limit hosting
 *  - INSERT IGNORE / INSERT OR IGNORE → aman dijalankan ulang tanpa duplikat
 *  - transaksi + commit tiap 100 baris → progres tersimpan walau terputus
 *  - bagian yang sudah lengkap dilewati (cek COUNT) → resume cepat
 *  - file seed hilang/rusak dicatat di log; bagian lain tetap disemai
 *  - seed_done hanya diset bila SEMUA bagian sukses (lihat bootstrap.php)
 *
 * @return array statistik: baris tersisip per entitas, jumlah final DB, error
 */
function seed_data(): array
{
    @set_time_limit(0);
    @ini_set('memory_limit', '512M');

    $pdo     = db();
    $seedDir = SSK_ROOT . '/data/seed';
    $now     = date('c');
    $ignore  = db_driver() === 'mysql' ? 'INSERT IGNORE INTO' : 'INSERT OR IGNORE INTO';

    $stats = ['categories' => 0, 'brands' => 0, 'products' => 0, 'articles' => 0,
        'pages' => 0, 'faqs' => 0, 'testimonials' => 0, 'db' => [], 'errors' => [], 'missing' => []];

    $json = function (string $name) use ($seedDir, &$stats): array {
        if (!is_file("$seedDir/$name.json")) {
            $stats['missing'][] = "$name.json (tidak ada)";
            error_log("[SENTRA SAGARA KLIMA] seed: data/seed/$name.json TIDAK ADA — bagian ini dilewati. Upload ulang folder data/seed lengkap!");
            return [];
        }
        $d = json_decode((string)file_get_contents("$seedDir/$name.json"), true);
        if (!is_array($d)) {
            $stats['missing'][] = "$name.json (JSON rusak)";
            error_log("[SENTRA SAGARA KLIMA] seed: data/seed/$name.json tidak bisa di-parse (JSON rusak).");
            return [];
        }
        return $d;
    };

    /* INSERT dalam transaksi, commit tiap 100 baris; bagian yang sudah
       lengkap (COUNT >= jumlah seed) langsung dilewati — resumable. */
    $seedRows = function (string $tabel, array $rows, PDOStatement $st, callable $args) use ($pdo, &$stats): void {
        if (!$rows) {
            return;
        }
        $sudah = (int)$pdo->query("SELECT COUNT(*) FROM $tabel")->fetchColumn();
        if ($sudah >= count($rows)) {
            return;
        }
        $n = 0;
        $pdo->beginTransaction();
        try {
            foreach ($rows as $i => $r) {
                $st->execute($args($r, $i));
                if (++$n % 100 === 0) {
                    $pdo->commit();
                    $pdo->beginTransaction();
                }
            }
            $pdo->commit();
            $stats[$tabel] = $n;
        } catch (Throwable $e) {
            $pdo->rollBack();
            $stats['errors'][] = "$tabel: " . $e->getMessage();
            error_log("[SENTRA SAGARA KLIMA] seed $tabel gagal (diulang otomatis di request berikutnya): " . $e->getMessage());
        }
    };

    /* ---- Kategori ---- */
    $stCat = $pdo->prepare("$ignore categories (slug, name_id, name_en, name_zh, desc_id, desc_en, desc_zh, image, icon, sort)
        VALUES (?,?,?,?,?,?,?,?,?,?)");
    $seedRows('categories', $json('categories'), $stCat, fn(array $c, int $i) => [
        $c['slug'],
        $c['name']['id'] ?? '', $c['name']['en'] ?? '', $c['name']['zh'] ?? '',
        $c['desc']['id'] ?? '', $c['desc']['en'] ?? '', $c['desc']['zh'] ?? '',
        $c['image'] ?? '', $c['icon'] ?? 'cube', $i,
    ]);

    /* ---- Merek ---- */
    $stBrand = $pdo->prepare("$ignore brands (slug, name, logo, origin, desc_id, desc_en, desc_zh, sort) VALUES (?,?,?,?,?,?,?,?)");
    $seedRows('brands', $json('brands'), $stBrand, fn(array $b, int $i) => [
        $b['slug'], $b['name'], $b['logo'] ?? '', $b['origin'] ?? '',
        $b['desc']['id'] ?? '', $b['desc']['en'] ?? '', $b['desc']['zh'] ?? '',
        $i,
    ]);

    /* ---- Produk ---- */
    $catId   = [];
    $brandId = [];
    foreach ($pdo->query('SELECT id, slug FROM categories') as $r) {
        $catId[$r['slug']] = (int)$r['id'];
    }
    foreach ($pdo->query('SELECT id, slug FROM brands') as $r) {
        $brandId[$r['slug']] = (int)$r['id'];
    }

    $stProd = $pdo->prepare(
        "$ignore products (sku, slug, brand_id, category_id,
            name_id, name_en, name_zh, short_id, short_en, short_zh, desc_id, desc_en, desc_zh,
            specs, features_id, features_en, features_zh, compatible, images,
            price, compare_at, stock, unit, min_order, badge, warranty,
            rating, reviews, sold, featured, is_new, published,
            meta_title, meta_description, created_at, updated_at)
        VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)"
    );
    $seedRows('products', $json('products'), $stProd, function (array $p, int $i) use ($catId, $brandId, $now): array {
        return [
            $p['sku'] ?? '', $p['slug'],
            $brandId[slugify((string)($p['brand'] ?? ''))] ?? null,
            $catId[$p['category'] ?? ''] ?? null,
            $p['name']['id'] ?? '', $p['name']['en'] ?? '', $p['name']['zh'] ?? '',
            mb_substr((string)($p['short']['id'] ?? ''), 0, 480),
            mb_substr((string)($p['short']['en'] ?? ''), 0, 480),
            mb_substr((string)($p['short']['zh'] ?? ''), 0, 480),
            $p['desc']['id'] ?? '', $p['desc']['en'] ?? '', $p['desc']['zh'] ?? '',
            json_encode($p['specs'] ?? [], JSON_UNESCAPED_UNICODE),
            json_encode($p['features']['id'] ?? null, JSON_UNESCAPED_UNICODE),
            json_encode($p['features']['en'] ?? null, JSON_UNESCAPED_UNICODE),
            json_encode($p['features']['zh'] ?? null, JSON_UNESCAPED_UNICODE),
            json_encode($p['compatible'] ?? null, JSON_UNESCAPED_UNICODE),
            json_encode($p['images'] ?? [], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
            (int)($p['price'] ?? 0),
            !empty($p['compare_at']) ? (int)$p['compare_at'] : null,
            $p['stock'] ?? null,
            $p['unit'] ?? 'unit', (int)($p['min_order'] ?? 1),
            $p['badge'] ?? null, $p['warranty'] ?? null,
            $p['rating'] ?? null, (int)($p['reviews'] ?? 0), (int)($p['sold'] ?? 0),
            (int)($p['featured'] ?? 0), (int)($p['is_new'] ?? 0), 1,
            $p['meta_title'] ?? null, $p['meta_description'] ?? null,
            $now, $now,
        ];
    });

    /* ---- Artikel ---- */
    $stArt = $pdo->prepare(
        "$ignore articles (slug, title_id, title_en, title_zh, excerpt_id, excerpt_en, excerpt_zh,
            content_id, content_en, content_zh, cover, author, tags, published, published_at, read_time,
            meta_title, meta_description, created_at)
        VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)"
    );
    $seedRows('articles', $json('articles'), $stArt, function (array $a, int $i) use ($now): array {
        $pub = $a['published_at'] ?? $now;
        if (is_numeric($pub)) {
            $pub = date('c', (int)($pub > 1e12 ? $pub / 1000 : $pub));
        }
        $ts = strtotime((string)$pub) ?: time();
        return [
            $a['slug'],
            $a['title']['id'] ?? '', $a['title']['en'] ?? '', $a['title']['zh'] ?? '',
            $a['excerpt']['id'] ?? '', $a['excerpt']['en'] ?? '', $a['excerpt']['zh'] ?? '',
            $a['content']['id'] ?? '', $a['content']['en'] ?? '', $a['content']['zh'] ?? '',
            $a['cover'] ?? '', $a['author'] ?? 'Tim SENTRA SAGARA KLIMA', $a['tags'] ?? '',
            1, $ts, (int)($a['read_time'] ?? 5),
            $a['meta_title'] ?? null, $a['meta_description'] ?? null, $ts,
        ];
    });

    /* ---- Halaman CMS ---- */
    $stPage = $pdo->prepare(
        "$ignore pages (slug, title_id, title_en, title_zh, content_id, content_en, content_zh,
            in_nav, sort, published, meta_title, meta_description, created_at, updated_at)
        VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)"
    );
    $seedRows('pages', $json('pages'), $stPage, function (array $pg, int $i) use ($now): array {
        return [
            $pg['slug'],
            $pg['title']['id'] ?? '', $pg['title']['en'] ?? '', $pg['title']['zh'] ?? '',
            $pg['content']['id'] ?? '', $pg['content']['en'] ?? '', $pg['content']['zh'] ?? '',
            (int)($pg['in_nav'] ?? 0), $i, 1,
            $pg['meta_title'] ?? null, $pg['meta_description'] ?? null,
            $now, $now,
        ];
    });

    /* ---- FAQ ---- */
    $stFaq = $pdo->prepare("$ignore faqs (question_id, question_en, question_zh, answer_id, answer_en, answer_zh, sort) VALUES (?,?,?,?,?,?,?)");
    $seedRows('faqs', $json('faqs'), $stFaq, fn(array $f, int $i) => [
        $f['q']['id'] ?? '', $f['q']['en'] ?? '', $f['q']['zh'] ?? '',
        $f['a']['id'] ?? '', $f['a']['en'] ?? '', $f['a']['zh'] ?? '',
        $i,
    ]);

    /* ---- Testimoni ---- */
    $stTesti = $pdo->prepare("$ignore testimonials (name, role, content_id, content_en, content_zh, rating, approved) VALUES (?,?,?,?,?,?,1)");
    $seedRows('testimonials', $json('testimonials'), $stTesti, fn(array $tt, int $i) => [
        $tt['name'], $tt['role'] ?? '',
        $tt['content']['id'] ?? '', $tt['content']['en'] ?? '', $tt['content']['zh'] ?? '',
        (int)($tt['rating'] ?? 5),
    ]);

    /* Jumlah final per tabel di DB — dipakai installer, log, dan cek-sagara.php */
    foreach (['categories', 'brands', 'products', 'articles', 'pages', 'faqs', 'testimonials'] as $t) {
        try {
            $stats['db'][$t] = (int)$pdo->query("SELECT COUNT(*) FROM $t")->fetchColumn();
        } catch (Throwable) {
            $stats['db'][$t] = -1;
        }
    }
    return $stats;
}
