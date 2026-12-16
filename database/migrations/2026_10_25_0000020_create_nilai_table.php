<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('nilai', function (Blueprint $table) {
            $table->bigIncrements('id_nilai');
            $table->unsignedBigInteger('id_siswa');
            $table->foreign('id_siswa')->references('id_siswa')->on('siswa')->cascadeOnDelete();
            $table->unsignedBigInteger('id_kelas');
            $table->foreign('id_kelas')->references('id_kelas')->on('kelas')->cascadeOnDelete();
            $table->enum('sumber', ['tugas','kuis','absensi','catatan','manual']);
            $table->integer('id_referensi')->nullable();
            $table->decimal('skor', 5, 2);
            $table->timestamp('dicatat_pada')->nullable();
            $table->unsignedBigInteger('diubah_oleh')->nullable();
            $table->foreign('diubah_oleh')->references('id_pengguna')->on('pengguna')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('nilai');
    }
};
