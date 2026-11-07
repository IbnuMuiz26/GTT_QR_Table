<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('shifts', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('opened_by');
            $t->timestamp('opened_at');
            $t->unsignedBigInteger('closed_by')->nullable();
            $t->timestamp('closed_at')->nullable();
            $t->text('notes')->nullable();
            $t->string('status')->default('open');
            $t->timestamps();
        });
        Schema::table('orders', function (Blueprint $t) {
            $t->string('payment_method')->nullable();
            $t->timestamp('paid_at')->nullable();
            $t->unsignedBigInteger('shift_id')->nullable();
            $t->unsignedBigInteger('cashier_id')->nullable();
        });
    }
    public function down(): void {
        Schema::table('orders', fn (Blueprint $t) => $t->dropColumn(['payment_method','paid_at','shift_id','cashier_id']));
        Schema::dropIfExists('shifts');
    }
};
