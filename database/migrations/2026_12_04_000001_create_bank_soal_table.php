<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bank_soal', function (Blueprint $table) {
            $table->bigIncrements('id_bank_soal');
            $table->string('nama');
            $table->unsignedBigInteger('id_mapel');
            $table->foreign('id_mapel')->references('id_mapel')->on('mata_pelajaran')->cascadeOnDelete();
            $table->string('jenjang');
            $table->enum('tingkat_kesulitan', ['mudah', 'menengah', 'sulit']);
            $table->text('deskripsi')->nullable();
            $table->timestamps();
        });

        Schema::table('soal', function (Blueprint $table) {
            $table->unsignedBigInteger('id_bank_soal')->nullable();
            $table->foreign('id_bank_soal')->references('id_bank_soal')->on('bank_soal')->cascadeOnDelete();
            $table->text('opsi_a')->nullable();
            $table->text('opsi_b')->nullable();
            $table->text('opsi_c')->nullable();
            $table->text('opsi_d')->nullable();
            $table->unsignedInteger('bobot')->default(10);
        });
    }

    public function down(): void
    {
        Schema::table('soal', function (Blueprint $table) {
            $table->dropForeign(['id_bank_soal']);
            $table->dropColumn(['id_bank_soal', 'opsi_a', 'opsi_b', 'opsi_c', 'opsi_d', 'bobot']);
        });

        Schema::dropIfExists('bank_soal');
    }
};
