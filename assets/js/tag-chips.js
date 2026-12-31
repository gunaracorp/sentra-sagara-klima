/* ═══════════════════════════════════════════════════════════════
   SENTRA SAGARA KLIMA CMS — Admin Form Enhancements (v1.9.9 «CENDRAWASIH EMAS»)
   ─ Tag Chips: tambah/hapus tag SATU-PER-SATU (Roadmap #38 lanjutan)
       · Enter / koma / Tab → commit tag jadi chip ber-tombol ×
       · Backspace di input kosong → hapus chip terakhir
       · Paste "a, b, c" → langsung jadi 3 chip
       · Duplikat ditolak, maks 20 tag (sinkron dgn tags_sync server)
       · Saran tag lama (dropdown ↑↓ Enter) + baris "Tag populer" 1-klik
       · Terjemah ke <input type="hidden" name="tags"> CSV — backend
         tags_sync() & kolom articles.tags TIDAK berubah sama sekali.
   ─ Slug otomatis: tombol ⚡ / auto-isi dari judul bila slug kosong
   ─ Guard perubahan belum disimpan (beforeunload) pada form admin
   ─ Tombol salin URL produk (clipboard + toast)
   Vanilla ES5, tanpa dependensi, hormat prefers-reduced-motion.
   ═══════════════════════════════════════════════════════════════ */
(function () {
    'use strict';
    var $ = function (s, c) { return (c || document).querySelector(s); };
    var $$ = function (s, c) { return Array.prototype.slice.call((c || document).querySelectorAll(s)); };
    var reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    /* ═══════════ 1) TAG CHIPS — satu-per-satu ═══════════ */
    function slugifyJs(s) {
        return (s || '').toLowerCase()
            .normalize('NFKD').replace(/[\u0300-\u036f]/g, '')
            .replace(/[^a-z0-9]+/g, '-')
            .replace(/^-+|-+$/g, '')
            .substr(0, 190);
    }

    function initChips(root) {
        var hidden = root.querySelector('input[type="hidden"]');
        var input  = root.querySelector('.tc-input');
        var chipsEl = root.querySelector('.tc-chips');
        var countEl = root.querySelector('.tc-count');
        var ddEl   = root.querySelector('.tc-dd');
        var popEl  = root.querySelector('.tc-pop');
        if (!hidden || !input || !chipsEl) return;

        var max = parseInt(root.getAttribute('data-max') || '20', 10);
        var suggestions = [];
        try { suggestions = JSON.parse(root.getAttribute('data-suggestions') || '[]'); } catch (e) { suggestions = []; }
        if (Object.prototype.toString.call(suggestions) !== '[object Array]') suggestions = [];

        var tags = (hidden.value || '').split(',').map(function (t) { return t.trim(); })
            .filter(function (t, i, a) { return t !== '' && a.indexOf(t) === i; });

        function sync() {
            hidden.value = tags.join(', ');
            try { hidden.dispatchEvent(new Event('change', { bubbles: true })); } catch (e) { /* abaikan */ }
            render();
        }

        function render() {
            chipsEl.innerHTML = '';
            tags.forEach(function (t, i) {
                var chip = document.createElement('span');
                chip.className = 'tc-chip';
                chip.setAttribute('data-tag', t);
                var txt = document.createElement('span');
                txt.className = 'tc-txt';
                txt.textContent = t;
                var x = document.createElement('button');
                x.type = 'button';
                x.className = 'tc-x';
                x.innerHTML = '&times;';
                x.setAttribute('aria-label', 'Hapus tag ' + t);
                x.title = 'Hapus tag ini';
                x.addEventListener('click', function () {
                    tags.splice(i, 1);
                    input.focus();
                    sync();
                });
                chip.appendChild(txt);
                chip.appendChild(x);
                chipsEl.appendChild(chip);
            });
            if (countEl) countEl.textContent = tags.length + '/' + max;
            renderPop();
            renderDD('');
        }

        function addTag(raw) {
            var v = (raw || '').trim().replace(/\s+/g, ' ').substr(0, 60);
            if (v === '') return false;
            var dup = tags.some(function (t) { return t.toLowerCase() === v.toLowerCase(); });
            if (dup) { shake(input); return false; }
            if (tags.length >= max) { shake(root); return false; }
            tags.push(v);
            sync();
            return true;
        }

        function shake(el) {
            if (reduced || !el) return;
            el.classList.remove('tc-shake');
            void el.offsetWidth; /* reflow — restart animasi */
            el.classList.add('tc-shake');
        }

        /* Baris "tag populer" — 1 klik langsung jadi chip */
        function renderPop() {
            if (!popEl) return;
            var left = suggestions.filter(function (s) {
                return !tags.some(function (t) { return t.toLowerCase() === s.toLowerCase(); });
            }).slice(0, 8);
            popEl.innerHTML = '';
            if (!left.length) { popEl.style.display = 'none'; return; }
            popEl.style.display = '';
            left.forEach(function (s) {
                var b = document.createElement('button');
                b.type = 'button';
                b.className = 'tc-pop-item';
                b.textContent = '+ ' + s;
                b.title = 'Tambah tag "' + s + '"';
                b.addEventListener('click', function () { addTag(s); input.focus(); });
                popEl.appendChild(b);
            });
        }

        /* Dropdown saran dari tag yang sudah ada */
        var ddIdx = -1, ddItems = [];
        function renderDD(q) {
            if (!ddEl) return;
            ddItems = [];
            ddIdx = -1;
            if (q === '') { ddEl.classList.remove('open'); ddEl.innerHTML = ''; return; }
            var ql = q.toLowerCase();
            var hits = suggestions.filter(function (s) {
                return s.toLowerCase().indexOf(ql) === 0 &&
                    !tags.some(function (t) { return t.toLowerCase() === s.toLowerCase(); });
            }).slice(0, 6);
            ddEl.innerHTML = '';
            if (!hits.length) { ddEl.classList.remove('open'); return; }
            hits.forEach(function (s) {
                var b = document.createElement('button');
                b.type = 'button';
                b.className = 'tc-dd-item';
                b.textContent = s;
                b.addEventListener('mousedown', function (ev) { ev.preventDefault(); addTag(s); input.value = ''; renderDD(''); });
                ddEl.appendChild(b);
                ddItems.push(b);
            });
            ddEl.classList.add('open');
        }

        function ddMove(d) {
            if (!ddItems.length) return;
            ddIdx = (ddIdx + d + ddItems.length) % ddItems.length;
            ddItems.forEach(function (b, i) { b.classList.toggle('on', i === ddIdx); });
        }

        input.addEventListener('keydown', function (ev) {
            var v = input.value;
            if (ev.key === 'Enter' || ev.key === ',' || ev.key === 'Tab') {
                if (ddIdx >= 0 && ev.key !== 'Tab') { /* pilih saran aktif */
                    ev.preventDefault();
                    addTag(ddItems[ddIdx].textContent);
                    input.value = '';
                    renderDD('');
                    return;
                }
                if (v.trim() !== '') {
                    ev.preventDefault();
                    if (addTag(v)) input.value = '';
                    renderDD('');
                } else if (ev.key === 'Tab') { /* biarkan Tab pindah field */ }
                else { ev.preventDefault(); }
            } else if (ev.key === 'Backspace' && v === '' && tags.length) {
                ev.preventDefault();
                tags.pop();
                sync();
            } else if (ev.key === 'Escape') {
                input.value = '';
                renderDD('');
            } else if (ev.key === 'ArrowDown') { ddMove(1); }
            else if (ev.key === 'ArrowUp') { ddMove(-1); }
        });

        input.addEventListener('input', function () {
            var v = input.value;
            if (v.indexOf(',') !== -1) { /* ketik koma = commit langsung */
                v.split(',').forEach(function (part) { addTag(part); });
                input.value = '';
                renderDD('');
                return;
            }
            renderDD(v.trim());
        });

        input.addEventListener('paste', function (ev) {
            var txt = (ev.clipboardData || window.clipboardData).getData('text') || '';
            if (txt.indexOf(',') === -1 && txt.indexOf('\n') === -1) return;
            ev.preventDefault();
            txt.split(/[,\n]/).forEach(function (part) { addTag(part); });
        });

        /* Klik area kosong komponen = fokus ke input */
        root.addEventListener('click', function (ev) {
            if (ev.target === root || ev.target === chipsEl || ev.target.classList.contains('tc-row')) input.focus();
        });

        /* v1.13.0 — pintu pemulihan draf: autosave menata ulang hidden input
           lalu menembakkan event ini agar chips dibangun ulang dari nilai baru. */
        hidden.addEventListener('sagara:tags-reload', function () {
            tags = (hidden.value || '').split(',').map(function (t) { return t.trim(); })
                .filter(function (t) { return t !== ''; });
            render();
        });

        render();
    }

    $$('.tag-chips').forEach(initChips);

    /* ═══════════ 2) SLUG OTOMATIS (⚡ / auto-isi) ═══════════ */
    $$('[data-slug-for]').forEach(function (btn) {
        btn.addEventListener('click', function (ev) {
            ev.preventDefault();
            var slugIn = document.getElementById(btn.getAttribute('data-slug-for'));
            var src = document.querySelector(btn.getAttribute('data-slug-src') || '');
            if (!slugIn || !src) return;
            slugIn.value = slugifyJs(src.value);
            slugIn.dispatchEvent(new Event('input', { bubbles: true }));
            slugIn.focus();
        });
    });
    /* Auto-isi bila slug masih kosong saat judul selesai diedit */
    $$('[data-slug-auto]').forEach(function (src) {
        src.addEventListener('blur', function () {
            var slugIn = document.getElementById(src.getAttribute('data-slug-auto'));
            if (slugIn && slugIn.value.trim() === '' && src.value.trim() !== '') {
                slugIn.value = slugifyJs(src.value);
                slugIn.dispatchEvent(new Event('change', { bubbles: true }));
            }
        });
    });

    /* ═══════════ 3) GUARD PERUBAHAN BELUM DISIMPAN ═══════════ */
    $$('form.a-form').forEach(function (f) {
        var dirty = false;
        f.addEventListener('input', function () { dirty = true; }, true);
        f.addEventListener('change', function () { dirty = true; }, true);
        f.addEventListener('submit', function () { dirty = false; });
        window.addEventListener('beforeunload', function (ev) {
            if (dirty) { ev.preventDefault(); ev.returnValue = 'Perubahan belum disimpan.'; return ev.returnValue; }
        });
    });

    /* ═══════════ 4) SALIN URL (clipboard + toast) ═══════════ */
    function toast(msg) {
        var t = document.createElement('div');
        t.className = 'a-toast';
        t.textContent = msg;
        document.body.appendChild(t);
        setTimeout(function () { t.classList.add('show'); }, 10);
        setTimeout(function () {
            t.classList.remove('show');
            setTimeout(function () { t.remove(); }, 300);
        }, 2200);
    }
    $$('[data-copy-url]').forEach(function (btn) {
        btn.addEventListener('click', function (ev) {
            ev.preventDefault();
            var url = location.origin + btn.getAttribute('data-copy-url');
            var done = function () { toast('✓ URL disalin: ' + url); };
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(url).then(done, function () { fallback(); });
            } else { fallback(); }
            function fallback() {
                var ta = document.createElement('textarea');
                ta.value = url;
                document.body.appendChild(ta);
                ta.select();
                try { document.execCommand('copy'); done(); } catch (e) { window.prompt('Salin manual:', url); }
                ta.remove();
            }
        });
    });
})();
