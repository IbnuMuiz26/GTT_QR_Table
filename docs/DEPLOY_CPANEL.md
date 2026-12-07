# Deploy ke cPanel (gttcafe.my.id)

Aplikasi ini Laravel 13 (PHP 8.3+). Panduan memakai PostgreSQL (atau MySQL dengan DB_CONNECTION=mysql) dan folder aplikasi di luar `public_html`.

## 1. Siapkan di cPanel
1. **MultiPHP Manager**: pilih domain `gttcafe.my.id`, set PHP ke **8.5** (atau 8.3/8.4), simpan.
2. **Select PHP Version > Extensions**: aktifkan `pdo_pgsql, mbstring, openssl, tokenizer, xml, ctype, json, bcmath, fileinfo, gd, zip, intl, curl`.
3. **PostgreSQL Databases**: buat database dan user, beri **ALL PRIVILEGES**. Catat nama lengkapnya (berawalan nama akun cPanel, mis. `akun_gtt`).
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

## Tanpa Terminal (cPanel Jupiter tanpa menu Terminal)
Dipakai kalau menu Terminal tidak ada. Semua dikerjakan lewat File Manager dan Cron Jobs.

1. **Kode aplikasi** (pilih salah satu):
   - **Zip:** File Manager > buka `/home/gttcafe` > *Upload* `gtt_app.zip` > klik kanan > *Extract* di `/home/gttcafe` (hasilnya folder `gtt_app`).
   - **Git:** cPanel > *Git Version Control* > *Create*. Clone URL `https://IbnuMuiz26:TOKEN@github.com/IbnuMuiz26/GTT_QR_Table.git`, Repository Path `/home/gttcafe/gtt_app`; setelah jadi, *Manage* > pilih branch `deploy/cpanel`.
2. **Berkas isian:** File Manager > *New File* `/home/gttcafe/gtt_deploy.env` (di luar `public_html`), isi dari `deploy/cpanel/gtt_deploy.env.example`: nama/user/password database, kunci Midtrans, dan NIK/nama/password Admin pertama (6 digit angka). Isi `LINK_PUBLIC=1` bila Document Root tidak bisa diubah.
3. **Jalankan sekali lewat Cron Jobs:** pilih menit satu atau dua menit dari sekarang (kolom lain `*`), command:
   ```
   /bin/bash /home/gttcafe/gtt_app/deploy/cpanel/deploy.sh --noninteractive >> /home/gttcafe/gtt_deploy.log 2>&1
   ```
4. **Baca hasilnya:** File Manager > buka `/home/gttcafe/gtt_deploy.log`. Sukses bila ada tulisan `Selesai`. Berkas `gtt_deploy.env` terhapus otomatis (berisi password). **Hapus entri cron** setelah itu.
5. **Urutan PHP dan Document Root:** ubah Document Root dulu (atau pakai `LINK_PUBLIC=1`), baru set versi PHP 8.5 di *MultiPHP Manager* untuk domain, karena cPanel menulis pengaturan PHP ke `.htaccess` di folder Document Root.
6. Buka `https://gttcafe.my.id/up` dan `/login`.

Update berikutnya: unggah zip baru atau *Git Version Control > Update from Remote*, lalu buat `gtt_deploy.env` lagi (minimal `DB_*` boleh kosong karena `.env` sudah ada) dan jalankan cron satu kali dengan `--noninteractive --pull` untuk Git, atau `--noninteractive` untuk zip.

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

## public_html berupa folder asli (tanpa symlink)

Jika hosting tidak menjalankan PHP lewat symlink: buat `public_html` sebagai folder, salin isi `public/` ke dalamnya, lalu ubah `__DIR__.'/../` di `index.php` menjadi path absolut app. Setelah itu `deploy.sh` otomatis menyalin ulang `public/` tiap deploy (dan memperbaiki `index.php` serta tautan `storage`) selama `index.php` di `public_html` sudah menunjuk ke folder app ini. Jangan pakai `LINK_PUBLIC=1` pada setup ini.
