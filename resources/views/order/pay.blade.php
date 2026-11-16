@extends('layouts.app')
@section('title', 'Bayar - '.$order->code)
@section('content')
@php $hasQr = $order->payment_qr_url && $remaining > 0; @endphp
<div class="max-w-sm mx-auto bg-white rounded-xl shadow p-6 text-center space-y-3">
  <h1 class="text-lg font-bold">Scan untuk bayar</h1>
  <p class="text-sm text-gray-500">{{ $order->code }} · Rp {{ number_format($order->total,0,',','.') }}</p>
  <div id="qr-box" class="{{ $hasQr ? '' : 'hidden' }}">
    <img src="{{ $order->payment_qr_url }}" class="mx-auto w-56 h-56">
    <p class="text-sm mt-2">Berlaku <b id="timer" class="font-mono">--:--</b></p>
  </div>
  <div id="expired-box" class="{{ $hasQr ? 'hidden' : '' }} space-y-2">
    <p class="text-red-600 font-semibold">{{ $order->payment_qr_url ? 'QR sudah kedaluwarsa.' : 'Gagal membuat QRIS.' }}</p>
    <a href="{{ route('payment.show', $order->code) }}" class="block bg-green-600 text-white rounded p-3 font-semibold">Buat QR baru</a>
  </div>
  <p id="status" class="text-sm text-gray-400">Menunggu pembayaran...</p>
  <div class="text-left text-sm border-t pt-3">
    @foreach($order->items as $i)<div class="py-0.5">@include('partials.item_lines', ['name' => $i->name, 'price' => $i->price, 'qty' => $i->qty, 'addons' => $i->addons])</div>@endforeach
    <div class="flex justify-between font-bold border-t mt-2 pt-2"><span>Total</span><span>Rp {{ number_format($order->total,0,',','.') }}</span></div>
  </div>
  <form method="POST" action="{{ route('payment.cash', $order->code) }}">
    @csrf
    <button class="w-full bg-slate-700 text-white rounded p-3 text-sm font-semibold">Ganti ke bayar di kasir</button>
  </form>
  <form method="POST" action="{{ route('payment.cancel', $order->code) }}" onsubmit="return confirm('Batalkan pesanan ini?')">
    @csrf
    <button class="text-sm text-red-600 underline py-2">Batalkan pesanan</button>
  </form>
</div>
<script>
let left = {{ (int) $remaining }};
const qrBox = document.getElementById('qr-box');
const expBox = document.getElementById('expired-box');
const timer = document.getElementById('timer');
const fmt = s => String(Math.floor(s / 60)).padStart(2, '0') + ':' + String(s % 60).padStart(2, '0');
function expire() {
  qrBox.classList.add('hidden');
  expBox.classList.remove('hidden');
  document.getElementById('status').textContent = '';
}
timer.textContent = fmt(left);
const tick = setInterval(() => {
  left--;
  if (left <= 0) { clearInterval(tick); expire(); } else { timer.textContent = fmt(left); }
}, 1000);
const check = () => fetch("{{ route('payment.status', $order) }}")
  .then(r => r.json())
  .then(d => {
    if (d.paid) location.href = "{{ route('order.success', $order->code) }}";
    else if (d.expired) { clearInterval(tick); expire(); }
  });
setInterval(check, 4000);
</script>
@endsection
