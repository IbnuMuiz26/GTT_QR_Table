@extends('layouts.app')
@section('title', 'Laporan Harian')
@section('content')
@php
  $rp = fn ($n) => 'Rp ' . number_format($n, 0, ',', '.');
  $maxHour = collect($hourly)->max('total') ?: 1;
  $maxTop = $top->max('qty') ?: 1;
  $c = $eod['closure'];
@endphp
<style>@media print{nav,.no-print{display:none !important} body{background:#fff}}</style>

<div class="no-print flex flex-wrap items-center justify-between gap-2 mb-4" x-data="{ pr:false }">
  @include('staff._date_nav', ['route' => 'staff.laporan'])
  <button type="button" @click="pr=true" class="bg-slate-800 text-white rounded-lg px-4 py-2.5 text-sm font-semibold">Cetak</button>
  <div x-show="pr" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4" @keydown.escape.window="pr=false">
    <div class="bg-white rounded-xl shadow-xl w-full max-w-xs p-5 text-center" @click.outside="pr=false">
      <p class="font-bold text-lg mb-4">Cetak laporan penjualan {{ $date->isToday() ? 'hari ini' : 'tanggal ' . $date->format('d/m/Y') }}?</p>
      <div class="grid grid-cols-2 gap-2 mb-2">
        <a href="{{ route('staff.laporan.print', ['date' => $date->format('Y-m-d'), 'size' => 'kecil']) }}" target="_blank" @click="pr=false" class="bg-slate-800 text-white rounded-lg py-3 font-semibold">Kecil</a>
        <a href="{{ route('staff.laporan.print', ['date' => $date->format('Y-m-d'), 'size' => 'besar']) }}" target="_blank" @click="pr=false" class="bg-slate-800 text-white rounded-lg py-3 font-semibold">Besar</a>
      </div>
      <button type="button" @click="pr=false" class="w-full border rounded-lg py-2.5 font-semibold">Batal</button>
    </div>
  </div>
</div>

<div class="flex flex-wrap items-center gap-2 mb-3">
  <h1 class="text-xl font-bold">Laporan Harian · {{ $date->locale('id')->translatedFormat('l, d F Y') }}</h1>
  @if($c)<span class="text-xs font-semibold bg-green-100 text-green-800 rounded-full px-2.5 py-1">EOD ✓</span>
  @else<span class="text-xs font-semibold bg-amber-100 text-amber-800 rounded-full px-2.5 py-1">Belum EOD</span>@endif
</div>

{{-- Ringkasan --}}
<div class="bg-slate-800 text-white rounded-xl p-4 mb-3">
  <div class="text-xs text-slate-300">Total omzet</div>
  <div class="text-3xl font-bold">{{ $rp($summary['total']) }}</div>
  <div class="text-xs text-slate-300 mt-1">{{ $summary['count'] }} struk · {{ $summary['items'] }} item · rata-rata {{ $rp($summary['avg']) }}/struk</div>
</div>
<div class="grid grid-cols-2 md:grid-cols-3 gap-3 mb-4">
  <div class="bg-white rounded-xl shadow p-3"><div class="text-xs text-gray-500">Cash</div><div class="font-bold">{{ $rp($summary['cash']) }}</div></div>
  <div class="bg-white rounded-xl shadow p-3"><div class="text-xs text-gray-500">QRIS</div><div class="font-bold">{{ $rp($summary['qris']) }}</div></div>
  <div class="bg-white rounded-xl shadow p-3 col-span-2 md:col-span-1"><div class="text-xs text-gray-500">Void</div>
    <div class="font-bold {{ $summary['void_count'] ? 'text-red-700' : '' }}">{{ $summary['void_count'] }} pesanan @if($summary['void_count'])· {{ $rp($summary['void_total']) }}@endif</div></div>
  @if($summary['total'] > 0)
  <div class="bg-white rounded-xl shadow p-3 col-span-2 md:col-span-3">
    <div class="flex justify-between text-xs text-gray-500 mb-1"><span>Cash {{ 100 - $summary['qris_pct'] }}%</span><span>QRIS {{ $summary['qris_pct'] }}%</span></div>
    <div class="h-2.5 rounded-full bg-emerald-500 overflow-hidden"><div class="h-full bg-blue-600" style="width: {{ $summary['qris_pct'] }}%"></div></div>
  </div>
  @endif
</div>

{{-- EOD --}}
<div class="mb-4">@include('staff._eod_card')</div>

@if($summary['count'] > 0)
<div class="grid md:grid-cols-2 gap-3 mb-4">
  <div class="bg-white rounded-xl shadow p-4">
    <h2 class="font-bold mb-3">Penjualan per jam</h2>
    <div class="flex items-end gap-1.5 h-36">
      @foreach($hourly as $h)
        <div class="flex-1 flex flex-col items-center justify-end h-full min-w-0" title="{{ sprintf('%02d:00', $h['h']) }} · {{ $h['n'] }} struk · {{ $rp($h['total']) }}">
          <div class="text-[10px] text-gray-500 mb-0.5">{{ $h['n'] ?: '' }}</div>
          <div class="w-full rounded-t {{ $h['total'] ? 'bg-blue-600' : 'bg-gray-200' }}" style="height: {{ max(3, round($h['total'] / $maxHour * 100)) }}%"></div>
          <div class="text-[10px] text-gray-500 mt-1">{{ sprintf('%02d', $h['h']) }}</div>
        </div>
      @endforeach
    </div>
  </div>
  <div class="bg-white rounded-xl shadow p-4">
    <h2 class="font-bold mb-3">Menu terlaris</h2>
    <div class="space-y-2.5">
      @foreach($top as $i => $t)
        <div>
          <div class="flex justify-between text-sm gap-2"><span class="truncate">{{ $i + 1 }}. {{ $t['name'] }}</span><span class="shrink-0 font-semibold">{{ $t['qty'] }}x <span class="text-gray-400 font-normal">· {{ $rp($t['total']) }}</span></span></div>
          <div class="h-1.5 rounded-full bg-gray-100 mt-1"><div class="h-full rounded-full bg-amber-500" style="width: {{ round($t['qty'] / $maxTop * 100) }}%"></div></div>
        </div>
      @endforeach
    </div>
  </div>
</div>
@endif

{{-- Shift --}}
<div class="flex items-baseline justify-between mb-2">
  <h2 class="font-bold">Kasir &amp; setoran</h2>
  <div class="text-sm text-gray-600">Total Tunai <b class="text-gray-900">{{ $rp($cashCheck['expected']) }}</b></div>
</div>
<div class="bg-white rounded-xl shadow overflow-x-auto mb-4">
  @if($shifts->count())
  <table class="w-full text-sm">
    <thead class="text-xs text-gray-500">
      <tr class="border-b"><th colspan="2" class="text-left font-semibold px-3 pt-2.5">Kasir</th><th colspan="2" class="text-right font-semibold px-3 pt-2.5">Variance</th></tr>
      <tr class="border-b"><th class="text-left font-medium px-3 pb-1.5">NIK</th><th class="text-left font-medium px-3 pb-1.5">Nama</th><th class="text-right font-medium px-3 pb-1.5">Setoran</th><th class="text-right font-medium px-3 pb-1.5">Selisih</th></tr>
    </thead>
    <tbody class="divide-y">
      @foreach($shifts as $s)
      <tr class="align-top">
        <td class="px-3 py-2.5 font-mono text-xs">{{ $s->opener->email ?? '-' }}</td>
        <td class="px-3 py-2.5">{{ $s->opener->name ?? '-' }}
          <div class="text-xs text-gray-400">{{ $s->opened_at->format('H:i') }} – {{ $s->closed_at?->format('H:i') ?? 'berjalan' }}@if($s->status === 'closed') · <a href="{{ route('staff.shift.print', $s) }}" target="_blank" class="no-print text-blue-600 underline">Cetak Laporan</a>@endif</div></td>
        @if($s->status === 'open')
          <td class="px-3 py-2.5 text-right text-gray-400">—</td>
          <td class="px-3 py-2.5 text-right"><span class="text-xs font-semibold bg-amber-100 text-amber-800 rounded-full px-2 py-0.5">Belum clerek</span></td>
        @else
          <td class="px-3 py-2.5 text-right">{{ number_format($s->setoran,0,',','.') }}</td>
          <td class="px-3 py-2.5 text-right font-semibold {{ $s->selisih < 0 ? 'text-red-700' : ($s->selisih > 0 ? 'text-green-700' : '') }}">{{ $s->selisih > 0 ? '+' : ($s->selisih < 0 ? '-' : '') }}{{ number_format(abs($s->selisih),0,',','.') }}</td>
        @endif
      </tr>
      @endforeach
    </tbody>
  </table>
  @else
    <p class="text-gray-500 text-sm p-3">Tidak ada shift pada tanggal ini.</p>
  @endif
</div>

{{-- Transaksi --}}
<div x-data="{ f:'all', q:'' }">
  <div class="no-print flex flex-wrap items-center gap-2 mb-2">
    <h2 class="font-bold mr-auto">Transaksi</h2>
    @foreach(['all'=>'Semua','cash'=>'Cash','qris'=>'QRIS','void'=>'Void'] as $k => $l)
      <button type="button" @click="f='{{ $k }}'" :class="f==='{{ $k }}' ? 'bg-slate-800 text-white' : 'bg-white border'" class="rounded-full px-3 py-1 text-sm font-semibold">{{ $l }}</button>
    @endforeach
    <input type="search" x-model="q" placeholder="Cari kode / nama" class="border rounded-lg p-2 text-sm w-full sm:w-48">
  </div>
  <div class="bg-white rounded-xl shadow divide-y text-sm">
    @foreach($orders as $o)
      <div class="p-3 flex justify-between gap-3" x-show="(f==='all' || f==='{{ $o->payment_method }}') && (q==='' || @js(strtolower($o->code.' '.$o->customer_name)).includes(q.toLowerCase()))">
        <div class="min-w-0">
          <div class="font-semibold truncate">{{ $o->customer_name ?: '(tanpa nama)' }} <span class="font-mono text-xs text-gray-500">{{ $o->code }}</span></div>
          <div class="text-xs text-gray-500">{{ $o->paid_at?->format('H:i') }} · {{ strtoupper($o->payment_method) }} · {{ $o->table->name ?? '-' }}</div>
          <div class="text-xs text-gray-600 truncate">{{ $o->items->map(fn ($i) => $i->qty.'x '.$i->name)->join(', ') }}</div>
        </div>
        <div class="font-semibold shrink-0">{{ $rp($o->total) }}</div>
      </div>
    @endforeach
    @foreach($voided as $o)
      <div class="p-3 flex justify-between gap-3 bg-red-50" x-show="(f==='all' || f==='void') && (q==='' || @js(strtolower($o->code.' '.$o->customer_name)).includes(q.toLowerCase()))">
        <div class="min-w-0">
          <div class="font-semibold truncate text-red-800">VOID · {{ $o->customer_name ?: '(tanpa nama)' }} <span class="font-mono text-xs">{{ $o->code }}</span></div>
          <div class="text-xs text-gray-500">{{ $o->voided_at?->format('H:i') }} · oleh {{ $o->voider->name ?? '-' }} · {{ strtoupper($o->void_prev_payment ?? $o->payment_method ?? '') }}</div>
        </div>
        <div class="font-semibold shrink-0 line-through text-red-700">{{ $rp($o->total) }}</div>
      </div>
    @endforeach
    @if($orders->isEmpty() && $voided->isEmpty())<p class="p-3 text-gray-500">Belum ada transaksi pada tanggal ini.</p>@endif
  </div>
</div>
@endsection
