<?php

return [
    /*
    | Kode toko/cabang (2-6 huruf/angka, otomatis huruf besar). Diatur SEKALI saat instalasi
    | lewat env STORE_CODE. Setelah migrasi pertama, kode dikunci di tabel settings dan env yang
    | berbeda diabaikan (lihat App\Support\StoreCode). Ubah dengan: php artisan store:code KODE --force
    | Default GTT1 = toko yang sekarang berjalan, jadi update tanpa env tetap aman.
    */
    'code' => env('STORE_CODE', 'GTT1'),
];
