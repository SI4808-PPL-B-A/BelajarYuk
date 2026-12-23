<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Bab extends Model
{
    public $timestamps = false;
    protected $table = 'bab';
    protected $primaryKey = 'id_bab';
    public $incrementing = true;
    protected $fillable = ['id_mapel', 'judul', 'urutan'];

    public function mataPelajaran(): BelongsTo
    {
        return $this->belongsTo(MataPelajaran::class, 'id_mapel');
    }

    public function topik(): HasMany
    {
        return $this->hasMany(Topik::class, 'id_bab');
    }
}
