@php $n = fn ($v) => number_format($v, 0, ',', '.'); $sg = fn ($v) => ($v > 0 ? '+' : ($v < 0 ? '-' : '')) . number_format(abs($v), 0, ',', '.'); @endphp
<!doctype html><html><head><meta charset="utf-8"><title>Laporan Penjualan {{ $date->format('d-m-Y') }}</title>
<style>
  @page{size:landscape;margin:10mm}
  body{font-family:Arial,Helvetica,sans-serif;font-size:11px;color:#000;margin:0}
  h1{font-size:16px;margin:0}h2{font-size:12px;margin:14px 0 4px;text-transform:uppercase}
  .head{display:flex;justify-content:space-between;align-items:flex-end;border-bottom:2px solid #000;padding-bottom:4px;margin-bottom:8px}
  table{width:100%;border-collapse:collapse}th,td{border:1px solid #000;padding:3px 6px;text-align:left}
  th{font-weight:bold}.r{text-align:right}.sum td{border:1px solid #000}
  .cols{display:flex;gap:16px}.cols>div{flex:1}
  tr{page-break-inside:avoid}thead{display:table-header-group}
</style></head><body onload="window.print()">
<div class="head">
  <div><h1>{{ config('app.name') }} — LAPORAN PENJUALAN</h1><div>Tanggal {{ $date->locale('id')->translatedFormat('l, d F Y') }}</div></div>
  <div>Dicetak {{ now()->format('d/m/Y H:i') }}</div>
</div>

<table class="sum">
  <tr><th>Jumlah Struk</th><th>Jumlah Item</th><th>Rata-rata/Struk</th><th>Tunai</th><th>QRIS</th><th>Void</th><th>Total Omzet</th></tr>
  <tr>
    <td>{{ $summary['count'] }}</td><td>{{ $summary['items'] }}</td><td>{{ $n($summary['avg']) }}</td><td>{{ $n($summary['cash']) }}</td><td>{{ $n($summary['qris']) }}</td>
    <td>{{ $summary['void_count'] }}{{ $summary['void_count'] ? ' / '.$n($summary['void_total']) : '' }}</td><td><b>{{ $n($summary['total']) }}</b></td>
  </tr>
</table>

<div class="cols">
  <div>
    <h2>Kasir &amp; setoran — Total Tunai {{ $n($cashCheck['expected']) }}</h2>
    <table>
      <thead><tr><th rowspan="2">NIK</th><th rowspan="2">Nama</th><th colspan="2" style="text-align:center">Variance</th></tr><tr><th class="r">Setoran</th><th class="r">Selisih</th></tr></thead>
      <tbody>
      @forelse($shifts as $s)
        <tr><td>{{ $s->opener->email ?? '-' }}</td><td>{{ $s->opener->name ?? '-' }}</td>
          @if($s->status === 'closed')<td class="r">{{ $n($s->setoran) }}</td><td class="r">{{ $sg($s->selisih) }}</td>@else<td class="r" colspan="2">belum clerek</td>@endif</tr>
      @empty<tr><td colspan="4">Tidak ada shift.</td></tr>@endforelse
      </tbody>
    </table>
  </div>
  <div>
    <h2>Menu terlaris</h2>
    <table>
      <thead><tr><th>Menu</th><th class="r">Qty</th><th class="r">Nilai</th></tr></thead>
      <tbody>@forelse($top as $t)<tr><td>{{ $t['name'] }}</td><td class="r">{{ $t['qty'] }}</td><td class="r">{{ $n($t['total']) }}</td></tr>@empty<tr><td colspan="3">-</td></tr>@endforelse</tbody>
    </table>
  </div>
</div>

<h2>Daftar transaksi ({{ $orders->count() }} struk)</h2>
<table>
  <thead><tr><th>No</th><th>Jam</th><th>Kode</th><th>Nama</th><th>Meja</th><th>Pembayaran</th><th>Item</th><th class="r">Total</th></tr></thead>
  <tbody>
  @forelse($orders as $o)
    <tr><td>{{ $loop->iteration }}</td><td>{{ $o->paid_at?->format('H:i') }}</td><td>{{ $o->code }}</td><td>{{ $o->customer_name }}</td><td>{{ $o->table->name ?? '-' }}</td><td>{{ strtoupper($o->payment_method) }}</td>
      <td>@foreach($o->items as $i)@php $pt = $i->parts; @endphp<div>{{ $i->qty }}x {{ $pt['name'] }}</div>@foreach($pt['addons'] as $ad)<div>&nbsp;&nbsp;- {{ $ad['name'] ?? '' }}</div>@endforeach @endforeach</td><td class="r">{{ $n($o->total) }}</td></tr>
  @empty<tr><td colspan="8">Belum ada transaksi.</td></tr>@endforelse
  </tbody>
  @if($orders->count())<tfoot><tr><th colspan="7" class="r">Total</th><th class="r">{{ $n($summary['total']) }}</th></tr></tfoot>@endif
</table>

@if($voided->count())
<h2>Void ({{ $voided->count() }})</h2>
<table>
  <thead><tr><th>Jam</th><th>Kode</th><th>Nama</th><th>Pembayaran</th><th>Di-void oleh</th><th class="r">Total</th></tr></thead>
  <tbody>@foreach($voided as $o)<tr><td>{{ $o->voided_at?->format('H:i') }}</td><td>{{ $o->code }}</td><td>{{ $o->customer_name }}</td><td>{{ strtoupper($o->void_prev_payment ?? $o->payment_method ?? '') }}</td><td>{{ $o->voider->name ?? '-' }}</td><td class="r">{{ $n($o->total) }}</td></tr>@endforeach</tbody>
</table>
@endif
</body></html>
