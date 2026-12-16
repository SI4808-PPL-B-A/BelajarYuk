<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('balasan_diskusi', function (Blueprint $table) {
            $table->bigIncrements('id_balasan');
            $table->unsignedBigInteger('id_topik_diskusi');
            $table->foreign('id_topik_diskusi')->references('id_topik_diskusi')->on('topik_diskusi')->cascadeOnDelete();
            $table->unsignedBigInteger('id_penulis');
            $table->foreign('id_penulis')->references('id_pengguna')->on('pengguna')->cascadeOnDelete();
            $table->text('isi');
            $table->boolean('diterima_sebagai_jawaban_utama')->default(false);
            $table->timestamp('dibuat_pada')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('balasan_diskusi');
    }
};
