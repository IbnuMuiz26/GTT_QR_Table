@extends('layouts.app')
@section('title', 'Pengaturan')
@section('content')
<h1 class="text-xl font-bold mb-1">Pengaturan</h1>
<form method="POST" action="{{ route('admin.pengaturan.storecode') }}" class="bg-white rounded-lg shadow p-4 mb-4 max-w-md space-y-2"
      onsubmit="return confirm('Ganti kode toko? Semua perangkat harus mengatur ulang kodenya di halaman login. Pesanan lama tetap memakai kode lama.')">
  @csrf
  <h2 class="font-semibold">Kode toko</h2>
  <p class="text-xs text-gray-500">Dipakai sebagai awalan kode pesanan dan wajib diisi saat login. Untuk toko/cabang baru, pakai kode berbeda (2-6 huruf/angka, mis. GTT2).</p>
  <div class="flex gap-2">
    <input name="store_code" value="{{ old('store_code', \App\Support\StoreCode::code()) }}" maxlength="6" autocomplete="off" autocapitalize="characters"
           oninput="this.value=this.value.toUpperCase().replace(/[^A-Z0-9]/g,'')" class="flex-1 min-w-0 border rounded p-2 font-mono tracking-widest" required>
    <button class="bg-slate-800 text-white rounded px-4 font-semibold">Simpan</button>
  </div>
  @error('store_code')<p class="text-xs text-red-600">{{ $message }}</p>@enderror
</form>
<form method="POST" action="{{ route('admin.pengaturan.update') }}" enctype="multipart/form-data" class="space-y-4 max-w-md" x-data="{ mode: '{{ $mode }}' }">
  @csrf

  <div class="bg-white rounded-lg shadow p-4 space-y-2">
    <h2 class="font-semibold mb-1">Info Resto (untuk struk)</h2>
    <input name="restaurant_name" value="{{ $restaurant_name }}" placeholder="Nama Resto" class="w-full border rounded p-2">
    <input name="restaurant_address" value="{{ $restaurant_address }}" placeholder="Alamat" class="w-full border rounded p-2">
    <input name="contact_phone" value="{{ $contact_phone }}" placeholder="Kontak SMS/WA" class="w-full border rounded p-2">
    <label class="text-sm block">PPN (%)<input name="tax_percent" type="number" step="0.1" value="{{ $tax_percent }}" class="w-full border rounded p-2 mt-1"></label>
  </div>

  <div class="bg-white rounded-lg shadow p-4 space-y-2">
    <h2 class="font-semibold mb-1">Tema Tampilan</h2>
    <label class="flex items-center gap-2"><input type="radio" name="theme_mode" value="default" x-model="mode"> Default (gelap)</label>
    <label class="flex items-center gap-2"><input type="radio" name="theme_mode" value="orange" x-model="mode"> Oranye</label>
    <label class="flex items-center gap-2"><input type="radio" name="theme_mode" value="clean" x-model="mode"> Dominan Putih (Clean)</label>
    <label class="flex items-center gap-2"><input type="radio" name="theme_mode" value="custom" x-model="mode"> Custom</label>
    <div x-show="mode === 'custom'" x-cloak class="space-y-2 border-t pt-3 mt-2">
      <label class="text-sm block">Warna Utama<input type="color" name="theme_color1" value="{{ $color1 }}" class="w-full h-10 border rounded"></label>
      <label class="text-sm block">Warna Kedua (untuk gradasi)<input type="color" name="theme_color2" value="{{ $color2 }}" class="w-full h-10 border rounded"></label>
      <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="theme_gradient" value="1" @checked($gradient)> Gunakan gradasi antara warna 1 & 2</label>
    </div>
  </div>

  <div class="bg-white rounded-lg shadow p-4 space-y-2">
    <h2 class="font-semibold mb-1">Pembayaran QRIS</h2>
    <label class="text-sm block">QR berlaku (menit)
      <input name="qr_expiry_minutes" type="number" min="1" max="120" value="{{ $qr_expiry }}" class="w-full border rounded p-2 mt-1"></label>
    <p class="text-xs text-gray-500">Setelah waktu habis QR kedaluwarsa dan pelanggan bisa membuat QR baru. Kalau Midtrans menolak durasi khusus, dipakai bawaan 15 menit.</p>
  </div>

  <div class="bg-white rounded-lg shadow p-4 space-y-2">
    <h2 class="font-semibold mb-1">Void</h2>
    <label class="text-sm block">Batas nominal void Staff (Rp)
      <input name="void_limit_staff" type="number" min="0" step="1000" value="{{ $void_limit }}" class="w-full border rounded p-2 mt-1"></label>
    <p class="text-xs text-gray-500">Staff (grade 4) tetap memakai kode void, dan bisa menerbitkannya (termasuk untuk dirinya sendiri) hanya untuk pesanan sampai nominal ini. Di atasnya kode harus dari Admin. Admin tanpa batas dan tanpa kode.</p>
  </div>

  <div class="bg-white rounded-lg shadow p-4 space-y-2" x-data="{ smode: '{{ $sound_mode }}' }">
    <h2 class="font-semibold mb-1">Suara Pesanan Baru</h2>
    <label class="flex items-center gap-2"><input type="radio" name="sound_mode" value="tts" x-model="smode"> Teks (suara bawaan HP)</label>
    <input id="snd-text" name="sound_text" maxlength="160" value="{{ $sound_text }}" placeholder="Teks yang diucapkan" class="w-full border rounded p-2">
    <label class="flex items-center gap-2"><input type="radio" name="sound_mode" value="file" x-model="smode"> File suara</label>
    <input id="snd-file" type="file" name="sound_file" accept="audio/*" class="w-full text-sm">
    <p id="snd-msg" class="text-xs text-gray-500">mp3, wav, ogg, m4a, aac. Maksimal 1 MB dan 10 detik. File dicek dulu sebelum disimpan.</p>
    <audio id="snd-prev" controls class="w-full hidden"></audio>
    @if($sound_file)
    <div class="text-sm border-t pt-2">File aktif:
      <audio src="{{ $sound_file }}" controls class="w-full mt-1"></audio>
      <label class="text-xs flex items-center gap-2 mt-1"><input type="checkbox" name="sound_remove" value="1"> Hapus file ini</label>
    </div>
    @endif
    <button type="button" id="snd-test" class="w-full bg-slate-200 rounded p-2 text-sm">Coba suara</button>
  </div>

  <button class="w-full bg-slate-800 text-white rounded p-2">Simpan Pengaturan</button>
</form>
<script>
(function () {
  var f = document.getElementById('snd-file');
  var msg = document.getElementById('snd-msg');
  var prev = document.getElementById('snd-prev');
  if (!f) return;
  function reject(t) { f.value = ''; prev.classList.add('hidden'); msg.className = 'text-xs text-red-600'; msg.textContent = 'Ditolak: ' + t; }
  f.addEventListener('change', function () {
    var file = f.files[0];
    prev.classList.add('hidden'); msg.className = 'text-xs text-gray-500'; msg.textContent = '';
    if (!file) return;
    if (!/\.(mp3|wav|ogg|oga|m4a|aac|webm)$/i.test(file.name)) return reject('format harus mp3, wav, ogg, m4a, aac, atau webm');
    if (file.size > 1048576) return reject('ukuran maksimal 1 MB');
    var url = URL.createObjectURL(file), a = new Audio();
    a.preload = 'metadata';
    a.onloadedmetadata = function () {
      if (!isFinite(a.duration) || a.duration > 10) return reject('durasi maksimal 10 detik');
      msg.className = 'text-xs text-green-700';
      msg.textContent = 'File valid (' + a.duration.toFixed(1) + ' detik). Dengarkan dulu, lalu klik Simpan.';
      prev.src = url; prev.classList.remove('hidden');
    };
    a.onerror = function () { reject('file tidak bisa diputar di browser ini'); };
    a.src = url;
  });
  document.getElementById('snd-test').addEventListener('click', function () {
    var m = document.querySelector('input[name=sound_mode]:checked');
    var mode = m ? m.value : 'tts';
    var text = document.getElementById('snd-text').value || 'Ada pesanan masuk, cek aplikasi sekarang';
    if (mode === 'file') {
      var url = (!prev.classList.contains('hidden') && prev.src) ? prev.src : @json($sound_file);
      if (!url) { msg.className = 'text-xs text-red-600'; msg.textContent = 'Pilih file suara dulu.'; return; }
      window.OrderSound.playUrl(url).then(function (ok) { if (!ok) { msg.className = 'text-xs text-red-600'; msg.textContent = 'Browser menolak memutar file ini.'; } });
    } else {
      window.OrderSound.speak(text);
    }
  });
})();
</script>
@endsection
