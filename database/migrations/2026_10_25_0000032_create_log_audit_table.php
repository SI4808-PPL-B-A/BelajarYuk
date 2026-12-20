<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('log_audit', function (Blueprint $table) {
            $table->bigIncrements('id_audit');
            $table->unsignedBigInteger('id_pengguna')->nullable();
            $table->foreign('id_pengguna')->references('id_pengguna')->on('pengguna')->cascadeOnDelete();
            $table->string('aksi');
            $table->string('tabel_terdampak')->nullable();
            $table->integer('id_baris')->nullable();
            $table->timestamp('waktu')->nullable();
            $table->string('alamat_ip')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('log_audit');
    }
};
