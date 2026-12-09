@extends('layouts.app')
@section('title', 'Atur WA')
@section('content')
<h1 class="text-xl font-bold mb-3">Atur WhatsApp</h1>

<form method="POST" action="{{ route('admin.wa.update') }}" class="space-y-4 max-w-md">
  @csrf

  <div class="bg-white rounded-xl shadow p-4 space-y-3">
    <h2 class="font-semibold">Koneksi (Fonnte)</h2>
    <label class="flex items-center gap-2"><input type="checkbox" name="wa_enabled" value="1" @checked($enabled)> Aktifkan kirim WA otomatis</label>
    <label class="text-sm block">Token Fonnte
      <input type="password" name="wa_token" autocomplete="off" placeholder="{{ $hasToken ? 'Token tersimpan. Kosongkan jika tidak diganti' : 'Tempel token dari fonnte.com' }}" class="w-full border rounded-lg p-2 mt-1">
    </label>
    <p class="text-xs text-gray-500">Daftar di fonnte.com, sambungkan nomor WA toko (scan QR), lalu salin token device ke sini.</p>
  </div>

  <div class="bg-white rounded-xl shadow p-4 space-y-2">
    <h2 class="font-semibold">Kapan dikirim</h2>
    <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="wa_on_order" value="1" @checked($onOrder)> Saat pesanan dibuat: link pesanan</label>
    <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="wa_on_paid" value="1" @checked($onPaid)> Saat lunas: gambar struk</label>
    <label class="text-sm block mt-2">URL publik (opsional)
      <input name="wa_public_url" value="{{ $publicUrl }}" placeholder="https://xxxx.trycloudflare.com" class="w-full border rounded-lg p-2 mt-1">
    </label>
    <p class="text-xs text-gray-500">Dipakai untuk link pesanan di WA, terutama saat struk dikirim dari kasir (alamat lokal). Kosong = otomatis dari alamat yang dipakai customer.</p>
  </div>

  <div class="bg-white rounded-xl shadow p-4 space-y-2">
    <h2 class="font-semibold">Isi pesan</h2>
    <p class="text-xs text-gray-500">Kode yang bisa dipakai: {nama} {resto} {kode} {meja} {total} {link}. Khusus bayar di kasir: {link_bayar} (baris yang memuatnya dihapus otomatis jika tidak ada link).</p>
    <label class="text-sm block">Pesan saat pesanan dibuat
      <textarea name="wa_tpl_order" rows="7" class="w-full border rounded-lg p-2 mt-1 text-sm">{{ $tplOrder }}</textarea>
    </label>
    <label class="text-sm block">Pesan saat bayar di kasir
      <textarea name="wa_tpl_cash" rows="7" class="w-full border rounded-lg p-2 mt-1 text-sm">{{ $tplCash }}</textarea>
    </label>
    <label class="text-sm block">Pesan saat lunas (caption struk)
      <textarea name="wa_tpl_paid" rows="5" class="w-full border rounded-lg p-2 mt-1 text-sm">{{ $tplPaid }}</textarea>
    </label>
    @unless($hasGd)
      <p class="text-xs text-red-600">Ekstensi GD PHP tidak aktif. Struk akan dikirim sebagai teks, bukan gambar.</p>
    @endunless
  </div>

  <button class="w-full bg-slate-800 text-white rounded-lg p-2">Simpan</button>
</form>

<form method="POST" action="{{ route('admin.wa.test') }}" class="bg-white rounded-xl shadow p-4 space-y-2 max-w-md mt-4">
  @csrf
  <h2 class="font-semibold">Kirim pesan tes</h2>
  <input name="phone" type="tel" inputmode="tel" placeholder="08xxxxxxxxxx" class="w-full border rounded-lg p-2">
  <button class="w-full bg-slate-800 text-white rounded-lg p-2">Kirim tes (dengan struk contoh)</button>
  @if($last)<p class="text-xs text-gray-500">Terakhir: {{ $last }}</p>@endif
</form>
@endsection
