<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bab', function (Blueprint $table) {
            $table->bigIncrements('id_bab');
            $table->unsignedBigInteger('id_mapel');
            if (Schema::hasTable('mata_pelajaran')) {
                $table->foreign('id_mapel')->references('id_mapel')->on('mata_pelajaran')->cascadeOnDelete();
            }
            $table->string('judul');
            $table->integer('urutan')->default(1);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bab');
    }
};
