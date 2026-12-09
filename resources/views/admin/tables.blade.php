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
  <h1 class="text-xl font-bold mb-2">Meja &amp; QR</h1>
  @if($info = session('meja_nonaktif'))
  <div x-data="{ show: true }" x-show="show" role="alert" class="mb-3 flex items-start gap-3 rounded-lg border border-amber-300 bg-amber-50 p-3 text-sm text-amber-900">
    <p class="flex-1 min-w-0">Meja <b>{{ $info['name'] }}</b> sudah punya pesanan. Nonaktifkan saja? Pesanan lama tetap ada di laporan walau meja dihapus.</p>
    <form method="POST" action="{{ route('admin.tables.destroy', $info['id']) }}" class="shrink-0">@csrf @method('DELETE')
      <input type="hidden" name="force" value="1">
      <button class="rounded-md bg-red-600 px-3 py-1.5 font-semibold text-white">Hapus</button>
    </form>
    <form method="POST" action="{{ route('admin.tables.deactivate', $info['id']) }}" class="shrink-0">@csrf
      <button class="rounded-md bg-amber-600 px-3 py-1.5 font-semibold text-white">Ya</button>
    </form>
    <button type="button" @click="show=false" aria-label="Tutup" class="shrink-0 px-1 text-xl leading-none text-amber-700">&times;</button>
  </div>
  @endif
  <div class="flex gap-2 mb-3">
    <button type="button" @click="tab='meja'" :class="tab === 'meja' ? 'bg-slate-800 text-white border-slate-800' : 'bg-white text-gray-700 border-slate-300'" class="border-2 rounded-lg px-3 py-1.5 text-sm font-semibold">Meja <span class="opacity-80">{{ $tables->count() }}</span></button>
    <button type="button" @click="tab='qr'" :class="tab === 'qr' ? 'bg-orange-600 text-white border-orange-600' : 'bg-white text-gray-700 border-slate-300'" class="border-2 rounded-lg px-3 py-1.5 text-sm font-semibold">Cetak QR</button>
  </div>
  <div x-show="tab === 'meja'">
<form method="POST" action="{{ route('admin.tables.store') }}" class="flex gap-2 mb-4">@csrf
  <input name="name" placeholder="Nama meja, mis. Meja 4" class="border rounded p-2 flex-1" required>
  <button class="bg-slate-800 text-white px-4 rounded">Tambah</button>
</form>
<div class="space-y-2">
@foreach($tables as $t)
  <div class="bg-white rounded p-3 shadow-sm flex flex-wrap gap-2 items-center">
    <form method="POST" action="{{ route('admin.tables.update', $t) }}" class="flex flex-wrap gap-2 items-center flex-1">@csrf @method('PUT')
      <input name="name" value="{{ $t->name }}" class="border rounded p-1">
      <label class="text-sm"><input type="checkbox" name="is_active" value="1" @checked($t->is_active)> Aktif</label>
      <label class="text-sm"><input type="checkbox" name="regen" value="1"> Ganti token QR</label>
      <button class="bg-blue-600 text-white text-sm px-3 py-1 rounded">Simpan</button>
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
