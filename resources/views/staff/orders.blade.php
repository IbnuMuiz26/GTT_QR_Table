@extends('layouts.app')
@section('title', 'Pesanan Masuk')
@section('content')
<h1 class="text-xl font-bold mb-2">Pesanan Masuk</h1>
<div x-data="orderSearch()">
  <div class="flex flex-wrap items-center gap-x-3 gap-y-2 mb-3">
    <div class="inline-flex">
      <button type="button" @click="tab='paid'"
              :class="tab === 'paid' ? 'bg-green-600 text-white border-green-600 z-10' : 'bg-white text-gray-700 border-slate-300'"
              class="relative border-2 rounded-l-lg px-3 py-1.5 text-sm font-semibold">Lunas <span class="opacity-80" data-queue-count>{{ $queueCount }}</span></button>
      <button type="button" @click="tab='unpaid'"
              :class="tab === 'unpaid' ? 'bg-yellow-500 text-white border-yellow-500 z-10' : 'bg-white text-gray-700 border-slate-300'"
              class="relative -ml-0.5 border-2 rounded-r-lg px-3 py-1.5 text-sm font-semibold">Belum dibayar <span class="opacity-80" data-unpaid-count>{{ $unpaidCount }}</span></button>
    </div>
    <div x-data="habisModal()" class="contents">
      <button type="button" @click="open=true" class="border-2 border-slate-300 bg-white text-gray-700 rounded-lg px-3 py-1.5 text-sm font-semibold">Menu habis <span x-show="count()" x-cloak class="ml-1 rounded-full bg-red-600 px-1.5 text-xs text-white" x-text="count()"></span></button>
      <div x-show="open" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4" @keydown.escape.window="open=false">
        <div class="bg-white rounded-xl shadow-xl w-full max-w-sm max-h-[85vh] flex flex-col p-5 relative text-gray-800" role="dialog" aria-modal="true" @click.outside="open=false">
          <button type="button" @click="open=false" aria-label="Tutup" class="absolute top-3 right-3 text-gray-400 text-xl">&times;</button>
          <h2 class="font-bold text-lg mb-1">Menu Habis</h2>
          <p class="text-sm text-gray-600 mb-3">Menu tetap tampil ke pelanggan dengan label HABIS dan tidak bisa dipesan pelanggan sampai hari ini berakhir atau diaktifkan kembali, lalu otomatis tersedia lagi.</p>
          <input type="search" x-model="q" placeholder="Cari menu" aria-label="Cari menu" class="w-full border rounded-lg p-2 mb-2">
          <div class="overflow-y-auto space-y-1.5 min-h-0 flex-1">
            <template x-for="m in menus.filter(x => !q || x.name.toLowerCase().includes(q.toLowerCase()))" :key="m.id">
              <div class="flex items-center justify-between gap-3 rounded-lg border px-3 py-2">
                <div class="min-w-0">
                  <div class="text-sm font-medium truncate" :class="m.habis ? 'text-gray-400 line-through' : ''" x-text="m.name"></div>
                  <div class="text-xs text-gray-400" x-text="m.category"></div>
                </div>
                <button type="button" @click="toggle(m)" :disabled="busy === m.id"
                        :class="m.habis ? 'bg-slate-800 text-white' : 'border border-red-300 text-red-600'"
                        class="shrink-0 rounded-lg px-3 py-1.5 text-sm font-semibold disabled:opacity-50" x-text="m.habis ? 'Aktifkan' : 'Habis'"></button>
              </div>
            </template>
          </div>
          <p x-show="err" x-cloak class="text-sm text-red-600 mt-2" x-text="err"></p>
          <template x-if="logs !== null">
            <div class="mt-3 border-t pt-2 min-h-0">
              <div class="text-xs font-semibold text-gray-500 mb-1">Catatan perubahan</div>
              <div class="max-h-28 overflow-y-auto text-xs space-y-1">
                <template x-for="(l, i) in logs" :key="i">
                  <div class="flex justify-between gap-2"><span class="min-w-0"><b x-text="l.menu"></b> <span :class="l.action === 'habis' ? 'text-red-600' : 'text-green-700'" x-text="l.action"></span> · <span x-text="l.who"></span></span><span class="shrink-0 text-gray-400" x-text="l.at"></span></div>
                </template>
                <div x-show="!logs.length" class="text-gray-400">Belum ada perubahan.</div>
              </div>
            </div>
          </template>
        </div>
      </div>
    </div>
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
function habisModal() {
  return {
    open: false, q: '', busy: null, err: '',
    menus: @json($menus),
    logs: @json((int) auth()->user()->grade >= 4 ? $logs : null),
    count() { return this.menus.filter(m => m.habis).length; },
    async toggle(m) {
      this.busy = m.id; this.err = '';
      try {
        const res = await fetch(m.url, { method: 'POST', headers: { 'X-CSRF-TOKEN': @json(csrf_token()), 'Accept': 'application/json' } });
        if (!res.ok) throw new Error(res.status === 429 ? 'Terlalu cepat, coba lagi sebentar.' : 'Gagal menyimpan, coba lagi.');
        const d = await res.json();
        m.habis = d.habis;
        if (d.log && this.logs) this.logs.unshift(d.log);
      } catch (e) { this.err = e.message || 'Gagal menyimpan, coba lagi.'; }
      this.busy = null;
    },
  };
}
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
