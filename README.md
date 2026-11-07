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
