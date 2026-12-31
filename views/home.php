<?php
/** Home — hero futuristik, kategori, unggulan, merek, artikel, testimoni, FAQ, CTA */
$banners = $banners ?? [];
?>

<!-- ═══════════ HERO ═══════════ -->
<section class="hero" id="heroSec">
    <canvas id="particleCanvas" class="hero-canvas" aria-hidden="true"></canvas>
    <div class="wrap hero-grid">
        <div class="hero-copy">
            <span class="hero-badge reveal"><?= e(t('hero_badge')) ?></span>
            <h1 class="hero-title reveal">
                <?= e(t('hero_title_1')) ?><br>
                <span class="grad-text"><?= e(t('hero_title_2')) ?></span>
            </h1>
            <p class="hero-rotator reveal"><?= e(t('hero_sub')) ?></p>
            <p class="hero-words reveal" id="wordRotator" data-words="<?= e(t('hero_words')) ?>" aria-live="polite">
                <span class="word-anim">Kompresor Inverter</span>
            </p>
            <div class="hero-cta reveal">
                <a class="btn btn-glow magnetic" href="<?= u('/produk') ?>"><?= icon_svg('box') ?> <?= e(t('hero_cta_catalog')) ?></a>
                <a class="btn btn-outline magnetic" target="_blank" rel="noopener"
                   href="<?= e(wa_link(setting('wa_number'))) ?>"><?= icon_svg('wa') ?> <?= e(t('hero_cta_wa')) ?></a>
            </div>
            <dl class="hero-stats reveal" id="heroStats">
                <?php /* fix bug: sebelumnya tahun berdiri (2007) tercetak sebagai "Tahun Pengalaman" */ $yrsExp = max(1, (int)date('Y') - (int)(setting('stat_year') ?: date('Y'))); ?>
                <div><dt class="counter" data-count="<?= e((string)$yrsExp) ?>" data-plain="<?= e((string)$yrsExp) ?>">0</dt><dd><?= e(t('stat_years')) ?></dd></div>
                <div><dt class="counter" data-count="<?= e(setting('stat_projects')) ?>">0</dt><dd><?= e(t('stat_projects')) ?></dd></div>
                <div><dt class="counter" data-count="<?= e(setting('stat_provinces')) ?>">0</dt><dd><?= e(t('stat_provinces')) ?></dd></div>
                <?php /* fix bug: angka statis lama (151) → jumlah produk nyata di katalog */ try { $nReady = (int)db()->query('SELECT COUNT(*) FROM products')->fetchColumn(); } catch (Throwable $e) { $nReady = (int)setting('stat_products'); } ?>
                <div><dt class="counter" data-count="<?= e((string)$nReady) ?>">0</dt><dd><?= e(t('stat_products')) ?></dd></div>
            </dl>
        </div>
        <div class="hero-visual reveal" data-tilt-max="8">
            <div class="emblem-ring">
                <img src="/assets/img/brand/lencana.webp" alt="Lencana Korporat SENTRA SAGARA KLIMA HVAC" width="360" height="360" decoding="async" class="emblem-float">
                <span class="ring r1"></span><span class="ring r2"></span><span class="ring r3"></span>
            </div>
        </div>
    </div>
    <div class="hero-marquee" aria-hidden="true">
        <div class="marquee-track" id="brandMarquee">
            <?php $mq = array_merge($brands, $brands); ?>
            <?php foreach ($mq as $b): ?>
            <span class="mq-item"><?= e($b['name']) ?></span>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<?php /* Banner promo aktif (Roadmap #69) — strip langsung di bawah hero */ if ($banners): ?>
<section class="section promo-strip" id="promo">
    <div class="wrap">
        <div class="banner-strip">
            <?php foreach ($banners as $bn): ?>
            <a class="banner-card" href="<?= e((string)$bn['url'] !== '' ? u((string)$bn['url']) : u('/produk')) ?>">
                <?php if (!empty($bn['image'])): ?><img src="<?= e(image_url((string)$bn['image'])) ?>" alt="<?= e((string)$bn['title']) ?>" loading="lazy" decoding="async" width="1200" height="220"><?php endif; ?>
                <span class="banner-t"><?= e((string)$bn['title']) ?></span>
            </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- ═══════════ KATEGORI ═══════════ -->
<section class="section" id="kategori">
    <div class="wrap">
        <header class="sec-head reveal">
            <h2><?= e(t('sec_categories')) ?></h2>
            <p><?= e(t('sec_categories_sub')) ?></p>
        </header>
        <div class="cat-grid">
            <?php foreach ($cats as $c): ?>
            <a class="cat-card reveal tilt" href="<?= u('/kategori/' . $c['slug']) ?>">
                <span class="cat-icon"><?= category_icon($c['slug'] ?? '') ?></span>
                <h3><?= e(tf($c, 'name')) ?></h3>
                <p><?= e(excerpt_of(tf($c, 'desc'), 80)) ?></p>
                <span class="cat-count"><?= (int)$c['product_count'] ?> <?= e(t('nav_products')) ?> →</span>
            </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- ═══════════ UNGGULAN ═══════════ -->
<?php if ($featured): ?>
<section class="section alt" id="featured">
    <div class="wrap">
        <header class="sec-head reveal">
            <h2><?= e(t('sec_featured')) ?></h2>
            <p><?= e(t('sec_featured_sub')) ?></p>
        </header>
        <div class="p-grid">
            <?php foreach ($featured as $p) {
                require SSK_ROOT . '/views/partials/product-card.php';
            } ?>
        </div>
        <div class="sec-more reveal"><a class="btn btn-outline" href="<?= u('/produk') ?>"><?= e(t('view_all')) ?> →</a></div>
    </div>
</section>
<?php endif; ?>

<?php if (setting('sagara_enabled', '1') !== '0'): ?>
<section class="section" id="ssk-recs" hidden>
    <div class="wrap">
        <header class="sec-head reveal">
            <h2>🎯 Rekomendasi Untukmu</h2>
            <p class="dim">Dipilih otomatis dari riwayat produk yang kamu lihat — personal, tanpa tracking pihak ketiga.</p>
        </header>
        <div class="p-grid" id="ssk-recs-grid"></div>
    </div>
</section>
<?php endif; ?>

<!-- ═══════════ DEALS ═══════════ -->
<?php if ($deals): ?>
<section class="section" id="deals">
    <div class="wrap">
        <header class="sec-head reveal">
            <h2><?= icon_svg('fire') ?> <?= e(t('sec_deals')) ?></h2>
        </header>
        <div class="p-grid">
            <?php foreach ($deals as $p) {
                require SSK_ROOT . '/views/partials/product-card.php';
            } ?>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- ═══════════ PAKET BUNDLING (Roadmap #39) ═══════════ -->
<?php if (!empty($bundles)): ?>
<section class="section" id="bundling">
    <div class="wrap">
        <header class="sec-head reveal">
            <h2><?= icon_svg('gift') ?> <?= e(t('bundle_home_title')) ?></h2>
            <p><?= e(t('bundle_home_sub')) ?></p>
        </header>
        <div class="p-grid">
            <?php foreach ($bundles as $b): $bImg = $b['image'] ? image_url((string)$b['image']) : '/assets/img/placeholder.webp'; ?>
            <article class="p-card bundle-card reveal tilt">
                <a class="p-media" href="<?= u('/bundling/' . $b['slug']) ?>">
                    <img src="<?= e($bImg) ?>" alt="<?= e(tf($b, 'title')) ?> — paket bundling SENTRA SAGARA KLIMA" loading="lazy" decoding="async" width="400" height="300">
                    <?php if (!empty($b['badge'])): ?><span class="p-badge b-hot"><?= e($b['badge']) ?></span><?php endif; ?>
                    <span class="p-brand"><?= icon_svg('gift') ?> <?= e(sprintf(t('bundle_n_items'), (int)$b['n_items'])) ?></span>
                </a>
                <div class="p-body">
                    <h3><a href="<?= u('/bundling/' . $b['slug']) ?>"><?= e(tf($b, 'title')) ?></a></h3>
                    <p class="p-short"><?= e(excerpt_of(tf($b, 'short'), 70)) ?></p>
                    <div class="p-actions">
                        <a class="btn btn-glow btn-sm" href="<?= u('/bundling/' . $b['slug']) ?>"><?= e(t('bundle_see')) ?></a>
                    </div>
                </div>
            </article>
            <?php endforeach; ?>
        </div>
        <div class="sec-more reveal"><a class="btn btn-outline" href="<?= u('/bundling') ?>"><?= e(t('bundle_view_all')) ?> →</a></div>
    </div>
</section>
<?php endif; ?>

<!-- ═══════════ MEREK ═══════════ -->
<section class="section alt" id="brands">
    <div class="wrap">
        <header class="sec-head reveal">
            <h2><?= e(t('sec_brands')) ?></h2>
            <p><?= e(t('sec_brands_sub')) ?></p>
        </header>
        <div class="logo-grid">
            <?php foreach ($brands as $b): ?>
            <a class="logo-card reveal tilt" href="<?= u('/merek/' . $b['slug']) ?>" title="<?= e($b['name']) ?>">
                <img src="<?= e(image_url($b['logo'])) ?>" alt="Logo <?= e($b['name']) ?>" loading="lazy" decoding="async" width="120" height="60">
                <span class="logo-name"><?= e($b['name']) ?></span>
            </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- ═══════════ WHY US ═══════════ -->
<section class="section" id="why">
    <div class="wrap">
        <header class="sec-head reveal">
            <h2><?= e(t('sec_why')) ?></h2>
        </header>
        <div class="why-grid">
            <?php for ($i = 1; $i <= 4; $i++): ?>
            <div class="why-card reveal tilt">
                <span class="why-icon"><?= icon_svg(['shield', 'wallet', 'truck', 'box'][$i - 1]) ?></span>
                <h3><?= e(t('why_' . $i . '_t')) ?></h3>
                <p><?= e(t('why_' . $i . '_d')) ?></p>
            </div>
            <?php endfor; ?>
        </div>
    </div>
</section>

<!-- ═══════════ ARTIKEL ═══════════ -->
<?php if ($articles): ?>
<section class="section alt" id="insight">
    <div class="wrap">
        <header class="sec-head reveal">
            <h2><?= e(t('sec_articles')) ?></h2>
            <p><?= e(t('sec_articles_sub')) ?></p>
        </header>
        <div class="art-grid">
            <?php foreach ($articles as $a): ?>
            <a class="art-card reveal tilt" href="<?= u('/artikel/' . $a['slug']) ?>">
                <div class="art-cover"><img src="<?= e(image_url($a['cover'])) ?>" alt="<?= e(tf($a, 'title')) ?>" loading="lazy" decoding="async" width="400" height="220"></div>
                <div class="art-body">
                    <span class="art-meta"><?= e(date('d M Y', is_numeric($a['published_at']) ? (int)$a['published_at'] : time())) ?> · <?= e(sprintf(t('read_time'), (int)$a['read_time'])) ?></span>
                    <h3><?= e(tf($a, 'title')) ?></h3>
                    <p><?= e(excerpt_of(tf($a, 'excerpt') ?: tf($a, 'content'), 90)) ?></p>
                    <span class="art-more"><?= e(t('read_more')) ?> →</span>
                </div>
            </a>
            <?php endforeach; ?>
        </div>
        <div class="sec-more reveal"><a class="btn btn-outline" href="<?= u('/artikel') ?>"><?= e(t('view_all')) ?> →</a></div>
    </div>
</section>
<?php endif; ?>

<!-- ═══════════ TESTIMONI ═══════════ -->
<?php if ($testis): ?>
<section class="section" id="testimoni">
    <div class="wrap">
        <header class="sec-head reveal">
            <h2><?= e(t('sec_testimonials')) ?></h2>
        </header>
        <div class="tst-grid">
            <?php foreach ($testis as $ts): ?>
            <figure class="tst-card reveal tilt">
                <div class="tst-stars"><?= str_repeat('★', (int)$ts['rating']) . str_repeat('☆', 5 - (int)$ts['rating']) ?></div>
                <blockquote>“<?= e(tf($ts, 'content')) ?>”</blockquote>
                <figcaption>
                    <?php if (!empty($ts['photo'])): ?><img class="tst-photo" src="<?= e(image_url((string)$ts['photo'])) ?>" alt="Foto <?= e($ts['name']) ?>" loading="lazy" decoding="async" width="44" height="44"><?php endif; ?>
                    <span><strong><?= e($ts['name']) ?></strong><span><?= e($ts['role']) ?></span></span>
                </figcaption>
            </figure>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- ═══════════ FAQ (+JSON-LD di layout) ═══════════ -->
<?php if ($faqs): ?>
<section class="section alt" id="faq">
    <div class="wrap narrow">
        <header class="sec-head reveal">
            <h2><?= e(t('sec_faq')) ?></h2>
        </header>
        <div class="faq-list">
            <?php foreach ($faqs as $i => $fq): ?>
            <details class="faq-item reveal" <?= $i === 0 ? 'open' : '' ?>>
                <summary><?= e(tf($fq, 'question')) ?><span class="faq-x">+</span></summary>
                <div class="faq-a"><p><?= e(tf($fq, 'answer')) ?></p></div>
            </details>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- ═══════════ CTA KONTAK ═══════════ -->
<section class="section" id="cta">
    <div class="wrap">
        <div class="cta-panel reveal">
            <div class="cta-copy">
                <h2><?= e(t('sec_contact')) ?></h2>
                <p><?= e(t('sec_contact_sub')) ?></p>
                <div class="cta-contacts">
                    <?php foreach (array_filter([
                        setting('wa_name_1') ? ['n' => setting('wa_name_1'), 'v' => setting('wa_number_1')] : null,
                        setting('wa_name_2') ? ['n' => setting('wa_name_2'), 'v' => setting('wa_number_2')] : null,
                        setting('wa_name_3') ? ['n' => setting('wa_name_3'), 'v' => setting('wa_number_3')] : null,
                    ]) as $wc): ?>
                    <a class="btn btn-glow" target="_blank" rel="noopener" href="<?= e(wa_link($wc['v'])) ?>">
                        <?= icon_svg('chat') ?> <?= e($wc['n']) ?> · <?= e($wc['v']) ?>
                    </a>
                    <?php endforeach; ?>
                </div>
            </div>
            <div class="cta-visual" aria-hidden="true">
                <img src="/assets/img/brand/lencana.webp" alt="" width="220" height="220" loading="lazy" class="emblem-float">
            </div>
        </div>
    </div>
</section>
