<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('topik_diskusi', function (Blueprint $table) {
            $table->bigIncrements('id_topik_diskusi');
            $table->unsignedBigInteger('id_kelas')->nullable();
            $table->foreign('id_kelas')->references('id_kelas')->on('kelas')->cascadeOnDelete();
            $table->unsignedBigInteger('id_pembuat');
            $table->foreign('id_pembuat')->references('id_pengguna')->on('pengguna')->cascadeOnDelete();
            $table->string('judul');
            $table->text('isi');
            $table->enum('status', ['buka','tertutup','arsip']);
            $table->timestamp('dibuat_pada')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('topik_diskusi');
    }
};
