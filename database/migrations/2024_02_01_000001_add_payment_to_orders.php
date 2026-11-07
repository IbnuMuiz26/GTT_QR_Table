<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::table('orders', function (Blueprint $t) {
            $t->string('payment_status')->default('unpaid')->after('status');
            $t->string('midtrans_order_id')->nullable()->after('payment_status');
            $t->text('payment_qr_url')->nullable()->after('midtrans_order_id');
        });
    }
    public function down(): void {
        Schema::table('orders', fn (Blueprint $t) => $t->dropColumn(['payment_status','midtrans_order_id','payment_qr_url']));
    }
};
