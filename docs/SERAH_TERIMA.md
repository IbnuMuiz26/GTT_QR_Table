# Dokumentasi Serah Terima: GTT QR Table (Gerobak TITIKTEMU)

Aplikasi pemesanan lewat QR meja dengan pembayaran QRIS (Midtrans) dan kasir. Dokumen ini tidak berisi password atau kunci apa pun. Semua rahasia diserahkan terpisah dan lewat jalur aman.

## 1. Ringkasan sistem

| Bagian | Keterangan |
|---|---|
| Domain | `https://gttcafe.my.id` |
| Hosting | cPanel (PHP 8.5, ea-php85) |
| Aplikasi | Laravel 13, Blade + Alpine.js + Tailwind |
| Database | PostgreSQL `gttcafe_core` (dibuat di cPanel) |
| Pembayaran | Midtrans QRIS (mode sandbox sampai kunci production diisi) |
| Kode toko | `GTT1` (diatur di `.env` sebagai `STORE_CODE`) |
| Repo | github.com/IbnuMuiz26/GTT_QR_Table (branch `main`) |

Lokasi di server (`/home/gttcafe`):
- `gtt_app/` : kode aplikasi (hasil clone Git, berisi `.env` dan `storage`).
- `public_html/` : folder web. Salinan isi `gtt_app/public` dengan path `index.php` yang menunjuk ke `gtt_app`.

## 2. Alur update aplikasi

1. Kode diubah di branch fitur, lalu digabung ke `main`.
2. cPanel → Git Version Control → `gtt_app` → **Update from Remote**. Repo private tidak bisa ditarik lewat HTTPS. Buka repo jadi Public sebentar, lalu kembalikan ke Private, atau pakai upload zip.
3. Buat file `~/gtt_deploy.env` (contoh di `deploy/cpanel/gtt_deploy.env.example`), lalu jalankan `deploy/cpanel/deploy.sh --noninteractive` lewat Cron Jobs. File env dihapus otomatis setelah sukses.
4. Deploy otomatis menjalankan migrasi dan cache, lalu menyalin `public/` ke `public_html`.

Aturan penting:
- Jangan pakai `LINK_PUBLIC=1` pada setup ini.
- Jangan isi `SOURCE_DB_URL` (itu menimpa data dengan data dari database lama).
- Path app di `index.php` bersifat tetap. Jangan pindahkan atau ganti nama `gtt_app`.

## 3. Konfigurasi `.env` yang perlu diperhatikan

- `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://gttcafe.my.id`
- `DB_*` : koneksi PostgreSQL cPanel.
- `MIDTRANS_SERVER_KEY`, `MIDTRANS_CLIENT_KEY`, `MIDTRANS_IS_PRODUCTION` : harus dari akun Midtrans milik owner. Notification URL di dashboard Midtrans: `https://gttcafe.my.id/midtrans/notification`.
- `STORE_CODE=GTT1`

## 4. Checklist serah terima (urutan disarankan)

1. Buat akun owner di aplikasi (menu Karyawan) dan pastikan bisa login.
2. Ganti `ADMIN_NIK` dan `ADMIN_PASSWORD`, atau nonaktifkan akun admin awal.
3. Isi kunci Midtrans milik owner dan pasang notification URL.
4. Ganti `APP_KEY` (semua sesi login akan keluar).
5. Ganti password database di cPanel dan `.env` secara bersamaan.
6. Domain: ganti email registrant dan kontak di registrar. Ganti juga email kontak dan password cPanel, email notifikasi Cron, dan email notifikasi SSL.
7. Transfer kepemilikan repo GitHub ke owner. Revoke semua token pribadi.
8. Hapus layanan lama: project Neon dan service Render.
9. Bersihkan di `/home/gttcafe`: `gtt_app_lama`, `public_html.bak.*`, `gtt_app.zip`, `deploy.sh`, `gtt_deploy.log`, `cron_out.txt`, serta `gtt_deploy.env` bila masih ada.
10. Pengaturan WA (menu Atur WA): nomor dan template milik owner.

## 5. Masalah yang sudah pernah terjadi

- **404 pada semua halaman PHP, file statis normal:** server tidak menjalankan PHP lewat symlink `public_html`. Solusinya `public_html` berupa folder asli (lihat bagian 2 dan `docs/DEPLOY_CPANEL.md`).
- **Menu dan meja kosong:** import data tidak jalan. Penyebabnya `SOURCE_DB_URL` terpotong di shell. Nilai berisi `&`, `$`, atau `!` harus diberi tanda kutip tunggal.
- **Gambar menu tidak tampil (hanya satu yang muncul):** hanya gambar yang diunggah setelah migrasi ke database yang tersimpan di tabel `menu_images`. Gambar lama masih berupa file `/storage/menus/*.jpg`. Perbaikan: salin file ke `gtt_app/storage/app/public/menus`, atau unggah ulang lewat Admin → Menu (otomatis tersimpan di database).
- **Repo private tidak bisa di-Update from Remote:** lihat bagian 2.

## 6. Hal yang masih terbuka

- Kunci Midtrans production belum diisi (masih sandbox).
- Gambar menu lama (26 dari 27 menu) perlu dipulihkan atau diunggah ulang.
- Pastikan repo kembali Private setelah update.
