@extends('layouts.app')
@section('title', 'Histori Pesanan')
@section('content')
<h1 class="text-xl font-bold mb-3">Histori Pesanan</h1>
<form method="GET" class="bg-white rounded-lg shadow p-4 mb-4 flex flex-wrap gap-3 items-end">
  <div>
    <label class="text-xs text-gray-500 block">Dari Tanggal</label>
    <input type="date" name="start" value="{{ $start->format('Y-m-d') }}" onchange="this.form.submit()" class="border rounded p-2">
  </div>
  <div>
    <label class="text-xs text-gray-500 block">Sampai Tanggal</label>
    <input type="date" name="end" value="{{ $end->format('Y-m-d') }}" onchange="this.form.submit()" class="border rounded p-2">
  </div>
  <button class="bg-slate-700 text-white rounded px-4 py-2">Tampilkan</button>
</form>

<p class="text-sm text-gray-500 mb-3">{{ $orders->count() }} pesanan · {{ $start->format('d/m/Y') }} - {{ $end->format('d/m/Y') }} · Total Rp {{ number_format($orders->where('status','!=','void')->sum('total'),0,',','.') }} (tanpa void)</p>

<div class="bg-white rounded shadow divide-y text-sm">
  @forelse($orders as $o)
    <div class="p-3 flex justify-between items-center">
      <div>
        <div class="font-mono font-bold">{{ $o->code }}</div>
        <div class="text-gray-500">{{ $o->table->name ?? '-' }} · {{ $o->created_at->format('d/m/Y H:i') }}</div>
      </div>
      <div class="text-right">
        <div class="font-semibold">Rp {{ number_format($o->total,0,',','.') }}</div>
        @if($o->status === 'void')
        <div class="text-xs text-gray-500 font-semibold">VOID{{ $o->voided_at ? ' · '.$o->voided_at->format('d/m H:i') : '' }}</div>
        @if($o->voider)
        <div class="text-xs text-gray-500">Void: {{ $o->voider->name }} ({{ $o->voider->email }})@if($o->voidAuthorizer && $o->voidAuthorizer->id !== $o->voider->id) · izin: {{ $o->voidAuthorizer->name }} ({{ $o->voidAuthorizer->email }})@endif</div>
        @endif
        @else
        <div class="text-xs {{ $o->payment_status === 'paid' ? 'text-green-600' : 'text-red-600' }}">
          {{ $o->payment_status === 'paid' ? 'Lunas · '.strtoupper($o->payment_method) : 'Belum bayar' }}
        </div>
        @endif
      </div>
    </div>
  @empty
    <p class="p-3 text-gray-500">Tidak ada pesanan pada rentang ini.</p>
  @endforelse
</div>
@endsection
