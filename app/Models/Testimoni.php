<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Testimoni extends Model
{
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

    protected $casts = [
        'rating'      => 'integer',
        'tayang_pada' => 'datetime',
    ];

    public function pengguna()
    {
        return $this->belongsTo(Pengguna::class, 'id_pengguna', 'id_pengguna');
    }

    public function scopeDisetujui(Builder $query): Builder
    {
        return $query->where('status_moderasi', 'disetujui');
    }

    public function scopeStatus(Builder $query, ?string $status): Builder
    {
        if (! $status || ! in_array($status, ['menunggu', 'disetujui', 'ditolak'], true)) {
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
}
