@extends('layouts.app')
@section('title', 'Laporan Harian')
@section('content')
<style>@media print{nav,.no-print{display:none !important}}</style>
<div class="no-print flex justify-between items-end mb-4 flex-wrap gap-2">
  <form method="GET" class="flex gap-2 items-end">
    <div>
      <label class="text-xs text-gray-500 block">Tanggal</label>
      <input type="date" name="date" value="{{ $date->format('Y-m-d') }}" class="border rounded p-2">
    </div>
    <button class="bg-slate-700 text-white rounded px-4 py-2">Lihat</button>
  </form>
  <button onclick="window.print()" class="bg-slate-800 text-white rounded px-4 py-2">Cetak</button>
</div>

<h1 class="text-xl font-bold mb-3">Laporan Harian - {{ $date->format('d/m/Y') }}</h1>

<div class="grid grid-cols-2 md:grid-cols-4 gap-3 mb-4">
  <div class="bg-white rounded shadow p-3 text-center"><div class="text-xs text-gray-500">Jumlah Struk</div><div class="text-lg font-bold">{{ $summary['count'] }}</div></div>
  <div class="bg-white rounded shadow p-3 text-center"><div class="text-xs text-gray-500">Total Omzet</div><div class="text-lg font-bold">Rp {{ number_format($summary['total'],0,',','.') }}</div></div>
  <div class="bg-white rounded shadow p-3 text-center"><div class="text-xs text-gray-500">Cash</div><div class="text-lg font-bold">Rp {{ number_format($summary['cash'],0,',','.') }}</div></div>
  <div class="bg-white rounded shadow p-3 text-center"><div class="text-xs text-gray-500">QRIS</div><div class="text-lg font-bold">Rp {{ number_format($summary['qris'],0,',','.') }}</div></div>
</div>

<div class="no-print bg-white rounded-lg shadow p-4 mb-4" x-data="{ eodOpen:false, errOpen: {{ $errors->has('eod') ? 'true' : 'false' }} }">
  <div x-show="errOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4">
    <div class="bg-white rounded-xl shadow-xl w-full max-w-xs p-5 relative text-center">
      <button type="button" @click="errOpen=false" class="absolute top-3 right-3 text-gray-400 text-xl">&times;</button>
      <div class="text-3xl mb-2">⚠️</div>
      <p class="text-sm text-gray-700 mb-4">{{ $errors->first('eod') }}</p>
      <button type="button" @click="errOpen=false" class="w-full bg-slate-800 text-white rounded px-4 py-2">OK</button>
    </div>
  </div>
  @if($dayClosure)
    <div class="bg-green-100 text-green-800 rounded p-3 text-sm">✅ Hari ini sudah ditutup (EOD) oleh {{ $dayClosure->closer->name ?? '-' }} pada {{ $dayClosure->closed_at->format('d/m/Y H:i') }}.</div>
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

<h2 class="font-bold mb-2">Shift pada tanggal ini</h2>
<div class="space-y-2 mb-4">
  @forelse($shifts as $s)
    <div class="bg-white rounded shadow p-3 text-sm">
      <div class="flex justify-between"><span>{{ $s->opener->name ?? '-' }} → {{ $s->closer->name ?? '(belum ditutup)' }}</span><span class="text-green-700">CLOSED</span></div>
      <div class="text-gray-500">{{ $s->opened_at->format('H:i') }} - {{ $s->closed_at?->format('H:i') }}</div>
      <div class="flex justify-between mt-1"><span>Setoran: Rp {{ number_format($s->setoran,0,',','.') }}</span>
      <span>Selisih:
        @if($s->selisih > 0) <b class="text-green-700">+{{ number_format($s->selisih,0,',','.') }}</b>
        @elseif($s->selisih < 0) <b class="text-red-700">-{{ number_format(abs($s->selisih),0,',','.') }}</b>
        @else <b>0</b> @endif
      </span></div>
      <a href="{{ route('staff.shift.print', $s) }}" target="_blank" class="no-print text-xs text-blue-600 underline">Cetak struk shift ini</a>
    </div>
  @empty
    <p class="text-gray-500 text-sm">Tidak ada shift yang sudah ditutup pada tanggal ini.</p>
  @endforelse
</div>

<h2 class="font-bold mb-2">Daftar Transaksi Lunas ({{ $orders->count() }} struk)</h2>
<div class="bg-white rounded shadow divide-y text-sm">
  @forelse($orders as $o)
    <div class="p-3 flex justify-between">
      <span>{{ $o->code }} · {{ $o->paid_at?->format('H:i') }} · {{ strtoupper($o->payment_method) }}</span>
      <span class="font-semibold">Rp {{ number_format($o->total,0,',','.') }}</span>
    </div>
  @empty
    <p class="p-3 text-gray-500">Belum ada transaksi lunas.</p>
  @endforelse
</div>
@endsection
