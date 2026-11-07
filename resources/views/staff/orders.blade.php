@extends('layouts.app')
@section('title', 'Pesanan Masuk')
@section('content')
<div class="flex justify-end mb-2">
  <button type="button" data-sound-toggle class="text-xs bg-slate-200 text-slate-700 px-3 py-1 rounded">Suara pesanan: Mati</button>
</div>
<div id="orders-list" data-sig="{{ $sig }}">{!! $html !!}</div>
@endsection
