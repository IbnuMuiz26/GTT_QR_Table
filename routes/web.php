<?php
use App\Http\Controllers\{AdminController, AuthController, PublicOrderController, StaffController, PaymentController, NotificationController};
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\WaController;

Route::get('/', fn () => redirect()->route('login'));
Route::get('/login', [AuthController::class, 'form'])->name('login');
// Diagnostik instalasi aplikasi (PWA): buka dari HP untuk melihat versi server dan alasan kenapa tombol install belum muncul.
Route::get('/pwa-check', fn () => view('pwa-check', ['commit' => substr((string) getenv('RENDER_GIT_COMMIT'), 0, 7)]))->name('pwa.check');
Route::post('/login', [AuthController::class, 'login']);
Route::post('/login/toko', [AuthController::class, 'toko'])->middleware('throttle:login-lookup')->name('login.toko');
Route::post('/login/nama', [AuthController::class, 'lookup'])->middleware('throttle:login-lookup')->name('login.lookup');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

Route::get('/beranda/{code?}', [\App\Http\Controllers\KatalogController::class, 'show'])->name('katalog');
// Alamat lama (/katalog dan /menu) dialihkan ke /beranda supaya tautan yang sudah dibagikan tetap jalan
Route::get('/katalog/{code?}', fn ($code = null) => redirect()->route('katalog', ['code' => $code]));
Route::get('/menu/{kode?}', fn ($kode = null) => redirect()->route('katalog', ['code' => $kode]));
Route::get('/menu-img/{menu}/{slot}', [PublicOrderController::class, 'menuImage'])->whereNumber('slot')->name('menu.image');
Route::middleware(['store.route', 'throttle:300,1'])->group(function () {
    Route::get('/m/{token}', [PublicOrderController::class, 'menu'])->name('order.menu');
    Route::post('/m/{token}/ringkasan', [PublicOrderController::class, 'checkout'])->name('order.checkout');
    Route::get('/m/{token}/ringkasan', [PublicOrderController::class, 'summary'])->name('order.summary');
    Route::post('/m/{token}', [PublicOrderController::class, 'store'])->name('order.store');
    Route::get('/o/{code}', [PublicOrderController::class, 'success'])->name('order.success');

    Route::get('/bayar/{order:code}', [PaymentController::class, 'show'])->name('payment.show');
    Route::get('/bayar/{order:code}/status', [PaymentController::class, 'status'])->name('payment.status');
    Route::post('/bayar-kasir/{order:code}', [PaymentController::class, 'cash'])->name('payment.cash');
    Route::post('/batal/{order:code}', [PaymentController::class, 'cancel'])->name('payment.cancel');
});
Route::get('/sandbox/{token}', [\App\Http\Controllers\SandboxController::class, 'index'])->name('sandbox');
Route::post('/midtrans/notification', [PaymentController::class, 'notification'])->name('payment.notification');

Route::get('/shift-selesai/{shift}', [StaffController::class, 'shiftClosedPopup'])->middleware('signed')->name('shift.closedPopup');

Route::middleware(['auth', 'role:karyawan,admin'])->prefix('staff')->name('staff.')->group(function () {
    Route::get('/', [StaffController::class, 'orders'])->name('orders');
    Route::get('/orders/poll', [StaffController::class, 'poll'])->name('orders.poll');
    Route::get('/orders/cari', [StaffController::class, 'search'])->name('orders.search');
    Route::post('/orders/{order}/selesai', [StaffController::class, 'markDone'])->name('markDone');
    Route::post('/orders/{order}/lunas-cash', [StaffController::class, 'markPaidCash'])->name('markPaidCash');
    Route::post('/orders/{order}/void', [StaffController::class, 'voidOrder'])->name('void');
    Route::get('/reprint', [StaffController::class, 'reprint'])->name('reprint');
    Route::get('/print/{order}', [StaffController::class, 'print'])->name('print');
    Route::get('/print/{order}/teks', [StaffController::class, 'printText'])->name('print.text');
    Route::get('/kalkulator', fn () => view('staff.kalkulator'))->name('kalkulator');
    Route::post('/notifikasi', [NotificationController::class, 'store'])->name('notifikasi.store');
    Route::delete('/notifikasi/{notif}', [NotificationController::class, 'destroy'])->name('notifikasi.destroy');
    Route::delete('/notifikasi', [NotificationController::class, 'clear'])->name('notifikasi.clear');
    Route::post('/habis/{menu}', [StaffController::class, 'habisToggle'])->middleware('throttle:30,1')->name('habis.toggle');
    Route::get('/shift', [StaffController::class, 'shift'])->name('shift');
    Route::post('/shift/buka', [StaffController::class, 'openShift'])->name('shift.open');
    Route::post('/shift/tutup', [StaffController::class, 'closeShift'])->name('shift.close');
    Route::get('/shift/{shift}/cetak', [StaffController::class, 'printShift'])->name('shift.print');

    // Staff (grade 4) dan Admin (grade 5)
    Route::middleware('grade:4')->group(function () {
        Route::get('/selesai', fn () => redirect()->route('staff.histori', ['tab' => 'selesai']))->name('done');
        Route::get('/laporan', [AdminController::class, 'laporan'])->name('laporan');
        Route::get('/laporan/cetak', [AdminController::class, 'laporanCetak'])->name('laporan.print');
        Route::get('/histori', [AdminController::class, 'histori'])->name('histori');
        Route::get('/kode-void', [AdminController::class, 'voidCodeForm'])->name('voidcode');
        Route::post('/kode-void', [AdminController::class, 'voidCodeGenerate'])->name('voidcode.generate');
    });
});

// URL lama (sebelum Laporan/Histori/Pengaturan dipindah ke /staff)
Route::redirect('/admin/laporan', '/staff/laporan');
Route::redirect('/admin/histori', '/staff/histori');
Route::redirect('/admin/kode-void', '/staff/kode-void');

// Kelola toko sendiri: Staff (grade 4) dan Admin (grade 5). Toko aktif ditentukan akun/sesi (lihat CurrentStore).
Route::middleware(['auth', 'role:admin', 'grade:4'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/meja', [AdminController::class, 'tables'])->name('tables');
    Route::post('/meja', [AdminController::class, 'tableStore'])->name('tables.store');
    Route::put('/meja/{table}', [AdminController::class, 'tableUpdate'])->name('tables.update');
    Route::delete('/meja/{table}', [AdminController::class, 'tableDestroy'])->name('tables.destroy');
    Route::post('/meja/{table}/nonaktif', [AdminController::class, 'tableDeactivate'])->name('tables.deactivate');
    Route::get('/qr', fn () => redirect()->route('admin.tables', ['tab' => 'qr']))->name('qr');
    Route::get('/qr/print', [AdminController::class, 'qrPrint'])->name('qr.print');
    Route::get('/menu', [AdminController::class, 'menus'])->name('menus');
    Route::post('/menu', [AdminController::class, 'menuStore'])->name('menus.store');
    Route::post('/menu/{menu}/section', [AdminController::class, 'menuSection'])->name('menus.section');
    Route::put('/menu/{menu}', [AdminController::class, 'menuUpdate'])->name('menus.update');
    Route::delete('/menu/{menu}', [AdminController::class, 'menuDestroy'])->name('menus.destroy');
    Route::post('/menu/{menu}/addon-group', [AdminController::class, 'addonGroupStore'])->name('menus.addonGroup.store');
    Route::delete('/menu/addon-group/{group}', [AdminController::class, 'addonGroupDestroy'])->name('menus.addonGroup.destroy');
    Route::post('/menu/addon-group/{group}/option', [AdminController::class, 'addonOptionStore'])->name('menus.addonOption.store');
    Route::delete('/menu/addon-option/{option}', [AdminController::class, 'addonOptionDestroy'])->name('menus.addonOption.destroy');
    Route::get('/halaman-menu', [\App\Http\Controllers\KatalogController::class, 'form'])->name('katalog.form');
    Route::post('/halaman-menu', [\App\Http\Controllers\KatalogController::class, 'update'])->name('katalog.update');
    Route::post('/halaman-menu/section', [\App\Http\Controllers\KatalogController::class, 'sections'])->name('katalog.sections');
    Route::post('/halaman-menu/harga', [\App\Http\Controllers\KatalogController::class, 'toggleHarga'])->name('katalog.harga');
    Route::get('/karyawan', [AdminController::class, 'karyawan'])->name('karyawan');
    Route::post('/karyawan', [AdminController::class, 'karyawanStore'])->name('karyawan.store');
    Route::put('/karyawan/{karyawan}', [AdminController::class, 'karyawanUpdate'])->name('karyawan.update');
    Route::delete('/karyawan/{karyawan}', [AdminController::class, 'karyawanDestroy'])->name('karyawan.destroy');
    Route::get('/pengaturan', [AdminController::class, 'pengaturanForm'])->name('pengaturan');
    Route::post('/pengaturan', [AdminController::class, 'pengaturanUpdate'])->name('pengaturan.update');
    Route::get('/wa', [WaController::class, 'form'])->name('wa');
    Route::post('/wa', [WaController::class, 'update'])->name('wa.update');
    Route::post('/wa/test', [WaController::class, 'test'])->name('wa.test');
});

// Khusus Admin (grade 5, semua toko): kelola toko (dan membuat akun Admin, di menu Karyawan)
Route::middleware(['auth', 'role:admin', 'grade:5'])->prefix('admin')->name('admin.')->group(function () {
    // Toko (Admin grade 5)
    Route::get('/toko', [\App\Http\Controllers\StoreController::class, 'index'])->name('toko');
    Route::post('/toko', [\App\Http\Controllers\StoreController::class, 'store'])->name('toko.store');
    Route::put('/toko/{store}', [\App\Http\Controllers\StoreController::class, 'update'])->name('toko.update');
    Route::post('/toko/{store}/masuk', [\App\Http\Controllers\StoreController::class, 'enter'])->name('toko.enter');
});
