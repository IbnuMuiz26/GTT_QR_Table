@extends('layouts.app')
@section('title', 'Pesanan Masuk')
@section('content')
<div class="flex items-center justify-between gap-2 mb-2">
  <h1 class="text-xl font-bold">Pesanan Masuk</h1>
  <a href="{{ route('staff.habis') }}" class="shrink-0 border-2 border-slate-300 bg-white text-gray-700 rounded-lg px-3 py-1.5 text-sm font-semibold">Menu habis</a>
</div>
<div x-data="orderSearch()">
  <div class="flex gap-2 mb-3">
    <button type="button" @click="tab='paid'"
            :class="tab === 'paid' ? 'bg-green-600 text-white border-green-600' : 'bg-white text-gray-700 border-slate-300'"
            class="border-2 rounded-lg px-3 py-1.5 text-sm font-semibold">Lunas <span class="opacity-80" data-queue-count>{{ $queueCount }}</span></button>
    <button type="button" @click="tab='unpaid'"
            :class="tab === 'unpaid' ? 'bg-yellow-500 text-white border-yellow-500' : 'bg-white text-gray-700 border-slate-300'"
            class="border-2 rounded-lg px-3 py-1.5 text-sm font-semibold">Belum dibayar <span class="opacity-80" data-unpaid-count>{{ $unpaidCount }}</span></button>
  </div>
  <div class="relative mb-3">
    <input type="search" data-search x-model="q" @input.debounce.250ms="run()" @keydown.escape="clear()"
           x-init="if (window.matchMedia('(min-width: 768px)').matches) $el.focus()"
           autocomplete="off" enterkeyhint="search"
           placeholder="Cari Pesanan: kode atau nama"
           class="w-full border-2 border-slate-300 focus:border-blue-500 outline-none rounded-xl p-3 pr-11 text-base bg-white">
    <button type="button" x-show="q" x-cloak @click="clear()" aria-label="Hapus pencarian"
            class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 text-2xl leading-none">&times;</button>
  </div>
  <div class="space-y-2" x-show="html" x-cloak x-html="html"></div>
  <div id="orders-list" data-sig="{{ $sig }}" x-show="tab === 'paid' && !html">{!! $html !!}</div>
</div>
<script>
function orderSearch() {
  const modalOpen = () => Array.prototype.some.call(document.querySelectorAll('[data-modal]'), e => getComputedStyle(e).display !== 'none');
  return {
    tab: 'paid', q: '', html: '', seq: 0,
    init() {
      this.$watch('tab', () => { this.q = ''; this.html = ''; this.seq++; this.run(); });
      setInterval(() => { if (this.tab === 'unpaid' && !document.hidden && !modalOpen()) this.run(); }, 8000);
    },
    async run() {
      const q = this.q.trim();
      if (this.tab === 'paid' && q.length < 2) { this.html = ''; return; }
      const n = ++this.seq;
      try {
        const r = await fetch(@json(route('staff.orders.search')) + '?tab=' + this.tab + '&q=' + encodeURIComponent(q), { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' });
        if (!r.ok) return;
        const d = await r.json();
        if (n === this.seq) this.html = d.html;
      } catch (e) {}
    },
    clear() { this.q = ''; this.run(); }
  };
}
</script>
@endsection
