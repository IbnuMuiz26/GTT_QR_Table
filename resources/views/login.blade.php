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
  <input id="nik" name="nik" type="text" inputmode="numeric" pattern="[0-9]{8}" maxlength="8" autocomplete="username"
         oninput="this.value=this.value.replace(/\D/g,'')"
         value="{{ old('nik') }}" placeholder="NIK (8 digit)" class="w-full border rounded p-2" required>
  <input id="nama" type="text" readonly tabindex="-1" placeholder="Nama (Grade)"
         class="w-full border rounded p-2 bg-gray-50 text-gray-800">
  <input name="password" type="password" inputmode="numeric" maxlength="6" autocomplete="current-password"
         oninput="this.value=this.value.replace(/\D/g,'')"
         placeholder="Password (6 digit angka)" class="w-full border rounded p-2" required>
  <label class="text-sm flex gap-2"><input type="checkbox" name="remember"> Ingat saya</label>
  <button class="w-full text-white rounded p-2" style="background:var(--brand-primary)">Masuk</button>
</form>

{{-- Muncul hanya jika browser menyatakan aplikasi bisa dipasang (Android/Chrome/Edge); disembunyikan setelah terpasang. --}}
<div class="max-w-sm mx-auto mt-3">
  <button type="button" data-install-btn style="display:none" class="w-full bg-slate-200 text-slate-800 rounded p-2 text-sm font-semibold">Pasang aplikasi di perangkat ini</button>
</div>

<script>
(function () {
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
