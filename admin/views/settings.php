<?php
/** Pengaturan — grup identitas, kontak resmi Sentra Sagara Klima, SEO, statistik
 * Semua nilai disimpan ke tabel settings.
 */
$s = fn(string $k) => e(setting($k));
?>
<form method="post" action="<?= u('/admin/pengaturan') ?>" class="a-form">
    <?= csrf_field() ?>

    <div class="form-grid">
        <div class="panel">
            <h2>🏢 Identitas Situs</h2>
            <label>Nama Situs<input type="text" name="site_name" value="<?= $s('site_name') ?>"></label>
            <label>Tagline (ID)<input type="text" name="tagline_id" value="<?= $s('tagline_id') ?>"></label>
            <label>Tagline (EN)<input type="text" name="tagline_en" value="<?= $s('tagline_en') ?>"></label>
            <label>Tagline (中文)<input type="text" name="tagline_zh" value="<?= $s('tagline_zh') ?>"></label>
            <label>URL Situs<input type="url" name="site_url" value="<?= $s('site_url') ?>"></label>
            <label>Bahasa Default
                <select name="default_lang">
                    <?php foreach (['id' => 'Bahasa Indonesia', 'en' => 'English', 'zh' => '中文'] as $lg => $nm): ?>
                    <option value="<?= $lg ?>" <?= setting('default_lang') === $lg ? 'selected' : '' ?>><?= $nm ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>URL Subbahasa
                <select name="sublang_urls">
                    <option value="0" <?= setting('sublang_urls') !== '1' ? 'selected' : '' ?>>Tidak aktif — tetap ?lang=en</option>
                    <option value="1" <?= setting('sublang_urls') === '1' ? 'selected' : '' ?>>Aktif — /en/… /zh/… + hreflang mengikuti</option>
                </select>
            </label>
        </div>

        <div class="panel">
            <h2>📍 Kontak & Alamat (data resmi)</h2>
            <label>Nama Kantor / Toko<input type="text" name="office_name" value="<?= $s('office_name') ?>"></label>
            <label>Alamat Lengkap<textarea name="address" rows="2"><?= $s('address') ?></textarea></label>
            <label>Telepon<input type="text" name="phone" value="<?= $s('phone') ?>"></label>
            <label>Email<input type="email" name="email" value="<?= $s('email') ?>"></label>
            <label>Jam Operasional<input type="text" name="business_hours" value="<?= $s('business_hours') ?>" placeholder="Mo-Sa 08:00-17:00"></label>
            <label>Query Google Maps<input type="text" name="maps_query" value="<?= $s('maps_query') ?>"></label>
        </div>

        <div class="panel">
            <h2>💬 WhatsApp Team (2 kontak)</h2>
            <p class="muted">Muncul di tombol WA produk, CTA home, dan halaman kontak.</p>
            <label>Nama 1 + Nomor WA 1
                <div class="row2">
                    <input type="text" name="wa_name_1" value="<?= $s('wa_name_1') ?>">
                    <input type="text" name="wa_number_1" value="<?= $s('wa_number_1') ?>" placeholder="62...">
                </div>
            </label>
            <label>Nama 2 + Nomor WA 2
                <div class="row2">
                    <input type="text" name="wa_name_2" value="<?= $s('wa_name_2') ?>">
                    <input type="text" name="wa_number_2" value="<?= $s('wa_number_2') ?>" placeholder="62...">
                </div>
            </label>
            <label>Nomor WA Utama<input type="text" name="wa_number" value="<?= $s('wa_number') ?>" placeholder="6281316516524"></label>
            <label>Bank (utk Invoice PDF)<input type="text" name="bank_name" value="<?= $s('bank_name') ?>" placeholder="BCA / Mandiri…"></label>
            <label>No. Rekening<input type="text" name="bank_account" value="<?= $s('bank_account') ?>" placeholder="1234567890"></label>
            <label>Atas Nama Rekening<input type="text" name="bank_holder" value="<?= $s('bank_holder') ?>" placeholder="PT SENTRA INDOKLIMA"></label>
        </div>

        <div class="panel">
            <h2>🌐 Sosial & Marketplace</h2>
            <label>Instagram<input type="url" name="instagram" value="<?= $s('instagram') ?>"></label>
            <label>Facebook<input type="url" name="facebook" value="<?= $s('facebook') ?>"></label>
            <label>TikTok<input type="url" name="tiktok" value="<?= $s('tiktok') ?>"></label>
            <label>Price Range utk Schema (biarkan KOSONG — kebijakan tanpa harga)<input type="text" name="price_range" value="<?= $s('price_range') ?>" placeholder="$$ — hanya bila kebijakan berubah"></label>
            <label>Telegram Bot Token (notifikasi otomatis — kosong = nonaktif)<input type="text" name="tg_bot_token" value="<?= $s('tg_bot_token') ?>" placeholder="123456:ABC-DEF..."></label>
            <label>Telegram Chat ID<input type="text" name="tg_chat_id" value="<?= $s('tg_chat_id') ?>" placeholder="-100123456789"></label>
            <label class="check"><input type="checkbox" name="tg_notify_messages" <?= setting('tg_notify_messages') === '0' ? '' : 'checked' ?>> 🔔 Notifikasi pesan kontak baru ke Telegram (Roadmap #93 — default aktif saat token terisi)</label>
            <label>Tokopedia<input type="url" name="tokopedia" value="<?= $s('tokopedia') ?>"></label>
            <label>Shopee<input type="url" name="shopee" value="<?= $s('shopee') ?>"></label>
            <label>Kunci API publik (Roadmap #89 — kosong = API terbuka)<input type="text" name="api_key" value="<?= $s('api_key') ?>" placeholder="mis. kn_live_9f2c..."></label>
            <p class="muted small">Bila diisi, semua endpoint /api/v1/* wajib mengirim header <code>X-API-Key</code> (atau <code>?key=</code>). Rate limit tetap 60 req/menit/IP.</p>
        </div>

        <div class="panel">
            <h2>📈 SEO & Analytics</h2>
            <label>SEO Suffix (di akhir title)<input type="text" name="seo_suffix" value="<?= $s('seo_suffix') ?>"></label>
            <label>Meta Default (ID)<textarea name="meta_default_id" rows="2"><?= $s('meta_default_id') ?></textarea></label>
            <label>Meta Default (EN)<textarea name="meta_default_en" rows="2"><?= $s('meta_default_en') ?></textarea></label>
            <label>Meta Default (中文)<textarea name="meta_default_zh" rows="2"><?= $s('meta_default_zh') ?></textarea></label>
            <label>OG Image<input type="text" name="og_image" value="<?= $s('og_image') ?>"></label>
            <label>GA4 ID (G-XXXXXXX)<input type="text" name="ga4_id" value="<?= $s('ga4_id') ?>"></label>
            <label>Meta Pixel ID<input type="text" name="meta_pixel_id" value="<?= $s('meta_pixel_id') ?>"></label>
            <p class="muted small">GA4 aktif otomatis saat ID diisi: event <code>view_item</code>, <code>view_item_list</code>, <code>contact_click</code>, <code>search</code>, <code>generate_lead</code> dikirim tanpa data harga (Roadmap #62).</p>
        </div>

        <div class="panel">
            <h2>🤖 Asisten AI Sagara (v3.0.0)</h2>
            <label class="check"><input type="checkbox" name="sagara_enabled" value="1" <?= setting('sagara_enabled') === '1' ? 'checked' : '' ?>> Widget chat asisten Sagara tampil di storefront + blok "Rekomendasi Untukmu" di beranda (step 83/84)</label>
            <label>AI Endpoint (opsional)<input type="text" name="ai_endpoint" value="<?= $s('ai_endpoint') ?>" placeholder="https://api.openai.com/v1/chat/completions"></label>
            <label>AI API Key<input type="text" name="ai_key" value="<?= $s('ai_key') ?>" placeholder="kosong = rule engine lokal pintar, nol biaya"></label>
            <label>AI Model<input type="text" name="ai_model" value="<?= $s('ai_model') ?>" placeholder="gpt-4o-mini"></label>
            <p class="muted small">Tanpa endpoint: Sagara menjawab dari katalog (kalkulator m²→PK, pencarian produk, info garansi/kirim) 100% lokal. Dengan endpoint kompatibel OpenAI: jawaban LLM, fallback otomatis ke rule engine bila gagal.</p>
        </div>

        <div class="panel">
            <h2>📊 Statistik Resmi (muncul di hero + JSON-LD)</h2>
            <div class="row2">
                <label>Berdiri Tahun<input type="text" name="stat_year" value="<?= $s('stat_year') ?>"></label>
                <label>Proyek Selesai<input type="text" name="stat_projects" value="<?= $s('stat_projects') ?>"></label>
            </div>
            <div class="row2">
                <label>Provinsi<input type="text" name="stat_provinces" value="<?= $s('stat_provinces') ?>"></label>
                <label>Produk<input type="text" name="stat_products" value="<?= $s('stat_products') ?>"></label>
            </div>
        </div>
    </div>

    <div class="form-grid">
        <div class="panel">
            <h2>🚚 Catatan Pengiriman</h2>
            <label>ID<textarea name="shipping_note_id" rows="2"><?= $s('shipping_note_id') ?></textarea></label>
            <label>EN<textarea name="shipping_note_en" rows="2"><?= $s('shipping_note_en') ?></textarea></label>
            <label>中文<textarea name="shipping_note_zh" rows="2"><?= $s('shipping_note_zh') ?></textarea></label>
        </div>
        <div class="panel">
            <h2>🔒 Mode Situs</h2>
            <label class="check"><input type="checkbox" name="maintenance" value="1" <?= setting('maintenance') === '1' ? 'checked' : '' ?>> Maintenance mode (publik melihat halaman maintenance, admin tetap bisa masuk)</label>
            <label class="check"><input type="checkbox" name="heat_enabled" value="1" <?= setting('heat_enabled') === '1' ? 'checked' : '' ?>> Heatmap-lite (Roadmap #67 — rekam scroll depth & zona klik tanpa IP/cookie; laporan di menu 🔥 Heatmap)</label>
            <label class="check"><input type="checkbox" name="visits_enabled" value="1" <?= setting('visits_enabled') === '1' ? 'checked' : '' ?>> Sistem Pengunjung (v1.17.0 — rekam kunjungan first-party tanpa IP &amp; identitas; laporan di menu 👥 Pengunjung)</label>
            <label class="check"><input type="checkbox" name="visits_live_badge" value="1" <?= setting('visits_live_badge') === '1' ? 'checked' : '' ?>> Badge live di footer situs: 🔴 orang online · 👥 pengunjung hari ini</label>
            <p class="muted small">Lingkungan <code>staging</code> diatur dari <code>config.php</code> → <code>app_env</code> (Roadmap #72) — seluruh halaman otomatis <code>noindex</code> saat staging.</p>
        </div>
    </div>

    <div class="form-actions">
        <button class="btn btn-glow btn-lg" type="submit">💾 <?= e(t('a_save')) ?></button>
    </div>
</form>
