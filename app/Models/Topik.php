<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Topik extends Model
{
    protected $table = 'topik';
    protected $primaryKey = 'id_topik';
    protected $fillable = ['id_bab', 'judul', 'urutan'];

    public function bab(): BelongsTo
    {
        return $this->belongsTo(Bab::class, 'id_bab', 'id_bab');
    }

    public function materi(): HasMany
    {
        return $this->hasMany(Materi::class, 'id_topik', 'id_topik');
    }
}

