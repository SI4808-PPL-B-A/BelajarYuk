<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GradeHistory extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'grade_id',
        'student_before_id',
        'student_before_name',
        'student_after_id',
        'student_after_name',
        'activity_before',
        'activity_after',
        'score_before',
        'score_after',
        'reason_change',
        'action',
        'changed_by',
        'changed_at',
    ];

    protected function casts(): array
    {
        return [
            'changed_at' => 'datetime',
        ];
    }

    public function grade(): BelongsTo
    {
        return $this->belongsTo(Grade::class);
    }

    public function editor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}
