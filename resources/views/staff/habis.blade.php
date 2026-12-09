@extends('layouts.app')
@section('title', 'Menu Habis')
@section('content')
@php $grade = (int) auth()->user()->grade; @endphp
<div x-data="{ q: '' }">
  <div class="flex items-center justify-between gap-2 mb-1">
    <h1 class="text-xl font-bold">Menu Habis</h1>
    <a href="{{ route('staff.orders') }}" class="text-sm text-gray-500 underline">Kembali ke pesanan</a>
  </div>
  <p class="text-sm text-gray-500 mb-3">Tandai menu yang habis hari ini. Menu tetap tampil ke pelanggan dengan label HABIS dan tidak bisa dipesan pelanggan sampai hari ini berakhir, lalu otomatis tersedia lagi. Setiap perubahan tercatat atas nama Anda.</p>

  @if(session('ok'))<div class="bg-green-50 text-green-700 text-sm rounded p-2 mb-3">{{ session('ok') }}</div>@endif

  <input type="search" x-model="q" placeholder="Cari menu" aria-label="Cari menu" class="w-full border rounded-lg p-2 mb-3">

  <div class="space-y-2">
    @foreach($menus as $m)
      @php $habis = $m->isSoldOut(); @endphp
      <form method="POST" action="{{ route('staff.habis.toggle', $m) }}" x-show="!q || {{ \Illuminate\Support\Js::from(mb_strtolower($m->name)) }}.includes(q.toLowerCase())"
            class="flex items-center justify-between gap-3 bg-white rounded-lg shadow px-3 py-2">
        @csrf
        <div class="min-w-0">
          <div class="font-medium truncate {{ $habis ? 'text-gray-400 line-through' : '' }}">{{ $m->name }}</div>
          <div class="text-xs text-gray-400">{{ $m->category }}</div>
        </div>
        <button class="shrink-0 rounded-lg px-3 py-2 text-sm font-semibold {{ $habis ? 'bg-slate-800 text-white' : 'border border-red-300 text-red-600' }}">
          {{ $habis ? 'Tersedia lagi' : 'Habis' }}
        </button>
      </form>
    @endforeach
  </div>

  @if($grade >= 4)
  <h2 class="font-semibold mt-6 mb-2">Catatan perubahan</h2>
  <div class="bg-white rounded-lg shadow divide-y text-sm">
    @forelse($logs as $l)
      <div class="px-3 py-2 flex items-center justify-between gap-3">
        <div class="min-w-0"><b>{{ $l->menu_name }}</b> <span class="{{ $l->action === 'habis' ? 'text-red-600' : 'text-green-700' }}">{{ $l->action }}</span>
          <div class="text-xs text-gray-500">{{ $l->user_name ?? '-' }} (NIK {{ $l->user_nik ?? '-' }})</div></div>
        <div class="text-xs text-gray-500 shrink-0">{{ $l->created_at->format('d/m H:i') }}</div>
      </div>
    @empty
      <div class="px-3 py-3 text-gray-500">Belum ada perubahan.</div>
    @endforelse
  </div>
  @endif
</div>
@endsection
