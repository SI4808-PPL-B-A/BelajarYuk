<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mata_pelajaran', function (Blueprint $table) {
            $table->bigIncrements('id_mapel');
            $table->string('kode')->unique();
            $table->string('nama');
            $table->unsignedBigInteger('id_jenjang');
            $table->foreign('id_jenjang')->references('id_jenjang')->on('jenjang_pendidikan')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mata_pelajaran');
    }
};
