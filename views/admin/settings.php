<?php // Admin: pengaturan toko
/** @var array $defs */ ?>
<div class="adm-head"><h1>⚙️ Pengaturan Toko</h1></div>
<form method="post" class="panel formgen">
  <?= csrf_field() ?>
  <h2>🏪 Identitas</h2>
  <div class="frow"><label class="flabel">Nama Situs</label><input type="text" name="site_name" value="<?= e(setting('site_name')) ?>"></div>
  <div class="frow"><label class="flabel">Tagline</label><input type="text" name="tagline" value="<?= e(setting('tagline')) ?>"></div>
  <div class="frow"><label class="flabel">Deskripsi Situs (SEO default)</label><textarea name="site_description" rows="3"><?= e(setting('site_description')) ?></textarea></div>

  <h2>📞 Kontak</h2>
  <div class="frow"><label class="flabel">Nomor WhatsApp <small class="dim">format 62xxx (tanpa + dan 0)</small></label><input type="text" name="wa_number" value="<?= e(setting('wa_number')) ?>" placeholder="6281234567890"></div>
  <div class="frow"><label class="flabel">Telepon</label><input type="text" name="phone" value="<?= e(setting('phone')) ?>"></div>
  <div class="frow"><label class="flabel">Email</label><input type="email" name="email" value="<?= e(setting('email')) ?>"></div>
  <div class="frow"><label class="flabel">Alamat</label><textarea name="address" rows="2"><?= e(setting('address')) ?></textarea></div>
  <div class="frow"><label class="flabel">Instagram</label><input type="text" name="instagram" value="<?= e(setting('instagram')) ?>"></div>
  <div class="frow"><label class="flabel">Facebook</label><input type="text" name="facebook" value="<?= e(setting('facebook')) ?>"></div>
  <div class="frow"><label class="flabel">TikTok</label><input type="text" name="tiktok" value="<?= e(setting('tiktok')) ?>"></div>
  <div class="frow"><label class="flabel">Link Tokopedia</label><input type="text" name="tokopedia" value="<?= e(setting('tokopedia')) ?>"></div>
  <div class="frow"><label class="flabel">Link Shopee</label><input type="text" name="shopee" value="<?= e(setting('shopee')) ?>"></div>

  <h2>🔍 SEO &amp; Analytics</h2>
  <div class="frow"><label class="flabel">Akhiran Judul SEO</label><input type="text" name="seo_title_suffix" value="<?= e(setting('seo_title_suffix')) ?>"></div>
  <div class="frow"><label class="flabel">Meta Default</label><textarea name="meta_default" rows="2"><?= e(setting('meta_default')) ?></textarea></div>
  <div class="frow"><label class="flabel">Gambar OG Default <small class="dim">path, mis. /assets/img/hero/hero-main.webp</small></label><input type="text" name="og_image" value="<?= e(setting('og_image')) ?>"></div>
  <div class="frow"><label class="flabel">Jam Operasional (Local SEO) <small class="dim">format: Mo-Fr 08:00-17:00; Sa 08:00-14:00</small></label><input type="text" name="business_hours" value="<?= e(setting('business_hours')) ?>" placeholder="Mo-Fr 08:00-17:00; Sa 08:00-14:00"></div>
  <div class="frow"><label class="flabel">Retur Barang (hari) <small class="dim">masuk schema produk Google (MerchantReturnDays)</small></label><input type="text" name="return_days" value="<?= e(setting('return_days')) ?>"></div>
  <div class="frow"><label class="flabel">Ongkos Kirim Flat (IDR) <small class="dim">0 = gratis — masuk schema shippingDetails produk</small></label><input type="text" name="shipping_flat" value="<?= e(setting('shipping_flat')) ?>"></div>
  <div class="frow"><label class="flabel">Snippet Analytics / Verifikasi <small class="dim">tempel tag GA4 atau meta verifikasi Search Console</small></label><textarea name="analytics_snippet" rows="3"><?= e(setting('analytics_snippet')) ?></textarea></div>

  <h2>🧾 Transaksi</h2>
  <div class="frow"><label class="flabel">Persen PPN (%)</label><input type="number" name="tax_percent" value="<?= e(setting('tax_percent')) ?>"></div>
  <div class="frow"><label class="flabel">Aktifkan PPN</label><label class="chip"><input type="checkbox" name="tax_enabled" value="1"<?= setting('tax_enabled') === '1' ? ' checked' : '' ?>> <span><?= setting('tax_enabled') === '1' ? 'Aktif' : 'Nonaktif' ?></span></label></div>
  <div class="frow"><label class="flabel">Catatan Ongkir</label><textarea name="shipping_note" rows="2"><?= e(setting('shipping_note')) ?></textarea></div>
  <div class="frow"><label class="flabel">Email Notifikasi Pesanan</label><input type="email" name="notify_email" value="<?= e(setting('notify_email')) ?>"></div>

  <h2>🔐 Keamanan &amp; Backup</h2>
  <div class="frow"><label class="flabel">2FA Email <small class="dim">kode 6 digit dikirim ke email admin tiap login (butuh fungsi mail() hosting)</small></label>
    <label class="chip"><input type="checkbox" name="2fa_enabled" value="1"<?= setting('2fa_enabled') === '1' ? ' checked' : '' ?>> <span><?= setting('2fa_enabled') === '1' ? 'Aktif — login dua langkah' : 'Nonaktif' ?></span></label></div>
  <div class="frow"><label class="flabel">Backup Token <small class="dim">untuk cron/backup.php via HTTP (?token=…) — kosongkan bila backup hanya via CLI</small></label>
    <input type="text" name="backup_token" value="<?= e(setting('backup_token')) ?>">
    <button class="btn btn-ghost btn-sm" type="button" onclick="this.previousElementSibling.value=Math.random().toString(36).slice(2)+Math.random().toString(36).slice(2)">🎲 Generate</button></div>

  <h2>📈 Marketing & Retargeting (Fase 8)</h2>
  <div class="frow"><label class="flabel">GA4 Measurement ID <small class="dim">format G-XXXXXXX — kosong = tag GA4 tak dimuat</small></label><input type="text" name="ga4_id" value="<?= e(setting('ga4_id')) ?>" placeholder="G-XXXXXXXXXX"></div>
  <div class="frow"><label class="flabel">Meta Pixel ID <small class="dim">untuk remarketing & konversi WhatsApp — kosong = pixel tak dimuat</small></label><input type="text" name="meta_pixel_id" value="<?= e(setting('meta_pixel_id')) ?>" placeholder="123456789012345"></div>

  <h2>🧠 AI God Mode (Fase 9)</h2>
  <div class="frow"><label class="flabel">Widget Asisten Sagara <small class="dim">1 = chatbot konsultasi tampil di storefront (step 83)</small></label><input type="text" name="sagara_enabled" value="<?= e(setting('sagara_enabled')) ?>" placeholder="1"></div>
  <div class="frow"><label class="flabel">AI Endpoint (opsional) <small class="dim">API kompatibel OpenAI — kosong = rule engine lokal pintar tanpa biaya</small></label><input type="text" name="ai_endpoint" value="<?= e(setting('ai_endpoint')) ?>" placeholder="https://api.openai.com/v1/chat/completions"></div>
  <div class="frow"><label class="flabel">AI API Key</label><input type="text" name="ai_key" value="<?= e(setting('ai_key')) ?>"></div>
  <div class="frow"><label class="flabel">AI Model</label><input type="text" name="ai_model" value="<?= e(setting('ai_model')) ?>" placeholder="gpt-4o-mini"></div>

  <h2>🤖 Otomasi (Fase 8)</h2>
  <div class="frow"><label class="flabel">WA Gateway URL <small class="dim">webhook POST kompatibel Fonnte/Wablas — kosong = notifikasi WA nonaktif</small></label><input type="text" name="wa_gateway_url" value="<?= e(setting('wa_gateway_url')) ?>" placeholder="https://api.fonnte.com/send"></div>
  <div class="frow"><label class="flabel">WA Gateway Token</label><input type="text" name="wa_gateway_token" value="<?= e(setting('wa_gateway_token')) ?>"></div>

  <h2>🛠️ Mode</h2>
  <div class="frow"><label class="flabel">Maintenance Mode</label><label class="chip"><input type="checkbox" name="maintenance" value="1"<?= setting('maintenance') === '1' ? ' checked' : '' ?>> <span><?= setting('maintenance') === '1' ? 'Aktif (toko tertutup sementara)' : 'Nonaktif' ?></span></label></div>

  <div class="form-actions"><button class="btn btn-primary" type="submit">💾 Simpan Pengaturan</button></div>
</form>
