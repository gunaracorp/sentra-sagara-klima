/* ═══════════════════════════════════════════════════════════════
   SENTRA SAGARA KLIMA CMS — Animasi & Interaksi (vanilla, ~7KB)
   Scroll-reveal (IntersectionObserver) · partikel canvas · counter
   · word rotator · tilt 3D · scroll progress · burger · header
   Semua hormat prefers-reduced-motion. Tanpa dependensi.
   ═══════════════════════════════════════════════════════════════ */
(function () {
    'use strict';
    var reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var $ = function (s, c) { return (c || document).querySelector(s); };
    var $$ = function (s, c) { return Array.prototype.slice.call((c || document).querySelectorAll(s)); };

    /* ---------- Scroll progress + header + to-top ---------- */
    var progress = $('#scrollProgress'), header = $('#siteHeader'), toTop = $('#toTop');
    var onScroll = function () {
        var h = document.documentElement;
        var sc = h.scrollTop || document.body.scrollTop;
        var max = (h.scrollHeight - h.clientHeight) || 1;
        if (progress) progress.style.width = (sc / max * 100) + '%';
        if (header) header.classList.toggle('scrolled', sc > 8);
        if (toTop) toTop.classList.toggle('show', sc > 600);
    };
    document.addEventListener('scroll', onScroll, { passive: true });
    onScroll();
    if (toTop) toTop.addEventListener('click', function () { window.scrollTo({ top: 0, behavior: reduced ? 'auto' : 'smooth' }); });

    /* ---------- Desktop menus, mobile dropdown accordions + accessible drawer (v1.19.1) ---------- */
    var headerDrops = $$('.site-header .header-drop, .site-header .m-drop');
    var closeHeaderDrops = function (except) {
        headerDrops.forEach(function (drop) {
            if (drop !== except && drop.open) { drop.open = false; }
        });
    };
    headerDrops.forEach(function (drop) {
        drop.addEventListener('toggle', function () {
            if (drop.open) { closeHeaderDrops(drop); }
        });
        drop.addEventListener('click', function (ev) {
            if (ev.target.closest('a')) { drop.open = false; }
        });
    });
    document.addEventListener('click', function (ev) {
        if (!ev.target.closest('.site-header .header-drop, .site-header .m-drop')) { closeHeaderDrops(null); }
    });
    document.addEventListener('keydown', function (ev) {
        if (ev.key === 'Escape') {
            var openDrop = headerDrops.find(function (drop) { return drop.open; });
            if (openDrop) {
                openDrop.open = false;
                var summary = openDrop.querySelector('summary');
                if (summary) { summary.focus(); }
            }
        }
    });

    var burger = $('#burger'), mnav = $('#mobileNav'), scrim = $('#navScrim');
    if (burger && mnav) {
        var drawerPreviousFocus = null;
        var drawerFocusables = function () {
            return $$('a[href], button:not([disabled]), input:not([disabled]), summary', mnav)
                .filter(function (el) { return el.offsetParent !== null; });
        };
        var setDrawer = function (open, restoreFocus) {
            mnav.classList.toggle('open', open);
            mnav.setAttribute('aria-hidden', open ? 'false' : 'true');
            if (scrim) { scrim.classList.toggle('show', open); }
            burger.setAttribute('aria-expanded', open ? 'true' : 'false');
            burger.setAttribute('aria-label', open ? 'Tutup navigasi utama' : 'Buka navigasi utama');
            document.body.classList.toggle('nav-locked', open);

            if (open) {
                drawerPreviousFocus = document.activeElement;
                window.requestAnimationFrame(function () {
                    var first = mnav.querySelector('.m-search input') || drawerFocusables()[0];
                    if (first) { first.focus(); }
                });
            } else if (restoreFocus !== false && drawerPreviousFocus && typeof drawerPreviousFocus.focus === 'function'
                && window.matchMedia('(max-width: 1279px)').matches) {
                drawerPreviousFocus.focus();
            }
        };

        burger.addEventListener('click', function () {
            setDrawer(!mnav.classList.contains('open'));
        });
        if (scrim) { scrim.addEventListener('click', function () { setDrawer(false); }); }

        mnav.addEventListener('click', function (ev) {
            if (ev.target.closest('a')) { setDrawer(false, false); }
        });
        mnav.addEventListener('keydown', function (ev) {
            if (ev.key !== 'Tab') { return; }
            var items = drawerFocusables();
            if (!items.length) { return; }
            var first = items[0], last = items[items.length - 1];
            if (ev.shiftKey && document.activeElement === first) {
                ev.preventDefault();
                last.focus();
            } else if (!ev.shiftKey && document.activeElement === last) {
                ev.preventDefault();
                first.focus();
            }
        });
        document.addEventListener('keydown', function (ev) {
            if (ev.key === 'Escape' && mnav.classList.contains('open')) {
                setDrawer(false);
            }
        });
        window.addEventListener('resize', function () {
            if (window.innerWidth > 1279 && mnav.classList.contains('open')) {
                setDrawer(false, false);
            }
        });
    }

    /* ---------- Lightbox galeri produk + pinch-zoom (Roadmap #87) ---------- */
    var lb = $('#pdLightbox'), pdBtn = $('#pdZoomBtn'), pdMain = $('#pdImgMain');
    if (lb && pdBtn && pdMain) {
        var pdlImg = $('#pdlImg'), scale = 1, tx = 0, ty = 0, dragging = false, sx = 0, sy = 0;
        var apply = function () {
            pdlImg.style.transform = 'translate(' + tx + 'px,' + ty + 'px) scale(' + scale + ')';
        };
        var reset = function () { scale = 1; tx = 0; ty = 0; apply(); };
        var openLb = function () {
            pdlImg.src = pdMain.src;
            pdlImg.alt = pdMain.alt;
            reset();
            lb.hidden = false;
            document.body.style.overflow = 'hidden';
        };
        var closeLb = function () {
            lb.hidden = true;
            document.body.style.overflow = '';
        };
        pdBtn.addEventListener('click', openLb);
        pdMain.addEventListener('click', openLb);
        lb.querySelector('.pdl-close').addEventListener('click', closeLb);
        lb.addEventListener('click', function (e) { if (e.target === lb) closeLb(); });
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && !lb.hidden) closeLb();
        });
        lb.addEventListener('wheel', function (e) {
            e.preventDefault();
            scale = Math.min(5, Math.max(1, scale + (e.deltaY < 0 ? 0.25 : -0.25)));
            if (scale === 1) { tx = 0; ty = 0; }
            apply();
        }, { passive: false });
        lb.addEventListener('dblclick', function (e) {
            e.preventDefault();
            if (scale > 1) reset();
            else { scale = 2.5; apply(); }
        });
        /* drag pan (mouse & touch) + pinch (dua jari) */
        lb.addEventListener('pointerdown', function (e) {
            if (e.pointerType === 'mouse' && e.button !== 0) return;
            dragging = true; sx = e.clientX - tx; sy = e.clientY - ty;
            lb.setPointerCapture(e.pointerId);
        });
        lb.addEventListener('pointermove', function (e) {
            if (!dragging) return;
            if (scale <= 1) { tx = 0; ty = 0; apply(); return; }
            tx = e.clientX - sx; ty = e.clientY - sy;
            apply();
        });
        ['pointerup', 'pointercancel'].forEach(function (evn) {
            lb.addEventListener(evn, function () { dragging = false; });
        });
        var pinch = null;
        lb.addEventListener('touchstart', function (e) {
            if (e.touches.length === 2) {
                pinch = Math.hypot(
                    e.touches[0].clientX - e.touches[1].clientX,
                    e.touches[0].clientY - e.touches[1].clientY
                );
            }
        }, { passive: true });
        lb.addEventListener('touchmove', function (e) {
            if (e.touches.length === 2 && pinch) {
                e.preventDefault();
                var d = Math.hypot(
                    e.touches[0].clientX - e.touches[1].clientX,
                    e.touches[0].clientY - e.touches[1].clientY
                );
                scale = Math.min(5, Math.max(1, scale * d / pinch));
                pinch = d;
                apply();
            }
        }, { passive: false });
        lb.addEventListener('touchend', function () { pinch = null; }, { passive: true });
    }

    /* ---------- Pull-to-refresh katalog (Roadmap #88) — hanya sentuh, di puncak halaman ---------- */
    if ('ontouchstart' in window && !reduced) {
        var ptr = document.createElement('div');
        ptr.className = 'ptr-indicator';
        ptr.innerHTML = '<span></span>';
        document.body.appendChild(ptr);
        var pStart = 0, pPull = 0, pActive = false;
        document.addEventListener('touchstart', function (e) {
            if (window.scrollY <= 0 && e.touches.length === 1) {
                pStart = e.touches[0].clientY;
                pActive = true;
            }
        }, { passive: true });
        document.addEventListener('touchmove', function (e) {
            if (!pActive) return;
            pPull = e.touches[0].clientY - pStart;
            if (pPull > 0 && window.scrollY <= 0) {
                if (pPull > 90) pPull = 90;
                ptr.classList.add('show');
                ptr.firstChild.style.transform = 'rotate(' + (pPull * 4) + 'deg)';
                ptr.style.transform = 'translateY(' + pPull + 'px)';
            } else {
                ptr.classList.remove('show');
            }
        }, { passive: true });
        document.addEventListener('touchend', function () {
            if (pActive && pPull > 70) {
                location.reload();
            }
            pActive = false; pPull = 0;
            ptr.classList.remove('show');
            ptr.style.transform = '';
        }, { passive: true });
    }

    /* ---------- Reveal on scroll ----------
       v1.21.4 jaring pengaman anti-blank (insiden v1.21.x): CSS tidak lagi
       menyembunyikan .reveal secara permanen. Penyembunyian HANYA dilakukan
       JS ini lewat kelas .pre sesaat sebelum observasi — bila skrip mati
       sebelum blok ini (contoh nyata: headerDrops.forEach TypeError),
       tidak ada yang menyembunyikan konten → halaman tidak pernah blank.
       Timer 2,5 dtk menjamin semua .reveal tampil walau observer bermasalah. */
    var reveals = $$('.reveal');
    if (reveals.length) {
        var showAllReveals = function () {
            reveals.forEach(function (el) { el.classList.add('in'); el.classList.remove('pre'); });
        };
        if (reduced || !('IntersectionObserver' in window)) {
            showAllReveals();
        } else {
            try {
                reveals.forEach(function (el) { el.classList.add('pre'); });
                var io = new IntersectionObserver(function (entries) {
                    entries.forEach(function (en) {
                        if (en.isIntersecting) {
                            en.target.classList.add('in');
                            en.target.classList.remove('pre');
                            io.unobserve(en.target);
                        }
                    });
                }, { threshold: 0.12, rootMargin: '0px 0px -40px 0px' });
                reveals.forEach(function (el) { io.observe(el); });
                setTimeout(showAllReveals, 2500);   /* alarm anti-blank: maks 2,5 dtk semua tampak */
            } catch (err) {
                showAllReveals();
            }
        }
    }

    /* ---------- Animated counters ---------- */
    var counters = $$('.counter');
    var animateCount = function (el) {
        var target = parseInt(el.dataset.count || '0', 10);
        var plain = el.dataset.plain; // tahun: tampil apa adanya
        if (plain || reduced || target > 100000) { el.textContent = target.toLocaleString('id-ID'); return; }
        var dur = 1600, start = null;
        var step = function (ts) {
            if (!start) start = ts;
            var p = Math.min(1, (ts - start) / dur);
            var eased = 1 - Math.pow(1 - p, 3);
            el.textContent = Math.round(target * eased).toLocaleString('id-ID');
            if (p < 1) requestAnimationFrame(step);
        };
        requestAnimationFrame(step);
    };
    if ('IntersectionObserver' in window && !reduced) {
        var cio = new IntersectionObserver(function (entries) {
            entries.forEach(function (en) {
                if (en.isIntersecting) { animateCount(en.target); cio.unobserve(en.target); }
            });
        }, { threshold: 0.4 });
        counters.forEach(function (el) { cio.observe(el); });
    } else {
        counters.forEach(animateCount);
    }

    /* ---------- Word rotator (typing effect) ---------- */
    var rotator = $('#wordRotator');
    if (rotator && !reduced) {
        var words = (rotator.dataset.words || '').split('|').filter(Boolean);
        if (words.length > 1) {
            var span = $('.word-anim', rotator);
            var wi = 0, ci = 0, deleting = false;
            var tick = function () {
                var word = words[wi];
                ci += deleting ? -1 : 1;
                span.textContent = word.substring(0, ci);
                var delay = deleting ? 34 : 78;
                if (!deleting && ci === word.length) { delay = 1800; deleting = true; }
                else if (deleting && ci === 0) { deleting = false; wi = (wi + 1) % words.length; delay = 380; }
                setTimeout(tick, delay);
            };
            setTimeout(tick, 900);
        }
    }

    /* ---------- 3D tilt cards ---------- */
    var canHover = window.matchMedia('(hover:hover) and (pointer:fine)').matches;
    if (canHover && !reduced) {
        $$('.tilt').forEach(function (card) {
            var max = parseFloat(card.dataset.tiltMax || '4');
            card.addEventListener('mousemove', function (ev) {
                var r = card.getBoundingClientRect();
                var x = (ev.clientX - r.left) / r.width - 0.5;
                var y = (ev.clientY - r.top) / r.height - 0.5;
                card.style.transform = 'perspective(900px) rotateY(' + (x * max) + 'deg) rotateX(' + (-y * max) + 'deg) translateY(-4px)';
            });
            card.addEventListener('mouseleave', function () { card.style.transform = ''; });
        });
        /* magnetic buttons */
        $$('.magnetic').forEach(function (b) {
            b.addEventListener('mousemove', function (ev) {
                var r = b.getBoundingClientRect();
                b.style.transform = 'translate(' + ((ev.clientX - r.left - r.width / 2) * 0.15) + 'px,' + ((ev.clientY - r.top - r.height / 2) * 0.22) + 'px)';
            });
            b.addEventListener('mouseleave', function () { b.style.transform = ''; });
        });
    }

    /* ---------- Hero particle canvas (energi pendinginan) ---------- */
    var canvas = $('#particleCanvas');
    if (canvas && !reduced && canvas.getContext) {
        var ctx = canvas.getContext('2d');
        var parts = [], W = 0, H = 0, running = true;
        var resize = function () {
            W = canvas.width = canvas.offsetWidth;
            H = canvas.height = canvas.offsetHeight;
        };
        resize();
        window.addEventListener('resize', resize);
        var init = function () {
            parts = [];
            var n = Math.min(70, Math.floor(W / 16));
            for (var i = 0; i < n; i++) {
                parts.push({
                    x: Math.random() * W, y: Math.random() * H,
                    vx: (Math.random() - .5) * .35, vy: -0.15 - Math.random() * .4,
                    r: 1 + Math.random() * 2.2, a: .12 + Math.random() * .3,
                    hue: Math.random() < .7 ? '49,208,232' : '47,212,122'
                });
            }
        };
        init();
        var frame = function () {
            if (!running) return;
            ctx.clearRect(0, 0, W, H);
            for (var i = 0; i < parts.length; i++) {
                var p = parts[i];
                p.x += p.vx; p.y += p.vy;
                if (p.y < -10) { p.y = H + 10; p.x = Math.random() * W; }
                if (p.x < -10) p.x = W + 10; else if (p.x > W + 10) p.x = -10;
                ctx.beginPath();
                ctx.arc(p.x, p.y, p.r, 0, Math.PI * 2);
                ctx.fillStyle = 'rgba(' + p.hue + ',' + p.a + ')';
                ctx.fill();
                /* garis koneksi dekat */
                for (var j = i + 1; j < parts.length; j++) {
                    var q = parts[j], dx = p.x - q.x, dy = p.y - q.y;
                    var d2 = dx * dx + dy * dy;
                    if (d2 < 9000) {
                        ctx.beginPath();
                        ctx.moveTo(p.x, p.y); ctx.lineTo(q.x, q.y);
                        ctx.strokeStyle = 'rgba(49,208,232,' + (0.09 * (1 - d2 / 9000)) + ')';
                        ctx.lineWidth = 1;
                        ctx.stroke();
                    }
                }
            }
            requestAnimationFrame(frame);
        };
        document.addEventListener('visibilitychange', function () {
            var was = running;
            running = !document.hidden;
            if (running && !was) requestAnimationFrame(frame);
        });
        requestAnimationFrame(frame);
    }

    /* ---------- FAQ smooth (details animation via grid) ---------- */
    $$('.faq-item').forEach(function (d) {
        d.addEventListener('toggle', function () {
            if (d.open) $$('.faq-item').forEach(function (o) { if (o !== d) o.open = false; });
        });
    });

    /* ---------- Contact form: disable tombol saat submit ---------- */
    var cf = $('#contactForm');
    if (cf) cf.addEventListener('submit', function () {
        var b = $('#sendBtn');
        if (b) { b.disabled = true; b.style.opacity = '.7'; }
    });

    /* ---------- Keranjang penawaran → WhatsApp (Roadmap #41) ---------- */
    var CKEY = 'sagara_cart_v1';
    var KB = window.SSK || { base: '' };
    function esc(s) { var d = document.createElement('div'); d.textContent = String(s == null ? '' : s); return d.innerHTML; }
    function cartGet() { try { return JSON.parse(localStorage.getItem(CKEY)) || []; } catch (e) { return []; } }
    function cartSet(v) { try { localStorage.setItem(CKEY, JSON.stringify(v)); } catch (e) { } cartBadge(); }
    function cartBadge() {
        var n = cartGet().reduce(function (s, i) { return s + (i.qty || 1); }, 0);
        $$('.cart-badge').forEach(function (b) { b.textContent = n > 99 ? '99+' : n; b.style.display = n ? 'inline-flex' : 'none'; });
    }
    function toast(msg) {
        var t = document.createElement('div');
        t.className = 'toast'; t.textContent = msg;
        document.body.appendChild(t);
        requestAnimationFrame(function () { t.classList.add('show'); });
        setTimeout(function () { t.classList.remove('show'); setTimeout(function () { t.remove(); }, 350); }, 2200);
    }
    $$('[data-add]').forEach(function (b) {
        b.addEventListener('click', function () {
            var c = cartGet(), sku = b.getAttribute('data-sku'), hit = null;
            for (var i = 0; i < c.length; i++) if (c[i].sku === sku) { hit = c[i]; break; }
            if (hit) hit.qty = (hit.qty || 1) + 1;
            else c.push({ sku: sku, slug: b.getAttribute('data-slug'), name: b.getAttribute('data-name'), img: b.getAttribute('data-img'), qty: 1 });
            cartSet(c);
            toast('✓ ' + (b.getAttribute('data-ok') || 'OK'));
        });
    });
    cartBadge();

    /* Halaman /keranjang — render tabel + pesan WA per kontak (Roadmap #41) */
    var cwrap = $('#cartWrap');
    if (cwrap) {
        var ccontacts = [];
        try { ccontacts = JSON.parse(cwrap.getAttribute('data-contacts')) || []; } catch (e) { }
        function waDigits(v) {
            var d = String(v).replace(/\D/g, '');
            return d.indexOf('62') === 0 ? d : (d.charAt(0) === '0' ? '62' + d.slice(1) : d);
        }
        function renderCart() {
            var items = cartGet(), tbl = $('#cartTable'), wal = $('#cartWaList');
            if (!tbl) return;
            if (!items.length) {
                tbl.innerHTML = '<p class="cart-empty">' + esc(cwrap.getAttribute('data-empty')) + '</p>';
                if (wal) wal.innerHTML = '';
                return;
            }
            var rows = items.map(function (i, ix) {
                return '<tr>' +
                    '<td><img src="' + esc(i.img) + '" width="52" height="52" loading="lazy" alt=""></td>' +
                    '<td><a href="' + KB.base + '/produk/' + esc(i.slug) + '">' + esc(i.name) + '</a></td>' +
                    '<td class="mono">' + esc(i.sku) + '</td>' +
                    '<td><span class="qty"><button type="button" data-q="-1" data-ix="' + ix + '" aria-label="-">−</button><b>' + (i.qty || 1) + '</b><button type="button" data-q="1" data-ix="' + ix + '" aria-label="+">+</button></span></td>' +
                    '<td><button type="button" class="c-del" data-del="' + ix + '" title="✕">✕</button></td>' +
                    '</tr>';
            }).join('');
            tbl.innerHTML = '<div class="ctable-scroll"><table class="ctable"><thead><tr><th></th><th>📦</th><th>SKU</th><th>Qty</th><th></th></tr></thead><tbody>' + rows + '</tbody></table></div>';
            if (wal) {
                wal.innerHTML = ccontacts.map(function (c, i) {
                    return '<a class="btn btn-wa" target="_blank" rel="noopener" data-wa="' + i + '" href="#">💬 ' + esc(c.n) + '</a>';
                }).join('');
                $$('#cartWaList [data-wa]').forEach(function (a) {
                    a.addEventListener('click', function () {
                        var c = ccontacts[+a.getAttribute('data-wa')];
                        var now = cartGet(), note = ($('#cartNote') || {}).value || '';
                        var lang = document.documentElement.lang || 'id';
                        var L = lang.indexOf('en') === 0 ? 1 : (lang.indexOf('zh') === 0 ? 2 : 0);
                        var head = ['Halo SENTRA SAGARA KLIMA, saya ingin penawaran untuk:', 'Hello SENTRA SAGARA KLIMA, I would like a quotation for:', '您好 SENTRA SAGARA KLIMA，我想咨询以下产品：'][L];
                        var ask = ['Mohon harga terbaik & ketersediaannya. Terima kasih!', 'Please advise your best price and availability. Thank you!', '请告知最优惠价格与库存。谢谢！'][L];
                        var noteL = ['Catatan', 'Notes', '备注'][L];
                        var lines = now.map(function (i, ix) { return (ix + 1) + '. ' + i.name + ' (SKU: ' + i.sku + ') × ' + (i.qty || 1); });
                        var msg = head + '\n' + lines.join('\n') + (note ? '\n' + noteL + ': ' + note : '') + '\n\n' + ask;
                        a.href = 'https://wa.me/' + waDigits(c.v) + '?text=' + encodeURIComponent(msg);
                    });
                });
            }
        }
        renderCart();
        $('#cartTable').addEventListener('click', function (e) {
            var b = e.target.closest ? e.target.closest('button') : null;
            if (!b) return;
            var items = cartGet();
            if (b.hasAttribute('data-q')) {
                var ix = +b.getAttribute('data-ix'), d = +b.getAttribute('data-q');
                if (items[ix]) { items[ix].qty = Math.max(1, (items[ix].qty || 1) + d); cartSet(items); renderCart(); }
            } else if (b.hasAttribute('data-del')) {
                items.splice(+b.getAttribute('data-del'), 1);
                cartSet(items); renderCart();
            }
        });
        var cc = $('#cartClear');
        if (cc) cc.addEventListener('click', function () { cartSet([]); renderCart(); });
    }

    /* ---------- Autocomplete pencarian (Roadmap #48) ---------- */
    function initSuggest(input, box) {
        if (!input || !box) return;
        var timer = null, cur = -1;
        function close() { box.hidden = true; box.innerHTML = ''; cur = -1; }
        function render(d) {
            var html = '', n = 0;
            (d.products || []).forEach(function (p) {
                html += '<a class="sg-item" href="' + esc(p.url) + '"><img src="' + esc(p.img) + '" width="34" height="34" loading="lazy" alt=""><span class="sg-txt"><b>' + esc(p.name) + '</b><small>' + esc(p.brand || '') + ' · ' + esc(p.sku) + '</small></span></a>';
                n++;
            });
            (d.categories || []).forEach(function (c) {
                html += '<a class="sg-cat" href="' + esc(c.url) + '">📁 ' + esc(c.name) + '</a>';
                n++;
            });
            box.innerHTML = html;
            box.hidden = n === 0;
            cur = -1;
        }
        input.addEventListener('input', function () {
            clearTimeout(timer);
            var q = input.value.trim();
            if (q.length < 2) { close(); return; }
            timer = setTimeout(function () {
                if (KB.staticSite) {                    /* demo static (GitHub Pages): index JSON lokal */
                    KB.staticSearch(q, render, close);
                    return;
                }
                fetch(KB.base + '/api/search?q=' + encodeURIComponent(q))
                    .then(function (r) { return r.json(); })
                    .then(render).catch(close);
            }, 250);
        });
        input.addEventListener('keydown', function (e) {
            if (box.hidden) return;
            var items = box.querySelectorAll('.sg-item,.sg-cat');
            if (!items.length) return;
            if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
                e.preventDefault();
                cur = e.key === 'ArrowDown' ? Math.min(cur + 1, items.length - 1) : Math.max(cur - 1, 0);
                for (var i = 0; i < items.length; i++) items[i].classList.toggle('on', i === cur);
            } else if (e.key === 'Enter' && cur >= 0 && items[cur]) {
                e.preventDefault();
                location.href = items[cur].getAttribute('href');
            } else if (e.key === 'Escape') close();
        });
        document.addEventListener('click', function (e) {
            if (!box.contains(e.target) && e.target !== input) close();
        });
    }
    /* Mode demo static: muat index pencarian lokal sekali (Roadmap #48) */
    if (KB.staticSite && !KB.staticSearch) {
        fetch(KB.base + '/assets/search-index.json')
            .then(function (r) { return r.json(); })
            .then(function (ix) {
                KB.staticSearch = function (q, render, close) {
                    var s = q.toLowerCase(), lg = KB.lang || 'id', out = [], cats = [];
                    ix.products.forEach(function (p) {
                        if (out.length < 6 && (p.n_id + ' ' + p.n_en + ' ' + p.n_zh + ' ' + (p.sku || '')).toLowerCase().indexOf(s) >= 0)
                            out.push({ name: p['n_' + lg] || p.n_id, url: KB.base + '/produk/' + p.slug + '.html', img: p.img, brand: p.brand, sku: p.sku });
                    });
                    ix.categories.forEach(function (c) {
                        if (cats.length < 2 && (c.n_id + ' ' + (c.n_en || '')).toLowerCase().indexOf(s) >= 0)
                            cats.push({ name: c['n_' + lg] || c.n_id, url: KB.base + '/kategori/' + c.slug + '.html' });
                    });
                    render({ products: out, categories: cats });
                };
            }).catch(function () {});
    }

    /* ---------- Wishlist favorit tanpa login (Roadmap #43) ---------- */
    var FKEY = 'sagara_fav_v1', RKEY = 'sagara_recent_v1';
    function favGet() { try { return JSON.parse(localStorage.getItem(FKEY)) || []; } catch (e) { return []; } }
    function favSet(v) { try { localStorage.setItem(FKEY, JSON.stringify(v.slice(0, 80))); } catch (e) { } favBadges(); }
    function favHas(sku) { return favGet().some(function (i) { return i.sku === sku; }); }
    function favBadges() {
        var n = favGet().length;
        $$('.fav-badge').forEach(function (b) { b.textContent = n > 99 ? '99+' : n; b.style.display = n ? 'inline-flex' : 'none'; });
        $$('[data-fav]').forEach(function (b) {
            var on = favHas(b.getAttribute('data-sku'));
            b.classList.toggle('on', on);
            var lbl = $('.fav-lbl', b);
            if (lbl && b.hasAttribute('data-toggle')) lbl.textContent = on ? (b.getAttribute('data-on') || '') : (b.getAttribute('data-off') || '');
        });
    }
    document.addEventListener('click', function (ev) {
        var b = ev.target.closest ? ev.target.closest('[data-fav]') : null;
        if (!b) return;
        var sku = b.getAttribute('data-sku'), list = favGet(), hit = false;
        for (var i = 0; i < list.length; i++) if (list[i].sku === sku) { list.splice(i, 1); hit = true; break; }
        if (!hit) {
            list.unshift({ sku: sku, slug: b.getAttribute('data-slug'), name: b.getAttribute('data-name'), img: b.getAttribute('data-img'), brand: b.getAttribute('data-brand') || '' });
            toast('♥ ' + (b.getAttribute('data-off') || 'OK'));
        } else {
            toast('✓ ' + (b.getAttribute('data-on') || 'OK'));
        }
        favSet(list);
    });
    favBadges();

    /* ---------- Perbandingan produk (Roadmap #32) — maks 3 SKU, localStorage ---------- */
    var CKEY2 = 'sagara_cmp_v1';
    var CMPL = {
        id: { add: 'Ditambahkan ke perbandingan', rm: 'Dihapus dari perbandingan', full: 'Maksimal 3 produk — hapus salah satu dulu',
              bar: 'Bandingkan', clear: 'Hapus semua', empty: 'Belum ada produk dibandingkan' },
        en: { add: 'Added to comparison', rm: 'Removed from comparison', full: 'Max 3 products — remove one first',
              bar: 'Compare', clear: 'Clear all', empty: 'Nothing to compare yet' },
        zh: { add: '已加入对比', rm: '已从对比中移除', full: '最多 3 个产品——请先移除一个',
              bar: '对比', clear: '清空', empty: '暂无对比产品' }
    };
    var CP = CMPL[KB.lang || 'id'] || CMPL.id;
    function cmpGet() { try { return JSON.parse(localStorage.getItem(CKEY2)) || []; } catch (e) { return []; } }
    function cmpSet(v) { try { localStorage.setItem(CKEY2, JSON.stringify(v.slice(0, 3))); } catch (e) { } cmpBar(); }
    function cmpHas(slug) { return cmpGet().some(function (i) { return i.slug === slug; }); }
    function cmpBar() {
        var list = cmpGet();
        var bar = $('#cmpBar');
        if (!bar) {
            if (!list.length) return;
            bar = document.createElement('div');
            bar.id = 'cmpBar';
            bar.className = 'cmp-bar';
            bar.innerHTML = '<a class="btn btn-wa btn-sm" href="' + (KB.base || '') + '/bandingkan' + (KB.staticSite ? '.html' : '') + '">⚖ ' +
                '<span class="cmp-n">' + list.length + '</span>/3 · ' + CP.bar + ' →</a>' +
                '<button class="btn btn-ghost btn-sm" type="button" data-cmp-clear>✕</button>';
            document.body.appendChild(bar);
        }
        var n = bar.querySelector('.cmp-n');
        if (n) n.textContent = list.length;
        bar.style.display = list.length ? 'flex' : 'none';
    }
    document.addEventListener('click', function (ev) {
        var b = ev.target.closest ? ev.target.closest('[data-cmp]') : null;
        if (b) {
            var slug = b.getAttribute('data-slug'), list = cmpGet(), hit = false;
            for (var i = 0; i < list.length; i++) if (list[i].slug === slug) { list.splice(i, 1); hit = true; break; }
            if (!hit) {
                if (list.length >= 3) { toast('⚖ ' + CP.full); return; }
                list.push({ slug: slug, name: b.getAttribute('data-name') || '' });
                toast('⚖ ' + CP.add);
            } else {
                toast('✓ ' + CP.rm);
            }
            cmpSet(list);
            b.classList.toggle('on', !hit);
            return;
        }
        var clr = ev.target.closest ? ev.target.closest('[data-cmp-clear]') : null;
        if (clr) { cmpSet([]); toast('✓ ' + CP.clear); var wrap = $('#cmpWrap'); if (wrap) wrap.hidden = true; var emp = $('#cmpEmpty'); if (emp) emp.hidden = false; }
    });
    $$('[data-cmp]').forEach(function (b) { b.classList.toggle('on', cmpHas(b.getAttribute('data-slug'))); });
    cmpBar();

    /* Halaman /bandingkan (Roadmap #32): render tabel spesifikasi dari API v1.
       Demo statis (GitHub Pages) tidak punya API dinamis → tampilkan pesan. */
    var cmpWrap = $('#cmpWrap');
    if (cmpWrap) {
        var cmpList = cmpGet();
        if (KB.staticSite) {
            var cs0 = $('#cmpEmpty');
            if (cs0) cs0.querySelector('p').textContent = CP.empty + ' (API tersedia di situs dinamis)';
            if (cs0) cs0.hidden = false;
        } else if (!cmpList.length) {
            var ce0 = $('#cmpEmpty');
            if (ce0) ce0.hidden = false;
        } else {
            Promise.all(cmpList.map(function (it) {
                return fetch((KB.base || '') + '/api/v1/produk/' + encodeURIComponent(it.slug) + '.json')
                    .then(function (r) { return r.ok ? r.json() : null; })
                    .catch(function () { return null; });
            })).then(function (rows) {
                var items = rows.filter(Boolean);
                if (!items.length) { var e2 = $('#cmpEmpty'); if (e2) e2.hidden = false; return; }
                cmpWrap.hidden = false;
                var e3 = $('#cmpEmpty'); if (e3) e3.hidden = true;
                /* union kunci spesifikasi di seluruh produk */
                var keys = [];
                items.forEach(function (p) {
                    Object.keys(p.specs || {}).forEach(function (k) { if (keys.indexOf(k) < 0) keys.push(k); });
                });
                var html = '<thead><tr><th style="min-width:140px">' + CP.bar + '</th>';
                items.forEach(function (p) {
                    html += '<th><a href="' + prodUrl(p.slug) + '" style="display:block;text-align:center">' +
                        (p.image ? '<img src="' + p.image + '" alt="" width="120" height="90" loading="lazy" style="border-radius:10px;object-fit:cover">' : '') +
                        '<br>' + esc(p.name) + '<br><span class="muted small">' + esc(p.brand || '') + '</span></a></th>';
                });
                html += '</tr></thead><tbody>';
                var rowFn = function (label, cells) {
                    html += '<tr><th>' + label + '</th>';
                    cells.forEach(function (c) { html += '<td>' + (c === '' || c === undefined ? '—' : c) + '</td>'; });
                    html += '</tr>';
                };
                rowFn('SKU', items.map(function (p) { return esc(p.sku || '-'); }));
                rowFn('Stok', items.map(function (p) {
                    var av = p.availability === 'habis' ? '❌ Habis' : (p.availability === 'preorder' ? '🕒 Pre-Order' : '✅ Ready');
                    return av;
                }));
                keys.forEach(function (k) {
                    rowFn(esc(k.replace(/-/g, ' ')), items.map(function (p) { return esc(String((p.specs || {})[k] || '')); }));
                });
                rowFn('', items.map(function (p) {
                    var txt = KB.lang === 'en' ? 'Ask price via WhatsApp' : (KB.lang === 'zh' ? '通过 WhatsApp 询价' : 'Tanya harga via WhatsApp');
                    return '<a class="btn btn-wa btn-sm" target="_blank" rel="noopener" href="https://wa.me/' + esc(KB.waNumber || '') + '?text=' + encodeURIComponent(waTextFor(p)) + '">💬 ' + txt + '</a>';
                }));
                html += '</tbody>';
                $('#cmpTable').innerHTML = html;
            });
        }
    }

    /* ---------- Kartu mini klien utk favorit & baru dilihat ---------- */
    var TL = {
        id: { ask: '💬 Tanya Harga', ok: 'Ditambahkan ke keranjang' },
        en: { ask: '💬 Ask Price', ok: 'Added to cart' },
        zh: { ask: '💬 询价', ok: '已加入清单' }
    };
    var TT = TL[KB.lang || 'id'] || TL.id;
    function prodUrl(slug) { return (KB.base || '') + '/produk/' + encodeURIComponent(slug) + (KB.staticSite ? '.html' : ''); }
    function waTextFor(it) {
        var lg = KB.lang || 'id', nm = it.name || '', sk = it.sku || '-';
        if (lg === 'en') return "Hello SENTRA SAGARA KLIMA, I want to ask about: " + nm + " (SKU " + sk + "). Is it in stock? Please send me your best quotation.";
        if (lg === 'zh') return "您好 SENTRA SAGARA KLIMA，我想咨询产品：" + nm + "（SKU " + sk + "）。请问有现货吗？请给我最优惠的报价。";
        return "Halo SENTRA SAGARA KLIMA, saya tertarik produk: " + nm + " (SKU " + sk + "). Apakah ready stok? Mohon penawaran terbaiknya.";
    }
    function miniCard(it) {
        var u1 = prodUrl(it.slug);
        var img = it.img || ((KB.base || '') + '/assets/img/placeholder.webp');
        return '<article class="p-card in">' +
            '<a class="p-media" href="' + esc(u1) + '">' +
            '<img src="' + esc(img) + '" alt="' + esc(it.name) + ' — ilustrasi produk" loading="lazy" decoding="async" width="400" height="300">' +
            (it.brand ? '<span class="p-brand">' + esc(it.brand) + '</span>' : '') + '</a>' +
            '<div class="p-body"><h3><a href="' + esc(u1) + '">' + esc(it.name) + '</a></h3>' +
            '<div class="p-meta"><span class="mono">SKU: ' + esc(it.sku || '-') + '</span></div>' +
            '<div class="p-actions">' +
            '<a class="btn btn-wa btn-sm" target="_blank" rel="noopener" href="https://wa.me/' + esc(KB.waNumber || '') + '?text=' + encodeURIComponent(waTextFor(it)) + '">' + TT.ask + '</a>' +
            '<button class="btn btn-cart btn-sm" type="button" data-add data-sku="' + esc(it.sku || '') + '" data-slug="' + esc(it.slug) + '" data-name="' + esc(it.name) + '" data-img="' + esc(img) + '" data-ok="' + esc(TT.ok) + '" aria-label="🧺">🧺</button>' +
            '<button class="btn btn-ghost btn-sm fav-mini on" type="button" data-fav data-sku="' + esc(it.sku || '') + '" data-slug="' + esc(it.slug) + '" data-name="' + esc(it.name) + '" data-img="' + esc(img) + '" aria-label="♥">♥</button>' +
            '</div></div></article>';
    }

    /* ---------- Halaman /favorit (Roadmap #43) ---------- */
    function favIndex(slugs, cb) {
        if (KB.staticSite) {
            fetch((KB.base || '') + '/assets/search-index.json')
                .then(function (r) { return r.json(); })
                .then(function (ix) {
                    var map = {};
                    (ix.products || []).forEach(function (p) {
                        if (slugs.indexOf(p.slug) >= 0) map[p.slug] = { slug: p.slug, name: p['n_' + (KB.lang || 'id')] || p.n_id, sku: p.sku, brand: p.brand || '', img: p.img };
                    });
                    cb(map);
                }).catch(function () { cb({}); });
        } else {
            fetch((KB.base || '') + '/api/produk?slugs=' + encodeURIComponent(slugs.join(',')))
                .then(function (r) { return r.json(); })
                .then(function (d) {
                    var map = {};
                    (d.products || []).forEach(function (p) { map[p.slug] = p; });
                    cb(map);
                }).catch(function () { cb({}); });
        }
    }
    var favGrid = $('#favGrid');
    if (favGrid) {
        var favList = favGet();
        if (!favList.length) {
            var fe0 = $('#favEmpty');
            if (fe0) fe0.hidden = false;
        } else {
            favIndex(favList.map(function (i) { return i.slug; }), function (map) {
                var html = '', n = 0;
                favList.forEach(function (it) { html += miniCard(map[it.slug] || it); n++; });
                favGrid.innerHTML = html;
                if (!n) { favGrid.hidden = true; var fe = $('#favEmpty'); if (fe) fe.hidden = false; }
                favBadges();
            });
        }
    }

    /* ---------- Baru dilihat (Roadmap #44) ---------- */
    var rw = $('#recentWrap');
    if (rw) {
        var curIt = { sku: rw.getAttribute('data-sku'), slug: rw.getAttribute('data-slug'), name: rw.getAttribute('data-name'), img: rw.getAttribute('data-img'), brand: rw.getAttribute('data-brand') || '' };
        var recLs = [];
        try { recLs = JSON.parse(localStorage.getItem(RKEY)) || []; } catch (e) { }
        var others = recLs.filter(function (i) { return i.sku !== curIt.sku; }).slice(0, 6);
        recLs = [curIt].concat(recLs.filter(function (i) { return i.sku !== curIt.sku; })).slice(0, 12);
        try { localStorage.setItem(RKEY, JSON.stringify(recLs)); } catch (e) { }
        if (others.length) {
            var rsec = $('#recentSec');
            if (rsec) rsec.hidden = false;
            var rhtml = '';
            others.forEach(function (it) { rhtml += miniCard(it); });
            rw.innerHTML = rhtml;
        }
    }

    /* ---------- Share: produk & filter katalog (Roadmap #86 & #49) ---------- */
    $$('[data-share]').forEach(function (b) {
        b.addEventListener('click', function () {
            var url = b.getAttribute('data-url') || location.href;
            var title = b.getAttribute('data-title') || document.title;
            if (navigator.share) {
                navigator.share({ title: title, url: url }).catch(function () { });
            } else if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(url).then(function () { toast(b.getAttribute('data-ok') || '✓'); }).catch(function () { window.prompt('', url); });
            } else {
                window.prompt('', url);
            }
        });
    });

    /* ---------- Skeleton loading grid (Roadmap #50) ---------- */
    var skel = $('#gridSkeleton');
    if (skel) {
        var showSkel = function () {
            var grid = $('.catalog-main .p-grid:not(.grid-skeleton)');
            if (grid) grid.style.visibility = 'hidden';
            var pag = $('.pagination');
            if (pag) pag.style.visibility = 'hidden';
            skel.hidden = false;
        };
        var fform = $('#filterForm');
        if (fform) fform.addEventListener('submit', showSkel);
        $$('.filter-box select').forEach(function (el) { el.addEventListener('change', showSkel); });
        $$('.pagination a').forEach(function (a) { a.addEventListener('click', showSkel); });
    }

    initSuggest($('#dq'), $('#suggest'));
    $$('.m-search').forEach(function (f) {
        var inp = f.querySelector('input[name="q"]');
        if (inp) {
            var sbox = document.createElement('div');
            sbox.className = 'suggest';
            f.appendChild(sbox);
            initSuggest(inp, sbox);
        }
    });

    /* ---------- GA4 ecommerce events (Roadmap #62) ----------
       dataLayer-only (gtag sudah dimuat layout bila ga4_id terisi).
       TANPA field harga — kebijakan tanpa harga publik.
       add_to_cart tidak ada (tanpa checkout) → diganti contact_click WA. */
    var GA = KB.ga || null;
    var gaPush = function (name, params) {
        /* gtag() didefinisikan layout saat GA4 aktif; fallback push dataLayer mentah */
        if (typeof window.gtag === 'function') {
            window.gtag('event', name, params || {});
        } else if (window.dataLayer) {
            window.dataLayer.push(Object.assign({ event: name }, params || {}));
        }
    };
    if (GA && GA.event) {
        gaPush(GA.event, { items: GA.items || [] });
    }
    /* contact_click: semua tautan WhatsApp (wa.me / api.whatsapp / btn-wa) */
    var waSel = 'a[href*="wa.me"], a[href*="api.whatsapp.com"], .btn-wa, .wa-float';
    document.addEventListener('click', function (e) {
        var t = e.target && e.target.closest ? e.target.closest(waSel) : null;
        if (!t || !window.dataLayer) return;
        var href = t.getAttribute('href') || '';
        var sku = (t.closest('[data-sku], .pd-info') && (t.closest('[data-sku], .pd-info').getAttribute('data-sku') || document.getElementById('waBtn') && document.getElementById('waBtn').getAttribute('data-sku'))) || '';
        gaPush('contact_click', {
            channel: 'whatsapp',
            item_id: sku || undefined,
            page_path: location.pathname,
            link_url: href.indexOf('http') === 0 ? undefined : href
        });
    }, { capture: true });
    /* search: submit form pencarian */
    $$('form').forEach(function (f) {
        var q = f.querySelector('input[name="q"]');
        if (!q) return;
        f.addEventListener('submit', function () {
            if (!window.dataLayer || !q.value.trim()) return;
            gaPush('search', { search_term: q.value.trim().slice(0, 100) });
        }, { capture: true });
    });
    /* generate_lead: submit form kontak */
    var leadForm = $('#contactForm');
    if (leadForm && window.dataLayer) {
        leadForm.addEventListener('submit', function () { gaPush('generate_lead', { form: 'kontak' }); });
    }

    /* ---------- Heatmap-lite (Roadmap #67) ----------
       Telemetri first-party TANPA PII: tanpa IP/UA/cookie.
       Scroll depth (milestone 25/50/75/100) + klik (x,y % dokumen).
       Kirim via sendBeacon (fallback fetch keepalive) ke /api/heat. */
    if (KB.heat && !KB.staticSite) {
        (function () {
            var hq = [], sent = 0, flushed = false;
            var H = KB.base || '';
            var queue = function (kind, val) {
                if (sent >= 35) return;               /* batas per pageview */
                hq.push({ path: location.pathname, kind: kind, val: val });
                sent++;
                if (hq.length >= 8) flush();
            };
            var flush = function () {
                if (!hq.length) return;
                var body = JSON.stringify({ events: hq.splice(0, 40) });
                if (navigator.sendBeacon && navigator.sendBeacon(H + '/api/heat', new Blob([body], { type: 'application/json' }))) {
                    return;
                }
                try { fetch(H + '/api/heat', { method: 'POST', body: body, keepalive: true, headers: { 'Content-Type': 'application/json' } }); } catch (err) { }
            };
            /* scroll milestone */
            var mile = [25, 50, 75, 100], hit = {}, lastPct = 0;
            var onScr = function () {
                var h = document.documentElement;
                var max = (h.scrollHeight - h.clientHeight) || 1;
                var pct = Math.min(100, Math.round(((h.scrollTop || document.body.scrollTop) / max) * 100));
                lastPct = pct;
                mile.forEach(function (m) {
                    if (pct >= m && !hit[m]) { hit[m] = 1; queue('scroll', String(m)); }
                });
            };
            document.addEventListener('scroll', onScr, { passive: true });
            /* klik: posisi % terhadap dokumen (bukan viewport) */
            document.addEventListener('click', function (e) {
                var dw = document.documentElement.scrollWidth || document.body.scrollWidth || 1;
                var dh = document.documentElement.scrollHeight || document.body.scrollHeight || 1;
                var x = Math.min(99, Math.max(0, Math.round((e.pageX / dw) * 100)));
                var y = Math.min(99, Math.max(0, Math.round((e.pageY / dh) * 100)));
                queue('click', x + ',' + y);
            }, { capture: true });
            /* flush saat halaman ditinggalkan + interval ringan */
            var flushOnce = function () {
                if (flushed) return;
                flushed = true;
                onScr();
                flush();
            };
            window.addEventListener('pagehide', flushOnce);
            document.addEventListener('visibilitychange', function () {
                if (document.visibilityState === 'hidden') flushOnce();
            });
            setInterval(flush, 8000);
        })();
    }

    /* ---------- Pengunjung live (v1.17.0 KUNTUL EMAS) ----------
       Badge footer: 🔴 N orang online · 👥 N pengunjung hari ini.
       Data dari /api/kunjungan/live (agregat tanpa PII), refresh 60 dtk.
       Hormat Do Not Track browser: badge tidak diisi bila DNT aktif. */
    if (KB.visits && KB.liveBadge && !KB.staticSite) {
        (function () {
            var el = document.getElementById('kunjunganBadge');
            if (!el || navigator.doNotTrack === '1') return;
            var lblOn = KB.lang === 'zh' ? '人在线' : (KB.lang === 'en' ? 'online now' : 'orang online');
            var lblToday = KB.lang === 'zh' ? '今日访客' : (KB.lang === 'en' ? 'visitors today' : 'pengunjung hari ini');
            var load = function () {
                fetch((KB.base || '') + '/api/kunjungan/live', { headers: { 'Accept': 'application/json' } })
                    .then(function (r) { return r.json(); })
                    .then(function (d) {
                        if (!d || d.ok !== true) return;
                        el.textContent = '🔴 ' + d.online + ' ' + lblOn + ' · 👥 ' + d.today + ' ' + lblToday;
                        el.hidden = false;
                    }).catch(function () { });
            };
            load();
            setInterval(load, 60000);
        })();
    }

    /* ---------- Tab login/daftar portal reseller (Roadmap #97) ---------- */
    $$('.res-tab').forEach(function (tab) {
        tab.addEventListener('click', function () {
            $$('.res-tab').forEach(function (x) { x.classList.remove('active'); });
            $$('.res-form').forEach(function (x) { x.classList.remove('active'); });
            tab.classList.add('active');
            var form = $('.res-form[data-rform="' + tab.getAttribute('data-rtab') + '"]');
            if (form) form.classList.add('active');
        });
    });
})();
