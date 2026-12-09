@extends('layouts.app')
@section('title', 'Meja & QR')
@section('head')
<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
<style>
  .qr-box{width:100%;aspect-ratio:1/1;max-width:260px;margin:0 auto}
  .qr-box img{width:100%;height:auto;display:block}
</style>
@endsection
@section('content')
<div x-data="{ tab: new URLSearchParams(location.search).get('tab') === 'qr' ? 'qr' : 'meja' }">
  <h1 class="text-xl font-bold mb-3">Meja &amp; QR</h1>
  @if($info = session('meja_nonaktif'))
  <div x-data="{ show: true }" x-show="show" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4" @keydown.escape.window="show=false">
    <div class="bg-white rounded-xl shadow-xl w-full max-w-sm p-5 relative text-gray-800" role="dialog" aria-modal="true" @click.outside="show=false">
      <button type="button" @click="show=false" aria-label="Tutup" class="absolute top-3 right-3 text-gray-400 text-xl">&times;</button>
      <h2 class="font-bold text-lg mb-1">Meja sudah punya pesanan</h2>
      <p class="text-sm text-gray-600 mb-4">Meja <b>{{ $info['name'] }}</b> pernah dipakai pesanan. Nonaktifkan saja? Kalau dihapus, pesanan lama tetap ada di laporan.</p>
      <div class="grid grid-cols-2 gap-2">
        <form method="POST" action="{{ route('admin.tables.destroy', $info['id']) }}">@csrf @method('DELETE')
          <input type="hidden" name="force" value="1">
          <button class="w-full border border-red-300 text-red-600 rounded-lg py-2.5 font-semibold">Hapus</button>
        </form>
        <form method="POST" action="{{ route('admin.tables.deactivate', $info['id']) }}">@csrf
          <button class="w-full bg-slate-800 text-white rounded-lg py-2.5 font-semibold">Ya, nonaktifkan</button>
        </form>
      </div>
    </div>
  </div>
  @endif
  <div class="flex gap-2 mb-3">
    <button type="button" @click="tab='meja'" :class="tab === 'meja' ? 'bg-slate-800 text-white border-slate-800' : 'bg-white text-gray-700 border-slate-300'" class="border-2 rounded-lg px-3 py-1.5 text-sm font-semibold">Meja <span class="opacity-80">{{ $tables->count() }}</span></button>
    <button type="button" @click="tab='qr'" :class="tab === 'qr' ? 'bg-slate-800 text-white border-slate-800' : 'bg-white text-gray-700 border-slate-300'" class="border-2 rounded-lg px-3 py-1.5 text-sm font-semibold">Cetak QR</button>
  </div>
  <div x-show="tab === 'meja'">
<form method="POST" action="{{ route('admin.tables.store') }}" class="flex gap-2 mb-4">@csrf
  <input name="name" placeholder="Nama meja, mis. Meja 4" class="border rounded-lg p-2 flex-1" required>
  <button class="bg-slate-800 text-white px-4 rounded-lg">Tambah</button>
</form>
<div class="space-y-2">
@foreach($tables as $t)
  <div class="bg-white rounded-lg p-3 shadow-sm flex flex-wrap gap-2 items-center">
    <form method="POST" action="{{ route('admin.tables.update', $t) }}" class="flex flex-wrap gap-2 items-center flex-1">@csrf @method('PUT')
      <input name="name" value="{{ $t->name }}" class="border rounded-lg p-1">
      <label class="text-sm"><input type="checkbox" name="is_active" value="1" @checked($t->is_active)> Aktif</label>
      <label class="text-sm"><input type="checkbox" name="regen" value="1"> Ganti token QR</label>
      <button class="bg-slate-800 text-white text-sm px-3 py-1 rounded-lg">Simpan</button>
    </form>
    <form method="POST" action="{{ route('admin.tables.destroy', $t) }}" onsubmit="return confirm('Hapus?')">@csrf @method('DELETE')<button class="text-red-600 text-sm">Hapus</button></form>
  </div>
@endforeach
</div>
  </div>
  <div x-show="tab === 'qr'" x-cloak>
    @include('admin._qr_section', ['qrTables' => $tables->where('is_active', true)->values()])
  </div>
</div>
@endsection
