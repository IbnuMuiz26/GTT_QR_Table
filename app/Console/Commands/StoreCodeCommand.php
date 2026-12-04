<?php

namespace App\Console\Commands;

use App\Models\Store;
use App\Support\StoreCode;
use Illuminate\Console\Command;
use InvalidArgumentException;

class StoreCodeCommand extends Command
{
    protected $signature = 'store:code {code? : Kode toko baru yang ingin dibuat (2-6 huruf/angka)} {--name= : Nama toko baru}';
    protected $description = 'Lihat daftar toko, atau buat toko baru. Ubah kode/data toko lewat menu Toko di Admin.';

    public function handle(): int
    {
        $new = $this->argument('code');

        if ($new === null) {
            $this->table(['ID', 'Kode', 'Nama', 'Aktif'], Store::orderBy('id')->get()->map(fn ($s) => [$s->id, $s->code, $s->name, $s->is_active ? 'ya' : 'tidak'])->all());
            return self::SUCCESS;
        }

        try {
            $code = StoreCode::normalize($new);
        } catch (InvalidArgumentException $e) {
            $this->error($e->getMessage());
            return self::FAILURE;
        }
        if (Store::byCode($code)) {
            $this->error("Toko dengan kode $code sudah ada.");
            return self::FAILURE;
        }
        Store::create(['code' => $code, 'name' => $this->option('name') ?: $code, 'is_active' => true]);
        $this->info("Toko dibuat: $code");
        return self::SUCCESS;
    }
}
