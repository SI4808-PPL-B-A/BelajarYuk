<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('testimoni', function (Blueprint $table) {
            $table->bigIncrements('id_testimoni');
            $table->unsignedBigInteger('id_pengguna');
            $table->foreign('id_pengguna')->references('id_pengguna')->on('pengguna')->cascadeOnDelete();
            $table->text('ulasan');
            $table->tinyInteger('rating')->nullable();
            $table->enum('status_moderasi', ['menunggu','disetujui','ditolak']);
            $table->timestamp('tayang_pada')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('testimoni');
    }
};
