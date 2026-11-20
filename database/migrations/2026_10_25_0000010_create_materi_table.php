<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('materi', function (Blueprint $table) {
            $table->bigIncrements('id_materi');
            $table->unsignedBigInteger('id_topik');
            $table->foreign('id_topik')->references('id_topik')->on('topik')->cascadeOnDelete();
            $table->unsignedBigInteger('id_pengajar')->nullable();
            if (Schema::hasTable('pengajar')) {
                $table->foreign('id_pengajar')->references('id_pengajar')->on('pengajar')->cascadeOnDelete();
            }
            $table->enum('tipe', ['pdf','video','teks']);
            $table->string('judul');
            $table->text('isi_teks')->nullable();
            $table->string('tautan')->nullable();
            $table->string('path_berkas')->nullable();
            $table->timestamp('unggah_pada')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('materi');
    }
};
