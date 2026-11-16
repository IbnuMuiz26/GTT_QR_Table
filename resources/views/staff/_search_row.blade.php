<div class="bg-white rounded-xl shadow p-3 flex items-center gap-3 border-l-4 border-yellow-400" x-data="{ payOpen:false }">
  <div class="min-w-0 flex-1">
    <div class="flex flex-wrap items-baseline gap-x-2">
      <span class="font-bold break-words">{{ $o->customer_name ?: '(tanpa nama)' }}</span>
      <span class="font-mono text-xs text-gray-500">{{ $o->code }}</span>
    </div>
    <div class="text-xs text-gray-500">{{ $o->table->name ?? '-' }} · {{ $o->created_at->format('d/m H:i') }}{{ $o->payment_method ? ' · '.strtoupper($o->payment_method) : '' }}</div>
    <div class="text-sm text-gray-700 mt-0.5">{{ \Illuminate\Support\Str::limit($o->items->map(fn ($i) => $i->qty.'x '.$i->name)->join(', '), 80) }}</div>
  </div>
  <div class="text-right shrink-0">
    <div class="font-semibold">Rp {{ number_format($o->total, 0, ',', '.') }}</div>
    <button type="button" @click="payOpen=true" class="mt-1 bg-blue-600 text-white font-semibold px-5 py-2.5 rounded-lg">Lunas</button>
    @if($o->payment_method === 'qris' && $o->payment_qr_url && !config('midtrans.is_production'))
      <div class="mt-1.5 flex gap-1.5 justify-end text-xs" x-data="{ ok:false }">
        <button type="button" class="border rounded-lg px-2.5 py-1.5 font-semibold"
          @click="navigator.clipboard.writeText(@js($o->payment_qr_url)).then(() => { ok = true; setTimeout(() => ok = false, 1500) })"
          x-text="ok ? 'Tersalin' : 'Salin URL QR'"></button>
        <a href="https://simulator.sandbox.midtrans.com/v2/qris/index" target="_blank" rel="noopener" class="border rounded-lg px-2.5 py-1.5 font-semibold">Simulator</a>
      </div>
    @endif
  </div>
  @include('staff._pay_modal')
</div>
