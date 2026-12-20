<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('soal', function (Blueprint $table) {
            $table->bigIncrements('id_soal');
            $table->unsignedBigInteger('id_mapel');
            $table->foreign('id_mapel')->references('id_mapel')->on('mata_pelajaran')->cascadeOnDelete();
            $table->unsignedBigInteger('id_topik')->nullable();
            $table->foreign('id_topik')->references('id_topik')->on('topik')->cascadeOnDelete();
            $table->enum('tipe', ['pilihan_ganda','benar_salah','isian','uraian']);
            $table->text('pernyataan');
            $table->integer('versi')->default(1);
            $table->enum('status', ['aktif','arsip']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('soal');
    }
};
