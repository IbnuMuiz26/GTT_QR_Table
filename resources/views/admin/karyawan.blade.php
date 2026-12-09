@extends('layouts.app')
@section('title', 'Karyawan')
@section('content')
<h1 class="text-xl font-bold mb-1">Karyawan</h1>
@php $curStore = \App\Support\CurrentStore::store(); @endphp
<p class="text-sm text-gray-500 mb-3">Toko: <b>{{ $curStore?->code }}</b>{{ $curStore ? ' - ' . $curStore->name : '' }}@if(auth()->user()->isOwner()) · ganti toko di menu Toko @endif</p>

<div class="bg-white rounded-xl shadow p-4 mb-6 max-w-lg">
  <h2 class="font-semibold mb-2">Daftarkan Akun Baru</h2>
  <form method="POST" action="{{ route('admin.karyawan.store') }}" class="space-y-2">
    @csrf
    <input name="name" placeholder="Nama Karyawan" required maxlength="80" class="border rounded-lg w-full p-2">
    <input name="nik" type="text" inputmode="numeric" pattern="[0-9]{8}" maxlength="8" oninput="this.value=this.value.replace(/\D/g,'')" placeholder="NIK (8 digit)" value="{{ old('nik') }}" required class="border rounded-lg w-full p-2">
    <input name="password" type="password" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" autocomplete="new-password" oninput="this.value=this.value.replace(/\D/g,'')" placeholder="Password (6 digit angka)" required class="border rounded-lg w-full p-2">
    <select name="grade" required class="border rounded-lg w-full p-2">
      <option value="3">Grade 3 - Kasir</option>
      <option value="4">Grade 4 - Staff</option>
      @if(auth()->user()->isOwner())<option value="5">Grade 5 - Admin (semua toko)</option>@endif
    </select>
    <p class="text-xs text-gray-500">Kasir dan Staff terdaftar di toko {{ $curStore?->code }} dan hanya bisa login dengan kode toko itu.@if(auth()->user()->isOwner()) Admin (Grade 5) bisa mengakses semua toko.@endif</p>
    <button class="bg-slate-800 text-white rounded-lg px-4 py-2 w-full">Tambah</button>
  </form>
</div>

<h2 class="font-semibold mb-2">Daftar Akun</h2>
<div class="space-y-3">
  @foreach($users as $u)
  @php $can = in_array($u->id, $manageIds, true); @endphp
  @if(!$can)
  <div class="bg-white rounded-xl shadow p-4 text-sm">
    <div class="text-xs text-gray-500">{{ $u->store_id === null ? 'Semua toko' : 'Toko ' . ($u->store?->code ?? '-') }}</div>
    <div class="font-semibold">{{ $u->name }} <span class="font-normal text-gray-500">· NIK {{ $u->email }} · Grade {{ $u->grade }}</span></div>
    <div class="text-xs text-gray-400">Hanya Admin yang bisa mengubah akun ini.</div>
  </div>
  @else
  <div class="bg-white rounded-xl shadow p-4">
    <form method="POST" action="{{ route('admin.karyawan.update', $u) }}" class="space-y-2">
      @csrf @method('PUT')
      <div class="text-xs text-gray-500">{{ $u->store_id === null ? 'Semua toko' : 'Toko ' . ($u->store?->code ?? '-') }}</div>
      <div class="grid grid-cols-2 gap-2">
        <input name="name" value="{{ $u->name }}" placeholder="Nama Karyawan" required maxlength="80" class="border rounded-lg p-2">
        <input name="nik" type="text" inputmode="numeric" pattern="[0-9]{8}" maxlength="8" oninput="this.value=this.value.replace(/\D/g,'')" value="{{ $u->email }}" placeholder="NIK (8 digit)" required class="border rounded-lg p-2">
      </div>
      <div class="grid grid-cols-2 gap-2">
        <select name="grade" class="border rounded-lg p-2">
          <option value="3" @selected($u->grade == 3)>Grade 3 - Kasir</option>
          <option value="4" @selected($u->grade == 4)>Grade 4 - Staff</option>
          @if(auth()->user()->isOwner())<option value="5" @selected($u->grade == 5)>Grade 5 - Admin</option>@endif
        </select>
        <input name="password" type="password" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" autocomplete="new-password" oninput="this.value=this.value.replace(/\D/g,'')" placeholder="Ganti password (6 digit)" class="border rounded-lg p-2">
      </div>
      <div class="flex gap-2">
        <button class="bg-slate-800 text-white text-sm px-3 py-1 rounded-lg">Simpan</button>
        @if($u->id !== auth()->id())
        <button type="button" onclick="document.getElementById('del-{{ $u->id }}').submit()" class="bg-red-600 text-white text-sm px-3 py-1 rounded-lg">Hapus</button>
        @endif
      </div>
    </form>
    @if($u->id !== auth()->id())
    <form id="del-{{ $u->id }}" method="POST" action="{{ route('admin.karyawan.destroy', $u) }}" class="hidden" onsubmit="return confirm('Hapus akun {{ $u->name }}?')">@csrf @method('DELETE')</form>
    @endif
  </div>
  @endif
  @endforeach
</div>
@endsection
