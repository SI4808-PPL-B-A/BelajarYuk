<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pengajar', function (Blueprint $table) {
            $table->bigIncrements('id_pengajar');
            $table->unsignedBigInteger('id_pengguna');
            $table->foreign('id_pengguna')->references('id_pengguna')->on('pengguna')->cascadeOnDelete()->unique();
            $table->string('nidn')->unique();
            $table->text('biografi')->nullable();
            $table->string('pendidikan_terakhir')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengajar');
    }
};
