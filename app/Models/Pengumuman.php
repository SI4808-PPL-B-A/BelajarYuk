<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Pengumuman extends Model
{
    use HasFactory;

    public const STATUS_VALID = ['draf', 'terjadwal', 'tayang', 'arsip'];
    public const SASARAN_VALID = ['semua', 'siswa', 'pengajar'];

    public $timestamps = false;
    protected $table = 'pengumuman';
    protected $primaryKey = 'id_pengumuman';
    protected $fillable = ['id_pembuat', 'judul', 'isi', 'tanggal_tayang', 'peran_sasaran', 'status'];

    protected function casts(): array
    {
        return ['tanggal_tayang' => 'datetime'];
    }

    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_pembuat', 'id');
    }

    public function scopeTayang(Builder $query): Builder
    {
        return $query
            ->whereIn('status', ['tayang', 'terjadwal'])
            ->where('tanggal_tayang', '<=', now());
    }

    public function scopeUntukPeran(Builder $query, string $role): Builder
    {
        return $query->whereIn('peran_sasaran', ['semua', $role]);
    }

    public function scopeCari(Builder $query, ?string $kataKunci): Builder
    {
        $bersih = trim((string) $kataKunci);
        if ($bersih === '') {
            return $query;
        }

        $pola = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $bersih) . '%';

        return $query->where(function (Builder $sub) use ($pola) {
            $sub->whereRaw("judul LIKE ? ESCAPE '\\'", [$pola])
                ->orWhereRaw("isi LIKE ? ESCAPE '\\'", [$pola]);
        });
    }

    public function labelSasaran(): string
    {
        return match ($this->peran_sasaran) {
            'siswa'    => 'Khusus Siswa',
            'pengajar' => 'Khusus Pengajar',
            default    => 'Semua Pengguna',
        };
    }

    public static function statistikAdmin(): array
    {
        $perStatus = static::query()
            ->selectRaw('status, COUNT(*) as jumlah')
            ->groupBy('status')
            ->pluck('jumlah', 'status');

        $tayang = (int) ($perStatus['tayang'] ?? 0);
        $terjadwal = (int) ($perStatus['terjadwal'] ?? 0);
        $draf = (int) ($perStatus['draf'] ?? 0);
        $arsip = (int) ($perStatus['arsip'] ?? 0);

        return [
            'total'     => $tayang + $terjadwal + $draf + $arsip,
            'tayang'    => $tayang,
            'terjadwal' => $terjadwal,
            'draf'      => $draf,
            'arsip'     => $arsip,
        ];
    }
}
