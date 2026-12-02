// Service worker minimal: hanya menangani NAVIGASI halaman (fallback saat offline).
// Sengaja tidak menyimpan cache data/halaman lain: pesanan, pembayaran, dan polling kasir harus selalu langsung ke server.
const CACHE = 'gtt-v2';
const OFFLINE_URL = '/offline.html';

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
      .then(keys => Promise.all(keys.filter(k => k !== CACHE).map(k => caches.delete(k))))
      .then(() => self.clients.claim())
  );
});

self.addEventListener('fetch', e => {
  const r = e.request;
  if (r.mode !== 'navigate' || r.method !== 'GET') return; // selain navigasi: biarkan browser menangani
  e.respondWith(
    fetch(r).catch(() => caches.match(OFFLINE_URL).then(res => res || Response.error()))
  );
});
