# QR Order (Laravel 11)

1. `composer create-project laravel/laravel qr-order && cd qr-order`
2. Copy semua isi folder ini ke project (timpa file yang sama: routes/web.php, DatabaseSeeder.php).
3. Set `.env` (DB, `APP_URL` = domain asli supaya QR benar, `APP_NAME`).
4. Di `bootstrap/app.php`, dalam `->withMiddleware(...)` tambahkan:
   `$middleware->alias(['role' => \App\Http\Middleware\RoleMiddleware::class]);`
5. `php artisan migrate --seed` lalu `php artisan serve`

Login pakai NIK (8 digit) + password (6 digit angka).
Login awal (GANTI!): admin 10000001 / 123456, karyawan 10000002 / 123456

- Pelanggan: scan QR -> `/m/{token}`
- Karyawan: `/staff` (auto refresh 15 dtk), `/staff/selesai`, `/staff/reprint` (input kode + LOV)
- Admin: `/admin/meja`, `/admin/qr` (cetak QR), `/admin/menu`

## Kode toko (multi-cabang)
- Atur `STORE_CODE` (2-6 huruf/angka, default `GTT`) di env **sekali saat instalasi/update**. Migrasi mengunci kode itu di tabel `settings` dan memberi kode yang sama ke data lama (`orders.store_code`, `shifts.store_code`).
- Kode pesanan baru berawalan kode toko, contoh `GTT261120ABCD`. Pesanan lama tetap `ORD...`.
- Lihat/ganti: `php artisan store:code` / `php artisan store:code GTT02 --force` (data lama tidak berubah).
- Cabang baru = instalasi baru dengan `STORE_CODE` berbeda (mis. `GTT02`) dan database sendiri.
- Rollback: `php artisan migrate:rollback --step=1` lalu `git revert`.
