/* SENTRA SAGARA KLIMA CMS — Service Worker (PWA lite, Roadmap #45 + #82)
   Cache-first untuk aset statis & gambar; halaman HTML network-first
   dengan fallback cache → halaman offline. Panel /admin & /api tak pernah di-cache. */
const CACHE   = 'sagara-v3.0.0';
const STATIC  = [
  '/manifest.webmanifest',
  '/assets/img/brand/icon-192.png',
  '/assets/img/brand/icon-512.png',
  '/assets/offline.html'
];

self.addEventListener('install', (ev) => {
  ev.waitUntil(caches.open(CACHE).then((c) => c.addAll(STATIC)).then(() => self.skipWaiting()));
});

self.addEventListener('activate', (ev) => {
  ev.waitUntil(
    caches.keys().then((keys) =>
      Promise.all(keys.filter((k) => k !== CACHE).map((k) => caches.delete(k)))
    ).then(() => self.clients.claim())
  );
});

self.addEventListener('fetch', (ev) => {
  const url = new URL(ev.request.url);
  if (ev.request.method !== 'GET') return;
  if (url.pathname.startsWith('/admin') || url.pathname.startsWith('/api')) return;

  // aset statis & gambar: cache-first + refresh di latar belakang
  if (url.pathname.startsWith('/assets/') || /\.(png|jpe?g|webp|svg|css|js|woff2?)$/.test(url.pathname)) {
    ev.respondWith(
      caches.match(ev.request).then((hit) => {
        const net = fetch(ev.request).then((res) => {
          if (res.ok) caches.open(CACHE).then((c) => c.put(ev.request, res.clone()));
          return res;
        }).catch(() => hit);
        return hit || net;
      })
    );
    return;
  }

  // halaman HTML: network-first → cache terakhir → halaman offline (Roadmap #82)
  if (ev.request.headers.get('accept')?.includes('text/html')) {
    ev.respondWith(
      fetch(ev.request).then((res) => {
        if (res.ok) caches.open(CACHE).then((c) => c.put(ev.request, res.clone()));
        return res;
      }).catch(async () =>
        (await caches.match(ev.request)) ||
        (await caches.match('/assets/offline.html')) ||
        new Response('<h1>Offline</h1>', { headers: { 'Content-Type': 'text/html; charset=UTF-8' }, status: 503 })
      )
    );
  }
});
