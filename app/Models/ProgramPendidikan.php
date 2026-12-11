<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class ProgramPendidikan extends Model
{
    public $timestamps = false;
    protected $table = 'program_pendidikan';
    protected $primaryKey = 'id_program';
    public $incrementing = true;

    protected $fillable = [
        'nama_program',
        'deskripsi',
        'persyaratan',
        'tenggat',
        'tautan_pendaftaran',
        'status',
    ];

    protected $casts = [
        'tenggat' => 'date',
    ];

    public function scopeTerbuka(Builder $query): Builder
    {
        return $query->where('status', 'dibuka');
    }

    public function scopeCari(Builder $query, ?string $kataKunci): Builder
    {
        if (! $kataKunci) {
            return $query;
        }

        return $query->where(function (Builder $q) use ($kataKunci) {
            $q->where('nama_program', 'like', "%{$kataKunci}%")
                ->orWhere('deskripsi', 'like', "%{$kataKunci}%")
                ->orWhere('persyaratan', 'like', "%{$kataKunci}%");
        });
    }

    public function isLewatTenggat(): bool
    {
        return $this->tenggat !== null && $this->tenggat->isPast() && ! $this->tenggat->isToday();
    }
}
