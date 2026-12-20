<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('pengumuman')) {
            Schema::create('pengumuman', function (Blueprint $table) {
                $table->bigIncrements('id_pengumuman');
                $table->unsignedBigInteger('id_pembuat');
                $table->foreign('id_pembuat')->references('id_pengguna')->on('pengguna')->cascadeOnDelete();
                $table->string('judul');
                $table->text('isi');
                $table->dateTime('tanggal_tayang')->nullable();
                $table->enum('peran_sasaran', ['semua','siswa','pengajar']);
                $table->enum('status', ['draf','terjadwal','tayang','arsip']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('pengumuman');
    }
};
