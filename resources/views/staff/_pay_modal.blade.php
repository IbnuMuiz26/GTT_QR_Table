@php
  $tot = (int) $o->total;
  $quick = collect([$tot, (int) (ceil($tot / 5000) * 5000), (int) (ceil($tot / 10000) * 10000), (int) (ceil($tot / 50000) * 50000), (int) (ceil($tot / 100000) * 100000)])->unique()->values()->take(4);
@endphp
<div x-show="payOpen" x-cloak data-modal class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4" @keydown.escape.window="payOpen=false">
  <div class="bg-white rounded-xl shadow-xl w-full max-w-xs p-5 relative text-left"
       @click.outside="payOpen=false"
       x-data="{ cash: '', total: @json($tot), get diff() { return this.cash === '' ? null : Number(this.cash) - this.total }, rp(n) { return 'Rp ' + Math.abs(n).toLocaleString('id-ID') } }"
       x-effect="if (payOpen) $nextTick(() => $refs.cash && $refs.cash.focus())">
    <button type="button" @click="payOpen=false" class="absolute top-3 right-3 text-gray-400 text-xl">&times;</button>
    <h3 class="font-bold">Bayar Cash</h3>
    <p class="text-sm text-gray-500">{{ $o->customer_name ?: $o->code }} · <span class="font-mono">{{ $o->code }}</span></p>
    <div class="text-3xl font-bold my-3">Rp {{ number_format($tot, 0, ',', '.') }}</div>
    <form method="POST" action="{{ route('staff.markPaidCash', $o) }}">
      @csrf
      <div class="grid grid-cols-2 gap-2 mb-2">
        @foreach($quick as $n)
        <button type="button" @click="cash = {{ $n }}" class="border rounded-lg py-2 text-sm font-semibold {{ $loop->first ? 'bg-blue-50 border-blue-300 text-blue-700' : 'bg-white' }}">
          {{ $loop->first ? 'Uang pas' : number_format($n, 0, ',', '.') }}
        </button>
        @endforeach
      </div>
      <input x-ref="cash" x-model="cash" type="number" inputmode="numeric" name="cash_received" min="{{ $tot }}" required placeholder="Uang diterima" class="w-full border rounded-lg p-3 text-lg mb-2">
      <div class="h-6 mb-2 text-sm font-semibold">
        <span x-show="diff !== null && diff >= 0" x-cloak class="text-green-700" x-text="'Kembalian ' + rp(diff)"></span>
        <span x-show="diff !== null && diff < 0" x-cloak class="text-red-600" x-text="'Kurang ' + rp(diff)"></span>
      </div>
      <button :disabled="diff === null || diff < 0" class="w-full bg-blue-600 text-white rounded-lg px-3 py-3 font-semibold disabled:bg-gray-300 disabled:text-gray-500">Proses Lunas</button>
    </form>
  </div>
</div>
