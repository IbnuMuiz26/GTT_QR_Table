@extends('layouts.app')
@section('title', 'Menu')
@section('content')
<style>
.menu-admin-card {
    border: 1px solid #e5e7eb;
    border-radius: 18px;
    background: #fff;
    overflow: hidden;
}

.menu-admin-header {
    display:flex;
    align-items:center;
    justify-content:space-between;
    gap:12px;
    padding:14px 16px;
}

.menu-admin-info {
    display:flex;
    align-items:center;
    gap:12px;
    min-width:0;
}

.menu-admin-image {
    width:72px;
    height:72px;
    border-radius:14px;
    object-fit:cover;
    background:#f3f4f6;
    flex-shrink:0;
}

.menu-admin-title {
    font-weight:700;
    font-size:16px;
    line-height:1.2;
}

.menu-admin-meta {
    color:#6b7280;
    font-size:13px;
    margin-top:4px;
}

.menu-edit-button {
    width:40px;
    height:40px;
    border-radius:12px;
    border:1px solid #e5e7eb;
    background:#fff;
    display:flex;
    align-items:center;
    justify-content:center;
    flex-shrink:0;
}

.menu-edit-button:active {
    transform:scale(.96);
}

.menu-edit-button svg {
    width:19px;
    height:19px;
}


/* POPUP EDIT MENU - STYLE CLEREK */

.menu-edit-modal {
    position: fixed;
    inset: 0;
    z-index: 100;
    background: rgba(0,0,0,.45);

    display: flex;
    align-items: center;
    justify-content: center;

    padding: 16px;
    box-sizing: border-box;
}

.menu-edit-modal-panel {
    position: relative;
    background: #fff;

    width: 100%;
    max-width: 648px;
    max-height: 92vh;

    overflow-y: auto;
    overflow-x: hidden;

    border-radius: 22px;
    box-shadow: 0 10px 35px rgba(0,0,0,.20);

    box-sizing: border-box;
    -webkit-overflow-scrolling: touch;
}

/* HEADER EDIT MENU */
.menu-edit-header {
    display: flex;
    align-items: center;
    justify-content: space-between;

    padding: 24px 32px 18px;
    border-bottom: 1px solid #e5e7eb;
}

.menu-edit-title {
    margin: 0;
    font-size: 28px;
    line-height: 1.2;
    font-weight: 700;
    color: #1f2937;
}

/* X - SAMA SEPERTI CLEREK */
.menu-edit-close {
    appearance: none;
    -webkit-appearance: none;

    border: none !important;
    background: transparent !important;

    width: 40px;
    height: 40px;

    padding: 0;
    margin: 0;

    display: flex;
    align-items: center;
    justify-content: center;

    color: #9ca3af;
    font-size: 32px;
    font-weight: 300;
    line-height: 1;

    box-shadow: none !important;
    cursor: pointer;
}

.menu-edit-close:active {
    transform: scale(.94);
}

.menu-addon-toggle {
    cursor: pointer;
    user-select: none;
}

.menu-addon-body {
    overflow: hidden;
    transition: max-height .2s ease;
}

.image-valid-label {
    color:#16a34a;
    font-size:12px;
    font-weight:600;
    display:flex;
    align-items:center;
    gap:5px;
    margin-top:5px;
}

@media (max-width: 767px) {
    .menu-edit-modal {
        padding: 16px;
    }

    .menu-edit-modal-panel {
        max-width: none;
        max-height: calc(100vh - 32px);
        border-radius: 22px;
    }

    .menu-edit-header {
        padding: 24px 32px 18px;
    }
}

</style>


<div class="max-w-3xl mx-auto px-2 sm:px-0">

  <h1 class="text-xl font-bold mb-3">Menu</h1>
  @include('partials.katalog_tabs', ['aktif' => 'produk'])

  {{-- =========================
       TAMBAH MENU
  ========================== --}}
  @include('partials.menu_toolbar')

  <div class="bg-white rounded-xl shadow p-4 mb-5" id="form-baru" @if(!$errors->any()) hidden @endif
       x-data="imageUpload()">

    <h2 class="font-semibold mb-4">Tambah Menu Baru</h2>

    <form method="POST"
          action="{{ route('admin.menus.store') }}"
          enctype="multipart/form-data"
          @submit="validateBeforeSubmit($event)">

      @csrf

      <div class="space-y-3">

        <input name="name"
               placeholder="Nama menu"
               class="w-full border rounded-lg p-2.5 text-sm"
               required>

        <div class="grid grid-cols-2 gap-2">

          <select name="category"
                  aria-label="Kategori"
                  class="w-full border rounded-lg p-2.5 text-sm bg-white"
                  required>
            <option value="">Pilih kategori</option>
            @foreach($sections as $s)<option value="{{ $s }}">{{ $s }}</option>@endforeach
            <option value="Lainnya">Lainnya</option>
          </select>

          <input name="price"
                 type="number"
                 placeholder="Harga"
                 class="w-full border rounded-lg p-2.5 text-sm"
                 required>

        </div>

        <input name="promo_price"
               type="number"
               placeholder="Harga Promo (opsional)"
               class="w-full border rounded-lg p-2.5 text-sm">

        <textarea name="description"
                  placeholder="Deskripsi menu (opsional)"
                  class="w-full border rounded-lg p-2.5 text-sm"
                  rows="3"></textarea>

        <div class="border rounded-lg p-3">

          <input type="file"
                 name="image"
                 accept="image/jpeg,image/png,image/webp"
                 @change="check($event)"
                 class="w-full text-sm">
          <label class="flex items-center gap-2 mt-2 text-sm text-gray-700">
            <input type="hidden" name="hapus_latar_form" value="1">
            <input type="checkbox" name="hapus_latar" value="1" checked class="rounded">
            Hapus latar di Beranda
          </label>
        <div data-image-valid-indicator
             class="hidden mt-1 text-xs text-green-600 font-medium items-center gap-1">
          <span class="inline-flex items-center justify-center w-5 h-5 rounded-full bg-green-500 text-white">✓</span>
          <span>Gambar valid</span>
        </div>

          <template x-if="preview">
            <img :src="preview"
                 class="mt-2 w-24 h-24 rounded-lg object-cover border">
          </template>

          <p class="text-xs text-gray-500 mt-1">
            JPG, JPEG, PNG, WEBP • maksimal 5 MB
          </p>

          @foreach([2, 3] as $n)
            <label class="block text-xs text-gray-600 mt-2">Foto {{ $n }} (opsional)
              <input type="file" name="image_{{ $n }}" accept="image/jpeg,image/png,image/webp" class="w-full text-sm mt-1">
            </label>
          @endforeach

        </div>

        <div class="flex items-center justify-between gap-3">

          <label class="text-sm flex items-center gap-2">
            <input type="checkbox"
                   name="is_available"
                   value="1"
                   checked>
            Tersedia
          </label>

          <button type="submit"
                  class="bg-slate-800 text-white rounded-lg px-5 py-2.5 text-sm font-semibold">
            Simpan Menu
          </button>

        </div>

      </div>

    </form>
  </div>


  {{-- =========================
       DAFTAR MENU
  ========================== --}}
  <div class="space-y-4">

  @foreach($menus as $m)

    <div class="bg-white rounded-xl shadow p-4"
         data-produk="{{ mb_strtolower($m->name) }}"
         data-section="{{ \App\Support\Katalog::sectionOf($m, $sections) }}"
         x-data="menuEditor(@js($m->addonGroups->map(function($g) {
            return [
                'id' => $g->id,
                'name' => $g->name,
                'type' => $g->type,
                'is_required' => (bool)$g->is_required,
                'options' => $g->options->map(function($o) {
                    return [
                        'id' => $o->id,
                        'name' => $o->name,
                        'price' => (int)$o->price,
                        'is_default' => (bool)$o->is_default
                    ];
                })->values()->all()
            ];
        })->values()->all()))">

      <div class="menu-admin-header">
        <div class="menu-admin-info">
          <img src="{{ $m->image_url ?: asset('images/no-image.svg') }}"
               class="menu-admin-image"
               alt="{{ $m->name }}">

          <div class="min-w-0">
            <div class="menu-admin-title truncate">{{ $m->name }}</div>
            <div class="menu-admin-meta">
              Rp {{ number_format($m->promo_price ?: $m->price, 0, ',', '.') }}
            </div>
          </div>
        </div>

        <button type="button"
                class="menu-edit-button"
                @click="editOpen=true"
                aria-label="Edit menu">
          <svg xmlns="http://www.w3.org/2000/svg"
               fill="none"
               viewBox="0 0 24 24"
               stroke="currentColor"
               stroke-width="2">
            <path stroke-linecap="round"
                  stroke-linejoin="round"
                  d="M16.862 3.487a2.25 2.25 0 013.182 3.182L7.5 19.213 3 21l1.787-4.5L16.862 3.487z"/>
            <path stroke-linecap="round"
                  stroke-linejoin="round"
                  d="M15 5l4 4"/>
          </svg>
        </button>
      </div>

      {{-- Pindah kategori: langsung tersimpan saat dipilih --}}
      @php $kini = \App\Support\Katalog::sectionOf($m, $sections); @endphp
      <form method="POST" action="{{ route('admin.menus.section', $m) }}" class="flex items-center gap-2 px-4 pb-1">
        @csrf
        <label for="sec-{{ $m->id }}" class="text-xs text-gray-500">Kategori</label>
        <select id="sec-{{ $m->id }}" name="section" onchange="this.form.submit()" class="flex-1 min-w-0 border rounded-lg p-2 text-sm bg-white">
          @if($kini === 'Lainnya')<option value="" selected disabled>Pilih kategori</option>@endif
          @foreach($sections as $s)<option value="{{ $s }}" @selected($kini === $s)>{{ $s }}</option>@endforeach
        </select>
      </form>

      <template x-teleport="body">
        <div x-show="editOpen"
           x-cloak
           class="menu-edit-modal"
           @keydown.escape.window="editOpen=false">

        <div class="menu-edit-modal-panel"
             @click.outside="editOpen=false">

          <div class="menu-edit-header">
            <div class="menu-edit-title">Edit Menu</div>

            <button type="button"
                    class="menu-edit-close"
                    @click="editOpen=false"
                    aria-label="Tutup">
              <svg xmlns="http://www.w3.org/2000/svg"
                   fill="none"
                   viewBox="0 0 24 24"
                   stroke="currentColor"
                   stroke-width="2">
                <path stroke-linecap="round"
                      stroke-linejoin="round"
                      d="M6 18L18 6M6 6l12 12"/>
              </svg>
            </button>
          </div>


      <form method="POST"
            action="{{ route('admin.menus.update', $m) }}"
            enctype="multipart/form-data"
            @submit="prepareSubmit($event)" class="p-6 box-border">

        @csrf
        @method('PUT')

        {{-- IMAGE --}}
        <div class="flex gap-3">

          <div class="shrink-0">

            <img src="{{ $m->image_url ?: asset('images/no-image.svg') }}"
                 class="w-20 h-20 sm:w-24 sm:h-24 rounded-xl object-cover border">

            <input type="file"
                   name="image"
                   accept="image/jpeg,image/png,image/webp"
                   @change="checkImage($event)"
                   class="mt-2 text-[11px] w-24">
          <label class="flex items-center gap-2 mt-2 text-[11px] text-gray-700">
            <input type="hidden" name="hapus_latar_form" value="1">
            <input type="checkbox" name="hapus_latar" value="1" @checked($m->hapus_latar !== false) class="rounded">
            Hapus latar di Beranda
          </label>
        <div data-image-valid-indicator
             class="hidden mt-1 text-xs text-green-600 font-medium items-center gap-1">
          <span class="inline-flex items-center justify-center w-5 h-5 rounded-full bg-green-500 text-white">✓</span>
          <span>Gambar valid</span>
        </div>

            <template x-if="preview">
              <img :src="preview"
                   class="mt-2 w-20 h-20 sm:w-24 sm:h-24 rounded-xl object-cover border">
            </template>

          </div>

          {{-- MENU DATA --}}
          <div class="flex-1 min-w-0 space-y-2">

            {{-- NAMA --}}
            <input name="name"
                   value="{{ $m->name }}"
                   placeholder="Nama menu"
                   class="w-full border rounded-lg p-2.5 text-sm font-medium"
                   required>

            {{-- JENIS + HARGA --}}
            <div class="grid grid-cols-2 gap-2">

              @php $pilih = \App\Support\Katalog::sectionOf($m, $sections); @endphp
              <select name="category"
                      aria-label="Kategori"
                      class="w-full border rounded-lg p-2.5 text-sm bg-white"
                      required>
                @foreach($sections as $s)<option value="{{ $s }}" @selected($pilih === $s)>{{ $s }}</option>@endforeach
                {{-- Belum punya kategori dari daftar: pertahankan nilai lama sampai dipilih. --}}
                @if($pilih === 'Lainnya')<option value="{{ $m->category ?: 'Lainnya' }}" selected>{{ $m->category ?: 'Lainnya' }} (tanpa kategori)</option>@endif
              </select>

              <input name="price"
                     type="number"
                     value="{{ $m->price }}"
                     placeholder="Harga"
                     class="w-full border rounded-lg p-2.5 text-sm"
                     required>

            </div>

            {{-- PROMO --}}
            <input name="promo_price"
                   type="number"
                   value="{{ $m->promo_price }}"
                   placeholder="Harga Promo"
                   class="w-full border rounded-lg p-2.5 text-sm">

            {{-- DESKRIPSI --}}
            <textarea name="description"
                      placeholder="Deskripsi"
                      class="w-full border rounded-lg p-2.5 text-sm"
                      rows="3">{{ $m->description }}</textarea>

          </div>

        </div>


        {{-- FOTO TAMBAHAN (total maksimal 3) --}}
        <div class="grid grid-cols-2 gap-2 mt-3">
          @foreach([2, 3] as $n)
            @php $url = $m->{'image_url_' . $n}; @endphp
            <div class="border rounded-lg p-2 min-w-0">
              <div class="text-xs text-gray-600 mb-1">Foto {{ $n }}</div>
              @if($url)
                <img src="{{ $url }}" class="w-20 h-20 rounded-lg object-cover border mb-1" alt="Foto {{ $n }}">
                <label class="flex items-center gap-1 text-xs text-red-600 mb-1"><input type="checkbox" name="remove_image_{{ $n }}" value="1"> Hapus foto</label>
              @endif
              <input type="file" name="image_{{ $n }}" accept="image/jpeg,image/png,image/webp" class="w-full text-[11px]">
            </div>
          @endforeach
        </div>

        {{-- STATUS + SAVE --}}
        <div class="flex items-center justify-between gap-3 mt-3">

          <label class="text-sm flex items-center gap-2">
            <input type="checkbox"
                   name="is_available"
                   value="1"
                   @checked($m->is_available)>
            Tersedia
          </label>

          <button type="submit"
                  class="bg-slate-800 text-white text-sm font-semibold px-5 py-2.5 rounded-lg">
            Simpan
          </button>

        </div>


        {{-- =========================
             ADDON COLLAPSE
        ========================== --}}
        <div class="mt-4 border-t pt-3"
             x-data="{ addonExpanded: false }">

          <button type="button"
                  @click="addonExpanded = !addonExpanded"
                  class="w-full flex items-center justify-between py-2 text-left">

            <span class="font-semibold text-sm">
              Tambahan / Add-on
              <span class="text-xs text-gray-400"
                    x-text="'(' + groups.length + ' grup)'"></span>
            </span>

            <span class="text-gray-500 text-lg"
                  x-text="addonExpanded ? '⌃' : '⌄'"></span>

          </button>

          <div x-show="addonExpanded"
               x-collapse
               class="pt-2">

            <div class="flex justify-end mb-3">

              <button type="button"
                      @click="addGroup()"
                      class="bg-slate-800 text-white text-xs px-3 py-2 rounded-lg">
                + Tambah Grup
              </button>

            </div>


            <template x-for="(group, gi) in groups" :key="group.uid">

              <div class="bg-gray-50 rounded-xl p-3 mb-3 border">

                {{-- GROUP HEADER --}}
                <div class="flex items-center justify-between gap-2 mb-3">

                  <div class="flex-1 min-w-0">

                    <input type="text"
                           x-model="group.name"
                           placeholder="Nama grup"
                           class="w-full border rounded-lg p-2 text-sm font-medium"
                           maxlength="60">

                  </div>

                  <button type="button"
                          @click="removeGroup(gi)"
                          class="text-red-600 text-xs px-2 shrink-0">
                    Hapus
                  </button>

                </div>


                {{-- GROUP TYPE --}}
                <div class="grid grid-cols-2 gap-2 mb-3">

                  <select x-model="group.type"
                          class="border rounded-lg p-2 text-sm">
                    <option value="single">Pilih 1</option>
                    <option value="multiple">Bisa lebih dari 1</option>
                  </select>

                  <label class="flex items-center gap-2 text-sm border rounded-lg px-2">
                    <input type="checkbox"
                           x-model="group.is_required">
                    Wajib
                  </label>

                </div>


                {{-- OPTIONS --}}
                <div class="space-y-2">

                  <template x-for="(option, oi) in group.options"
                            :key="option.uid">

                    <div class="bg-white border rounded-lg p-2">

                      <div class="grid grid-cols-[1fr_auto] gap-2">

                        <input type="text"
                               x-model="option.name"
                               placeholder="Nama opsi"
                               class="w-full border rounded-lg p-2 text-sm"
                               maxlength="60">

                        <button type="button"
                                @click="removeOption(gi, oi)"
                                class="text-red-600 text-xs px-2">
                          Hapus
                        </button>

                      </div>

                      <div class="grid grid-cols-2 gap-2 mt-2">

                        <input type="number"
                               x-model.number="option.price"
                               min="0"
                               placeholder="Harga"
                               class="w-full border rounded-lg p-2 text-sm">

                        <label class="flex items-center gap-2 text-xs border rounded-lg px-2">
                          <input type="checkbox"
                                 x-model="option.is_default">
                          Default
                        </label>

                      </div>

                    </div>

                  </template>

                </div>


                <button type="button"
                        @click="addOption(gi)"
                        class="mt-3 w-full border border-slate-300 text-slate-700 text-xs font-semibold py-2 rounded-lg">
                  + Tambah Opsi
                </button>

              </div>

            </template>


            <template x-if="groups.length === 0">

              <div class="text-sm text-gray-400 border rounded-xl p-4 text-center">
                Belum ada grup tambahan.
              </div>

            </template>

          </div>

        </div>


        <div x-ref="hiddenInputs"></div>

      </form>

      <form method="POST"
            action="{{ route('admin.menus.destroy', $m) }}"
            data-name="{{ $m->name }}"
            onsubmit="return confirm('Hapus menu ' + this.dataset.name + '? Tidak bisa dibatalkan.')"
            class="px-6 pb-6">
        @csrf
        @method('DELETE')
        <button type="submit"
                class="w-full text-sm font-semibold text-red-600 border border-red-300 rounded-lg py-2.5">
          Hapus Menu
        </button>
      </form>

    </div>

        </div>
</template>
      </div>
@endforeach

  </div>
  <p id="kosong" class="text-center text-sm text-gray-400 py-6" hidden>Belum ada produk di sini.</p>

</div>

@include('partials.menu_toolbar_js')


<script>

function imageUpload() {

    return {

        preview: null,

        check(event) {
              const file = event.target.files[0];
              const indicator = event.target.nextElementSibling;

              if (!file) {
                  if (indicator) indicator.classList.add('hidden');
                  return;
              }

              const allowed = ['image/jpeg', 'image/png', 'image/webp'];
              const max = 5 * 1024 * 1024;

              if (!allowed.includes(file.type)) {
                  alert('Format gambar harus JPG, JPEG, PNG, atau WEBP.');
                  event.target.value = '';
                  this.preview = null;
                  if (indicator) indicator.classList.add('hidden');
                  return;
              }

              if (file.size > max) {
                  alert('Ukuran gambar maksimal 5 MB.');
                  event.target.value = '';
                  this.preview = null;
                  if (indicator) indicator.classList.add('hidden');
                  return;
              }

              this.preview = URL.createObjectURL(file);

              if (indicator) {
                  indicator.classList.remove('hidden');
                  indicator.classList.add('flex');
              }
          },

        validateBeforeSubmit(event) {

            const file = Array.from(event.target.querySelectorAll('input[type=file]'))
                .map(i => i.files[0]).filter(Boolean)
                .find(f => !['image/jpeg', 'image/png', 'image/webp'].includes(f.type) || f.size > 5 * 1024 * 1024);

            if (!file) return;

            const allowed = [
                'image/jpeg',
                'image/png',
                'image/webp'
            ];

            const max = 5 * 1024 * 1024;

            if (!allowed.includes(file.type) || file.size > max) {

                event.preventDefault();

                alert(
                    'Gambar tidak valid. Gunakan JPG/JPEG/PNG/WEBP maksimal 5 MB.'
                );
            }
        }
    }
}


function menuEditor(initialGroups) {

    let uid = 1;

    const normalizeOption = (o) => ({

        uid: 'o' + (uid++),

        id: o.id ?? null,

        name: o.name ?? '',

        price: Number(o.price ?? 0),

        is_default: !!o.is_default

    });


    const normalizeGroup = (g) => ({

        uid: 'g' + (uid++),

        id: g.id ?? null,

        name: g.name ?? '',

        type: g.type ?? 'single',

        is_required: !!g.is_required,

        options: (g.options || []).map(normalizeOption)

    });


    return {
        editOpen: false,

        groups: (initialGroups || []).map(normalizeGroup),

        preview: null,


        addGroup() {

            this.groups.push({

                uid: 'g' + (uid++),

                id: null,

                name: '',

                type: 'single',

                is_required: false,

                options: []

            });

        },


        removeGroup(index) {

            if (confirm('Hapus grup ini saat disimpan?')) {

                this.groups.splice(index, 1);

            }

        },


        addOption(groupIndex) {

            this.groups[groupIndex].options.push({

                uid: 'o' + (uid++),

                id: null,

                name: '',

                price: 0,

                is_default: false

            });

        },


        removeOption(groupIndex, optionIndex) {

            this.groups[groupIndex].options.splice(optionIndex, 1);

        },


        checkImage(event) {
              const file = event.target.files[0];
              const indicator = event.target.nextElementSibling;

              if (!file) {
                  if (indicator) indicator.classList.add('hidden');
                  return;
              }

              const allowed = ['image/jpeg', 'image/png', 'image/webp'];
              const max = 5 * 1024 * 1024;

              if (!allowed.includes(file.type)) {
                  alert('Format gambar harus JPG, JPEG, PNG, atau WEBP.');
                  event.target.value = '';
                  this.preview = null;
                  if (indicator) indicator.classList.add('hidden');
                  return;
              }

              if (file.size > max) {
                  alert('Ukuran gambar maksimal 5 MB.');
                  event.target.value = '';
                  this.preview = null;
                  if (indicator) indicator.classList.add('hidden');
                  return;
              }

              this.preview = URL.createObjectURL(file);

              if (indicator) {
                  indicator.classList.remove('hidden');
                  indicator.classList.add('flex');
              }
          },


        prepareSubmit(event) {

            const form = event.target;

            const file = Array.from(form.querySelectorAll('input[type=file]'))
                .map(i => i.files[0]).filter(Boolean)
                .find(f => !['image/jpeg', 'image/png', 'image/webp'].includes(f.type) || f.size > 5 * 1024 * 1024);

            if (file) {

                const allowed = [
                    'image/jpeg',
                    'image/png',
                    'image/webp'
                ];

                const max = 5 * 1024 * 1024;

                if (
                    !allowed.includes(file.type) ||
                    file.size > max
                ) {

                    event.preventDefault();

                    alert(
                        'Gambar tidak valid. Gunakan JPG/JPEG/PNG/WEBP maksimal 5 MB.'
                    );

                    return;
                }
            }


            form.querySelectorAll(
                '[data-generated-addon]'
            ).forEach(el => el.remove());


            const container =
                form.querySelector('[x-ref="hiddenInputs"]');


            this.groups.forEach((group, gi) => {

                const add = (name, value) => {

                    const input =
                        document.createElement('input');

                    input.type = 'hidden';

                    input.name = name;

                    input.value = value ?? '';

                    input.setAttribute(
                        'data-generated-addon',
                        '1'
                    );

                    container.appendChild(input);
                };


                add(
                    `addon_groups[${gi}][id]`,
                    group.id
                );

                add(
                    `addon_groups[${gi}][name]`,
                    group.name
                );

                add(
                    `addon_groups[${gi}][type]`,
                    group.type
                );

                add(
                    `addon_groups[${gi}][is_required]`,
                    group.is_required ? '1' : '0'
                );


                group.options.forEach((option, oi) => {

                    add(
                        `addon_groups[${gi}][options][${oi}][id]`,
                        option.id
                    );

                    add(
                        `addon_groups[${gi}][options][${oi}][name]`,
                        option.name
                    );

                    add(
                        `addon_groups[${gi}][options][${oi}][price]`,
                        option.price
                    );

                    add(
                        `addon_groups[${gi}][options][${oi}][is_default]`,
                        option.is_default ? '1' : '0'
                    );

                });

            });

        }

    };

}

</script>

@endsection

