@php $p = \App\Models\OrderItem::split($name, $price, $addons ?? null); $f = fn ($n) => number_format($n, 0, ',', '.'); @endphp
<div class="flex justify-between gap-3"><span class="min-w-0 break-words">{{ $qty }}x {{ $p['name'] }}</span><span class="shrink-0">{{ $f($p['price'] * $qty) }}</span></div>
@foreach($p['addons'] as $a)
<div class="flex justify-between gap-3 text-gray-500 pl-4"><span class="min-w-0 break-words">- {{ $a['name'] ?? '' }}</span><span class="shrink-0">{{ $f((int) ($a['price'] ?? 0) * $qty) }}</span></div>
@endforeach
