<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('keahlian_pengajar', function (Blueprint $table) {
            $table->bigIncrements('id_keahlian');
            $table->string('kode')->unique();
            $table->string('nama_bidang');
            $table->text('deskripsi')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('keahlian_pengajar');
    }
};
