<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * PBI-10 dan PBI-11: pengajar menentukan cara pengumpulan pada tiap tugas,
 * lalu siswa mengumpulkan sesuai cara tersebut (berkas, tautan, atau ketikan).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tugas', function (Blueprint $table) {
            $table->string('metode_pengumpulan', 20)->default('berkas')->after('deskripsi');
        });

        Schema::table('pengumpulan_tugas', function (Blueprint $table) {
            $table->string('tautan')->nullable()->after('isi_teks');
        });
    }

    public function down(): void
    {
        Schema::table('tugas', function (Blueprint $table) {
            $table->dropColumn('metode_pengumpulan');
        });
        Schema::table('pengumpulan_tugas', function (Blueprint $table) {
            $table->dropColumn('tautan');
        });
    }
};
