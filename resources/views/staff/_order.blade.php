<div class="bg-white rounded-xl shadow p-4" x-data="{ payOpen:false, voidOpen: {{ old('void_order') == $o->id ? 'true' : 'false' }} }">
  <div class="flex justify-between items-start">
    <div class="min-w-0"><div class="font-mono font-bold">{{ $o->code }}</div>
      <div class="text-sm text-gray-500">{{ $o->table->name }} · {{ $o->created_at->format('d/m/Y H:i') }}</div>
      @if($o->customer_name)<div class="text-sm text-gray-500 break-words">{{ $o->customer_name }}</div>@endif</div>
    <div class="text-right shrink-0">
      <div class="font-semibold">Rp {{ number_format($o->total,0,',','.') }}</div>
      @if($o->payment_status === 'paid')
        <span class="text-xs bg-green-100 text-green-700 px-2 py-0.5 rounded">Lunas · {{ strtoupper($o->payment_method) }}</span>
      @elseif($o->payment_method === 'cash')
        <span class="text-xs bg-yellow-100 text-yellow-700 px-2 py-0.5 rounded">Belum bayar · Cash</span>
      @elseif($o->payment_method === 'qris')
        <span class="text-xs bg-sky-100 text-sky-700 px-2 py-0.5 rounded">Belum bayar · QRIS{{ $o->payment_expires_at && $o->payment_expires_at->isPast() ? ' (QR habis)' : '' }}</span>
      @else
        <span class="text-xs bg-red-100 text-red-700 px-2 py-0.5 rounded">Belum bayar</span>
      @endif
    </div>
  </div>
  <ul class="text-sm my-2">@foreach($o->items as $i)<li>@include('partials.item_lines', ['name' => $i->name, 'price' => $i->price, 'qty' => $i->qty, 'addons' => $i->addons])</li>@endforeach</ul>
  @if($o->note)<div class="text-sm bg-yellow-50 p-2 rounded mb-2">Catatan: {{ $o->note }}</div>@endif
  <div class="flex gap-2 flex-wrap">
    @if($o->status==='pending')
    @if($o->payment_status === 'paid')
    <form method="POST" action="{{ route('staff.markDone', $o) }}">@csrf<button class="bg-green-600 text-white text-sm px-3 py-1 rounded">Tandai selesai</button></form>
    @else
    <button type="button" disabled title="Selesaikan pembayaran dulu" class="bg-gray-200 text-gray-400 text-sm px-3 py-1 rounded cursor-not-allowed">Tandai selesai</button>
    @endif
    @else <span class="text-xs text-green-700 self-center">Selesai {{ $o->done_at?->format('d/m H:i') }}</span>@endif
    @if($o->payment_status !== 'paid')
    <button type="button" @click="payOpen=true" class="bg-blue-600 text-white text-sm px-3 py-1 rounded">Tandai Lunas (Cash)</button>
    <a target="_blank" href="{{ route('payment.show', $o->code) }}" class="bg-emerald-100 text-emerald-800 text-sm px-3 py-1 rounded">QRIS</a>
    @endif
    <a target="_blank" href="{{ route('staff.print', $o) }}" class="bg-slate-200 text-sm px-3 py-1 rounded">Print</a>
    @if($o->status !== 'void')
    @if($o->payment_method === 'qris')
    <span class="text-xs text-gray-500 self-center">QRIS tidak bisa di-void. Hubungi Admin</span>
    @else
    <button type="button" @click="voidOpen=true; $nextTick(() => $refs.vc && $refs.vc.focus())" class="bg-red-100 text-red-700 text-sm px-3 py-1 rounded">Void</button>
    @endif
    @endif
  </div>

  @include('staff._pay_modal')

  @php
    $vg = (int) auth()->user()->grade;
    $vlimit = \App\Support\VoidCode::staffLimit();
    $needCode = $vg < 5;
  @endphp
  <div x-show="voidOpen" x-cloak data-modal class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4">
    <div class="bg-white rounded-xl shadow-xl w-full max-w-xs p-5 relative" @click.outside="voidOpen=false">
      <button type="button" @click="voidOpen=false" class="absolute top-3 right-3 text-gray-400 text-xl">&times;</button>
      <h3 class="font-bold mb-1">Void Pesanan - {{ $o->code }}</h3>
      <form method="POST" action="{{ route('staff.void', $o) }}">
        @csrf
        <input type="hidden" name="void_order" value="{{ $o->id }}">
        @if($needCode)
        <p class="text-sm text-gray-500 mb-2">
          @if($vg === 4 && (int) $o->total > $vlimit)
            Pesanan ini melebihi batas void Staff (Rp {{ number_format($vlimit, 0, ',', '.') }}). Masukkan kode void 8 digit dari Admin.
          @elseif($vg === 4)
            Buat kode lewat menu Kode Void (untuk NIK Anda), lalu masukkan di sini.
          @else
            Masukkan kode void 8 digit dari Staff/Admin.
          @endif
          Berlaku untuk NIK Anda, pesanan ini, dan hari ini.
        </p>
        <input x-ref="vc" name="void_code" inputmode="numeric" maxlength="8" autocomplete="off" required placeholder="Kode void"
               oninput="this.value=this.value.replace(/\D/g,'').slice(0,8)"
               class="w-full border rounded p-2 mb-2 text-center text-xl tracking-widest font-mono">
        @else
        <p class="text-sm text-gray-500 mb-3">Void pesanan ini (Rp {{ number_format($o->total, 0, ',', '.') }})? Tindakan ini tidak bisa dibatalkan.</p>
        @endif
        @if(old('void_order') == $o->id && $errors->getBag('void')->any())
        <p class="text-sm text-red-600 mb-2">{{ $errors->getBag('void')->first() }}</p>
        @endif
        <button class="w-full bg-red-600 text-white rounded px-3 py-2">Void Pesanan</button>
      </form>
    </div>
  </div>
</div>
