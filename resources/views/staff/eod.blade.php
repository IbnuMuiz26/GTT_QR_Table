@extends('layouts.app')
@section('title', 'EOD')
@section('content')
<h1 class="text-xl font-bold mb-3">Tutup Hari (EOD)</h1>
<form method="GET" class="mb-4 flex gap-2 items-end">
  <div>
    <label class="text-xs text-gray-500 block">Tanggal</label>
    <input type="date" name="date" value="{{ $date->format('Y-m-d') }}" class="border rounded p-2">
  </div>
  <button class="bg-slate-700 text-white rounded px-4 py-2">Proses</button>
</form>

<div class="bg-white rounded-lg shadow p-4 max-w-md" x-data="{ eodOpen:false, errOpen: {{ $errors->has('eod') ? 'true' : 'false' }} }">
  <div x-show="errOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4">
    <div class="bg-white rounded-xl shadow-xl w-full max-w-xs p-5 relative text-center">
      <button type="button" @click="errOpen=false" class="absolute top-3 right-3 text-gray-400 text-xl">&times;</button>
      <div class="text-3xl mb-2">⚠️</div>
      <p class="text-sm text-gray-700 mb-4">{{ $errors->first('eod') }}</p>
      <button type="button" @click="errOpen=false" class="w-full bg-slate-800 text-white rounded px-4 py-2">OK</button>
    </div>
  </div>
  @if($dayClosure)
    <div class="bg-green-100 text-green-800 rounded p-3 text-sm">✅ Tanggal ini sudah di-EOD oleh {{ $dayClosure->closer->name ?? '-' }} pada {{ $dayClosure->closed_at->format('d/m/Y H:i') }}. Tidak bisa EOD ulang.</div>
  @elseif($unpaidToday > 0)
    <div class="bg-red-100 text-red-800 rounded p-3 text-sm">⚠️ Belum bisa EOD. Masih ada {{ $unpaidToday }} pesanan yang belum dibayar hari ini.</div>
  @else
    <button type="button" @click="eodOpen=true" class="bg-red-700 text-white rounded px-4 py-2 font-semibold w-full">Tutup Hari (EOD)</button>
    <div x-show="eodOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4">
      <div class="bg-white rounded-xl shadow-xl w-full max-w-xs p-5 relative" @click.outside="eodOpen=false">
        <button type="button" @click="eodOpen=false" class="absolute top-3 right-3 text-gray-400 text-xl">&times;</button>
        <h3 class="font-bold mb-2">Konfirmasi EOD</h3>
        <p class="text-sm text-gray-600 mb-4">Aktifitas Transaksi Akan Pending Selama Proses EOD Berlangsung.</p>
        <form method="POST" action="{{ route('staff.eod.close') }}">
          @csrf
          <input type="hidden" name="date" value="{{ $date->format('Y-m-d') }}">
          <button class="w-full bg-red-700 text-white rounded px-4 py-2 font-semibold">Proses</button>
        </form>
      </div>
    </div>
  @endif
</div>
<p class="text-xs text-gray-400 mt-2">Rincian nominal & daftar transaksi bisa dilihat admin di menu Laporan.</p>
@endsection
