@extends('layouts.app')
@section('title', 'Pesanan Masuk')
@section('content')
<div x-data="orderSearch()" class="mb-4">
  <div class="relative">
    <input type="search" data-search x-model="q" @input.debounce.250ms="run()" @keydown.escape="clear()"
           x-init="if (window.matchMedia('(min-width: 768px)').matches) $el.focus()"
           autocomplete="off" enterkeyhint="search"
           placeholder="Cari pesanan belum bayar: nama atau kode"
           class="w-full border-2 border-slate-300 focus:border-blue-500 outline-none rounded-xl p-3 pr-11 text-base bg-white">
    <button type="button" x-show="q" x-cloak @click="clear()" aria-label="Hapus pencarian"
            class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 text-2xl leading-none">&times;</button>
  </div>
  <div class="mt-2 space-y-2" x-html="html"></div>
</div>
<div class="flex justify-end mb-2">
  <button type="button" data-sound-toggle class="text-xs bg-slate-200 text-slate-700 px-3 py-1 rounded">Suara pesanan: Mati</button>
</div>
<div id="orders-list" data-sig="{{ $sig }}">{!! $html !!}</div>
<script>
function orderSearch() {
  return {
    q: '', html: '', seq: 0,
    async run() {
      const q = this.q.trim();
      if (q.length < 2) { this.html = ''; return; }
      const n = ++this.seq;
      try {
        const r = await fetch(@json(route('staff.orders.search')) + '?q=' + encodeURIComponent(q), { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' });
        if (!r.ok) return;
        const d = await r.json();
        if (n === this.seq) this.html = d.html;
      } catch (e) {}
    },
    clear() { this.q = ''; this.html = ''; this.seq++; }
  };
}
</script>
@endsection
