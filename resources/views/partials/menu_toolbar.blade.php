{{-- Section, pencarian, dan tombol tambah di halaman Menu --}}
@php $jumlah = $menus->countBy(fn ($m) => \App\Support\Katalog::sectionOf($m, $sections)); @endphp
<div class="bg-white rounded-xl shadow p-4 mb-3" id="toolbar">
  <div class="flex items-center justify-between gap-2 mb-2">
    <h2 class="font-semibold">Section</h2>
    <a href="{{ route('admin.katalog.form', ['tab' => 'section']) }}" class="text-xs text-blue-600">Ganti nama / urutkan</a>
  </div>
  <div class="flex flex-wrap gap-2" data-chips>
    <button type="button" data-filter="" class="chip">Semua <span>{{ $menus->count() }}</span></button>
    @foreach($sections as $s)
      <button type="button" data-filter="{{ $s }}" class="chip">{{ $s }} <span>{{ $jumlah[$s] ?? 0 }}</span></button>
    @endforeach
    @if($jumlah['Lainnya'] ?? 0)<button type="button" data-filter="Lainnya" class="chip">Tanpa section <span>{{ $jumlah['Lainnya'] }}</span></button>@endif
  </div>
  <form method="POST" action="{{ route('admin.menus.section.add') }}" class="flex gap-2 mt-3">
    @csrf
    <input name="nama" maxlength="40" required placeholder="Nama section baru" class="flex-1 min-w-0 border rounded-lg p-2.5 text-sm">
    <button class="shrink-0 border border-slate-800 rounded-lg px-4 text-sm font-semibold">+ Section</button>
  </form>
</div>

<div class="flex gap-2 mb-3">
  <input type="search" id="cari" placeholder="Cari produk" aria-label="Cari produk" class="flex-1 min-w-0 border rounded-lg p-2.5 text-sm">
  <button type="button" id="tambah" aria-expanded="false" class="shrink-0 bg-slate-800 text-white rounded-lg px-4 text-sm font-semibold">+ Produk</button>
</div>
<style>.chip{border:1px solid #e5e7eb;border-radius:999px;padding:6px 12px;font-size:13px;background:#fff}.chip span{opacity:.6;margin-left:4px}.chip[aria-pressed="true"]{background:#1e293b;border-color:#1e293b;color:#fff}</style>
