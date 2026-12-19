<?php

namespace App\Models;

use App\Support\RelasiTugasResolver;
use Illuminate\Database\Eloquent\Model;

class Tugas extends Model
{
    public $timestamps = true;
    protected $table = 'tugas';
    protected $primaryKey = 'id_tugas';
    public $incrementing = true;

    protected $fillable = [
        'id_kelas', 'id_pengajar', 'user_id',
        'judul', 'deskripsi', 'kelas', 'batas_waktu',
        'metode_pengumpulan', 'lampiran', 'status',
        'created_at', 'updated_at',
    ];

    protected function casts(): array
    {
        return ['batas_waktu' => 'datetime'];
    }

    protected static function booted(): void
    {
        static::creating(fn (Tugas $tugas) => RelasiTugasResolver::lengkapiDefaultTugas($tugas));
    }

    /**
     * Sinkronisasi status antara ENUM database (draf, terbit, tutup)
     * dan UI PBI-10 Bayu (aktif, ditutup).
     */
    public function getStatusAttribute($value)
    {
        return match ($value) {
            'terbit' => 'aktif',
            'tutup'  => 'ditutup',
            default  => $value,
        };
    }

    public function setStatusAttribute($value)
    {
        $this->attributes['status'] = match ($value) {
            'aktif'   => 'terbit',
            'ditutup' => 'tutup',
            default   => $value,
        };
    }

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
