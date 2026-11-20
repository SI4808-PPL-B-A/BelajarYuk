<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('percakapan_pribadi', function (Blueprint $table) {
            $table->bigIncrements('id_percakapan');
            $table->unsignedBigInteger('id_siswa');
            $table->foreign('id_siswa')->references('id_siswa')->on('siswa')->cascadeOnDelete();
            $table->unsignedBigInteger('id_pengajar');
            $table->foreign('id_pengajar')->references('id_pengajar')->on('pengajar')->cascadeOnDelete();
            $table->enum('status', ['terbuka','tertutup']);
            $table->timestamp('terbuka_pada')->nullable();
            $table->timestamp('tertutup_pada')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('percakapan_pribadi');
    }
};
