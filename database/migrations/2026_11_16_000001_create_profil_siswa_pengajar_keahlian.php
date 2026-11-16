<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
  Schema::create('siswa', function(Blueprint $t){ $t->id('id_siswa'); $t->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete(); $t->string('nis')->nullable()->unique(); $t->date('tanggal_lahir')->nullable(); $t->text('alamat')->nullable(); $t->timestamps(); });
  Schema::create('pengajar', function(Blueprint $t){ $t->id('id_pengajar'); $t->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete(); $t->string('nidn')->unique(); $t->text('biografi')->nullable(); $t->timestamps(); });
  Schema::create('keahlian_pengajar', function(Blueprint $t){ $t->id('id_keahlian'); $t->string('kode')->unique(); $t->string('nama_bidang'); $t->text('deskripsi')->nullable(); $t->timestamps(); });
  Schema::create('pengajar_keahlian', function(Blueprint $t){ $t->foreignId('id_pengajar')->constrained('pengajar','id_pengajar')->cascadeOnDelete(); $t->foreignId('id_keahlian')->constrained('keahlian_pengajar','id_keahlian')->restrictOnDelete(); $t->primary(['id_pengajar','id_keahlian']); });
 }
 public function down(): void { Schema::dropIfExists('pengajar_keahlian'); Schema::dropIfExists('keahlian_pengajar'); Schema::dropIfExists('pengajar'); Schema::dropIfExists('siswa'); }
};
