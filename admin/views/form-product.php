<?php
/** Form produk — tab trilingual + SEO + spesifikasi */
$specsJson = json_decode((string)($row['specs'] ?? ''), true) ?: [];
$specsText = implode("\n", array_map(fn($k, $v) => "{$k} = {$v}", array_keys($specsJson), $specsJson));
$featuresText = fn(string $suffix) => implode("\n", json_decode((string)($row['features_' . $suffix] ?? ''), true) ?: []);
$imagesText = implode("\n", json_decode((string)($row['images'] ?? ''), true) ?: []);
$compText = implode("\n", json_decode((string)($row['compatible'] ?? ''), true) ?: []);
?>
<form method="post" action="<?= u('/admin/produk/simpan') ?>" enctype="multipart/form-data" class="a-form"
      data-draft-scope="<?= $id ? 'id-' . (int)$id : 'new' ?>"
      data-row-updated="<?= e((string)($row['updated_at'] ?? '')) ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= (int)$id ?>">

    <div class="panel">
        <div class="tabs" id="langTabs">
            <button class="tab on" type="button" data-tab="id"><?= e(t('a_tab_id')) ?></button>
            <button class="tab" type="button" data-tab="en"><?= e(t('a_tab_en')) ?></button>
            <button class="tab" type="button" data-tab="zh"><?= e(t('a_tab_zh')) ?></button>
        </div>
        <p class="muted tab-tip"><?= e(t('a_tab_tip')) ?></p>

        <div class="tab-pane on" data-pane="id">
            <label><?= e(t('a_products')) ?> (ID) *<input type="text" name="name_id" id="fnameId" data-slug-auto="fslug" value="<?= e($row['name_id'] ?? '') ?>" required></label>
            <label>Ringkasan (ID)<textarea name="short_id" rows="2"><?= e($row['short_id'] ?? '') ?></textarea></label>
            <label>Deskripsi (ID)<textarea name="desc_id" rows="5"><?= e($row['desc_id'] ?? '') ?></textarea></label>
            <label><?= e(t('a_features')) ?> (ID)<textarea name="features_id" rows="4" placeholder="Garansi resmi distributor&#10;Harga grosir untuk teknisi"><?= e($featuresText('id')) ?></textarea></label>
        </div>
        <div class="tab-pane" data-pane="en">
            <label>Name (EN)<input type="text" name="name_en" value="<?= e($row['name_en'] ?? '') ?>"></label>
            <label>Summary (EN)<textarea name="short_en" rows="2"><?= e($row['short_en'] ?? '') ?></textarea></label>
            <label>Description (EN)<textarea name="desc_en" rows="5"><?= e($row['desc_en'] ?? '') ?></textarea></label>
            <label>Highlights (EN)<textarea name="features_en" rows="4"><?= e($featuresText('en')) ?></textarea></label>
        </div>
        <div class="tab-pane" data-pane="zh">
            <label>名称（中文）<input type="text" name="name_zh" value="<?= e($row['name_zh'] ?? '') ?>"></label>
            <label>摘要（中文）<textarea name="short_zh" rows="2"><?= e($row['short_zh'] ?? '') ?></textarea></label>
            <label>描述（中文）<textarea name="desc_zh" rows="5"><?= e($row['desc_zh'] ?? '') ?></textarea></label>
            <label>亮点（中文）<textarea name="features_zh" rows="4"><?= e($featuresText('zh')) ?></textarea></label>
        </div>
    </div>

    <div class="form-grid">
        <div class="panel">
            <h2>💰 Harga & Stok</h2>
            <label><?= e(t('a_price')) ?> *<input type="text" name="price" value="<?= e((string)($row['price'] ?? '0')) ?>" required></label>
            <label><?= e(t('a_compare_at')) ?><input type="text" name="compare_at" value="<?= e((string)($row['compare_at'] ?? '')) ?>"></label>
            <label><?= e(t('a_stock')) ?><input type="number" name="stock" value="<?= e((string)($row['stock'] ?? '')) ?>"></label>
            <?php /* Stok per gudang (Roadmap #95) — input qty per lokasi */ if (!empty($branches)): ?>
            <div style="margin:4px 0 2px;font-size:12px;opacity:.75">🏬 <?= e(t('stock_branch')) ?>:</div>
            <?php foreach ($branches as $br): ?>
            <div class="row2">
                <label><?= e($br['name']) ?> <small style="opacity:.6"><?= e($br['code']) ?><?= (int)$br['active'] === 0 ? ' (nonaktif)' : '' ?></small>
                    <input type="number" min="0" name="branch_qty[<?= (int)$br['id'] ?>]" value="<?= e((string)($stockOf[(int)$br['id']]['qty'] ?? '')) ?>" placeholder="—">
                </label>
            </div>
            <?php endforeach; ?>
            <p class="muted small"><?= e(t('stock_branch_hint')) ?></p>
            <?php endif; ?>
            <label><?= e(t('availability')) ?>
                <select name="availability">
                    <?php $avNow = (string)($row['availability'] ?? 'ready') ?: 'ready'; ?>
                    <option value="ready" <?= $avNow === 'ready' ? 'selected' : '' ?>><?= e(t('avail_ready')) ?></option>
                    <option value="preorder" <?= $avNow === 'preorder' ? 'selected' : '' ?>><?= e(t('avail_preorder')) ?></option>
                    <option value="habis" <?= $avNow === 'habis' ? 'selected' : '' ?>><?= e(t('avail_out')) ?></option>
                </select></label>
            <div class="row2">
                <label>Unit<input type="text" name="unit" value="<?= e((string)($row['unit'] ?? 'unit')) ?>"></label>
                <label>Min. Order<input type="number" name="min_order" min="1" value="<?= (int)($row['min_order'] ?? 1) ?>"></label>
            </div>
        </div>
        <div class="panel">
            <h2>🗂️ Klasifikasi</h2>
            <label>SKU<input type="text" name="sku" value="<?= e((string)($row['sku'] ?? '')) ?>"></label>
            <label><?= e(t('a_slug')) ?>
                <span class="slug-row">
                    <input type="text" name="slug" id="fslug" value="<?= e((string)($row['slug'] ?? '')) ?>">
                    <button type="button" class="btn-slug" data-slug-for="fslug" data-slug-src="#fnameId" title="Buat slug otomatis dari nama produk">⚡ Slug</button>
                </span>
            </label>
            <label><?= e(t('a_brands')) ?>
                <select name="brand_id">
                    <option value="">—</option>
                    <?php foreach ($brands as $b): ?>
                    <option value="<?= (int)$b['id'] ?>" <?= (int)($row['brand_id'] ?? 0) === (int)$b['id'] ? 'selected' : '' ?>><?= e($b['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label><?= e(t('a_categories')) ?>
                <select name="category_id">
                    <option value="">—</option>
                    <?php foreach ($cats as $c): ?>
                    <option value="<?= (int)$c['id'] ?>" <?= (int)($row['category_id'] ?? 0) === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['name_id']) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>Tag bebas — tambah satu per satu (Roadmap #38 + v1.9.9)</label>
            <div class="tag-chips" data-name="tags" data-max="20"
                 data-suggestions='<?= e(json_encode(array_values($tagSuggest ?? []), JSON_UNESCAPED_UNICODE | JSON_HEX_APOS | JSON_HEX_QUOT)) ?>'>
                <input type="hidden" name="tags" value="<?= e($tagsText ?? '') ?>">
                <div class="tc-row">
                    <span class="tc-chips"></span>
                    <input class="tc-input" type="text" autocomplete="off"
                           placeholder="Ketik tag lalu tekan Enter — mis. inverter ↵">
                </div>
                <div class="tc-meta">
                    <span class="tc-count">0/20</span>
                    <span class="tc-hint">Enter/koma = tambah · Backspace = hapus terakhir · × = hapus satu per satu</span>
                </div>
                <div class="tc-pop" aria-label="Tag populer — klik untuk menambah"></div>
                <div class="tc-dd" role="listbox" aria-label="Saran tag"></div>
            </div>
            <p class="muted small">Tag muncul di detail produk &amp; halaman kluster <code>/tag/{slug}</code> yang ikut sitemap. Maks 20 tag.</p>
        </div>
        <div class="panel">
            <h2>📌 Badge & Status</h2>
            <label>Badge<input type="text" name="badge" value="<?= e((string)($row['badge'] ?? '')) ?>" placeholder="TERLARIS / PROMO"></label>
            <label><?= e(t('warranty')) ?><input type="text" name="warranty" value="<?= e((string)($row['warranty'] ?? '')) ?>"></label>
            <label>URL Video (opsional)<input type="url" name="video_url" value="<?= e((string)($row['video_url'] ?? '')) ?>" placeholder="https://www.youtube.com/watch?v=..."></label>
            <?php $pAt = trim((string)($row['published_at'] ?? '')); ?>
            <label>🕒 Jadwal publikasi (opsional — Roadmap #54)<input type="datetime-local" name="published_at" value="<?= $pAt !== '' ? e(date('Y-m-d\TH:i', strtotime($pAt) ?: time())) : '' ?>"></label>
            <p class="muted small">Kosong = langsung tampil. Tanggal masa depan = produk baru muncul di katalog saat waktunya tiba (sitemap &amp; API ikut menunggu).</p>
            <div class="check-row">
                <?php $isEditor = ($GLOBALS['__admin_role'] ?? '') === 'editor'; ?>
                <label class="check"><input type="checkbox" name="published" <?= (int)($row['published'] ?? 1) ? 'checked' : '' ?><?= $isEditor ? ' disabled' : '' ?>> <?= e(t('a_published')) ?><?= $isEditor ? ' (editor = draft)' : '' ?></label>
                <label class="check"><input type="checkbox" name="featured" <?= (int)($row['featured'] ?? 0) ? 'checked' : '' ?>> <?= e(t('a_featured')) ?></label>
                <label class="check"><input type="checkbox" name="is_new" <?= (int)($row['is_new'] ?? 0) ? 'checked' : '' ?>> <?= e(t('new_label')) ?></label>
            </div>
            <?php if (!$isEditor): ?>
            <p class="muted small">💡 Tombol <b>🚀 Publish Sekarang</b> di bawah form menyimpan sekaligus menerbitkan langsung — jadwal publikasi diganti waktu sekarang.</p>
            <?php endif; ?>
        </div>
    </div>

    <div class="form-grid">
        <div class="panel">
            <h2>🔧 <?= e(t('spec')) ?></h2>
            <label><?= e(t('a_specs')) ?><textarea name="specs" rows="8" placeholder="Kapasitas = 1 PK (9.500 BTU/h)&#10;Refrigerant = R32"><?= e($specsText) ?></textarea></label>
            <label>Kompatibel Dengan (satu per baris)<textarea name="compatible" rows="4"><?= e($compText) ?></textarea></label>
        </div>
        <div class="panel">
            <h2>🖼️ <?= e(t('a_images')) ?> <span class="media-badge-hint">galeri 1–7 · slot 1 = gambar utama</span></h2>
            <div class="media-mgr" id="mediaMgr">
                <div class="media-grid" id="mediaGrid" aria-label="Galeri gambar produk — tarik untuk mengatur urutan"></div>

                <div class="media-drop" id="mediaDrop" tabindex="0" role="button" aria-label="Upload gambar">
                    <input type="file" name="image_upload[]" id="imgUpload" accept="image/jpeg,image/png,image/webp,image/gif" multiple hidden>
                    <span class="md-ico">📤</span>
                    <span class="md-txt"><b>Klik untuk pilih file</b> atau seret &amp; letakkan gambar ke sini<br>
                    <small>JPG · PNG · WebP · GIF — maks 5 MB/file, total galeri 7 gambar</small></span>
                </div>

                <div class="media-urlrow">
                    <input type="url" id="mediaUrl" placeholder="Tempel URL gambar — https://… atau /assets/img/…" inputmode="url">
                    <button type="button" class="btn btn-ghost btn-sm" id="mediaAddUrl">+ Tambah</button>
                    <button type="button" class="btn btn-outline btn-sm" id="mediaPickBtn">🖼️ Pilih dari Media</button>
                </div>

                <div class="media-meta">
                    <span class="img-count" id="imgCount"></span>
                    <span class="media-hint">🧲 Tarik thumbnail untuk mengatur urutan · slot 1 otomatis jadi <b>gambar utama</b> (cover) di katalog &amp; OG share</span>
                </div>
                <div id="imgUploadInfo" class="img-upload-info"></div>
                <textarea name="images" id="imgUrls" hidden><?= e($imagesText) ?></textarea>

                <?php /* 🖼️ Media Picker (v1.19.0 KUCIAK EMAS) — pilih gambar dari Media Library */ ?>
                <div class="pick-modal" id="mediaPickModal" hidden>
                    <div class="pick-box" role="dialog" aria-label="Pilih dari Media">
                        <div class="pick-head">
                            <b>🖼️ Pilih dari Media</b>
                            <button type="button" class="btn btn-ghost btn-sm" id="mediaPickClose">✕ Tutup</button>
                        </div>
                        <input type="search" id="mediaPickQ" class="pick-q" placeholder="Cari gambar di Media Library…" autocomplete="off">
                        <div class="pick-grid" id="mediaPickGrid"></div>
                        <div style="text-align:center;padding:6px 12px 12px">
                            <button type="button" class="btn btn-ghost btn-sm" id="mediaPickMore" hidden>Muat lagi</button>
                            <span class="muted small" id="mediaPickEmpty" hidden>Belum ada hasil — upload di menu 🖼️ Media atau klik 🔄 Sinkron dari Produk.</span>
                        </div>
                    </div>
                </div>
            </div>
            <script>
            /* Galeri 1–7 WordPress-style (v1.11.0 ELANG JAWA):
               thumbnail visual + drag-reorder + slot-1 cover + upload preview
               + URL quick-add + paste. Sinkron ke textarea hidden `images`;
               file yang belum di-upload dikirim sebagai token {{upload:N}} dan
               server menyisipkannya sesuai urutan tampil di sini. */
            (function () {
                var MAX = 7, MAXSZ = 5 * 1024 * 1024;
                var grid = document.getElementById('mediaGrid');
                var drop = document.getElementById('mediaDrop');
                var pick = document.getElementById('imgUpload');
                var urlIn = document.getElementById('mediaUrl');
                var urlBtn = document.getElementById('mediaAddUrl');
                var urls = document.getElementById('imgUrls');
                var count = document.getElementById('imgCount');
                var info = document.getElementById('imgUploadInfo');
                var mgr = document.getElementById('mediaMgr');
                /* Gambar tersimpan: string URL. File baru: {pending:N, preview:dataURL, file:File} */
                var items = [];
                (urls.value.split('\n').map(function (s) { return s.trim(); }).filter(Boolean)).forEach(function (u) {
                    items.push(u);
                });

                function render() {
                    grid.innerHTML = '';
                    items.forEach(function (it, i) {
                        var src = typeof it === 'string' ? it : it.preview;
                        var d = document.createElement('div');
                        d.className = 'media-thumb' + (i === 0 ? ' is-cover' : '');
                        d.draggable = true;
                        d.dataset.idx = i;
                        d.innerHTML =
                            '<img src="' + src.replace(/"/g, '&quot;') + '" alt="">' +
                            (i === 0 ? '<span class="mt-cover">★ UTAMA</span>' : '<span class="mt-no">' + (i + 1) + '</span>') +
                            '<span class="mt-del" title="Hapus gambar ini" data-del="' + i + '">&times;</span>' +
                            '<span class="mt-move"><button type="button" data-mv="-1" title="Geser ke kiri">◀</button><button type="button" data-mv="1" title="Geser ke kanan">▶</button></span>';
                        grid.appendChild(d);
                    });
                    var n = items.length;
                    count.textContent = n + '/' + MAX + ' gambar' + (n === 0 ? ' — tambahkan minimal 1 gambar' : (n === MAX ? ' — galeri penuh' : ''));
                    count.classList.toggle('full', n >= MAX);
                    var pIdx = 0;
                    urls.value = items.map(function (it) { return typeof it === 'string' ? it : '{{upload:' + (pIdx++) + '}}'; }).join('\n');
                }

                function addUrl() {
                    var u = (urlIn.value || '').trim();
                    if (!u) { return; }
                    if (items.length >= MAX) { warn('Galeri penuh — maksimal ' + MAX + ' gambar.'); return; }
                    items.push(u);
                    urlIn.value = '';
                    render();
                }
                urlBtn.addEventListener('click', addUrl);
                urlIn.addEventListener('keydown', function (ev) { if (ev.key === 'Enter') { ev.preventDefault(); addUrl(); } });

                function addFiles(list) {
                    var files = Array.prototype.slice.call(list || []);
                    if (!files.length) { return; }
                    var rejected = [];
                    files.forEach(function (f) {
                        if (items.length >= MAX) { rejected.push(f.name + ' (penuh)'); return; }
                        if (!/^image\//.test(f.type)) { rejected.push(f.name + ' (bukan gambar)'); return; }
                        if (f.size > MAXSZ) { rejected.push(f.name + ' (>5 MB)'); return; }
                        var rd = new FileReader();
                        rd.onload = (function (file) { return function (ev) {
                            items.push({ preview: ev.target.result, file: file });
                            render();
                        }; })(f);
                        rd.readAsDataURL(f);
                    });
                    if (rejected.length) { warn('Dilewati: ' + rejected.join(', ')); }
                    else { info.textContent = ''; info.classList.remove('warn'); }
                }
                function warn(msg) { info.textContent = '⚠️ ' + msg; info.classList.add('warn'); }

                pick.addEventListener('change', function () { addFiles(pick.files); pick.value = ''; });
                drop.addEventListener('click', function () { pick.click(); });
                ['dragenter', 'dragover'].forEach(function (evn) {
                    drop.addEventListener(evn, function (ev) { ev.preventDefault(); drop.classList.add('over'); });
                });
                ['dragleave', 'drop'].forEach(function (evn) {
                    drop.addEventListener(evn, function (ev) { ev.preventDefault(); drop.classList.remove('over'); });
                });
                drop.addEventListener('drop', function (ev) { addFiles(ev.dataTransfer.files); });
                /* Paste URL langsung ke manager */
                mgr.addEventListener('paste', function (ev) {
                    var t = (ev.clipboardData || window.clipboardData).getData('text') || '';
                    if (t && (/^https?:\/\//i.test(t.trim()) || t.trim().charAt(0) === '/')) {
                        ev.preventDefault(); urlIn.value = t.trim(); addUrl();
                    }
                });

                /* Hapus + geser (mobile-friendly) */
                grid.addEventListener('click', function (ev) {
                    var del = ev.target.closest('[data-del]');
                    if (del) { items.splice(parseInt(del.dataset.del, 10), 1); render(); return; }
                    var mv = ev.target.closest('[data-mv]');
                    if (mv) {
                        var i = parseInt(mv.closest('.media-thumb').dataset.idx, 10);
                        var j = i + parseInt(mv.dataset.mv, 10);
                        if (j >= 0 && j < items.length) {
                            var t = items[i]; items[i] = items[j]; items[j] = t; render();
                        }
                    }
                });

                /* Drag & drop reorder antar thumbnail */
                var dragIdx = -1;
                grid.addEventListener('dragstart', function (ev) {
                    var th = ev.target.closest('.media-thumb');
                    if (!th) { return; }
                    dragIdx = parseInt(th.dataset.idx, 10);
                    th.classList.add('dragging');
                    try { ev.dataTransfer.setData('text/plain', String(dragIdx)); } catch (e) {}
                    ev.dataTransfer.effectAllowed = 'move';
                });
                grid.addEventListener('dragend', function () {
                    grid.querySelectorAll('.dragging').forEach(function (el) { el.classList.remove('dragging'); });
                    grid.querySelectorAll('.drop-before').forEach(function (el) { el.classList.remove('drop-before'); });
                    dragIdx = -1;
                });
                grid.addEventListener('dragover', function (ev) {
                    if (dragIdx < 0) { return; }
                    ev.preventDefault();
                    grid.querySelectorAll('.drop-before').forEach(function (el) { el.classList.remove('drop-before'); });
                    var th = ev.target.closest('.media-thumb');
                    if (th && parseInt(th.dataset.idx, 10) !== dragIdx) { th.classList.add('drop-before'); }
                });
                grid.addEventListener('drop', function (ev) {
                    if (dragIdx < 0) { return; }
                    ev.preventDefault();
                    var th = ev.target.closest('.media-thumb');
                    if (!th) { return; }
                    var to = parseInt(th.dataset.idx, 10);
                    if (to === dragIdx) { return; }
                    var moved = items.splice(dragIdx, 1)[0];
                    items.splice(to, 0, moved);
                    render();
                });

                /* v1.13.0 KEPODANG JAWA — pintu untuk autosave draf:
                   autosave membaca/menata ulang galeri lewat API ini. */
                window.__mediaMgr = {
                    getItems: function () { return items; },
                    setItems: function (arr) { items = arr.slice(); render(); }
                };
                /* CRITICAL FIX (v1.13.0): sinkronkan file yang menunggu upload
                   ke input file SAAT submit. Dulu input dikosongkan setelah
                   pratinjau dibuat -> token {{upload:N}} dikirim tanpa file ->
                   server diam-diam membuangnya -> gambar hilang meski form
                   terlihat normal. Kini urutan file di input = urutan token. */
                var formEl = mgr.closest('form');
                if (formEl && window.DataTransfer) {
                    formEl.addEventListener('submit', function () {
                        var pending = 0;
                        try {
                            var dt = new DataTransfer();
                            items.forEach(function (it) {
                                if (typeof it !== 'string' && it.file) { dt.items.add(it.file); pending++; }
                            });
                            pick.files = dt.files;
                        } catch (e) { /* browser tanpa DataTransfer: input dibiarkan */
                            items.forEach(function (it) { if (typeof it !== 'string' && it.file) { pending++; } });
                        }
                        /* v1.23.0 — umpan balik upload jujur: bila ada file yang
                           diunggah bersama form, tampilkan overlay (gambar berarti
                           proses sedang berjalan di belakang layar — GD encode WebP
                           + thumbnail per file). Tanpa overlay, submit terasa
                           "instan palsu" dan pengguna mengira upload tidak jalan. */
                        if (pending > 0 && !document.getElementById('kUploadOverlay')) {
                            var ov = document.createElement('div');
                            ov.id = 'kUploadOverlay';
                            ov.style.cssText = 'position:fixed;inset:0;background:rgba(8,12,24,.74);z-index:9999;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:14px;color:#fff;font:600 15px/1.5 system-ui,sans-serif;text-align:center;padding:20px';
                            ov.innerHTML = '<div style="width:min(320px,80vw);height:8px;border-radius:99px;background:rgba(255,255,255,.25);overflow:hidden">'
                                + '<div style="height:100%;width:38%;background:linear-gradient(90deg,#3b82f6,#22d3ee);border-radius:99px;animation:kUpSlide 1.1s ease-in-out infinite alternate"></div></div>'
                                + '<div>⏳ Mengunggah ' + pending + ' gambar & menyimpan produk…<br><small style="opacity:.8">mohon tunggu — jangan tutup atau refresh halaman ini</small></div>';
                            var stl = document.createElement('style');
                            stl.textContent = '@keyframes kUpSlide{from{margin-left:-38%}to{margin-left:100%}}';
                            document.head.appendChild(stl);
                            document.body.appendChild(ov);
                        }
                    });
                }

                render();
            })();
            </script>
        </div>

    <script>
    /* Media Picker (v1.19.0 KUCIAK EMAS) — pilih gambar dari Media Library:
       modal + pencarian + paging, klik → masuk galeri (terhubung ke
       window.__mediaMgr, ikut drag-reorder & sinkron textarea). */
    (function () {
        var btn = document.getElementById('mediaPickBtn');
        var modal = document.getElementById('mediaPickModal');
        if (!btn || !modal || !window.__mediaMgr) { return; }
        var grid = document.getElementById('mediaPickGrid');
        var qIn = document.getElementById('mediaPickQ');
        var moreBtn = document.getElementById('mediaPickMore');
        var emptyEl = document.getElementById('mediaPickEmpty');
        var page = 1, timer = null;
        function esc(s) {
            return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
                return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
            });
        }
        function close() { modal.hidden = true; }
        function load(reset) {
            if (reset) { page = 1; grid.innerHTML = ''; emptyEl.textContent = 'Memuat…'; emptyEl.hidden = false; }
            var url = <?= json_encode(u('/admin/media/pilih')) ?> + '?p=' + page + '&q=' + encodeURIComponent(qIn.value.trim());
            fetch(url, { headers: { 'Accept': 'application/json' } })
                .then(function (r) { return r.json(); })
                .then(function (d) {
                    if (reset) { grid.innerHTML = ''; }
                    emptyEl.hidden = d.items.length > 0;
                    if (reset && !d.items.length) { emptyEl.textContent = 'Media Library kosong — upload di menu 🖼️ Media atau klik 🔄 Sinkron dari Produk.'; }
                    d.items.forEach(function (it) {
                        var f = document.createElement('button');
                        f.type = 'button';
                        f.className = 'pick-item';
                        f.title = it.title || '';
                        f.innerHTML = '<img src="' + esc(it.thumb) + '" alt="" loading="lazy">' +
                            '<small>' + esc((it.title || '').length > 22 ? it.title.slice(0, 22) + '…' : it.title) + '</small>';
                        f.addEventListener('click', function () {
                            var items = window.__mediaMgr.getItems();
                            if (items.length >= 7) { alert('Galeri penuh — maksimal 7 gambar.'); return; }
                            if (items.indexOf(it.path) !== -1) { alert('Gambar ini sudah ada di galeri produk.'); return; }
                            items.push(it.path);
                            window.__mediaMgr.setItems(items);
                            close();
                        });
                        grid.appendChild(f);
                    });
                    moreBtn.hidden = !d.next;
                    moreBtn.onclick = function () { if (d.next) { page = d.next; load(false); } };
                })
                .catch(function () { emptyEl.hidden = false; emptyEl.textContent = 'Gagal memuat Media Library — coba lagi.'; });
        }
        btn.addEventListener('click', function () { modal.hidden = false; load(true); });
        document.getElementById('mediaPickClose').addEventListener('click', close);
        qIn.addEventListener('input', function () {
            if (timer) { clearTimeout(timer); }
            timer = setTimeout(function () { load(true); }, 300);
        });
        modal.addEventListener('click', function (ev) { if (ev.target === modal) { close(); } });
        document.addEventListener('keydown', function (ev) {
            if (ev.key === 'Escape' && !modal.hidden) { close(); }
        });
    })();
    </script>

    <script>
    /* ═══════════ DRAF OTOMATIS DI BROWSER (v1.13.0 KEPODANG JAWA) ═══════════
       Mati lampu, browser crash, tab tertutup, atau lupa klik Simpan tidak
       lagi menghapus pekerjaan: seluruh isian form disimpan otomatis ke
       localStorage (per produk) tiap perubahan (debounce 2,5 dtk) + saat
       tab disembunyikan/ditutup. Saat form dibuka ulang, muncul panel
       "Pulihkan draf". Draf dibuang otomatis bila data di server lebih baru,
       dan dihapus saat simpan berhasil (flash hijau). Gambar yang belum
       sempat ter-upload ikut dipulihkan bila muat kuota browser (best-effort).
       Batasan jujur: draf hidup di browser & komputer yang sama. */
    (function () {
        var form = document.querySelector('form.a-form[data-draft-scope]');
        if (!form || !window.localStorage) { return; }
        var scope = form.dataset.draftScope || 'new';
        var rowUpdated = form.dataset.rowUpdated || '';
        var KEY = 'sagaraDraftProdukV1';
        var SKIP = { '_csrf': 1, 'image_upload': 1, 'image_upload[]': 1, 'images': 1, 'id': 1 };
        var saving = false;

        function readAll() {
            try { return JSON.parse(localStorage.getItem(KEY) || '{}') || {}; }
            catch (e) { return {}; }
        }
        function writeAll(d) {
            try { localStorage.setItem(KEY, JSON.stringify(d)); return true; }
            catch (e) { return false; }
        }
        function esc(s) {
            return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
                return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
            });
        }
        function statusEl() { return document.getElementById('draftStatus'); }
        function setStatus(txt) {
            var st = statusEl();
            if (st) { st.textContent = txt; }
        }

        /* ---- snapshot state form + galeri ---- */
        function snapshot() {
            if (saving) { return; }
            var data = { savedAt: new Date().toISOString(), title: '', fields: {}, files: [] };
            var seen = {};
            new FormData(form).forEach(function (v, k) {
                if (SKIP[k] || typeof v !== 'string') { return; }
                (seen[k] = seen[k] || []).push(v);
            });
            Object.keys(seen).forEach(function (k) {
                data.fields[k] = seen[k].length > 1 ? seen[k] : seen[k][0];
            });
            var mm = window.__mediaMgr;
            if (mm) {
                var urls = [], files = [];
                mm.getItems().forEach(function (it) {
                    if (typeof it === 'string') { urls.push(it); }
                    else if (it.preview) { files.push({ preview: it.preview }); }
                });
                data.fields.images = urls.join('\n');
                data.files = files;
            }
            var nm = form.querySelector('[name="name_id"]');
            data.title = nm ? nm.value : '';
            return data;
        }
        function saveNow() {
            var data = snapshot();
            if (!data) { return; }
            var d = readAll();
            d[scope] = data;
            if (!writeAll(d) && data.files.length) {
                /* kuota localStorage penuh -> simpan tanpa file (teks selamat) */
                data.files = [];
                d[scope] = data;
                writeAll(d);
                setStatus('💾 Draf tersimpan (gambar menunggu upload tidak ikut — kuota browser penuh)');
                return;
            }
            setStatus('💾 Draf otomatis tersimpan ' + new Date().toLocaleTimeString());
        }

        /* ---- pulihkan ---- */
        function dataURLtoFile(du, i) {
            try {
                var parts = du.split(',');
                var mime = (parts[0].match(/:(.*?);/) || ['', 'image/png'])[1];
                var bstr = atob(parts[1]);
                var u8 = new Uint8Array(bstr.length);
                for (var n = 0; n < bstr.length; n++) { u8[n] = bstr.charCodeAt(n); }
                return new File([u8], 'pulihkan-' + (i + 1) + '.png', { type: mime });
            } catch (e) { return null; }
        }
        function restore(data) {
            saving = true;
            try {
            Object.keys(data.fields).forEach(function (k) {
                var sel = '[name="' + k.replace(/"/g, '\\\"') + '"]';
                var els;
                try { els = form.querySelectorAll(sel); } catch (e) { return; }
                if (!els.length) { return; }
                var v = data.fields[k];
                if (els.length > 1) {
                    els.forEach(function (el) {
                        if (el.type === 'checkbox' || el.type === 'radio') {
                            el.checked = Array.isArray(v) ? v.indexOf(el.value) !== -1 : el.value === v;
                        } else { try { el.value = Array.isArray(v) ? (v[0] || '') : v; } catch (e) { /* input file dkk */ } }
                    });
                    return;
                }
                var el = els[0];
                if (el.type === 'checkbox') { el.checked = !!v; }
                else { try { el.value = Array.isArray(v) ? (v[0] || '') : v; } catch (e) { /* input file dkk */ } }
            });
            var mm = window.__mediaMgr;
            if (mm) {
                var its = (data.fields.images || '').split('\n').map(function (s) { return s.trim(); }).filter(Boolean);
                var lost = 0;
                (data.files || []).forEach(function (f, i) {
                    if (f.preview) {
                        var file = dataURLtoFile(f.preview, i);
                        if (file) { its.push({ preview: f.preview, file: file }); }
                        else { lost++; }
                    }
                });
                mm.setItems(its);
                if (lost) { setStatus('💾 Draf dipulihkan — ' + lost + ' gambar harus diupload ulang'); }
            }
            /* bangun ulang chips tag dari hidden input yang baru dipulihkan */
            var tagsHidden = form.querySelector('.tag-chips input[type="hidden"]');
            if (tagsHidden) {
                try { tagsHidden.dispatchEvent(new Event('sagara:tags-reload', { bubbles: false })); } catch (e) {}
            }
            } finally {
                saving = false;
            }
            setStatus('💾 Draf dipulihkan — jangan lupa klik Simpan');
        }

        /* ---- bar pemulihan ---- */
        function showRecovery(data) {
            var when = 'waktu tak diketahui';
            try { when = new Date(data.savedAt).toLocaleString(); } catch (e) {}
            var bar = document.createElement('div');
            bar.className = 'draft-recover';
            var nFiles = (data.files || []).length;
            bar.innerHTML =
                '<div class="dr-txt">💾 <b>Draf otomatis ditemukan</b> — disimpan di browser ' + esc(when) +
                (data.title ? ' · <i>' + esc(data.title) + '</i>' : '') +
                (nFiles ? ' · ' + nFiles + ' gambar menunggu upload ikut dipulihkan' : '') +
                '</div><div class="dr-actions">' +
                '<button type="button" class="btn btn-glow btn-sm" data-dr-restore>↩ Pulihkan</button>' +
                '<button type="button" class="btn btn-ghost btn-sm" data-dr-discard>Buang</button></div>';
            form.insertBefore(bar, form.firstChild);
            bar.querySelector('[data-dr-restore]').addEventListener('click', function () { restore(data); bar.remove(); });
            bar.querySelector('[data-dr-discard]').addEventListener('click', function () {
                var d = readAll(); delete d[scope]; writeAll(d); bar.remove();
            });
        }

        /* ---- kebijakan saat halaman dibuka ---- */
        var d = readAll();
        if (document.querySelector('.flash.flash-ok')) {
            delete d[scope];                                    /* simpan sukses -> buang draf */
            /* Produk baru yang barusan dibuat mulai hidup sebagai draf 'new':
               bila judulnya cocok dgn produk di form ini, buang juga draf 'new'
               supaya panel pemulihan tidak muncul lagi di form produk baru. */
            var nmNow = form.querySelector('[name="name_id"]');
            if (scope.indexOf('id-') === 0 && d['new'] && nmNow && d['new'].title === nmNow.value) {
                delete d['new'];
            }
            writeAll(d);
        } else if (d[scope]) {
            var draftNewer = true;
            try {
                if (rowUpdated) { draftNewer = Date.parse(d[scope].savedAt) > Date.parse(rowUpdated); }
            } catch (e) {}
            if (draftNewer) { showRecovery(d[scope]); }
            else { delete d[scope]; writeAll(d); }               /* server lebih baru -> draf basi */
        }

        /* ---- pemicu autosave ---- */
        var t = null;
        form.addEventListener('input', function () {
            if (t) { clearTimeout(t); }
            t = setTimeout(saveNow, 2500);
        });
        form.addEventListener('change', function () {
            if (t) { clearTimeout(t); }
            t = setTimeout(saveNow, 800);
        });
        window.addEventListener('pagehide', saveNow);
        document.addEventListener('visibilitychange', function () {
            if (document.visibilityState === 'hidden') { saveNow(); }
        });
        window.addEventListener('beforeunload', function (ev) {
            saveNow();
            /* jangan tampilkan dialog konfirmasi — draf sudah selamat di localStorage */
        });
    })();
    </script>

    <?php /* QR code produk (Roadmap #40) — preview, unduh PNG, label cetak */ if ($id > 0): ?>
    <div class="panel">
        <h2>▦ QR Code Produk</h2>
        <div style="display:flex;gap:16px;align-items:center;flex-wrap:wrap">
            <img src="<?= u('/admin/produk/qr/' . $id, ['s' => 6]) ?>" alt="QR produk" width="120" height="120" style="border-radius:8px;background:#fff;padding:4px">
            <div>
                <p class="muted small">QR berisi URL halaman produk — hasil pemindaian pelanggan langsung membuka halaman ini (siap utk label rak gudang &amp; katalog cetak).</p>
                <div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:6px">
                    <a class="btn btn-ghost btn-sm" href="<?= u('/admin/produk/qr/' . $id) ?>" download="qr-<?= e($row['sku'] ?: 'produk-' . $id) ?>.png">⬇ Unduh PNG</a>
                    <a class="btn btn-ghost btn-sm" target="_blank" href="<?= u('/admin/produk/qr-label/' . $id) ?>">🏷 Cetak label 88×50 mm</a>
                    <button class="btn btn-ghost btn-sm" type="button" data-copy-url="<?= e(u('/produk/' . (string)($row['slug'] ?? ''))) ?>">📋 Salin URL produk</button>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <?php /* Riwayat harga internal (Roadmap #37) — hanya admin, TIDAK pernah tampil publik */
    if (!empty($priceHist)): ?>
    <?php
    $hist = $priceHist;
    $nH   = count($hist);
    $minH = min(array_column($hist, 'price'));
    $maxH = max(array_column($hist, 'price'));
    $spanH = max(1, $maxH - $minH);
    $pts = [];
    foreach ($hist as $i => $h) {
        $x = $nH > 1 ? round($i * 640 / ($nH - 1), 1) : 320;
        $y = round(70 - (($h['price'] - $minH) / $spanH) * 56, 1);
        $pts[] = "{$x},{$y}";
    }
    $firstH = (int)$hist[0]['price'];
    $lastH  = (int)$hist[$nH - 1]['price'];
    $delta  = $lastH - $firstH;
    $dirTxt = $delta > 0 ? 'naik' : ($delta < 0 ? 'turun' : 'tetap');
    $dirIco = $delta > 0 ? '📈' : ($delta < 0 ? '📉' : '➖');
    $dirCol = $delta > 0 ? '#ef7c7c' : ($delta < 0 ? '#5ddba0' : '#8fa3bf');
    ?>
    <div class="panel">
        <h2>📉 Riwayat Harga (internal admin)</h2>
        <p class="muted small"><?= $dirIco ?> Harga <strong style="color:<?= $dirCol ?>"><?= $dirTxt ?></strong>
            sejak snapshot pertama — <?= e(number_format($firstH, 0, ',', '.')) ?> → <?= e(number_format($lastH, 0, ',', '.')) ?>
            (<?= $delta === 0 ? 'tidak berubah' : ($delta > 0 ? '+' : '') . e(number_format($delta, 0, ',', '.')) ?>).
            Sesuai kebijakan: harga TIDAK pernah tampil di website publik — hanya di dokumen penjualan per-pelanggan.</p>
        <svg width="660" height="90" viewBox="0 0 660 90" role="img" aria-label="Grafik riwayat harga" style="max-width:100%">
            <polyline points="<?= e(implode(' ', $pts)) ?>" fill="none" stroke="<?= $dirCol ?>" stroke-width="2.5" stroke-linejoin="round" stroke-linecap="round"/>
            <?php foreach ($pts as $i => $pt): [$px, $py] = explode(',', $pt); ?>
            <circle cx="<?= (float)$px ?>" cy="<?= (float)$py ?>" r="3.2" fill="<?= $dirCol ?>">
                <title><?= e(date('d M Y', strtotime($hist[$i]['at']))) ?> — <?= e(number_format((int)$hist[$i]['price'], 0, ',', '.')) ?></title>
            </circle>
            <?php endforeach; ?>
        </svg>
        <p class="muted small">Titik terakhir: <?= e(date('d M Y H:i', strtotime($hist[$nH - 1]['at']))) ?> · catatan otomatis hanya saat nilai harga berubah.</p>
    </div>
    <?php endif; ?>

    <div class="panel">
        <h2>📈 <?= e(t('a_seo_tab')) ?></h2>
        <label><?= e(t('a_meta_title')) ?><input type="text" name="meta_title" value="<?= e((string)($row['meta_title'] ?? '')) ?>"></label>
        <label><?= e(t('a_meta_desc')) ?><textarea name="meta_description" rows="2" maxlength="300"><?= e((string)($row['meta_description'] ?? '')) ?></textarea></label>
    </div>

    <div class="form-actions">
        <span id="draftStatus" class="draft-status" aria-live="polite"></span>
        <button class="btn btn-glow btn-lg" type="submit">💾 <?= e(t('a_save')) ?></button>
        <?php /* 🚀 Publish sekarang (v1.17.0 KUNTUL EMAS) — submit kedua native
           HTML: tombol membawa name=publish_now, handler simpan menerbitkan
           langsung. Tanpa JS, draf otomatis tetap bekerja. */ ?>
        <?php if (($GLOBALS['__admin_role'] ?? '') !== 'editor'): ?>
        <button class="btn btn-lg btn-outline" type="submit" name="publish_now" value="1"
                title="Simpan + langsung terbit sekarang — jadwal publikasi diganti waktu sekarang">🚀 <?= e(t('a_publish_now')) ?></button>
        <?php endif; ?>
        <a class="btn btn-ghost" href="<?= u('/admin/produk') ?>"><?= e(t('a_cancel')) ?></a>
    </div>
</form>
