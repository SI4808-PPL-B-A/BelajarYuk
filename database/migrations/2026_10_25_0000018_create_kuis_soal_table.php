<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kuis_soal', function (Blueprint $table) {
            $table->unsignedBigInteger('id_kuis');
            $table->foreign('id_kuis')->references('id_kuis')->on('kuis')->cascadeOnDelete();
            $table->unsignedBigInteger('id_soal');
            $table->foreign('id_soal')->references('id_soal')->on('soal')->cascadeOnDelete();
            $table->integer('bobot')->default(1);
            $table->integer('urutan')->default(1);
            $table->primary(['id_kuis', 'id_soal']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kuis_soal');
    }
};
