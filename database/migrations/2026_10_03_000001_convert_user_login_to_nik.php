<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Login pakai NIK 8 digit (disimpan di kolom `email`).
 * Akun lama yang username-nya bukan 8 digit angka diberi NIK otomatis:
 * '1' + id (7 digit, nol di depan), mis. id 1 => 10000001.
 * Password lama TIDAK diubah; ganti lewat menu Karyawan.
 */
return new class extends Migration {
    public function up(): void
    {
        $taken = DB::table('users')->pluck('email')->all();

        foreach (DB::table('users')->orderBy('id')->get(['id', 'email']) as $u) {
            if (preg_match('/^\d{8}$/', (string) $u->email)) continue;

            $nik = '1' . str_pad((string) $u->id, 7, '0', STR_PAD_LEFT);
            while (in_array($nik, $taken, true)) {
                $nik = (string) ((int) $nik + 1);
            }
            DB::table('users')->where('id', $u->id)->update(['email' => $nik]);
            $taken[] = $nik;
        }
    }

    public function down(): void
    {
        // tidak bisa dikembalikan (username lama tidak disimpan)
    }
};
