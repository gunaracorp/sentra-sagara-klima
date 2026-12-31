<?php
/**
 * SENTRA SAGARA KLIMA CMS — Contoh Konfigurasi
 * ----------------------------------
 * Installer web (install.php) akan otomatis membuat file `config.php`
 * berdasarkan template ini. Jika ingin konfigurasi manual:
 *   1. Salin file ini menjadi `config.php`
 *   2. Isi kredensial database MySQL di bawah
 *   3. Ubah 'installed' menjadi true
 */

return [
    // true setelah instalasi selesai (menonaktifkan installer)
    'installed' => false,

    // Mode debug: true hanya untuk pengembangan, WAJIB false di production
    'debug' => false,

    // Paksa URL tanpa mod_rewrite (set true jika pretty URL 404 di hosting:
    // link akan memakai format /index.php/produk — kompatibel semua shared hosting)
    'force_no_rewrite' => false,

    // Basis URL tanpa slash di akhir, mis. 'https://sagaraklima.web.id'
    // Kosongkan '' untuk deteksi otomatis dari request.
    'base_url' => '',

    // Secrets management (Roadmap #74): arahkan ke file KEY=VALUE DI LUAR webroot
    // agar kredensial DB tidak pernah tersimpan di repo/hosting root.
    // Contoh: '/home/user/.sagara.env' berisi:
    //   SSK_DB_HOST=localhost
    //   SSK_DB_NAME=sagara
    //   SSK_DB_USER=user_cp
    //   SSK_DB_PASS=rahasia
    //   SSK_DEBUG=false
    // Kosongkan '' bila kredensial langsung di bawah ini.
    'env_file' => '',

    // Timeout sesi panel admin menit idle (Roadmap #5) — default 60
    'admin_idle_minutes' => 60,

    // Lingkungan aplikasi (Roadmap #72): 'production' (default) atau 'staging'.
    // Staging = seluruh halaman otomatis noindex (header X-Robots-Tag + meta robots)
    // + banner merah di panel admin. Deploy staging: .cpanel/deploy.sh --staging
    'app_env' => 'production',

    'db' => [
        // 'mysql' = production (wajib), 'sqlite' = mode demo/offline tanpa MySQL
        'driver' => 'mysql',

        'mysql' => [
            'host'    => 'localhost',
            'port'    => 3306,
            'name'    => 'sagara',      // nama database dari cPanel
            'user'    => '',              // user database dari cPanel
            'pass'    => '',              // password database dari cPanel
            'charset' => 'utf8mb4',       // WAJIB utf8mb4 untuk teks 中文
        ],

        // Dipakai hanya bila driver = 'sqlite' (mode demo lokal)
        'sqlite_path' => __DIR__ . '/data/sagara.sqlite',
    ],

    'session_name'     => 'sagara_sess',
    'session_lifetime' => 604800, // 7 hari
];
