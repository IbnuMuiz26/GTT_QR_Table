<!doctype html>
<html lang="id"><head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#0f172a">
<title>Cek Pemasangan Aplikasi</title>
<link rel="manifest" href="/manifest.json">
<style>
  *{box-sizing:border-box}
  body{margin:0;padding:16px;background:#0f172a;color:#e2e8f0;font-family:system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;line-height:1.45}
  .wrap{max-width:480px;margin:0 auto}
  h1{font-size:18px;margin:0 0 4px}
  .muted{color:#94a3b8;font-size:13px;margin:0 0 14px}
  .row{background:#1e293b;border-radius:10px;padding:10px 12px;margin-bottom:8px;border-left:4px solid #64748b}
  .row.ok{border-color:#22c55e}.row.bad{border-color:#ef4444}.row.warn{border-color:#f59e0b}
  .row b{display:block;font-size:14px}
  .row small{display:block;color:#cbd5e1;font-size:12px;margin-top:3px;word-break:break-word;white-space:pre-line}
  button{background:#ea580c;color:#fff;border:0;border-radius:8px;padding:12px 16px;font-size:14px;font-weight:600;width:100%;margin-top:6px;cursor:pointer}
  button.sec{background:#334155}
  [hidden]{display:none!important}
</style>
</head><body><div class="wrap">
<h1>Cek pemasangan aplikasi</h1>
<p class="muted">Versi di server: <b>{{ $commit !== '' ? $commit : 'tidak diketahui' }}</b> · {{ now()->format('d/m/Y H:i') }}</p>
<div id="out"></div>
<button id="inst" hidden type="button">Pasang aplikasi sekarang</button>
<button class="sec" type="button" onclick="location.reload()">Periksa ulang</button>
</div>
<script>
(function () {
  const out = document.getElementById('out');
  const inst = document.getElementById('inst');
  let deferred = null, promptSeen = false, bad = 0;
  const sleep = ms => new Promise(r => setTimeout(r, ms));

  // Pasang pendengar lebih dulu supaya event beforeinstallprompt tidak terlewat
  window.addEventListener('beforeinstallprompt', e => { e.preventDefault(); deferred = e; promptSeen = true; inst.hidden = false; });
  window.addEventListener('appinstalled', () => { inst.hidden = true; });
  inst.addEventListener('click', async () => {
    if (!deferred) return;
    const ev = deferred; deferred = null; inst.hidden = true;
    try { ev.prompt(); await ev.userChoice; } catch (e) {}
  });

  // ok: true=lolos, false=gagal, null=perlu perhatian. Teks diisi lewat textContent (aman dari injeksi).
  function row(ok, title, detail) {
    if (ok === false) bad++;
    const d = document.createElement('div'); d.className = 'row ' + (ok === true ? 'ok' : ok === false ? 'bad' : 'warn');
    const b = document.createElement('b'); b.textContent = (ok === true ? '✅ ' : ok === false ? '❌ ' : '⚠️ ') + title; d.appendChild(b);
    if (detail) { const s = document.createElement('small'); s.textContent = detail; d.appendChild(s); }
    out.appendChild(d); return d;
  }

  // Ikon dianggap rusak bila gagal didekode, ukurannya salah, atau seluruh pikselnya transparan (kasus ikon lama di repo)
  async function checkIcon(ic) {
    const r = await fetch(ic.src, { cache: 'no-store' });
    if (!r.ok) throw new Error('HTTP ' + r.status);
    const bm = await createImageBitmap(await r.blob());
    const c = document.createElement('canvas'); c.width = c.height = 32;
    const x = c.getContext('2d'); x.drawImage(bm, 0, 0, 32, 32);
    const data = x.getImageData(0, 0, 32, 32).data; let solid = 0;
    for (let i = 3; i < data.length; i += 4) if (data[i] > 200) solid++;
    return { w: bm.width, h: bm.height, solid };
  }

  async function run() {
    row(window.isSecureContext, 'Koneksi aman (HTTPS)', location.protocol + '//' + location.host + (window.isSecureContext ? '' : '\nInstalasi hanya bisa lewat HTTPS.'));
    if (matchMedia('(display-mode: standalone)').matches || navigator.standalone) {
      row(null, 'Halaman ini dibuka dari aplikasi yang SUDAH terpasang', 'Buka lewat browser biasa untuk menguji pemasangan.');
    }

    // Manifest
    let mf = null;
    try {
      const r = await fetch('/manifest.json', { cache: 'no-store' });
      const ct = r.headers.get('content-type') || '-';
      if (!r.ok) throw new Error('HTTP ' + r.status);
      mf = await r.json();
      row(true, 'Manifest terbaca', 'Content-Type: ' + ct + '\nNama: ' + (mf.name || mf.short_name || '(kosong)') + '\nstart_url: ' + mf.start_url + ' · display: ' + mf.display);
    } catch (e) { row(false, 'Manifest tidak terbaca', String(e && e.message || e)); }

    // Info perangkat + start_url + tipe konten ikon (untuk mencari beda Chrome vs Kiwi)
    try {
      const u = navigator.userAgentData, b = u && u.brands ? u.brands.map(x => x.brand + ' ' + x.version).join(', ') : '-';
      row(null, 'Perangkat', 'UA: ' + navigator.userAgent + '\nBrands: ' + b + '\nMode: ' + (matchMedia('(display-mode: standalone)').matches ? 'standalone' : 'browser'));
    } catch (e) {}
    if (mf) {
      try {
        const r = await fetch(mf.start_url, { cache: 'no-store', redirect: 'manual' });
        row(r.type === 'opaqueredirect' ? false : r.ok, 'start_url ' + mf.start_url, r.type === 'opaqueredirect' ? 'Mengalihkan (redirect). Chrome bisa menolak.' : 'HTTP ' + r.status);
      } catch (e) { row(false, 'start_url gagal dimuat', String(e && e.message || e)); }
      for (const ic of (mf.icons || [])) {
        try { const r = await fetch(ic.src, { cache: 'no-store' }); row(/image\/png/.test(r.headers.get('content-type') || ''), 'Tipe ' + ic.src, (r.headers.get('content-type') || '-') + ' · ' + (r.headers.get('content-length') || '?') + ' byte · encoding: ' + (r.headers.get('content-encoding') || '-')); } catch (e) {}
      }
    }

    // Ikon
    if (mf) {
      const icons = Array.isArray(mf.icons) ? mf.icons : [];
      if (!icons.length) row(false, 'Manifest tidak punya ikon');
      let ok192 = false, ok512 = false, okMask = false;
      for (const ic of icons) {
        const label = ic.src + ' (' + (ic.purpose || 'any') + ', ' + ic.sizes + ')';
        try {
          const m = await checkIcon(ic);
          if (m.solid === 0) { row(false, 'Ikon KOSONG/transparan: ' + ic.src, 'Berkas ikon rusak (versi lama). Deploy versi terbaru.'); continue; }
          const side = Math.min(m.w, m.h);
          row(true, 'Ikon OK: ' + label, 'Terdekode ' + m.w + '×' + m.h);
          if ((ic.purpose || 'any').includes('any')) { if (side >= 192) ok192 = true; if (side >= 512) ok512 = true; }
          if ((ic.purpose || '').includes('maskable')) okMask = true;
        } catch (e) { row(false, 'Ikon gagal dimuat: ' + label, String(e && e.message || e)); }
      }
      if (icons.length && !(ok192 && ok512)) row(false, 'Ikon "any" 192px dan 512px belum lengkap/valid', 'Chrome Android membutuhkan keduanya.');
      if (icons.length && !okMask) row(null, 'Tidak ada ikon maskable', 'Tidak menghalangi pemasangan, tapi ikon di Android bisa terpotong.');
    }

    // Service worker
    if (!('serviceWorker' in navigator)) {
      row(false, 'Browser ini tidak mendukung service worker');
    } else {
      try {
        await navigator.serviceWorker.register('/sw.js');
        const reg = await navigator.serviceWorker.ready;
        let st = reg.active ? reg.active.state : '-';
        for (let i = 0; i < 10 && st !== 'activated'; i++) { await sleep(300); st = reg.active ? reg.active.state : '-'; }
        row(st === 'activated' ? true : null, 'Service worker: ' + st, 'Scope: ' + reg.scope + '\nMengontrol halaman ini: ' + (navigator.serviceWorker.controller ? 'ya' : 'belum (muat ulang sekali)'));
      } catch (e) { row(false, 'Service worker gagal didaftarkan', String(e && e.message || e)); }
    }

    // Penentu akhir: Chrome sendiri yang memutuskan lewat beforeinstallprompt
    const verdict = row(null, 'Menunggu keputusan Chrome…', 'Sampai 6 detik.');
    for (let i = 0; i < 12 && !promptSeen; i++) await sleep(500);
    verdict.remove();
    if (promptSeen) row(true, 'Chrome MENGIZINKAN aplikasi dipasang', 'Tekan tombol "Pasang aplikasi sekarang" di bawah.');
    else if (bad) row(false, 'Chrome belum menawarkan pemasangan', 'Perbaiki dulu item bertanda ❌ di atas (biasanya: deploy versi terbaru), lalu tutup semua tab situs ini dan periksa ulang.');
    else row(null, 'Semua pemeriksaan lolos, tapi Chrome belum menawarkan pemasangan', 'Tutup semua tab situs ini, buka lagi halaman ini, tunggu 6 detik, lalu tekan Periksa ulang. Jika tetap tidak muncul: aplikasi mungkin sudah terpasang, sedang mode incognito, atau Chrome di perangkat ini tidak mendukung pemasangan (mis. tanpa Google Play Services).');
  }
  run();
})();
</script>
</body></html>
