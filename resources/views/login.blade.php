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
  <div id="toko-ok" class="hidden items-center justify-between gap-2 rounded border border-green-200 bg-green-50 text-green-800 text-sm p-2">
    <span class="min-w-0 truncate">✓ <b id="toko-name"></b> · <span id="toko-code" class="font-mono"></span></span>
    <button type="button" id="toko-change" class="underline text-xs shrink-0">Ganti</button>
  </div>
  <div id="toko-edit">
    <input id="kode_toko" name="kode_toko" type="text" maxlength="6" autocomplete="off" autocapitalize="characters" spellcheck="false"
           oninput="this.value=this.value.toUpperCase().replace(/[^A-Z0-9]/g,'')"
           value="{{ old('kode_toko') }}" placeholder="Kode toko (mis. GTT)" class="w-full border rounded p-2 font-mono tracking-widest" required>
    <p id="toko-msg" class="text-xs mt-1 text-gray-500">Masukkan kode toko dulu untuk bisa masuk.</p>
  </div>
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

{{-- Muncul hanya jika browser menyatakan aplikasi bisa dipasang (Android/Chrome/Edge); disembunyikan setelah terpasang. --}}
<div class="max-w-sm mx-auto mt-3">
  <button type="button" data-install-btn style="display:none" class="w-full bg-slate-200 text-slate-800 rounded p-2 text-sm font-semibold">Pasang aplikasi di perangkat ini</button>
</div>

<script>
(function () {
  const kode = document.getElementById('kode_toko'), msg = document.getElementById('toko-msg');
  const okBox = document.getElementById('toko-ok'), editBox = document.getElementById('toko-edit'), btn = document.getElementById('btn-masuk');
  const tokoUrl = @json(route('login.toko', [], false)), LS = 'gtt_store_code';
  const token = () => document.querySelector('input[name=_token]').value;
  let tctl = null;
  const store = (v) => { try { v === null ? localStorage.removeItem(LS) : localStorage.setItem(LS, v); } catch (e) {} };
  const saved = () => { try { return localStorage.getItem(LS) || ''; } catch (e) { return ''; } };
  function setOk(ok, name) {
    btn.disabled = !ok;
    okBox.classList.toggle('hidden', !ok); okBox.classList.toggle('flex', ok);
    editBox.classList.toggle('hidden', ok);
    if (ok) { document.getElementById('toko-name').textContent = name; document.getElementById('toko-code').textContent = kode.value; }
  }
  async function cekToko(auto) {
    const v = kode.value.trim();
    btn.disabled = true;
    if (v.length < 2) { msg.textContent = 'Masukkan kode toko dulu untuk bisa masuk.'; msg.className = 'text-xs mt-1 text-gray-500'; return; }
    if (tctl) tctl.abort(); tctl = new AbortController();
    msg.textContent = 'Memeriksa...'; msg.className = 'text-xs mt-1 text-gray-500';
    try {
      const r = await fetch(tokoUrl, { method: 'POST', signal: tctl.signal,
        headers: { 'Accept': 'application/json', 'Content-Type': 'application/x-www-form-urlencoded', 'X-CSRF-TOKEN': token() },
        body: new URLSearchParams({ kode: v }) });
      if (!r.ok) throw new Error('http');
      const d = await r.json();
      if (d.valid) { store(v); setOk(true, d.name); setTimeout(() => document.getElementById('nik').focus(), 50); }
      else { if (auto) store(null); msg.textContent = 'Kode toko tidak dikenal.'; msg.className = 'text-xs mt-1 text-red-600'; }
    } catch (e) {
      if (e && e.name === 'AbortError') return;
      msg.textContent = 'Tidak bisa memeriksa kode toko. Cek koneksi.'; msg.className = 'text-xs mt-1 text-red-600';
    }
  }
  kode.addEventListener('input', () => { btn.disabled = true; if (kode.value.length >= 2) { clearTimeout(kode._t); kode._t = setTimeout(() => cekToko(false), 400); } else cekToko(false); });
  document.getElementById('toko-change').addEventListener('click', () => { setOk(false); kode.value = ''; store(null); kode.focus(); msg.textContent = 'Masukkan kode toko dulu untuk bisa masuk.'; });
  if (!kode.value && saved()) kode.value = saved();
  if (kode.value) cekToko(true);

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
