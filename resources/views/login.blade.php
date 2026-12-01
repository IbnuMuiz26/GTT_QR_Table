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
  <input name="password" type="password" inputmode="numeric" maxlength="6" autocomplete="current-password"
         oninput="this.value=this.value.replace(/\D/g,'')"
         placeholder="Password (6 digit angka)" class="w-full border rounded p-2" required>
  <label class="text-sm flex gap-2"><input type="checkbox" name="remember"> Ingat saya</label>
  <button class="w-full text-white rounded p-2" style="background:var(--brand-primary)">Masuk</button>
</form>

@endsection
