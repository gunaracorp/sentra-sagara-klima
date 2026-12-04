/* SENTRA SAGARA KLIMA — AI God Mode (Fase 9)
   1. Riwayat lihat produk → localStorage (step 84)
   2. Blok "Rekomendasi Untukmu" di home (step 84)
   3. Widget chat asisten Sagara (step 83)
   Vanilla JS, tanpa dependensi, hormat prefers-reduced-motion. */
(function () {
  'use strict';
  var B = window.SSK_BASE || '';

  /* ---------- 1. Riwayat lihat ---------- */
  if (window.SSK_VIEW && window.SSK_VIEW.sku) {
    try {
      var k = 'ssk_viewed', a = JSON.parse(localStorage.getItem(k) || '[]');
      a = a.filter(function (x) { return x.sku !== window.SSK_VIEW.sku; });
      a.unshift(window.SSK_VIEW);
      localStorage.setItem(k, JSON.stringify(a.slice(0, 20)));
    } catch (e) { /* private mode */ }
  }

  /* ---------- 2. Rekomendasi di home ---------- */
  var recs = document.getElementById('ssk-recs');
  if (recs) {
    try {
      var v = JSON.parse(localStorage.getItem('ssk_viewed') || '[]');
      if (v.length) {
        fetch(B + '/api/recommend', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ skus: v.map(function (x) { return x.sku; }) })
        })
          .then(function (r) { return r.json(); })
          .then(function (d) {
            if (d && d.html) {
              var g = document.getElementById('ssk-recs-grid');
              if (g) g.innerHTML = d.html;
              recs.hidden = false;
            }
          })
          .catch(function () { /* senyap */ });
      }
    } catch (e) { /* senyap */ }
  }

  /* ---------- 3. Widget Sagara ---------- */
  var CSS = '.sgw{position:fixed;left:16px;bottom:20px;z-index:60;font-family:inherit}'
    + '.sgw-btn{display:flex;align-items:center;gap:8px;background:linear-gradient(135deg,#0b6ec9,#1aa3e8);color:#fff;border:0;border-radius:999px;padding:12px 18px;font-size:.9rem;font-weight:700;cursor:pointer;box-shadow:0 6px 20px rgba(11,110,201,.35)}'
    + '.sgw-btn:hover{filter:brightness(1.08)}'
    + '.sgw-panel{display:none;flex-direction:column;position:fixed;left:16px;bottom:76px;width:min(92vw,360px);height:min(70vh,480px);background:#0d1b2a;color:#e8f1fb;border-radius:16px;box-shadow:0 12px 40px rgba(0,0,0,.35);overflow:hidden;z-index:61}'
    + '.sgw-panel.open{display:flex}'
    + '.sgw-head{display:flex;align-items:center;gap:8px;padding:12px 14px;background:rgba(26,163,232,.12);border-bottom:1px solid rgba(255,255,255,.08)}'
    + '.sgw-head b{flex:1;font-size:.95rem}.sgw-head small{color:#8fb8d9}'
    + '.sgw-x{background:none;border:0;color:#8fb8d9;font-size:1.2rem;cursor:pointer;padding:4px}'
    + '.sgw-log{flex:1;overflow-y:auto;padding:12px;display:flex;flex-direction:column;gap:10px}'
    + '.sgw-msg{max-width:85%;padding:9px 12px;border-radius:12px;font-size:.86rem;line-height:1.5;white-space:pre-line}'
    + '.sgw-msg.bot{background:rgba(255,255,255,.08);align-self:flex-start;border-bottom-left-radius:4px}'
    + '.sgw-msg.me{background:#0b6ec9;align-self:flex-end;border-bottom-right-radius:4px}'
    + '.sgw-prod{align-self:flex-start;background:rgba(255,255,255,.06);border:1px solid rgba(255,255,255,.1);border-radius:12px;padding:8px;max-width:95%;display:grid;gap:6px}'
    + '.sgw-item{display:flex;gap:8px;align-items:center;text-decoration:none;color:#e8f1fb}'
    + '.sgw-item img{width:44px;height:44px;object-fit:cover;border-radius:8px;flex:none}'
    + '.sgw-item b{font-size:.8rem;display:block}.sgw-item span{font-size:.75rem;color:#8fd4ff}'
    + '.sgw-chips{display:flex;gap:6px;flex-wrap:wrap;padding:0 12px 8px}'
    + '.sgw-chip{background:rgba(26,163,232,.15);border:1px solid rgba(26,163,232,.4);color:#8fd4ff;border-radius:999px;padding:4px 10px;font-size:.75rem;cursor:pointer}'
    + '.sgw-form{display:flex;gap:8px;padding:10px 12px;border-top:1px solid rgba(255,255,255,.08)}'
    + '.sgw-form input{flex:1;background:rgba(255,255,255,.08);border:1px solid rgba(255,255,255,.15);color:#fff;border-radius:10px;padding:10px 12px;font-size:.86rem;outline:none}'
    + '.sgw-form input:focus{border-color:#1aa3e8}'
    + '.sgw-form button{background:#0b6ec9;border:0;color:#fff;border-radius:10px;padding:0 16px;cursor:pointer;font-weight:700}'
    + '.sgw-dot{display:inline-block;width:6px;height:6px;border-radius:50%;background:#1aa3e8;margin-right:4px;animation:sgw-pulse 1s infinite alternate}'
    + '@keyframes sgw-pulse{from{opacity:.4}to{opacity:1}}'
    + '@media(max-width:520px){.sgw-panel{left:8px;right:8px;width:auto;bottom:72px}.sgw{left:8px;bottom:12px}}'
    + '@media(prefers-reduced-motion:reduce){.sgw-dot{animation:none}}';

  function esc(s) {
    var d = document.createElement('div');
    d.textContent = s == null ? '' : String(s);
    return d.innerHTML;
  }

  function init() {
    var st = document.createElement('style');
    st.textContent = CSS;
    document.head.appendChild(st);

    var btn = document.createElement('button');
    btn.className = 'sgw-btn';
    btn.setAttribute('aria-label', 'Buka asisten Sagara');
    btn.innerHTML = '❄️ Tanya Sagara AI';

    var panel = document.createElement('div');
    panel.className = 'sgw-panel';
    panel.setAttribute('role', 'dialog');
    panel.setAttribute('aria-label', 'Asisten AI Sagara');
    panel.innerHTML = '<div class="sgw-head"><span>🧠</span><b>Sagara — Asisten AI</b><small>online</small>'
      + '<button type="button" class="sgw-x" aria-label="Tutup">✕</button></div>'
      + '<div class="sgw-log" id="sgw-log"></div><div class="sgw-chips" id="sgw-chips"></div>'
      + '<form class="sgw-form"><input id="sgw-in" type="text" placeholder="Tanya kebutuhan AC / kompresor…" maxlength="500" autocomplete="off">'
      + '<button type="submit" aria-label="Kirim">➤</button></form>';

    document.body.appendChild(btn);
    document.body.appendChild(panel);

    var log = panel.querySelector('#sgw-log');
    var chips = panel.querySelector('#sgw-chips');
    var input = panel.querySelector('#sgw-in');
    var form = panel.querySelector('.sgw-form');
    var busy = false;

    function addMsg(txt, who) {
      var d = document.createElement('div');
      d.className = 'sgw-msg ' + who;
      d.textContent = txt;
      log.appendChild(d);
      log.scrollTop = log.scrollHeight;
    }

    function renderProducts(ps) {
      if (!ps || !ps.length) return;
      var w = document.createElement('div');
      w.className = 'sgw-prod';
      ps.forEach(function (p) {
        var a = document.createElement('a');
        a.className = 'sgw-item';
        a.href = p.url;
        a.innerHTML = '<img src="' + esc(p.img) + '" alt="" loading="lazy" width="44" height="44">'
          + '<span><b>' + esc(p.name) + '</b><span>' + esc(p.brand) + ' · ' + esc(p.sku) + '</span><span>' + esc(p.price_fmt) + '</span></span>';
        w.appendChild(a);
      });
      log.appendChild(w);
      log.scrollTop = log.scrollHeight;
    }

    function renderChips(arr) {
      chips.innerHTML = '';
      (arr || []).forEach(function (t) {
        var c = document.createElement('button');
        c.type = 'button';
        c.className = 'sgw-chip';
        c.textContent = t;
        c.addEventListener('click', function () { send(t); });
        chips.appendChild(c);
      });
    }

    function send(txt) {
      txt = (txt || '').trim();
      if (!txt || busy) return;
      busy = true;
      addMsg(txt, 'me');
      input.value = '';
      var wait = document.createElement('div');
      wait.className = 'sgw-msg bot';
      wait.innerHTML = '<span class="sgw-dot"></span>Sagara berpikir…';
      log.appendChild(wait);
      log.scrollTop = log.scrollHeight;
      fetch(B + '/api/sagara', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ message: txt })
      })
        .then(function (r) { return r.json(); })
        .then(function (d) {
          wait.remove();
          busy = false;
          if (d.error) { addMsg(d.error, 'bot'); return; }
          addMsg(d.reply || '…', 'bot');
          renderProducts(d.products);
          renderChips(d.suggested);
        })
        .catch(function () {
          wait.remove();
          busy = false;
          addMsg('Koneksi bermasalah — coba lagi ya. Atau chat CS langsung di tombol WhatsApp hijau.', 'bot');
        });
    }

    var opened = false;
    btn.addEventListener('click', function () {
      panel.classList.toggle('open');
      if (panel.classList.contains('open') && !opened) {
        opened = true;
        addMsg('Halo! 👋 Saya Sagara — asisten AI Sentra Sagara Klima.\nSaya bisa: hitung kebutuhan PK dari luas ruangan, cari kompresor/spare part, info harga & garansi.', 'bot');
        renderChips(['AC untuk ruangan 24 m²', 'Kompresor Bitzer', 'Kompresor untuk chiller', 'Garansi & retur']);
        input.focus();
      }
    });
    panel.querySelector('.sgw-x').addEventListener('click', function () { panel.classList.remove('open'); });
    form.addEventListener('submit', function (ev) { ev.preventDefault(); send(input.value); });
  }

  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init);
  else init();
})();
