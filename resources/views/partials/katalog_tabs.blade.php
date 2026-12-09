{{-- Tab Produk | Kategori | Katalog; dipakai di halaman Produk dan halaman Katalog/Kategori. Kartu harga hanya tampil di tab Katalog. --}}
@php
  $seg = fn ($key) => $aktif === $key ? 'bg-slate-800 text-white' : 'bg-white text-slate-700';
@endphp
{{-- Produk | Kategori menempel jadi satu blok persegi panjang; Katalog berdiri sendiri --}}
<div class="flex items-center gap-2 overflow-x-auto mb-4">
  <div class="shrink-0 inline-flex overflow-hidden rounded-lg border border-slate-300 text-sm">
    <a href="{{ route('admin.menus') }}" class="px-5 py-2 {{ $seg('produk') }}" @if($aktif === 'produk') aria-current="page" @endif>Produk</a>
    <a href="{{ route('admin.katalog.form', ['tab' => 'section']) }}" class="px-5 py-2 border-l border-slate-300 {{ $seg('section') }}" @if($aktif === 'section') aria-current="page" @endif>Kategori</a>
  </div>
  <a href="{{ route('admin.katalog.form') }}" class="shrink-0 rounded-lg px-5 py-2 text-sm border {{ $aktif === 'header' ? 'bg-slate-800 text-white border-slate-800' : 'bg-white text-slate-700 border-slate-300' }}" @if($aktif === 'header') aria-current="page" @endif>Beranda</a>
</div>
{{-- Sakelar harga halaman publik (per toko); hanya di tab Katalog --}}
@if($aktif === 'header')
@php $harga = \App\Models\Setting::get('katalog_harga', '0') === '1'; @endphp
<form method="POST" action="{{ route('admin.katalog.harga') }}" class="bg-white rounded-lg shadow p-4 max-w-md mb-4 flex items-center justify-between gap-3">
  @csrf
  <div class="min-w-0"><h2 class="font-semibold">Harga di halaman Beranda</h2><p class="text-xs text-gray-500">{{ $harga ? 'Harga sedang tampil.' : 'Harga sedang disembunyikan.' }}</p></div>
  <button class="shrink-0 rounded px-3 py-2 text-sm {{ $harga ? 'bg-slate-800 text-white' : 'bg-orange-600 text-white' }}">{{ $harga ? 'Sembunyikan harga' : 'Tampilkan harga' }}</button>
</form>
@endif
