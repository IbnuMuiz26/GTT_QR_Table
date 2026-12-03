@extends('layouts.app')
@section('title', 'Pesanan Selesai')
@section('content')
@php
  $rp = fn ($n) => 'Rp ' . number_format($n, 0, ',', '.');
  $st = fn ($o) => $o->status === 'void' ? 'void' : ($o->payment_status !== 'paid' ? 'unpaid' : ($o->status === 'done' ? 'done' : 'proses'));
  $cnt = $orders->groupBy($st)->map->count();
  $counts = ['done' => $cnt['done'] ?? 0, 'proses' => $cnt['proses'] ?? 0, 'unpaid' => $cnt['unpaid'] ?? 0, 'void' => $cnt['void'] ?? 0, 'all' => $orders->count()];
  $tabs = ['done' => 'Selesai', 'proses' => 'Diproses', 'unpaid' => 'Belum bayar', 'void' => 'Void', 'all' => 'Semua'];
  $initTab = ['selesai' => 'done', 'proses' => 'proses', 'belum' => 'unpaid', 'void' => 'void', 'semua' => 'all'][request('tab')] ?? 'done';
  $badge = ['done' => ['Selesai', 'bg-green-100 text-green-700'], 'proses' => ['Diproses', 'bg-blue-100 text-blue-700'], 'unpaid' => ['Belum bayar', 'bg-yellow-100 text-yellow-800'], 'void' => ['Void', 'bg-gray-200 text-gray-700']];
  $range = fn ($a, $b) => route('staff.histori', ['start' => $a->format('Y-m-d'), 'end' => $b->format('Y-m-d'), 'tab' => request('tab')]);
  $isToday = $start->isToday() && $end->isToday();
@endphp

<div x-data='{ tab: @json($initTab), counts: @json($counts) }'>
  <h1 class="text-xl font-bold mb-3">Pesanan Selesai</h1>

  {{-- Tanggal --}}
  <form method="GET" class="bg-white rounded-xl shadow-sm p-3 mb-3">
    <input type="hidden" name="tab" :value="tab">
    <div class="flex flex-wrap gap-2 mb-3">
      <a href="{{ $range(now(), now()) }}" class="rounded-full px-3 py-1 text-xs font-semibold border {{ $isToday ? 'bg-slate-800 text-white border-slate-800' : 'bg-white text-gray-600 border-slate-300' }}">Hari ini</a>
      <a href="{{ $range(now()->subDay(), now()->subDay()) }}" class="rounded-full px-3 py-1 text-xs font-semibold border bg-white text-gray-600 border-slate-300">Kemarin</a>
      <a href="{{ $range(now()->subDays(6), now()) }}" class="rounded-full px-3 py-1 text-xs font-semibold border bg-white text-gray-600 border-slate-300">7 hari</a>
    </div>
    <div class="flex items-end gap-2">
      <label class="flex-1 min-w-0 text-xs text-gray-500">Dari
        <input type="date" name="start" value="{{ $start->format('Y-m-d') }}" onchange="this.form.submit()" class="block w-full border rounded-lg p-2 mt-1 text-sm text-gray-800">
      </label>
      <label class="flex-1 min-w-0 text-xs text-gray-500">Sampai
        <input type="date" name="end" value="{{ $end->format('Y-m-d') }}" onchange="this.form.submit()" class="block w-full border rounded-lg p-2 mt-1 text-sm text-gray-800">
      </label>
    </div>
  </form>

  {{-- Ringkasan --}}
  <div class="bg-slate-800 text-white rounded-xl p-4 mb-3 flex items-end justify-between gap-3">
    <div>
      <div class="text-xs text-slate-300">Omzet lunas · {{ $start->format('d/m/Y') }}{{ $start->isSameDay($end) ? '' : ' - ' . $end->format('d/m/Y') }}</div>
      <div class="text-2xl font-bold">{{ $rp($orders->where('payment_status', 'paid')->where('status', '!=', 'void')->sum('total')) }}</div>
    </div>
    <div class="text-xs text-slate-300 text-right">{{ $orders->count() }} pesanan</div>
  </div>

  {{-- Tab status --}}
  <div class="flex gap-2 mb-3 overflow-x-auto pb-1 -mx-1 px-1">
    @foreach($tabs as $k => $label)
    <button type="button" @click="tab='{{ $k }}'"
      :class="tab === '{{ $k }}' ? 'bg-slate-800 text-white border-slate-800' : 'bg-white text-gray-700 border-slate-300'"
      class="shrink-0 border-2 rounded-lg px-3 py-1.5 text-sm font-semibold">{{ $label }} <span class="opacity-70">{{ $counts[$k] }}</span></button>
    @endforeach
  </div>

  {{-- Daftar --}}
  <div class="space-y-2">
    @foreach($orders as $o)
      @php $s = $st($o); @endphp
      <div class="bg-white rounded-xl shadow-sm p-3" x-show="tab === 'all' || tab === '{{ $s }}'">
        <div class="flex justify-between items-start gap-3">
          <div class="min-w-0">
            <div class="flex items-center gap-2 flex-wrap">
              <span class="font-mono font-bold">{{ $o->code }}</span>
              <span class="text-[11px] font-semibold rounded-full px-2 py-0.5 {{ $badge[$s][1] }}">{{ $badge[$s][0] }}@if($s === 'done' && $o->done_at) · {{ $o->done_at->format('H:i') }}@endif</span>
            </div>
            <div class="text-xs text-gray-500 mt-0.5">{{ $o->table->name ?? '-' }} · {{ $o->created_at->format('d/m H:i') }}@if($o->customer_name) · {{ $o->customer_name }}@endif</div>
          </div>
          <div class="text-right shrink-0">
            <div class="font-semibold {{ $s === 'void' ? 'line-through text-gray-400' : '' }}">{{ $rp($o->total) }}</div>
            @if($o->payment_status === 'paid')<div class="text-[11px] text-gray-500">{{ strtoupper($o->payment_method) }}</div>@endif
          </div>
        </div>
        <div class="text-xs text-gray-600 mt-2 border-t pt-2">
          @foreach($o->items as $i)@php $pt = $i->parts; @endphp
            <div class="truncate">{{ $i->qty }}x {{ $pt['name'] }}@if($pt['addons']) <span class="text-gray-400">({{ collect($pt['addons'])->pluck('name')->join(', ') }})</span>@endif</div>
          @endforeach
        </div>
        @if($s === 'void' && $o->voider)
          <div class="text-[11px] text-gray-500 mt-2">Void{{ $o->voided_at ? ' ' . $o->voided_at->format('d/m H:i') : '' }} oleh {{ $o->voider->name }} ({{ $o->voider->email }})@if($o->voidAuthorizer && $o->voidAuthorizer->id !== $o->voider->id) · izin: {{ $o->voidAuthorizer->name }}@endif</div>
        @endif
        @if($o->payment_status === 'paid' && $s !== 'void')
          <div class="mt-2 text-right"><a href="{{ route('staff.print', $o) }}" target="_blank" class="inline-block border rounded-lg px-3 py-1 text-xs font-semibold text-gray-700">Cetak ulang</a></div>
        @endif
      </div>
    @endforeach
    <p x-show="counts[tab] === 0" x-cloak class="text-center text-sm text-gray-500 bg-white rounded-xl shadow-sm py-10">Tidak ada pesanan di tab ini untuk rentang tanggal tersebut.</p>
  </div>
</div>
@endsection
