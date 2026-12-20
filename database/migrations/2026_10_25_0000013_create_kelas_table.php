<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kelas', function (Blueprint $table) {
            $table->bigIncrements('id_kelas');
            $table->string('nama');
            $table->unsignedBigInteger('id_mapel');
            $table->foreign('id_mapel')->references('id_mapel')->on('mata_pelajaran')->cascadeOnDelete();
            $table->unsignedBigInteger('id_pengajar');
            $table->foreign('id_pengajar')->references('id_pengajar')->on('pengajar')->cascadeOnDelete();
            $table->string('tahun_ajaran');
            $table->integer('kuota')->default(30);
            $table->boolean('status_aktif')->default(true);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kelas');
    }
};
