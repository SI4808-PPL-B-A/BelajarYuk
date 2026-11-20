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
        if (! Schema::hasTable('topik_diskusi')) {
            Schema::create('topik_diskusi', function (Blueprint $table) {
                $table->id('id_topik_diskusi');
                $table->unsignedBigInteger('id_kelas')->nullable();
                $table->unsignedBigInteger('id_pembuat');
                $table->string('judul', 150);
                $table->text('isi');
                $table->string('status', 20)->default('terbuka');
                $table->timestamp('dibuat_pada')->useCurrent();
                $table->timestamps();

                $table->foreign('id_pembuat')->references('id')->on('users')->onDelete('cascade');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('topik_diskusi');
    }
};
