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
        if (! Schema::hasTable('jenjang_pendidikan')) {
            Schema::create('jenjang_pendidikan', function (Blueprint $table) {
                $table->id('id_jenjang');
                $table->string('nama');
                $table->text('deskripsi')->nullable();
                $table->unsignedInteger('urutan');
                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('jenjang_pendidikan');
    }
};

