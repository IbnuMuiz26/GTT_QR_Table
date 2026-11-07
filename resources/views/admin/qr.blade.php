@extends('layouts.app')
@section('title', 'Cetak QR')
@section('head')
<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
<style>
  .qr-box{width:100%;aspect-ratio:1/1;max-width:260px;margin:0 auto}
  .qr-box img{width:100%;height:auto;display:block}
</style>
@endsection
@section('content')
<div x-data="{
      ids: @js($tables->pluck('id')->values()),
      sel: [],
      get all(){ return this.sel.length === this.ids.length },
      toggle(id){ this.sel = this.sel.includes(id) ? this.sel.filter(x => x !== id) : [...this.sel, id] },
      toggleAll(){ this.sel = this.all ? [] : [...this.ids] },
      go(list){ if(!list.length) return; window.open('{{ route('admin.qr.print') }}?ids=' + list.join(','), '_blank') }
    }">

  <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
    <h1 class="text-xl font-bold">QR Meja</h1>
    <div class="flex flex-wrap gap-2 text-sm">
      <button type="button" @click="toggleAll()" class="border border-slate-300 bg-white px-3 py-1.5 rounded"
              x-text="all ? 'Batal pilih' : 'Pilih semua'"></button>
      <button type="button" @click="go(sel)" :disabled="!sel.length"
              class="bg-orange-600 text-white px-3 py-1.5 rounded disabled:opacity-40 disabled:cursor-not-allowed"
              x-text="'Print pilihan (' + sel.length + ')'"></button>
      <button type="button" @click="go(ids)" class="bg-slate-800 text-white px-3 py-1.5 rounded">Print semua</button>
    </div>
  </div>

  <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-3">
  @foreach($tables as $t)
    <div @click="toggle({{ $t->id }})"
         :class="sel.includes({{ $t->id }}) ? 'ring-2 ring-orange-500' : ''"
         class="relative min-w-0 bg-white rounded-lg p-3 text-center shadow cursor-pointer select-none">
      <input type="checkbox" :checked="sel.includes({{ $t->id }})" @click.stop="toggle({{ $t->id }})"
             class="absolute top-2 left-2 w-5 h-5 accent-orange-600">
      <div class="qr-box" data-url="{{ route('order.menu', $t->token) }}"></div>
      <div class="font-bold mt-2 text-lg truncate">{{ $t->name }}</div>
      <div class="text-xs text-gray-500">Scan untuk pesan</div>
    </div>
  @endforeach
  </div>
</div>
<script>
  
  // Render QR -> <img> data-URL buatan sendiri (tanpa mekanisme img internal qrcodejs)
  function renderQR(box){
    if (typeof QRCode === 'undefined') { box.textContent = 'QR gagal dimuat, cek koneksi lalu refresh'; box.style.fontSize = '12px'; return; }
    try {
      var tmp = document.createElement('div');
      new QRCode(tmp, {text: box.dataset.url, width: 512, height: 512, correctLevel: QRCode.CorrectLevel.M});
      var cv = tmp.querySelector('canvas');
      var img = new Image();
      img.src = cv.toDataURL('image/png');
      img.alt = 'QR';
      img.style.cssText = 'width:100%;height:auto;display:block';
      box.innerHTML = '';
      box.appendChild(img);
    } catch (e) { box.textContent = 'QR error: ' + e.message; box.style.fontSize = '12px'; }
  }
  document.querySelectorAll('.qr-box').forEach(renderQR);
</script>
@endsection
