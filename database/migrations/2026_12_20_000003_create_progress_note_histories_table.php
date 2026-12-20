<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('progress_note_histories', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('progress_note_id')->nullable();
            $table->unsignedBigInteger('student_id')->nullable();
            $table->string('student_name');
            $table->unsignedBigInteger('creator_id')->nullable();
            $table->string('creator_name');
            $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('changed_by_name');
            $table->string('action', 30);
            $table->json('before')->nullable();
            $table->json('after')->nullable();
            $table->string('reason_change')->nullable();
            $table->timestamp('changed_at')->useCurrent();
            $table->index(['student_id', 'changed_at']);
            $table->index(['changed_by', 'changed_at']);
            $table->index(['action', 'changed_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('progress_note_histories');
    }
};
