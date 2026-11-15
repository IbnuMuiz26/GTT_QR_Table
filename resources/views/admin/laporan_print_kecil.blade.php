@php $n = fn ($v) => number_format($v, 0, ',', '.'); $sg = fn ($v) => ($v > 0 ? '+' : ($v < 0 ? '-' : '')) . number_format(abs($v), 0, ',', '.'); @endphp
<!doctype html><html><head><meta charset="utf-8"><title>Laporan Penjualan {{ $date->format('d-m-Y') }}</title>
<style>
  @page{size:58mm auto;margin:0}
  body{font-family:monospace;width:58mm;margin:0 auto;padding:2mm;box-sizing:border-box;font-size:11px;color:#000}
  .r{display:flex;justify-content:space-between;gap:6px}.c{text-align:center}
  hr{border:0;border-top:1px dashed #000;margin:5px 0}h3,h4{margin:3px 0;text-align:center}
</style></head><body onload="window.print()">
<h3>{{ config('app.name') }}</h3>
<h4>LAPORAN PENJUALAN</h4>
<div class="c">{{ $date->format('d/m/Y') }}</div>
<div class="c">Dicetak {{ now()->format('d/m/Y H:i') }}</div>
<hr>
<div class="r"><span>Jumlah Struk</span><span>{{ $summary['count'] }}</span></div>
<div class="r"><span>Jumlah Item</span><span>{{ $summary['items'] }}</span></div>
<div class="r"><span>Tunai</span><span>{{ $n($summary['cash']) }}</span></div>
<div class="r"><span>QRIS</span><span>{{ $n($summary['qris']) }}</span></div>
<div class="r"><b>Total Omzet</b><b>{{ $n($summary['total']) }}</b></div>
@if($summary['void_count'])<div class="r"><span>Void ({{ $summary['void_count'] }})</span><span>{{ $n($summary['void_total']) }}</span></div>@endif
@if($top->count())
<hr><div><b>MENU TERLARIS</b></div>
@foreach($top as $t)<div class="r"><span>{{ \Illuminate\Support\Str::limit($t['name'], 20, '') }}</span><span>{{ $t['qty'] }}x</span></div>@endforeach
@endif
@if($shifts->count())
<hr><div><b>KASIR</b></div>
@foreach($shifts as $s)
<div>{{ $s->opener->email ?? '-' }} {{ \Illuminate\Support\Str::limit($s->opener->name ?? '-', 14, '') }}</div>
@if($s->status === 'closed')
<div class="r"><span>&nbsp;Setoran</span><span>{{ $n($s->setoran) }}</span></div>
<div class="r"><span>&nbsp;Selisih</span><span>{{ $sg($s->selisih) }}</span></div>
@else<div>&nbsp;(belum clerek)</div>@endif
@endforeach
<div class="r"><b>Total Tunai</b><b>{{ $n($cashCheck['expected']) }}</b></div>
@endif
@if($orders->count())
<hr><div><b>TRANSAKSI</b></div>
@foreach($orders as $o)<div class="r"><span>{{ $o->paid_at?->format('H:i') }} {{ substr($o->code, -4) }} {{ strtoupper(substr($o->payment_method, 0, 1)) }}</span><span>{{ $n($o->total) }}</span></div>@endforeach
<div class="c" style="margin-top:3px">T=Tunai Q=QRIS</div>
@endif
<hr><div class="c">-- selesai --</div>
</body></html>
