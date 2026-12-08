@extends('layouts.app')
@section('title', 'Tampilan Menu')
@section('content')
@php $url = route('menuboard.show', $store->code); @endphp
<h1 class="text-xl font-bold mb-1">Tampilan Menu</h1>
<p class="text-sm text-gray-500 mb-3">Atur halaman menu publik yang bisa dilihat pelanggan (hanya lihat, tanpa pesan).</p>

<form method="POST" action="{{ route('admin.board.update') }}" class="space-y-4 max-w-md">
  @csrf
  <div class="bg-white rounded-lg shadow p-4 space-y-2">
    <h2 class="font-semibold mb-1">Halaman</h2>
    <div class="flex gap-2 items-center">
      <input value="{{ $url }}" readonly class="flex-1 min-w-0 border rounded p-2 text-sm bg-gray-50" onclick="this.select()">
      <a href="{{ $url }}" target="_blank" rel="noopener" class="px-3 py-2 rounded bg-slate-800 text-white text-sm whitespace-nowrap">Buka</a>
    </div>
    <label class="flex items-center gap-2 pt-1"><input type="checkbox" name="board_show_price" value="1" @checked($showPrice)> Tampilkan harga</label>
    <p class="text-xs text-gray-500">Bawaan: harga disembunyikan.</p>
  </div>

  <div class="bg-white rounded-lg shadow p-4 space-y-2">
    <h2 class="font-semibold mb-1">Teks di atas menu</h2>
    <textarea name="board_text" rows="3" maxlength="300" placeholder="Contoh: Buka setiap hari 09.00 - 24.00. Pesan langsung ke kasir." class="w-full border rounded p-2">{{ old('board_text', $text) }}</textarea>
    <p class="text-xs text-gray-500">Maksimal 300 karakter. Kosongkan untuk menyembunyikan kotak teks.</p>
    @error('board_text')<div class="text-sm text-red-600">{{ $message }}</div>@enderror
  </div>

  <div class="bg-white rounded-lg shadow p-4" x-data="{ all(v){ $root.querySelectorAll('input[name=\'visible[]\']').forEach(c => c.checked = v) } }">
    <div class="flex items-center justify-between mb-1">
      <h2 class="font-semibold">Menu yang ditampilkan</h2>
      <div class="text-xs flex gap-3"><button type="button" class="underline" @click="all(true)">Semua</button><button type="button" class="underline" @click="all(false)">Kosongkan</button></div>
    </div>
    <p class="text-xs text-gray-500 mb-2">Foto <b>PNG tanpa latar (transparan)</b> otomatis tampil bergaya cutout (melayang tanpa kotak). Foto biasa tetap tampil dalam kotak. Unggah ulang foto menu sebagai PNG transparan lewat halaman Menu.</p>
    <p class="text-xs text-gray-500 mb-2">Menu yang ditandai habis di halaman Menu tidak tampil walau dicentang.</p>
    @forelse($menus as $cat => $items)
      <div class="text-xs font-semibold text-gray-500 uppercase mt-3 mb-1">{{ $cat }}</div>
      @foreach($items as $m)
        <label class="flex items-center gap-2 py-1 border-b last:border-0">
          <input type="checkbox" name="visible[]" value="{{ $m->id }}" @checked(!in_array($m->id, $hidden))>
          <span class="flex-1 min-w-0 truncate">{{ $m->name }}</span>
          @unless($m->is_available)<span class="text-xs text-red-600">habis</span>@endunless
        </label>
      @endforeach
    @empty
      <p class="text-sm text-gray-500">Belum ada menu.</p>
    @endforelse
    <a href="{{ route('admin.menus') }}" class="inline-block mt-3 text-sm underline">+ Tambah / ubah menu</a>
  </div>

  <button class="w-full bg-slate-900 text-white rounded p-3 font-semibold">Simpan</button>
</form>
@endsection
