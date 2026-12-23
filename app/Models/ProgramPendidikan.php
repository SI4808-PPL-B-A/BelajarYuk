<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class ProgramPendidikan extends Model
{
    public const STATUS_VALID = ['dibuka', 'ditutup', 'arsip'];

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

    protected function casts(): array
    {
        return ['tenggat' => 'date'];
    }

    public function scopeTerbuka(Builder $query): Builder
    {
        return $query->where('status', 'dibuka');
    }

    public function scopeTenggatAktif(Builder $query): Builder
    {
        $hariIni = now()->toDateString();

        return $query->where(function (Builder $sub) use ($hariIni) {
            $sub->whereNull('tenggat')
                ->orWhereDate('tenggat', '>=', $hariIni);
        });
    }

    public function scopeCari(Builder $query, ?string $kataKunci): Builder
    {
        $bersih = trim((string) $kataKunci);
        if ($bersih === '') {
            return $query;
        }

        $pola = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $bersih) . '%';

        return $query->where(function (Builder $sub) use ($pola) {
            $sub->whereRaw("nama_program LIKE ? ESCAPE '\\'", [$pola]);
            $sub->orWhereRaw("deskripsi LIKE ? ESCAPE '\\'", [$pola]);
            $sub->orWhereRaw("persyaratan LIKE ? ESCAPE '\\'", [$pola]);
        });
    }

    public function isLewatTenggat(): bool
    {
        return $this->tenggat !== null && $this->tenggat->isPast() && ! $this->tenggat->isToday();
    }

    public function sisaHariTenggat(): ?int
    {
        if ($this->tenggat === null) {
            return null;
        }

        return (int) now()->startOfDay()->diffInDays($this->tenggat->startOfDay(), false);
    }

    public function labelTenggat(): string
    {
        $sisa = $this->sisaHariTenggat();
        if ($sisa === null) {
            return 'Tanpa batas waktu';
        }

        if ($sisa < 0) {
            return 'Tenggat terlewati';
        }

        return $sisa === 0 ? 'Berakhir hari ini' : "Sisa {$sisa} hari";
    }
}
