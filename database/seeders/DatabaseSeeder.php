<?php
namespace Database\Seeders;
use App\Models\{DiningTable, Menu, User};
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
class DatabaseSeeder extends Seeder {
    public function run(): void {
        User::forceCreate(['name' => 'Admin', 'email' => '10000001', 'password' => Hash::make('123456'), 'role' => 'admin']);
        User::forceCreate(['name' => 'Karyawan', 'email' => '10000002', 'password' => Hash::make('123456'), 'role' => 'karyawan']);
        foreach (['Meja 1', 'Meja 2', 'Meja 3'] as $n) DiningTable::create(['name' => $n, 'token' => Str::random(24)]);
        foreach ([['Nasi Goreng', 'Makanan', 20000], ['Mie Ayam', 'Makanan', 18000], ['Es Teh', 'Minuman', 5000], ['Kopi Susu', 'Minuman', 15000]] as [$n, $c, $p])
            Menu::create(['name' => $n, 'category' => $c, 'price' => $p]);
    }
}
