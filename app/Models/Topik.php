<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Topik extends Model
{
    public $timestamps = false;
    protected $table = 'topik';
    protected $primaryKey = 'id_topik';
    public $incrementing = true;
    protected $fillable = ['id_bab', 'judul', 'urutan'];

    public function bab(): BelongsTo
    {
        return $this->belongsTo(Bab::class, 'id_bab');
    }

    public function materi(): HasMany
    {
        return $this->hasMany(Materi::class, 'id_topik');
    }

    public function soal(): HasMany
    {
        return $this->hasMany(Soal::class, 'id_topik');
    }

    public function idMapel(): ?int
    {
        $idMapel = $this->bab?->id_mapel;

        return $idMapel !== null ? (int) $idMapel : null;
    }
}
