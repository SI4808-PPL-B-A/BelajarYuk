<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Materi extends Model
{
    protected $table = 'materi';
    protected $primaryKey = 'id_materi';
    protected $fillable = [
        'id_topik', 'id_pengajar', 'tipe', 'judul',
        'isi_teks', 'tautan', 'path_berkas', 'unggah_pada',
    ];

    protected function casts(): array
    {
        return ['unggah_pada' => 'datetime'];
    }

    public function topik(): BelongsTo
    {
        return $this->belongsTo(Topik::class, 'id_topik', 'id_topik');
    }
}

