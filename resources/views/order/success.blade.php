@extends('layouts.app')
@section('title', 'Pesanan diterima')
@section('content')
@include('partials.order_style')
<div class="max-w-md mx-auto">
@include('partials.order_steps', ['step' => $order->payment_status === 'paid' ? 4 : 3])
<div class="o-card p-6 text-center space-y-2">
  @php $isPaid = $order->payment_status === 'paid'; $isOpen = $order->status !== 'void' && !$isPaid; @endphp
  <div class="text-4xl">{{ $isPaid ? '✅' : '📋' }}</div><h1 class="text-xl font-bold">{{ $isPaid ? 'Pesanan diterima!' : 'Pesanan dicatat' }}</h1>
  <p class="text-gray-500">{{ $order->table->name }}</p>
  <div class="text-2xl font-mono font-bold">{{ $order->code }}</div>
  <div class="text-left text-sm border-t pt-3">
    @foreach($order->items as $i)<div class="py-0.5">@include('partials.item_lines', ['name' => $i->name, 'price' => $i->price, 'qty' => $i->qty, 'addons' => $i->addons])</div>@endforeach
    <div class="flex justify-between font-bold border-t mt-2 pt-2"><span>Total</span><span>Rp {{ number_format($order->total,0,',','.') }}</span></div>
  </div>

  @if($order->status === 'void')
    <div class="bg-gray-200 text-gray-700 rounded p-3 font-semibold">Pesanan ini dibatalkan (void).</div>
  @elseif($order->payment_status === 'paid')
    <div class="bg-green-100 text-green-800 rounded p-3 font-semibold">Sudah dibayar ({{ strtoupper($order->payment_method) }})</div>
  @elseif($order->payment_method === 'cash')
    <div class="bg-yellow-100 text-yellow-800 rounded p-3 text-sm">Silakan bayar di kasir dengan menunjukkan kode ini.</div>
    <a href="{{ route('payment.show', $order->code) }}" class="block bg-green-600 text-white rounded p-3 font-semibold">Ganti ke QRIS</a>
  @else
    <a href="{{ route('payment.show', $order->code) }}" class="block bg-green-600 text-white rounded p-3 font-semibold">Bayar dengan QRIS</a>
    <form method="POST" action="{{ route('payment.cash', $order->code) }}">
      @csrf
      <button class="block w-full bg-slate-700 text-white rounded p-3 font-semibold">Bayar di Kasir</button>
    </form>
  @endif

  @if($isOpen)
  <form method="POST" action="{{ route('payment.cancel', $order->code) }}" onsubmit="return confirm('Batalkan pesanan ini?')">
    @csrf
    <button class="text-sm text-red-600 underline py-2">Batalkan pesanan</button>
  </form>
  <p class="text-xs text-gray-400">Simpan kode ini. Pesanan mulai dibuat setelah pembayaran.</p>
  @else
  @if($order->status === 'done')
  <div class="bg-green-100 text-green-800 rounded p-3 text-sm font-semibold">Pesanan sudah selesai. Selamat menikmati! 🍽️</div>
  @elseif($isPaid)
  <div class="bg-blue-50 text-blue-800 rounded p-3 text-sm font-semibold">👩‍🍳 Pesanan sedang disiapkan. Halaman ini akan berubah otomatis saat selesai.</div>
  @endif
  <p class="text-xs text-gray-400">Simpan kode ini.</p>
  @endif
</div>
</div>
@if($order->status !== 'void' && $order->status !== 'done')
<script>
(function () {
  const url = "{{ route('payment.status', $order) }}";
  const was = { paid: {{ $isPaid ? 'true' : 'false' }} };
  setInterval(() => {
    if (document.hidden) return;
    fetch(url).then(r => r.json()).then(d => {
      if (d.done || d.void || d.paid !== was.paid) location.reload();
    }).catch(() => {});
  }, 8000);
})();
</script>
@endif
@endsection
