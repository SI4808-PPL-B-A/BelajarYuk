<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SesiAbsensi extends Model
{
    protected $table = 'sesi_absensi';
    protected $primaryKey = 'id_sesi';

    protected $fillable = [
        'id_kelas',
        'tanggal_pertemuan',
        'nama',
        'jam_mulai',
        'jam_selesai',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_pertemuan' => 'date',
        ];
    }

    public function kelas(): BelongsTo
    {
        return $this->belongsTo(Kelas::class, 'id_kelas', 'id_kelas');
    }

    public function absensi(): HasMany
    {
        return $this->hasMany(Absensi::class, 'id_sesi', 'id_sesi');
    }

    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
