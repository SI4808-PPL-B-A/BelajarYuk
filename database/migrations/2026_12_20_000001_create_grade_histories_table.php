<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('grade_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('grade_id')->nullable()->constrained('grades')->nullOnDelete();
            $table->foreignId('student_before_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('student_before_name')->nullable();
            $table->foreignId('student_after_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('student_after_name')->nullable();
            $table->string('activity_before')->nullable();
            $table->string('activity_after')->nullable();
            $table->unsignedTinyInteger('score_before')->nullable();
            $table->unsignedTinyInteger('score_after')->nullable();
            $table->string('reason_change')->nullable();
            $table->string('action', 20);
            $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('changed_at')->useCurrent();
            $table->index('changed_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('grade_histories');
    }
};
