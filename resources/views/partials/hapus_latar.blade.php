{{-- Hapus latar polos di perangkat staff (tanpa layanan luar) untuk foto produk: input image, image_2, image_3. --}}
<script>
(function () {
  var NAMA = ['image', 'image_2', 'image_3'], MAKS = 800, BATAS = 1.8 * 1024 * 1024;

  // Buat transparan area berwarna mirip latar yang tersambung ke tepi foto.
  function hapus(px, w, h, peka) {
    var d = px.data, hitung = {}, tepi = [], x, y;
    for (x = 0; x < w; x++) tepi.push(x, (h - 1) * w + x);
    for (y = 1; y < h - 1; y++) tepi.push(y * w, y * w + w - 1);
    // Warna latar = kelompok warna yang paling sering muncul di tepi.
    tepi.forEach(function (p) {
      var i = p * 4, k = (d[i] >> 5) + ',' + (d[i + 1] >> 5) + ',' + (d[i + 2] >> 5);
      var g = hitung[k] || (hitung[k] = [0, 0, 0, 0]);
      g[0]++; g[1] += d[i]; g[2] += d[i + 1]; g[3] += d[i + 2];
    });
    var latar = Object.keys(hitung).map(function (k) { return hitung[k]; })
      .sort(function (a, b) { return b[0] - a[0]; })
      .filter(function (g, i) { return i === 0 || (i < 4 && g[0] > tepi.length * 0.08); })
      .map(function (g) { return [g[1] / g[0], g[2] / g[0], g[3] / g[0]]; });
    function mirip(p) {
      var i = p * 4;
      if (d[i + 3] < 16) return true;
      return latar.some(function (c) {
        var r = d[i] - c[0], g = d[i + 1] - c[1], b = d[i + 2] - c[2];
        return r * r + g * g + b * b <= peka * peka;
      });
    }
    var buang = new Uint8Array(w * h), antre = new Int32Array(w * h), n = 0;
    function coba(p) { if (!buang[p] && mirip(p)) { buang[p] = 1; antre[n++] = p; } }
    tepi.forEach(coba);
    for (var i = 0; i < n; i++) {
      var p = antre[i]; x = p % w;
      if (x > 0) coba(p - 1);
      if (x < w - 1) coba(p + 1);
      if (p >= w) coba(p - w);
      if (p < w * (h - 1)) coba(p + w);
    }
    for (var q = 0; q < w * h; q++) {
      if (buang[q]) { d[q * 4 + 3] = 0; continue; }
      x = q % w; // haluskan tepi objek
      if ((x > 0 && buang[q - 1]) || (x < w - 1 && buang[q + 1]) || buang[q - w] || buang[q + w]) d[q * 4 + 3] = Math.min(d[q * 4 + 3], 150);
    }
    return n / (w * h);
  }

  function muat(file) {
    return new Promise(function (ok, gagal) {
      var url = URL.createObjectURL(file), im = new Image();
      im.onload = function () { URL.revokeObjectURL(url); ok(im); };
      im.onerror = function () { URL.revokeObjectURL(url); gagal(); };
      im.src = url;
    });
  }
  function kanvas(sumber, skala) {
    var c = document.createElement('canvas');
    c.width = Math.max(1, Math.round(sumber.width * skala));
    c.height = Math.max(1, Math.round(sumber.height * skala));
    c.getContext('2d').drawImage(sumber, 0, 0, c.width, c.height);
    return c;
  }
  function png(c) { return new Promise(function (ok) { c.toBlob(ok, 'image/png'); }); }
  function pasang(input, file) {
    var dt = new DataTransfer(); dt.items.add(file); input.files = dt.files;
  }

  function panel(input) {
    if (input._panel) input._panel.remove();
    var asli = input.files[0];
    if (!asli) return;
    var box = document.createElement('div');
    box.className = 'mt-2 border rounded-lg p-2 space-y-2 text-xs';
    box.innerHTML = '<button type="button" data-hapus class="w-full border border-slate-800 rounded-lg py-2 font-semibold">Hapus latar</button>'
      + '<label class="block" data-atur hidden>Kepekaan<input type="range" min="10" max="120" value="45" class="w-full"></label>'
      + '<img data-lihat alt="Pratinjau tanpa latar" hidden style="max-width:100%;max-height:220px;margin:auto;background:#fb923c;border-radius:8px">'
      + '<p data-pesan class="text-gray-500">Paling bagus untuk foto berlatar polos.</p>'
      + '<button type="button" data-asli hidden class="w-full text-red-600 underline py-1">Pakai foto asli</button>';
    // Disisipkan setelah input (di luar label supaya sentuhan tidak membuka pemilih file).
    var jangkar = input.closest('label') || input;
    jangkar.parentNode.insertBefore(box, jangkar.nextSibling);
    input._panel = box;
    var tombol = box.querySelector('[data-hapus]'), atur = box.querySelector('[data-atur]'), geser = atur.querySelector('input');
    var lihat = box.querySelector('[data-lihat]'), pesan = box.querySelector('[data-pesan]'), balik = box.querySelector('[data-asli]');
    var giliran = 0;

    function proses() {
      var ini = ++giliran;
      pesan.textContent = 'Memproses...';
      muat(asli).then(function (im) {
        var c = kanvas(im, Math.min(1, MAKS / Math.max(im.width, im.height))), ctx = c.getContext('2d');
        var px = ctx.getImageData(0, 0, c.width, c.height);
        var bagian = hapus(px, c.width, c.height, Number(geser.value));
        ctx.putImageData(px, 0, 0);
        // Kecilkan sampai muat batas unggah server.
        return (function simpan(k) {
          return png(k).then(function (b) { return b.size > BATAS && k.width > 200 ? simpan(kanvas(k, 0.8)) : b; });
        })(c).then(function (blob) {
          if (ini !== giliran || input.files.length === 0) return;
          pasang(input, new File([blob], asli.name.replace(/\.\w+$/, '') + '-cutout.png', { type: 'image/png' }));
          if (lihat.src) URL.revokeObjectURL(lihat.src);
          lihat.src = URL.createObjectURL(blob);
          lihat.hidden = atur.hidden = balik.hidden = false;
          tombol.hidden = true;
          pesan.textContent = bagian > 0.92 ? 'Hampir semua terhapus. Turunkan kepekaan.'
            : bagian < 0.05 ? 'Hampir tidak ada yang terhapus. Naikkan kepekaan atau pakai foto berlatar polos.'
            : 'Periksa hasilnya, lalu tekan Simpan.';
        });
      }).catch(function () { pesan.textContent = 'Foto tidak bisa diproses. Foto asli tetap dipakai.'; });
    }
    tombol.addEventListener('click', proses);
    geser.addEventListener('change', proses);
    balik.addEventListener('click', function () {
      giliran++;
      pasang(input, asli);
      lihat.hidden = atur.hidden = balik.hidden = true;
      tombol.hidden = false;
      pesan.textContent = 'Foto asli dipakai.';
    });
  }

  // Delegasi: form edit baru muncul belakangan (teleport Alpine).
  document.addEventListener('change', function (e) {
    var el = e.target;
    if (el.type === 'file' && NAMA.indexOf(el.name) > -1) panel(el);
  });
})();
</script>
