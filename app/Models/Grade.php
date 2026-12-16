<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Grade extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'activity',
        'score',
        'reason',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
