<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProgressNoteHistory extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'progress_note_id',
        'student_id',
        'student_name',
        'creator_id',
        'creator_name',
        'changed_by',
        'changed_by_name',
        'action',
        'before',
        'after',
        'reason_change',
        'changed_at',
    ];

    protected function casts(): array
    {
        return [
            'before' => 'array',
            'after' => 'array',
            'changed_at' => 'datetime',
        ];
    }

    public function progressNote(): BelongsTo
    {
        return $this->belongsTo(ProgressNote::class);
    }
}
