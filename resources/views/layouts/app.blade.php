<!doctype html>
<html lang="id"><head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title>@yield('title', 'QR Order')</title>
<link rel="manifest" href="/manifest.json">
<link rel="apple-touch-icon" href="/apple-touch-icon.png">
<script src="https://cdn.tailwindcss.com"></script>
<script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
@php
  $themeMode = \App\Models\Setting::get('theme_mode', 'default');
  $c1 = \App\Models\Setting::get('theme_color1', '#0f172a');
  $c2 = \App\Models\Setting::get('theme_color2', '#0f172a');
  $gradient = \App\Models\Setting::get('theme_gradient', '0') === '1';
  $headerLight = false;
  if ($themeMode === 'orange') { $c1 = '#ea580c'; $c2 = '#c2410c'; $gradient = false; }
  elseif ($themeMode === 'clean') { $c1 = '#ffffff'; $c2 = '#ffffff'; $gradient = false; $headerLight = true; }
  elseif ($themeMode === 'default') { $c1 = '#0f172a'; $c2 = '#0f172a'; $gradient = false; }
  elseif ($themeMode === 'custom') {
    $hex = ltrim($c1, '#');
    if (strlen($hex) === 6) {
      $rr = hexdec(substr($hex,0,2)); $gg = hexdec(substr($hex,2,2)); $bb = hexdec(substr($hex,4,2));
      $lum = (0.299*$rr + 0.587*$gg + 0.114*$bb) / 255;
      $headerLight = $lum > 0.6;
    }
  }
  $headerBg = $gradient ? "linear-gradient(135deg, {$c1}, {$c2})" : $c1;
  $headerTextClass = $headerLight ? 'text-slate-900' : 'text-white';
@endphp
<meta name="theme-color" content="{{ $c1 }}">
<style>
  [x-cloak]{display:none !important}
  html,body{height:100%; margin:0}
  body{display:flex; flex-direction:column}
  :root{ --brand-primary: {{ $c1 }}; --brand-secondary: {{ $c2 }}; }
</style>
@yield('head')
</head><body class="bg-gray-100 text-gray-800">

@auth
@php
  $icons = [
    'pesanan' => '<rect x="5" y="4" width="14" height="16" rx="2"/><line x1="8" y1="9" x2="16" y2="9"/><line x1="8" y1="13" x2="16" y2="13"/><line x1="8" y1="17" x2="13" y2="17"/>',
    'kalkulator' => '<rect x="5" y="3" width="14" height="18" rx="2"/><line x1="8" y1="7" x2="16" y2="7"/><circle cx="8" cy="11" r="0.8" fill="currentColor" stroke="none"/><circle cx="12" cy="11" r="0.8" fill="currentColor" stroke="none"/><circle cx="16" cy="11" r="0.8" fill="currentColor" stroke="none"/><circle cx="8" cy="14.5" r="0.8" fill="currentColor" stroke="none"/><circle cx="12" cy="14.5" r="0.8" fill="currentColor" stroke="none"/><circle cx="16" cy="14.5" r="0.8" fill="currentColor" stroke="none"/><circle cx="8" cy="18" r="0.8" fill="currentColor" stroke="none"/><circle cx="12" cy="18" r="0.8" fill="currentColor" stroke="none"/><circle cx="16" cy="18" r="0.8" fill="currentColor" stroke="none"/>',
    'print' => '<rect x="6" y="9" width="12" height="7" rx="1"/><path d="M8 9V5h8v4"/><rect x="8" y="16" width="8" height="4" rx="0.5"/>',
    'clerek' => '<rect x="4" y="7" width="16" height="11" rx="2"/><path d="M4 10h16"/><circle cx="16" cy="14" r="1.3"/>',
    'done' => '<circle cx="12" cy="12" r="8"/><path d="M9 12l2 2 4-4"/>',
    'meja' => '<rect x="3" y="6" width="18" height="3" rx="1"/><line x1="6" y1="9" x2="6" y2="19"/><line x1="18" y1="9" x2="18" y2="19"/>',
    'toko' => '<path d="M4 9l1.5-5h13L20 9"/><path d="M4 9c0 1.7 1.3 3 2.7 3S9.3 10.7 9.3 9c0 1.7 1.3 3 2.7 3s2.7-1.3 2.7-3c0 1.7 1.3 3 2.7 3S20 10.7 20 9"/><path d="M5.5 12v8h13v-8"/><path d="M10 20v-4.5h4V20"/>',
    'globe' => '<circle cx="12" cy="12" r="9"/><path d="M3 12h18"/><path d="M12 3c2.6 2.6 4 5.7 4 9s-1.4 6.4-4 9c-2.6-2.6-4-5.7-4-9s1.4-6.4 4-9z"/>',
    'menu' => '<rect x="5" y="4" width="14" height="16" rx="2"/><path d="M9 4v4l3-2 3 2V4"/>',
    'laporan' => '<line x1="6" y1="20" x2="6" y2="12"/><line x1="12" y1="20" x2="12" y2="8"/><line x1="18" y1="20" x2="18" y2="14"/><line x1="4" y1="20" x2="20" y2="20"/>',
    'qr' => '<rect x="4" y="4" width="6" height="6"/><rect x="14" y="4" width="6" height="6"/><rect x="4" y="14" width="6" height="6"/><rect x="14" y="14" width="3" height="3"/><rect x="18" y="18" width="2" height="2"/>',
    'histori' => '<circle cx="12" cy="12" r="8"/><path d="M12 8v4l3 2"/>',
    'karyawan' => '<circle cx="9" cy="8" r="3"/><circle cx="16" cy="9" r="2.3"/><path d="M3 19c0-3 3-5 6-5s6 2 6 5"/><path d="M14 14c2.5 0 5 1.5 5 5"/>',
    'void' => '<circle cx="12" cy="12" r="8"/><path d="M8.5 8.5l7 7M15.5 8.5l-7 7"/>',
    'more' => '<circle cx="6" cy="12" r="1.4"/><circle cx="12" cy="12" r="1.4"/><circle cx="18" cy="12" r="1.4"/>',
    'gear' => '<circle cx="12" cy="12" r="3"/><path d="M19 12a7 7 0 0 0-.1-1.2l2-1.5-2-3.4-2.3 1a7 7 0 0 0-2-1.2L14 3h-4l-.4 2.7a7 7 0 0 0-2 1.2l-2.3-1-2 3.4 2 1.5A7 7 0 0 0 5 12a7 7 0 0 0 .1 1.2l-2 1.5 2 3.4 2.3-1c.6.5 1.3.9 2 1.2L10 21h4l.4-2.7c.7-.3 1.4-.7 2-1.2l2.3 1 2-3.4-2-1.5c.1-.4.1-.8.1-1.2z"/>',
    'wa' => '<path d="M21 12a8 8 0 0 1-11.8 7L4 20l1.1-4.9A8 8 0 1 1 21 12z"/><path d="M9 9.5c0 3 2.5 5.5 5.5 5.5l1-1.3-1.8-.9-.9.7c-.9-.4-1.6-1.1-2-2l.7-.9-.9-1.8z"/>',
    'sliders' => '<line x1="4" y1="7" x2="20" y2="7"/><line x1="4" y1="12" x2="20" y2="12"/><line x1="4" y1="17" x2="20" y2="17"/><circle cx="9" cy="7" r="2" fill="currentColor"/><circle cx="15" cy="12" r="2" fill="currentColor"/><circle cx="8" cy="17" r="2" fill="currentColor"/>',
    'bell' => '<path d="M18 8a6 6 0 1 0-12 0c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/>',
  ];

  $grade = (int) auth()->user()->grade;
  $latestNotifs = \App\Models\NotificationApp::latest()->limit(15)->get();

  // 'min' = grade minimal: 3 Kasir, 4 Staff, 5 Admin
  $allNavItems = [
    ['key'=>'pesanan','icon'=>'pesanan','label'=>'Pesanan','routeName'=>'staff.orders','url'=>route('staff.orders')],
    ['key'=>'kalkulator','icon'=>'kalkulator','label'=>'Kalkulator','action'=>'kalkulator'],
    ['key'=>'katalog','icon'=>'globe','label'=>'Halaman Menu','routeName'=>'admin.katalog.form','url'=>route('admin.katalog.form'),'min'=>4],
    ['key'=>'meja','icon'=>'meja','label'=>'Meja & QR','routeName'=>'admin.tables','url'=>route('admin.tables'),'min'=>4],
    ['key'=>'menu','icon'=>'menu','label'=>'Menu','routeName'=>'admin.menus','url'=>route('admin.menus'),'min'=>4],
    ['key'=>'laporan','icon'=>'laporan','label'=>'Laporan','routeName'=>'staff.laporan','url'=>route('staff.laporan'),'min'=>4],
    ['key'=>'reprint','icon'=>'print','label'=>'Reprint','action'=>'reprint'],
    ['key'=>'clerek','icon'=>'clerek','label'=>'Clerek','action'=>'clerek'],
    ['key'=>'histori','icon'=>'histori','label'=>'Pesanan Selesai','short'=>'Selesai','routeName'=>'staff.histori','url'=>route('staff.histori'),'min'=>4],
    ['key'=>'setelan','icon'=>'sliders','label'=>'Konfigurasi','action'=>'setelan'],
    ['key'=>'kodevoid','icon'=>'void','label'=>'Kode Void','routeName'=>'staff.voidcode','url'=>route('staff.voidcode'),'min'=>4],
    ['key'=>'toko','icon'=>'toko','label'=>'Toko','routeName'=>'admin.toko','url'=>route('admin.toko'),'min'=>5,'owner'=>true],
    ['key'=>'karyawan','icon'=>'karyawan','label'=>'Karyawan','routeName'=>'admin.karyawan','url'=>route('admin.karyawan'),'min'=>4],
    ['key'=>'pengaturan','icon'=>'gear','label'=>'Pengaturan','routeName'=>'admin.pengaturan','url'=>route('admin.pengaturan'),'min'=>4],
    ['key'=>'wa','icon'=>'wa','label'=>'Atur WA','routeName'=>'admin.wa','url'=>route('admin.wa'),'min'=>4],
    ['key'=>'kirimnotif','icon'=>'bell','label'=>'Kirim Notifikasi','action'=>'notif','min'=>4],
  ];
  $allNavItems = array_values(array_filter($allNavItems, fn ($i) => $grade >= ($i['min'] ?? 3) && (empty($i['owner']) || auth()->user()->isOwner())));
  $activeStoreCode = \App\Support\CurrentStore::code();
@endphp

@php
  // Popup sekali setelah login Staff/Admin: shift kasir yang terbuka > 12 jam dan belum clerek
  $staleShift = (session()->pull('shift_prompt') && $grade >= 4)
    ? \App\Models\Shift::with('opener')->where('status', 'open')->where('opened_at', '<=', now()->subHours(12))->oldest('opened_at')->first()
    : null;
  // Popup sekali setelah login Staff/Admin saat belum ada shift terbuka: tanya apakah mau membuka shift
  $askShift = (session()->pull('shift_ask') && $grade >= 4 && !\App\Models\Shift::current());
@endphp
<div x-data="{
      askOpen: {{ $askShift ? 'true' : 'false' }},
      staleOpen: {{ $staleShift ? 'true' : 'false' }},
      settingsOpen:false, setelanOpen:false, drawerOpen:false, reprintOpen:false, notifOpen:false, notifPanelOpen:false, hasUnread:false,
      kalkulatorOpen:false, clerekOpen:false, clerekStep2Open:false, clerekNik:'', clerekPassword:''
    }"
     x-init="hasUnread = window.__checkUnread ? window.__checkUnread() : false"
     class="print:hidden contents">

  <header class="shrink-0 {{ $headerTextClass }} px-3 py-3 flex items-center justify-between text-xs relative w-full"
    style="background:{{ $headerBg }}; padding-top:calc(0.75rem + env(safe-area-inset-top,0px)); {{ $themeMode==='clean' ? 'border-bottom:1px solid #e5e7eb;' : '' }}">
    <div class="flex flex-col leading-tight min-w-0">
      <span class="truncate font-medium">{{ auth()->user()->name }} · {{ auth()->user()->email }}</span>
      <span class="{{ $headerLight ? 'text-slate-500' : 'text-slate-400' }}"><span id="hdr-clock">{{ now()->format('H:i') }}</span> · {{ now()->format('d/m/Y') }}</span>
    </div>
    <div class="font-bold text-sm tracking-wide absolute left-1/2 -translate-x-1/2 leading-tight text-left whitespace-nowrap">
      <div>Gerobak</div>
      <div>TITIKTEMU</div>
      @if($activeStoreCode)<div class="text-[10px] font-mono tracking-widest opacity-70 leading-none mt-0.5">{{ $activeStoreCode }}</div>@endif
    </div>
    <div class="flex items-center gap-3 shrink-0">
      <div id="signal-indicator" title="Kualitas koneksi"></div>

      <div class="relative">
        <button type="button" class="p-1 relative"
          @click="notifPanelOpen = !notifPanelOpen; if (notifPanelOpen) { window.__markNotifSeen(); hasUnread = false; }">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">{!! $icons['bell'] !!}</svg>
          <span x-show="hasUnread" x-cloak class="absolute top-0 right-0 w-2 h-2 bg-red-500 rounded-full"></span>
        </button>
        <div x-show="notifPanelOpen" @click.outside="notifPanelOpen = false" x-cloak
             class="absolute right-0 mt-2 bg-white text-slate-800 rounded-lg shadow-lg p-3 w-64 max-h-80 overflow-y-auto z-50 space-y-2">
          <div class="flex justify-between items-center mb-1">
            <h3 class="font-bold text-sm">Notifikasi</h3>
            @if($latestNotifs->count() && (int) auth()->user()->grade >= 4)
            <form method="POST" action="{{ route('staff.notifikasi.clear') }}" onsubmit="return confirm('Hapus semua notifikasi?')">
              @csrf @method('DELETE')
              <button class="text-xs text-red-600 underline">Hapus Semua</button>
            </form>
            @endif
          </div>
          @forelse($latestNotifs as $n)
            <div class="border-b pb-2 last:border-0 flex justify-between items-start gap-2">
              <div class="min-w-0">
                <div class="font-semibold text-sm">{{ $n->title }}</div>
                <div class="text-xs text-gray-600">{{ $n->message }}</div>
                <div class="text-[10px] text-gray-400 mt-0.5">{{ $n->created_at->diffForHumans() }}</div>
              </div>
              @if((int) auth()->user()->grade >= 4)
              <form method="POST" action="{{ route('staff.notifikasi.destroy', $n) }}">
                @csrf @method('DELETE')
                <button class="text-gray-400 hover:text-red-600 text-sm shrink-0">&times;</button>
              </form>
              @endif
            </div>
          @empty
            <p class="text-xs text-gray-400">Belum ada notifikasi.</p>
          @endforelse
        </div>
      </div>

      <div class="relative">
        <button @click="settingsOpen = !settingsOpen" type="button" class="p-1">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">{!! $icons['gear'] !!}</svg>
        </button>
        <div x-show="settingsOpen" @click.outside="settingsOpen = false" x-cloak
             class="absolute right-0 mt-2 bg-white text-slate-800 rounded-lg shadow-lg p-2 w-40 z-50 space-y-2">
          <button type="button" data-install-btn style="display:none" class="w-full bg-slate-800 text-white rounded px-3 py-2 text-sm">Pasang Aplikasi</button>
          <button onclick="location.reload()" class="w-full bg-slate-200 rounded px-3 py-2 text-sm">Refresh</button>
          <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button class="w-full bg-red-600 text-white rounded px-3 py-2 text-sm">Logout</button>
          </form>
        </div>
      </div>
    </div>
  </header>

  <main class="flex-1 overflow-y-auto w-full">
    <div class="max-w-5xl mx-auto p-4">
      @if(session('ok'))<div class="bg-green-100 text-green-800 p-3 rounded mb-4">{{ session('ok') }}</div>@endif
      @if($errors->any())<div class="bg-red-100 text-red-800 p-3 rounded mb-4">{{ $errors->first() }}</div>@endif
      @yield('content')
    </div>
  </main>

  <nav id="bottom-nav" class="shrink-0 bg-white border-t flex w-full" style="padding-bottom:env(safe-area-inset-bottom,0px)"></nav>

  <div x-show="drawerOpen" x-cloak class="fixed inset-0 z-50">
    <div class="absolute inset-0 bg-black/40" @click="drawerOpen=false"></div>
    <div x-show="drawerOpen" x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="translate-x-full" x-transition:enter-end="translate-x-0"
         class="absolute right-0 top-0 h-full w-64 max-w-[80vw] bg-white shadow-xl p-4 overflow-y-auto text-gray-800">
      <div class="flex justify-between items-center mb-4">
        <h2 class="font-bold">Menu Lainnya</h2>
        <button @click="drawerOpen=false" class="text-xl">&times;</button>
      </div>
      <div id="drawer-items" class="space-y-1"></div>
    </div>
  </div>

  <div x-show="reprintOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4">
    <div class="bg-white rounded-xl shadow-xl w-full max-w-sm p-5 relative text-gray-800" @click.outside="reprintOpen=false">
      <button @click="reprintOpen=false" class="absolute top-3 right-3 text-gray-400 text-xl">&times;</button>
      <h2 class="font-bold mb-3">Reprint Pesanan</h2>
      <form method="GET" action="{{ route('staff.reprint') }}" class="flex gap-2">
        <input name="code" placeholder="Ketik kode pesanan" class="flex-1 border rounded p-2 font-mono uppercase min-w-0" autocomplete="off" required>
        <button class="bg-slate-800 text-white px-4 rounded shrink-0">Print</button>
      </form>
    </div>
  </div>

  <div x-show="setelanOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4">
    <div class="bg-white rounded-xl shadow-xl w-full max-w-sm p-5 relative text-gray-800 max-h-[90vh] overflow-y-auto" @click.outside="setelanOpen=false">
      <button @click="setelanOpen=false" class="absolute top-3 right-3 text-gray-400 text-xl">&times;</button>
      <h2 class="font-bold mb-3">Konfigurasi</h2>
      <div class="space-y-2">
        <button type="button" data-autoprint-toggle class="w-full bg-slate-200 rounded px-3 py-2.5 text-sm text-left">Print otomatis pesanan baru: Mati</button>
        <button type="button" data-sound-toggle class="w-full bg-slate-200 rounded px-3 py-2.5 text-sm text-left">Suara pesanan: Mati</button>
      </div>

      <h3 class="font-semibold text-sm mt-4 mb-2">Perangkat kasir</h3>
      <div class="grid grid-cols-2 gap-2 mb-2">
        <button type="button" data-device-btn="windows" class="rounded px-3 py-2 text-sm bg-slate-200">Windows</button>
        <button type="button" data-device-btn="android" class="rounded px-3 py-2 text-sm bg-slate-200">Android</button>
      </div>
      <div data-device-panel="windows" class="text-xs text-gray-600 space-y-1" style="display:none">
        <p class="font-semibold text-gray-700">Cetak otomatis tanpa dialog (Chrome/Edge)</p>
        <ol class="list-decimal pl-4 space-y-0.5">
          <li>Klik kanan shortcut Chrome, pilih Properties.</li>
          <li>Di kolom Target, tambahkan di paling akhir: <span class="font-mono">--kiosk-printing</span></li>
          <li>Jadikan printer struk sebagai printer bawaan Windows.</li>
          <li>Buka kasir dari shortcut itu, lalu aktifkan Print otomatis.</li>
        </ol>
        <p>Tanpa opsi tersebut, dialog print tetap muncul tiap ada pesanan.</p>
      </div>
      <div data-device-panel="android" class="text-xs text-gray-600 space-y-2" style="display:none">
        <p class="font-semibold text-gray-700">Cetak lewat aplikasi RawBT</p>
        <ol class="list-decimal pl-4 space-y-0.5">
          <li>Pasang RawBT dari Play Store, lalu sambungkan printer Bluetooth/USB di aplikasinya.</li>
          <li>Pilih lebar kertas di bawah ini.</li>
          <li>Aktifkan Print otomatis. Saat ada pesanan baru, muncul tombol <b>Cetak</b>; ketuk sekali untuk mencetak.</li>
        </ol>
        <label class="block">Lebar kertas
          <select data-paper-select class="w-full border rounded p-2 mt-1 text-sm text-gray-800">
            <option value="32">58 mm</option>
            <option value="48">80 mm</option>
          </select>
        </label>
        <p>Android tidak mengizinkan web mencetak tanpa ketukan, jadi perlu satu ketukan per pesanan baru.</p>
      </div>

      <p class="text-xs text-gray-500 mt-3">Pengaturan ini hanya berlaku di perangkat ini. Print otomatis jalan selama halaman kasir terbuka.</p>
    </div>
  </div>

  <div x-show="notifOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4">
    <div class="bg-white rounded-xl shadow-xl w-full max-w-sm p-5 relative text-gray-800" @click.outside="notifOpen=false">
      <button @click="notifOpen=false" class="absolute top-3 right-3 text-gray-400 text-xl">&times;</button>
      <h2 class="font-bold mb-3">Kirim Notifikasi</h2>
      <form method="POST" action="{{ route('staff.notifikasi.store') }}" class="space-y-2">
        @csrf
        <input name="title" placeholder="Judul" required maxlength="100" class="w-full border rounded p-2">
        <textarea name="message" placeholder="Pesan" required maxlength="500" class="w-full border rounded p-2" rows="3"></textarea>
        <button class="w-full bg-slate-800 text-white rounded px-4 py-2">Kirim</button>
      </form>
    </div>
  </div>

  <div x-show="kalkulatorOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4">
    <div class="bg-white rounded-xl shadow-xl w-full max-w-xs p-5 relative text-gray-800" @click.outside="kalkulatorOpen=false"
         x-data="{
           display: '0',
           press(v) { if (this.display === '0' || this.display === 'Error') this.display = ''; this.display += v; },
           clearAll() { this.display = '0'; },
           del() { this.display = this.display.slice(0, -1) || '0'; },
           calc() {
             try {
               const safe = this.display.replace(/[^-()\d/*+.]/g, '');
               this.display = String(Function('return (' + safe + ')')());
             } catch(e) { this.display = 'Error'; }
           }
         }">
      <button @click="kalkulatorOpen=false" class="absolute top-3 right-3 text-gray-400 text-xl">&times;</button>
      <h2 class="font-bold mb-3">Kalkulator</h2>
      <div class="bg-slate-900 text-white rounded-xl p-3 mb-3 text-right text-2xl font-mono break-all min-h-[2.5rem]" x-text="display"></div>
      <div class="grid grid-cols-4 gap-2">
        <button @click="clearAll()" class="col-span-2 bg-red-100 text-red-700 rounded-lg py-2 font-semibold">C</button>
        <button @click="del()" class="bg-gray-200 rounded-lg py-2 font-semibold">⌫</button>
        <button @click="press('/')" class="bg-amber-100 text-amber-700 rounded-lg py-2 font-semibold">÷</button>
        <button @click="press('7')" class="bg-gray-50 rounded-lg py-2">7</button>
        <button @click="press('8')" class="bg-gray-50 rounded-lg py-2">8</button>
        <button @click="press('9')" class="bg-gray-50 rounded-lg py-2">9</button>
        <button @click="press('*')" class="bg-amber-100 text-amber-700 rounded-lg py-2 font-semibold">×</button>
        <button @click="press('4')" class="bg-gray-50 rounded-lg py-2">4</button>
        <button @click="press('5')" class="bg-gray-50 rounded-lg py-2">5</button>
        <button @click="press('6')" class="bg-gray-50 rounded-lg py-2">6</button>
        <button @click="press('-')" class="bg-amber-100 text-amber-700 rounded-lg py-2 font-semibold">−</button>
        <button @click="press('1')" class="bg-gray-50 rounded-lg py-2">1</button>
        <button @click="press('2')" class="bg-gray-50 rounded-lg py-2">2</button>
        <button @click="press('3')" class="bg-gray-50 rounded-lg py-2">3</button>
        <button @click="press('+')" class="bg-amber-100 text-amber-700 rounded-lg py-2 font-semibold">+</button>
        <button @click="press('0')" class="col-span-2 bg-gray-50 rounded-lg py-2">0</button>
        <button @click="press('.')" class="bg-gray-50 rounded-lg py-2">.</button>
        <button @click="calc()" class="bg-green-600 text-white rounded-lg py-2 font-semibold">=</button>
      </div>
    </div>
  </div>

  @if($askShift)
  <div x-show="askOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4">
    <form method="POST" action="{{ route('staff.shift.open') }}" class="bg-white rounded-xl shadow-xl w-full max-w-sm p-5 text-gray-800">
      @csrf
      <input type="hidden" name="from" value="login">
      <h2 class="font-bold text-lg mb-1">Buka shift?</h2>
      <p class="text-sm text-gray-600 mb-4">Kalau ya, shift atas nama Anda. Shift harus ditutup dengan clerek saat selesai bertugas.</p>
      <div class="grid grid-cols-2 gap-2">
        <button type="button" @click="askOpen=false" class="border rounded-lg py-2.5 font-semibold">Tidak</button>
        <button class="bg-slate-800 text-white rounded-lg py-2.5 font-semibold">Ya, buka shift</button>
      </div>
    </form>
  </div>
  @endif

  @if($staleShift)
  <div x-show="staleOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4">
    <div class="bg-white rounded-xl shadow-xl w-full max-w-sm p-5 text-gray-800">
      <h2 class="font-bold text-lg mb-1">Kasir belum clerek</h2>
      <p class="text-sm text-gray-600 mb-4">
        <b>{{ $staleShift->opener?->name ?? '-' }}</b> (NIK {{ $staleShift->opener?->email ?? '-' }}) membuka shift sejak
        {{ $staleShift->opened_at->format('d/m H:i') }} ({{ $staleShift->opened_at->diffForHumans(null, true) }} lalu) dan belum clerek.
      </p>
      <div class="grid grid-cols-2 gap-2">
        <button type="button" @click="staleOpen=false" class="border rounded-lg py-2.5 font-semibold">Batal</button>
        <button type="button"
          @click="staleOpen=false; clerekNik='{{ $staleShift->opener?->email }}'; clerekPassword=''; {{ (int) $staleShift->opened_by === (int) auth()->id() ? 'clerekOpen=true' : 'clerekStep2Open=true' }}"
          class="bg-red-600 text-white rounded-lg py-2.5 font-semibold">Lanjut clerek</button>
      </div>
    </div>
  </div>
  @endif


  <div x-show="clerekOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4">
    <div class="bg-white rounded-xl shadow-xl w-full max-w-sm p-5 relative text-gray-800" @click.outside="clerekOpen=false">
      <button @click="clerekOpen=false" class="absolute top-3 right-3 text-gray-400 text-xl">&times;</button>
      <h2 class="font-bold mb-3">Clerek Kasir</h2>
      <div class="space-y-2">
        <input type="text" inputmode="numeric" maxlength="8" x-model="clerekNik" @input="clerekNik = clerekNik.replace(/\D/g,'')" placeholder="Input NIK Kasir (8 digit)" class="w-full border rounded p-2">
        <input type="password" inputmode="numeric" maxlength="6" x-model="clerekPassword" @input="clerekPassword = clerekPassword.replace(/\D/g,'')" placeholder="Password 6 digit (kosongkan jika untuk kasir lain sebagai admin)" class="w-full border rounded p-2">
        <button type="button" @click="clerekOpen=false; clerekStep2Open=true" :disabled="!clerekNik"
          class="w-full bg-slate-800 text-white rounded px-4 py-2 disabled:opacity-50">Lanjut</button>
      </div>
    </div>
  </div>

  <div x-show="clerekStep2Open" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4">
    <div class="bg-white rounded-xl shadow-xl w-full max-w-sm p-5 relative text-gray-800" @click.outside="clerekStep2Open=false">
      <button @click="clerekStep2Open=false" class="absolute top-3 right-3 text-gray-400 text-xl">&times;</button>
      <h2 class="font-bold mb-3">Tutup Shift</h2>
      <form method="POST" action="{{ route('staff.shift.close') }}" class="space-y-2" x-data="{ run:false, s:0 }"
            @submit.prevent="if (run) return; run=true; s=1; setTimeout(()=>s=2,700); setTimeout(()=>s=3,1400); setTimeout(()=>$el.submit(),2100)">
        @csrf
        <div x-show="run" x-cloak class="absolute inset-0 z-10 bg-white rounded-xl p-5 flex flex-col justify-center">
          <h3 class="font-bold text-lg mb-4">Menutup shift</h3>
          <ul class="space-y-4">
            <template x-for="(t, i) in [['Verifikasi','Memeriksa NIK dan password kasir'],['Setoran','Menghitung penjualan tunai dan selisih setoran'],['Tutup shift','Mencatat penutupan shift']]" :key="i">
              <li class="flex gap-3">
                <span class="mt-0.5 w-5 h-5 shrink-0 flex items-center justify-center">
                  <svg x-show="s===i+1" class="animate-spin w-5 h-5 text-slate-700" viewBox="0 0 24 24" fill="none"><circle cx="12" cy="12" r="9" stroke="currentColor" stroke-opacity=".25" stroke-width="3"/><path d="M21 12a9 9 0 0 0-9-9" stroke="currentColor" stroke-width="3" stroke-linecap="round"/></svg>
                  <span x-show="s>i+1" class="text-green-600 font-bold">✓</span>
                  <span x-show="s<i+1" class="w-3 h-3 rounded-full border-2 border-gray-300"></span>
                </span>
                <div class="min-w-0">
                  <div class="font-semibold text-sm" :class="s<i+1 ? 'text-gray-400' : ''" x-text="t[0]"></div>
                  <div class="text-xs mt-0.5 text-gray-500" x-text="t[1]"></div>
                </div>
              </li>
            </template>
          </ul>
        </div>
        <input type="hidden" name="username" :value="clerekNik">
        <input type="hidden" name="password" :value="clerekPassword">
        <input type="number" name="setoran" required min="0" placeholder="Jumlah Setoran Online" class="w-full border rounded p-2">
        <textarea name="notes" placeholder="Catatan (opsional)" class="w-full border rounded p-2 text-sm" rows="2"></textarea>
        <button class="w-full bg-red-600 text-white rounded px-4 py-2 font-semibold">Proses</button>
      </form>
    </div>
  </div>
</div>

<script>
window.__latestNotifId = {{ $latestNotifs->max('id') ?? 0 }};
window.__checkUnread = function () {
  const seen = parseInt(localStorage.getItem('notif_seen_id') || '0', 10);
  return window.__latestNotifId > seen;
};
window.__markNotifSeen = function () {
  try { localStorage.setItem('notif_seen_id', String(window.__latestNotifId)); } catch(e) {}
};

(function () {
  const items = @json($allNavItems);
  const iconPaths = @json($icons);
  const currentRoute = @json(request()->route()?->getName());
  const storageKey = 'menuUsage_' + @json(auth()->user()->role) + '_' + @json((string) auth()->user()->grade);

  function getCounts() { try { return JSON.parse(localStorage.getItem(storageKey) || '{}'); } catch(e) { return {}; } }
  function bump(key) {
    try { const c = getCounts(); c[key] = (c[key] || 0) + 1; localStorage.setItem(storageKey, JSON.stringify(c)); } catch(e) {}
  }
  window.__bumpMenuUsage = bump;

  const counts = getCounts();
  const sorted = items.map((it, i) => ({ it, i })).sort((a, b) => {
    const diff = (counts[b.it.key] || 0) - (counts[a.it.key] || 0);
    return diff !== 0 ? diff : a.i - b.i;
  }).map(x => x.it);

  const primary = sorted.slice(0, 4);
  const rest = sorted.slice(4);

  function svg(key) {
    return '<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">' + iconPaths[key] + '</svg>';
  }
  function isActive(item) { return item.routeName && currentRoute === item.routeName; }
  function actionAttr(item) {
    if (item.action === 'reprint') return 'x-on:click="reprintOpen=true"';
    if (item.action === 'notif') return 'x-on:click="notifOpen=true"';
    if (item.action === 'kalkulator') return 'x-on:click="kalkulatorOpen=true"';
    if (item.action === 'clerek') return 'x-on:click="clerekOpen=true"';
    if (item.action === 'setelan') return 'x-on:click="setelanOpen=true"';
    return '';
  }
  function actionAttrDrawer(item) {
    if (item.action === 'reprint') return 'x-on:click="drawerOpen=false; reprintOpen=true"';
    if (item.action === 'notif') return 'x-on:click="drawerOpen=false; notifOpen=true"';
    if (item.action === 'kalkulator') return 'x-on:click="drawerOpen=false; kalkulatorOpen=true"';
    if (item.action === 'clerek') return 'x-on:click="drawerOpen=false; clerekOpen=true"';
    if (item.action === 'setelan') return 'x-on:click="drawerOpen=false; setelanOpen=true"';
    return '';
  }

  let navHtml = '';
  primary.forEach(item => {
    const active = isActive(item);
    const style = active ? 'style="color:var(--brand-primary)"' : '';
    const cls = 'flex-1 min-w-0 flex flex-col items-center justify-center gap-1 py-2 px-0.5 text-[11px] leading-tight whitespace-nowrap ' + (active ? 'bg-slate-50' : 'text-slate-500');
    if (item.action) {
      navHtml += `<button type="button" ${style} onclick="__bumpMenuUsage('${item.key}')" ${actionAttr(item)} class="${cls}">${svg(item.icon)}${item.short || item.label}</button>`;
    } else {
      navHtml += `<a href="${item.url}" ${style} onclick="__bumpMenuUsage('${item.key}')" class="${cls}">${svg(item.icon)}${item.short || item.label}</a>`;
    }
  });
  if (rest.length > 0) {
    const moreActive = rest.some(isActive);
    navHtml += `<button type="button" x-on:click="drawerOpen=true" class="flex-1 flex flex-col items-center justify-center gap-1 py-2 text-[11px] ${moreActive ? 'bg-slate-50' : 'text-slate-500'}">${svg('more')}Lainnya</button>`;
  }
  document.getElementById('bottom-nav').innerHTML = navHtml;

  const drawerEl = document.getElementById('drawer-items');
  if (drawerEl) {
    let dhtml = '';
    rest.forEach(item => {
      const active = isActive(item);
      const cls = 'w-full flex items-center gap-3 p-2 rounded hover:bg-gray-100 text-left ' + (active ? 'bg-slate-100 font-semibold' : '');
      if (item.action) {
        dhtml += `<button type="button" onclick="__bumpMenuUsage('${item.key}')" ${actionAttrDrawer(item)} class="${cls}">${svg(item.icon)}${item.label}</button>`;
      } else {
        dhtml += `<a href="${item.url}" onclick="__bumpMenuUsage('${item.key}')" class="${cls}">${svg(item.icon)}${item.label}</a>`;
      }
    });
    drawerEl.innerHTML = dhtml;
  }
})();

(function () {
  function bars(n, color, grey) {
    const heights = [5,8,11,14];
    const ys = [9,6,3,0];
    let svg = '<svg width="20" height="14" viewBox="0 0 20 14" fill="none" xmlns="http://www.w3.org/2000/svg">';
    for (let i=0;i<4;i++) {
      svg += `<rect x="${i*5}" y="${ys[i]}" width="3" height="${heights[i]}" rx="0.5" fill="${i < n ? color : grey}"/>`;
    }
    svg += '</svg>';
    return svg;
  }
  function render() {
    const el = document.getElementById('signal-indicator');
    if (!el) return;
    if (!navigator.onLine) {
      // Bar kosong + tanda X merah
      el.innerHTML = '<span style="position:relative;display:inline-block;width:20px;height:14px">' + bars(0, '#64748b', '#64748b') +
        '<svg width="20" height="14" viewBox="0 0 20 14" style="position:absolute;left:0;top:0"><path d="M0.4 9.4L2.6 13.6M2.6 9.4L0.4 13.6" stroke="#ef4444" stroke-width="1.3" stroke-linecap="round"/></svg></span>';
      el.title = 'Offline'; return;
    }
    const conn = navigator.connection || navigator.mozConnection || navigator.webkitConnection;
    let n = 4, label = 'Online';
    if (conn && conn.effectiveType) {
      const map = { 'slow-2g': 1, '2g': 2, '3g': 3, '4g': 4 };
      n = map[conn.effectiveType] || 4;
      label = conn.effectiveType.toUpperCase();
    }
    el.innerHTML = bars(n, '#4ade80', '#64748b');
    el.title = label;
  }
  render();
  window.addEventListener('online', render);
  window.addEventListener('offline', render);
  if (navigator.connection) navigator.connection.addEventListener('change', render);
  setInterval(render, 5000);
})();

(function () {
  const el = document.getElementById('hdr-clock');
  if (!el) return;
  function tick() {
    const d = new Date();
    const t = String(d.getHours()).padStart(2, '0') + ':' + String(d.getMinutes()).padStart(2, '0');
    if (el.textContent !== t) el.textContent = t;
  }
  tick();
  setInterval(tick, 1000);
})();

@php
  $orderSoundCfg = [
    'mode' => \App\Models\Setting::get('order_sound_mode', 'tts'),
    'text' => \App\Models\Setting::get('order_sound_text', 'Ada pesanan masuk, cek aplikasi sekarang'),
    'file' => \App\Models\Setting::get('order_sound_file', ''),
  ];
@endphp
window.__orderSound = {!! json_encode($orderSoundCfg, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) !!};
(function () {
  const CFG = window.__orderSound || {};
  const ON = 'order_sound_on', LAST = 'order_last_id';
  const AP = 'autoprint_on', AP_SINCE = 'autoprint_since', AP_DONE = 'autoprint_done';
  const PRINT_URL = @json(route('staff.print', ['order' => '__ID__']));
  const TEXT_URL = @json(route('staff.print.text', ['order' => '__ID__']));
  const DEV = 'print_device', PAPER = 'print_paper';
  const ls = {
    get: k => { try { return localStorage.getItem(k); } catch (e) { return null; } },
    set: (k, v) => { try { localStorage.setItem(k, v); } catch (e) {} },
  };
  const DEFAULT_TEXT = 'Ada pesanan masuk, cek aplikasi sekarang';

  function labels() {
    const on = ls.get(ON) === '1';
    document.querySelectorAll('[data-sound-toggle]').forEach(b => {
      b.textContent = b.hasAttribute('data-short')
        ? (on ? 'Suara: Aktif' : 'Suara: Mati')
        : (on ? '🔔 Suara pesanan: Aktif' : '🔇 Suara pesanan: Mati (ketuk untuk aktifkan)');
    });
    const ap = ls.get(AP) === '1';
    document.querySelectorAll('[data-autoprint-toggle]').forEach(b => {
      b.textContent = ap ? '🖨️ Print otomatis pesanan baru: Aktif' : 'Print otomatis pesanan baru: Mati';
    });
    const dev = device();
    document.querySelectorAll('[data-device-btn]').forEach(b => {
      const sel = b.dataset.deviceBtn === dev;
      b.classList.toggle('bg-slate-800', sel); b.classList.toggle('text-white', sel);
      b.classList.toggle('bg-slate-200', !sel);
    });
    document.querySelectorAll('[data-device-panel]').forEach(p => { p.style.display = p.dataset.devicePanel === dev ? '' : 'none'; });
    document.querySelectorAll('[data-paper-select]').forEach(s => { s.value = String(paper()); });
  }

  // Perangkat kasir: tersimpan per perangkat; default ditebak dari browser.
  function device() {
    const v = ls.get(DEV);
    if (v === 'android' || v === 'windows') return v;
    return /android/i.test(navigator.userAgent) ? 'android' : 'windows';
  }
  function paper() { return ls.get(PAPER) === '48' ? 48 : 32; }

  // Android: web tidak boleh mencetak tanpa ketukan, jadi pesanan baru ditampung dan dicetak via RawBT saat tombol diketuk.
  const androidPending = [];
  function showPending() {
    let el = document.getElementById('print-pending');
    if (!androidPending.length) { if (el) el.remove(); return; }
    if (!el) {
      el = document.createElement('button');
      el.id = 'print-pending'; el.type = 'button';
      el.style.cssText = 'position:fixed;left:50%;transform:translateX(-50%);bottom:84px;z-index:70;background:#b91c1c;color:#fff;padding:12px 18px;border-radius:999px;font-size:14px;font-weight:600;box-shadow:0 4px 12px rgba(0,0,0,.35)';
      el.onclick = printAndroid;
      document.body.appendChild(el);
    }
    el.textContent = '🖨️ Cetak ' + androidPending.length + ' pesanan baru (ketuk)';
  }
  async function printAndroid() {
    const ids = androidPending.splice(0);
    showPending();
    try {
      const parts = [];
      for (const id of ids) {
        const r = await fetch(TEXT_URL.replace('__ID__', encodeURIComponent(id)) + '?w=' + paper(), { credentials: 'same-origin' });
        if (r.ok) parts.push(await r.text());
      }
      if (parts.length) window.location.href = 'rawbt:base64,' + btoa(parts.join('\n'));
    } catch (e) {
      androidPending.unshift(...ids);
      showPending();
    }
  }

  // Print otomatis: struk tiap pesanan lunas baru dicetak lewat iframe tersembunyi, satu per satu.
  const printQueue = [];
  let printing = false;
  function printOne(id) {
    return new Promise(resolve => {
      const f = document.createElement('iframe');
      f.style.cssText = 'position:fixed;width:0;height:0;border:0;visibility:hidden';
      let finished = false;
      const finish = () => {
        if (finished) return;
        finished = true;
        window.removeEventListener('message', onMsg);
        setTimeout(() => f.remove(), 500);
        resolve();
      };
      const onMsg = e => { if (e.source === f.contentWindow && e.data && e.data.gttPrinted) finish(); };
      window.addEventListener('message', onMsg);
      setTimeout(finish, 30000);
      f.src = PRINT_URL.replace('__ID__', encodeURIComponent(id));
      document.body.appendChild(f);
    });
  }
  async function runPrintQueue() {
    if (printing) return;
    printing = true;
    try { while (printQueue.length) await printOne(printQueue.shift()); } finally { printing = false; }
  }
  function queueNewOrders(list) {
    let done = [];
    try { done = JSON.parse(ls.get(AP_DONE) || '[]') || []; } catch (e) {}
    let since = parseInt(ls.get(AP_SINCE) || '0', 10) || 0;
    list.forEach(o => {
      if (done.includes(o.id)) return;
      done.push(o.id);
      since = Math.max(since, o.ts);
      (device() === 'android' ? androidPending : printQueue).push(o.id);
    });
    ls.set(AP_DONE, JSON.stringify(done.slice(-100)));
    ls.set(AP_SINCE, String(since));
    if (device() === 'android') showPending(); else runPrintQueue();
  }
  function speak(text) {
    if (!('speechSynthesis' in window)) return false;
    try {
      speechSynthesis.cancel();
      const u = new SpeechSynthesisUtterance(text);
      u.lang = 'id-ID';
      const vs = speechSynthesis.getVoices();
      const v = vs.find(x => /^id/i.test(x.lang) && /google/i.test(x.name)) || vs.find(x => /^id/i.test(x.lang));
      if (v) u.voice = v;
      speechSynthesis.speak(u);
      return true;
    } catch (e) { return false; }
  }
  function playUrl(url) {
    try {
      const p = new Audio(url).play();
      return p && p.then ? p.then(() => true).catch(() => false) : Promise.resolve(true);
    } catch (e) { return Promise.resolve(false); }
  }
  function playOrderSound() {
    if (CFG.mode === 'file' && CFG.file) return playUrl(CFG.file);
    return Promise.resolve(speak(CFG.text || DEFAULT_TEXT));
  }
  window.OrderSound = { speak: speak, playUrl: playUrl, play: playOrderSound };

  document.addEventListener('change', e => {
    if (e.target.matches('[data-paper-select]')) { ls.set(PAPER, e.target.value === '48' ? '48' : '32'); labels(); }
  });
  document.addEventListener('click', e => {
    const d = e.target.closest('[data-device-btn]');
    if (d) { ls.set(DEV, d.dataset.deviceBtn); labels(); return; }
    const a = e.target.closest('[data-autoprint-toggle]');
    if (a) {
      const wasOn = ls.get(AP) === '1';
      ls.set(AP, wasOn ? '0' : '1');
      if (!wasOn) {
        // Hanya pesanan yang lunas SETELAH diaktifkan yang dicetak (bukan antrean lama)
        ls.set(AP_SINCE, String(window.__srvNow || Math.floor(Date.now() / 1000)));
        ls.set(AP_DONE, '[]');
      }
      labels();
      return;
    }
    const b = e.target.closest('[data-sound-toggle]');
    if (!b) return;
    const was = ls.get(ON) === '1';
    ls.set(ON, was ? '0' : '1');
    labels();
    if (!was) playOrderSound();
  });
  labels();

  function toast(msg, onTap) {
    const old = document.getElementById('order-toast');
    if (old) old.remove();
    const t = document.createElement('div');
    t.id = 'order-toast';
    t.textContent = msg;
    t.style.cssText = 'position:fixed;left:50%;transform:translateX(-50%);bottom:84px;z-index:60;background:#0f172a;color:#fff;padding:10px 16px;border-radius:999px;font-size:13px;box-shadow:0 4px 12px rgba(0,0,0,.3)';
    t.onclick = () => { if (onTap) onTap(); t.remove(); };
    document.body.appendChild(t);
    setTimeout(() => t.remove(), 6000);
  }

  const route = @json(request()->route()?->getName());
  const pollUrl = @json(route('staff.orders.poll'));
  let busy = false;
  const modalOpen = () => Array.prototype.some.call(document.querySelectorAll('[data-modal]'), e => getComputedStyle(e).display !== 'none');
  const typing = () => { const a = document.activeElement; return a && /^(INPUT|TEXTAREA|SELECT)$/.test(a.tagName) && !a.hasAttribute('data-search'); };

  async function poll() {
    if (busy || document.hidden) return;
    busy = true;
    try {
      const wantHtml = route === 'staff.orders';
      const qs = [];
      if (wantHtml) qs.push('html=1');
      const apOn = ls.get(AP) === '1';
      if (apOn) qs.push('since=' + (ls.get(AP_SINCE) || Math.floor(Date.now() / 1000)));
      const r = await fetch(pollUrl + (qs.length ? '?' + qs.join('&') : ''), { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' });
      if (!r.ok) return;
      const d = await r.json();
      if (d.now) window.__srvNow = d.now;
      if (apOn && Array.isArray(d.new) && d.new.length) queueNewOrders(d.new);
      document.querySelectorAll('[data-queue-count]').forEach(e => { e.textContent = d.pending; });
      document.querySelectorAll('[data-unpaid-count]').forEach(e => { e.textContent = d.unpaid; });
      const prev = parseInt(ls.get(LAST) || '', 10);
      if (isNaN(prev) || d.latest < prev) {
        ls.set(LAST, String(d.latest));
      } else if (d.latest > prev) {
        ls.set(LAST, String(d.latest));
        if (ls.get(ON) === '1') {
          playOrderSound().then(ok => { if (!ok) toast('Pesanan baru masuk. Ketuk untuk bunyikan suara', playOrderSound); });
        } else {
          toast('Pesanan baru masuk');
        }
      }
      const box = document.getElementById('orders-list');
      if (wantHtml && box && d.html && d.sig !== box.dataset.sig && !modalOpen() && !typing()) {
        box.innerHTML = d.html;
        box.dataset.sig = d.sig;
      }
    } catch (e) {
    } finally {
      busy = false;
    }
  }
  setInterval(poll, 6000);
  poll();
})();
</script>
@endauth

@guest
<main class="flex-1 w-full">
  <div class="max-w-5xl mx-auto p-4">
    @if(session('cart_done'))<script>try{localStorage.removeItem('gtt_cart_'+@json(session('cart_done')))}catch(e){}</script>@endif
    @if(session('info'))<div class="bg-slate-200 text-slate-800 p-3 rounded mb-4">{{ session('info') }}</div>@endif
    @if($errors->any())<div class="bg-red-100 text-red-800 p-3 rounded mb-4">{{ $errors->first() }}</div>@endif
    @yield('content')
  </div>
</main>
@endguest

{{-- Service worker untuk semua halaman (login, pelanggan, staff) supaya PWA bisa di-install di Android/Windows. --}}
<script>
try { if (location.pathname === '/login') sessionStorage.removeItem('gtt_prewarm_ts'); } catch (e) {} // login baru = muat ulang semua menu
if ('serviceWorker' in navigator) {
  window.addEventListener('load', () => navigator.serviceWorker.register('/sw.js').catch(() => {}));
}

// Offline: halaman menu yang pernah dibuka tetap bisa dipindah-pindah (salinan tersimpan). Aksi simpan butuh internet.
@auth
(function () {
  if (!('serviceWorker' in navigator)) return;
  // Cegah simpan/ubah saat offline (akan gagal dan data hilang diam-diam)
  document.addEventListener('submit', e => {
    if (!navigator.onLine && (e.target.method || '').toLowerCase() === 'post') { e.preventDefault(); e.stopImmediatePropagation(); alert('Sedang offline. Sambungkan internet dulu untuk menyimpan.'); }
  }, true);
  // Simpan semua menu yang boleh diakses akun ini (daftar nav sudah mengikuti otorisasi): saat halaman dibuka setelah login, lalu diperbarui tiap 5 menit selama online
  const EVERY = 5 * 60 * 1000, KEY = 'gtt_prewarm_ts';
  let busy = false;
  async function prewarm() {
    if (busy || !navigator.onLine || document.hidden) return;
    try {
      const last = +sessionStorage.getItem(KEY) || 0;
      if (Date.now() - last < EVERY - 1000) return;
      busy = true;
      await navigator.serviceWorker.ready;
      sessionStorage.setItem(KEY, String(Date.now()));
      const seen = new Set([location.pathname]);
      for (const a of document.querySelectorAll('nav a[href]')) {
        const u = new URL(a.href, location.href);
        if (u.origin !== location.origin || !/^\/(staff|admin)(\/|$)/.test(u.pathname) || /\/(print|reprint|cetak|poll)(\/|$)|logout/.test(u.pathname) || seen.has(u.pathname)) continue;
        seen.add(u.pathname);
        try { await fetch(u.pathname + u.search, { headers: { 'X-Prewarm': '1' }, credentials: 'same-origin' }); } catch (e) { break; }
      }
    } catch (e) {} finally { busy = false; }
  }
  window.addEventListener('load', () => setTimeout(prewarm, 3000));
  setInterval(prewarm, EVERY);
})();
@endauth

// Tombol "Pasang Aplikasi": tampil hanya saat browser mengizinkan instalasi (beforeinstallprompt), hilang setelah terpasang.
(function () {
  let deferred = null;
  const show = on => document.querySelectorAll('[data-install-btn]').forEach(b => { b.style.display = on ? '' : 'none'; });
  window.addEventListener('beforeinstallprompt', e => { e.preventDefault(); deferred = e; show(true); });
  window.addEventListener('appinstalled', () => { deferred = null; show(false); });
  document.addEventListener('click', async e => {
    if (!deferred || !e.target.closest('[data-install-btn]')) return;
    const ev = deferred; deferred = null; show(false);
    try { ev.prompt(); await ev.userChoice; } catch (err) {}
  });
})();
</script>
</body></html>
