@extends('layouts.app')
@section('title', 'Reprint')
@section('content')
<h1 class="text-xl font-bold mb-3">Reprint Pesanan</h1>
<form method="GET" class="bg-white p-4 rounded-xl shadow flex gap-2 max-w-lg">
  <input name="code" @if(auth()->user()->role === 'admin') list="codes" @endif placeholder="Ketik kode pesanan" class="flex-1 border rounded p-2 font-mono uppercase" autocomplete="off" required>
  @if(auth()->user()->role === 'admin')
  <datalist id="codes">
    @foreach($codes as $c)<option value="{{ $c->code }}">{{ $c->table->name }} · {{ $c->created_at->format('d/m H:i') }} · Rp {{ number_format($c->total,0,',','.') }}</option>@endforeach
  </datalist>
  @endif
  <button class="bg-slate-800 text-white px-4 rounded">Print</button>
</form>
@if(auth()->user()->role !== 'admin')
<p class="text-xs text-gray-400 mt-2">Minta kode pesanan ke customer, atau tanyakan ke admin.</p>
@endif
@endsection
