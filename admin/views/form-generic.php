<?php
/** Form generik trilingual: kategori, merek, artikel, halaman, faq, testimoni, redirect
 * Variabel: key, e (entity config), row, id
 */
$key = $key ?? '';
$row = $row ?? [];
$fcats = $fcats ?? [];
$v   = fn(string $f, string $d = '') => e((string)($row[$f] ?? $d));
$isTr = in_array($key, ['kategori', 'artikel', 'halaman', 'faq', 'testimoni'], true);
$isEditor = ($GLOBALS['__admin_role'] ?? '') === 'editor';
?>
<form method="post" action="<?= u('/admin/' . $key . '/simpan') ?>" enctype="multipart/form-data" class="a-form">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= (int)$id ?>">

    <?php if ($isEditor && in_array($key, ['artikel', 'halaman'], true)): ?>
    <div class="panel" style="border-color:#f59e0b">
        <p style="margin:0">📝 <strong>Mode Editor</strong> — perubahan Anda tersimpan sebagai <strong>Draft</strong>. Publish hanya oleh super admin.</p>
    </div>
    <?php endif; ?>

    <?php if ($isTr): ?>
    <div class="panel">
        <div class="tabs">
            <button class="tab on" type="button" data-tab="id"><?= e(t('a_tab_id')) ?></button>
            <button class="tab" type="button" data-tab="en"><?= e(t('a_tab_en')) ?></button>
            <button class="tab" type="button" data-tab="zh"><?= e(t('a_tab_zh')) ?></button>
        </div>
        <p class="muted tab-tip"><?= e(t('a_tab_tip')) ?></p>
        <?php
        /* label kolom per entity */
        $L = match ($key) {
            'kategori'  => ['name' => t('a_categories'), 'desc' => 'Deskripsi'],
            'artikel'   => ['name' => t('a_articles'), 'desc' => 'Konten (Markdown)'],
            'halaman'   => ['name' => t('a_pages'), 'desc' => 'Konten (Markdown)'],
            'faq'       => ['name' => 'Pertanyaan', 'desc' => 'Jawaban'],
            'testimoni' => ['name' => 'Testimoni', 'desc' => 'Isi'],
        };
        $fName = match ($key) {
            'faq' => 'question',
            default => $key === 'testimoni' ? 'content' : ($key === 'kategori' ? 'name' : 'title'),
        };
        $fDesc = $key === 'faq' ? 'answer' : ($key === 'testimoni' ? null : ($key === 'kategori' ? 'desc' : 'content'));
        foreach (['id', 'en', 'zh'] as $lg):
            $on = $lg === 'id' ? ' on' : ''; ?>
        <div class="tab-pane<?= $on ?>" data-pane="<?= $lg ?>">
            <?php if ($fDesc || $key === 'testimoni'): ?>
            <label><?= e($L['name']) ?> (<?= strtoupper($lg) ?>)<?= $lg === 'id' ? ' *' : '' ?>
                <?php if ($key === 'testimoni'): ?>
                <textarea name="content_<?= $lg ?>" rows="4"><?= $v('content_' . $lg) ?></textarea>
                <?php else: ?>
                <input type="text" name="<?= $fName ?>_<?= $lg ?>" value="<?= $v($fName . '_' . $lg) ?>"<?= $lg === 'id' ? ' required' : '' ?>>
                <?php endif; ?>
            </label>
            <?php endif; ?>
            <?php if ($fDesc): ?>
            <label><?= e($L['desc']) ?> (<?= strtoupper($lg) ?>)
                <?php if ($key === 'faq'): ?>
                <textarea name="answer_<?= $lg ?>" rows="4"><?= $v('answer_' . $lg) ?></textarea>
                <?php else: ?>
                <textarea name="<?= $fDesc ?>_<?= $lg ?>" rows="<?= $key === 'kategori' ? 3 : 12 ?>"><?= $v($fDesc . '_' . $lg) ?></textarea>
                <?php endif; ?>
            </label>
            <?php endif; ?>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <div class="form-grid">
        <?php if ($key === 'merek'): ?>
        <div class="panel">
            <h2>🏷️ Identitas Merek</h2>
            <label>Nama Merek *<input type="text" name="name" value="<?= $v('name') ?>" required></label>
            <label><?= e(t('a_slug')) ?>
                <span class="slug-row">
                    <input type="text" name="slug" id="fslug" value="<?= $v('slug') ?>">
                    <button type="button" class="btn-slug" data-slug-for="fslug" data-slug-src='input[name="name"]' title="Buat slug otomatis dari nama merek">⚡ Slug</button>
                </span>
            </label>
            <label>Negara Asal<input type="text" name="origin" value="<?= $v('origin') ?>" placeholder="Jerman / Jepang / USA"></label>
            <label>Logo (upload)<input type="file" name="logo_upload" accept="image/*"></label>
            <label>Logo (URL)<input type="text" name="logo" value="<?= $v('logo') ?>"></label>
        </div>
        <div class="panel">
            <h2>📝 Deskripsi</h2>
            <label>Deskripsi (ID)<textarea name="desc_id" rows="5"><?= $v('desc_id') ?></textarea></label>
            <label>Description (EN)<textarea name="desc_en" rows="5"><?= $v('desc_en') ?></textarea></label>
            <label>描述（中文）<textarea name="desc_zh" rows="5"><?= $v('desc_zh') ?></textarea></label>
        </div>
        <?php elseif ($key === 'redirect'): ?>
        <div class="panel">
            <h2>↪️ Redirect</h2>
            <label>Dari (path)<input type="text" name="from_path" value="<?= $v('from_path') ?>" placeholder="/produk-lama" required></label>
            <label>Ke (path / URL)<input type="text" name="to_path" value="<?= $v('to_path') ?>" placeholder="/produk-baru" required></label>
            <label>Tipe
                <select name="type">
                    <option value="301" <?= ($row['type'] ?? '') === '301' ? 'selected' : '' ?>>301 Permanen (SEO)</option>
                    <option value="302" <?= ($row['type'] ?? '') === '302' ? 'selected' : '' ?>>302 Sementara</option>
                </select>
            </label>
        </div>
        <?php elseif ($key === 'testimoni'): ?>
        <div class="panel">
            <h2>⭐ Identitas</h2>
            <label>Nama *<input type="text" name="name" value="<?= $v('name') ?>" required></label>
            <label>Peran / Usaha<input type="text" name="role" value="<?= $v('role') ?>" placeholder="Teknisi AC, Bogor"></label>
            <label>Rating
                <select name="rating">
                    <?php for ($i = 5; $i >= 1; $i--): ?>
                    <option value="<?= $i ?>" <?= (int)($row['rating'] ?? 5) === $i ? 'selected' : '' ?>><?= str_repeat('★', $i) ?></option>
                    <?php endfor; ?>
                </select>
            </label>
            <?php if (!empty($row['photo'])): ?>
            <div class="thumb-row"><img src="<?= e(image_url((string)$row['photo'])) ?>" alt="" style="height:56px;width:56px;border-radius:50%;object-fit:cover"></div>
            <?php endif; ?>
            <label>Foto pelanggan (opsional — Roadmap #59)<input type="file" name="photo_upload" accept="image/*"></label>
            <label class="check"><input type="checkbox" name="approved" <?= (int)($row['approved'] ?? 1) ? 'checked' : '' ?>> ✅ Disetujui (tampil di beranda + masuk aggregateRating)</label>
        </div>
        <?php else: ?>
        <div class="panel">
            <h2>⚙️ Opsi</h2>
            <?php if (in_array($key, ['kategori', 'artikel', 'halaman'], true)): ?>
            <label><?= e(t('a_slug')) ?>
                <span class="slug-row">
                    <input type="text" name="slug" id="fslug" value="<?= $v('slug') ?>">
                    <button type="button" class="btn-slug" data-slug-for="fslug"
                            data-slug-src='input[name="<?= $key === 'kategori' ? 'name_id' : 'title_id' ?>"]'
                            title="Buat slug otomatis dari judul (ID)">⚡ Slug</button>
                </span>
            </label>
            <?php endif; ?>
            <?php if ($key === 'faq' && $fcats): ?>
            <label>Kategori (opsional)
                <select name="category_id">
                    <option value="">🌐 Global — semua kategori</option>
                    <?php foreach ($fcats as $fc): ?>
                    <option value="<?= (int)$fc['id'] ?>" <?= (int)($row['category_id'] ?? 0) === (int)$fc['id'] ? 'selected' : '' ?>><?= e(tf($fc, 'name')) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <?php endif; ?>
            <?php if ($key === 'kategori'): ?>
            <label>Icon (emoji)<input type="text" name="icon" value="<?= $v('icon', '🧊') ?>"></label>
            <label>Urutan<input type="number" name="sort" value="<?= (int)($row['sort'] ?? 0) ?>"></label>
            <label>Gambar<input type="file" name="image_upload" accept="image/*"></label>
            <label>Template Judul SEO (opsional)<input type="text" name="title_pattern" value="<?= $v('title_pattern') ?>" placeholder="Jual {nama} Original — Distributor SENTRA SAGARA KLIMA Jakarta"></label>
            <p class="muted small">Placeholder: {nama} = nama kategori, {site} = nama situs. Kosongkan untuk judul bawaan. (Roadmap #29)</p>
            <?php endif; ?>
            <?php if ($key === 'artikel'): ?>
            <label>Kategori Artikel (Roadmap #53)<input type="text" name="cat" value="<?= $v('cat') ?>" placeholder="panduan / tips-trik / industri / berita"></label>
            <p class="muted small">Terfilter di halaman /artikel?cat=. Kosong = Umum.</p>
            <label>Penulis<input type="text" name="author" value="<?= $v('author') ?>"></label>
            <label>Tag — tambah satu per satu (v1.9.9)</label>
            <div class="tag-chips" data-name="tags" data-max="20"
                 data-suggestions='<?= e(json_encode(array_values($tagSuggest ?? []), JSON_UNESCAPED_UNICODE | JSON_HEX_APOS | JSON_HEX_QUOT)) ?>'>
                <input type="hidden" name="tags" value="<?= $v('tags') ?>">
                <div class="tc-row">
                    <span class="tc-chips"></span>
                    <input class="tc-input" type="text" autocomplete="off"
                           placeholder="Ketik tag lalu tekan Enter — mis. hemat listrik ↵">
                </div>
                <div class="tc-meta">
                    <span class="tc-count">0/20</span>
                    <span class="tc-hint">Enter/koma = tambah · × = hapus satu per satu</span>
                </div>
                <div class="tc-pop" aria-label="Tag populer — klik untuk menambah"></div>
                <div class="tc-dd" role="listbox" aria-label="Saran tag"></div>
            </div>
            <label>Cover (upload)<input type="file" name="cover_upload" accept="image/*"></label>
            <label>Cover (URL)<input type="text" name="cover" value="<?= $v('cover') ?>"></label>
            <label>Tanggal Publikasi / Jadwal (Roadmap #54)<input type="datetime-local" name="published_at" value="<?= e(date('Y-m-d\TH:i', art_ts($row['published_at'] ?? ''))) ?>"></label>
            <p class="muted small">Tanggal masa depan = artikel baru tampil di situs saat waktunya tiba.</p>
            <label>Menit Baca<input type="number" name="read_time" min="1" value="<?= (int)($row['read_time'] ?? 5) ?>"></label>
            <?php endif; ?>
            <?php if ($key === 'halaman'): ?>
            <label class="check"><input type="checkbox" name="in_nav" <?= (int)($row['in_nav'] ?? 0) ? 'checked' : '' ?>> Tampilkan di navigasi utama</label>
            <label>Urutan<input type="number" name="sort" value="<?= (int)($row['sort'] ?? 0) ?>"></label>
            <?php endif; ?>
            <?php if (in_array($key, ['artikel', 'halaman'], true)): ?>
            <label><?= e(t('a_meta_title')) ?><input type="text" name="meta_title" value="<?= $v('meta_title') ?>"></label>
            <label><?= e(t('a_meta_desc')) ?><textarea name="meta_description" rows="2"><?= $v('meta_description') ?></textarea></label>
            <label class="check"><input type="checkbox" name="published" <?= (int)($row['published'] ?? 1) ? 'checked' : '' ?><?= $isEditor ? ' disabled' : '' ?>> 🌐 Publish<?= $isEditor ? ' (editor = draft, publish oleh admin)' : '' ?></label>
            <?php if ($id): ?>
            <a class="btn btn-ghost btn-sm" href="<?= u('/admin/' . $key . '/riwayat/' . $id) ?>">🕓 Riwayat revisi (5 terakhir — Roadmap #56)</a>
            <?php endif; ?>
            <?php endif; ?>
        </div>
        <?php endif; ?>
    </div>

    <div class="form-actions">
        <button class="btn btn-glow btn-lg" type="submit">💾 <?= e(t('a_save')) ?></button>
        <a class="btn btn-ghost" href="<?= u('/admin/' . $key) ?>"><?= e(t('a_cancel')) ?></a>
    </div>
</form>
