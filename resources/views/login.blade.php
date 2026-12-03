@extends('layouts.app')
@section('title', 'Login')
@section('content')
<form method="POST" class="bg-white p-6 rounded-xl shadow max-w-sm mx-auto mt-24 space-y-3">
  @csrf
  @php
    $resto = trim(\App\Models\Setting::get('restaurant_name', 'Gerobak TITIKTEMU'));
    $restoParts = preg_split('/\s+/', $resto, 2);
  @endphp
  <div class="flex items-center justify-between gap-3 pb-3 border-b">
    <h1 class="font-extrabold text-2xl tracking-wide">LOGIN</h1>
    <div class="font-bold text-sm leading-tight text-right text-gray-700">
      <div>{{ $restoParts[0] }}</div>
      @if(!empty($restoParts[1]))<div>{{ $restoParts[1] }}</div>@endif
    </div>
  </div>
  <input type="hidden" id="kode_toko" name="kode_toko" value="{{ old('kode_toko') }}">
  <div id="toko-banner" class="hidden rounded border border-yellow-300 bg-yellow-50 text-yellow-800 text-xs p-2">Perangkat ini belum diatur. Minta admin mengatur kode toko lewat tombol &#9881; di pojok kanan atas.</div>
  <div id="toko-line" class="hidden text-xs text-gray-500">Toko <span id="toko-code" class="font-mono font-semibold text-gray-700"></span></div>
  <input id="nik" name="nik" type="text" inputmode="numeric" pattern="[0-9]{8}" maxlength="8" autocomplete="username"
         oninput="this.value=this.value.replace(/\D/g,'')"
         value="{{ old('nik') }}" placeholder="NIK (8 digit)" class="w-full border rounded p-2" required>
  <input id="nama" type="text" readonly tabindex="-1" placeholder="Nama (Grade)"
         class="w-full border rounded p-2 bg-gray-50 text-gray-800">
  <input name="password" type="password" inputmode="numeric" maxlength="6" autocomplete="current-password"
         oninput="this.value=this.value.replace(/\D/g,'')"
         placeholder="Password (6 digit angka)" class="w-full border rounded p-2" required>
  <label class="text-sm flex gap-2"><input type="checkbox" name="remember"> Ingat saya</label>
  <button id="btn-masuk" disabled class="w-full text-white rounded p-2 disabled:opacity-40 disabled:cursor-not-allowed" style="background:var(--brand-primary)">Masuk</button>
</form>

<button type="button" id="toko-gear" aria-label="Pengaturan perangkat" class="fixed top-3 right-3 z-30 w-10 h-10 rounded-full bg-white shadow flex items-center justify-center text-gray-600 text-xl">&#9881;</button>
<div id="toko-modal" class="hidden fixed inset-0 z-50 items-center justify-center bg-black/40 p-4">
  <div class="bg-white rounded-xl shadow-xl w-full max-w-sm p-5 relative">
    <button type="button" id="toko-close" class="absolute top-3 right-3 text-gray-400 text-2xl leading-none" aria-label="Tutup">&times;</button>
    <h2 class="font-bold text-lg mb-1">Pengaturan perangkat</h2>
    <p class="text-xs text-gray-500 mb-3">Khusus admin. Atur kode toko sekali untuk perangkat ini.</p>
    <input id="toko-input" type="text" maxlength="6" autocomplete="off" autocapitalize="characters" spellcheck="false"
           oninput="this.value=this.value.toUpperCase().replace(/[^A-Z0-9]/g,'')"
           placeholder="Kode toko (mis. GTT)" class="w-full border rounded p-2 font-mono tracking-widest">
    <p id="toko-msg" class="text-xs mt-1 text-gray-500 min-h-[1rem]"></p>
    <div class="grid grid-cols-2 gap-2 mt-4">
      <button type="button" id="toko-reset" class="border rounded-lg py-2.5 font-semibold text-sm">Hapus</button>
      <button type="button" id="toko-save" disabled class="bg-slate-800 text-white rounded-lg py-2.5 font-semibold text-sm disabled:opacity-40 disabled:cursor-not-allowed">Simpan</button>
    </div>
  </div>
</div>

{{-- Muncul hanya jika browser menyatakan aplikasi bisa dipasang (Android/Chrome/Edge); disembunyikan setelah terpasang. --}}
<div class="max-w-sm mx-auto mt-3">
  <button type="button" data-install-btn style="display:none" class="w-full bg-slate-200 text-slate-800 rounded p-2 text-sm font-semibold">Pasang aplikasi di perangkat ini</button>
</div>

<script>
(function () {
  const kode = document.getElementById('kode_toko'), btn = document.getElementById('btn-masuk');
  const banner = document.getElementById('toko-banner'), line = document.getElementById('toko-line');
  const modal = document.getElementById('toko-modal'), inp = document.getElementById('toko-input'), msg = document.getElementById('toko-msg'), save = document.getElementById('toko-save');
  const tokoUrl = @json(route('login.toko', [], false)), LS = 'gtt_store_code';
  const token = () => document.querySelector('input[name=_token]').value;
  const store = (v) => { try { v ? localStorage.setItem(LS, v) : localStorage.removeItem(LS); } catch (e) {} };
  const saved = () => { try { return localStorage.getItem(LS) || ''; } catch (e) { return ''; } };
  let tctl = null;
  function apply(code) {
    kode.value = code || '';
    btn.disabled = !code;
    banner.classList.toggle('hidden', !!code);
    line.classList.toggle('hidden', !code);
    document.getElementById('toko-code').textContent = code || '';
  }
  function say(t, cls) { msg.textContent = t; msg.className = 'text-xs mt-1 min-h-[1rem] ' + (cls || 'text-gray-500'); }
  async function cek(v) {
    if (tctl) tctl.abort(); tctl = new AbortController();
    const r = await fetch(tokoUrl, { method: 'POST', signal: tctl.signal,
      headers: { 'Accept': 'application/json', 'Content-Type': 'application/x-www-form-urlencoded', 'X-CSRF-TOKEN': token() },
      body: new URLSearchParams({ kode: v }) });
    if (!r.ok) throw new Error('http');
    return r.json();
  }
  function openModal() { inp.value = kode.value; save.disabled = true; say(kode.value ? 'Kode saat ini: ' + kode.value : 'Masukkan kode toko.'); modal.classList.remove('hidden'); modal.classList.add('flex'); setTimeout(() => inp.focus(), 50); }
  function closeModal() { modal.classList.add('hidden'); modal.classList.remove('flex'); }
  document.getElementById('toko-gear').addEventListener('click', openModal);
  document.getElementById('toko-close').addEventListener('click', closeModal);
  modal.addEventListener('click', (e) => { if (e.target === modal) closeModal(); });
  document.addEventListener('keydown', (e) => { if (e.key === 'Escape') closeModal(); });
  inp.addEventListener('input', () => {
    save.disabled = true; clearTimeout(inp._t);
    if (inp.value.length < 2) { say('Masukkan kode toko.'); return; }
    say('Memeriksa...');
    inp._t = setTimeout(async () => {
      try { const d = await cek(inp.value); if (d.valid) { say('✓ ' + d.name, 'text-green-700'); save.disabled = false; } else say('Kode toko tidak dikenal.', 'text-red-600'); }
      catch (e) { if (!(e && e.name === 'AbortError')) say('Tidak bisa memeriksa. Cek koneksi.', 'text-red-600'); }
    }, 400);
  });
  save.addEventListener('click', () => { store(inp.value); apply(inp.value); closeModal(); setTimeout(() => document.getElementById('nik').focus(), 50); });
  document.getElementById('toko-reset').addEventListener('click', () => { store(''); apply(''); inp.value = ''; save.disabled = true; say('Kode toko dihapus dari perangkat ini.'); });
  // Muat kode tersimpan dan pastikan masih berlaku; kalau tidak, perangkat dianggap belum diatur.
  const start = kode.value || saved();
  apply(start);
  if (start) cek(start).then((d) => { if (!d.valid) { store(''); apply(''); } }).catch(() => {});

  const nik = document.getElementById('nik');
  const nama = document.getElementById('nama');
  const url = @json(route('login.lookup', [], false));
  let last = '', ctl = null;

  function reset() { nama.value = ''; nama.classList.remove('text-red-600'); }

  async function lookup() {
    const v = nik.value.trim();
    if (v.length !== 8) { last = ''; reset(); return; }
    if (v === last) return;
    last = v;
    if (ctl) ctl.abort();
    ctl = new AbortController();
    nama.classList.remove('text-red-600');
    nama.value = 'Mencari...';
    try {
      const r = await fetch(url, {
        method: 'POST',
        headers: { 'Accept': 'application/json', 'Content-Type': 'application/x-www-form-urlencoded', 'X-CSRF-TOKEN': document.querySelector('input[name=_token]').value },
        body: new URLSearchParams({ nik: v }),
        signal: ctl.signal,
      });
      if (!r.ok) throw new Error('http');
      const d = await r.json();
      if (d.found) { nama.value = d.name + ' (Grade ' + d.grade + ')'; }
      else { nama.value = 'NIK tidak terdaftar'; nama.classList.add('text-red-600'); }
    } catch (e) {
      if (e && e.name === 'AbortError') return;
      last = ''; reset();
    }
  }

  nik.addEventListener('input', () => { if (nik.value.length === 8) lookup(); else { last = ''; reset(); } });
  nik.addEventListener('blur', lookup);
  nik.addEventListener('change', lookup);
  if (nik.value.length === 8) lookup();
})();
</script>
@endsection
