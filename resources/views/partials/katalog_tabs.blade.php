{{-- Tab Menu | Adds | Beranda; dipakai di halaman Menu dan halaman Beranda/Adds. Kartu harga hanya tampil di tab Beranda. --}}
<div class="flex gap-2 overflow-x-auto mb-4">
  @foreach([
    ['produk', 'Menu', route('admin.menus')],
    ['section', 'Adds', route('admin.katalog.form', ['tab' => 'section'])],
    ['header', 'Beranda', route('admin.katalog.form')],
  ] as [$key, $label, $href])
    <a href="{{ $href }}" class="shrink-0 rounded-full px-4 py-2 text-sm border {{ $aktif === $key ? 'bg-slate-800 text-white border-slate-800' : 'bg-white text-slate-700' }}">{{ $label }}</a>
  @endforeach
</div>
{{-- Sakelar harga halaman publik (per toko); hanya di tab Beranda --}}
@if($aktif === 'header')
@php $harga = \App\Models\Setting::get('katalog_harga', '0') === '1'; @endphp
<form method="POST" action="{{ route('admin.katalog.harga') }}" class="bg-white rounded-lg shadow p-4 max-w-md mb-4 flex items-center justify-between gap-3">
  @csrf
  <div class="min-w-0"><h2 class="font-semibold">Harga di halaman Beranda</h2><p class="text-xs text-gray-500">{{ $harga ? 'Harga sedang tampil.' : 'Harga sedang disembunyikan.' }}</p></div>
  <button class="shrink-0 rounded px-3 py-2 text-sm {{ $harga ? 'bg-slate-800 text-white' : 'bg-orange-600 text-white' }}">{{ $harga ? 'Sembunyikan harga' : 'Tampilkan harga' }}</button>
</form>
@endif
