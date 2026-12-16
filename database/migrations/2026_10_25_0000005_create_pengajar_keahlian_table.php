<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pengajar_keahlian', function (Blueprint $table) {
            $table->unsignedBigInteger('id_pengajar');
            $table->foreign('id_pengajar')->references('id_pengajar')->on('pengajar')->cascadeOnDelete();
            $table->unsignedBigInteger('id_keahlian');
            $table->foreign('id_keahlian')->references('id_keahlian')->on('keahlian_pengajar')->cascadeOnDelete();
            $table->primary(['id_pengajar', 'id_keahlian']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengajar_keahlian');
    }
};
