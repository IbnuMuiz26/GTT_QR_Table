<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

class CreateAdminCommand extends Command
{
    protected $signature = 'admin:create {--nik= : NIK 8 digit} {--name= : Nama} {--if-none : Lewati bila sudah ada Admin (grade 5)}';
    protected $description = 'Buat akun Admin (grade 5, akses semua toko). Dipakai untuk akun pertama di instalasi baru.';

    public function handle(): int
    {
        if ($this->option('if-none') && User::where('grade', '>=', 5)->exists()) {
            $this->info('Admin sudah ada, dilewati.');
            return self::SUCCESS;
        }

        $nik = (string) ($this->option('nik') ?: $this->ask('NIK Admin (8 digit angka)'));
        if (!preg_match('/^\d{8}$/', $nik)) { $this->error('NIK harus 8 digit angka.'); return self::FAILURE; }
        if (User::where('email', $nik)->exists()) { $this->error("NIK $nik sudah dipakai."); return self::FAILURE; }

        $name = trim((string) ($this->option('name') ?: $this->ask('Nama Admin', 'Admin')));
        if ($name === '') { $this->error('Nama wajib diisi.'); return self::FAILURE; }

        // Mode tanpa Terminal (cron): password dari variabel lingkungan ADMIN_PASSWORD
        $fromEnv = getenv('ADMIN_PASSWORD');
        $pw = $fromEnv !== false && $fromEnv !== '' ? (string) $fromEnv : (string) $this->secret('Password (6 digit angka)');
        if (!preg_match('/^\d{6}$/', $pw)) { $this->error('Password harus 6 digit angka.'); return self::FAILURE; }
        if (($fromEnv === false || $fromEnv === '') && $pw !== (string) $this->secret('Ulangi password')) { $this->error('Password tidak sama.'); return self::FAILURE; }

        User::forceCreate(['name' => $name, 'email' => $nik, 'password' => Hash::make($pw), 'role' => 'admin', 'grade' => 5, 'store_id' => null]);
        $this->info("Admin dibuat. Login dengan NIK $nik dan kode toko GTT1.");
        return self::SUCCESS;
    }
}
