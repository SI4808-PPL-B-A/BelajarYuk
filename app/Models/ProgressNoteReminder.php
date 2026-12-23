<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProgressNoteReminder extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'progress_note_id',
        'due_date',
        'reminder_type',
        'notified_at',
    ];

    protected function casts(): array
    {
        return [
            'due_date' => 'date',
            'notified_at' => 'datetime',
        ];
    }

    public function progressNote(): BelongsTo
    {
        return $this->belongsTo(ProgressNote::class);
    }
}
