@extends('layouts.app')
@section('title', 'EOD')
@section('content')
<style>@media print{.no-print{display:none !important}}</style>
<div class="max-w-lg">
  <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
    <h1 class="text-xl font-bold">Tutup Hari (EOD)</h1>
    @include('staff._date_nav', ['route' => 'staff.eod'])
  </div>
  @php $money = (int) auth()->user()->grade >= 4; @endphp
  <p class="text-sm text-gray-500 mb-3">{{ $date->locale('id')->translatedFormat('l, d F Y') }}</p>
  @include('staff._eod_card', ['showMoney' => $money])
  @if($money)
    <a href="{{ route('staff.laporan', ['date' => $date->format('Y-m-d')]) }}" class="inline-block mt-3 text-sm text-blue-700 font-semibold">Lihat laporan lengkap →</a>
  @else
    <p class="text-xs text-gray-400 mt-3">Rincian nominal & daftar transaksi ada di menu Laporan (Staff/Admin).</p>
  @endif
</div>
@endsection
