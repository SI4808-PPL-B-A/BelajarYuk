<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bab', function (Blueprint $table) {
            $table->id('id_bab');
            // FK ke mata_pelajaran (PBI-05) ditambahkan setelah tabel tersebut ada.
            $table->unsignedBigInteger('id_mapel')->index();
            $table->string('judul');
            $table->unsignedInteger('urutan')->default(1);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bab');
    }
};

