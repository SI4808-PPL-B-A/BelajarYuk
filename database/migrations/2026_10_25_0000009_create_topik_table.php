<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('topik', function (Blueprint $table) {
            $table->bigIncrements('id_topik');
            $table->unsignedBigInteger('id_bab');
            $table->foreign('id_bab')->references('id_bab')->on('bab')->cascadeOnDelete();
            $table->string('judul');
            $table->integer('urutan')->default(1);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('topik');
    }
};
