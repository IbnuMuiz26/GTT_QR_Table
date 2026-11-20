<?php

namespace App\Console\Commands;

use App\Support\StoreCode;
use Illuminate\Console\Command;
use InvalidArgumentException;

class StoreCodeCommand extends Command
{
    protected $signature = 'store:code {code? : Kode toko baru (2-6 huruf/angka)} {--force : Izinkan mengganti kode yang sudah terkunci}';
    protected $description = 'Lihat atau atur kode toko/cabang';

    public function handle(): int
    {
        $locked = StoreCode::locked();
        $new = $this->argument('code');

        if ($new === null) {
            $this->line($locked ? "Kode toko: $locked" : 'Kode toko belum terkunci (akan diambil dari STORE_CODE saat migrasi/boot pertama).');
            return self::SUCCESS;
        }

        try {
            $code = StoreCode::normalize($new);
        } catch (InvalidArgumentException $e) {
            $this->error($e->getMessage());
            return self::FAILURE;
        }

        if ($locked && $locked !== $code && !$this->option('force')) {
            $this->error("Kode toko sudah terkunci: $locked. Pakai --force untuk menggantinya ke $code (pesanan lama tetap berkode $locked).");
            return self::FAILURE;
        }

        StoreCode::set($code);
        $this->info("Kode toko diatur: $code");
        return self::SUCCESS;
    }
}
