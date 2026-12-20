<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('progress_note_reminders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('progress_note_id')->constrained()->cascadeOnDelete();
            $table->date('due_date');
            $table->string('reminder_type', 20);
            $table->timestamp('notified_at')->useCurrent();
            $table->unique(
                ['progress_note_id', 'due_date', 'reminder_type'],
                'progress_note_reminders_once_per_due_type'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('progress_note_reminders');
    }
};
