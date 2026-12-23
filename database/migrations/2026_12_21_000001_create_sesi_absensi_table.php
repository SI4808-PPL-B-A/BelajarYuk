<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sesi_absensi', function (Blueprint $table) {
            $table->bigIncrements('id_sesi');
            $table->foreignId('id_kelas')->constrained('kelas', 'id_kelas')->cascadeOnDelete();
            $table->date('tanggal_pertemuan');
            $table->string('nama', 120);
            $table->time('jam_mulai')->nullable();
            $table->time('jam_selesai')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(
                ['id_kelas', 'tanggal_pertemuan', 'nama'],
                'sesi_absensi_kelas_tanggal_nama_unique'
            );
            $table->index(['id_kelas', 'tanggal_pertemuan']);
        });

        Schema::table('absensi', function (Blueprint $table) {
            $table->foreignId('id_sesi')
                ->nullable()
                ->constrained('sesi_absensi', 'id_sesi')
                ->cascadeOnDelete();
            $table->unique(['id_sesi', 'id_siswa'], 'absensi_sesi_siswa_unique');
        });
    }

    public function down(): void
    {
        Schema::table('absensi', function (Blueprint $table) {
            $table->dropUnique('absensi_sesi_siswa_unique');
            $table->dropForeign(['id_sesi']);
            $table->dropColumn('id_sesi');
        });

        Schema::dropIfExists('sesi_absensi');
    }
};
