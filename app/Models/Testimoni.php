<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Testimoni extends Model
{
    public const STATUS_VALID = ['menunggu', 'disetujui', 'ditolak'];

    public $timestamps = false;
    protected $table = 'testimoni';
    protected $primaryKey = 'id_testimoni';
    public $incrementing = true;

    protected $fillable = [
        'id_pengguna',
        'ulasan',
        'rating',
        'status_moderasi',
        'tayang_pada',
    ];

    protected function casts(): array
    {
        return [
            'rating'      => 'integer',
            'tayang_pada' => 'datetime',
        ];
    }

    public function pengguna(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'id_pengguna', 'id_pengguna');
    }

    public function scopeDisetujui(Builder $query): Builder
    {
        return $query->where('status_moderasi', 'disetujui');
    }

    public function scopeStatus(Builder $query, ?string $status): Builder
    {
        if (! $status || ! in_array($status, self::STATUS_VALID, true)) {
            return $query;
        }

        return $query->where('status_moderasi', $status);
    }

    public function scopeRating(Builder $query, $rating): Builder
    {
        if ($rating === null || $rating === '') {
            return $query;
        }

        return $query->where('rating', (int) $rating);
    }

    public function scopeCari(Builder $query, ?string $kataKunci): Builder
    {
        $bersih = trim((string) $kataKunci);
        if ($bersih === '') {
            return $query;
        }

        $pola = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $bersih) . '%';

        return $query->where(function (Builder $sub) use ($pola) {
            $sub->whereRaw("ulasan LIKE ? ESCAPE '\\'", [$pola]);
            $sub->orWhereHas('pengguna', function (Builder $relasi) use ($pola) {
                $relasi->whereRaw("nama LIKE ? ESCAPE '\\'", [$pola]);
                $relasi->orWhereRaw("email LIKE ? ESCAPE '\\'", [$pola]);
            });
        });
    }

    public static function rataRatingDisetujui(): float
    {
        return round((float) static::disetujui()->avg('rating'), 1);
    }

    public static function distribusiRatingDisetujui(): array
    {
        $jumlahPerRating = static::disetujui()
            ->selectRaw('rating, COUNT(*) as jumlah')
            ->groupBy('rating')
            ->pluck('jumlah', 'rating');

        $total = max(1, (int) $jumlahPerRating->sum());
        $distribusi = [];

        for ($bintang = 5; $bintang >= 1; $bintang--) {
            $jumlah = (int) ($jumlahPerRating[$bintang] ?? 0);
            $distribusi[$bintang] = [
                'jumlah' => $jumlah,
                'persen' => $jumlahPerRating->sum() > 0 ? (int) round(($jumlah / $total) * 100) : 0,
            ];
        }

        return $distribusi;
    }

    public static function statistikAdmin(): array
    {
        $perStatus = static::query()
            ->selectRaw('status_moderasi, COUNT(*) as jumlah')
            ->groupBy('status_moderasi')
            ->pluck('jumlah', 'status_moderasi');

        $menunggu = (int) ($perStatus['menunggu'] ?? 0);
        $disetujui = (int) ($perStatus['disetujui'] ?? 0);
        $ditolak = (int) ($perStatus['ditolak'] ?? 0);

        return [
            'total'       => $menunggu + $disetujui + $ditolak,
            'menunggu'    => $menunggu,
            'disetujui'   => $disetujui,
            'ditolak'     => $ditolak,
            'rata_rating' => static::rataRatingDisetujui(),
        ];
    }
}
