@extends('layouts.app')
@section('title', 'Halaman Menu')
@section('content')
<h1 class="text-xl font-bold mb-1">Halaman Menu</h1>
<p class="text-sm text-gray-500 mb-3">Halaman menu publik untuk dibagikan (tanpa keranjang dan tombol bayar). Daftar menu, harga, dan foto diambil dari menu Menu.</p>

@if(session('ok'))<div class="bg-green-50 text-green-700 text-sm rounded p-2 mb-3 max-w-md">{{ session('ok') }}</div>@endif
@if($errors->any())<div class="bg-red-50 text-red-700 text-sm rounded p-2 mb-3 max-w-md">{{ $errors->first() }}</div>@endif

<div class="bg-white rounded-lg shadow p-4 space-y-2 max-w-md mb-4" x-data="{ copied:false }">
  <h2 class="font-semibold">Link halaman</h2>
  <input readonly value="{{ $url }}" class="w-full border rounded p-2 text-sm bg-gray-50" onclick="this.select()">
  <div class="flex gap-2">
    <button type="button" class="flex-1 bg-slate-800 text-white rounded p-2 text-sm"
      @click="(navigator.clipboard ? navigator.clipboard.writeText('{{ $url }}') : Promise.reject()).then(()=>{copied=true;setTimeout(()=>copied=false,1800)}).catch(()=>{$el.closest('div').parentElement.querySelector('input').select()})"
      x-text="copied ? 'Tersalin' : 'Salin link'">Salin link</button>
    <a href="{{ $url }}" target="_blank" rel="noopener" class="flex-1 text-center border rounded p-2 text-sm">Buka halaman</a>
  </div>
</div>

<form method="POST" action="{{ route('admin.katalog.harga') }}" class="bg-white rounded-lg shadow p-4 max-w-md mb-4 flex items-center justify-between gap-3">
  @csrf
  <div class="min-w-0"><h2 class="font-semibold">Harga di halaman</h2><p class="text-xs text-gray-500">{{ $harga ? 'Harga sedang tampil.' : 'Harga sedang disembunyikan.' }}</p></div>
  <button class="shrink-0 rounded px-3 py-2 text-sm {{ $harga ? 'bg-slate-800 text-white' : 'bg-orange-600 text-white' }}">{{ $harga ? 'Sembunyikan harga' : 'Tampilkan harga' }}</button>
</form>

<form method="POST" action="{{ route('admin.katalog.update') }}" class="space-y-4 max-w-md">
  @csrf
  <div class="bg-white rounded-lg shadow p-4 space-y-3">
    <label class="flex items-center gap-2"><input type="checkbox" name="katalog_on" value="1" @checked($on)> Halaman menu aktif</label>
    <label class="text-sm block">Judul
      <input name="katalog_judul" value="{{ old('katalog_judul', $judul) }}" maxlength="80" class="w-full border rounded p-2 mt-1">
    </label>
    <label class="text-sm block">Kalimat pembuka
      <textarea name="katalog_tagline" rows="2" maxlength="200" class="w-full border rounded p-2 mt-1">{{ old('katalog_tagline', $tagline) }}</textarea>
    </label>
    <label class="text-sm block">Info singkat (opsional)
      <input name="katalog_info" value="{{ old('katalog_info', $info) }}" maxlength="120" placeholder="Pesan lewat QR di meja" class="w-full border rounded p-2 mt-1">
    </label>
    <label class="text-sm block">Hashtag
      <input name="katalog_hashtag" value="{{ old('katalog_hashtag', $hashtag) }}" maxlength="60" placeholder="#NamaTagar" class="w-full border rounded p-2 mt-1">
    </label>
  </div>

  <div class="bg-white rounded-lg shadow p-4 space-y-3">
    <h2 class="font-semibold">Kontak dan lokasi</h2>
    <label class="text-sm block">Jam operasional
      <input name="katalog_jam" value="{{ old('katalog_jam', $jam) }}" maxlength="80" placeholder="09.00 – 00.00" class="w-full border rounded p-2 mt-1">
    </label>
    <label class="text-sm block">Link Google Maps
      <input name="katalog_maps" type="url" value="{{ old('katalog_maps', $maps) }}" placeholder="https://maps.app.goo.gl/..." class="w-full border rounded p-2 mt-1">
    </label>
    <label class="text-sm block">Username Instagram
      <input name="katalog_ig" value="{{ old('katalog_ig', $ig) }}" placeholder="gerobaktitiktemu" class="w-full border rounded p-2 mt-1">
    </label>
    <label class="text-sm block">Email
      <input name="katalog_email" type="email" value="{{ old('katalog_email', $email) }}" class="w-full border rounded p-2 mt-1">
    </label>
  </div>

  <div class="bg-white rounded-lg shadow p-4 space-y-2">
    <h2 class="font-semibold">Menu andalan</h2>
    <p class="text-xs text-gray-500">Menu yang dicentang tampil paling atas di kategorinya dengan label Andalan. Menu yang tidak tersedia tidak ditampilkan.</p>
    <div class="max-h-64 overflow-y-auto space-y-1 border rounded p-2">
      @foreach($menusAll as $m)
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="andalan[]" value="{{ $m->id }}" @checked(in_array($m->id, old('andalan', $andalan)))> {{ $m->name }} <span class="text-gray-400 text-xs">{{ $m->category }}</span></label>
      @endforeach
    </div>
  </div>

  <button class="w-full bg-slate-800 text-white rounded p-2">Simpan</button>
</form>
@endsection
