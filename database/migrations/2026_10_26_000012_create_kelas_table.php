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
        if (! Schema::hasTable('kelas')) {
            Schema::create('kelas', function (Blueprint $table) {
                $table->id('id_kelas');
                $table->string('nama');
                $table->foreignId('id_mapel')
                    ->constrained('mata_pelajaran', 'id_mapel')
                    ->restrictOnDelete();
                $table->foreignId('id_pengajar')
                    ->constrained('users')
                    ->restrictOnDelete();
                $table->string('tahun_ajaran');
                $table->unsignedInteger('kuota')->nullable();
                $table->boolean('status_aktif')->default(true);
                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('kelas');
    }
};

