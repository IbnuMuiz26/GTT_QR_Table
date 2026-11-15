{{-- Kartu kesiapan EOD. Butuh: $date, $eod, $summary (opsional untuk nominal), $showMoney --}}
@php $ds = $date->format('Y-m-d'); $c = $eod['closure']; @endphp
<div class="no-print bg-white rounded-xl shadow p-4"
     x-data="{ open:false, err: {{ $errors->has('eod') ? 'true' : 'false' }}, busy:false }">
  <div class="flex items-center justify-between gap-2 mb-3">
    <h2 class="font-bold">Tutup Hari (EOD)</h2>
    @if($c)<span class="text-xs font-semibold bg-green-100 text-green-800 rounded-full px-2.5 py-1">Sudah ditutup</span>
    @elseif($eod['canClose'])<span class="text-xs font-semibold bg-blue-100 text-blue-800 rounded-full px-2.5 py-1">Siap ditutup</span>
    @else<span class="text-xs font-semibold bg-red-100 text-red-700 rounded-full px-2.5 py-1">Belum siap</span>@endif
  </div>

  @if($c)
    <p class="text-sm text-green-800 bg-green-50 rounded-lg p-3">✅ Ditutup oleh <b>{{ $c->closer->name ?? '-' }}</b> pada {{ $c->closed_at->format('d/m/Y H:i') }}.@if($c->notes)<br><span class="text-gray-600">Catatan: {{ $c->notes }}</span>@endif</p>
  @else
    <ul class="text-sm space-y-2 mb-4">
      @forelse($eod['openShifts'] as $s)
        <li class="flex gap-2 text-red-700"><span>⛔</span><span>Shift <b>{{ $s->opener->name ?? '-' }}</b> (NIK {{ $s->opener->email ?? '-' }}) belum clerek, dibuka {{ $s->opened_at->format('d/m H:i') }}. Clerek dulu lewat menu Clerek.</span></li>
      @empty
        <li class="flex gap-2 text-green-700"><span>✅</span><span>Semua shift sudah clerek.</span></li>
      @endforelse
      @if($date->gt(now()->startOfDay()))<li class="flex gap-2 text-red-700"><span>⛔</span><span>Tanggal ini belum tiba.</span></li>@endif
      <li class="flex gap-2 {{ $eod['unpaid'] ? 'text-amber-700' : 'text-green-700' }}"><span>{{ $eod['unpaid'] ? '⚠️' : '✅' }}</span>
        <span>{{ $eod['unpaid'] ? $eod['unpaid'].' pesanan belum dibayar — akan dibatalkan & dihapus saat EOD (yang ternyata sudah dibayar QRIS dilunasi dulu).' : 'Tidak ada pesanan belum dibayar.' }}</span></li>
      <li class="flex gap-2 {{ $eod['notDone'] ? 'text-amber-700' : 'text-green-700' }}"><span>{{ $eod['notDone'] ? '⚠️' : '✅' }}</span>
        <span>{{ $eod['notDone'] ? $eod['notDone'].' pesanan lunas belum ditandai selesai.' : 'Semua pesanan lunas sudah selesai.' }}</span></li>
    </ul>
    <button type="button" @click="open=true" @disabled(!$eod['canClose'])
      class="w-full rounded-lg px-4 py-3 font-semibold text-white bg-red-700 disabled:bg-gray-300 disabled:text-gray-500">Tutup Hari (EOD)</button>

    @if($eod['canClose'])
    <div x-show="open" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4" @keydown.escape.window="open=false">
      <div class="bg-white rounded-xl shadow-xl w-full max-w-sm p-5 relative" @click.outside="open=false">
        <button type="button" @click="open=false" class="absolute top-3 right-3 text-gray-400 text-xl">&times;</button>
        <h3 class="font-bold text-lg mb-1">Tutup hari {{ $date->format('d/m/Y') }}?</h3>
        <p class="text-sm text-gray-600 mb-3">EOD tidak bisa dibatalkan atau diulang untuk tanggal ini.</p>
        @if(!empty($showMoney) && isset($summary))
        <div class="bg-gray-50 rounded-lg p-3 text-sm mb-3 space-y-1">
          <div class="flex justify-between"><span>Struk lunas</span><b>{{ $summary['count'] }}</b></div>
          <div class="flex justify-between"><span>Omzet</span><b>Rp {{ number_format($summary['total'],0,',','.') }}</b></div>
          <div class="flex justify-between"><span>Cash / QRIS</span><span>Rp {{ number_format($summary['cash'],0,',','.') }} / Rp {{ number_format($summary['qris'],0,',','.') }}</span></div>
        </div>
        @endif
        @if($eod['unpaid'])<p class="text-sm text-amber-700 bg-amber-50 rounded-lg p-2 mb-3">{{ $eod['unpaid'] }} pesanan belum bayar akan dihapus.</p>@endif
        <form method="POST" action="{{ route('staff.eod.close') }}" @submit="busy=true">
          @csrf
          <input type="hidden" name="date" value="{{ $ds }}">
          <textarea name="notes" rows="2" maxlength="1000" placeholder="Catatan (opsional)" class="w-full border rounded-lg p-2 text-sm mb-3"></textarea>
          <div class="grid grid-cols-2 gap-2">
            <button type="button" @click="open=false" class="border rounded-lg py-2.5 font-semibold">Batal</button>
            <button :disabled="busy" class="bg-red-700 text-white rounded-lg py-2.5 font-semibold disabled:opacity-60" x-text="busy ? 'Memproses…' : 'Ya, tutup hari'"></button>
          </div>
        </form>
      </div>
    </div>
    @endif
  @endif

  <div x-show="err" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4">
    <div class="bg-white rounded-xl shadow-xl w-full max-w-xs p-5 text-center">
      <div class="text-3xl mb-2">⚠️</div>
      <p class="text-sm text-gray-700 mb-4">{{ $errors->first('eod') }}</p>
      <button type="button" @click="err=false" class="w-full bg-slate-800 text-white rounded-lg py-2.5">OK</button>
    </div>
  </div>
</div>
