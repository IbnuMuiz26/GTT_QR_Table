{{-- Navigasi tanggal: Butuh $date dan $route (nama route) --}}
@php $isToday = $date->isToday(); @endphp
<form method="GET" action="{{ route($route) }}" class="no-print flex items-center gap-1.5">
  <input type="date" name="date" value="{{ $date->format('Y-m-d') }}" max="{{ now()->format('Y-m-d') }}" onchange="this.form.submit()" class="border bg-white rounded-lg p-2 min-w-0">
  @unless($isToday)<a href="{{ route($route) }}" class="text-sm text-blue-700 font-semibold px-2">Hari ini</a>@endunless
</form>
