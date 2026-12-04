<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ImportDataCommand extends Command
{
    protected $signature = 'data:import {--url= : URL koneksi database sumber (atau env SOURCE_DB_URL)} {--sqlite= : Pakai berkas SQLite sebagai sumber (bukan URL)} {--force : Timpa data yang sudah ada di database ini}';
    protected $description = 'Salin data aplikasi (toko, akun, menu, meja, pesanan, shift, pengaturan) dari database sumber ke database ini.';

    /** Urutan aman terhadap foreign key. Sesi, cache, antrean, dan migrasi sengaja tidak disalin. */
    private const TABLES = [
        'stores', 'users', 'dining_tables', 'menus', 'menu_images', 'menu_addon_groups', 'menu_addon_options',
        'orders', 'order_items', 'shifts', 'notifications_app', 'settings',
    ];

    public function handle(): int
    {
        $url = $this->option('url') ?: env('SOURCE_DB_URL');
        if ($sqlite = $this->option('sqlite')) {
            config(['database.connections.source' => ['driver' => 'sqlite', 'database' => $sqlite, 'prefix' => '', 'foreign_key_constraints' => false]]);
        } elseif ($url) {
            config(['database.connections.source' => ['driver' => 'pgsql', 'url' => $url, 'sslmode' => 'require', 'prefix' => '', 'search_path' => 'public']]);
        } else {
            $this->error('URL database sumber belum diisi (SOURCE_DB_URL).');
            return self::FAILURE;
        }

        try {
            DB::connection('source')->getPdo();
        } catch (\Throwable $e) {
            $this->error('Tidak bisa terhubung ke database sumber: ' . preg_replace('~://[^@\s]*@~', '://***@', $e->getMessage()));
            return self::FAILURE;
        }

        $target = DB::connection();
        if (! $this->option('force')) {
            foreach (['orders', 'menus'] as $t) {
                if ($target->table($t)->exists()) {
                    $this->error("Tabel $t di database ini sudah berisi data. Jalankan dengan --force untuk menimpa.");
                    return self::FAILURE;
                }
            }
        }

        $counts = [];
        $target->transaction(function () use ($target, &$counts) {
            foreach (array_reverse(self::TABLES) as $t) {
                $target->table($t)->delete();
            }
            foreach (self::TABLES as $t) {
                $src = DB::connection('source');
                if (! Schema::connection('source')->hasTable($t)) {
                    $counts[$t] = 'tidak ada di sumber';
                    continue;
                }
                $cols = array_values(array_intersect(Schema::connection('source')->getColumnListing($t), Schema::getColumnListing($t)));
                $n = 0;
                $order = in_array('id', $cols, true) ? 'id' : $cols[0];
                $src->table($t)->orderBy($order)->select($cols)->chunk(200, function ($rows) use ($target, $t, &$n) {
                    $target->table($t)->insert($rows->map(fn ($r) => (array) $r)->all());
                    $n += $rows->count();
                });
                $counts[$t] = $n;
            }
        });

        if ($target->getDriverName() === 'pgsql') {
            foreach (self::TABLES as $t) {
                if (Schema::hasColumn($t, 'id')) {
                    $target->statement("select setval(pg_get_serial_sequence('\"$t\"', 'id'), coalesce(max(id), 1), max(id) is not null) from \"$t\"");
                }
            }
        }

        $this->table(['Tabel', 'Baris disalin'], collect($counts)->map(fn ($v, $k) => [$k, $v])->values()->all());
        $this->info('Selesai. Login memakai akun yang ada di database sumber.');
        return self::SUCCESS;
    }
}
