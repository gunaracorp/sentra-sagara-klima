/* SSK v2.0 — static-v2.js: Aurora-2 engine + Super Tools (vanilla, tanpa library) */
(function () {
  'use strict';
  var d = document, PREFIX = '/sentra-sagara-klima';
  var PAGE = d.body.getAttribute('data-page') || '';
  var RM = matchMedia('(prefers-reduced-motion: reduce)').matches;
  var FINE = matchMedia('(pointer: fine)').matches;

  /* ---------- 11. THEME ---------- */
  function applyTheme(t) {
    d.documentElement.setAttribute('data-theme', t);
    localStorage.setItem('ssk_theme', t);
    var m = d.querySelector('meta[name="theme-color"]');
    if (m) m.setAttribute('content', t === 'light' ? '#f2f6fc' : '#050b14');
  }
  var saved = localStorage.getItem('ssk_theme');
  if (!saved) saved = matchMedia('(prefers-color-scheme: light)').matches ? 'light' : 'dark';
  applyTheme(saved);
  var tBtn = d.getElementById('themeToggle');
  if (tBtn) tBtn.addEventListener('click', function () {
    applyTheme(d.documentElement.getAttribute('data-theme') === 'light' ? 'dark' : 'light');
  });

  /* ---------- 1. SCROLL PROGRESS ---------- */
  var bar = d.getElementById('progressBar');
  if (bar && !RM) {
    var tick = false;
    addEventListener('scroll', function () {
      if (tick) return; tick = true;
      requestAnimationFrame(function () {
        var h = d.documentElement.scrollHeight - innerHeight;
        bar.style.transform = 'scaleX(' + (h > 0 ? scrollY / h : 0) + ')';
        tick = false;
      });
    }, { passive: true });
  }

  /* ---------- 2. CURSOR SPOTLIGHT ---------- */
  var glow = d.querySelector('.cursor-glow');
  if (glow && FINE && !RM && innerWidth > 900) {
    d.body.classList.add('glow-on');
    var gx = innerWidth / 2, gy = innerHeight / 2, tx = gx, ty = gy, running = false;
    addEventListener('pointermove', function (e) { tx = e.clientX; ty = e.clientY; if (!running) { running = true; requestAnimationFrame(loopGlow); } }, { passive: true });
    function loopGlow() {
      gx += (tx - gx) * .12; gy += (ty - gy) * .12;
      glow.style.transform = 'translate(' + gx + 'px,' + gy + 'px)';
      running = false;
    }
  }

  /* ---------- 9. SNOWFALL (hemat: pause di hidden, off mobile kecil) ---------- */
  var cv = d.getElementById('snowCanvas');
  if (cv && !RM && innerWidth > 560) {
    var ctx = cv.getContext('2d'), W, H, flakes = [], raf = null;
    function size() {
      W = cv.width = innerWidth * (devicePixelRatio > 1 ? 1 : 1);
      H = cv.height = innerHeight;
    }
    size(); addEventListener('resize', size);
    for (var i = 0; i < 35; i++) flakes.push({
      x: Math.random() * innerWidth, y: Math.random() * innerHeight,
      r: .8 + Math.random() * 2.2, v: .25 + Math.random() * .8,
      s: Math.random() * Math.PI * 2, o: .12 + Math.random() * .3
    });
    function draw() {
      ctx.clearRect(0, 0, W, H);
      ctx.fillStyle = '#bfe9ff';
      for (var f of flakes) {
        f.y += f.v; f.s += .01; f.x += Math.sin(f.s) * .3;
        if (f.y > H + 5) { f.y = -5; f.x = Math.random() * innerWidth; }
        ctx.globalAlpha = f.o;
        ctx.beginPath(); ctx.arc(f.x, f.y, f.r, 0, 7); ctx.fill();
      }
      ctx.globalAlpha = 1;
      raf = requestAnimationFrame(draw);
    }
    d.addEventListener('visibilitychange', function () {
      if (d.hidden) { cancelAnimationFrame(raf); raf = null; }
      else if (!raf) draw();
    });
    draw();
  }

  /* ---------- 3. 3D TILT KARTU ---------- */
  if (FINE && !RM) {
    d.addEventListener('pointermove', function (e) {
      var c = e.target.closest && e.target.closest('.card');
      if (!c) return;
      var r = c.getBoundingClientRect();
      if (e.clientX < r.left || e.clientX > r.right || e.clientY < r.top || e.clientY > r.bottom) return;
      var px = (e.clientX - r.left) / r.width - .5, py = (e.clientY - r.top) / r.height - .5;
      c.style.transform = 'perspective(700px) rotateX(' + (-py * 6).toFixed(2) + 'deg) rotateY(' + (px * 6).toFixed(2) + 'deg) translateY(-2px)';
    }, { passive: true });
    d.addEventListener('pointerout', function (e) {
      var c = e.target.closest && e.target.closest('.card');
      if (c) c.style.transform = '';
    }, { passive: true });
  }

  /* ---------- 6. STAGGER REVEAL ---------- */
  ['.grid', '.art-grid', '.cat-grid', '.tool-strip', '.faq', '.values'].forEach(function (sel) {
    d.querySelectorAll(sel).forEach(function (g) {
      Array.prototype.forEach.call(g.children, function (el, i) {
        el.style.transitionDelay = (Math.min(i, 9) * 55) + 'ms';
      });
    });
  });

  /* ---------- 8. TYPEWRITER ROTASI ---------- */
  var rot = d.getElementById('typeRot');
  if (rot && !RM) {
    var phrases = ['Produk 100% original & bergaransi resmi', 'Kirim ke 38 provinsi — packing aman',
      'Harga grosir untuk tukang & kontraktor', 'Konsultasi teknis gratis sebelum order', 'CS respons cepat di WhatsApp'];
    var pi = 0, ci = 0, del = false;
    (function typeLoop() {
      var p = phrases[pi];
      rot.textContent = p.slice(0, ci);
      if (!del && ci < p.length) { ci++; setTimeout(typeLoop, 42); }
      else if (!del && ci === p.length) { del = true; setTimeout(typeLoop, 2200); }
      else if (del && ci > 0) { ci--; setTimeout(typeLoop, 18); }
      else { del = false; pi = (pi + 1) % phrases.length; setTimeout(typeLoop, 260); }
    })();
  } else if (rot) rot.textContent = 'Produk 100% original & bergaransi resmi';

  /* ---------- 30. PREFETCH SAAT HOVER ---------- */
  var pre = new Set();
  d.addEventListener('mouseover', function (e) {
    var a = e.target.closest && e.target.closest('a[href^="' + PREFIX + '"]');
    if (!a || pre.has(a.href)) return;
    pre.add(a.href);
    var l = d.createElement('link'); l.rel = 'prefetch'; l.href = a.href; l.as = 'document';
    d.head.appendChild(l);
  }, { passive: true });

  /* ---------- 26. SERVICE WORKER ---------- */
  if ('serviceWorker' in navigator && location.protocol === 'https:' && location.host.indexOf('github.io') !== -1) {
    navigator.serviceWorker.register(PREFIX + '/sw.js').catch(function () { });
  }

  /* ============ DATA SHARED (products.json cache) ============ */
  var CACHE = null;
  function getProducts() {
    if (CACHE) return Promise.resolve(CACHE);
    return fetch(PREFIX + '/data/products.json').then(function (r) { return r.json(); }).then(function (j) { CACHE = j; return j; });
  }
  function rp(n) { return n ? 'Rp ' + n.toLocaleString('id-ID') : ''; }

  /* ---------- 17. COMPARE (bandingkan) ---------- */
  var CMP_KEY = 'ssk_compare';
  function cmp() { try { return JSON.parse(localStorage.getItem(CMP_KEY) || '[]'); } catch (e) { return []; } }
  function saveCmp(c) { localStorage.setItem(CMP_KEY, JSON.stringify(c.slice(0, 4))); cmpBar(); }
  function cmpBar() {
    var c = cmp(), b = d.getElementById('cmpBar');
    if (!b || PAGE === 'bandingkan') { if (b) b.hidden = PAGE !== 'bandingkan' ? false : true; return; }
    if (!c.length) { b.classList.remove('show'); return; }
    b.innerHTML = '<div class="cmp-thumbs">' + c.map(function (i) { return '<img src="' + i.img + '" alt="">'; }).join('') + '</div>' +
      '<div class="cmp-info"><b>' + c.length + '/4 produk</b><small style="display:block;color:var(--dim)">siap dibandingkan</small></div>' +
      '<a class="btn btn-primary btn-sm" href="' + PREFIX + '/bandingkan/">⇄ Bandingkan</a>' +
      '<button class="cmp-x" id="cmpClear" aria-label="Bersihkan">✕</button>';
    b.classList.add('show');
    var x = d.getElementById('cmpClear');
    if (x) x.addEventListener('click', function () { saveCmp([]); });
  }
  window.addEventListener('DOMContentLoaded', cmpBar);
  if (PAGE === 'bandingkan') {
    var box = d.getElementById('cmpBox');
    function renderCmp() {
      var c = cmp();
      if (!c.length) {
        box.innerHTML = '<div class="empty"><span class="empty-ic">⇄</span><h2>Belum ada produk dipilih</h2><p>Klik tombol <b>⇄</b> di kartu produk (maksimal 4), lalu kembali ke sini.</p><a class="btn btn-primary" href="' + PREFIX + '/katalog/">Buka Katalog</a></div>';
        return;
      }
      getProducts().then(function (data) {
        var byId = {}; data.forEach(function (p) { byId[p.id] = p; });
        var items = c.map(function (i) { return byId[i.id] || i; });
        var keys = {};
        items.forEach(function (p) { for (var k in (p.specs || {})) keys[k] = 1; });
        var keysArr = Object.keys(keys).slice(0, 14);
        function label(k) { return k.replace(/[-_]/g, ' ').replace(/\b\w/g, function (c2) { return c2.toUpperCase(); }); }
        var best = {}, bk = 'price';
        var withPrice = items.filter(function (p) { return p.price; });
        if (withPrice.length) best.price = Math.min.apply(null, withPrice.map(function (p) { return p.price; }));
        var html = '<div class="cmp-table-wrap"><table class="cmp-table"><thead><tr><th></th>' +
          items.map(function (p) {
            return '<th><img src="' + p.img + '" alt=""><div><b>' + p.name + '</b><br><small style="color:var(--dim)">' + (p.brandName || p.brand || '') + '</small></div>' +
              '<div style="margin-top:6px"><b style="color:var(--acc)">' + rp(p.price) + '</b> <button class="cmp-x" data-crm="' + p.id + '" aria-label="Hapus">✕</button></div></th>';
          }).join('') + '</tr></thead><tbody>';
        keysArr.forEach(function (k) {
          html += '<tr><th>' + label(k) + '</th>' + items.map(function (p) {
            return '<td>' + ((p.specs || {})[k] || '<span style="color:var(--dim)">—</span>') + '</td>';
          }).join('') + '</tr>';
        });
        html += '<tr><th>Harga</th>' + items.map(function (p) {
          return '<td><b class="' + (p.price && p.price === best.price && items.length > 1 ? 'hl' : '') + '">' + (rp(p.price) || 'Hubungi CS') + '</b></td>';
        }).join('') + '</tr>';
        html += '<tr><th>Aksi</th>' + items.map(function (p) {
          return '<td><a class="btn btn-primary btn-sm" href="' + (p.url || PREFIX + '/produk/' + p.id + '/') + '">Detail →</a></td>';
        }).join('') + '</tr></tbody></table></div>' +
          '<p style="color:var(--dim);font-size:13px;margin-top:10px">💡 <b style="color:var(--acc)">Hijau</b> = harga terendah. Maksimal 4 produk per pembandingan.</p>';
        box.innerHTML = html;
        box.querySelectorAll('[data-crm]').forEach(function (b) {
          b.addEventListener('click', function () { saveCmp(cmp().filter(function (i) { return i.id !== b.dataset.crm; })); renderCmp(); });
        });
      });
    }
    renderCmp();
  }
  /* inject tombol ⇄ ke kartu (delegasi + observer untuk grid client-side) */
  function injectCmpBtn(card) {
    if (card.querySelector('.cmp-btn') || PAGE === 'bandingkan') return;
    var add = card.querySelector('[data-add-cart]');
    if (!add) return;
    var b = d.createElement('button');
    b.type = 'button'; b.className = 'btn btn-ghost btn-sm cmp-btn';
    b.textContent = '⇄'; b.title = 'Tambahkan ke pembanding';
    b.addEventListener('click', function () {
      var c = cmp();
      var item = { id: add.dataset.id, name: add.dataset.name, price: parseInt(add.dataset.price, 10) || 0, img: add.dataset.img, brand: (card.querySelector('.card-brand') || {}).textContent || '' };
      if (c.find(function (i) { return i.id === item.id; })) { saveCmp(c.filter(function (i) { return i.id !== item.id; })); b.textContent = '⇄'; return; }
      if (c.length >= 4) { var t = d.getElementById('toast'); if (t) { t.textContent = 'Maksimal 4 produk — hapus salah satu dulu'; t.className = 'toast show err'; setTimeout(function () { t.className = 'toast'; }, 3000); return; } }
      c.push(item); saveCmp(c); b.textContent = '✓';
      var t2 = d.getElementById('toast'); if (t2) { t2.textContent = 'Ditambahkan ke pembanding ⇄'; t2.className = 'toast show'; setTimeout(function () { t2.className = 'toast'; }, 2500); }
    });
    add.parentElement.appendChild(b);
  }
  d.querySelectorAll('.card').forEach(injectCmpBtn);
  if ('MutationObserver' in window) {
    var gw = d.getElementById('gridWrap');
    if (gw) new MutationObserver(function () { gw.querySelectorAll('.card').forEach(injectCmpBtn); }).observe(gw, { childList: true });
  }

  /* ---------- 18. QUICK VIEW ---------- */
  var qv = d.getElementById('qvModal');
  function openQV(id) {
    getProducts().then(function (data) {
      var p = null;
      for (var i = 0; i < data.length; i++) if (data[i].id === id) { p = data[i]; break; }
      if (!p) return;
      var specHtml = Object.keys(p.specs || {}).slice(0, 6).map(function (k) {
        return '<dt>' + k.replace(/[-_]/g, ' ').replace(/\b\w/g, function (c) { return c.toUpperCase(); }) + '</dt><dd>' + p.specs[k] + '</dd>';
      }).join('');
      d.getElementById('qvBody').innerHTML =
        '<div class="qv-in"><img src="' + p.img + '" alt="' + p.name + '">' +
        '<div class="qv-side"><span class="card-brand">' + p.brandName + '</span><h3>' + p.name + '</h3>' +
        '<div class="prod-price"><strong style="font-size:24px;color:var(--acc)">' + (rp(p.price) || 'Hubungi CS') + '</strong></div>' +
        '<dl class="qv-specs">' + specHtml + '</dl>' +
        '<div class="qv-actions"><a class="btn btn-primary" href="' + p.url + '">Detail Lengkap →</a>' +
        '<button type="button" class="btn btn-ghost" data-add-cart data-id="' + p.id + '" data-name="' + p.name.replace(/"/g, '&quot;') + '" data-price="' + p.price + '" data-img="' + p.img + '">🛒 Keranjang</button>' +
        '<button type="button" class="btn btn-ghost cmp-btn-qv">⇄ Bandingkan</button></div></div></div>';
      qv.hidden = false; d.body.style.overflow = 'hidden';
      var cb = qv.querySelector('.cmp-btn-qv');
      cb.addEventListener('click', function () {
        var c = cmp();
        if (!c.find(function (i) { return i.id === p.id; })) { c.push({ id: p.id, name: p.name, price: p.price, img: p.img, brand: p.brandName }); saveCmp(c); }
        closeQV();
        location.href = PREFIX + '/bandingkan/';
      });
    });
  }
  function closeQV() { qv.hidden = true; d.body.style.overflow = ''; }
  if (qv) {
    d.addEventListener('click', function (e) {
      var qb = e.target.closest && e.target.closest('.qv-btn');
      if (qb) { e.preventDefault(); openQV(qb.dataset.id); }
    });
    qv.addEventListener('click', function (e) {
      if (e.target.classList.contains('qv-backdrop') || e.target.classList.contains('qv-close')) closeQV();
    });
    d.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !qv.hidden) closeQV(); });
  }
  /* inject tombol 👁 ke kartu */
  function injectQvBtn(card) {
    if (card.querySelector('.qv-btn')) return;
    var add = card.querySelector('[data-add-cart]');
    if (!add) return;
    var b = d.createElement('button');
    b.type = 'button'; b.className = 'btn btn-ghost btn-sm qv-btn';
    b.textContent = '👁'; b.title = 'Lihat cepat'; b.dataset.id = add.dataset.id;
    add.parentElement.appendChild(b);
  }
  d.querySelectorAll('.card').forEach(injectQvBtn);
  if ('MutationObserver' in window) {
    var gw2 = d.getElementById('gridWrap');
    if (gw2) new MutationObserver(function () { gw2.querySelectorAll('.card').forEach(injectQvBtn); }).observe(gw2, { childList: true });
  }

  /* ---------- 19. COMMAND PALETTE Ctrl+K ---------- */
  var ck = d.getElementById('cmdk');
  if (ck) {
    var ckIn = d.getElementById('cmdkInput'), ckList = d.getElementById('cmdkList');
    var ENTRIES = null, cur = 0, shown = [];
    function loadEntries() {
      if (ENTRIES) return Promise.resolve(ENTRIES);
      return Promise.all([
        getProducts(),
        fetch(PREFIX + '/data/pages.json').then(function (r) { return r.json(); }).catch(function () { return []; })
      ]).then(function (res) {
        var pages = res[1].map(function (p) { return { kind: p.k || 'Halaman', name: p.t, url: p.u, meta: '' }; });
        var prods = res[0].map(function (p) { return { kind: 'Produk', name: p.name, url: p.url, img: p.img, price: p.price, meta: p.brandName }; });
        var acts = [
          { kind: 'Aksi', name: '🌗 Ganti tema gelap/terang', act: 'theme' },
          { kind: 'Aksi', name: '⇄ Buka pembanding produk', url: PREFIX + '/bandingkan/' },
          { kind: 'Aksi', name: '🧮 Kalkulator BTU/PK', url: PREFIX + '/kalkulator/' },
          { kind: 'Aksi', name: '❓ Pusat FAQ', url: PREFIX + '/faq/' }
        ];
        ENTRIES = acts.concat(pages, prods);
        return ENTRIES;
      });
    }
    function fuzzy(q, s) {
      q = q.toLowerCase(); s = s.toLowerCase();
      if (s.indexOf(q) !== -1) return 100 - s.indexOf(q);
      var ti = 0, score = 0;
      for (var c of q) {
        var idx = s.indexOf(c, ti);
        if (idx === -1) return -1;
        score += idx === ti ? 3 : 1; ti = idx + 1;
      }
      return score;
    }
    function renderCK() {
      var q = ckIn.value.trim();
      var list = ENTRIES || [];
      if (q) list = list.map(function (e) { return { e: e, s: fuzzy(q, e.name) }; })
        .filter(function (x) { return x.s >= 0; })
        .sort(function (a, b) { return b.s - a.s; }).slice(0, 12)
        .map(function (x) { return x.e; });
      else list = list.slice(0, 8);
      shown = list; cur = 0;
      ckList.innerHTML = list.length ? list.map(function (e, i) {
        return '<a class="cmdk-item' + (i === 0 ? ' on' : '') + '" data-i="' + i + '" href="' + (e.url || '#') + '">' +
          (e.img ? '<img src="' + e.img + '" alt="">' : '') +
          '<span class="ck-txt"><span class="ck-name">' + e.name + '</span>' + (e.meta ? '<span class="ck-meta">' + e.meta + '</span>' : '') + '</span>' +
          (e.price ? '<span class="ck-price">' + rp(e.price) + '</span>' : '') +
          '<span class="ck-kind">' + e.kind + '</span></a>';
      }).join('') : '<div class="cmdk-empty">Tidak ketemu — coba kata kunci lain 🔍</div>';
      Array.prototype.forEach.call(ckList.querySelectorAll('.cmdk-item'), function (el, i) {
        el.addEventListener('click', function (ev) {
          var e = shown[i];
          if (e && e.act === 'theme') { ev.preventDefault(); applyTheme(d.documentElement.getAttribute('data-theme') === 'light' ? 'dark' : 'light'); closeCK(); }
        });
        el.addEventListener('mousemove', function () { setCur(i); });
      });
    }
    function setCur(i) {
      cur = i;
      ckList.querySelectorAll('.cmdk-item').forEach(function (el, j) { el.classList.toggle('on', j === i); });
      var on = ckList.querySelector('.cmdk-item.on');
      if (on) on.scrollIntoView({ block: 'nearest' });
    }
    function openCK() { loadEntries().then(function () { ck.hidden = false; ckIn.value = ''; renderCK(); ckIn.focus(); }); }
    function closeCK() { ck.hidden = true; }
    d.addEventListener('keydown', function (e) {
      if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') { e.preventDefault(); ck.hidden ? openCK() : closeCK(); }
      if (!ck.hidden) {
        if (e.key === 'Escape') closeCK();
        if (e.key === 'ArrowDown') { e.preventDefault(); setCur(Math.min(cur + 1, shown.length - 1)); }
        if (e.key === 'ArrowUp') { e.preventDefault(); setCur(Math.max(cur - 1, 0)); }
        if (e.key === 'Enter') {
          var e2 = shown[cur];
          if (e2 && e2.act === 'theme') { applyTheme(d.documentElement.getAttribute('data-theme') === 'light' ? 'dark' : 'light'); closeCK(); e.preventDefault(); }
        }
      }
    });
    var pb = d.getElementById('paletteBtn');
    if (pb) pb.addEventListener('click', openCK);
    ck.addEventListener('click', function (e) { if (e.target.classList.contains('cmdk-backdrop')) closeCK(); });
    ckIn.addEventListener('input', renderCK);
  }

  /* ---------- 13-15. KALKULATOR ---------- */
  if (PAGE === 'kalkulator') {
    var out = d.getElementById('calcOut');
    function compute() {
      var A = parseFloat(d.getElementById('calcArea').value) || 0;
      var H = parseFloat(d.getElementById('calcHeight').value) || 2.7;
      var P = parseInt(d.getElementById('calcPeople').value, 10) || 0;
      var W = parseFloat(d.getElementById('calcWatt').value) || 0;
      var S = parseFloat(d.getElementById('calcSun').value) || 1;
      var T = parseFloat(d.getElementById('calcType').value) || 1;
      if (A <= 0) { out.innerHTML = '<div class="calc-hero"><p class="big">Isi luas ruangan dulu 📐</p></div>'; return; }
      var btu = A * 550;
      if (H > 2.7) btu *= 1 + (H - 2.7) * .08;
      btu += Math.max(0, P - 2) * 600;
      btu += W * 3.4;
      btu *= S * T;
      btu = Math.round(btu / 100) * 100;
      var pk = (btu / 9000).toFixed(1).replace('.', ',');
      var tr = (btu / 12000).toFixed(1).replace('.', ',');
      var kw = (btu / 3412).toFixed(1).replace('.', ',');
      var watt = Math.round(btu / 10 / 50) * 50;
      var kwh = watt * 8 * 30 / 1000;
      var cost = Math.round(kwh * 1444.7 / 1000) * 1000;
      var waMsg = 'Halo, saya pakai Kalkulator SSK:\nRuangan ' + A + ' m² → kebutuhan ' + btu.toLocaleString('id-ID') + ' BTU (±' + pk + ' PK). Rekomendasikan produk yang pas ya.';
      out.innerHTML =
        '<div class="calc-hero"><span style="color:var(--dim)">Kebutuhan pendinginan ruanganmu</span>' +
        '<p class="big">' + btu.toLocaleString('id-ID') + ' BTU</p>' +
        '<div class="calc-units"><div><b>' + pk + '</b><span>PK</span></div><div><b>' + pk + '</b><span>HP</span></div><div><b>' + tr + '</b><span>TR</span></div><div><b>' + kw + '</b><span>kW</span></div></div>' +
        '<p class="calc-note">⚡ Estimasi daya listrik AC: <b>' + watt.toLocaleString('id-ID') + ' watt</b> · biaya listrik ±<b>Rp ' + cost.toLocaleString('id-ID') + '/bulan</b> (8 jam/hari, tarif Rp1.444,70/kWh).</p>' +
        '<p class="calc-note" style="margin-top:6px">Rumus: luas × 550 BTU + faktor plafon, orang, peralatan, matahari, jenis ruang. Angka estimasi — untuk ruangan khusus (server, produksi) konsultasi CS gratis.</p>' +
        '<div class="calc-cta"><a class="btn btn-primary" href="' + PREFIX + '/katalog/?q=' + encodeURIComponent(Math.round(pk)) + ' PK">Lihat Produk ' + pk + ' PK →</a>' +
        '<a class="btn btn-wa" target="_blank" rel="noopener" href="https://wa.me/6281220030092?text=' + encodeURIComponent(waMsg) + '">💬 Konfirmasi ke CS</a></div></div>';
    }
    d.getElementById('calcForm').addEventListener('submit', function (e) { e.preventDefault(); compute(); });
    compute();
    /* konverter */
    var FACT = { 'BTU': 1, 'PK': 9000, 'HP': 9000, 'TR': 12000, 'kW': 3412 };
    var cin = d.getElementById('convIn'), cu = d.getElementById('convUnit');
    function conv() {
      var v = parseFloat(cin.value) || 0;
      var btu = v * (FACT[cu.value] || 1);
      var o = d.getElementById('convOut');
      o.innerHTML = Object.keys(FACT).filter(function (k) { return k !== cu.value; }).map(function (k) {
        var r = btu / FACT[k];
        return '<span class="conv-chip"><b>' + (r >= 100 ? Math.round(r) : r.toFixed(2).replace('.', ',')) + '</b> ' + k + '</span>';
      }).join('');
    }
    cin.addEventListener('input', conv); cu.addEventListener('change', conv); conv();
  }

  /* ---------- SPRINT 2: GLOSARIUM FILTER ---------- */
  if (PAGE === 'glosarium') {
    var gIn = d.getElementById('glosSearch'), gCat = d.getElementById('glosCat'), gCnt = d.getElementById('glosCount');
    var gItems = Array.prototype.slice.call(d.querySelectorAll('.glos-item'));
    function gFilter() {
      var q = (gIn.value || '').trim().toLowerCase(), c = gCat.value, n = 0;
      gItems.forEach(function (it) {
        var ok = (!c || it.dataset.cat === c) && (!q || it.dataset.term.indexOf(q) !== -1);
        it.style.display = ok ? '' : 'none';
        if (ok) n++;
      });
      gCnt.textContent = n + ' dari ' + gItems.length + ' istilah' + (q ? ' — untuk “' + gIn.value + '”' : '');
    }
    gIn.addEventListener('input', gFilter); gCat.addEventListener('change', gFilter);
  }

  /* ---------- SPRINT 2: STICKY BUY BAR (mobile) ---------- */
  var sticky = d.getElementById('stickyBuy'), pCta = d.getElementById('prodCta');
  if (sticky && pCta && 'IntersectionObserver' in window) {
    new IntersectionObserver(function (en) {
      var e0 = en[0];
      sticky.hidden = false;
      sticky.classList.toggle('show', !e0.isIntersecting && e0.boundingClientRect.top < 0);
    }, { threshold: 0 }).observe(pCta);
  }

  /* ---------- SPRINT 2: TOOLKIT CARD → buka palette ---------- */
  var tk = d.getElementById('toolCmdk');
  if (tk) tk.addEventListener('click', function (ev) {
    ev.preventDefault();
    var pb2 = d.getElementById('paletteBtn');
    if (pb2) pb2.click();
  });
})();
