<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pesan_pribadi', function (Blueprint $table) {
            $table->bigIncrements('id_pesan');
            $table->unsignedBigInteger('id_percakapan');
            $table->foreign('id_percakapan')->references('id_percakapan')->on('percakapan_pribadi')->cascadeOnDelete();
            $table->unsignedBigInteger('id_pengguna_pengirim');
            $table->foreign('id_pengguna_pengirim')->references('id_pengguna')->on('pengguna')->cascadeOnDelete();
            $table->text('isi');
            $table->timestamp('waktu_kirim')->nullable();
            $table->timestamp('dibaca_pada')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pesan_pribadi');
    }
};
