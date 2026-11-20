<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Tugas extends Model
{
    public $timestamps = true;
    protected $table = 'tugas';
    protected $primaryKey = 'id_tugas';
    public $incrementing = true;

    protected $fillable = [
        'id_kelas',
        'id_pengajar',
        'user_id',
        'judul',
        'deskripsi',
        'kelas',
        'batas_waktu',
        'metode_pengumpulan',
        'lampiran',
        'status',
        'created_at',
        'updated_at',
    ];

    protected function casts(): array
    {
        return [
            'batas_waktu' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function ($tugas) {
            if (empty($tugas->id_pengajar)) {
                $tugas->id_pengajar = $tugas->user_id ?? auth()->id() ?? 1;
            }
            if (empty($tugas->id_kelas)) {
                $tugas->id_kelas = Kelas::first()?->id_kelas ?? 1;
            }
        });
    }

    /**
     * Sinkronisasi status antara ENUM database (draf, terbit, tutup)
     * dan UI PBI-10 Bayu (aktif, ditutup).
     */
    public function getStatusAttribute($value)
    {
        if ($value === 'terbit') return 'aktif';
        if ($value === 'tutup') return 'ditutup';
        return $value;
    }

    public function setStatusAttribute($value)
    {
        if ($value === 'aktif') $value = 'terbit';
        if ($value === 'ditutup') $value = 'tutup';
        $this->attributes['status'] = $value;
    }

    /**
     * Accessor agar pemanggilan $tugas->id tetap bekerja kompatibel dengan id_tugas.
     */
    public function getIdAttribute()
    {
        return $this->attributes['id_tugas'] ?? $this->attributes['id'] ?? null;
    }

    public function kelasRelasi()
    {
        return $this->belongsTo(Kelas::class, 'id_kelas');
    }

    public function pengajar()
    {
        return $this->belongsTo(Pengajar::class, 'id_pengajar');
    }

    public function pengumpulan()
    {
        return $this->hasMany(PengumpulanTugas::class, 'id_tugas');
    }
}
