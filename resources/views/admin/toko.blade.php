@extends('layouts.app')
@section('title', 'Toko')
@section('content')
<h1 class="text-xl font-bold mb-1">Toko</h1>
<p class="text-sm text-gray-500 mb-3">Tiap toko punya menu, meja/QR, karyawan, pesanan, shift, dan pengaturan sendiri. Pilih "Kelola" untuk berpindah toko.</p>

<div class="bg-white rounded-xl shadow p-4 mb-6 max-w-lg">
  <h2 class="font-semibold mb-2">Tambah Toko Baru</h2>
  <form method="POST" action="{{ route('admin.toko.store') }}" class="space-y-2">
    @csrf
    <input name="code" value="{{ old('code') }}" maxlength="6" required autocomplete="off" autocapitalize="characters" placeholder="Kode toko (2-6 huruf/angka, mis. GTT2)"
           oninput="this.value=this.value.toUpperCase().replace(/[^A-Z0-9]/g,'')" class="border rounded-lg w-full p-2 font-mono tracking-widest">
    <input name="name" value="{{ old('name') }}" maxlength="100" required placeholder="Nama toko" class="border rounded-lg w-full p-2">
    <input name="address" value="{{ old('address') }}" maxlength="200" placeholder="Alamat (opsional)" class="border rounded-lg w-full p-2">
    <input name="phone" value="{{ old('phone') }}" maxlength="50" placeholder="Kontak (opsional)" class="border rounded-lg w-full p-2">
    <p class="text-xs text-gray-500">Kode toko dipakai sebagai awalan kode pesanan dan wajib diisi saat login di perangkat toko itu.</p>
    <button class="bg-slate-800 text-white rounded-lg px-4 py-2 w-full">Buat Toko</button>
  </form>
</div>

<h2 class="font-semibold mb-2">Daftar Toko</h2>
<div class="space-y-3">
  @foreach($stores as $s)
  <div class="bg-white rounded-xl shadow p-4 {{ $s->id === $currentId ? 'ring-2 ring-orange-500' : '' }}">
    <div class="flex items-center justify-between gap-2 mb-2">
      <div class="text-xs text-gray-500">
        {{ $counts['users'][$s->id] ?? 0 }} akun · {{ $counts['tables'][$s->id] ?? 0 }} meja · {{ $counts['menus'][$s->id] ?? 0 }} menu
      </div>
      @if($s->id === $currentId)
        <span class="text-xs font-semibold text-orange-600">Sedang dikelola</span>
      @elseif($s->is_active)
        <form method="POST" action="{{ route('admin.toko.enter', $s) }}">@csrf
          <button class="bg-slate-800 text-white text-sm px-3 py-1 rounded-lg">Kelola</button>
        </form>
      @else
        <span class="text-xs text-gray-400">Nonaktif</span>
      @endif
    </div>
    <form method="POST" action="{{ route('admin.toko.update', $s) }}" class="space-y-2"
          onsubmit="var c=this.code.value;return c==='{{ $s->code }}'||confirm('Ganti kode toko ke '+c+'? Perangkat toko ini harus mengatur ulang kodenya di halaman login. Pesanan lama tetap memakai kode lama.')">
      @csrf @method('PUT')
      <div class="grid grid-cols-3 gap-2">
        <input name="code" value="{{ $s->code }}" maxlength="6" required autocapitalize="characters"
               oninput="this.value=this.value.toUpperCase().replace(/[^A-Z0-9]/g,'')" class="border rounded-lg p-2 font-mono tracking-widest col-span-1">
        <input name="name" value="{{ $s->name }}" maxlength="100" required placeholder="Nama toko" class="border rounded-lg p-2 col-span-2">
      </div>
      <input name="address" value="{{ $s->address }}" maxlength="200" placeholder="Alamat" class="border rounded-lg w-full p-2">
      <input name="phone" value="{{ $s->phone }}" maxlength="50" placeholder="Kontak" class="border rounded-lg w-full p-2">
      <div class="flex items-center justify-between">
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_active" value="1" @checked($s->is_active)> Aktif (bisa login & menerima pesanan)</label>
        <button class="bg-slate-800 text-white text-sm px-3 py-1 rounded-lg">Simpan</button>
      </div>
    </form>
  </div>
  @endforeach
</div>
@endsection
