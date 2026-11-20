<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('program_pendidikan', function (Blueprint $table) {
            $table->bigIncrements('id_program');
            $table->string('nama_program');
            $table->text('deskripsi')->nullable();
            $table->text('persyaratan')->nullable();
            $table->date('tenggat')->nullable();
            $table->string('tautan_pendaftaran')->nullable();
            $table->enum('status', ['dibuka','ditutup','arsip']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('program_pendidikan');
    }
};
