@extends('layouts.app')
@section('title', 'Kalkulator')
@section('content')
<div class="max-w-xs mx-auto" x-data="{
    display: '0',
    press(v) { if (this.display === '0' || this.display === 'Error') this.display = ''; this.display += v; },
    clear() { this.display = '0'; },
    del() { this.display = this.display.slice(0, -1) || '0'; },
    calc() {
      try {
        const safe = this.display.replace(/[^-()\d/*+.]/g, '');
        this.display = String(Function('return (' + safe + ')')());
      } catch(e) { this.display = 'Error'; }
    }
  }">
  <div class="bg-slate-900 text-white rounded-xl p-4 mb-3 text-right text-3xl font-mono break-all min-h-[3rem]" x-text="display"></div>
  <div class="grid grid-cols-4 gap-2">
    <button @click="clear()" class="col-span-2 bg-red-100 text-red-700 rounded-lg py-3 font-semibold">C</button>
    <button @click="del()" class="bg-gray-200 rounded-lg py-3 font-semibold">⌫</button>
    <button @click="press('/')" class="bg-amber-100 text-amber-700 rounded-lg py-3 font-semibold">÷</button>

    <button @click="press('7')" class="bg-white shadow rounded-lg py-3">7</button>
    <button @click="press('8')" class="bg-white shadow rounded-lg py-3">8</button>
    <button @click="press('9')" class="bg-white shadow rounded-lg py-3">9</button>
    <button @click="press('*')" class="bg-amber-100 text-amber-700 rounded-lg py-3 font-semibold">×</button>

    <button @click="press('4')" class="bg-white shadow rounded-lg py-3">4</button>
    <button @click="press('5')" class="bg-white shadow rounded-lg py-3">5</button>
    <button @click="press('6')" class="bg-white shadow rounded-lg py-3">6</button>
    <button @click="press('-')" class="bg-amber-100 text-amber-700 rounded-lg py-3 font-semibold">−</button>

    <button @click="press('1')" class="bg-white shadow rounded-lg py-3">1</button>
    <button @click="press('2')" class="bg-white shadow rounded-lg py-3">2</button>
    <button @click="press('3')" class="bg-white shadow rounded-lg py-3">3</button>
    <button @click="press('+')" class="bg-amber-100 text-amber-700 rounded-lg py-3 font-semibold">+</button>

    <button @click="press('0')" class="col-span-2 bg-white shadow rounded-lg py-3">0</button>
    <button @click="press('.')" class="bg-white shadow rounded-lg py-3">.</button>
    <button @click="calc()" class="bg-green-600 text-white rounded-lg py-3 font-semibold">=</button>
  </div>
</div>
@endsection
