const V='ssk-v6';const P='/sentra-sagara-klima';
const CORE=[P+'/',P+'/katalog/',P+'/kalkulator/',P+'/faq/',P+'/artikel/',
P+'/assets/css/style.css?v=6',P+'/assets/css/v2.css?v=6',P+'/assets/js/static-app.js?v=6',P+'/assets/js/static-v2.js?v=6',
P+'/assets/logo.svg?v=6',P+'/assets/favicon.svg?v=6',P+'/data/products.json',P+'/data/pages.json'];
self.addEventListener('install',e=>{e.waitUntil(caches.open(V).then(c=>c.addAll(CORE)).then(()=>self.skipWaiting()))});
self.addEventListener('activate',e=>{e.waitUntil(caches.keys().then(ks=>Promise.all(ks.filter(k=>k!==V).map(k=>caches.delete(k)))).then(()=>self.clients.claim()))});
self.addEventListener('fetch',e=>{
 const r=e.request; if(r.method!=='GET')return;
 const u=new URL(r.url); if(u.origin!==location.origin)return;
 if(r.mode==='navigate'||u.pathname.endsWith('/')){
   e.respondWith(fetch(r).then(res=>{const cp=res.clone();caches.open(V).then(c=>c.put(r,cp));return res})
     .catch(()=>caches.match(r).then(m=>m||caches.match(P+'/'))));
   return;
 }
 if(u.pathname.includes('/assets/')||u.pathname.includes('/data/')){
   e.respondWith(caches.match(r).then(m=>{
     const f=fetch(r).then(res=>{const cp=res.clone();caches.open(V).then(c=>c.put(r,cp));return res}).catch(()=>m);
     return m||f;
   }));
 }
});