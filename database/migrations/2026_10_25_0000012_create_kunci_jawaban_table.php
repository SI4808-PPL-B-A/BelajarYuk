<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kunci_jawaban', function (Blueprint $table) {
            $table->bigIncrements('id_kunci');
            $table->unsignedBigInteger('id_soal');
            $table->foreign('id_soal')->references('id_soal')->on('soal')->cascadeOnDelete();
            $table->text('jawaban_benar');
            $table->text('pembahasan')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kunci_jawaban');
    }
};
