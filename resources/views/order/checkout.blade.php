@extends('layouts.app')
@section('title', 'Ringkasan Pesanan')
@section('content')
<div class="max-w-md mx-auto pb-28" x-data='{ method: @json(old("payment_method", "qris")), busy: false, all: false }'>
  <a href="{{ route('order.menu', $table->token) }}" class="text-sm text-gray-500">&larr; Ubah pesanan</a>
  <h1 class="text-xl font-bold mt-1">Ringkasan Pesanan</h1>
  <p class="text-sm text-gray-500 mb-3">{{ $table->name }}</p>

  <form method="POST" action="{{ route('order.store', $table->token) }}" @submit="busy = true">
    @csrf
    @foreach($items as $i => $it)
      <input type="hidden" name="items[{{ $i }}][id]" value="{{ $it['id'] }}">
      <input type="hidden" name="items[{{ $i }}][qty]" value="{{ $it['qty'] }}">
      @foreach(($it['options'] ?? []) as $j => $opt)
        <input type="hidden" name="items[{{ $i }}][options][{{ $j }}]" value="{{ $opt }}">
      @endforeach
    @endforeach
    <input type="hidden" name="submit_token" value="{{ $submitToken }}">

    <div class="bg-white rounded-xl shadow p-4 mb-3">
      @foreach($rows as $r)
        <div class="flex justify-between gap-3 text-sm py-1">
          <span class="min-w-0 break-words">{{ $r['qty'] }}x {{ $r['name'] }}</span>
          <span class="shrink-0">{{ number_format($r['price'] * $r['qty'], 0, ',', '.') }}</span>
        </div>
      @endforeach
      <div class="flex justify-between font-bold border-t mt-2 pt-2"><span>Total</span><span>Rp {{ number_format($total, 0, ',', '.') }}</span></div>
    </div>

    <div class="bg-white rounded-xl shadow p-4 mb-3 space-y-2">
      <input name="customer_name" value="{{ old('customer_name') }}" autocomplete="name" placeholder="Nama" required maxlength="60" class="w-full border rounded-lg p-3 text-base">
      @if(\App\Models\Setting::get('wa_enabled', '0') === '1')
      <input name="customer_phone" value="{{ old('customer_phone') }}" type="tel" inputmode="tel" autocomplete="tel" required maxlength="18"
             pattern="^(\+?62|0)?8[0-9]{8,13}$" title="Contoh: 081234567890"
             placeholder="No. WhatsApp, contoh 081234567890" class="w-full border rounded-lg p-3 text-base">
      <p class="text-xs text-gray-500 -mt-1">Link pembayaran &amp; struk dikirim ke WhatsApp ini.</p>
      @endif
      <input name="note" value="{{ old('note') }}" placeholder="Catatan (opsional)" maxlength="300" class="w-full border rounded-lg p-3 text-base">
    </div>

    <div class="bg-white rounded-xl shadow p-4 mb-3 space-y-2">
      <div class="flex items-center justify-between">
        <p class="font-semibold">Metode Pembayaran</p>
        <button type="button" @click="all = !all" class="text-sm font-semibold" style="color:var(--brand-primary)">
          <span x-text="all ? 'Ringkas' : 'Lihat Semua'"></span> <span class="inline-block transition-transform" :class="all ? '-rotate-90' : ''">&gt;</span>
        </button>
      </div>
      <label x-show="all || method === 'qris'" class="flex items-start gap-3 p-3 rounded-xl border-2 cursor-pointer" :class="method === 'qris' ? 'border-green-600 bg-green-50' : 'border-slate-200'">
        <input type="radio" name="payment_method" value="qris" x-model="method" class="mt-1">
        <span><b>QRIS</b><span class="block text-sm text-gray-500">Bayar sekarang. Pesanan langsung diproses setelah lunas.</span></span>
      </label>
      <label x-show="all || method === 'cash'" x-cloak class="flex items-start gap-3 p-3 rounded-xl border-2 cursor-pointer" :class="method === 'cash' ? 'border-green-600 bg-green-50' : 'border-slate-200'">
        <input type="radio" name="payment_method" value="cash" x-model="method" class="mt-1">
        <span><b>Bayar di kasir</b><span class="block text-sm text-gray-500">Pesanan mulai dibuat setelah kamu membayar di kasir. Maksimal 1 pesanan belum dibayar.</span></span>
      </label>
    </div>

    <div class="fixed bottom-0 left-0 right-0 bg-white border-t p-3 z-40">
      <div class="max-w-md mx-auto">
        <button :disabled="busy" class="w-full disabled:bg-gray-400 text-white rounded-xl p-3.5 font-semibold" style="background:var(--brand-primary)">
          <span x-text="busy ? 'Memproses...' : 'Bayar'"></span>
        </button>
      </div>
    </div>
  </form>
</div>
@endsection
