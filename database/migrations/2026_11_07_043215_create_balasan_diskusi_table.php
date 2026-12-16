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
        if (! Schema::hasTable('balasan_diskusi')) {
            Schema::create('balasan_diskusi', function (Blueprint $table) {
                $table->id('id_balasan');
                $table->unsignedBigInteger('id_topik_diskusi');
                $table->unsignedBigInteger('id_penulis');
                $table->text('isi');
                $table->boolean('diterima_sebagai_jawaban_utama')->default(false);
                $table->timestamp('dibuat_pada')->useCurrent();
                $table->timestamps();

                $table->foreign('id_topik_diskusi')->references('id_topik_diskusi')->on('topik_diskusi')->onDelete('cascade');
                $table->foreign('id_penulis')->references('id')->on('users')->onDelete('cascade');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('balasan_diskusi');
    }
};
