<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('jawaban_kuis', function (Blueprint $table) {
            $table->bigIncrements('id_jawaban');
            $table->unsignedBigInteger('id_kuis');
            $table->foreign('id_kuis')->references('id_kuis')->on('kuis')->cascadeOnDelete();
            $table->unsignedBigInteger('id_siswa');
            $table->foreign('id_siswa')->references('id_siswa')->on('siswa')->cascadeOnDelete();
            $table->unsignedBigInteger('id_soal');
            $table->foreign('id_soal')->references('id_soal')->on('soal')->cascadeOnDelete();
            $table->text('pilihan_terpilih')->nullable();
            $table->decimal('skor', 5, 2)->nullable();
            $table->text('penilaian')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('jawaban_kuis');
    }
};
