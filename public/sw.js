// Service worker minimal: hanya menangani NAVIGASI halaman (fallback saat offline).
// Sengaja tidak menyimpan cache data/halaman lain: pesanan, pembayaran, dan polling kasir harus selalu langsung ke server.
const CACHE = 'gtt-v2';
const OFFLINE_URL = '/offline.html';
// Pustaka CDN (Tailwind, Alpine) disimpan di HP supaya pindah menu tidak mengunduh ulang. Data aplikasi TIDAK pernah di-cache.
const CDN_CACHE = 'gtt-cdn-v1';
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
      .then(keys => Promise.all(keys.filter(k => k !== CACHE && k !== CDN_CACHE).map(k => caches.delete(k))))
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
  if (r.mode !== 'navigate' || r.method !== 'GET') return; // selain navigasi: biarkan browser menangani
  e.respondWith(
    fetch(r).catch(() => caches.match(OFFLINE_URL).then(res => res || Response.error()))
  );
});
