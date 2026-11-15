{{-- Navigasi tanggal: Butuh $date dan $route (nama route) --}}
@php $prev = $date->copy()->subDay()->format('Y-m-d'); $next = $date->copy()->addDay()->format('Y-m-d'); $isToday = $date->isToday(); @endphp
<form method="GET" action="{{ route($route) }}" class="no-print flex items-center gap-1.5">
  <a href="{{ route($route, ['date'=>$prev]) }}" class="border bg-white rounded-lg px-3 py-2.5 font-bold" aria-label="Hari sebelumnya">‹</a>
  <input type="date" name="date" value="{{ $date->format('Y-m-d') }}" max="{{ now()->format('Y-m-d') }}" onchange="this.form.submit()" class="border bg-white rounded-lg p-2 min-w-0">
  <a href="{{ route($route, ['date'=>$next]) }}" class="border bg-white rounded-lg px-3 py-2.5 font-bold {{ $date->gte(now()->startOfDay()) ? 'opacity-40 pointer-events-none' : '' }}" aria-label="Hari berikutnya">›</a>
  @unless($isToday)<a href="{{ route($route) }}" class="text-sm text-blue-700 font-semibold px-2">Hari ini</a>@endunless
</form>
