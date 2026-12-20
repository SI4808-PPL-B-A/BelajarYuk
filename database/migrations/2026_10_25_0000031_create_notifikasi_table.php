<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notifikasi', function (Blueprint $table) {
            $table->bigIncrements('id_notifikasi');
            $table->unsignedBigInteger('id_penerima');
            $table->foreign('id_penerima')->references('id_pengguna')->on('pengguna')->cascadeOnDelete();
            $table->string('tipe');
            $table->text('isi');
            $table->timestamp('dikirim_pada')->nullable();
            $table->timestamp('dibaca_pada')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notifikasi');
    }
};
