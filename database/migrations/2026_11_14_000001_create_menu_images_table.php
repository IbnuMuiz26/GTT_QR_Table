<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('menu_images', function (Blueprint $t) {
            $t->id();
            $t->foreignId('menu_id')->constrained()->cascadeOnDelete();
            $t->unsignedTinyInteger('slot'); // 1 = gambar utama, 2 = gambar kedua
            $t->string('mime', 40)->default('image/jpeg');
            $t->longText('data'); // base64
            $t->timestamps();
            $t->unique(['menu_id', 'slot']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('menu_images');
    }
};
