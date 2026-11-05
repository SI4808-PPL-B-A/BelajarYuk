<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('materi', function (Blueprint $table) {
            $table->id('id_materi');
            $table->foreignId('id_topik')->constrained('topik', 'id_topik')->restrictOnDelete();
            // FK ke pengajar (PBI-02) ditambahkan setelah tabel tersebut ada.
            $table->unsignedBigInteger('id_pengajar')->nullable()->index();
            $table->string('tipe'); // pdf | video | teks
            $table->string('judul');
            $table->longText('isi_teks')->nullable();
            $table->string('tautan')->nullable();
            $table->string('path_berkas')->nullable();
            $table->timestamp('unggah_pada')->useCurrent();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('materi');
    }
};

