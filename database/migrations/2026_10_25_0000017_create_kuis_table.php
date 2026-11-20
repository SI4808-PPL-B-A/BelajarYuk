<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kuis', function (Blueprint $table) {
            $table->bigIncrements('id_kuis');
            $table->unsignedBigInteger('id_kelas');
            $table->foreign('id_kelas')->references('id_kelas')->on('kelas')->cascadeOnDelete();
            $table->unsignedBigInteger('id_pengajar');
            $table->foreign('id_pengajar')->references('id_pengajar')->on('pengajar')->cascadeOnDelete();
            $table->string('judul');
            $table->dateTime('mulai_pada')->nullable();
            $table->dateTime('selesai_pada')->nullable();
            $table->enum('status', ['draf','aktif','selesai']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kuis');
    }
};
