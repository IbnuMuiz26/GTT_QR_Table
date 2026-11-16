<!doctype html>
<html lang="id"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Shift Selesai</title>
<script src="https://cdn.tailwindcss.com"></script>
<style>
@media print {
  body * { visibility: hidden; }
  #receipt, #receipt * { visibility: visible; }
  #receipt { position: absolute; top: 0; left: 0; width: 58mm; font-family: monospace; font-size: 12px; }
  .no-print { display: none !important; }
}
</style>
</head>
<body class="bg-gray-900/60 min-h-screen flex items-center justify-center p-4">
  <div class="bg-white rounded-xl shadow-xl max-w-sm w-full p-6 relative">
    <div class="absolute top-3 right-3 flex flex-col items-end gap-2 no-print">
      <a href="{{ route('login') }}" class="text-gray-400 hover:text-gray-700 text-2xl leading-none">&times;</a>
      <button onclick="window.print()" class="bg-slate-800 text-white text-xs px-3 py-1 rounded">Print</button>
    </div>

    <div id="receipt" class="mt-8">
      <h3 class="text-center font-bold mb-1">{{ config('app.name') }}</h3>
      <p class="text-center text-sm text-gray-500 mb-3">Laporan Tutup Shift</p>
      <div class="text-sm space-y-1">
        <div class="flex justify-between"><span>Dibuka</span><span>{{ $shift->opener->name }} · {{ $shift->opened_at->format('d/m H:i') }}</span></div>
        <div class="flex justify-between"><span>Ditutup</span><span>{{ $shift->closer->name ?? '-' }} · {{ $shift->closed_at?->format('d/m H:i') }}</span></div>
        <hr class="my-2">
        <div class="flex justify-between"><span>Jumlah Transaksi</span><span>{{ $summary['count'] }}</span></div>
        <div class="flex justify-between"><span>Total QRIS</span><span>Rp {{ number_format($summary['qris'],0,',','.') }}</span></div>
        <div class="flex justify-between"><span>Total Cash</span><span>Rp {{ number_format($summary['cash'],0,',','.') }}</span></div>
        <div class="flex justify-between font-bold"><span>Total Omzet</span><span>Rp {{ number_format($summary['total'],0,',','.') }}</span></div>
        <hr class="my-2">
        <div class="flex justify-between"><span>Setoran</span><span>Rp {{ number_format($shift->setoran,0,',','.') }}</span></div>
        <div class="flex justify-between"><span>Cash Seharusnya</span><span>Rp {{ number_format($shift->expected_cash,0,',','.') }}</span></div>
        <div class="flex justify-between font-bold"><span>Selisih</span><span>
          @if($shift->selisih > 0) +{{ number_format($shift->selisih,0,',','.') }}
          @elseif($shift->selisih < 0) -{{ number_format(abs($shift->selisih),0,',','.') }}
          @else 0
          @endif
        </span></div>
        @if($shift->notes)<hr class="my-2"><div>Catatan: {{ $shift->notes }}</div>@endif
      </div>
    </div>

    @auth
      <div class="no-print grid grid-cols-2 gap-2 mt-5">
        <a href="{{ route('staff.shift') }}" class="bg-red-700 text-white text-center rounded-lg py-2.5 text-sm font-semibold">Lanjut EOD</a>
        <form method="POST" action="{{ route('logout') }}">@csrf
          <button class="w-full border rounded-lg py-2.5 text-sm font-semibold">Selesai &amp; Logout</button>
        </form>
      </div>
    @else
      <a href="{{ route('login') }}" class="no-print block text-center mt-5 text-sm text-slate-500 underline">Kembali ke Login</a>
    @endauth
  </div>
</body></html>
