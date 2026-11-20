<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * PBI-18: penjadwalan bimbingan diubah menjadi model buka-slot.
 *
 * Pengajar yang membuka slot (slot_bimbingan), siswa yang memesan slot tersebut
 * (permintaan_bimbingan.id_slot), dan hanya pengajar yang menentukan status.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('slot_bimbingan', function (Blueprint $table) {
            $table->bigIncrements('id_slot');
            $table->unsignedBigInteger('id_pengajar');
            $table->foreign('id_pengajar')->references('id_pengajar')->on('pengajar')->cascadeOnDelete();
            $table->string('topik')->nullable();
            $table->dateTime('slot_waktu');
            $table->unsignedTinyInteger('kuota')->default(1);
            $table->string('status', 20)->default('terbuka');
            $table->timestamp('dibuat_pada')->nullable();
        });

        Schema::table('permintaan_bimbingan', function (Blueprint $table) {
            $table->unsignedBigInteger('id_slot')->nullable()->after('id_bimbingan');
            $table->foreign('id_slot')->references('id_slot')->on('slot_bimbingan')->nullOnDelete();
            $table->text('catatan_siswa')->nullable()->after('catatan_pengajar');
        });
    }

    public function down(): void
    {
        Schema::table('permintaan_bimbingan', function (Blueprint $table) {
            $table->dropForeign(['id_slot']);
            $table->dropColumn(['id_slot', 'catatan_siswa']);
        });
        Schema::dropIfExists('slot_bimbingan');
    }
};
