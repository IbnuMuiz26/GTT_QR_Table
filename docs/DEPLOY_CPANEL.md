# Deploy ke cPanel (gttcafe.my.id)

Aplikasi ini Laravel 13 (PHP 8.3+). Panduan memakai MySQL dan folder aplikasi di luar `public_html`.

## 1. Siapkan di cPanel
1. **MultiPHP Manager**: pilih domain `gttcafe.my.id`, set PHP ke **8.5** (atau 8.3/8.4), simpan.
2. **Select PHP Version > Extensions**: aktifkan `pdo_mysql, mbstring, openssl, tokenizer, xml, ctype, json, bcmath, fileinfo, gd, zip, intl, curl`.
3. **MySQL Database Wizard**: buat database dan user, beri **ALL PRIVILEGES**. Catat nama lengkapnya (berawalan nama akun cPanel, mis. `akun_gtt`).
4. **SSL/TLS Status**: jalankan AutoSSL agar `https://gttcafe.my.id` aktif (wajib untuk QRIS dan aplikasi terpasang).

## 2. Ambil kode dan jalankan skrip
Buka **Terminal** di cPanel:
```bash
cd ~
git clone https://github.com/IbnuMuiz26/GTT_QR_Table.git gtt_app   # repo privat: pakai token GitHub sebagai password
cd gtt_app
git checkout main
bash deploy/cpanel/deploy.sh
```
Skrip menanyakan URL, nama/user/password database, dan kunci Midtrans, lalu menginstal dependensi, membuat `.env` dan `APP_KEY`, menjalankan migrasi, meminta NIK, nama, dan password **Admin pertama**, lalu menyiapkan cache.

## 3. Arahkan domain ke folder `public`
**Cara A (disarankan):** cPanel > **Domains** > *Manage* pada `gttcafe.my.id` > ubah **Document Root** menjadi `gtt_app/public`.

**Cara B (kalau Document Root tidak bisa diubah):**
```bash
cd ~
mv public_html public_html.bak
ln -s ~/gtt_app/public public_html
```

Cek: buka `https://gttcafe.my.id/up` (harus tampil OK) lalu `https://gttcafe.my.id/login`.

## 4. Setelah pindah
- **Midtrans**: ubah URL notifikasi pembayaran ke `https://gttcafe.my.id/midtrans/notification`.
- **Fonnte/WhatsApp**: token disimpan per toko di menu *Atur WA*; isi ulang di database baru.
- **Perangkat toko**: buka domain baru, atur kode toko (**GTT1**) di halaman login, lalu pasang ulang aplikasi (PWA).
- **Data lama**: database baru mulai kosong; hanya toko GTT1 dan Admin pertama yang ada. Menu, meja, dan akun karyawan perlu dibuat ulang, atau minta saya buatkan ekspor/impor data. Jangan menjalankan `db:seed`: seeder hanya data contoh dengan password lemah (123456).

## 5. Update berikutnya
```bash
cd ~/gtt_app && bash deploy/cpanel/deploy.sh --pull
```

## Masalah umum
- **500 / halaman kosong**: lihat `storage/logs/laravel.log`; pastikan `storage` dan `bootstrap/cache` bisa ditulis (`chmod -R 775`).
- **Composer gagal karena versi PHP**: jalankan `COMPOSER_FLAGS="--ignore-platform-req=php" bash deploy/cpanel/deploy.sh` hanya bila pesannya soal batas versi PHP.
- **Memori composer habis**: jalankan `COMPOSER_MEMORY_LIMIT=-1 bash deploy/cpanel/deploy.sh`.
- **`.env` berubah tapi tidak terbaca**: jalankan `php artisan config:clear` lalu `php artisan config:cache`.
