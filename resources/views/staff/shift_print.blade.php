<!doctype html><html><head><meta charset="utf-8"><title>Laporan Shift</title>
<style>body{font-family:monospace;width:58mm;margin:0 auto;font-size:12px}.r{display:flex;justify-content:space-between}hr{border:0;border-top:1px dashed #000}</style>
</head><body onload="window.print()">
<h3 style="text-align:center;margin:4px 0">{{ config('app.name') }}</h3>
<h4 style="text-align:center;margin:4px 0">LAPORAN TUTUP SHIFT</h4>
<div>Dibuka : {{ $shift->opener->name }} · {{ $shift->opened_at->format('d/m H:i') }}</div>
<div>Ditutup: {{ $shift->closer->name ?? '-' }} · {{ $shift->closed_at?->format('d/m H:i') }}</div>
<hr>
<div class="r"><span>Jumlah Transaksi</span><span>{{ $summary['count'] }}</span></div>
<div class="r"><span>Total QRIS</span><span>{{ number_format($summary['qris'],0,',','.') }}</span></div>
<div class="r"><span>Total Cash</span><span>{{ number_format($summary['cash'],0,',','.') }}</span></div>
<div class="r"><b>Total Omzet</b><b>{{ number_format($summary['total'],0,',','.') }}</b></div>
<hr>
<div class="r"><span>Setoran</span><span>{{ number_format($shift->setoran,0,',','.') }}</span></div>
<div class="r"><span>Cash Seharusnya</span><span>{{ number_format($shift->expected_cash,0,',','.') }}</span></div>
<div class="r"><b>Selisih</b><b>
@if($shift->selisih > 0) +{{ number_format($shift->selisih,0,',','.') }}
@elseif($shift->selisih < 0) -{{ number_format(abs($shift->selisih),0,',','.') }}
@else 0
@endif
</b></div>
@if($shift->notes)<hr><div>Catatan: {{ $shift->notes }}</div>@endif
</body></html>
