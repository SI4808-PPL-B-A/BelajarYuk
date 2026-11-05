<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pengumuman', function (Blueprint $table) {
            $table->id('id_pengumuman');
            $table->unsignedBigInteger('id_pembuat'); // Relasi ke tabel pengguna (Admin)[cite: 3]
            $table->string('judul');[cite: 3]
            $table->text('isi');[cite: 3]
            $table->timestamp('tanggal_tayang')->nullable();[cite: 3]
            $table->string('peran_sasaran')->default('Semua'); // Semua / Siswa / Pengajar[cite: 3]
            $table->string('status')->default('draf'); // draf / jadwal / tayang / arsip[cite: 3]
            $table->timestamps();

            // Foreign Key ke tabel pengguna
            $table->foreign('id_pembuat')->references('id_pengguna')->on('pengguna')->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengumuman');
    }
};