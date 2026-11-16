{{-- Popup Tutup Hari (EOD). Dibuka dari menu EOD lewat event "open-eod". --}}
<div class="no-print" x-data="eodFlow({ checkUrl: @js(route('staff.eod.check')), closeUrl: @js(route('staff.eod.close')), logoutUrl: @js(route('logout')), csrf: @js(csrf_token()), today: @js(now()->format('Y-m-d')),
       needPassword: @js((int) auth()->user()->grade < 4),
       logoutAfter: @js(\App\Http\Middleware\ShiftOpenMiddleware::noShift(auth()->user())) })"
     @open-eod.window="date = today; password = ''; open = true">

  {{-- Tutup Hari --}}
  <div x-show="open" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4" @keydown.escape.window="stage==='' && (open=false)">
    <div class="bg-white rounded-xl shadow-xl w-full max-w-sm p-5 relative text-gray-800">
      <button type="button" @click="open=false" class="absolute top-3 right-3 text-gray-400 text-2xl leading-none" aria-label="Tutup">&times;</button>
      <h2 class="font-bold text-lg mb-4">Tutup Hari</h2>
      <label class="text-xs text-gray-500 block mb-1">Tanggal</label>
      <input type="date" x-model="date" :max="today" class="w-full border rounded-lg p-2.5 mb-4">
      <template x-if="needPassword">
        <div class="mb-4">
          <label class="text-xs text-gray-500 block mb-1">Password Anda</label>
          <input type="password" inputmode="numeric" maxlength="6" autocomplete="off" x-model="password" @input="password = password.replace(/\D/g,'')" placeholder="6 digit" class="w-full border rounded-lg p-2.5">
        </div>
      </template>
      <button type="button" @click="stage='ask'" :disabled="!date || date > today || (needPassword && password.length < 1)"
        class="w-full rounded-lg px-4 py-3 font-semibold text-white bg-red-700 disabled:bg-gray-300 disabled:text-gray-500">Proses</button>
    </div>
  </div>

  {{-- Tanya dulu --}}
  <div x-show="stage==='ask'" x-cloak class="fixed inset-0 z-[60] flex items-center justify-center bg-black/40 p-4">
    <div class="bg-white rounded-xl shadow-xl w-full max-w-xs p-5 text-center">
      <p class="font-bold text-lg mb-4">Proses EOD?</p>
      <div class="grid grid-cols-2 gap-2">
        <button type="button" @click="stage=''" class="border rounded-lg py-2.5 font-semibold">Tidak</button>
        <button type="button" @click="start()" class="bg-red-700 text-white rounded-lg py-2.5 font-semibold">Ya</button>
      </div>
    </div>
  </div>

  {{-- Proses --}}
  <div x-show="stage==='run'" x-cloak class="fixed inset-0 z-[60] flex items-center justify-center bg-black/40 p-4">
    <div class="bg-white rounded-xl shadow-xl w-full max-w-sm p-5">
      <h3 class="font-bold text-lg mb-4">Menutup hari <span x-text="dateLabel()"></span></h3>
      <ul class="space-y-4">
        <template x-for="(s, i) in steps" :key="i">
          <li class="flex gap-3">
            <span class="mt-0.5 w-5 h-5 shrink-0 flex items-center justify-center">
              <svg x-show="s.state==='run'" class="animate-spin w-5 h-5 text-slate-700" viewBox="0 0 24 24" fill="none"><circle cx="12" cy="12" r="9" stroke="currentColor" stroke-opacity=".25" stroke-width="3"/><path d="M21 12a9 9 0 0 0-9-9" stroke="currentColor" stroke-width="3" stroke-linecap="round"/></svg>
              <span x-show="s.state==='ok'" class="text-green-600 font-bold">✓</span>
              <span x-show="s.state==='fail'" class="text-red-600 font-bold">✕</span>
              <span x-show="s.state==='wait'" class="w-3 h-3 rounded-full border-2 border-gray-300"></span>
            </span>
            <div class="min-w-0">
              <div class="font-semibold text-sm" :class="s.state==='wait' ? 'text-gray-400' : ''" x-text="s.title"></div>
              <div class="text-xs mt-0.5" :class="s.state==='fail' ? 'text-red-600' : 'text-gray-500'" x-text="s.state==='fail' && s.error ? s.error : s.desc"></div>
            </div>
          </li>
        </template>
      </ul>
      <div x-show="done" class="mt-5 text-center font-semibold text-green-700">Selesai</div>
      <button x-show="failed" type="button" @click="stage=''" class="mt-5 w-full bg-slate-800 text-white rounded-lg py-2.5 font-semibold">Tutup</button>
    </div>
  </div>

  {{-- Konfirmasi --}}
  <div x-show="stage==='confirm'" x-cloak class="fixed inset-0 z-[60] flex items-center justify-center bg-black/40 p-4">
    <div class="bg-white rounded-xl shadow-xl w-full max-w-sm p-5">
      <p class="text-sm text-gray-800 mb-4" x-text="confirmText"></p>
      <textarea x-model="notes" rows="2" maxlength="1000" placeholder="Catatan (opsional)" class="w-full border rounded-lg p-2 text-sm mb-4"></textarea>
      <div class="grid grid-cols-2 gap-2">
        <button type="button" @click="stage=''" class="border rounded-lg py-2.5 font-semibold">Tidak</button>
        <button type="button" @click="commit()" class="bg-red-700 text-white rounded-lg py-2.5 font-semibold">Ya</button>
      </div>
    </div>
  </div>
</div>

@once
<script>
function eodFlow(cfg) {
  const wait = (ms) => new Promise((r) => setTimeout(r, ms));
  return {
    open: false, stage: '', date: cfg.today, today: cfg.today, notes: '', password: '', needPassword: cfg.needPassword, confirmText: '', done: false, failed: false, steps: [],
    dateLabel() { const p = this.date.split('-'); return p[2] + '/' + p[1] + '/' + p[0]; },
    reset() {
      this.done = false; this.failed = false;
      this.steps = [
        { title: 'Shift', desc: 'Memastikan semua kasir sudah clerek', state: 'wait' },
        { title: 'Pesanan', desc: 'Memeriksa pesanan belum bayar dan belum selesai', state: 'wait' },
        { title: 'Tutup hari', desc: 'Mencatat penutupan hari', state: 'wait' },
      ];
    },
    fail(i, msg) { this.steps[i].state = 'fail'; this.steps[i].error = msg; this.failed = true; },
    async start() {
      this.reset(); this.stage = 'run'; this.steps[0].state = 'run';
      let info;
      try {
        const res = await fetch(cfg.checkUrl, {
          method: 'POST',
          headers: { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': cfg.csrf },
          body: JSON.stringify({ date: this.date, password: this.password }),
        });
        const j = await res.json().catch(() => ({}));
        if (!res.ok) throw new Error(j.message || 'Gagal memeriksa. Coba lagi.');
        info = j;
      } catch (e) { return this.fail(0, e.message); }
      await wait(700);
      if (info.closed) return this.fail(0, 'Tanggal ini sudah di-EOD.');
      if (info.hard.length) return this.fail(0, info.hard.join(' '));
      this.steps[0].state = 'ok'; this.steps[1].state = 'run';
      await wait(700);
      this.steps[1].state = 'ok';
      const msgs = [];
      if (info.unpaid) msgs.push('Ada ' + info.unpaid + ' pesanan belum dibayar. Pesanan ini akan dibatalkan dan dihapus.');
      if (info.notDone) msgs.push('Ada ' + info.notDone + ' pesanan lunas yang belum ditandai selesai.');
      if (msgs.length) {
        this.confirmText = msgs.join(' ') + ' Proses?';
        this.stage = 'confirm';
      } else { await this.commit(); }
    },
    async commit() {
      this.stage = 'run'; this.steps[2].state = 'run';
      try {
        const res = await fetch(cfg.closeUrl, {
          method: 'POST',
          headers: { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': cfg.csrf },
          body: JSON.stringify({ date: this.date, notes: this.notes, password: this.password }),
        });
        const j = await res.json().catch(() => ({}));
        if (!res.ok || !j.ok) return this.fail(2, j.message || 'Gagal menutup hari.');
      } catch (e) { return this.fail(2, 'Koneksi bermasalah. Coba lagi.'); }
      await wait(500);
      this.steps[2].state = 'ok'; this.done = true;
      this.password = '';
      await wait(900);
      if (cfg.logoutAfter) {
        // Kasir yang sudah clerek: selesai EOD -> keluar otomatis
        const f = document.createElement('form');
        f.method = 'POST'; f.action = cfg.logoutUrl;
        f.innerHTML = '<input type="hidden" name="_token" value="' + cfg.csrf + '">';
        document.body.appendChild(f); f.submit();
        return;
      }
      location.reload();
    },
  };
}
</script>
@endonce
