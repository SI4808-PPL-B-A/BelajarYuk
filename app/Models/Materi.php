<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Materi extends Model
{
    public $timestamps = false;
    protected $table = 'materi';
    protected $primaryKey = 'id_materi';
    public $incrementing = true;

    protected $fillable = [
        'id_topik',
        'id_pengajar',
        'tipe',
        'judul',
        'isi_teks',
        'tautan',
        'path_berkas',
        'unggah_pada',
    ];

    public function topik(): BelongsTo
    {
        return $this->belongsTo(Topik::class, 'id_topik');
    }

    public function pengajar(): BelongsTo
    {
        return $this->belongsTo(Pengajar::class, 'id_pengajar');
    }

    public function idMapel(): ?int
    {
        return $this->topik?->idMapel();
    }
}
