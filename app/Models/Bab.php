<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Bab extends Model
{
    protected $table = 'bab';
    protected $primaryKey = 'id_bab';
    protected $fillable = ['id_mapel', 'judul', 'urutan'];

    public function topik(): HasMany
    {
        return $this->hasMany(Topik::class, 'id_bab', 'id_bab')->orderBy('urutan');
    }
}

