{{-- Tab pengaturan halaman menu; dipakai di halaman Menu (Produk) dan Halaman Menu. --}}
<div class="flex gap-2 overflow-x-auto mb-4">
  @foreach([
    ['produk', 'Produk', route('admin.menus')],
    ['section', 'Section', route('admin.katalog.form', ['tab' => 'section'])],
    ['header', 'Header & Link', route('admin.katalog.form')],
  ] as [$key, $label, $href])
    <a href="{{ $href }}" class="shrink-0 rounded-full px-4 py-2 text-sm border {{ $aktif === $key ? 'bg-slate-800 text-white border-slate-800' : 'bg-white text-slate-700' }}">{{ $label }}</a>
  @endforeach
</div>
