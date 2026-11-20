<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('jenjang_pendidikan', function (Blueprint $table) {
            $table->bigIncrements('id_jenjang');
            $table->string('nama')->unique();
            $table->text('deskripsi')->nullable();
            $table->integer('urutan')->default(1);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('jenjang_pendidikan');
    }
};
