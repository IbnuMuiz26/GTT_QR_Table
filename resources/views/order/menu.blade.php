@extends('layouts.app')
@section('title', 'Pesan - '.$table->name)
@section('content')
<style>
.menu-detail-gallery {
    position:relative;
    overflow:hidden;
    background:#f3f4f6;
}

.menu-detail-track {
    display:flex;
    width:100%;
    transition:transform .25s ease;
    touch-action:pan-y;
}

.menu-detail-slide {
    min-width:100%;
    width:100%;
    height:256px;
    object-fit:cover;
    flex-shrink:0;
}

.menu-detail-counter {
    position:absolute;
    top:12px;
    right:12px;
    background:rgba(0,0,0,.42);
    color:white;
    font-size:11px;
    line-height:1;
    padding:7px 9px;
    border-radius:999px;
    backdrop-filter:blur(4px);
}

.menu-detail-arrow {
    position:absolute;
    top:50%;
    transform:translateY(-50%);
    width:34px;
    height:34px;
    border-radius:50%;
    background:rgba(0,0,0,.35);
    color:#fff;
    display:flex;
    align-items:center;
    justify-content:center;
}
</style>
@include('partials.order_style')

@php
$menuJson = $menus->map(function ($m) {
    return [
        'id' => $m->id,
        'soldOut' => $m->isSoldOut(),
        'name' => $m->name,
        'price' => $m->price,
        'promoPrice' => $m->promo_price,
        'category' => $m->category,
        'image' => $m->image_url ?: (is_file(public_path('img/katalog/' . $m->id . '.webp')) ? '/img/katalog/' . $m->id . '.webp' : null),
        'photos' => array_values(array_filter([$m->image_url_2, $m->image_url_3])),
        'description' => $m->description,
        'groups' => $m->addonGroups->map(function ($g) {
            return [
                'id' => $g->id,
                'name' => $g->name,
                'type' => $g->type,
                'required' => $g->is_required,
                'options' => $g->options->map(function ($o) {
                    return [
                        'id' => $o->id,
                        'name' => $o->name,
                        'price' => $o->price,
                        'default' => $o->is_default,
                    ];
                })->values()->all(),
            ];
        })->values()->all(),
    ];
})->values()->toJson(JSON_HEX_APOS | JSON_HEX_TAG);
@endphp

<div x-data='cart({!! $menuJson !!})' class="max-w-md mx-auto pb-36">
  @include('partials.order_steps', ['step' => 1])
  <div class="o-hero mb-3">
    <p class="text-xs font-semibold uppercase tracking-wide">{{ $table->name }}</p>
    <h1 class="text-3xl font-extrabold leading-tight mt-1">Grab Your Meal! 🍜</h1>
    {{-- Tagline dan hashtag sama dengan halaman Katalog (diatur staff). --}}
    @php
      $tagline = \App\Models\Setting::raw('katalog_tagline', 'Coffee shop');
      $hashtag = \App\Models\Setting::raw('katalog_hashtag', '#BeBetterThanCommonPlace');
    @endphp
    @if($tagline)<p class="text-sm font-semibold mt-1">{{ $tagline }}</p>@endif
    @if($hashtag)<span class="inline-block mt-2 -rotate-2 rounded-full px-3 py-1 text-xs font-bold text-white" style="background:#c9611f">{{ $hashtag }}</span>@endif
  </div>

  <div class="o-search">
    <input type="search" x-model.debounce.150ms="q" placeholder="Cari menu..." class="o-input text-sm">
    <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/></svg>
  </div>
  <p x-show="q.trim() && !visible.length" x-cloak class="text-center text-sm text-gray-500 py-8">Menu tidak ditemukan.</p>

  <div class="o-chips" x-show="categories.length > 1">
    <template x-for="(cat, i) in categories" :key="cat">
      <button type="button" x-text="cat" @click="document.getElementById('kat-' + i).scrollIntoView({behavior:'smooth'})"></button>
    </template>
  </div>

  <template x-for="(cat, i) in categories" :key="cat">
    <div class="o-kat mb-5" :id="'kat-' + i">
      <h2 class="font-extrabold text-lg mb-2 px-1" x-text="cat"></h2>
      <div class="grid grid-cols-2 gap-3">
        <template x-for="m in visible.filter(x=>x.category===cat)" :key="m.id">
          <div class="o-card o-prod" @click="openDetail(m)">
            <div class="relative">
              <img :src="m.image || '/images/no-image.svg'" :alt="m.name" loading="lazy">
              <span x-show="m.promoPrice && m.promoPrice < m.price && !m.soldOut" class="absolute top-2 left-2 bg-red-600 text-white text-[10px] font-bold rounded-full px-2 py-1">PROMO</span>
              <div x-show="m.soldOut" class="absolute inset-0 flex items-center justify-center bg-white/70"><span class="bg-slate-800 text-white text-xs font-bold tracking-wide rounded-full px-3 py-1">HABIS</span></div>
            </div>
            <div class="p-3 flex-1 flex flex-col justify-between gap-2">
              <div class="font-semibold text-sm leading-tight" x-text="m.name"></div>
              <div class="flex items-end justify-between gap-1">
                <div class="min-w-0">
                  <div x-show="m.promoPrice && m.promoPrice < m.price" class="text-[11px] text-gray-400 line-through" x-text="rp(m.price)"></div>
                  <div class="text-sm font-bold" style="color:var(--brand-primary)" x-text="rp(effectivePrice(m))"></div>
                </div>
                <button type="button" @click.stop="openAdd(m)" :aria-label="'Tambah ' + m.name" :disabled="m.soldOut"
                        class="shrink-0 w-9 h-9 text-white rounded-full text-2xl leading-none disabled:opacity-30" style="background:var(--brand-primary)">+</button>
              </div>
            </div>
          </div>
        </template>
      </div>
    </div>
  </template>

  {{-- Detail menu: dibuka saat card menu ditekan. --}}
  <div x-show="detailOpen" x-cloak class="fixed inset-0 z-50 flex items-end md:items-center justify-center bg-black/45">
    <div class="bg-white rounded-t-3xl md:rounded-2xl w-full max-w-md max-h-[90vh] overflow-y-auto shadow-xl" @click.outside="closeDetail()">
      <template x-if="activeMenu">
        <div>
          <div class="relative">
            <div class="o-gal">
              <template x-for="src in [activeMenu.image || '/images/no-image.svg', ...(activeMenu.photos || [])]" :key="src">
                <img :src="src" :alt="activeMenu.name">
              </template>
            </div>
            <button type="button" @click="closeDetail()"
                    class="absolute top-3 left-3 w-10 h-10 rounded-full bg-white/90 text-gray-700 text-2xl shadow flex items-center justify-center">&larr;</button>
          </div>
          <div class="p-5">
            <h2 class="text-2xl font-bold leading-tight" x-text="activeMenu.name"></h2>
            <div class="mt-2 flex items-center gap-2">
              <template x-if="activeMenu.promoPrice && activeMenu.promoPrice < activeMenu.price">
                <div class="flex items-baseline gap-2">
                  <span class="text-sm text-gray-400 line-through" x-text="rp(activeMenu.price)"></span>
                  <span class="text-xl font-bold" style="color:var(--brand-primary)" x-text="rp(activeMenu.promoPrice)"></span>
                </div>
              </template>
              <template x-if="!(activeMenu.promoPrice && activeMenu.promoPrice < activeMenu.price)">
                <span class="text-xl font-bold" style="color:var(--brand-primary)" x-text="rp(activeMenu.price)"></span>
              </template>
            </div>
            <div x-show="activeMenu.description" class="mt-4 text-sm text-gray-500 leading-relaxed whitespace-pre-line" x-text="activeMenu.description || ''"></div>

            <button type="button" @click="closeDetail(); openAdd(activeMenu)" :disabled="activeMenu.soldOut"
                    class="o-btn mt-6 disabled:opacity-40">
              <span x-show="activeMenu.soldOut">Sedang habis</span>
              <span x-show="!activeMenu.soldOut && activeMenu.groups && activeMenu.groups.length">Pilih Menu</span>
              <span x-show="!activeMenu.soldOut && (!activeMenu.groups || !activeMenu.groups.length)">Tambah ke Keranjang</span>
            </button>
          </div>
        </div>
      </template>
    </div>
  </div>

  {{-- Add-on / quantity popup. Hanya muncul ketika tombol + ditekan pada menu yang dipilih. --}}
  <div x-show="addonOpen" x-cloak class="fixed inset-0 z-50 flex items-end md:items-center justify-center bg-black/40">
    <div class="bg-white rounded-t-3xl md:rounded-2xl w-full max-w-md max-h-[88vh] overflow-y-auto shadow-xl" @click.outside="closeAdd()">
      <template x-if="activeMenu">
        <div>
          <div class="flex justify-between items-center px-5 py-4 border-b sticky top-0 bg-white z-10">
            <h2 class="font-bold text-xl">Tambahkan Menu</h2>
            <button type="button" @click="closeAdd()" class="text-3xl leading-none text-gray-400">&times;</button>
          </div>

          <div class="flex gap-3 p-4 border-b">
            <img :src="activeMenu.image || 'https://placehold.co/100x100?text=No+Image'"
                 class="w-20 h-20 object-cover rounded-xl bg-gray-100 shrink-0" :alt="activeMenu.name">
            <div class="flex-1 min-w-0">
              <div class="font-semibold text-base" x-text="activeMenu.name"></div>
              <div class="text-sm text-gray-500 mt-1" x-text="activeMenu.description || ''"></div>
              <div class="flex items-center justify-between mt-3">
                <span class="font-bold" style="color:var(--brand-primary)" x-text="rp(modalUnitPrice())"></span>
                <div class="flex items-center gap-3">
                  <button type="button" @click="qty = Math.max(1, qty - 1)" class="o-step">-</button>
                  <span x-text="qty" class="w-5 text-center font-semibold"></span>
                  <button type="button" @click="qty++" class="o-step plus">+</button>
                </div>
              </div>
            </div>
          </div>

          <template x-for="g in activeMenu.groups" :key="g.id">
            <div class="border-b px-5 py-4">
              <div class="font-semibold text-base mb-2" x-text="g.name + (g.required ? ' *' : ' (Opsional)')"></div>
              <template x-for="o in g.options" :key="o.id">
                <label class="flex items-center justify-between gap-3 py-2 cursor-pointer">
                  <span class="text-sm" x-text="o.name + (o.price > 0 ? ' (+' + rp(o.price) + ')' : '')"></span>
                  <input :type="g.type === 'single' ? 'radio' : 'checkbox'"
                         :name="'addon-g-' + g.id"
                         :checked="isChecked(g, o.id)"
                         @change="toggle(g, o.id)"
                         class="w-5 h-5 shrink-0 accent-[var(--brand-primary)]">
                </label>
              </template>
            </div>
          </template>

          <div class="p-4 sticky bottom-0 bg-white border-t">
            <button type="button" @click="addToCart()" :disabled="!canAdd()"
                    class="o-btn">
              Masukkan ke Keranjang - <span x-text="rp(modalUnitPrice() * qty)"></span>
            </button>
          </div>
        </div>
      </template>
    </div>
  </div>

  {{-- Keranjang --}}
  <div x-show="cartOpen" x-cloak class="fixed inset-0 z-[60] flex items-end md:items-center justify-center bg-black/45">
    <div class="bg-white rounded-t-3xl md:rounded-2xl w-full max-w-md max-h-[88vh] flex flex-col shadow-xl" @click.outside="cartOpen=false">
      <div class="flex items-center justify-between px-5 py-4 border-b shrink-0">
        <div>
          <h2 class="font-bold text-xl">Keranjang</h2>
          <p class="text-sm text-gray-500"><span x-text="count()"></span> item</p>
        </div>
        <button type="button" @click="cartOpen=false" class="text-3xl leading-none text-gray-400">&times;</button>
      </div>

      <div class="overflow-y-auto p-4 space-y-3">
        <template x-if="lines.length === 0">
          <div class="py-12 text-center text-gray-400">Keranjang masih kosong.</div>
        </template>
        <template x-for="l in lines" :key="l.key">
          <div class="border rounded-xl p-3">
            <div class="flex justify-between gap-3">
              <div class="min-w-0">
                <div class="font-semibold text-sm" x-text="l.name"></div>
                <template x-if="l.optionLabels && l.optionLabels.length">
                  <div class="text-xs text-gray-500 mt-1">Add-on: <span x-text="l.optionLabels.join(', ')"></span></div>
                </template>
                <div class="text-sm font-semibold mt-2" style="color:var(--brand-primary)" x-text="rp(l.unitPrice)"></div>
              </div>
              <button type="button" @click="removeLine(l.key)" class="text-gray-400 hover:text-red-500 text-xl leading-none">&times;</button>
            </div>
            <div class="flex items-center justify-end gap-3 mt-3">
              <button type="button" @click="changeLineQty(l.key, -1)" class="o-step">-</button>
              <span class="w-5 text-center" x-text="l.qty"></span>
              <button type="button" @click="changeLineQty(l.key, 1)" class="o-step plus">+</button>
              <span class="font-bold ml-2" x-text="rp(l.qty * l.unitPrice)"></span>
            </div>
          </div>
        </template>
      </div>

      <div class="border-t p-4 shrink-0 bg-white">
        <div class="flex justify-between items-center mb-3">
          <span class="font-semibold">Total</span>
          <span class="font-bold text-lg" style="color:var(--brand-primary)" x-text="rp(total())"></span>
        </div>
        <button type="button" @click="cartOpen=false" :disabled="!count()"
                class="o-btn">
          Lanjut Pesan
        </button>
      </div>
    </div>
  </div>

  <form method="POST" action="{{ route('order.checkout', $table->token) }}" class="fixed bottom-0 left-0 right-0 bg-white border-t p-3 z-40">
    @csrf
    <template x-for="(l, i) in lines" :key="l.key">
      <span>
        <input type="hidden" :name="`items[${i}][id]`" :value="l.menuId">
        <input type="hidden" :name="`items[${i}][qty]`" :value="l.qty">
        <template x-for="(optId, j) in l.options" :key="optId">
          <input type="hidden" :name="`items[${i}][options][${j}]`" :value="optId">
        </template>
      </span>
    </template>
    <div class="max-w-md mx-auto space-y-2">
      <div class="grid grid-cols-[20%_1fr] gap-2">
        <button type="button" @click="cartOpen=true"
                class="o-btn2 relative h-14 !px-2">
          <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 aspect-square shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2 4h13m-9 0a1 1 0 100 2 1 1 0 000-2zm8 0a1 1 0 100 2 1 1 0 000-2z"/></svg>
          <span x-show="count()" x-cloak class="min-w-5 h-5 px-1 rounded-full text-[11px] text-white flex items-center justify-center"
                style="background:var(--brand-primary)" x-text="count()"></span>
        </button>
        <button :disabled="!count()" class="o-btn h-14">
          Pesan - <span x-text="rp(total())"></span>
        </button>
      </div>
    </div>
  </form>
</div>

<script>
function imageGallery(menu) {
  return {
    index: 0,
    startX: 0,
    endX: 0,

    init() {
      this.index = 0;
    },

    next() {
      if (menu.image2) {
        this.index = Math.min(1, this.index + 1);
      }
    },

    prev() {
      this.index = Math.max(0, this.index - 1);
    },

    touchStart(e) {
      this.startX = e.changedTouches[0].screenX;
    },

    touchEnd(e) {
      this.endX = e.changedTouches[0].screenX;
      const diff = this.startX - this.endX;

      if (Math.abs(diff) < 40) return;

      if (diff > 0) this.next();
      else this.prev();
    }
  };
}

function cart(menus) {
  return {
    menus,
    lines: [],
    init() {
      const k = 'gtt_cart_' + @json($table->token);
      try {
        const ids = new Set(this.menus.map(m => m.id));
        this.lines = (JSON.parse(localStorage.getItem(k) || '[]') || []).filter(l => l && ids.has(l.menuId) && l.qty > 0);
      } catch (e) {}
      this.$watch('lines', v => { try { localStorage.setItem(k, JSON.stringify(v)); } catch (e) {} });
    },
    detailOpen: false,
    addonOpen: false,
    cartOpen: false,
    activeMenu: null,
    sel: {},
    qty: 1,

    q: '',
    get visible() {
      const t = this.q.trim().toLowerCase();
      return t ? this.menus.filter(m => (m.name + ' ' + (m.description || '') + ' ' + m.category).toLowerCase().includes(t)) : this.menus;
    },
    // Urutan menu dari server sudah mengikuti urutan section.
    get categories() {
      return [...new Set(this.visible.map(m => m.category))];
    },

    rp(n) {
      return 'Rp ' + Number(n || 0).toLocaleString('id-ID');
    },

    effectivePrice(m) {
      return (m.promoPrice && m.promoPrice < m.price) ? m.promoPrice : m.price;
    },

    basePrice() {
      return this.activeMenu ? this.effectivePrice(this.activeMenu) : 0;
    },

    openDetail(m) {
      this.activeMenu = m;
      this.detailOpen = true;
    },

    closeDetail() {
      this.detailOpen = false;
    },

    openAdd(m) {
      if (m.soldOut) return;
      this.activeMenu = m;
      this.qty = 1;

      if (!m.groups || m.groups.length === 0) {
        this.quickAdd(m);
        return;
      }

      this.sel = {};
      m.groups.forEach(g => {
        if (g.type === 'single') {
          const def = g.options.find(o => o.default) || (!g.required ? null : g.options[0]);
          this.sel[g.id] = def ? [def.id] : [];
        } else {
          this.sel[g.id] = g.options.filter(o => o.default).map(o => o.id);
        }
      });
      this.addonOpen = true;
    },

    closeAdd() {
      this.addonOpen = false;
    },

    quickAdd(m) {
      const key = 'm' + m.id + '-';
      const existing = this.lines.find(l => l.key === key);
      if (existing) {
        existing.qty++;
      } else {
        this.lines.push({
          key,
          menuId: m.id,
          name: m.name,
          unitPrice: this.effectivePrice(m),
          qty: 1,
          options: [],
          optionLabels: []
        });
      }
    },

    toggle(g, optId) {
      if (g.type === 'single') {
        this.sel[g.id] = [optId];
      } else {
        const arr = this.sel[g.id] || [];
        const idx = arr.indexOf(optId);
        if (idx >= 0) arr.splice(idx, 1);
        else arr.push(optId);
        this.sel[g.id] = arr;
      }
    },

    isChecked(g, optId) {
      return (this.sel[g.id] || []).includes(optId);
    },

    selectedOptions() {
      if (!this.activeMenu) return [];
      const result = [];
      this.activeMenu.groups.forEach(g => {
        (this.sel[g.id] || []).forEach(id => {
          const o = g.options.find(x => x.id === id);
          if (o) result.push(o);
        });
      });
      return result;
    },

    modalUnitPrice() {
      return this.basePrice() + this.selectedOptions().reduce((sum, o) => sum + Number(o.price || 0), 0);
    },

    canAdd() {
      if (!this.activeMenu) return false;
      return this.activeMenu.groups.every(g => !g.required || (this.sel[g.id] || []).length > 0);
    },

    addToCart() {
      if (!this.canAdd()) return;

      const m = this.activeMenu;
      const options = this.selectedOptions();
      const allIds = options.map(o => o.id).sort((a, b) => a - b);
      const labels = options.map(o => o.name);
      const key = 'm' + m.id + '-' + allIds.join('.');
      const unitPrice = this.modalUnitPrice();
      const name = m.name;

      const existing = this.lines.find(l => l.key === key);
      if (existing) {
        existing.qty += this.qty;
      } else {
        this.lines.push({
          key,
          menuId: m.id,
          name,
          unitPrice,
          qty: this.qty,
          options: allIds,
          optionLabels: labels
        });
      }

      this.addonOpen = false;
    },

    changeLineQty(key, delta) {
      const line = this.lines.find(l => l.key === key);
      if (!line) return;
      line.qty += delta;
      if (line.qty <= 0) this.removeLine(key);
    },

    removeLine(key) {
      this.lines = this.lines.filter(l => l.key !== key);
    },

    count() {
      return this.lines.reduce((a, l) => a + l.qty, 0);
    },

    total() {
      return this.lines.reduce((a, l) => a + l.qty * l.unitPrice, 0);
    }
  };
}
</script>
@endsection
