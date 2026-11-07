<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void {
        Schema::create('notifications_app', function (Blueprint $t) {
            $t->id();
            $t->string('title');
            $t->text('message');
            $t->unsignedBigInteger('created_by');
            $t->timestamps();
        });

        // Grade baru: 3 = Kasir, 4 = Staff (akses disamakan admin untuk sekarang), 5 = Admin
        DB::table('users')->where('role', 'admin')->update(['grade' => 5]);
        DB::table('users')->where('role', 'karyawan')->update(['grade' => 3]);
    }
    public function down(): void {
        Schema::dropIfExists('notifications_app');
    }
};
