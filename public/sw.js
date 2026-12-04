// Service worker minimal: hanya menangani NAVIGASI halaman (fallback saat offline).
// Sengaja tidak menyimpan cache data/halaman lain: pesanan, pembayaran, dan polling kasir harus selalu langsung ke server.
const CACHE = 'gtt-v3';
const OFFLINE_URL = '/offline.html';
// Pustaka CDN (Tailwind, Alpine) disimpan di HP supaya pindah menu tidak mengunduh ulang. Data aplikasi TIDAK pernah di-cache.
const CDN_CACHE = 'gtt-cdn-v1';
// Salinan halaman staff/admin (HTML) untuk berpindah menu saat offline. Selalu network-first: online selalu data terbaru.
const PAGES_CACHE = 'gtt-pages-v1';
const PAGE_PATH = /^\/(staff|admin)(\/|$)/;
const NO_CACHE_PATH = /\/(print|reprint|cetak|poll)(\/|$)/;
const CDN_HOSTS = ['cdn.tailwindcss.com', 'cdn.jsdelivr.net'];

self.addEventListener('install', e => {
  e.waitUntil(
    caches.open(CACHE)
      .then(c => c.add(new Request(OFFLINE_URL, { cache: 'reload' })))
      .catch(() => {}) // gagal simpan halaman offline tidak boleh membatalkan instalasi SW
      .then(() => self.skipWaiting())
  );
});

self.addEventListener('activate', e => {
  e.waitUntil(
    caches.keys()
      .then(keys => Promise.all(keys.filter(k => k !== CACHE && k !== CDN_CACHE && k !== PAGES_CACHE).map(k => caches.delete(k))))
      .then(() => self.clients.claim())
  );
});

self.addEventListener('fetch', e => {
  const r = e.request;
  // Skrip CDN: pakai salinan di HP lebih dulu, lalu perbarui diam-diam di belakang (stale-while-revalidate).
  if (r.method === 'GET' && r.destination === 'script' && CDN_HOSTS.includes(new URL(r.url).host)) {
    e.respondWith(caches.open(CDN_CACHE).then(async c => {
      const hit = await c.match(r);
      const net = fetch(r).then(res => { if (res && (res.ok || res.type === 'opaque')) c.put(r, res.clone()); return res; });
      if (hit) { e.waitUntil(net.catch(() => {})); return hit; }
      return net;
    }));
    return;
  }
  const url = new URL(r.url);
  // Login/logout: buang salinan halaman supaya data akun sebelumnya tidak tertinggal di perangkat.
  if (r.method === 'POST' && r.mode === 'navigate' && url.origin === self.location.origin && /^\/(login|logout|admin\/toko\/\d+\/masuk)$/.test(url.pathname)) {
    e.waitUntil(caches.delete(PAGES_CACHE));
    return;
  }
  const prewarm = r.method === 'GET' && r.headers.get('X-Prewarm') === '1';
  if (r.method !== 'GET' || (r.mode !== 'navigate' && !prewarm)) return; // selain navigasi: biarkan browser menangani
  const cacheable = url.origin === self.location.origin && PAGE_PATH.test(url.pathname) && !NO_CACHE_PATH.test(url.pathname);
  e.respondWith(
    fetch(r).then(res => {
      const html = (res.headers.get('content-type') || '').includes('text/html');
      if (cacheable && res.ok && !res.redirected && html) {
        const copy = res.clone();
        e.waitUntil(caches.open(PAGES_CACHE).then(c => c.put(url.pathname + url.search, copy)));
      }
      return res;
    }).catch(() => {
      if (prewarm) return Response.error();
      const key = url.pathname + url.search;
      return (cacheable ? caches.open(PAGES_CACHE).then(c => c.match(key)) : Promise.resolve(null))
        .then(hit => hit || caches.match(OFFLINE_URL))
        .then(res => res || Response.error());
    })
  );
});
