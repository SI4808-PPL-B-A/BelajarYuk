<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasTable('pengumuman')) {
            Schema::create('pengumuman', function (Blueprint $table) {
                $table->id('id_pengumuman');
                $table->foreignId('id_pembuat')->constrained('users')->cascadeOnDelete();
                $table->string('judul', 150);
                $table->text('isi');
                $table->dateTime('tanggal_tayang');
                $table->string('peran_sasaran', 20)->default('semua'); // semua, siswa, pengajar
                $table->string('status', 20)->default('tayang');       // draf, jadwal, tayang, arsip
                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pengumuman');
    }
};
