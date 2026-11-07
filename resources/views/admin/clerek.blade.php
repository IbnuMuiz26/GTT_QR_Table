@extends('layouts.app')
@section('title', 'Clerek Kasir')
@section('content')
<h1 class="text-xl font-bold mb-3">Clerek Kasir</h1>

<div class="bg-white rounded-lg shadow p-4 mb-4 max-w-md">
  <form method="POST" action="{{ route('admin.clerek.submit') }}" onsubmit="return confirm('Tutup shift kasir ini?')">
    @csrf
    <label class="text-xs text-gray-500 block mb-1">Username Kasir</label>
    <input type="text" name="username" required class="border rounded w-full p-2 mb-2" placeholder="username kasir" value="{{ old('username') }}">
    <label class="text-xs text-gray-500 block mb-1">Jumlah Setoran</label>
    <input type="number" name="setoran" required min="0" class="border rounded w-full p-2 mb-2" placeholder="contoh: 250000" value="{{ old('setoran') }}">
    <textarea name="notes" placeholder="Catatan (opsional)" class="border rounded w-full p-2 text-sm mb-2">{{ old('notes') }}</textarea>
    <button class="bg-red-600 text-white rounded px-4 py-2 font-semibold w-full">Tutup Shift Kasir</button>
  </form>
</div>

<h2 class="font-bold mb-2">Shift yang sedang berjalan</h2>
<div class="space-y-2">
  @forelse($openShifts as $s)
    <div class="bg-white rounded shadow p-3 text-sm flex justify-between">
      <span>{{ $s->opener->name }} (NIK {{ $s->opener->email }})</span>
      <span class="text-gray-500">sejak {{ $s->opened_at->format('d/m H:i') }}</span>
    </div>
  @empty
    <p class="text-gray-500 text-sm">Tidak ada shift yang sedang berjalan.</p>
  @endforelse
</div>
@endsection
