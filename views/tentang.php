<?php
/**
 * TENTANG KAMI — Company Profile mewah SENTRA SAGARA KLIMA
 * Anak usaha PT Sentra Indoklima. Konten multibahasa id/en/zh.
 * Variabel: $brands
 */
$L        = current_lang();
$statYear = setting('stat_year') ?: '2008';
$statProj = setting('stat_projects') ?: '2.500';
$statProv = setting('stat_provinces') ?: '38';

/* ---------- Konten per bahasa ---------- */
$T = $L === 'en' ? [
    'hero_badge' => '🏢 A subsidiary of PT Sentra Indoklima',
    'hero_title' => 'The Most Complete HVAC & Compressor Sparepart Center',
    'hero_sub'   => 'SENTRA SAGARA KLIMA is the retail & distribution arm of PT Sentra Indoklima — serving technicians, contractors and end users across Indonesia since ' . $statYear . ', backed by real stock at LTC Glodok Jakarta.',
    'cta_wa'     => '💬 Consult via WhatsApp',
    'cta_catalog' => 'Browse Catalog',
    'legal_t'    => 'Legal Standing & Corporate Registration',
    'legal_sub'  => 'Every transaction is backed by a registered Indonesian legal entity.',
    'grup_t'     => 'Corporate Structure',
    'grup_sub'   => 'A group built for the long run — governed, auditable and ready to serve projects of any scale.',
    'parent_d'   => 'The parent company: a legally registered Indonesian corporation (SK Ministry of Law & Human Rights No. AHU-028664.AH.01.30.Year 2023) focused on HVAC distribution, engineering supply and climate solutions.',
    'child_d'    => 'The customer-facing unit: a specialized e-commerce and physical store for AC spareparts, compressors, refrigerants and HVAC tools — trilingual, nationwide shipping.',
    'visi_t'     => 'Vision & Mission',
    'visi'       => 'To become Indonesia\'s first point of reference for HVAC spareparts — the most complete, most trusted, most responsive.',
    'misi1'      => 'Stock the rarest parts, not only the popular ones.',
    'misi2'      => 'Answer technical questions honestly, fast and in detail.',
    'misi3'      => 'Make buying as easy as one WhatsApp message.',
    'svc_t'      => 'What We Do',
    'svc'        => [
        ['🧊', 'Compressor Replacement', 'Original & compatible compressors for split, cassette, chiller and outdoor units — with expert matching.'],
        ['⚙️', 'Genuine Spareparts', 'PCB, sensor, fan motor, capacitor, contactor, thermistor, remote — thousands of SKUs on hand.'],
        ['🌡️', 'Refrigerant & Charging', 'R32, R410A, R134a, R22 and full charging tools with compliance guidance.'],
        ['🛠️', 'Installation & Service', 'Network of experienced technicians for installation, maintenance and repair projects.'],
        ['📐', 'Project Consulting', 'Capacity planning, unit selection and bulk pricing for contractors and building management.'],
        ['🚚', 'Nationwide Delivery', 'Same-day Jakarta area, insured next-day shipping across the archipelago.'],
    ],
    'adv_t'      => 'Why Customers Choose SENTRA SAGARA KLIMA',
    'adv'        => [
        ['🏭', 'Real stock, real store', 'Physical shelves at Harco Glodok Lt.5 Blok F10 — verify before you buy.'],
        ['📞', 'Fast WhatsApp response', 'Sales and technical support in the same chat — under minutes during business hours.'],
        ['🧾', 'Registered & accountable', 'Transactions under PT Sentra Indoklima — proper invoices for corporate buyers.'],
        ['🗣️', 'Trilingual service', 'Indonesian, English and 中文 — serving local and international buyers.'],
        ['🧠', 'Technical expertise', 'We help you match the exact part number — fewer wrong purchases.'],
        ['🤝', 'Project & reseller pricing', 'Special tiers for contractors, government projects and resellers.'],
    ],
    'tl_t'       => 'Our Journey',
    'tl'         => [
        [$statYear, 'Store established', 'Serving the Glodok HVAC trade with a promise: the parts nobody else has.'],
        ['2023', 'PT Sentra Indoklima founded', 'Legal entity formalized — SK Kemenkumham AHU-028664.AH.01.30.Year 2023, NIB issued by OSS-BKPM.'],
        ['2024', 'Distribution expands', 'Stock depth grows to 40+ brands, serving ' . $statProj . '+ projects in ' . $statProv . ' provinces.'],
        ['2026', 'SENTRA SAGARA KLIMA digital platform', 'Trilingual e-commerce with 151+ curated products, technical articles and WhatsApp-first ordering.'],
    ],
    'brand_t'    => 'Brands We Carry',
    'faq_t'      => 'Frequently Asked Questions',
    'faq'        => [
        ['Is SENTRA SAGARA KLIMA part of PT Sentra Indoklima?', 'Yes — SENTRA SAGARA KLIMA is a subsidiary/business unit of PT Sentra Indoklima, a corporation registered under SK Kemenkumham No. AHU-028664.AH.01.30.Year 2023 with NIB 1804230062249.'],
        ['Why are prices not displayed?', 'HVAC sparepart prices vary by specification, volume and project scale. We quote precisely per request — via WhatsApp, usually within minutes during business hours.'],
        ['Can I buy in bulk or for projects?', 'Absolutely. We serve contractors, building management and resellers with tiered pricing. Send your BOQ via WhatsApp.'],
        ['Do you ship outside Jakarta?', 'Yes — we ship nationwide across Indonesia, with packing designed for fragile compressor and PCB shipments.'],
    ],
    'contact_t'  => 'Visit or Chat With Us',
] : ($L === 'zh' ? [
    'hero_badge' => '🏢 PT Sentra Indoklima 旗下企业',
    'hero_title' => '印尼最齐全的空调与压缩机配件中心',
    'hero_sub'   => 'SENTRA SAGARA KLIMA 是 PT Sentra Indoklima 的零售与分销品牌——自 ' . $statYear . ' 年起服务技师、承包商与终端用户，LTC Glodok 雅加达实体现货支持。',
    'cta_wa'     => '💬 WhatsApp 咨询',
    'cta_catalog' => '浏览产品目录',
    'legal_t'    => '法律地位与企业注册',
    'legal_sub'  => '每一笔交易都有印尼注册法人实体作保障。',
    'grup_t'     => '企业架构',
    'grup_sub'   => '为长远发展而建的集团——治理规范、可审计、可承接任何规模的项目。',
    'parent_d'   => '母公司：依法注册的印尼企业（法律与人权部批文 AHU-028664.AH.01.30.Tahun 2023），专注暖通空调分销、工程供应与气候解决方案。',
    'child_d'    => '面向客户的业务单元：专注空调配件、压缩机、制冷剂与工具的专业电商与实体店——三语服务，全国发货。',
    'visi_t'     => '愿景与使命',
    'visi'       => '成为印尼暖通空调配件的首要参考——最齐全、最可信、响应最快。',
    'misi1'      => '备齐冷门配件，而不只是热门型号。',
    'misi2'      => '诚实、快速、详尽地回答技术问题。',
    'misi3'      => '让采购简单到只需一条 WhatsApp 消息。',
    'svc_t'      => '我们的服务',
    'svc'        => [
        ['🧊', '压缩机更换', '分体机、吸顶机、冷水机与室外机原装及兼容压缩机——专业匹配。'],
        ['⚙️', '原厂配件', '主板、传感器、风机电机、电容、接触器、热敏电阻、遥控器——数千现货 SKU。'],
        ['🌡️', '制冷剂与充注', 'R32、R410A、R134a、R22 及全套充注工具，附合规指引。'],
        ['🛠️', '安装与维修', '资深技师网络承接安装、保养与维修项目。'],
        ['📐', '项目咨询', '为承包商与物业管理提供容量规划、选型与批量报价。'],
        ['🚚', '全国配送', '雅加达当天送达，全国次日发货，易碎件专业包装。'],
    ],
    'adv_t'      => '客户为何选择 SENTRA SAGARA KLIMA',
    'adv'        => [
        ['🏭', '实体现货实体店', 'Harco Glodok Lt.5 Blok F10 实体货架——买前可验货。'],
        ['📞', 'WhatsApp 快速响应', '销售与技术支持同窗对话——工作时间分钟级回复。'],
        ['🧾', '注册合规可追溯', '由 PT Sentra Indoklima 主体交易——企业买家可获正规发票。'],
        ['🗣️', '三语服务', '印尼语、英语与中文——服务本地与国际买家。'],
        ['🧠', '技术专长', '帮您匹配准确的零件号——减少买错风险。'],
        ['🤝', '项目与经销商价格', '承包商、政府项目与经销商专享阶梯价。'],
    ],
    'tl_t'       => '发展历程',
    'tl'         => [
        [$statYear, '实体店创立', '服务 Glodok 暖通商圈，承诺：别人没有的配件，我们有。'],
        ['2023', 'PT Sentra Indoklima 成立', '法人实体落地——法律与人权部批文 AHU-028664.AH.01.30.Tahun 2023，OSS-BKPM 签发 NIB。'],
        ['2024', '分销扩张', '库存深度增至 40+ 品牌，服务 ' . $statProv . ' 省 ' . $statProj . '+ 项目。'],
        ['2026', 'SENTRA SAGARA KLIMA 数字平台', '三语电商上线：151+ 精选产品、技术文章与 WhatsApp 优先下单。'],
    ],
    'brand_t'    => '经营品牌',
    'faq_t'      => '常见问题',
    'faq'        => [
        ['SENTRA SAGARA KLIMA 是 PT Sentra Indoklima 的一部分吗？', '是的——SENTRA SAGARA KLIMA 是 PT Sentra Indoklima 的子公司/业务单元，法律与人权部批文 AHU-028664.AH.01.30.Tahun 2023，NIB 1804230062249。'],
        ['为什么网站不显示价格？', '暖通配件价格随规格、数量与项目规模而异。我们按需求精确报价——工作时间通常几分钟内通过 WhatsApp 回复。'],
        ['可以批量或项目采购吗？', '当然可以。我们为承包商、物业管理与经销商提供阶梯价格，请将清单发送至 WhatsApp。'],
        ['雅加达以外可以发货吗？', '可以——全国配送，压缩机与主板等易碎件采用专门包装。'],
    ],
    'contact_t'  => '到店或与我们聊天',
] : [
    'hero_badge' => '🏢 Anak Usaha PT Sentra Indoklima',
    'hero_title' => 'Pusat Sparepart AC & Kompresor Terlengkap',
    'hero_sub'   => 'SENTRA SAGARA KLIMA adalah unit ritel & distribusi PT Sentra Indoklima — melayani teknisi, kontraktor, dan pengguna akhir di seluruh Indonesia sejak ' . $statYear . ', ditopang stok riil di LTC Glodok Jakarta.',
    'cta_wa'     => '💬 Konsultasi via WhatsApp',
    'cta_catalog' => 'Jelajahi Katalog',
    'legal_t'    => 'Legalitas & Registrasi Korporat',
    'legal_sub'  => 'Setiap transaksi ditopang badan hukum Indonesia yang terdaftar resmi.',
    'grup_t'     => 'Struktur Perusahaan',
    'grup_sub'   => 'Grup yang dibangun untuk jangka panjang — tata kelola rapi, teraudit, siap melayani proyek segala skala.',
    'parent_d'   => 'Perusahaan induk: badan hukum Indonesia yang terdaftar (SK Kemenkumham No. AHU-028664.AH.01.30.Tahun 2023) dengan fokus distribusi HVAC, penyediaan barang teknik, dan solusi tata udara.',
    'child_d'    => 'Unit yang berhadapan langsung dengan pelanggan: toko fisik & e-commerce khusus sparepart AC, kompresor, refrigerant, dan perkakas HVAC — trilingual, kirim seluruh Indonesia.',
    'visi_t'     => 'Visi & Misi',
    'visi'       => 'Menjadi titik rujukan pertama sparepart HVAC di Indonesia — paling lengkap, paling terpercaya, paling cepat merespons.',
    'misi1'      => 'Menyediakan part yang paling sulit dicari, bukan hanya yang populer.',
    'misi2'      => 'Menjawab pertanyaan teknis dengan jujur, cepat, dan detail.',
    'misi3'      => 'Membuat pembelian semudah satu pesan WhatsApp.',
    'svc_t'      => 'Apa yang Kami Kerjakan',
    'svc'        => [
        ['🧊', 'Penggantian Kompresor', 'Kompresor orisinal & kompatibel untuk split, cassette, chiller, dan outdoor unit — dengan pencocokan ahli.'],
        ['⚙️', 'Sparepart Orisinal', 'PCB, sensor, fan motor, kapasitor, kontaktor, termistor, remote — ribuan SKU siap kirim.'],
        ['🌡️', 'Refrigerant & Charging', 'R32, R410A, R134a, R22 dan perangkat charging lengkap beserta panduan kepatuhan.'],
        ['🛠️', 'Instalasi & Service', 'Jaringan teknisi berpengalaman untuk instalasi, maintenance, dan perbaikan proyek.'],
        ['📐', 'Konsultasi Proyek', 'Perencanaan kapasitas, pemilihan unit, dan harga grosir untuk kontraktor & building management.'],
        ['🚚', 'Pengiriman Nasional', 'Jakarta hari yang sama, kirim besok tiba asuransi ke seluruh nusantara.'],
    ],
    'adv_t'      => 'Mengapa Pelanggan Memilih SENTRA SAGARA KLIMA',
    'adv'        => [
        ['🏭', 'Stok riil, toko riil', 'Rak fisik di Harco Glodok Lt.5 Blok F10 — bisa lihat langsung sebelum beli.'],
        ['📞', 'Respon WhatsApp cepat', 'Sales dan dukungan teknis dalam satu percakapan — menit di jam kerja.'],
        ['🧾', 'Terdaftar & akuntabel', 'Transaksi atas badan PT Sentra Indoklima — faktur resmi untuk pembeli korporat.'],
        ['🗣️', 'Layanan tiga bahasa', 'Indonesia, English, dan 中文 — melayani pembeli lokal dan internasional.'],
        ['🧠', 'Keahlian teknis', 'Kami bantu mencocokkan part number yang tepat — risiko salah beli jauh berkurang.'],
        ['🤝', 'Harga proyek & reseller', 'Tingkatan khusus untuk kontraktor, proyek pemerintah, dan reseller.'],
    ],
    'tl_t'       => 'Perjalanan Kami',
    'tl'         => [
        [$statYear, 'Toko didirikan', 'Melayani perdagangan HVAC Glodok dengan janji: part yang tidak ada di tempat lain, ada di sini.'],
        ['2023', 'PT Sentra Indoklima berdiri', 'Badan hukum diresmikan — SK Kemenkumham AHU-028664.AH.01.30.Tahun 2023, NIB terbit via OSS-BKPM.'],
        ['2024', 'Distribusi meluas', 'Kedalaman stok tumbuh ke 40+ merek, melayani ' . $statProj . '+ proyek di ' . $statProv . ' provinsi.'],
        ['2026', 'Platform digital SENTRA SAGARA KLIMA', 'E-commerce trilingual dengan 151+ produk terkurasi, artikel teknis, dan pemesanan WhatsApp-first.'],
    ],
    'brand_t'    => 'Merek yang Kami Jual',
    'faq_t'      => 'Pertanyaan yang Sering Diajukan',
    'faq'        => [
        ['Apakah SENTRA SAGARA KLIMA bagian dari PT Sentra Indoklima?', 'Ya — SENTRA SAGARA KLIMA adalah anak usaha/unit bisnis PT Sentra Indoklima, badan hukum berdasarkan SK Kemenkumham No. AHU-028664.AH.01.30.Tahun 2023 dengan NIB 1804230062249.'],
        ['Mengapa harga tidak ditampilkan?', 'Harga sparepart HVAC berbeda-beda menurut spesifikasi, volume, dan skala proyek. Kami memberi penawaran tepat per permintaan — lewat WhatsApp, umumnya dalam hitungan menit di jam kerja.'],
        ['Bisakah beli dalam jumlah besar atau untuk proyek?', 'Sangat bisa. Kami melayani kontraktor, building management, dan reseller dengan harga bertingkat. Kirim BOQ Anda via WhatsApp.'],
        ['Apakah mengirim ke luar Jakarta?', 'Ya — kami mengirim ke seluruh Indonesia dengan pengemasan khusus untuk kompresor dan PCB yang rentan pecah.'],
    ],
    'contact_t'  => 'Kunjungi atau Chat Kami',
]);
?>
<section class="section abt-hero">
    <div class="wrap">
        <nav class="crumbs" aria-label="Breadcrumb">
            <a href="<?= u('/') ?>"><?= e(t('home')) ?></a> › <span><?= e($T['grup_t']) ?></span>
        </nav>
        <span class="abt-badge reveal"><?= e($T['hero_badge']) ?></span>
        <h1 class="abt-title reveal"><?= e($T['hero_title']) ?></h1>
        <p class="abt-sub reveal"><?= e($T['hero_sub']) ?></p>
        <div class="abt-cta reveal">
            <a class="btn btn-glow" target="_blank" rel="noopener" href="<?= e(wa_link(setting('wa_number'), wa_context_text())) ?>"><?= e($T['cta_wa']) ?></a>
            <a class="btn btn-outline" href="<?= u('/produk') ?>"><?= e($T['cta_catalog']) ?></a>
        </div>
        <div class="abt-stats reveal">
            <div><strong><?= e($statYear) ?></strong><span>Berdiri</span></div>
            <div><strong>151+</strong><span>Produk Terkurasi</span></div>
            <div><strong>42+</strong><span>Merek</span></div>
            <div><strong><?= e($statProv) ?></strong><span>Provinsi Terlayani</span></div>
        </div>
    </div>
</section>

<section class="section">
    <div class="wrap">
        <header class="sec-head reveal"><h2><?= e($T['legal_t']) ?></h2><p><?= e($T['legal_sub']) ?></p></header>
        <div class="abt-legal reveal">
            <div class="abt-legal-card">
                <span class="abt-legal-ico">🏛️</span>
                <h3>SK Kemenkumham RI</h3>
                <p class="abt-legal-num">AHU-028664.AH.01.30.Tahun 2023</p>
                <p>Pendirian perseroan <strong>PT Sentra Indoklima</strong> terdaftar sebagai badan hukum di Direktorat Jenderal Administrasi Hukum Umum — ditetapkan Jakarta, 18 April 2023.</p>
            </div>
            <div class="abt-legal-card">
                <span class="abt-legal-ico">🪪</span>
                <h3>NIB OSS — BKPM RI</h3>
                <p class="abt-legal-num">1804230062249</p>
                <p>Perizinan berusaha berbasis risiko, status <strong>PMDN</strong>, berlaku di seluruh wilayah Republik Indonesia — terbit 18 April 2023.</p>
            </div>
            <div class="abt-legal-card">
                <span class="abt-legal-ico">📍</span>
                <h3>Kantor & Gudang</h3>
                <p class="abt-legal-num">LTC Glodok Lt.UG Blok A27 No.1</p>
                <p>Jl. Hayam Wuruk 127, Mangga Besar, Taman Sari, Jakarta Barat 11180 — plus toko <strong>Harco Glodok Lt.5 Blok F10</strong>.</p>
            </div>
        </div>
    </div>
</section>

<section class="section alt">
    <div class="wrap">
        <header class="sec-head reveal"><h2><?= e($T['grup_t']) ?></h2><p><?= e($T['grup_sub']) ?></p></header>
        <div class="abt-group reveal">
            <div class="abt-grup-card parent">
                <span class="abt-grup-tag">Parent · Induk</span>
                <h3>PT Sentra Indoklima</h3>
                <p><?= e($T['parent_d']) ?></p>
            </div>
            <div class="abt-grup-link" aria-hidden="true">⬇️</div>
            <div class="abt-grup-card child">
                <span class="abt-grup-tag child">Business Unit · Anak Usaha</span>
                <h3>SENTRA SAGARA KLIMA</h3>
                <p><?= e($T['child_d']) ?></p>
            </div>
        </div>
    </div>
</section>

<section class="section">
    <div class="wrap">
        <header class="sec-head reveal"><h2><?= e($T['visi_t']) ?></h2></header>
        <div class="abt-vm reveal">
            <p class="abt-visi">"<?= e($T['visi']) ?>"</p>
            <ul>
                <li><?= e($T['misi1']) ?></li>
                <li><?= e($T['misi2']) ?></li>
                <li><?= e($T['misi3']) ?></li>
            </ul>
        </div>
    </div>
</section>

<section class="section alt">
    <div class="wrap">
        <header class="sec-head reveal"><h2><?= e($T['svc_t']) ?></h2></header>
        <div class="abt-grid">
            <?php foreach ($T['svc'] as $s): ?>
            <div class="abt-card reveal tilt"><span class="abt-ico"><?= $s[0] ?></span><h3><?= e($s[1]) ?></h3><p><?= e($s[2]) ?></p></div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="section">
    <div class="wrap">
        <header class="sec-head reveal"><h2><?= e($T['adv_t']) ?></h2></header>
        <div class="abt-grid">
            <?php foreach ($T['adv'] as $a): ?>
            <div class="abt-card reveal tilt"><span class="abt-ico"><?= $a[0] ?></span><h3><?= e($a[1]) ?></h3><p><?= e($a[2]) ?></p></div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="section alt">
    <div class="wrap">
        <header class="sec-head reveal"><h2><?= e($T['tl_t']) ?></h2></header>
        <ol class="abt-timeline">
            <?php foreach ($T['tl'] as $t): ?>
            <li class="reveal"><strong><?= e($t[0]) ?></strong><h3><?= e($t[1]) ?></h3><p><?= e($t[2]) ?></p></li>
            <?php endforeach; ?>
        </ol>
    </div>
</section>

<?php if (!empty($brands)): ?>
<section class="section">
    <div class="wrap">
        <header class="sec-head reveal"><h2><?= e($T['brand_t']) ?></h2></header>
        <div class="abt-brands reveal">
            <?php foreach ($brands as $b): ?><span class="abt-brand-chip"><?= e($b['name']) ?></span><?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<section class="section alt">
    <div class="wrap">
        <header class="sec-head reveal"><h2><?= e($T['faq_t']) ?></h2></header>
        <div class="abt-faq">
            <?php foreach ($T['faq'] as $f): ?>
            <details class="abt-faq-item reveal">
                <summary><?= e($f[0]) ?></summary>
                <p><?= e($f[1]) ?></p>
            </details>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="section">
    <div class="wrap narrow">
        <div class="abt-cta-panel reveal">
            <h2><?= e($T['contact_t']) ?></h2>
            <p><?= e(setting('address')) ?></p>
            <p class="abt-tel"><?= icon_svg('phone') ?> <?= e(setting('phone')) ?> · <?= icon_svg('mail') ?> <?= e(setting('email')) ?></p>
            <a class="btn btn-glow btn-lg" target="_blank" rel="noopener" href="<?= e(wa_link(setting('wa_number'), wa_context_text())) ?>"><?= icon_svg('wa') ?> <?= e(t('btn_wa_order')) ?></a>
        </div>
    </div>
</section>
