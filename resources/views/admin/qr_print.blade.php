<!doctype html>
<html lang="id"><head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Cetak QR Meja</title>
<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
<style>
  @page{size:A4;margin:10mm}
  *{box-sizing:border-box}
  body{font-family:system-ui,-apple-system,Segoe UI,Roboto,sans-serif;margin:0;color:#111}
  .bar{display:flex;gap:8px;align-items:center;justify-content:space-between;padding:10px 12px;background:#0f172a;color:#fff;font-size:14px}
  .bar button{background:#ea580c;color:#fff;border:0;padding:8px 14px;border-radius:6px;font-size:14px}
  .grid{display:grid;grid-template-columns:repeat(2,1fr);gap:10mm;padding:12px}
  .card{border:1px dashed #999;border-radius:8px;padding:8mm 6mm;text-align:center;break-inside:avoid;page-break-inside:avoid}
  .qr{width:100%;max-width:70mm;aspect-ratio:1/1;margin:0 auto}
  .qr img{width:100%;height:auto;display:block}
  .name{font-size:22px;font-weight:700;margin-top:4mm}
  .hint{font-size:13px;color:#555;margin-top:1mm}
  @media print{.bar{display:none}.grid{padding:0}}
</style>
</head><body>
<div class="bar"><span>{{ $tables->count() }} QR meja siap dicetak</span><button onclick="window.print()">Print</button></div>
<div class="grid">
@foreach($tables as $t)
  <div class="card">
    <div class="qr" data-url="{{ route('order.menu', $t->token) }}"></div>
    <div class="name">{{ $t->name }}</div>
    <div class="hint">Scan untuk pesan</div>
  </div>
@endforeach
</div>
<script>
  
  // Render QR -> <img> data-URL buatan sendiri (tanpa mekanisme img internal qrcodejs)
  function renderQR(box){
    if (typeof QRCode === 'undefined') { box.textContent = 'QR gagal dimuat, cek koneksi lalu refresh'; box.style.fontSize = '12px'; return; }
    try {
      var tmp = document.createElement('div');
      new QRCode(tmp, {text: box.dataset.url, width: 512, height: 512, correctLevel: QRCode.CorrectLevel.M});
      var cv = tmp.querySelector('canvas');
      var img = new Image();
      img.src = cv.toDataURL('image/png');
      img.alt = 'QR';
      img.style.cssText = 'width:100%;height:auto;display:block';
      box.innerHTML = '';
      box.appendChild(img);
    } catch (e) { box.textContent = 'QR error: ' + e.message; box.style.fontSize = '12px'; }
  }
  document.querySelectorAll('.qr').forEach(renderQR);
  window.addEventListener('load', () => setTimeout(() => window.print(), 400));
</script>
</body></html>
