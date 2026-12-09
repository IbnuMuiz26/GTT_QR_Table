@extends('layouts.app')
@section('title', 'Kode Void')
@section('content')
<div class="max-w-md mx-auto">
<h1 class="text-xl font-bold mb-3">Kode Void</h1>

@if($result)
<div class="bg-white rounded-xl shadow p-5 mb-4 text-center">
  <div class="text-sm text-gray-500">Kode Void</div>
  <div class="text-4xl font-mono font-bold tracking-widest my-2 select-all">{{ $result['code'] }}</div>
  <div class="text-sm text-gray-600 space-y-0.5">
    <div>Diterbitkan oleh {{ auth()->user()->name }} (NIK {{ auth()->user()->email }})</div>
    <div>NIK {{ $result['user']->email }} · {{ $result['user']->name }}</div>
    <div>Pesanan {{ $result['order']->code }} · {{ $result['order']->table->name ?? '-' }} · Rp {{ number_format($result['order']->total,0,',','.') }}</div>
    <div>{{ $result['order']->payment_status === 'paid' ? 'Lunas' : 'Belum bayar' }} · {{ $result['order']->status === 'done' ? 'Selesai' : 'Belum selesai' }}</div>
    <div class="font-semibold">Berlaku untuk tanggal {{ \Illuminate\Support\Carbon::createFromFormat('Y-m-d', $result['date'])->format('d/m/Y') }}</div>
  </div>
</div>
@endif

@if((int) auth()->user()->grade < 5)
<p class="text-sm text-gray-600 bg-yellow-50 rounded-lg p-3 mb-3">Staff bisa menerbitkan kode untuk pesanan sampai Rp {{ number_format(\App\Support\VoidCode::staffLimit(), 0, ',', '.') }}. Di atasnya hanya Admin.</p>
@endif

<form method="POST" action="{{ route('staff.voidcode.generate') }}" class="bg-white rounded-xl shadow p-4 space-y-3">
  @csrf
  <div>
    <label class="text-xs text-gray-500 block mb-1">NIK Karyawan yang akan void</label>
    <input name="nik" type="text" inputmode="numeric" pattern="[0-9]{8}" maxlength="8" required
           oninput="this.value=this.value.replace(/\D/g,'')"
           value="{{ old('nik', request('nik')) }}" placeholder="8 digit" class="w-full border rounded-lg p-2">
  </div>
  <div>
    <label class="text-xs text-gray-500 block mb-1">Kode Pesanan</label>
    <input name="order_code" type="text" required maxlength="40" autocapitalize="characters"
           oninput="this.value=this.value.toUpperCase().replace(/\s/g,'')"
           value="{{ old('order_code', request('order_code')) }}" placeholder="{{ \App\Support\CurrentStore::code() ?: \App\Support\StoreCode::code() }}..." class="w-full border rounded-lg p-2 font-mono">
  </div>
  <div>
    <label class="text-xs text-gray-500 block mb-1">Tanggal berlaku</label>
    <input name="date" type="date" required value="{{ old('date', request('date', now()->format('Y-m-d'))) }}" class="w-full border rounded-lg p-2">
    <p class="text-xs text-gray-400 mt-1">Tanggal server sekarang: {{ now()->format('d/m/Y') }}. Kode hanya diterima kalau tanggalnya sama dengan tanggal server saat void.</p>
  </div>
  <button class="w-full text-white rounded-lg p-2" style="background:var(--brand-primary)">Buat Kode</button>
</form>
</div>
@endsection
