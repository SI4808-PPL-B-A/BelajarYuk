<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('permintaan_bimbingan', function (Blueprint $table) {
            $table->bigIncrements('id_bimbingan');
            $table->unsignedBigInteger('id_siswa');
            $table->foreign('id_siswa')->references('id_siswa')->on('siswa')->cascadeOnDelete();
            $table->unsignedBigInteger('id_pengajar');
            $table->foreign('id_pengajar')->references('id_pengajar')->on('pengajar')->cascadeOnDelete();
            $table->string('topik');
            $table->dateTime('slot_waktu');
            $table->enum('status', ['menunggu','disetujui','ditolak','dibatalkan']);
            $table->text('catatan_pengajar')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('permintaan_bimbingan');
    }
};
