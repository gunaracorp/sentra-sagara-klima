<?php
/** Media Hub v3 (v1.19.0 KUCIAK EMAS) — WordPress-class, shared-hosting aman.
 *  Grid thumbnail + statistik storage + sinkron produk + pindai disk +
 *  multi-upload + pencarian + album + aksi massal + metadata alt 3 bahasa
 *  + peta pemakaian ("dipakai di N konten") + salin URL.
 *  Variabel: $items, $folders, $qMed, $fldMed, $totalMed, $pageMed, $pagesMed,
 *            $medStats{files,mb}, $usageMap[path=>count] */
$editId  = (int)($_GET['edit'] ?? 0);
$editRow = null;
foreach ($items as $md0) {
    if ((int)$md0['id'] === $editId) {
        $editRow = $md0;
        break;
    }
}
$thumbOf = function (string $path): string {
    $t = preg_replace('~\.(webp|jpe?g|png|gif)$~i', '-thumb.webp', $path);
    return is_file(SSK_ROOT . $t) ? $t : $path;
};
?>
<div class="panel">
    <div class="panel-head">
        <h2>🖼️ Media Hub <span class="muted" style="font-size:13px">v3 · <?= (int)$medStats['files'] ?> file · <?= e(number_format((float)$medStats['mb'], 1)) ?> MB</span></h2>
        <form method="get" class="inline-search" action="<?= u('/admin/media') ?>">
            <?php if ($fldMed !== ''): ?><input type="hidden" name="folder" value="<?= e($fldMed) ?>"><?php endif; ?>
            <input type="search" name="q" value="<?= e($qMed) ?>" placeholder="Cari file…">
            <button class="btn btn-ghost btn-sm" type="submit">🔍</button>
        </form>
    </div>

    <p class="muted small" style="margin:6px 0 10px">Semua gambar — produk, artikel, banner, dan unggahan manual — terkumpul di sini dari folder <code>data/uploads/</code> (aman untuk shared hosting, tidak tersentuh deploy). Regenerasi WebP + thumbnail tersedia untuk perbaikan massal.</p>

    <div style="display:flex;gap:8px;flex-wrap:wrap;margin:8px 0 12px;align-items:center">
        <form method="post" action="<?= u('/admin/media/sinkron') ?>" style="display:inline">
            <?= csrf_field() ?>
            <button class="btn btn-glow btn-sm" type="submit" title="Daftarkan seluruh gambar galeri semua produk + pindai file di data/uploads yang belum tercatat">🔄 Sinkron dari Produk &amp; Disk</button>
        </form>
        <form method="post" action="<?= u('/admin/media/yatim') ?>" style="display:inline"
              onsubmit="return confirm('Hapus baris media yang file-nya sudah tidak ada di disk?')">
            <?= csrf_field() ?>
            <button class="btn btn-ghost btn-sm" type="submit">🧹 Bersihkan Baris Yatim</button>
        </form>
        <span class="muted small">· sinkron idempoten — aman diulang kapan pun</span>
        <form method="post" action="<?= u('/admin/media/izin') ?>" style="display:inline;margin-left:8px"
              onsubmit="return confirm('🛠 Perbaiki izin SELURUH file & folder di data/uploads?\n\nFolder → 755, file → 644.\nIni memperbaiki gambar/thumbnail LAMA yang tidak tampil (403) di storefront — aman, tidak mengubah isi file.')">
            <?= csrf_field() ?>
            <button class="btn btn-outline btn-sm" type="submit" title="chmod rekursif data/uploads — perbaiki gambar lama yang 403">🛠 Perbaiki Izin File</button>
        </form>
    </div>

    <form method="post" action="<?= u('/admin/media', ['q' => $qMed, 'folder' => $fldMed]) ?>" enctype="multipart/form-data" class="upload-row" id="mediaUpForm">
        <?= csrf_field() ?>
        <input type="file" name="file[]" accept="image/jpeg,image/png,image/webp,image/gif" multiple required>
        <input type="text" name="folder" value="<?= e($fldMed === '__root__' ? '' : $fldMed) ?>" placeholder="Album (opsional)" maxlength="120" style="max-width:180px">
        <label class="check" title="Sematkan chip SENTRA SAGARA KLIMA kecil di sudut gambar" style="white-space:nowrap"><input type="checkbox" name="chip"> Chip SENTRA SAGARA KLIMA</label>
        <button class="btn btn-glow btn-sm" type="submit" id="mediaUpBtn"><?= e(t('a_upload')) ?></button>
        <small class="muted">JPG/PNG/WebP/GIF → WebP max 1600px + thumbnail 400px · maks 24 file/unggah · 5 MB/file</small>
    </form>
    <div id="mediaUpProgress" hidden style="display:flex;align-items:center;gap:10px;margin:8px 0 0;max-width:640px">
        <div style="flex:1;height:8px;border-radius:99px;background:rgba(255,255,255,.14);overflow:hidden">
            <div id="mediaUpBar" style="height:100%;width:0%;background:linear-gradient(90deg,#3b82f6,#22d3ee);border-radius:99px;transition:width .2s"></div>
        </div>
        <small id="mediaUpStatus" class="muted" style="min-width:180px">Mengunggah… 0%</small>
    </div>
    <script>
    /* v1.23.0 — progress upload NYATA (XHR upload.onprogress): byte yang
       terkirim ditampilkan apa adanya, lalu tahap "memproses di server"
       (GD → WebP + thumbnail) sambil menunggu redirect. Tanpa jeda palsu:
       file kecil memang selesai cepat. */
    (function () {
        var f = document.getElementById('mediaUpForm');
        if (!f) { return; }
        var btn = document.getElementById('mediaUpBtn');
        var wrap = document.getElementById('mediaUpProgress');
        var bar = document.getElementById('mediaUpBar');
        var st = document.getElementById('mediaUpStatus');
        f.addEventListener('submit', function (ev) {
            var inp = f.querySelector('input[type=file]');
            if (!inp || !inp.files.length || f.dataset.busy === '1') { return; }
            ev.preventDefault();
            f.dataset.busy = '1';
            btn.disabled = true;
            wrap.hidden = false;
            bar.style.width = '0%';
            st.textContent = 'Mengunggah… 0%';
            var x = new XMLHttpRequest();
            x.open('POST', f.action);
            x.upload.addEventListener('progress', function (e) {
                if (e.lengthComputable) {
                    var p = Math.round(e.loaded / e.total * 100);
                    bar.style.width = p + '%';
                    st.textContent = 'Mengunggah… ' + p + '% (' + Math.round(e.loaded / 1024) + '/' + Math.round(e.total / 1024) + ' KB)';
                }
            });
            x.upload.addEventListener('load', function () {
                bar.style.width = '100%';
                st.textContent = 'Memproses di server (WebP + thumbnail)…';
            });
            x.addEventListener('load', function () {
                location.href = x.responseURL || <?= json_encode(u('/admin/media')) ?>;
            });
            x.addEventListener('error', function () {
                f.dataset.busy = '';
                btn.disabled = false;
                st.textContent = '❌ Gagal — koneksi terputus, coba lagi.';
            });
            x.send(new FormData(f));
        });
    })();
    </script>

    <?php /* Filter folder/album (Roadmap #52) */ ?>
    <div style="display:flex;gap:8px;flex-wrap:wrap;margin:8px 0 12px;align-items:center">
        <a class="btn <?= $fldMed === '' ? 'btn-glow' : 'btn-ghost' ?> btn-sm" href="<?= u('/admin/media', ['q' => $qMed, 'folder' => '']) ?>">Semua</a>
        <a class="btn <?= $fldMed === '__root__' ? 'btn-glow' : 'btn-ghost' ?> btn-sm" href="<?= u('/admin/media', ['q' => $qMed, 'folder' => '__root__']) ?>">📁 Tanpa album</a>
        <?php foreach ($folders as $fd): if ($fd['f'] === '—') continue; ?>
        <a class="btn <?= $fldMed === $fd['f'] ? 'btn-glow' : 'btn-ghost' ?> btn-sm" href="<?= u('/admin/media', ['q' => $qMed, 'folder' => $fd['f']]) ?>">📁 <?= e($fd['f']) ?> (<?= (int)$fd['n'] ?>)</a>
        <?php endforeach; ?>
    </div>

    <?php /* Form metadata (muncul saat ?edit=ID): judul, album, alt-text 3 bahasa */ if ($editRow): ?>
    <div class="panel" style="margin-top:12px">
        <h2>✏️ Metadata — <?= e(excerpt_of((string)$editRow['path'], 50)) ?></h2>
        <form method="post" action="<?= u('/admin/media/simpan/' . $editRow['id'], ['q' => $qMed, 'folder' => $fldMed]) ?>" class="a-form">
            <?= csrf_field() ?>
            <div class="form-grid" style="grid-template-columns:repeat(auto-fit,minmax(200px,1fr))">
                <label>Judul<input type="text" name="title" value="<?= e((string)($editRow['title'] ?? '')) ?>" maxlength="190"></label>
                <label>Album/Folder<input type="text" name="folder" value="<?= e((string)($editRow['folder'] ?? '')) ?>" maxlength="120" placeholder="produk-gudang, artikel…"></label>
                <label>Alt-text (ID)<input type="text" name="alt_id" value="<?= e((string)($editRow['alt_id'] ?? '')) ?>" maxlength="255"></label>
                <label>Alt-text (EN)<input type="text" name="alt_en" value="<?= e((string)($editRow['alt_en'] ?? '')) ?>" maxlength="255"></label>
                <label>Alt-text (中文)<input type="text" name="alt_zh" value="<?= e((string)($editRow['alt_zh'] ?? '')) ?>" maxlength="255"></label>
            </div>
            <p class="muted small">Alt-text per bahasa dipakai pembaca layar &amp; SEO gambar (image sitemap menampilkan alt sebagai caption).</p>
            <div class="form-actions" style="margin-top:8px">
                <button class="btn btn-glow btn-sm" type="submit">💾 <?= e(t('a_save')) ?></button>
                <a class="btn btn-ghost btn-sm" href="<?= u('/admin/media', ['q' => $qMed, 'folder' => $fldMed]) ?>"><?= e(t('a_cancel')) ?></a>
            </div>
        </form>
    </div>
    <?php endif; ?>

    <?php /* Aksi massal: regenerasi / pindah album / hapus pilih-banyak */ ?>
    <div class="panel" style="margin:10px 0">
        <form method="post" action="<?= u('/admin/media/bulk', ['q' => $qMed, 'folder' => $fldMed]) ?>" id="mediaBulkForm" class="a-form">
            <?= csrf_field() ?>
            <input type="hidden" name="ids" id="mediaBulkIds" value="[]">
            <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center">
                <button class="btn btn-ghost btn-sm" type="button" id="mediaSelAll">☑ Pilih semua</button>
                <span class="muted small" id="mediaSelCount">0 dipilih</span>
                <span style="width:1px;height:20px;background:rgba(255,255,255,.15)"></span>
                <button class="btn btn-outline btn-sm" type="button" id="mediaActRegen" disabled>♻️ Regenerasi WebP</button>
                <input type="text" name="bulk_folder" id="mediaBulkFolder" placeholder="Album tujuan (kosong = tanpa album)" maxlength="120" style="max-width:220px">
                <button class="btn btn-outline btn-sm" type="button" id="mediaActFolder" disabled>📁 Pindah Album</button>
                <button class="btn btn-danger btn-sm" type="button" id="mediaActDelete" disabled>🗑 Hapus Terpilih</button>
            </div>
        </form>
    </div>

    <?php if ($items): ?>
    <div class="media-grid" id="mediaGrid">
        <?php foreach ($items as $md): $usedN = (int)($usageMap[$md['path']] ?? 0); ?>
        <figure class="media-card <?= (int)$md['id'] === $editId ? 'on' : '' ?>" data-id="<?= (int)$md['id'] ?>" data-path="<?= e((string)$md['path']) ?>">
            <label class="media-check" title="Pilih utk aksi massal"><input type="checkbox" class="media-cb" value="<?= (int)$md['id'] ?>"></label>
            <img src="<?= e(image_url($thumbOf((string)$md['path']))) ?>" alt="<?= e((string)($md['alt_id'] ?? '') !== '' ? $md['alt_id'] : $md['title']) ?>" loading="lazy" decoding="async">
            <?php if ($usedN > 0): ?><span class="m-used" title="Jumlah konten yang memakai gambar ini">📌 <?= $usedN ?></span><?php endif; ?>
            <figcaption>
                <small><?= e(excerpt_of((string)$md['path'], 34)) ?></small>
                <?php if (trim((string)($md['folder'] ?? '')) !== ''): ?><small style="opacity:.65">📁 <?= e($md['folder']) ?></small><?php endif; ?>
                <div style="display:flex;gap:4px;margin-top:4px;flex-wrap:wrap">
                    <a class="btn btn-ghost btn-sm" href="<?= u('/admin/media', ['q' => $qMed, 'folder' => $fldMed, 'edit' => $md['id']]) ?>" title="Edit metadata & alt-text">✏️</a>
                    <button class="btn btn-ghost btn-sm" type="button" data-copy-url="<?= e(image_abs((string)$md['path'])) ?>" title="Salin URL absolut gambar">🔗</button>
                    <a class="btn btn-ghost btn-sm" target="_blank" rel="noopener" href="<?= e(image_url((string)$md['path'])) ?>" title="Lihat ukuran penuh">↗</a>
                    <form method="post" class="inline" action="<?= u('/admin/media/regen/' . $md['id'], ['q' => $qMed, 'folder' => $fldMed]) ?>" title="Regenerasi WebP + thumbnail 400px">
                        <?= csrf_field() ?>
                        <button class="btn btn-ghost btn-sm" type="submit" title="Regenerasi WebP + thumbnail">♻️</button>
                    </form>
                    <form method="post" class="inline" action="<?= u('/admin/media/hapus/' . $md['id'], ['q' => $qMed, 'folder' => $fldMed]) ?>"
                          onsubmit="return confirm('Hapus permanen file ini<?= $usedN > 0 ? " — DIPAKAI di {$usedN} konten, gambar di konten itu akan hilang!" : '' ?>?')">
                        <?= csrf_field() ?>
                        <button class="btn btn-danger btn-sm" type="submit">🗑</button>
                    </form>
                </div>
            </figcaption>
        </figure>
        <?php endforeach; ?>
    </div>
    <?php else: ?>
    <p class="muted">Belum ada media<?= $qMed !== '' ? ' — tidak ada hasil untuk "' . e($qMed) . '"' : '' ?>.
    Upload gambar pertama Anda di atas, atau klik <b>🔄 Sinkron dari Produk &amp; Disk</b> untuk menarik seluruh gambar produk yang sudah ada ke galeri ini.</p>
    <?php endif; ?>

    <?php if (($pagesMed ?? 1) > 1): ?>
    <nav class="a-pagination">
        <?php for ($i = 1; $i <= $pagesMed; $i++): ?>
        <a class="pg <?= $i === $pageMed ? 'on' : '' ?>" href="<?= u('/admin/media', ['q' => $qMed, 'folder' => $fldMed, 'p' => $i]) ?>"><?= $i ?></a>
        <?php endfor; ?>
    </nav>
    <?php endif; ?>
</div>
<script>
/* Aksi massal media + salin URL (v1.19.0) */
(function () {
    const form = document.getElementById('mediaBulkForm');
    if (!form) return;
    const idsField = document.getElementById('mediaBulkIds');
    const counter  = document.getElementById('mediaSelCount');
    const btnAll   = document.getElementById('mediaSelAll');
    const btnRegen = document.getElementById('mediaActRegen');
    const btnMove  = document.getElementById('mediaActFolder');
    const btnDel   = document.getElementById('mediaActDelete');
    function selected() { return Array.from(document.querySelectorAll('.media-cb:checked')).map(cb => parseInt(cb.value, 10)); }
    function sync() {
        const ids = selected();
        idsField.value = JSON.stringify(ids);
        counter.textContent = ids.length + ' dipilih';
        btnRegen.disabled = btnMove.disabled = btnDel.disabled = ids.length === 0;
        btnAll.textContent = ids.length && ids.length === document.querySelectorAll('.media-cb').length ? '☐ Batal pilih' : '☑ Pilih semua';
    }
    /* v1.22.0 — grid hanya dirender bila ada item (hasil cari kosong = null)
       → wajib guard, dulu TypeError mematikan seluruh skrip halaman. */
    const gridEl = document.getElementById('mediaGrid');
    if (gridEl) { gridEl.addEventListener('change', sync); }
    if (btnAll) btnAll.addEventListener('click', function () {
        const boxes = Array.from(document.querySelectorAll('.media-cb'));
        const allOn = boxes.length && boxes.every(cb => cb.checked);
        boxes.forEach(cb => cb.checked = !allOn);
        sync();
    });
    if (btnRegen) btnRegen.addEventListener('click', function () { if (confirm('Regenerasi WebP + thumbnail untuk file terpilih?')) form.submit(); });
    if (btnMove) btnMove.addEventListener('click', function () { form.submit(); });
    btnDel.addEventListener('click', function () {
        if (confirm('HAPUS PERMANEN file terpilih beserta thumbnail? Tindakan ini tidak bisa dibatalkan.')) form.submit();
    });
    document.querySelectorAll('[data-copy-url]').forEach(function (b) {
        b.addEventListener('click', function () {
            var v = b.getAttribute('data-copy-url');
            if (navigator.clipboard) { navigator.clipboard.writeText(v); }
            else { var t = document.createElement('textarea'); t.value = v; document.body.appendChild(t); t.select(); try { document.execCommand('copy'); } catch (e) {} t.remove(); }
            var old = b.textContent; b.textContent = '✅'; setTimeout(function () { b.textContent = old; }, 900);
        });
    });
    sync();
})();
</script>
