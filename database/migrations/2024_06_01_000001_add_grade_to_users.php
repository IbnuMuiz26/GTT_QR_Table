<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void {
        Schema::table('users', function (Blueprint $t) {
            $t->unsignedTinyInteger('grade')->nullable();
        });
        DB::table('users')->where('role', 'admin')->update(['grade' => 4]);
        DB::table('users')->where('role', 'karyawan')->update(['grade' => 3]);
    }
    public function down(): void {
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn('grade'));
    }
};
