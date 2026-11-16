@extends('layouts.app')
@section('title', 'Clerek')
@section('content')
<h1 class="text-xl font-bold mb-3">Clerek (Tutup Shift)</h1>
@if($noShift)
  <div class="bg-white rounded-lg shadow p-4 mb-4">
    <p class="text-gray-700 mb-3">Shift Anda sudah ditutup. Sampai shift berikutnya, Anda hanya bisa melakukan EOD (tutup hari).</p>
    <button type="button" onclick="window.dispatchEvent(new CustomEvent('open-eod'))" class="bg-red-700 text-white rounded px-4 py-2 font-semibold w-full">EOD (Tutup Hari)</button>
  </div>
@elseif($shift)
  <div class="bg-white rounded-lg shadow p-4 mb-4">
    <p class="text-sm text-gray-500 mb-3">Dibuka oleh {{ $shift->opener->name }} · {{ $shift->opened_at->format('d/m/Y H:i') }}</p>

    @if($unpaidCount > 0)
      <div class="bg-yellow-100 text-yellow-800 rounded p-3 text-sm mb-3">
        ℹ️ Masih ada {{ $unpaidCount }} pesanan yang belum lunas. Shift tetap bisa ditutup — pesanan tsb akan tercatat setelah dibayar.
      </div>
    @endif

    <form method="POST" action="{{ route('staff.shift.close') }}" onsubmit="return confirm('Tutup shift sekarang?')">
      @csrf
      <label class="text-xs text-gray-500 block mb-1">Username</label>
      <input type="text" name="username" required class="border rounded w-full p-2 mb-2" placeholder="username anda">
      <label class="text-xs text-gray-500 block mb-1">Jumlah Setoran</label>
      <input type="number" name="setoran" required min="0" class="border rounded w-full p-2 mb-2" placeholder="contoh: 250000">
      <textarea name="notes" placeholder="Catatan (opsional)" class="border rounded w-full p-2 text-sm mb-2"></textarea>
      <button class="bg-red-600 text-white rounded px-4 py-2 font-semibold w-full">Tutup Shift & Cetak</button>
    </form>
  </div>
@else
  <div class="bg-white rounded-lg shadow p-4 mb-4">
    <p class="text-gray-500">Tidak ada shift yang sedang berjalan.</p>
  </div>
@endif
@if($lastClosed)
  <p class="text-xs text-gray-400">Shift terakhir ditutup: {{ $lastClosed->closed_at->format('d/m/Y H:i') }} oleh {{ $lastClosed->closer->name ?? '-' }}
    · <a href="{{ route('staff.shift.print', $lastClosed) }}" target="_blank" class="underline">Cetak ulang</a></p>
@endif
@endsection
