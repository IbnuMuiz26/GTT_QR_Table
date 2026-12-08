{{-- Tab pengaturan halaman menu; tab di halaman Menu (Produk, Header & Link). Section dikelola di tab Produk. --}}
<div class="flex gap-2 overflow-x-auto mb-4">
  @foreach([
    ['produk', 'Produk', route('admin.menus')],
    ['tampilan', 'Header & Link', route('admin.menus', ['tab' => 'tampilan'])],
  ] as [$key, $label, $href])
    <a href="{{ $href }}" class="shrink-0 rounded-full px-4 py-2 text-sm border {{ $aktif === $key ? 'bg-slate-800 text-white border-slate-800' : 'bg-white text-slate-700' }}">{{ $label }}</a>
  @endforeach
</div>
{{-- Sakelar harga halaman menu publik (per toko) --}}
@php $harga = \App\Models\Setting::get('katalog_harga', '0') === '1'; @endphp
<form method="POST" action="{{ route('admin.katalog.harga') }}" class="bg-white rounded-lg shadow p-4 max-w-md mb-4 flex items-center justify-between gap-3">
  @csrf
  <div class="min-w-0"><h2 class="font-semibold">Harga di halaman menu</h2><p class="text-xs text-gray-500">{{ $harga ? 'Harga sedang tampil.' : 'Harga sedang disembunyikan.' }}</p></div>
  <button class="shrink-0 rounded px-3 py-2 text-sm {{ $harga ? 'bg-slate-800 text-white' : 'bg-orange-600 text-white' }}">{{ $harga ? 'Sembunyikan harga' : 'Tampilkan harga' }}</button>
</form>
