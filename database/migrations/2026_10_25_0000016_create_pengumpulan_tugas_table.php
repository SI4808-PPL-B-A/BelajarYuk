<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pengumpulan_tugas', function (Blueprint $table) {
            $table->bigIncrements('id_pengumpulan');
            $table->unsignedBigInteger('id_tugas');
            $table->foreign('id_tugas')->references('id_tugas')->on('tugas')->cascadeOnDelete();
            $table->unsignedBigInteger('id_siswa');
            $table->foreign('id_siswa')->references('id_siswa')->on('siswa')->cascadeOnDelete();
            $table->text('isi_teks')->nullable();
            $table->string('path_berkas')->nullable();
            $table->integer('versi')->default(1);
            $table->dateTime('waktu_kirim')->nullable();
            $table->enum('status', ['draf','terkirim','tepat_waktu','terlambat']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengumpulan_tugas');
    }
};
