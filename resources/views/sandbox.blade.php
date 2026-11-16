<!doctype html>
<html lang="id"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>Transaksi QRIS (Sandbox)</title>
<script src="https://cdn.tailwindcss.com"></script>
<script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.1/dist/cdn.min.js"></script>
</head><body class="bg-gray-100 text-gray-800 p-4">
<div x-data="{ ok: null }" class="max-w-5xl">
  <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
    <div>
      <h1 class="text-xl font-bold">Transaksi QRIS · Sandbox</h1>
      <p class="text-xs text-gray-500">Untuk membayar QR sandbox lewat simulator. Halaman memuat ulang otomatis tiap 10 detik.</p>
    </div>
    <div class="flex gap-2">
      <a href="{{ url()->current() }}" class="border bg-white rounded-lg px-3 py-2 text-sm font-semibold">Muat ulang</a>
      <a href="https://simulator.sandbox.midtrans.com/v2/qris/index" target="_blank" rel="noopener" class="bg-slate-800 text-white rounded-lg px-3 py-2 text-sm font-semibold">Buka Simulator</a>
    </div>
  </div>

  <div class="bg-white rounded-xl shadow overflow-x-auto">
    <table class="w-full text-sm whitespace-nowrap">
      <thead class="text-xs text-gray-500 border-b">
        <tr>
          <th class="text-left font-medium px-3 py-2">Date &amp; time</th>
          <th class="text-left font-medium px-3 py-2">Order ID</th>
          <th class="text-left font-medium px-3 py-2">Transaction type</th>
          <th class="text-left font-medium px-3 py-2">Channel</th>
          <th class="text-left font-medium px-3 py-2">Status</th>
          <th class="text-right font-medium px-3 py-2">Amount</th>
          <th class="text-left font-medium px-3 py-2">Customer</th>
          <th class="px-3 py-2"></th>
        </tr>
      </thead>
      <tbody class="divide-y">
        @forelse($rows as $r)
        @php $o = $r['o']; $badge = ['Settlement'=>'bg-green-100 text-green-800','Pending'=>'bg-amber-100 text-amber-800','Expired'=>'bg-gray-100 text-gray-600','Void'=>'bg-red-100 text-red-700','Gagal'=>'bg-red-100 text-red-700'][$r['status']]; @endphp
        <tr>
          <td class="px-3 py-2.5">{{ $o->created_at->format('d M Y, H:i') }}</td>
          <td class="px-3 py-2.5 font-mono text-xs">{{ $o->midtrans_order_id ?? $o->code }}</td>
          <td class="px-3 py-2.5">Payment</td>
          <td class="px-3 py-2.5">QRIS</td>
          <td class="px-3 py-2.5"><span class="text-xs font-semibold rounded-full px-2 py-0.5 {{ $badge }}">{{ $r['status'] }}</span></td>
          <td class="px-3 py-2.5 text-right">Rp{{ number_format($o->total, 0, ',', '.') }}</td>
          <td class="px-3 py-2.5">{{ $o->customer_name ?: '-' }}</td>
          <td class="px-3 py-2.5 text-right">
            @if($r['payable'])
              <button type="button" class="bg-blue-600 text-white rounded-lg px-3 py-1.5 text-xs font-semibold"
                @click="navigator.clipboard.writeText(@js($o->payment_qr_url)).then(() => { ok = {{ $o->id }}; setTimeout(() => ok = null, 1800) })"
                x-text="ok === {{ $o->id }} ? 'Tersalin' : 'Salin URL QR'"></button>
            @endif
          </td>
        </tr>
        @empty
        <tr><td colspan="8" class="px-3 py-6 text-center text-gray-500">Belum ada transaksi QRIS.</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
</div>
<script>setTimeout(() => location.reload(), 10000);</script>
</body></html>
