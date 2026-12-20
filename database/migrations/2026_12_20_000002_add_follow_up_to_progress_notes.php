<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('progress_notes', function (Blueprint $table) {
            $table->date('follow_up_at')->nullable();
            $table->string('follow_up_status', 20)->default('tidak_perlu');
            $table->index(['follow_up_status', 'follow_up_at'], 'progress_notes_follow_up_due_index');
        });
    }

    public function down(): void
    {
        Schema::table('progress_notes', function (Blueprint $table) {
            $table->dropIndex('progress_notes_follow_up_due_index');
            $table->dropColumn(['follow_up_at', 'follow_up_status']);
        });
    }
};
