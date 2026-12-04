<!doctype html><html><head><meta charset="utf-8"><title>{{ $order->code }}</title>
<style>
body{font-family:monospace;width:58mm;margin:0 auto;font-size:12px}
.r{display:flex;justify-content:space-between}
hr{border:0;border-top:1px dashed #000}
.c{text-align:center}
</style>
<script>window.addEventListener('afterprint',function(){try{parent.postMessage({gttPrinted:true},location.origin)}catch(e){}});</script>
</head><body onload="window.print()">
@php
  $restoName = \App\Models\Setting::get('restaurant_name', "Gerobak TITIKTEMU");
  $restoAddr = \App\Models\Setting::get('restaurant_address', '');
  $contact = \App\Models\Setting::get('contact_phone', '');
  $tax = (float) \App\Models\Setting::get('tax_percent', 0);
  $totalQty = $order->items->sum('qty');
  $subtotalOriginal = $order->items->sum(fn($i) => ($i->original_price ?? $i->price) * $i->qty);
  $subtotalFinal = $order->items->sum(fn($i) => $i->price * $i->qty);
  $promo = max(0, $subtotalOriginal - $subtotalFinal);
  $ppn = round($order->total * $tax / 100);
@endphp
<h3 class="c" style="margin:4px 0">{{ $restoName }}</h3>
@if($restoAddr)<div class="c" style="font-size:10px">{{ $restoAddr }}</div>@endif
<hr>
@if($order->status === 'void')<div class="c"><b>*** VOID ***</b></div>@endif
<div>Kode  : {{ $order->code }}</div>
<div>Meja  : {{ $order->table->name }}</div>
<div>Tanggal: {{ $order->created_at->format('d/m/Y') }}  Jam: {{ $order->created_at->format('H:i') }}</div>
<div>Kasir : {{ $order->cashier->name ?? '-' }}</div>
@if($order->customer_name)<div>Nama  : {{ $order->customer_name }}</div>@endif
<hr>
@foreach($order->items as $i)
  @php $p = $i->parts; @endphp
  <div>{{ $p['name'] }} x{{ $i->qty }}</div>
  @foreach($p['addons'] as $a)<div>- {{ $a['name'] ?? '' }} ({{ number_format((int)($a['price'] ?? 0),0,',','.') }})</div>@endforeach
  <div class="r"><span>{{ number_format($i->original_price ?? $i->price,0,',','.') }}</span><span>{{ number_format($i->price,0,',','.') }}</span></div>
@endforeach
<hr>
<div class="r"><span>Total Item</span><span>{{ $totalQty }}</span></div>
<div class="r"><span>Total Harga</span><span>{{ number_format($subtotalFinal,0,',','.') }}</span></div>
@if($promo > 0)<div class="r"><span>Promo</span><span>-{{ number_format($promo,0,',','.') }}</span></div>@endif
@if($tax > 0)<div class="r"><span>PPN ({{ rtrim(rtrim(number_format($tax,1),'0'),'.') }}%)</span><span>{{ number_format($ppn,0,',','.') }}</span></div>@endif
<div class="r"><b>TOTAL</b><b>{{ number_format($order->total,0,',','.') }}</b></div>
<div class="r"><span>Metode Bayar</span><span>{{ strtoupper($order->payment_method ?? '-') }}</span></div>
@if($order->payment_method === 'cash' && $order->cash_received)
<div class="r"><span>Uang Diterima</span><span>{{ number_format($order->cash_received,0,',','.') }}</span></div>
<div class="r"><span>Kembalian</span><span>{{ number_format($order->cash_change,0,',','.') }}</span></div>
@endif
@if($order->note)<hr><div>Catatan: {{ $order->note }}</div>@endif
<hr>
<div class="c" style="font-size:10px">Kritik & Saran hubungi:</div>
<div class="c" style="font-size:10px">SMS/WA: {{ $contact ?: '-' }}</div>
<div class="c" style="font-size:10px;margin-top:4px">Terima kasih atas kunjungan Anda!</div>
</body></html>
