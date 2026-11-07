@extends('layouts.app')
@section('title', 'Meja')
@section('content')
<h1 class="text-xl font-bold mb-3">Meja / QR</h1>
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
@endsection
