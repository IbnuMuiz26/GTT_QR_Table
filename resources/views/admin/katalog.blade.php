@extends('layouts.app')
@section('title', 'Halaman Menu')
@section('content')
<h1 class="text-xl font-bold mb-1">Halaman Menu</h1>
<p class="text-sm text-gray-500 mb-3">Pengaturan halaman menu publik toko {{ $store->name ?? '' }}.</p>
@include('partials.katalog_tabs', ['aktif' => $tab])

@if(session('ok'))<div class="bg-green-50 text-green-700 text-sm rounded p-2 mb-3 max-w-md">{{ session('ok') }}</div>@endif
@if($errors->any())<div class="bg-red-50 text-red-700 text-sm rounded p-2 mb-3 max-w-md">{{ $errors->first() }}</div>@endif

@if($tab === 'section')
<form method="POST" action="{{ route('admin.katalog.sections') }}" class="bg-white rounded-lg shadow p-4 space-y-3 max-w-md" id="form-section">
  @csrf
  <h2 class="font-semibold">Section (jenis produk)</h2>
  <p class="text-xs text-gray-500">Urutan di sini adalah urutan di halaman menu. Ganti nama ikut memindahkan produknya. Produk dari section yang dihapus tampil di "Lainnya".</p>
  <div class="space-y-2" data-list>
    @foreach(old('sections', array_map(fn ($n) => ['lama' => $n, 'nama' => $n], $sections)) as $i => $row)
      <div class="flex items-center gap-1" data-row>
        <input type="hidden" name="sections[{{ $i }}][lama]" value="{{ $row['lama'] ?? '' }}">
        <input name="sections[{{ $i }}][nama]" value="{{ $row['nama'] ?? '' }}" maxlength="40" required class="flex-1 min-w-0 border rounded p-2 text-sm">
        <span class="text-xs text-gray-400 w-8 text-right">{{ $jumlah[$row['lama'] ?? ''] ?? 0 }}</span>
        <button type="button" data-up class="border rounded px-2 py-2 text-sm" aria-label="Naikkan">&#8593;</button>
        <button type="button" data-down class="border rounded px-2 py-2 text-sm" aria-label="Turunkan">&#8595;</button>
        <button type="button" data-del class="text-red-600 text-xs px-2">Hapus</button>
      </div>
    @endforeach
  </div>
  <template><div class="flex items-center gap-1" data-row>
    <input name="sections[__i__][nama]" maxlength="40" required placeholder="Nama section" class="flex-1 min-w-0 border rounded p-2 text-sm">
    <span class="w-8"></span>
    <button type="button" data-up class="border rounded px-2 py-2 text-sm" aria-label="Naikkan">&#8593;</button>
    <button type="button" data-down class="border rounded px-2 py-2 text-sm" aria-label="Turunkan">&#8595;</button>
    <button type="button" data-del class="text-red-600 text-xs px-2">Hapus</button>
  </div></template>
  <button type="button" data-add class="w-full border rounded p-2 text-sm">+ Tambah section</button>
  @if($jumlah['Lainnya'] ?? 0)<p class="text-xs text-orange-700">{{ $jumlah['Lainnya'] }} produk belum punya section. Pilih di tab Produk.</p>@endif
  <button class="w-full bg-slate-800 text-white rounded p-2">Simpan section</button>
</form>
@else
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

  <div class="bg-white rounded-lg shadow p-4 space-y-2">
    <h2 class="font-semibold">Jam operasional (WIB)</h2>
    <div class="grid grid-cols-2 gap-2">
      <label class="text-sm block">Buka<input type="time" name="buka" value="{{ old('buka', $buka) }}" class="w-full border rounded p-2 mt-1"></label>
      <label class="text-sm block">Tutup<input type="time" name="tutup" value="{{ old('tutup', $tutup) }}" class="w-full border rounded p-2 mt-1"></label>
    </div>
    <p class="text-xs text-gray-500">Tutup tengah malam: isi 00:00. Kosongkan keduanya untuk menyembunyikan jam.</p>
  </div>

  <div class="bg-white rounded-lg shadow p-4 space-y-3" id="form-link">
    <h2 class="font-semibold">Link di header</h2>
    <p class="text-xs text-gray-500">Maksimal 8. Link pertama jadi tombol utama. Alamat bisa berupa link web atau email.</p>
    <div class="space-y-2" data-list>
      @foreach(old('links', $links) as $i => $l)
        <div class="border rounded-lg p-2 space-y-2" data-row>
          <input name="links[{{ $i }}][label]" value="{{ $l['label'] ?? '' }}" maxlength="40" placeholder="Teks tombol" class="w-full border rounded p-2 text-sm">
          <input name="links[{{ $i }}][url]" value="{{ $l['url'] ?? '' }}" maxlength="300" placeholder="https://... atau email" class="w-full border rounded p-2 text-sm">
          <div class="flex justify-end gap-1">
            <button type="button" data-up class="border rounded px-3 py-1 text-sm" aria-label="Naikkan">&#8593;</button>
            <button type="button" data-down class="border rounded px-3 py-1 text-sm" aria-label="Turunkan">&#8595;</button>
            <button type="button" data-del class="text-red-600 text-xs px-2">Hapus</button>
          </div>
        </div>
      @endforeach
    </div>
    <template><div class="border rounded-lg p-2 space-y-2" data-row>
      <input name="links[__i__][label]" maxlength="40" placeholder="Teks tombol" class="w-full border rounded p-2 text-sm">
      <input name="links[__i__][url]" maxlength="300" placeholder="https://... atau email" class="w-full border rounded p-2 text-sm">
      <div class="flex justify-end gap-1">
        <button type="button" data-up class="border rounded px-3 py-1 text-sm" aria-label="Naikkan">&#8593;</button>
        <button type="button" data-down class="border rounded px-3 py-1 text-sm" aria-label="Turunkan">&#8595;</button>
        <button type="button" data-del class="text-red-600 text-xs px-2">Hapus</button>
      </div>
    </div></template>
    <button type="button" data-add class="w-full border rounded p-2 text-sm">+ Tambah link</button>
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
@endif

<script>
// Daftar yang bisa ditambah, dihapus, dan diurutkan (section dan link header).
['form-section', 'form-link'].forEach(function (id) {
  var box = document.getElementById(id); if (!box) return;
  var list = box.querySelector('[data-list]'), tpl = box.querySelector('template'), add = box.querySelector('[data-add]');
  var max = id === 'form-link' ? 8 : 20, next = 1000;
  function cek() { add.hidden = list.children.length >= max; }
  // Nomor ulang nama isian supaya urutan tersimpan sesuai tampilan.
  function urut() {
    Array.prototype.forEach.call(list.children, function (row, i) {
      row.querySelectorAll('input').forEach(function (el) { el.name = el.name.replace(/\[[^\]]*\]/, '[' + i + ']'); });
    });
    cek();
  }
  add.addEventListener('click', function () {
    list.insertAdjacentHTML('beforeend', tpl.innerHTML.replace(/__i__/g, next++));
    urut(); list.lastElementChild.querySelector('input').focus();
  });
  list.addEventListener('click', function (e) {
    var b = e.target.closest('button'); if (!b) return;
    var row = b.closest('[data-row]');
    if (b.hasAttribute('data-del')) row.remove();
    else if (b.hasAttribute('data-up') && row.previousElementSibling) list.insertBefore(row, row.previousElementSibling);
    else if (b.hasAttribute('data-down') && row.nextElementSibling) list.insertBefore(row.nextElementSibling, row);
    urut();
  });
  urut();
});
</script>
@endsection
