/* SENTRA SAGARA KLIMA CMS — SEO Analyzer live (ala RankMath)
   Muncul otomatis di form Produk / Artikel / Halaman.
   Menghitung skor on-page 0-100 realtime selama admin mengetik. */
(function () {
  'use strict';
  function q(name) { return document.querySelector('[name="' + name + '"]'); }
  function val(names) {
    for (var i = 0; i < names.length; i++) {
      var el = q(names[i]);
      if (el && String(el.value).trim() !== '') return String(el.value).trim();
    }
    return '';
  }
  function words(t) {
    t = String(t).replace(/<[^>]+>/g, ' ').toLowerCase();
    var m = t.match(/[a-z0-9áéíóúüñ]{2,}/g);
    return m ? m.length : 0;
  }

  var panel = document.createElement('div');
  panel.id = 'seoLive';
  panel.style.cssText = 'position:fixed;right:16px;bottom:16px;width:290px;max-height:62vh;overflow:auto;' +
    'z-index:9999;background:var(--panel-solid,#0b1120);color:var(--text,#e2e8f0);border:1px solid var(--line,rgba(148,163,184,.28));' +
    'border-radius:14px;padding:14px 16px;font:13px/1.55 system-ui,sans-serif;' +
    'box-shadow:var(--shadow,0 12px 32px rgba(0,0,0,.4))';
  document.body.appendChild(panel);

  function checks() {
    var title = val(['meta_title']) || val(['name_id', 'title_id']);
    var desc  = val(['meta_description']) || val(['short_id', 'excerpt_id']);
    var body  = val(['desc_id', 'content_id']);
    var slug  = val(['slug']);
    var img   = val(['images', 'cover']);
    var n = words(body);
    var L = title.length, D = desc.length;
    return [
      ['Judul terisi', L > 0],
      ['Panjang judul 30\u201365 (' + L + ')', L >= 30 && L <= 65],
      ['Meta description 120\u2013165 (' + D + ')', D >= 120 && D <= 165],
      ['Slug rapi (lowercase-hubung)', slug !== '' && /^[a-z0-9-]+$/.test(slug)],
      ['Konten \u2265 150 kata (' + n + ')', n >= 150],
      ['Konten padat \u2265 400 kata', n >= 400],
      ['Gambar tersedia', img !== '' && img !== '[]' && img !== 'null'],
      ['Ada tautan internal di konten', /\/(produk|artikel|kategori|merek)/.test(body)]
    ];
  }

  function render() {
    var cs = checks(), ok = 0;
    for (var i = 0; i < cs.length; i++) if (cs[i][1]) ok++;
    var score = Math.round(100 * ok / cs.length);
    var color = score >= 80 ? 'var(--green,#4ade80)' : (score >= 50 ? 'var(--gold,#facc15)' : '#ef4444');
    var html = '<b style="font-size:15px">\uD83D\uDE80 SEO Analyzer</b>' +
      '<div style="font-size:34px;font-weight:800;color:' + color + ';line-height:1.2">' + score +
      '<span style="font-size:14px;color:var(--text-faint,#94a3b8)">/100</span></div>';
    for (var j = 0; j < cs.length; j++) {
      html += '<div style="margin:2px 0">' +
        (cs[j][1] ? '<span style="color:var(--green,#4ade80)">\u2714</span> ' : '<span style="color:#ef4444">\u2716</span> ') +
        '<span style="color:var(--text-faint,#94a3b8)">' + cs[j][0] + '</span></div>';
    }
    panel.innerHTML = html;
  }

  document.addEventListener('input', render, true);
  render();
})();
