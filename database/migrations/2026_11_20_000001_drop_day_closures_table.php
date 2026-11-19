<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Fitur EOD sudah dihapus; tabel penutupan hari tidak dipakai lagi.
return new class extends Migration {
    public function up(): void {
        Schema::dropIfExists('day_closures');
    }
    public function down(): void {
        Schema::create('day_closures', function (Blueprint $t) {
            $t->id();
            $t->date('closed_date')->unique();
            $t->unsignedBigInteger('closed_by');
            $t->timestamp('closed_at');
            $t->text('notes')->nullable();
            $t->timestamps();
        });
    }
};
