<?php
/** Dokumentasi API publik v1 (Roadmap #98) — halaman statis manusiawi.
 * Spec mesin: /openapi.yaml (OpenAPI 3.1). API read-only, tanpa harga (kebijakan). */
$base = base_url();
$lang = current_lang();
$L = [
    'id' => [
        'intro'  => 'API publik read-only untuk katalog SENTRA SAGARA KLIMA — bebas dipakai integrator, aggregator, dan asisten AI. Semua respons JSON UTF-8. Data produk tidak memuat harga (kebijakan penawaran via WhatsApp).',
        'limit'  => 'Rate limit',
        'limitd' => '60 permintaan per menit per IP. Melewati batas = HTTP 429 dengan header Retry-After. Header X-RateLimit-Limit dan X-RateLimit-Remaining menyertai setiap respons.',
        'key'    => 'Kunci API (opsional)',
        'keyd'   => 'Bila pemilik mengisi Kunci API di Pengaturan admin, semua endpoint wajib mengirim header X-API-Key atau parameter ?key=. Kosong = terbuka untuk umum.',
        'spec'   => 'Spesifikasi OpenAPI 3.1 lengkap tersedia di ',
        'ep'     => 'Endpoint',
        'try'    => 'Coba',
    ],
    'en' => [
        'intro'  => 'Read-only public API for the SENTRA SAGARA KLIMA catalog — free for integrators, aggregators and AI assistants. All responses are UTF-8 JSON. Product data carries no prices (quotation-via-WhatsApp policy).',
        'limit'  => 'Rate limit',
        'limitd' => '60 requests per minute per IP. Over the limit = HTTP 429 with a Retry-After header. X-RateLimit-Limit and X-RateLimit-Remaining accompany every response.',
        'key'    => 'API key (optional)',
        'keyd'   => 'If the owner sets an API key in admin Settings, every endpoint requires an X-API-Key header or ?key= parameter. Empty = open to the public.',
        'spec'   => 'The full OpenAPI 3.1 spec is available at ',
        'ep'     => 'Endpoints',
        'try'    => 'Try it',
    ],
    'zh' => [
        'intro'  => 'SENTRA SAGARA KLIMA 目录的只读公开 API——集成商、聚合器和 AI 助手均可自由使用。所有响应均为 UTF-8 JSON。产品数据不含价格（报价请通过 WhatsApp）。',
        'limit'  => '速率限制',
        'limitd' => '每个 IP 每分钟 60 次请求。超限返回 HTTP 429 并附带 Retry-After 头。每个响应都带 X-RateLimit-Limit 与 X-RateLimit-Remaining。',
        'key'    => 'API 密钥（可选）',
        'keyd'   => '若站长在后台设置了 API 密钥，所有端点需携带 X-API-Key 头或 ?key= 参数；为空则完全公开。',
        'spec'   => '完整的 OpenAPI 3.1 规范见 ',
        'ep'     => '端点',
        'try'    => '试一下',
    ],
][$lang] ?? $L['id'] ?? [];
$eps = [
    ['/api/v1/produk.json', 'GET', 'p, per(≤100), q, kategori, merek, tipe, ref, avail, sort', 'Daftar produk + meta pagination'],
    ['/api/v1/produk/{slug}.json', 'GET', '—', 'Detail 1 produk (spesifikasi, fitur, kompatibel, galeri)'],
    ['/api/v1/kategori.json', 'GET', '—', 'Semua kategori + jumlah produk'],
    ['/api/v1/merek.json', 'GET', '—', 'Semua merek + jumlah produk'],
];
?>
<section class="section page-head">
    <div class="wrap narrow">
        <h1 class="page-title reveal">🔌 API v1 — <?= e(setting('site_name')) ?></h1>
        <p class="page-sub reveal"><?= e($L['intro']) ?></p>
    </div>
</section>

<section class="section">
    <div class="wrap narrow api-docs">
        <div class="panel-lite reveal">
            <h2>⏱ <?= e($L['limit']) ?></h2>
            <p><?= e($L['limitd']) ?></p>
        </div>
        <div class="panel-lite reveal">
            <h2>🔑 <?= e($L['key']) ?></h2>
            <p><?= e($L['keyd']) ?></p>
        </div>

        <h2 class="reveal"><?= e($L['ep']) ?></h2>
        <div class="a-scroll">
            <table class="a-table reveal">
                <thead><tr><th><?= e($L['ep']) ?></th><th>Method</th><th>Param</th><th class="hide-m">—</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($eps as [$u, $m, $p, $d]): ?>
                <tr>
                    <td><code><?= e($u) ?></code></td>
                    <td><span class="pill ok"><?= e($m) ?></span></td>
                    <td><code style="font-size:.85em"><?= e($p) ?></code></td>
                    <td class="hide-m"><?= e($d) ?></td>
                    <td><a class="btn btn-ghost btn-sm" target="_blank" rel="noopener" href="<?= e($base . $u) ?>"><?= e($L['try']) ?> →</a></td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <p class="reveal" style="margin-top:18px"><?= e($L['spec']) ?><a href="<?= e($base . '/openapi.yaml') ?>"><code>/openapi.yaml</code></a>.</p>
    </div>
</section>
