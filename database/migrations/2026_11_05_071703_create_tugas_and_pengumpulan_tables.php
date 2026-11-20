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
        if (! Schema::hasTable('tugas')) {
            Schema::create('tugas', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
                $table->string('judul');
                $table->text('deskripsi')->nullable();
                $table->string('kelas', 50)->default('8A');
                $table->dateTime('batas_waktu');
                $table->enum('status', ['aktif', 'ditutup'])->default('aktif');
                $table->timestamps();
            });
        } else {
            Schema::table('tugas', function (Blueprint $table) {
                if (! Schema::hasColumn('tugas', 'user_id')) {
                    $table->unsignedBigInteger('user_id')->nullable();
                }
                if (! Schema::hasColumn('tugas', 'kelas')) {
                    $table->string('kelas', 50)->nullable()->default('8A');
                }
                if (! Schema::hasColumn('tugas', 'created_at')) {
                    $table->dateTime('created_at')->nullable();
                }
                if (! Schema::hasColumn('tugas', 'updated_at')) {
                    $table->dateTime('updated_at')->nullable();
                }
            });
        }

        if (! Schema::hasTable('pengumpulan_tugas')) {
            Schema::create('pengumpulan_tugas', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tugas_id')->constrained('tugas')->onDelete('cascade');
                $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
                $table->string('berkas')->nullable();
                $table->text('catatan')->nullable();
                $table->dateTime('waktu_kirim');
                $table->enum('status', ['terkirim', 'terlambat'])->default('terkirim');
                $table->integer('nilai')->nullable();
                $table->timestamps();
            });
        } else {
            Schema::table('pengumpulan_tugas', function (Blueprint $table) {
                if (! Schema::hasColumn('pengumpulan_tugas', 'tugas_id')) {
                    $table->unsignedBigInteger('tugas_id')->nullable();
                }
                if (! Schema::hasColumn('pengumpulan_tugas', 'user_id')) {
                    $table->unsignedBigInteger('user_id')->nullable();
                }
                if (! Schema::hasColumn('pengumpulan_tugas', 'berkas')) {
                    $table->string('berkas')->nullable();
                }
                if (! Schema::hasColumn('pengumpulan_tugas', 'catatan')) {
                    $table->text('catatan')->nullable();
                }
                if (! Schema::hasColumn('pengumpulan_tugas', 'nilai')) {
                    $table->integer('nilai')->nullable();
                }
                if (! Schema::hasColumn('pengumpulan_tugas', 'created_at')) {
                    $table->dateTime('created_at')->nullable();
                }
                if (! Schema::hasColumn('pengumpulan_tugas', 'updated_at')) {
                    $table->dateTime('updated_at')->nullable();
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pengumpulan_tugas');
        Schema::dropIfExists('tugas');
    }
};
